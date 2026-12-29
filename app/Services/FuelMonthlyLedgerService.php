<?php

namespace App\Services;

use App\Helpers\Account;
use App\Models\FuelCards;
use App\Models\FuelData;
use App\Models\Riders;
use App\Models\Transactions;
use App\Support\GlobalAccounts;
use Carbon\Carbon;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\Log;

/**
 * Posts one set of ledger entries per rider + billing month from fuel_data totals.
 * Individual fuel_data rows remain for invoice line items; ledger uses monthly aggregates.
 */
class FuelMonthlyLedgerService
{
    public const SERVICE_CHARGE_NARRATION = 'Monthly service charges for fuel transactions';

    public const MANUAL_SERVICE_CHARGE_NARRATION = 'Monthly service charges for fuel transactions.';

    /**
     * Resolve monthly service charge from a fuel card's service_charges field.
     */
    public static function resolveFromCard(?FuelCards $card): float
    {
        if (! $card) {
            return 0.0;
        }

        $raw = $card->getAttributes()['service_charges'] ?? null;
        if ($raw === null || $raw === '') {
            return 0.0;
        }

        return max(0.0, (float) $raw);
    }

    /**
     * Resolve monthly service charge from fuel rows.
     * Each distinct card used in the month is considered once; the highest card charge wins.
     *
     * @param  Collection<int, FuelData>|iterable<int, FuelData>  $rows
     */
    public static function resolveFromRows($rows): float
    {
        $highest = 0.0;
        $seenCards = [];
        $cardCache = [];

        foreach ($rows as $row) {
            $cardNo = trim((string) ($row->card_no ?? ''));
            if ($cardNo !== '' && isset($seenCards[$cardNo])) {
                continue;
            }

            $card = $row->card ?? null;
            if (! $card && $cardNo !== '') {
                if (! array_key_exists($cardNo, $cardCache)) {
                    $cardCache[$cardNo] = FuelCards::where('card_number', $cardNo)->first();
                }
                $card = $cardCache[$cardNo];
            }

            if ($cardNo !== '') {
                $seenCards[$cardNo] = true;
            }

            $highest = max($highest, self::resolveFromCard($card));
        }

        return $highest;
    }

    /**
     * Highest used-card service charge for one rider billing month.
     */
    public static function resolveForRiderMonth(int $riderId, $billingMonth): float
    {
        $billingMonthDate = Carbon::parse($billingMonth)->startOfMonth()->toDateString();

        return self::resolveFromRows(
            self::constrainBillingMonth(
                FuelData::with('card')->where('rider_id', $riderId),
                $billingMonthDate
            )->get()
        );
    }

    /**
     * Keep a posted amount only when it was entered manually.
     * Otherwise use the highest service charge among cards used that month.
     *
     * @param  Collection<int, FuelData>|iterable<int, FuelData>  $rows
     */
    public static function resolvePostedOrHighest(?float $postedAmount, $rows, bool $manual = false): float
    {
        if ($postedAmount !== null && $manual) {
            return round(max(0.0, $postedAmount), 2);
        }

        return self::resolveFromRows($rows);
    }

    public static function isManualServiceChargeNarration(?string $narration): bool
    {
        return rtrim((string) $narration) === self::MANUAL_SERVICE_CHARGE_NARRATION;
    }

    /**
     * Posted monthly service charge for a rider-month, or null when none is on the ledger.
     */
    public static function postedServiceCharge(int $riderId, $billingMonth): ?float
    {
        $entry = self::postedServiceChargeEntry($riderId, $billingMonth);

        return $entry['amount'] ?? null;
    }

    /**
     * First and last calendar dates for a billing month.
     *
     * @return array{0: string, 1: string}
     */
    public static function billingMonthRange($billingMonth): array
    {
        $start = Carbon::parse($billingMonth)->startOfMonth();

        return [$start->toDateString(), $start->copy()->endOfMonth()->toDateString()];
    }

    /**
     * Restrict a query to one billing month without wrapping the column in DATE().
     *
     * @param  \Illuminate\Database\Eloquent\Builder|\Illuminate\Database\Query\Builder  $query
     * @return \Illuminate\Database\Eloquent\Builder|\Illuminate\Database\Query\Builder
     */
    public static function constrainBillingMonth($query, $billingMonth, string $column = 'billing_month')
    {
        [$start, $end] = self::billingMonthRange($billingMonth);

        return $query->whereBetween($column, [$start, $end]);
    }

    /**
     * Posted service-charge amounts keyed by "{riderId}|{Y-m}".
     *
     * @param  iterable<int, object{rider_id?: mixed, billing_month?: mixed}>  $rows
     * @return array<string, float>
     */
    public static function postedServiceChargesForRows(iterable $rows): array
    {
        $pairs = [];
        $riderIds = [];
        $monthStarts = [];

        foreach ($rows as $row) {
            $riderId = (int) ($row->rider_id ?? 0);
            $month = trim((string) ($row->billing_month ?? ''));
            if ($riderId <= 0 || $month === '') {
                continue;
            }

            $monthKey = Carbon::parse(strlen($month) === 7 ? $month . '-01' : $month)->format('Y-m');
            $pairs[$riderId . '|' . $monthKey] = true;
            $riderIds[$riderId] = $riderId;
            $monthStarts[Carbon::parse($monthKey . '-01')->toDateString()] = true;
        }

        if ($pairs === []) {
            return [];
        }

        $starts = array_keys($monthStarts);
        sort($starts);
        $rangeStart = $starts[0];
        $rangeEnd = Carbon::parse($starts[array_key_last($starts)])->endOfMonth()->toDateString();

        $fuelRows = FuelData::withTrashed()
            ->whereIn('rider_id', array_values($riderIds))
            ->whereBetween('billing_month', [$rangeStart, $rangeEnd])
            ->get(['id', 'rider_id', 'billing_month']);

        $fuelToPair = [];
        foreach ($fuelRows as $fuel) {
            $key = ((int) $fuel->rider_id) . '|' . Carbon::parse($fuel->billing_month)->format('Y-m');
            if (! isset($pairs[$key])) {
                continue;
            }
            $fuelToPair[(int) $fuel->id] = $key;
        }

        if ($fuelToPair === []) {
            return [];
        }

        $postedRows = collect();
        foreach (array_chunk(array_keys($fuelToPair), 1000) as $chunk) {
            $postedRows = $postedRows->concat(
                Transactions::query()
                    ->where('reference_type', 'fuel')
                    ->whereIn('reference_id', $chunk)
                    ->where('narration', 'like', '%service charges%')
                    ->get(['id', 'reference_id', 'credit'])
            );
        }

        $charges = [];
        foreach ($postedRows->sortByDesc('id') as $posted) {
            $key = $fuelToPair[(int) $posted->reference_id] ?? null;
            if ($key === null || isset($charges[$key])) {
                continue;
            }
            $charges[$key] = round((float) $posted->credit, 2);
        }

        return $charges;
    }

    /**
     * Latest posted service-charge ledger row for a rider-month.
     *
     * @return array{amount: float, narration: string, manual: bool}|null
     */
    public static function postedServiceChargeEntry(int $riderId, $billingMonth): ?array
    {
        $fuelIds = self::constrainBillingMonth(
            FuelData::withTrashed()->where('rider_id', $riderId),
            $billingMonth
        )->pluck('id');

        if ($fuelIds->isEmpty()) {
            return null;
        }

        $posted = Transactions::where('reference_type', 'fuel')
            ->whereIn('reference_id', $fuelIds->all())
            ->where('narration', 'like', '%service charges%')
            ->orderByDesc('id')
            ->first(['credit', 'narration']);

        if (! $posted) {
            return null;
        }

        $narration = (string) $posted->narration;

        return [
            'amount' => round((float) $posted->credit, 2),
            'narration' => $narration,
            'manual' => self::isManualServiceChargeNarration($narration),
        ];
    }

    /**
     * First fuel_data row for the rider-month. Monthly ledger postings attach here.
     */
    public static function firstFuelTransactionId(int $riderId, $billingMonth): ?int
    {
        $id = self::constrainBillingMonth(
            FuelData::where('rider_id', $riderId),
            $billingMonth
        )
            ->orderBy('id')
            ->value('id');

        return $id !== null ? (int) $id : null;
    }

    /**
     * Delete any existing fuel ledger for the rider/month, then post totals for current rows.
     * A manually posted amount is kept when its narration is marked as a manual edit.
     * Otherwise the highest service_charges value among cards used that month is posted.
     * Pass $serviceChargeAmount to post a user-entered override.
     */
    public function sync(int $riderId, $billingMonth, ?float $serviceChargeAmount = null): void
    {
        $billingMonthDate = Carbon::parse($billingMonth)->startOfMonth()->toDateString();
        $rider = Riders::find($riderId);
        if (! $rider || ! $rider->account_id) {
            Log::warning("FuelMonthlyLedgerService: rider {$riderId} missing or has no account");

            return;
        }

        $activeRows = FuelData::with(['card.fuelCompany'])
            ->where('rider_id', $riderId)
            ->whereDate('billing_month', $billingMonthDate)
            ->orderBy('id')
            ->get();

        $postedEntry = self::postedServiceChargeEntry($riderId, $billingMonthDate);
        $postedServiceCharge = $postedEntry['amount'] ?? null;
        $postedIsManual = (bool) ($postedEntry['manual'] ?? false);
        $forceManualPosting = $serviceChargeAmount !== null;

        $trashedIds = FuelData::onlyTrashed()
            ->where('rider_id', $riderId)
            ->whereDate('billing_month', $billingMonthDate)
            ->pluck('id')
            ->all();

        $referenceIds = array_values(array_unique(array_merge(
            $activeRows->pluck('id')->all(),
            $trashedIds
        )));

        if ($referenceIds !== []) {
            // Hard-delete: rebuild replaces postings; soft-delete orphans must not accumulate.
            Transactions::hardDeleteMatching(function ($query) use ($referenceIds) {
                $query->where('reference_type', 'fuel')
                    ->whereIn('reference_id', $referenceIds);
            });
        }

        // Safety: clear any rider-side fuel ledger left for this billing month.
        Transactions::hardDeleteMatching(function ($query) use ($rider, $billingMonthDate) {
            $query->where('reference_type', 'fuel')
                ->where('account_id', $rider->account_id)
                ->whereDate('billing_month', $billingMonthDate);
        });

        if ($activeRows->isEmpty()) {
            return;
        }

        if ($serviceChargeAmount === null) {
            $serviceChargeAmount = self::resolvePostedOrHighest($postedServiceCharge, $activeRows, $postedIsManual);
            $forceManualPosting = $postedIsManual;
        } else {
            $serviceChargeAmount = round(max(0.0, $serviceChargeAmount), 2);
        }

        $this->postMonthlyTotals(
            $rider,
            $activeRows,
            $billingMonthDate,
            $serviceChargeAmount,
            $forceManualPosting
        );
    }

    /**
     * @param  \Illuminate\Support\Collection<int, FuelData>  $activeRows
     */
    private function postMonthlyTotals(Riders $rider, $activeRows, string $billingMonthDate, ?float $serviceChargeAmount, bool $forceManualPosting = false): void
    {
        $referenceId = self::firstFuelTransactionId((int) $rider->id, $billingMonthDate)
            ?? (int) $activeRows->first()->id;
        $transCode = Account::trans_code();
        $transDate = Carbon::parse($activeRows->max('trans_date'))->format('Y-m-d');
        $branchId = $rider->branch_id;
        $riderName = $rider->name ?? ('Rider #' . $rider->id);
        $monthLabel = Carbon::parse($billingMonthDate)->format('M-Y');

        $totalAmount = (float) $activeRows->sum('total');
        $totalVat = (float) $activeRows->sum('vat_amount');
        $serviceCharge = max(0.0, (float) ($serviceChargeAmount ?? self::resolveFromRows($activeRows)));
        $riderDebit = $totalAmount + $serviceCharge;

        // One combined debit on the rider ledger (fuel total + service charge).
        if ($riderDebit > 0) {
            Transactions::create([
                'account_id' => $rider->account_id,
                'reference_id' => $referenceId,
                'reference_type' => 'fuel',
                'trans_code' => $transCode,
                'trans_date' => $transDate,
                'narration' => 'Fuel Charges - ' . Carbon::parse($billingMonthDate)->format('M-Y'),
                'debit' => $riderDebit,
                'credit' => 0,
                'billing_month' => $billingMonthDate,
                'branch_id' => $branchId,
            ]);
        }

        // Credit each fuel company for its share of the month.
        $byCompanyAccount = $activeRows->groupBy(function (FuelData $row) {
            return $row->card?->fuelCompany?->account_id;
        });

        foreach ($byCompanyAccount as $companyAccountId => $rows) {
            if (empty($companyAccountId)) {
                Log::warning("FuelMonthlyLedgerService: missing fuel company account for rider {$rider->id} month {$billingMonthDate}");

                continue;
            }
            $companyTotal = (float) $rows->sum('total');
            if ($companyTotal <= 0) {
                continue;
            }
            Transactions::create([
                'account_id' => (int) $companyAccountId,
                'reference_id' => $referenceId,
                'reference_type' => 'fuel',
                'trans_code' => $transCode,
                'trans_date' => $transDate,
                'narration' => "Fuel purchased by {$riderName} — {$monthLabel}",
                'debit' => 0,
                'credit' => $companyTotal,
                'billing_month' => $billingMonthDate,
                'branch_id' => $branchId,
            ]);
        }

        // Credit service-charge income account separately.
        // Manual zero overrides are still posted so later rebuilds can keep them.
        if ($serviceCharge > 0 || $forceManualPosting) {
            Transactions::create([
                'account_id' => GlobalAccounts::id('FUEL_ADMIN_CHARGES'),
                'reference_id' => $referenceId,
                'reference_type' => 'fuel',
                'trans_code' => $transCode,
                'trans_date' => $transDate,
                'narration' => $forceManualPosting
                    ? self::MANUAL_SERVICE_CHARGE_NARRATION
                    : self::SERVICE_CHARGE_NARRATION,
                'debit' => 0,
                'credit' => $serviceCharge,
                'billing_month' => $billingMonthDate,
                'branch_id' => $branchId,
            ]);
        }

        if ($totalVat > 0) {
            Transactions::create([
                'account_id' => GlobalAccounts::id('VAT_PURCHASE_ACCOUNT'),
                'reference_id' => $referenceId,
                'reference_type' => 'fuel',
                'trans_code' => $transCode,
                'trans_date' => $transDate,
                'narration' => "VAT on Fuel purchased — {$riderName} — {$monthLabel}",
                'debit' => $totalVat,
                'credit' => 0,
                'billing_month' => $billingMonthDate,
                'branch_id' => $branchId,
            ]);
        }
    }
}
