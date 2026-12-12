<?php

/**
 * Build JV import sample Excel using real Chart of Accounts codes from the DB.
 *
 * Usage: php scripts/generate-jv-import-sample.php
 */

require __DIR__.'/../vendor/autoload.php';

$app = require __DIR__.'/../bootstrap/app.php';
$app->make(Illuminate\Contracts\Console\Kernel::class)->bootstrap();

use App\Models\Accounts;
use PhpOffice\PhpSpreadsheet\Spreadsheet;
use PhpOffice\PhpSpreadsheet\Writer\Xlsx;
use PhpOffice\PhpSpreadsheet\Style\Alignment;
use PhpOffice\PhpSpreadsheet\Style\Border;
use PhpOffice\PhpSpreadsheet\Style\Color;
use PhpOffice\PhpSpreadsheet\Style\Fill;

$parentIds = Accounts::query()
    ->whereNotNull('parent_id')
    ->distinct()
    ->pluck('parent_id')
    ->filter()
    ->all();

$base = Accounts::query()
    ->whereNotNull('account_code')
    ->where('account_code', '!=', '')
    ->where('status', 1)
    ->whereNotIn('id', $parentIds ?: [0])
    ->orderBy('account_code');

$expenses = (clone $base)
    ->where('account_type', 'Expense')
    ->get(['id', 'account_code', 'name', 'branch_id']);

// Prefer expenses that already have a branch (same as manual JV resolve).
$expensesWithBranch = $expenses->filter(fn ($a) => ! empty($a->branch_id))->values();
$expensePool = $expensesWithBranch->isNotEmpty() ? $expensesWithBranch : $expenses->values();

if ($expensePool->count() < 8) {
    fwrite(STDERR, "Not enough active expense accounts in Chart of Accounts to build sample.\n");
    exit(1);
}

$banks = (clone $base)
    ->where('account_type', 'Asset')
    ->where(function ($q) {
        $q->where('account_code', 'like', 'BK%')
            ->orWhere('name', 'like', '%Bank%')
            ->orWhere('name', 'like', '%Petty Cash%')
            ->orWhere('name', 'like', '%Cash In Hand%');
    })
    ->get(['id', 'account_code', 'name', 'branch_id']);

$bankMain = $banks->first(fn ($a) => ! empty($a->branch_id) && stripos((string) $a->name, 'petty') === false)
    ?? $banks->first(fn ($a) => stripos((string) $a->name, 'petty') === false)
    ?? $banks->first();

$petty = $banks->first(fn ($a) => stripos((string) $a->name, 'petty') !== false)
    ?? $bankMain;

$liability = (clone $base)
    ->whereIn('account_type', ['Liability', 'liability'])
    ->where(function ($q) {
        $q->where('name', 'like', '%Payable%')
            ->orWhere('name', 'like', '%Vendor%')
            ->orWhere('account_code', '2495')
            ->orWhere('account_code', '4164')
            ->orWhere('account_code', '2010');
    })
    ->orderBy('account_code')
    ->get(['id', 'account_code', 'name', 'branch_id']);

$payable = $liability->first(fn ($a) => stripos((string) $a->name, 'salary') !== false)
    ?? $liability->first()
    ?? null;

if (! $bankMain) {
    fwrite(STDERR, "No bank/cash account found in Chart of Accounts (BK*).\n");
    exit(1);
}

$code = static fn ($a) => trim((string) $a->account_code);
$name = static fn ($a) => trim((string) $a->name);

$exp = static function (int $i) use ($expensePool) {
    return $expensePool[$i % $expensePool->count()];
};

$bankCode = $code($bankMain);
$pettyCode = $code($petty);
$payableCode = $payable ? $code($payable) : $bankCode;

/*
 * 20 balanced sample JVs using live CoA account_code values.
 * Narrations describe the paired DB account names.
 */
$rows = [];
$specs = [
    // key, date, month, ref, [ [expIdx|null, narration, dr, cr, side: 'exp'|'bank'|'petty'|'pay'] ... ]
    ['JV01', '2026-03-01', '2026-03', 'JV-RENT-001', [
        ['exp', 0, null, 8500, 0],
        ['pay', null, 'Accrued / payable offset', 0, 8500],
    ]],
    ['JV02', '2026-03-02', '2026-03', 'JV-BANK-002', [
        ['exp', 1, null, 125.75, 0],
        ['bank', null, 'Paid from operating bank', 0, 125.75],
    ]],
    ['JV03', '2026-03-03', '2026-03', 'JV-EXP-003', [
        ['exp', 2, null, 340, 0],
        ['exp', 3, null, 160, 0],
        ['petty', null, 'Paid from petty cash', 0, 500],
    ]],
    ['JV04', '2026-03-04', '2026-03', 'JV-TRF-004', [
        ['petty', null, 'Petty cash top-up received', 15000, 0],
        ['bank', null, 'Transfer out of main bank', 0, 15000],
    ]],
    ['JV05', '2026-03-05', '2026-03', 'JV-UTIL-005', [
        ['exp', 4, null, 2750.5, 0],
        ['bank', null, 'Utility paid via bank', 0, 2750.5],
    ]],
    ['JV06', '2026-03-05', '2026-03', 'JV-UTIL-006', [
        ['exp', 5, null, 899, 0],
        ['bank', null, 'Paid via bank', 0, 899],
    ]],
    ['JV07', '2026-03-06', '2026-03', 'JV-FUEL-007', [
        ['exp', 6, null, 4200, 0],
        ['bank', null, 'Fuel / ops paid from bank', 0, 4200],
    ]],
    ['JV08', '2026-03-07', '2026-03', 'JV-MNT-008', [
        ['exp', 7, null, 650, 0],
        ['exp', 8, null, 980, 0],
        ['bank', null, 'Workshop payment via bank', 0, 1630],
    ]],
    ['JV09', '2026-03-08', '2026-03', 'JV-EXP-009', [
        ['exp', 9, null, 245.25, 0],
        ['petty', null, 'Paid from petty cash', 0, 245.25],
    ]],
    ['JV10', '2026-03-09', '2026-03', 'JV-INS-010', [
        ['exp', 10, null, 12500, 0],
        ['bank', null, 'Paid from bank', 0, 12500],
    ]],
    ['JV11', '2026-03-10', '2026-03', 'JV-HR-011', [
        ['exp', 11, null, 780, 0],
        ['petty', null, 'Paid from petty cash', 0, 780],
    ]],
    ['JV12', '2026-03-11', '2026-03', 'JV-MKT-012', [
        ['exp', 12, null, 3500, 0],
        ['bank', null, 'Ads / marketing charged to bank', 0, 3500],
    ]],
    ['JV13', '2026-03-12', '2026-03', 'JV-PROF-013', [
        ['exp', 13, null, 6000, 0],
        ['pay', null, 'Accrued fees payable', 0, 6000],
    ]],
    ['JV14', '2026-03-13', '2026-03', 'JV-IT-014', [
        ['exp', 14, null, 1120, 0],
        ['bank', null, 'Charged to bank', 0, 1120],
    ]],
    ['JV15', '2026-03-14', '2026-03', 'JV-EXP-015', [
        ['exp', 15, null, 420, 0],
        ['exp', 16, null, 180, 0],
        ['exp', 17, null, 95, 0],
        ['petty', null, 'Supplies paid from petty cash', 0, 695],
    ]],
    ['JV16', '2026-03-15', '2026-03', 'JV-HR-016', [
        ['exp', 18, null, 2000, 0],
        ['bank', null, 'Paid from bank', 0, 2000],
    ]],
    ['JV17', '2026-03-16', '2026-03', 'JV-RTA-017', [
        ['exp', 19, null, 1860.4, 0],
        ['bank', null, 'Paid from bank', 0, 1860.4],
    ]],
    ['JV18', '2026-03-17', '2026-03', 'JV-HR-018', [
        ['exp', 20, null, 4500, 0],
        ['bank', null, 'Vendor paid via bank', 0, 4500],
    ]],
    ['JV19', '2026-03-18', '2026-03', 'JV-UTIL-019', [
        ['exp', 21, null, 610.9, 0],
        ['bank', null, 'Paid from bank', 0, 610.9],
    ]],
    ['JV20', '2026-03-20', '2026-03', 'JV-EXP-020', [
        ['exp', 22, null, 135, 0],
        ['exp', 23, null, 265, 0],
        ['exp', 24, null, 900, 0],
        ['bank', null, 'March ops expenses paid from bank', 0, 1300],
    ]],
];

$usedCodes = [];
foreach ($specs as [$key, $date, $month, $ref, $lines]) {
    foreach ($lines as $line) {
        [$kind, $idx, $narrationOverride, $dr, $cr] = $line;
        if ($kind === 'exp') {
            $acc = $exp((int) $idx);
            $acctCode = $code($acc);
            $narration = $narrationOverride ?: ($name($acc).' — '.$month);
        } elseif ($kind === 'bank') {
            $acctCode = $bankCode;
            $narration = $narrationOverride ?: ($name($bankMain));
        } elseif ($kind === 'petty') {
            $acctCode = $pettyCode;
            $narration = $narrationOverride ?: ($name($petty));
        } else { // pay
            $acctCode = $payableCode;
            $narration = $narrationOverride ?: ($payable ? $name($payable) : 'Payable');
        }
        $usedCodes[$acctCode] = true;
        $rows[] = [$key, $date, $month, $ref, $acctCode, $narration, $dr, $cr];
    }
}

$ss = new Spreadsheet();
$sh = $ss->getActiveSheet();
$sh->setTitle('JV Import');

$sh->setCellValue('A1', 'Journal Voucher Import Sample — 20 vouchers (live CoA codes)');
$sh->setCellValue(
    'A2',
    'Account Codes are filled from your Chart of Accounts. Group rows by JV_Key (same key = one voucher). Σ Dr must equal Σ Cr. Branch is auto-resolved from line accounts (same as manual JV). Bank='.$bankCode.' ('.$name($bankMain).'); Petty='.$pettyCode.' ('.$name($petty).').'
);
$sh->mergeCells('A1:H1');
$sh->mergeCells('A2:H2');
$sh->getStyle('A1')->getFont()->setBold(true)->setSize(14)->getColor()->setRGB('1E4B8E');
$sh->getStyle('A2')->getFont()->setSize(10)->getColor()->setRGB('64748B');
$sh->getStyle('A2')->getAlignment()->setWrapText(true);
$sh->getRowDimension(2)->setRowHeight(48);

$headers = ['JV_Key', 'Date', 'Billing Month', 'Reference', 'Account Code', 'Narration', 'Dr', 'Cr'];
$col = 'A';
foreach ($headers as $h) {
    $sh->setCellValue($col.'3', $h);
    $col++;
}
$sh->getStyle('A3:H3')->getFont()->setBold(true)->setColor(new Color('FFFFFF'));
$sh->getStyle('A3:H3')->getFill()->setFillType(Fill::FILL_SOLID)->getStartColor()->setRGB('2F5FCF');
$sh->getStyle('A3:H3')->getAlignment()->setHorizontal(Alignment::HORIZONTAL_CENTER);

$r = 4;
foreach ($rows as $row) {
    $sh->fromArray($row, null, 'A'.$r);
    $r++;
}

foreach (range('A', 'H') as $c) {
    $sh->getColumnDimension($c)->setAutoSize(true);
}
$sh->getStyle('G4:H'.($r - 1))->getNumberFormat()->setFormatCode('#,##0.00');
$sh->getStyle('A4:H'.($r - 1))->getBorders()->getAllBorders()->setBorderStyle(Border::BORDER_THIN)->getColor()->setRGB('D5DEEC');

$ss->setActiveSheetIndex(0);
$dir = __DIR__.'/../public/sample';
if (! is_dir($dir)) {
    mkdir($dir, 0777, true);
}
$candidates = [
    $dir.'/jv_import_sample.xlsx',
    $dir.'/jv_import_sample_20.xlsx',
    $dir.'/voucher_jv_import_sample.xlsx',
];
$written = [];
foreach ($candidates as $candidate) {
    try {
        (new Xlsx($ss))->save($candidate);
        $written[] = $candidate;
    } catch (Throwable $e) {
        // File may be locked open in Excel/IDE — try next name.
    }
}
if ($written === []) {
    fwrite(STDERR, "Could not write sample file (all paths locked).\n");
    exit(1);
}

$path = $written[0];
echo $path.' ('.filesize($path)." bytes) rows=".count($rows)
    .' unique_codes='.count($usedCodes)
    .' bank='.$bankCode
    .' petty='.$pettyCode
    .' payable='.$payableCode
    ."\n";
echo 'WRITTEN: '.implode(' | ', array_map('basename', $written))."\n";
echo 'CODES: '.implode(', ', array_keys($usedCodes))."\n";
