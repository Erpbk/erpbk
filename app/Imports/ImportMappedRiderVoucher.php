<?php

namespace App\Imports;

use App\Helpers\Account;
use App\Models\Accounts;
use App\Models\Riders;
use App\Models\Vouchers;
use App\Services\TransactionService;
use App\Support\ExcelDate;
use App\Support\ExcelSlashDateFormat;
use Carbon\Carbon;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;
use Maatwebsite\Excel\Concerns\ToCollection;

class ImportMappedRiderVoucher implements ToCollection
{
    protected array $columnMap;

    protected int $headerRowsToSkip;

    protected string $voucherCode;

    protected string $voucherLabel;

    /** @var string ExcelSlashDateFormat::ORDER_DMY|ORDER_MDY */
    protected string $slashDateOrder = ExcelSlashDateFormat::ORDER_DMY;

    public int $importedCount = 0;

    public int $skippedOtherVoucherCount = 0;

    /** @var array<int, string> */
    public array $skippedLog = [];

    public function __construct(array $columnMap, int $headerRowsToSkip, string $voucherCode, string $voucherLabel)
    {
        $this->columnMap = $columnMap ?: self::defaultColumnMap();
        $this->headerRowsToSkip = max(0, $headerRowsToSkip);
        $this->voucherCode = strtoupper(trim($voucherCode));
        $this->voucherLabel = $voucherLabel !== '' ? $voucherLabel : $this->voucherCode;
    }

    /**
     * Default columns matching public/sample/rider_voucher_sample.xlsx.
     *
     * @return array<string, int>
     */
    public static function defaultColumnMap(): array
    {
        return [
            'rider_id' => 1,
            'billing_month' => 2,
            'trans_date' => 3,
            'amount' => 4,
            'voucher_type' => 5,
            'description' => 6,
            'account_code' => 7,
        ];
    }

    private function cell($row, string $key)
    {
        $col = $this->columnMap[$key] ?? null;
        if ($col === null || $col === '') {
            return null;
        }

        return $row[((int) $col) - 1] ?? null;
    }

    private function isMapped(string $key): bool
    {
        $col = $this->columnMap[$key] ?? null;

        return $col !== null && $col !== '';
    }

    private function isBlank($value): bool
    {
        return $value === null || (is_string($value) && trim((string) $value) === '');
    }

    public function collection(Collection $rows)
    {
        if ($rows->isEmpty()) {
            return;
        }

        $this->slashDateOrder = $this->detectSheetSlashDateOrder($rows);

        foreach ($rows->skip($this->headerRowsToSkip) as $rowIndex => $row) {
            $excelRow = is_numeric($rowIndex)
                ? ((int) $rowIndex + 1)
                : ($this->importedCount + count($this->skippedLog) + $this->headerRowsToSkip + 1);

            $riderIdRaw = $this->cell($row, 'rider_id');
            $billingRaw = $this->isMapped('billing_month') ? $this->cell($row, 'billing_month') : null;
            $dateRaw = $this->cell($row, 'trans_date');
            $amountRaw = $this->cell($row, 'amount');
            $typeRaw = $this->isMapped('voucher_type') ? $this->cell($row, 'voucher_type') : null;
            $descriptionRaw = $this->isMapped('description') ? $this->cell($row, 'description') : null;
            $accountRaw = $this->cell($row, 'account_code');

            if (
                $this->isBlank($riderIdRaw)
                && $this->isBlank($billingRaw)
                && $this->isBlank($dateRaw)
                && $this->isBlank($amountRaw)
                && $this->isBlank($typeRaw)
                && $this->isBlank($descriptionRaw)
                && $this->isBlank($accountRaw)
            ) {
                continue;
            }

            if ($this->isMapped('voucher_type') && ! $this->isBlank($typeRaw)) {
                $rowCode = $this->normalizeVoucherType((string) $typeRaw);
                if ($rowCode !== $this->voucherCode) {
                    $this->skippedOtherVoucherCount++;
                    continue;
                }
            }

            try {
                DB::beginTransaction();

                if ($this->isBlank($riderIdRaw)) {
                    throw new \RuntimeException('Rider ID is missing.');
                }
                if ($this->isBlank($dateRaw)) {
                    throw new \RuntimeException('Date is missing.');
                }
                if ($this->isBlank($amountRaw)) {
                    throw new \RuntimeException('Amount is missing.');
                }
                if ($this->isBlank($accountRaw)) {
                    throw new \RuntimeException('Account code is missing.');
                }

                $amount = round((float) str_replace([',', ' '], '', (string) $amountRaw), 2);
                if ($amount < 0.01) {
                    throw new \RuntimeException('Amount must be greater than 0.');
                }

                $transDate = ExcelDate::parse($dateRaw, $this->slashDateOrder);
                if (! $transDate) {
                    throw new \RuntimeException('Date is invalid.');
                }

                $billingMonth = date('Y-m-01');
                if (! $this->isBlank($billingRaw)) {
                    $parsedBilling = ExcelDate::parseBillingMonth($billingRaw, $this->slashDateOrder);
                    if (! $parsedBilling) {
                        throw new \RuntimeException('Billing month is invalid.');
                    }
                    $billingMonth = $parsedBilling->format('Y-m-01');
                }

                $rider = Riders::where('rider_id', trim((string) $riderIdRaw))->first();
                if (! $rider) {
                    throw new \RuntimeException('Rider ID '.trim((string) $riderIdRaw).' was not found.');
                }

                $riderAccount = $this->riderAccount($rider);
                if (! $riderAccount) {
                    throw new \RuntimeException('Rider '.trim((string) $riderIdRaw).' has no account.');
                }

                $account = $this->findAccount(trim((string) $accountRaw));
                if (! $account) {
                    throw new \RuntimeException('Account '.trim((string) $accountRaw).' was not found.');
                }

                $narration = $this->isBlank($descriptionRaw)
                    ? $this->voucherLabel.' for rider '.$rider->rider_id
                    : trim((string) $descriptionRaw);

                $this->createVoucher($rider, $riderAccount, $account, $amount, $transDate, $billingMonth, $narration);

                DB::commit();
                $this->importedCount++;
            } catch (\Throwable $e) {
                DB::rollBack();
                $this->skippedLog[] = 'Row '.$excelRow.': '.$e->getMessage();
            }
        }
    }

    private function createVoucher(
        Riders $rider,
        Accounts $riderAccount,
        Accounts $account,
        float $amount,
        Carbon $transDate,
        string $billingMonth,
        string $narration
    ): void {
        $transCode = Account::trans_code();
        $date = $transDate->format('Y-m-d');

        $voucher = Vouchers::create([
            'trans_date' => $date,
            'posting_date' => $date,
            'billing_month' => $billingMonth,
            'payment_to' => $riderAccount->id,
            'payment_from' => $account->id,
            'payment_type' => 0,
            'voucher_type' => $this->voucherCode,
            'amount' => $amount,
            'remarks' => $narration,
            'ref_id' => $rider->id,
            'rider_id' => $rider->id,
            'trans_code' => $transCode,
            'Created_By' => auth()->id(),
            'status' => 1,
            'custom_field_values' => [],
            'branch_id' => $rider->branch_id,
        ]);

        $tx = new TransactionService();
        $tx->recordTransaction([
            'account_id' => $riderAccount->id,
            'reference_id' => $voucher->id,
            'reference_type' => $this->voucherCode,
            'trans_code' => $transCode,
            'trans_date' => $date,
            'narration' => $narration,
            'debit' => $amount,
            'billing_month' => $billingMonth,
            'branch_id' => $rider->branch_id,
        ]);
        $tx->recordTransaction([
            'account_id' => $account->id,
            'reference_id' => $voucher->id,
            'reference_type' => $this->voucherCode,
            'trans_code' => $transCode,
            'trans_date' => $date,
            'narration' => $narration,
            'credit' => $amount,
            'billing_month' => $billingMonth,
            'branch_id' => $rider->branch_id,
        ]);
    }

    private function riderAccount(Riders $rider): ?Accounts
    {
        if (! empty($rider->account_id)) {
            $account = Accounts::find($rider->account_id);
            if ($account) {
                return $account;
            }
        }

        return Accounts::where('ref_id', $rider->id)
            ->where('ref_name', 'Rider')
            ->where('company_id', auth()->user()->company_id)
            ->first();
    }

    private function findAccount(string $raw): ?Accounts
    {
        $account = Accounts::where('account_code', $raw)->first();
        if ($account) {
            return $account;
        }

        if (ctype_digit($raw)) {
            return Accounts::find((int) $raw);
        }

        return null;
    }

    private function normalizeVoucherType(string $raw): string
    {
        $value = strtoupper(trim($raw));
        $aliases = [
            'ADVANCE LOAN' => 'AL',
            'ADVANCE PAYMENT' => 'AL',
            'PAYMENT VOUCHER' => 'PAY',
            'SALARY PAYMENT' => 'PAY',
            'INCENTIVE' => 'INC',
            'INCENTIVE VOUCHER' => 'INC',
            'VENDOR CHARGES' => 'VC',
            'VENDOR CHARGES VOUCHER' => 'VC',
            'PENALTY' => 'PN',
            'PENALTY VOUCHER' => 'PN',
            'COD VOUCHER' => 'COD',
            'INVENTORY LOSS' => 'IL',
        ];

        return $aliases[$value] ?? $value;
    }

    private function detectSheetSlashDateOrder(Collection $rows): string
    {
        $samples = [];
        foreach ($rows->take(80) as $row) {
            foreach (['billing_month', 'trans_date'] as $key) {
                if ($this->isMapped($key)) {
                    $samples[] = $this->cell($row, $key);
                }
            }
        }

        return ExcelSlashDateFormat::detectOrder($samples);
    }
}
