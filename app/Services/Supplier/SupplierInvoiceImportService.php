<?php

namespace App\Services\Supplier;

use App\Models\Garages;
use App\Models\Items;
use App\Models\Supplier;
use App\Repositories\SupplierInvoicesRepository;
use App\Support\ExcelDate;
use Carbon\Carbon;
use Illuminate\Http\Request;
use Illuminate\Http\UploadedFile;
use PhpOffice\PhpSpreadsheet\IOFactory;

/**
 * Supplier invoice Excel/CSV import — same fields as manual create.
 *
 * Header (grouped by Invoice_Key):
 *   Supplier, Invoice Date, Billing Month, Garage, Description,
 *   Customer Note, Terms
 * Lines:
 *   Item (name), Qty, Rate, VAT %
 */
final class SupplierInvoiceImportService
{
    public function __construct(
        private readonly SupplierInvoicesRepository $repository
    ) {}

    /**
     * @return array{
     *   rows: list<array<string,mixed>>,
     *   invoices: list<array<string,mixed>>,
     *   counts: array{lines:int,invoices:int,ok:int,err:int}
     * }
     */
    public function preview(UploadedFile $file): array
    {
        return $this->annotate($this->parseFile($file));
    }

    /**
     * @param  array{rows?:list<array>,invoices?:list<array>,counts?:array}  $annotated
     * @return list<string>
     */
    public function blockingErrors(array $annotated): array
    {
        $errors = [];
        $missingSuppliers = [];
        $missingItems = [];
        $missingGarages = [];

        foreach ($annotated['rows'] ?? [] as $i => $row) {
            $line = $i + 1;
            $rowErrors = is_array($row['errors'] ?? null) ? $row['errors'] : [];
            if (isset($rowErrors['supplier'])) {
                $name = trim((string) ($row['supplier'] ?? ''));
                if ($name !== '') {
                    $missingSuppliers[$name] = true;
                }
            }
            if (isset($rowErrors['item'])) {
                $name = trim((string) ($row['item'] ?? ''));
                if ($name !== '') {
                    $missingItems[$name] = true;
                }
            }
            if (isset($rowErrors['garage'])) {
                $name = trim((string) ($row['garage'] ?? ''));
                if ($name !== '') {
                    $missingGarages[$name] = true;
                }
            }
            if (! empty($rowErrors)) {
                $errors[] = 'Line '.$line.' ('.($row['key'] ?? '—').'): '.implode('; ', array_values($rowErrors));
            }
        }

        foreach ($annotated['invoices'] ?? [] as $invoice) {
            if (empty($invoice['errors'])) {
                continue;
            }
            $key = (string) ($invoice['key'] ?? 'INV');
            foreach ($invoice['errors'] as $msg) {
                if (preg_match('/^\d+\s+line error/', (string) $msg)) {
                    continue;
                }
                $errors[] = $key.': '.$msg;
            }
        }

        if ($missingSuppliers !== []) {
            array_unshift($errors, 'Missing supplier(s): '.implode(', ', array_keys($missingSuppliers)));
        }
        if ($missingGarages !== []) {
            array_unshift($errors, 'Missing garage(s): '.implode(', ', array_keys($missingGarages)));
        }
        if ($missingItems !== []) {
            array_unshift($errors, 'Missing item(s): '.implode(', ', array_keys($missingItems)));
        }

        return array_values(array_unique($errors));
    }

    /**
     * @param  list<array<string,mixed>>  $rows
     * @return array{created:int,skipped:int,errors:list<string>,invoiceKeys:list<string>,blocked?:bool}
     */
    public function commit(array $rows): array
    {
        $annotated = $this->annotate($rows);
        $blocking = $this->blockingErrors($annotated);
        if ($blocking !== [] || (int) ($annotated['counts']['err'] ?? 0) > 0) {
            return [
                'created' => 0,
                'skipped' => (int) ($annotated['counts']['invoices'] ?? 0),
                'errors' => $blocking !== [] ? $blocking : ['Import blocked: fix all preview errors first.'],
                'invoiceKeys' => [],
                'blocked' => true,
            ];
        }

        $created = 0;
        $skipped = 0;
        $errors = [];
        $invoiceKeys = [];

        foreach ($annotated['invoices'] as $invoice) {
            if (! empty($invoice['errors'])) {
                return [
                    'created' => 0,
                    'skipped' => count($annotated['invoices']),
                    'errors' => array_merge(
                        ['Import blocked: one or more invoices still have errors.'],
                        $this->blockingErrors($annotated)
                    ),
                    'invoiceKeys' => [],
                    'blocked' => true,
                ];
            }

            try {
                $itemIds = [];
                $itemQty = [];
                $itemRate = [];
                $itemVat = [];
                foreach ($invoice['lines'] as $line) {
                    $itemIds[] = (int) $line['item_id'];
                    $itemQty[] = (float) $line['qty'];
                    $itemRate[] = (float) $line['rate'];
                    $itemVat[] = (float) $line['vat'];
                }

                // Same payload shape as SupplierInvoicesController::store → repository->record
                $payload = [
                    'supplier_id' => (int) $invoice['supplier_id'],
                    'garage_id' => (int) $invoice['garage_id'],
                    'inv_date' => $this->parseDisplayDate((string) $invoice['date']),
                    'billing_month' => substr($this->parseDisplayMonth((string) $invoice['month']), 0, 7),
                    'descriptions' => (string) $invoice['description'],
                    'customer_note' => (string) ($invoice['customer_note'] ?? ''),
                    'terms_and_conditions' => (string) ($invoice['terms'] ?? ''),
                    'is_invoice' => true,
                    'item_ids' => $itemIds,
                    'item_qty' => $itemQty,
                    'item_rate' => $itemRate,
                    'item_vat' => $itemVat,
                ];

                $request = Request::create('/', 'POST', $payload);
                $result = $this->repository->record($request);

                if (empty($result['success'])) {
                    throw new \RuntimeException($result['error'] ?? 'Could not create invoice.');
                }

                $created++;
                $invoiceKeys[] = $invoice['key'];
            } catch (\Throwable $e) {
                $skipped++;
                $message = $e->getMessage();
                if (str_contains($message, '#0 ')) {
                    $message = trim(explode('#0 ', $message)[0]);
                }
                $errors[] = $invoice['key'].': '.$message;
            }
        }

        return compact('created', 'skipped', 'errors', 'invoiceKeys');
    }

    /**
     * @return list<array<string,mixed>>
     */
    private function parseFile(UploadedFile $file): array
    {
        $spreadsheet = IOFactory::load($file->getRealPath());
        $sheet = $this->resolveDataSheet($spreadsheet);
        $raw = $sheet->toArray(null, true, true, false);

        $headerIndex = $this->findHeaderRowIndex($raw);
        $colMap = $headerIndex !== null
            ? $this->mapHeaderColumns(array_values((array) $raw[$headerIndex]))
            : $this->defaultColumnMap();

        $parsed = [];

        foreach ($raw as $index => $row) {
            if ($headerIndex !== null && $index <= $headerIndex) {
                continue;
            }
            if ($headerIndex === null && $index < 1) {
                continue;
            }

            $cells = array_values(is_array($row) ? $row : (array) $row);
            if ($this->rowIsEmpty($cells)) {
                continue;
            }

            $first = trim((string) ($cells[$colMap['key']] ?? $cells[0] ?? ''));
            $firstLower = strtolower($first);
            if (in_array($firstLower, ['invoice_key', 'inv_key', 'invoice key', 'inv key'], true)) {
                continue;
            }
            if ($this->looksLikeInstructionRow($first, $cells)) {
                continue;
            }

            $parsed[] = [
                'key' => $first,
                'supplier' => trim((string) ($cells[$colMap['supplier']] ?? '')),
                'date' => $this->formatDisplayDate($cells[$colMap['date']] ?? null),
                'month' => $this->formatDisplayMonth($cells[$colMap['month']] ?? null),
                'garage' => trim((string) ($cells[$colMap['garage']] ?? '')),
                'description' => trim((string) ($cells[$colMap['description']] ?? '')),
                'item' => trim((string) ($cells[$colMap['item']] ?? '')),
                'qty' => $this->toAmount($cells[$colMap['qty']] ?? 0),
                'rate' => $this->toAmount($cells[$colMap['rate']] ?? 0),
                'vat' => $this->toAmount($cells[$colMap['vat']] ?? 0),
                'customer_note' => trim((string) ($cells[$colMap['customer_note']] ?? '')),
                'terms' => trim((string) ($cells[$colMap['terms']] ?? '')),
            ];
        }

        return $parsed;
    }

    /**
     * @param  list<mixed>  $headerCells
     * @return array<string,int>
     */
    private function mapHeaderColumns(array $headerCells): array
    {
        $map = $this->defaultColumnMap();
        foreach ($headerCells as $i => $cell) {
            $h = strtolower(trim((string) $cell));
            $h = str_replace([' ', '-'], '_', $h);
            match (true) {
                in_array($h, ['invoice_key', 'inv_key', 'key'], true) => $map['key'] = $i,
                in_array($h, ['supplier', 'supplier_name'], true) => $map['supplier'] = $i,
                in_array($h, ['invoice_date', 'inv_date', 'date'], true) => $map['date'] = $i,
                in_array($h, ['billing_month', 'month'], true) => $map['month'] = $i,
                in_array($h, ['garage', 'garage_name'], true) => $map['garage'] = $i,
                in_array($h, ['description', 'descriptions'], true) => $map['description'] = $i,
                in_array($h, ['item', 'item_name', 'item_code'], true) => $map['item'] = $i,
                in_array($h, ['qty', 'quantity', 'item_qty'], true) => $map['qty'] = $i,
                in_array($h, ['rate', 'item_rate', 'cost', 'price'], true) => $map['rate'] = $i,
                in_array($h, ['vat', 'vat_%', 'vat_percent', 'item_vat', 'tax'], true) => $map['vat'] = $i,
                in_array($h, ['customer_note', 'notes', 'note', 'invoice_note'], true) => $map['customer_note'] = $i,
                in_array($h, ['terms', 'terms_and_conditions', 'terms_conditions'], true) => $map['terms'] = $i,
                default => null,
            };
        }

        return $map;
    }

    /**
     * Fixed order when no recognizable header (matches sample template).
     *
     * @return array<string,int>
     */
    private function defaultColumnMap(): array
    {
        return [
            'key' => 0,
            'supplier' => 1,
            'date' => 2,
            'month' => 3,
            'garage' => 4,
            'description' => 5,
            'item' => 6,
            'qty' => 7,
            'rate' => 8,
            'vat' => 9,
            'customer_note' => 10,
            'terms' => 11,
        ];
    }

    private function resolveDataSheet(\PhpOffice\PhpSpreadsheet\Spreadsheet $spreadsheet): \PhpOffice\PhpSpreadsheet\Worksheet\Worksheet
    {
        foreach ($spreadsheet->getWorksheetIterator() as $ws) {
            $title = strtolower(trim((string) $ws->getTitle()));
            if (in_array($title, ['supplier invoice', 'supplier_invoice', 'import', 'data'], true)) {
                return $ws;
            }
        }

        foreach ($spreadsheet->getWorksheetIterator() as $ws) {
            $rows = $ws->toArray(null, true, true, false);
            if ($this->findHeaderRowIndex($rows) !== null) {
                return $ws;
            }
        }

        return $spreadsheet->getSheet(0);
    }

    /**
     * @param  list<mixed>  $rows
     */
    private function findHeaderRowIndex(array $rows): ?int
    {
        foreach ($rows as $i => $row) {
            $cells = array_values(is_array($row) ? $row : (array) $row);
            foreach ($cells as $cell) {
                $h = strtolower(trim((string) $cell));
                $h = str_replace([' ', '-'], '_', $h);
                if (in_array($h, ['invoice_key', 'inv_key'], true)) {
                    return (int) $i;
                }
            }
        }

        return null;
    }

    /**
     * @param  list<mixed>  $cells
     */
    private function looksLikeInstructionRow(string $first, array $cells): bool
    {
        if ($first === '') {
            return false;
        }
        if (preg_match('/^\d+\.\s/', $first)) {
            return true;
        }
        if (preg_match('/^(how to use|columns:|same invoice_key)/i', $first)) {
            return true;
        }
        $qty = $this->toAmount($cells[7] ?? 0);
        $hasSupplier = trim((string) ($cells[1] ?? '')) !== '';
        if ($qty <= 0 && ! $hasSupplier && strlen($first) > 40) {
            return true;
        }

        return false;
    }

    /**
     * Same item pool as create form: supplier + garage owned items.
     *
     * @return \Illuminate\Support\Collection<int, Items>
     */
    private function invoiceItemPool()
    {
        return Items::dropdown('supplier')->merge(Items::dropdown('garage'))->unique('id')->values();
    }

    /**
     * @param  list<array<string,mixed>>  $rows
     * @return array{
     *   rows: list<array<string,mixed>>,
     *   invoices: list<array<string,mixed>>,
     *   counts: array{lines:int,invoices:int,ok:int,err:int}
     * }
     */
    private function annotate(array $rows): array
    {
        $suppliers = Supplier::query()
            ->where('status', 1)
            ->get(['id', 'name', 'status'])
            ->keyBy(fn ($s) => strtolower(trim((string) $s->name)));

        $garages = Garages::query()
            ->where('garage_type', 'internal')
            ->where('status', 1)
            ->get(['id', 'name', 'status'])
            ->keyBy(fn ($g) => strtolower(trim((string) $g->name)));

        $itemPool = $this->invoiceItemPool();
        $itemsByName = $itemPool->keyBy(fn ($i) => strtolower(trim((string) $i->name)));
        $itemsByCode = $itemPool
            ->filter(fn ($i) => trim((string) ($i->code ?? '')) !== '')
            ->keyBy(fn ($i) => strtolower(trim((string) $i->code)));

        $groups = [];
        $outRows = [];

        foreach ($rows as $row) {
            $errors = [];
            $key = trim((string) ($row['key'] ?? ''));
            $supplierRaw = trim((string) ($row['supplier'] ?? ''));
            $garageRaw = trim((string) ($row['garage'] ?? ''));
            $itemRaw = trim((string) ($row['item'] ?? ''));
            $description = trim((string) ($row['description'] ?? ''));
            $qty = $this->toAmount($row['qty'] ?? 0);
            $rate = $this->toAmount($row['rate'] ?? 0);
            $vat = $this->toAmount($row['vat'] ?? 0);

            if ($key === '') {
                $errors['key'] = 'Invoice_Key required';
            }
            if ($supplierRaw === '') {
                $errors['supplier'] = 'Supplier required';
            }
            if (trim((string) ($row['date'] ?? '')) === '') {
                $errors['date'] = 'Invoice date required';
            }
            if (trim((string) ($row['month'] ?? '')) === '') {
                $errors['month'] = 'Billing month required';
            }
            if ($garageRaw === '') {
                $errors['garage'] = 'Garage required';
            }
            if ($description === '') {
                $errors['description'] = 'Description required';
            }
            if ($itemRaw === '') {
                $errors['item'] = 'Item required';
            }
            if ($qty < 0.01) {
                $errors['qty'] = 'Qty must be at least 0.01';
            }
            if ($rate < 0) {
                $errors['rate'] = 'Rate cannot be negative';
            }
            if ($vat < 0 || $vat > 100) {
                $errors['vat'] = 'VAT % must be 0–100';
            }

            $supplier = $supplierRaw !== ''
                ? ($suppliers[strtolower($supplierRaw)] ?? null)
                : null;
            if ($supplierRaw !== '' && ! $supplier) {
                $errors['supplier'] = 'Supplier not found (active suppliers only)';
            }

            $garage = $garageRaw !== ''
                ? ($garages[strtolower($garageRaw)] ?? null)
                : null;
            if ($garageRaw !== '' && ! $garage) {
                $errors['garage'] = 'Garage not found (internal active garages only)';
            }

            $item = null;
            if ($itemRaw !== '') {
                $item = $itemsByName[strtolower($itemRaw)]
                    ?? $itemsByCode[strtolower($itemRaw)]
                    ?? null;
                if (! $item) {
                    $errors['item'] = 'Item not found (supplier/garage items only)';
                }
            }

            $lineSubtotal = round($qty * $rate, 2);
            $lineVat = round($lineSubtotal * ($vat / 100), 2);
            $lineTotal = round($lineSubtotal + $lineVat, 2);

            $line = [
                'key' => $key,
                'supplier' => $supplierRaw,
                'supplier_id' => $supplier?->id,
                'supplier_name' => $supplier?->name,
                'date' => (string) ($row['date'] ?? ''),
                'month' => (string) ($row['month'] ?? ''),
                'garage' => $garageRaw,
                'garage_id' => $garage?->id,
                'garage_name' => $garage?->name,
                'description' => $description,
                'item' => $itemRaw,
                'item_id' => $item?->id,
                'item_name' => $item?->name,
                'qty' => $qty,
                'rate' => $rate,
                'vat' => $vat,
                'line_total' => $lineTotal,
                'customer_note' => (string) ($row['customer_note'] ?? ''),
                'terms' => (string) ($row['terms'] ?? ''),
                'errors' => $errors,
                'ok' => $errors === [],
            ];
            $outRows[] = $line;

            if ($key === '') {
                continue;
            }

            if (! isset($groups[$key])) {
                $groups[$key] = [
                    'key' => $key,
                    'supplier' => $supplierRaw,
                    'supplier_id' => $supplier?->id,
                    'date' => $line['date'],
                    'month' => $line['month'],
                    'garage' => $garageRaw,
                    'garage_id' => $garage?->id,
                    'description' => $description,
                    'customer_note' => $line['customer_note'],
                    'terms' => $line['terms'],
                    'lines' => [],
                    'errors' => [],
                    'subtotal' => 0.0,
                    'vat_total' => 0.0,
                    'total' => 0.0,
                ];
            } else {
                $g = &$groups[$key];
                if ($line['date'] !== '' && $g['date'] !== '' && $line['date'] !== $g['date']) {
                    $g['errors']['date'] = 'Invoice date differs across lines';
                }
                if ($line['month'] !== '' && $g['month'] !== '' && $line['month'] !== $g['month']) {
                    $g['errors']['month'] = 'Billing month differs across lines';
                }
                if ($supplierRaw !== '' && $g['supplier'] !== '' && strcasecmp($supplierRaw, $g['supplier']) !== 0) {
                    $g['errors']['supplier'] = 'Supplier differs across lines';
                }
                if ($garageRaw !== '' && $g['garage'] !== '' && strcasecmp($garageRaw, $g['garage']) !== 0) {
                    $g['errors']['garage'] = 'Garage differs across lines';
                }
                if ($description !== '' && $g['description'] !== '' && $description !== $g['description']) {
                    $g['errors']['description'] = 'Description differs across lines';
                }
                if ($g['description'] === '' && $description !== '') {
                    $g['description'] = $description;
                }
                if ($g['customer_note'] === '' && $line['customer_note'] !== '') {
                    $g['customer_note'] = $line['customer_note'];
                }
                if ($g['terms'] === '' && $line['terms'] !== '') {
                    $g['terms'] = $line['terms'];
                }
                unset($g);
            }

            $groups[$key]['lines'][] = $line;
            $groups[$key]['subtotal'] = round($groups[$key]['subtotal'] + $lineSubtotal, 2);
            $groups[$key]['vat_total'] = round($groups[$key]['vat_total'] + $lineVat, 2);
            $groups[$key]['total'] = round($groups[$key]['total'] + $lineTotal, 2);
        }

        $invoices = [];
        $ok = 0;
        $err = 0;

        foreach ($groups as $group) {
            $groupErrors = is_array($group['errors']) ? $group['errors'] : [];
            $lineErrCount = 0;
            foreach ($group['lines'] as $line) {
                if (! empty($line['errors'])) {
                    $lineErrCount++;
                }
            }
            if ($lineErrCount > 0) {
                $groupErrors['lines'] = $lineErrCount.' line error(s)';
            }
            if (count($group['lines']) < 1) {
                $groupErrors['items'] = 'At least one item line required';
            }
            if (empty($group['supplier_id'])) {
                $groupErrors['supplier'] = $groupErrors['supplier'] ?? 'Supplier required';
            }
            if (empty($group['garage_id'])) {
                $groupErrors['garage'] = $groupErrors['garage'] ?? 'Garage required';
            }
            if (trim((string) ($group['description'] ?? '')) === '') {
                $groupErrors['description'] = $groupErrors['description'] ?? 'Description required';
            }

            $group['errors'] = array_values($groupErrors);
            $group['ok'] = $group['errors'] === [];
            $invoices[] = $group;

            if ($group['ok']) {
                $ok++;
            } else {
                $err++;
            }
        }

        $lineErr = 0;
        foreach ($outRows as $line) {
            if (! $line['ok']) {
                $lineErr++;
            }
        }

        return [
            'rows' => $outRows,
            'invoices' => $invoices,
            'counts' => [
                'lines' => count($outRows),
                'invoices' => count($invoices),
                'ok' => $ok,
                'err' => max($err, $lineErr),
            ],
        ];
    }

    private function rowIsEmpty(array $cells): bool
    {
        foreach ($cells as $c) {
            if (trim((string) $c) !== '') {
                return false;
            }
        }

        return true;
    }

    private function toAmount(mixed $value): float
    {
        if (is_numeric($value)) {
            return round((float) $value, 2);
        }
        $s = preg_replace('/[^\d.\-]/', '', (string) $value);

        return $s === '' || $s === null ? 0.0 : round((float) $s, 2);
    }

    private function formatDisplayDate(mixed $value): string
    {
        if ($value === null || $value === '') {
            return '';
        }
        try {
            return Carbon::parse(ExcelDate::format($value))->format('Y-m-d');
        } catch (\Throwable $e) {
            return trim((string) $value);
        }
    }

    private function formatDisplayMonth(mixed $value): string
    {
        if ($value === null || $value === '') {
            return '';
        }
        try {
            $formatted = ExcelDate::formatBillingMonth($value, 'Y-m');
            if ($formatted) {
                return $formatted;
            }
            $raw = ExcelDate::format($value);
            $c = Carbon::parse($raw);

            return $c->format('Y-m');
        } catch (\Throwable $e) {
            $s = trim((string) $value);
            if (preg_match('/^\d{4}-\d{2}/', $s)) {
                return substr($s, 0, 7);
            }

            return $s;
        }
    }

    private function parseDisplayDate(string $value): string
    {
        return Carbon::parse($value)->format('Y-m-d');
    }

    private function parseDisplayMonth(string $value): string
    {
        if (preg_match('/^\d{4}-\d{2}$/', $value)) {
            return $value.'-01';
        }

        return Carbon::parse($value)->startOfMonth()->format('Y-m-d');
    }
}
