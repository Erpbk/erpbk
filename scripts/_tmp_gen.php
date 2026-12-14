<?php

/**
 * Build supplier invoice import sample from the same sources as Create Invoice:
 * active suppliers, internal garages, supplier+garage items.
 *
 * Usage: php scripts/generate-supplier-invoice-sample.php
 */

require __DIR__.'/../vendor/autoload.php';

$app = require __DIR__.'/../bootstrap/app.php';
$app->make(Illuminate\Contracts\Console\Kernel::class)->bootstrap();

use App\Models\Garages;
use App\Models\Items;
use App\Models\Supplier;
use PhpOffice\PhpSpreadsheet\Spreadsheet;
use PhpOffice\PhpSpreadsheet\Style\Alignment;
use PhpOffice\PhpSpreadsheet\Style\Border;
use PhpOffice\PhpSpreadsheet\Style\Fill;
use PhpOffice\PhpSpreadsheet\Writer\Xlsx;

$supplier = Supplier::query()->where('status', 1)->orderBy('id')->first();
$garage = Garages::query()
    ->where('garage_type', 'internal')
    ->where('status', 1)
    ->orderBy('id')
    ->first();

$items = Items::dropdown('supplier')
    ->merge(Items::dropdown('garage'))
    ->unique('id')
    ->values();

if (! $supplier || ! $garage) {
    fwrite(STDERR, "Need at least one active supplier and one internal garage.\n");
    exit(1);
}

if ($items->count() < 1) {
    fwrite(STDERR, "Need at least one supplier/garage item (same pool as Create Invoice).\n");
    exit(1);
}

$itemAt = static fn (int $i) => $items[$i % $items->count()];

$headers = [
    'Invoice_Key',
    'Supplier',
    'Invoice Date',
    'Billing Month',
    'Garage',
    'Description',
    'Item',
    'Qty',
    'Rate',
    'VAT %',
    'Customer Note',
    'Terms',
];

$rows = [
    [
        'INV-001',
        $supplier->name,
        date('Y-m-d'),
        date('Y-m'),
        $garage->name,
        'Stock purchase',
        $itemAt(0)->name,
        10,
        (float) ($itemAt(0)->cost ?: $itemAt(0)->price ?: 25),
        (float) ($itemAt(0)->vat ?: 5),
        'Sample note',
        '',
    ],
    [
        'INV-001',
        $supplier->name,
        date('Y-m-d'),
        date('Y-m'),
        $garage->name,
        'Stock purchase',
        $itemAt(1)->name,
        5,
        (float) ($itemAt(1)->cost ?: $itemAt(1)->price ?: 40),
        (float) ($itemAt(1)->vat ?: 5),
        '',
        '',
    ],
    [
        'INV-002',
        $supplier->name,
        date('Y-m-d', strtotime('-1 day')),
        date('Y-m'),
        $garage->name,
        'Parts refill',
        $itemAt(2)->name,
        2,
        (float) ($itemAt(2)->cost ?: $itemAt(2)->price ?: 100),
        (float) ($itemAt(2)->vat ?: 5),
        '',
        'Net 30',
    ],
];

$ss = new Spreadsheet();
$ws = $ss->getActiveSheet();
$ws->setTitle('Supplier Invoice');
$ws->fromArray([$headers], null, 'A1');
$ws->fromArray($rows, null, 'A2');

$lastCol = 'L';
$lastData = 1 + count($rows);
$ws->getStyle("A1:{$lastCol}1")->applyFromArray([
    'font' => ['bold' => true, 'color' => ['rgb' => 'FFFFFF']],
    'fill' => ['fillType' => Fill::FILL_SOLID, 'startColor' => ['rgb' => '1E4B8E']],
    'alignment' => ['horizontal' => Alignment::HORIZONTAL_CENTER],
]);
$ws->getStyle("A1:{$lastCol}{$lastData}")->applyFromArray([
    'borders' => [
        'allBorders' => [
            'borderStyle' => Border::BORDER_THIN,
            'color' => ['rgb' => 'CBD5E1'],
        ],
    ],
]);
foreach (range('A', $lastCol) as $col) {
    $ws->getColumnDimension($col)->setAutoSize(true);
}

$inst = $ss->createSheet();
$inst->setTitle('Instructions');
$inst->fromArray([
    ['How to use (same as Create Supplier Invoice)'],
    ['1. Keep the header row.'],
    ['2. Same Invoice_Key = one invoice (like multiple item rows on the create form).'],
    ['3. Supplier = exact active supplier name.'],
    ['4. Garage = exact internal garage name.'],
    ['5. Item = exact item name from the Create Invoice item list (supplier/garage items).'],
    ['6. Invoice Date = Y-m-d; Billing Month = Y-m.'],
    ['7. Description is required (same as the form).'],
    ['8. Qty, Rate, VAT % match the item row fields. Customer Note and Terms are optional.'],
    ['9. Preview on the import page — fix red errors before Start Import.'],
], null, 'A1');
$inst->getColumnDimension('A')->setWidth(100);

$dir = __DIR__.'/../public/sample';
if (! is_dir($dir)) {
    mkdir($dir, 0777, true);
}
$out = $dir.'/supplier_invoice_sample.xlsx';
(new Xlsx($ss))->save($out);

echo "Wrote {$out}\n";
echo "Supplier: {$supplier->name}\n";
echo "Garage: {$garage->name}\n";
echo 'Items: '.$items->take(4)->pluck('name')->implode(', ')."\n";
