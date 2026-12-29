<?php

namespace Tests\Unit;

use App\Models\FuelCards;
use App\Models\FuelData;
use App\Services\FuelMonthlyLedgerService;
use Tests\TestCase;

class FuelMonthlyLedgerServiceTest extends TestCase
{
    public function test_resolve_from_rows_uses_highest_used_card_charge(): void
    {
        $rows = [
            $this->fuelRow('CARD-A', 10),
            $this->fuelRow('CARD-A', 10),
            $this->fuelRow('CARD-B', 15),
            $this->fuelRow('CARD-C', null),
        ];

        $this->assertSame(15.0, FuelMonthlyLedgerService::resolveFromRows($rows));
    }

    public function test_resolve_from_rows_returns_zero_when_no_card_has_a_charge(): void
    {
        $rows = [
            $this->fuelRow('CARD-A', null),
            $this->fuelRow('CARD-B', null),
        ];

        $this->assertSame(0.0, FuelMonthlyLedgerService::resolveFromRows($rows));
    }

    public function test_unmarked_posted_charge_is_replaced_by_the_highest_card_charge(): void
    {
        $rows = [
            $this->fuelRow('CARD-A', 10),
            $this->fuelRow('CARD-B', 15),
        ];

        $this->assertSame(15.0, FuelMonthlyLedgerService::resolvePostedOrHighest(12.5, $rows));
        $this->assertSame(15.0, FuelMonthlyLedgerService::resolvePostedOrHighest(10.0, $rows));
    }

    public function test_billing_month_range_covers_the_calendar_month(): void
    {
        $this->assertSame(
            ['2026-02-01', '2026-02-28'],
            FuelMonthlyLedgerService::billingMonthRange('2026-02-15')
        );
        $this->assertSame(
            ['2026-12-01', '2026-12-31'],
            FuelMonthlyLedgerService::billingMonthRange('2026-12')
        );
    }

    public function test_posted_service_charges_for_rows_returns_empty_without_pairs(): void
    {
        $this->assertSame([], FuelMonthlyLedgerService::postedServiceChargesForRows([]));
        $this->assertSame([], FuelMonthlyLedgerService::postedServiceChargesForRows([
            (object) ['rider_id' => 0, 'billing_month' => '2026-12'],
        ]));
    }

    public function test_manual_narration_keeps_posted_charge(): void
    {
        $rows = [
            $this->fuelRow('CARD-A', 10),
            $this->fuelRow('CARD-B', 15),
        ];

        $this->assertTrue(FuelMonthlyLedgerService::isManualServiceChargeNarration(
            FuelMonthlyLedgerService::MANUAL_SERVICE_CHARGE_NARRATION
        ));
        $this->assertFalse(FuelMonthlyLedgerService::isManualServiceChargeNarration(
            FuelMonthlyLedgerService::SERVICE_CHARGE_NARRATION
        ));
        $this->assertSame(10.0, FuelMonthlyLedgerService::resolvePostedOrHighest(10.0, $rows, true));
        $this->assertSame(12.5, FuelMonthlyLedgerService::resolvePostedOrHighest(12.5, $rows, true));
    }

    private function fuelRow(string $cardNo, mixed $serviceCharges): FuelData
    {
        $card = new FuelCards([
            'card_number' => $cardNo,
            'service_charges' => $serviceCharges,
        ]);

        $row = new FuelData(['card_no' => $cardNo]);
        $row->setRelation('card', $card);

        return $row;
    }
}
