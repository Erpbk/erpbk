<?php

namespace Tests\Unit\RiderActivities;

use App\Models\liveactivities;
use App\Models\WhatsAppTemplate;
use App\Models\WhatsAppTemplateVariable;
use App\Services\RiderActivities\RiderActivityWhatsAppAlertService;
use App\Services\WhatsApp\WhatsAppTemplateBindingService;
use App\Services\WhatsApp\WhatsAppTemplateInjector;
use Carbon\Carbon;
use Tests\TestCase;

class LateForDutyAlertTest extends TestCase
{
    private RiderActivityWhatsAppAlertService $alerts;

    protected function setUp(): void
    {
        parent::setUp();
        $this->alerts = app(RiderActivityWhatsAppAlertService::class);
    }

    public function test_pick_running_shift_prefers_today_and_keeps_yesterday_overnight(): void
    {
        $today = [
            ['start' => '08:00', 'end' => '12:00', 'attendance' => 'auto'],
            ['start' => '16:00', 'end' => '20:00', 'attendance' => 'auto'],
        ];
        $yesterdayOvernight = [
            ['start' => '22:00', 'end' => '06:00', 'attendance' => 'auto', 'end_next_day' => true],
        ];

        $morning = $this->alerts->pickRunningDutyShift($today, $yesterdayOvernight, Carbon::parse('2026-12-30 08:20:00'));
        $this->assertSame('08:00', $morning['shift']['start'] ?? null);
        $this->assertFalse($morning['from_yesterday'] ?? true);

        $between = $this->alerts->pickRunningDutyShift($today, $yesterdayOvernight, Carbon::parse('2026-12-30 14:00:00'));
        $this->assertNull($between);

        $afterMidnight = $this->alerts->pickRunningDutyShift(
            [['start' => '10:00', 'end' => '14:00', 'attendance' => 'auto']],
            $yesterdayOvernight,
            Carbon::parse('2026-12-30 01:10:00')
        );
        $this->assertSame('22:00', $afterMidnight['shift']['start'] ?? null);
        $this->assertTrue($afterMidnight['from_yesterday'] ?? false);
    }

    public function test_login_on_first_shift_does_not_block_later_shift(): void
    {
        $first = ['start' => '08:00', 'end' => '12:00'];
        $second = ['start' => '16:00', 'end' => '20:00'];
        $row = new liveactivities([
            'date' => '2026-12-30',
            'login_at' => '2026-12-30 08:05:00',
            'login_hr' => 3.5,
            'live_status' => 'offline',
            'sessions_json' => [
                ['login' => '08:05', 'logout' => '11:50'],
            ],
        ]);
        $now = Carbon::parse('2026-12-30 16:20:00');

        $this->assertTrue($this->alerts->riderLoggedInForShift([$row], $first, Carbon::parse('2026-12-30 08:20:00'), '2026-12-30', true));
        $this->assertFalse($this->alerts->riderLoggedInForShift([$row], $second, $now, '2026-12-30', false));
        $this->assertFalse($this->alerts->isFirstShiftOfDay([$first, $second], $second));
    }

    public function test_later_shift_login_and_online_status_count_as_logged_in(): void
    {
        $second = ['start' => '16:00', 'end' => '20:00'];
        $loggedIn = new liveactivities([
            'date' => '2026-12-30',
            'login_at' => '2026-12-30 08:05:00',
            'live_status' => 'offline',
            'sessions_json' => [
                ['login' => '08:05', 'logout' => '11:50'],
                ['login' => '16:04', 'logout' => null],
            ],
        ]);
        $online = new liveactivities([
            'date' => '2026-12-30',
            'login_at' => '2026-12-30 08:05:00',
            'live_status' => 'online',
        ]);
        $now = Carbon::parse('2026-12-30 16:20:00');

        $this->assertTrue($this->alerts->riderLoggedInForShift([$loggedIn], $second, $now, '2026-12-30', false));
        $this->assertTrue($this->alerts->riderLoggedInForShift([$online], $second, $now, '2026-12-30', false));

        $staleYesterdayOnline = new liveactivities([
            'date' => '2026-12-29',
            'live_status' => 'online',
        ]);
        $todayOffline = new liveactivities([
            'date' => '2026-12-30',
            'live_status' => 'offline',
            'login_at' => '2026-12-30 08:05:00',
        ]);
        $this->assertFalse($this->alerts->riderLoggedInForShift(
            [$todayOffline, $staleYesterdayOnline],
            $second,
            $now,
            '2026-12-30',
            false
        ));
    }

    public function test_overnight_online_after_midnight_counts_as_logged_in(): void
    {
        $overnight = ['start' => '22:00', 'end' => '06:00', 'end_next_day' => true];
        $todayOnline = new liveactivities([
            'date' => '2026-12-30',
            'live_status' => 'online',
        ]);
        $now = Carbon::parse('2026-12-30 01:10:00');

        $this->assertTrue($this->alerts->riderLoggedInForShift(
            [null, $todayOnline],
            $overnight,
            $now,
            '2026-12-29',
            true
        ));
        $this->assertTrue($this->alerts->shiftIsOvernight($overnight));
    }

    public function test_late_template_requires_every_inject_mapping(): void
    {
        $injector = app(WhatsAppTemplateInjector::class);
        $partial = new WhatsAppTemplate([
            'name' => 'late_for_duty',
            'language' => 'en',
            'status' => 'active',
        ]);
        $partial->setRelation('variables', collect([
            new WhatsAppTemplateVariable([
                'component' => 'body',
                'position' => 1,
                'parameter_name' => 'name',
                'placeholder_key' => 'rider_name',
            ]),
            new WhatsAppTemplateVariable([
                'component' => 'body',
                'position' => 2,
                'parameter_name' => 'hours',
                'placeholder_key' => '',
            ]),
        ]));
        $this->assertFalse($injector->hasFullyMappedVariables(
            $partial,
            RiderActivityWhatsAppAlertService::LIVE_LATE_REQUIRED_INJECTS
        ));

        $full = new WhatsAppTemplate([
            'name' => 'late_for_duty',
            'language' => 'en',
            'status' => 'active',
        ]);
        $full->setRelation('variables', collect([
            new WhatsAppTemplateVariable(['parameter_name' => 'name', 'placeholder_key' => 'rider_name', 'component' => 'body', 'position' => 1]),
            new WhatsAppTemplateVariable(['parameter_name' => 'id', 'placeholder_key' => 'rider_code', 'component' => 'body', 'position' => 2]),
            new WhatsAppTemplateVariable(['parameter_name' => 'date', 'placeholder_key' => 'duty_date', 'component' => 'body', 'position' => 3]),
            new WhatsAppTemplateVariable(['parameter_name' => 'time', 'placeholder_key' => 'duty_time', 'component' => 'body', 'position' => 4]),
            new WhatsAppTemplateVariable(['parameter_name' => 'hours', 'placeholder_key' => 'hours', 'component' => 'body', 'position' => 5]),
            new WhatsAppTemplateVariable(['parameter_name' => 'supervisor', 'placeholder_key' => 'fleet_supervisor', 'component' => 'body', 'position' => 6]),
            new WhatsAppTemplateVariable(['parameter_name' => 'comppany_name', 'placeholder_key' => 'company_name', 'component' => 'body', 'position' => 7]),
        ]));
        $this->assertTrue($injector->hasFullyMappedVariables(
            $full,
            RiderActivityWhatsAppAlertService::LIVE_LATE_REQUIRED_INJECTS
        ));
    }

    public function test_admin_bindings_include_live_late_trigger(): void
    {
        $rows = app(WhatsAppTemplateBindingService::class)->listingForAdmin();
        $this->assertArrayHasKey('rider_activity:late', $rows);
        $this->assertSame('Rider Live — Late for duty', $rows['rider_activity:late']['label'] ?? null);
        $this->assertArrayHasKey('rider_activity:abs', $rows);
    }

    public function test_live_late_template_resolves_from_binding_when_fully_mapped(): void
    {
        $resolved = $this->alerts->resolveLiveLateTemplate();
        $bound = app(WhatsAppTemplateBindingService::class)->resolve('rider_activity:late');
        $this->assertSame((bool) ($bound['ready'] ?? false), (bool) ($resolved['ready'] ?? false), $resolved['message'] ?? ($bound['message'] ?? 'late binding mismatch'));
        if ($resolved['ready'] ?? false) {
            $this->assertSame($bound['template']?->id, $resolved['template']?->id);
            $this->assertNotSame('', (string) ($resolved['template']?->name ?? ''));
        } else {
            $this->assertNotEmpty($resolved['message'] ?? $bound['message'] ?? null);
        }
    }
}
