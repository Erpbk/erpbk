<?php

namespace App\Services\Voucher;

use App\Helpers\Account;
use App\Models\Accounts;
use App\Models\Vouchers;
use App\Services\TransactionService;
use App\Support\ExcelDate;
use App\Support\VoucherAccountKind;
use Carbon\Carbon;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\DB;
use PhpOffice\PhpSpreadsheet\IOFactory;

/**
 * Multi-line Journal Voucher Excel import.
 * Rows share JV_Key → one voucher; Σ Dr must equal Σ Cr per key.
 */
final class VoucherJvImportService
{
    /**
     * @return array{
     *   rows: list<array<string,mixed>>,
     *   vouchers: list<array<string,mixed>>,
     *   counts: array{lines:int,vouchers:int,ok:int,err:int}
     * }
     */
    public function preview(UploadedFile $file): array
    {
        return $this->annotate($this->parseFile($file));
    }

    /**
     * Collect human-readable blocking errors (accounts missing, unbalanced JVs, etc.).
     *
     * @param  array{rows?:list<array>,vouchers?:list<array>,counts?:array}  $annotated
     * @return list<string>
     */
    public function blockingErrors(array $annotated): array
    {
        $errors = [];
        $missingAccounts = [];

        foreach ($annotated['rows'] ?? [] as $i => $row) {
            $line = $i + 1;
            $rowErrors = is_array($row['errors'] ?? null) ? $row['errors'] : [];
            if (isset($rowErrors['account'])) {
                $code = trim((string) ($row['account_code'] ?? ''));
                if ($code !== '') {
                    $missingAccounts[$code] = true;
                }
                $errors[] = 'Line '.$line.' ('.($row['key'] ?? '—').'): '.$rowErrors['account']
                    .($code !== '' ? ' ['.$code.']' : '');
            } elseif (! empty($rowErrors)) {
                $errors[] = 'Line '.$line.' ('.($row['key'] ?? '—').'): '.implode('; ', array_values($rowErrors));
            }
        }

        foreach ($annotated['vouchers'] ?? [] as $voucher) {
            if (empty($voucher['errors'])) {
                continue;
            }
            $key = (string) ($voucher['key'] ?? 'JV');
            foreach ($voucher['errors'] as $msg) {
                // Skip generic "N line error(s)" — already listed per line above.
                if (preg_match('/^\d+\s+line error/', (string) $msg)) {
                    continue;
                }
                $errors[] = $key.': '.$msg;
            }
        }

        if ($missingAccounts !== []) {
            array_unshift(
                $errors,
                'Missing Chart of Accounts code(s): '.implode(', ', array_keys($missingAccounts))
            );
        }

        return array_values(array_unique($errors));
    }

    /**
     * @param  list<array<string,mixed>>  $rows
     * @return array{created:int,skipped:int,errors:list<string>,voucher_keys:list<string>}
     */
    public function commit(array $rows): array
    {
        $annotated = $this->annotate($rows);
        $blocking = $this->blockingErrors($annotated);
        if ($blocking !== [] || (int) ($annotated['counts']['err'] ?? 0) > 0) {
            return [
                'created' => 0,
                'skipped' => (int) ($annotated['counts']['vouchers'] ?? 0),
                'errors' => $blocking !== [] ? $blocking : ['Import blocked: fix all preview errors first.'],
                'voucherKeys' => [],
                'blocked' => true,
            ];
        }

        $byKey = [];
        foreach ($annotated['vouchers'] as $voucher) {
            $byKey[$voucher['key']] = $voucher;
        }

        $created = 0;
        $skipped = 0;
        $errors = [];
        $voucherKeys = [];

        foreach ($byKey as $key => $voucher) {
            if (! empty($voucher['errors'])) {
                // Should not happen after blocking check — abort remaining work.
                return [
                    'created' => 0,
                    'skipped' => count($byKey),
                    'errors' => array_merge(
                        ['Import blocked: one or more vouchers still have errors.'],
                        $this->blockingErrors($annotated)
                    ),
                    'voucherKeys' => [],
                    'blocked' => true,
                ];
            }

            try {
                DB::transaction(function () use ($voucher, $key, &$created, &$voucherKeys) {
                    $transCode = Account::trans_code();
                    $date = $voucher['date_iso'];
                    $billingMonth = $voucher['month_iso'];
                    $branchId = (int) ($voucher['branch_id'] ?? 0);
                    if ($branchId <= 0) {
                        throw new \RuntimeException('Branch could not be resolved from accounts.');
                    }
                    $amount = (float) $voucher['total_dr'];

                    $ret = Vouchers::create([
                        'remarks' => 'Journal Voucher',
                        'amount' => $amount,
                        'payment_type' => 0,
                        'voucher_type' => 'JV',
                        'posting_date' => $date,
                        'trans_date' => $date,
                        'billing_month' => $billingMonth,
                        'reference_number' => $voucher['reference'],
                        'Created_By' => auth()->id(),
                        'trans_code' => $transCode,
                        'branch_id' => $branchId,
                        'custom_field_values' => [],
                    ]);

                    $tx = new TransactionService();
                    foreach ($voucher['lines'] as $line) {
                        $dr = (float) ($line['dr'] ?? 0);
                        $cr = (float) ($line['cr'] ?? 0);
                        if ($dr <= 0 && $cr <= 0) {
                            continue;
                        }
                        $payload = [
                            'account_id' => (int) $line['account_id'],
                            'reference_id' => $ret->id,
                            'reference_type' => 'Voucher',
                            'trans_code' => $transCode,
                            'trans_date' => $date,
                            'narration' => (string) ($line['narration'] ?? ''),
                            'billing_month' => $billingMonth,
                            'branch_id' => $branchId,
                        ];
                        if ($dr > 0) {
                            $payload['debit'] = $dr;
                        }
                        if ($cr > 0) {
                            $payload['credit'] = $cr;
                        }
                        $tx->recordTransaction($payload);
                    }

                    $created++;
                    $voucherKeys[] = $key;
                });
            } catch (\Throwable $e) {
                $skipped++;
                $errors[] = $key.': '.$e->getMessage();
            }
        }

        return compact('created', 'skipped', 'errors', 'voucherKeys');
    }

    /**
     * @return list<array<string,mixed>>
     */
    private function parseFile(UploadedFile $file): array
    {
        // Read via PhpSpreadsheet so we never pick up the Instructions sheet.
        // (Maatwebsite ToCollection can overwrite with the last worksheet.)
        $spreadsheet = IOFactory::load($file->getRealPath());
        $sheet = $this->resolveDataSheet($spreadsheet);
        $raw = $sheet->toArray(null, true, true, false);

        $headerIndex = $this->findHeaderRowIndex($raw);
        $parsed = [];

        foreach ($raw as $index => $row) {
            if ($headerIndex !== null && $index <= $headerIndex) {
                continue;
            }
            if ($headerIndex === null && $index < 3) {
                continue;
            }

            $cells = array_values(is_array($row) ? $row : (array) $row);
            if ($this->rowIsEmpty($cells)) {
                continue;
            }

            $first = trim((string) ($cells[0] ?? ''));
            $firstLower = strtolower($first);
            if ($firstLower === 'jv_key' || $firstLower === 'jv key') {
                continue;
            }
            // Skip Instructions-sheet / help rows that leaked in
            if ($this->looksLikeInstructionRow($first, $cells)) {
                continue;
            }

            // Columns: JV_Key | Date | Billing Month | Reference | Account Code | Narration | Dr | Cr
            $parsed[] = [
                'key' => $first,
                'date' => $this->formatDisplayDate($cells[1] ?? null),
                'month' => $this->formatDisplayMonth($cells[2] ?? null),
                'reference' => trim((string) ($cells[3] ?? '')),
                'account_code' => trim((string) ($cells[4] ?? '')),
                'narration' => trim((string) ($cells[5] ?? '')),
                'dr' => $this->toAmount($cells[6] ?? 0),
                'cr' => $this->toAmount($cells[7] ?? 0),
            ];
        }

        return $parsed;
    }

    /**
     * Prefer sheet titled "JV Import", else the sheet that contains a JV_Key header.
     */
    private function resolveDataSheet(\PhpOffice\PhpSpreadsheet\Spreadsheet $spreadsheet): \PhpOffice\PhpSpreadsheet\Worksheet\Worksheet
    {
        foreach ($spreadsheet->getWorksheetIterator() as $ws) {
            $title = strtolower(trim((string) $ws->getTitle()));
            if (in_array($title, ['jv import', 'jv_import', 'import', 'data'], true)) {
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
            $first = strtolower(trim((string) ($cells[0] ?? '')));
            if ($first === 'jv_key' || $first === 'jv key') {
                return (int) $i;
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
        // "1. Keep header..." / "How to use..."
        if (preg_match('/^\d+\.\s/', $first)) {
            return true;
        }
        if (preg_match('/^(how to use|columns:|voucher summary|sample groups)/i', $first)) {
            return true;
        }
        // Instruction rows are usually a single long cell with no amounts
        $dr = $this->toAmount($cells[6] ?? 0);
        $cr = $this->toAmount($cells[7] ?? 0);
        $hasDate = trim((string) ($cells[1] ?? '')) !== '';
        if ($dr <= 0 && $cr <= 0 && ! $hasDate && strlen($first) > 40) {
            return true;
        }

        return false;
    }

    /**
     * @param  list<array<string,mixed>>  $rows
     * @return array{
     *   rows: list<array<string,mixed>>,
     *   vouchers: list<array<string,mixed>>,
     *   counts: array{lines:int,vouchers:int,ok:int,err:int}
     * }
     */
    private function annotate(array $rows): array
    {
        $codes = collect($rows)->pluck('account_code')->filter()->unique()->values()->all();
        $accounts = collect();
        if ($codes !== []) {
            $accounts = Accounts::query()
                ->where(function ($q) use ($codes) {
                    foreach ($codes as $code) {
                        $q->orWhereRaw('LOWER(TRIM(account_code)) = ?', [strtolower(trim((string) $code))]);
                    }
                })
                ->get(['id', 'account_code', 'name', 'status'])
                ->keyBy(fn ($a) => strtolower(trim((string) $a->account_code)));
        }

        $groups = [];
        $outRows = [];
        foreach ($rows as $i => $row) {
            $errors = [];
            $key = trim((string) ($row['key'] ?? ''));
            $code = trim((string) ($row['account_code'] ?? ''));
            $dr = $this->toAmount($row['dr'] ?? 0);
            $cr = $this->toAmount($row['cr'] ?? 0);

            if ($key === '') {
                $errors['key'] = 'JV_Key required';
            }
            if (trim((string) ($row['date'] ?? '')) === '') {
                $errors['date'] = 'Date required';
            }
            if (trim((string) ($row['month'] ?? '')) === '') {
                $errors['month'] = 'Billing month required';
            }
            if (trim((string) ($row['reference'] ?? '')) === '') {
                $errors['reference'] = 'Reference required';
            }
            if ($code === '') {
                $errors['account'] = 'Account code required';
            }
            if ($dr <= 0 && $cr <= 0) {
                $errors['amount'] = 'Dr or Cr amount required';
            }
            if ($dr > 0 && $cr > 0) {
                $errors['amount'] = 'Use Dr or Cr, not both';
            }

            $account = $code !== '' ? ($accounts[strtolower($code)] ?? null) : null;
            if ($code !== '' && ! $account) {
                $errors['account'] = 'Account code not found in Chart of Accounts';
            } elseif ($account && isset($account->status) && (int) $account->status === 0) {
                $errors['account'] = 'Account is inactive in Chart of Accounts';
            }

            $line = [
                'key' => $key,
                'date' => (string) ($row['date'] ?? ''),
                'month' => (string) ($row['month'] ?? ''),
                'reference' => (string) ($row['reference'] ?? ''),
                'account_code' => $code,
                'account_id' => $account?->id,
                'account_name' => $account ? trim(($account->account_code ?? '').' - '.($account->name ?? '')) : null,
                'narration' => (string) ($row['narration'] ?? ''),
                'dr' => $dr,
                'cr' => $cr,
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
                    'date' => $line['date'],
                    'month' => $line['month'],
                    'reference' => $line['reference'],
                    'lines' => [],
                    'errors' => [],
                ];
            }
            $groups[$key]['lines'][] = $line;
        }

        $fallbackBranch = $this->fallbackBranchId();

        $vouchers = [];
        $ok = 0;
        $err = 0;
        foreach ($groups as $key => $group) {
            $groupErrors = [];
            $totalDr = 0.0;
            $totalCr = 0.0;
            $lineErr = 0;

            $dates = [];
            $months = [];
            $refs = [];
            $creditAccountIds = [];
            $debitAccountIds = [];
            foreach ($group['lines'] as $line) {
                $totalDr += (float) $line['dr'];
                $totalCr += (float) $line['cr'];
                if (! $line['ok']) {
                    $lineErr++;
                }
                $dates[$line['date']] = true;
                $months[$line['month']] = true;
                $refs[$line['reference']] = true;
                $aid = (int) ($line['account_id'] ?? 0);
                if ($aid > 0) {
                    if ((float) $line['cr'] > 0) {
                        $creditAccountIds[] = $aid;
                    }
                    if ((float) $line['dr'] > 0) {
                        $debitAccountIds[] = $aid;
                    }
                }
            }

            // Same as manual JV: resolve from accounts (prefer credit / bank side first).
            $accountIdsForBranch = array_values(array_unique(array_merge($creditAccountIds, $debitAccountIds)));
            $branchId = VoucherAccountKind::resolveVoucherBranchId($accountIdsForBranch, $fallbackBranch);

            if ($lineErr > 0) {
                $groupErrors[] = $lineErr.' line error(s)';
            }
            if (count($dates) > 1) {
                $groupErrors[] = 'Date must be the same for all lines';
            }
            if (count($months) > 1) {
                $groupErrors[] = 'Billing month must be the same for all lines';
            }
            if (count($refs) > 1) {
                $groupErrors[] = 'Reference must be the same for all lines';
            }
            if (round($totalDr, 2) !== round($totalCr, 2) || $totalDr <= 0) {
                $groupErrors[] = 'Dr total ('.number_format($totalDr, 2).') must equal Cr total ('.number_format($totalCr, 2).')';
            }
            if (! $branchId) {
                $groupErrors[] = 'Could not resolve branch from line accounts (same as manual JV)';
            }

            $dateIso = null;
            $monthIso = null;
            try {
                $dateIso = $this->parseDisplayDate($group['date']);
            } catch (\Throwable $e) {
                $groupErrors[] = 'Invalid date';
            }
            try {
                $monthIso = $this->parseDisplayMonth($group['month']);
            } catch (\Throwable $e) {
                $groupErrors[] = 'Invalid billing month';
            }

            $isOk = $groupErrors === [];
            if ($isOk) {
                $ok++;
            } else {
                $err++;
            }

            $vouchers[] = [
                'key' => $key,
                'date' => $group['date'],
                'month' => $group['month'],
                'branch_id' => $branchId ? (int) $branchId : null,
                'reference' => $group['reference'],
                'date_iso' => $dateIso,
                'month_iso' => $monthIso,
                'total_dr' => round($totalDr, 2),
                'total_cr' => round($totalCr, 2),
                'line_count' => count($group['lines']),
                'lines' => $group['lines'],
                'errors' => $groupErrors,
                'ok' => $isOk,
            ];
        }

        return [
            'rows' => $outRows,
            'vouchers' => $vouchers,
            'counts' => [
                'lines' => count($outRows),
                'vouchers' => count($vouchers),
                'ok' => $ok,
                'err' => $err,
            ],
        ];
    }

    private function fallbackBranchId(): ?int
    {
        $user = auth()->user();
        if (! $user) {
            return null;
        }
        $ids = $user->branch_ids ?? [];
        if (is_string($ids)) {
            $decoded = json_decode($ids, true);
            $ids = is_array($decoded) ? $decoded : [];
        }
        if (! is_array($ids) || $ids === []) {
            return null;
        }
        $first = (int) reset($ids);

        return $first > 0 ? $first : null;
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
