<?php

namespace App\Imports;

use App\Models\Accounts;
use App\Models\Riders;
use App\Services\Rider\RiderIncentiveVoucherService;
use App\Support\ExcelDate;
use App\Support\GlobalAccounts;
use Illuminate\Support\Collection;
use Illuminate\Validation\ValidationException;
use Maatwebsite\Excel\Concerns\ToCollection;

class ImportRiderIncentive implements ToCollection
{
    private RiderIncentiveVoucherService $incentiveService;

    public function __construct(?RiderIncentiveVoucherService $incentiveService = null)
    {
        $this->incentiveService = $incentiveService ?? new RiderIncentiveVoucherService();
    }

    private function parseDate($value): ?string
    {
        return ExcelDate::format($value);
    }

    public function collection(Collection $rows)
    {
        $incentiveAccountId = (int) GlobalAccounts::id('INCENTIVE_ACCOUNT');
        if ($incentiveAccountId <= 0) {
            throw ValidationException::withMessages([
                'file' => 'Incentive account is not configured.',
            ]);
        }

        $rowNum = 0;
        foreach ($rows as $row) {
            $rowNum++;
            if ($rowNum === 1) {
                continue;
            }

            $cells = $row instanceof Collection ? $row->toArray() : (array) $row;
            $cells = array_values($cells);

            $riderExternalId = trim((string) ($cells[0] ?? ''));
            $billingRaw = $cells[1] ?? null;
            $dateRaw = $cells[2] ?? null;
            $amount = (float) ($cells[3] ?? 0);
            $narration = trim((string) ($cells[4] ?? ''));
            $reference = trim((string) ($cells[5] ?? ''));

            if ($riderExternalId === '' && ($billingRaw === null || $billingRaw === '') && ($dateRaw === null || $dateRaw === '') && $amount == 0.0) {
                continue;
            }

            if ($riderExternalId === '') {
                throw ValidationException::withMessages([
                    'file' => "Row({$rowNum}) - Rider ID is required.",
                ]);
            }

            if (! ($amount > 0)) {
                throw ValidationException::withMessages([
                    'file' => "Row({$rowNum}) - Amount must be greater than zero.",
                ]);
            }

            $billingMonth = $this->parseDate($billingRaw);
            $transDate = $this->parseDate($dateRaw) ?: date('Y-m-d');

            $rider = Riders::where('rider_id', $riderExternalId)->first();
            if (! $rider) {
                throw ValidationException::withMessages([
                    'file' => "Row({$rowNum}) - Rider ID {$riderExternalId} not found.",
                ]);
            }

            $riderAccount = null;
            if (! empty($rider->account_id)) {
                $riderAccount = Accounts::find($rider->account_id);
            }
            if (! $riderAccount) {
                $riderAccount = Accounts::where('ref_id', $rider->id)
                    ->where('ref_name', 'Rider')
                    ->when(auth()->user()?->company_id, function ($q, $companyId) {
                        $q->where('company_id', $companyId);
                    })
                    ->first();
            }
            if (! $riderAccount) {
                throw ValidationException::withMessages([
                    'file' => "Row({$rowNum}) - Rider account not found for {$riderExternalId}.",
                ]);
            }

            $partyNarration = $narration !== '' ? $narration : 'Incentive Amount Received';
            $counterNarration = $narration !== ''
                ? $narration
                : ('Incentive Amount Given to '.($riderAccount->name ?? $rider->name ?? 'Rider'));

            try {
                $this->incentiveService->create([
                    'rider_account_id' => (int) $riderAccount->id,
                    'incentive_account_id' => $incentiveAccountId,
                    'amount' => $amount,
                    'trans_date' => $transDate,
                    'billing_month' => $billingMonth,
                    'branch_id' => $rider->branch_id ?: null,
                    'debit_narration' => $partyNarration,
                    'credit_narration' => $counterNarration,
                    'remarks' => $narration !== '' ? $narration : 'Incentive Amount to Rider',
                    'reference_number' => $reference !== '' ? $reference : null,
                    'custom_field_values' => [],
                ]);
            } catch (\Throwable $e) {
                throw ValidationException::withMessages([
                    'file' => "Row({$rowNum}) - ".$e->getMessage(),
                ]);
            }
        }
    }
}
