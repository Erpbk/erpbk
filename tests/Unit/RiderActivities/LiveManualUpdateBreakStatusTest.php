<?php

namespace Tests\Unit\RiderActivities;

use App\Models\liveactivities;
use App\Services\RiderActivities\LiveManualUpdateService;
use Carbon\Carbon;
use Tests\TestCase;

class LiveManualUpdateBreakStatusTest extends TestCase
{
    private LiveManualUpdateService $manual;

    /** @var list<array{start:string,end:string,hours:float}> */
    private array $splitShifts = [
        ['start' => '08:00', 'end' => '12:00', 'hours' => 4.0],
        ['start' => '16:00', 'end' => '20:00', 'hours' => 4.0],
    ];

    protected function setUp(): void
    {
        parent::setUp();
        $this->manual = app(LiveManualUpdateService::class);
    }

    public function test_between_shifts_after_worked_shift_is_break_and_green(): void
    {
        $resolved = $this->resolveAt('14:00', $this->row(240, 'offline'));

        $this->assertNull($this->manual->runningShiftAt($this->splitShifts, Carbon::parse('2026-12-30 14:00:00')));
        $second = $this->manual->runningShiftAt($this->splitShifts, Carbon::parse('2026-12-30 16:20:00'));
        $this->assertSame('16:00', $second['start'] ?? null);
        $this->assertSame(20, $this->manual->minutesSinceShiftStart($second, Carbon::parse('2026-12-30 16:20:00')));

        $this->assertSame('break', $resolved['status']);
        $this->assertSame('lmu-green', $resolved['card_class']);
        $this->assertTrue($resolved['counts_present']);
        $this->assertFalse($resolved['counts_absent']);
        $this->assertFalse($resolved['under_min']);
        $this->assertSame('Break', LiveManualUpdateService::statusLabel($resolved['status']));
        $this->assertStringContainsString('Next 4 PM', (string) $resolved['tag']);
    }

    public function test_on_shift_and_not_working_is_offline(): void
    {
        $resolved = $this->resolveAt('10:00', $this->row(90, 'offline'));

        $this->assertSame('offline', $resolved['status']);
        $this->assertSame('lmu-red', $resolved['card_class']);
        $this->assertTrue($resolved['counts_absent']);
        $this->assertSame('Offline', LiveManualUpdateService::statusLabel($resolved['status']));
    }

    public function test_between_shifts_but_still_online_stays_online(): void
    {
        $resolved = $this->resolveAt('14:00', $this->row(240, 'online'));

        $this->assertSame('online', $resolved['status']);
        $this->assertSame('lmu-green', $resolved['card_class']);
    }

    public function test_missed_first_shift_with_later_shift_is_not_break(): void
    {
        $resolved = $this->resolveAt('14:00', $this->row(0, 'offline'));

        $this->assertSame('absent', $resolved['status']);
        $this->assertSame('lmu-red', $resolved['card_class']);
        $this->assertTrue($resolved['counts_absent']);
    }

    public function test_before_first_shift_stays_upcoming(): void
    {
        $resolved = $this->resolveAt('07:00', $this->row(0, 'offline'));

        $this->assertSame('upcoming', $resolved['status']);
    }

    public function test_after_last_shift_short_hours_is_not_offline(): void
    {
        $resolved = $this->resolveAt('21:00', $this->row(300, 'offline'));

        $this->assertSame('present', $resolved['status']);
        $this->assertSame('lmu-orange', $resolved['card_class']);
        $this->assertTrue($resolved['counts_present']);
        $this->assertFalse($resolved['counts_absent']);
    }

    public function test_shift_with_no_live_row_is_upcoming_before_start(): void
    {
        $resolved = $this->resolveAt('07:00', null);

        $this->assertSame('upcoming', $resolved['status']);
        $this->assertSame('lmu-upcoming', $resolved['card_class']);
        $this->assertFalse($resolved['counts_absent']);
        $this->assertSame('Upcoming', LiveManualUpdateService::statusLabel($resolved['status']));
    }

    public function test_shift_with_no_live_row_is_offline_after_start(): void
    {
        $resolved = $this->resolveAt('10:00', null);

        $this->assertSame('absent', $resolved['status']);
        $this->assertSame('lmu-red', $resolved['card_class']);
        $this->assertTrue($resolved['counts_absent']);
        $this->assertSame('Offline', LiveManualUpdateService::statusLabel($resolved['status']));
    }

    public function test_legacy_duty_shift_with_no_live_row_is_offline_after_start(): void
    {
        $now = Carbon::parse('2026-12-22 10:00:00', 'Asia/Dubai');
        $resolved = $this->manual->resolve(
            null,
            ['value' => '8:00 AM', 'has_roster' => true, 'label' => '8 AM'],
            [],
            $now,
            true,
            'Asia/Dubai',
            ['min_hours' => 11]
        );

        $this->assertSame('absent', $resolved['status']);
        $this->assertSame('lmu-red', $resolved['card_class']);
        $this->assertTrue($resolved['counts_absent']);
        $this->assertNotEmpty($resolved['shifts']);
        $this->assertSame('Offline', LiveManualUpdateService::statusLabel($resolved['status']));
    }

    /**
     * @param  array{login_hr?:float,live_status?:?string,online_minutes?:?int}  $attrs
     */
    private function row(int $onlineMinutes, ?string $liveStatus): liveactivities
    {
        return new liveactivities([
            'login_hr' => round($onlineMinutes / 60, 2),
            'online_minutes' => $onlineMinutes,
            'live_status' => $liveStatus,
            'delivered_orders' => $onlineMinutes > 0 ? 3 : 0,
        ]);
    }

    /**
     * @return array<string, mixed>
     */
    private function resolveAt(string $hm, ?liveactivities $row): array
    {
        $now = Carbon::parse('2026-12-22 '.$hm.':00', 'Asia/Dubai');

        return $this->manual->resolve(
            $row,
            ['value' => '08:00-12:00 / 16:00-20:00', 'has_roster' => true, 'label' => 'Split'],
            $this->splitShifts,
            $now,
            true,
            'Asia/Dubai',
            ['min_hours' => 11]
        );
    }
}
