<?php

namespace App\Services\Notifications\Types\Riders;

use App\Models\Company;
use App\Models\Customers;
use App\Models\NotificationRule;
use App\Models\Roster;
use App\Models\RosterShift;
use App\Models\Riders;
use App\Models\WhatsAppTemplate;
use App\Services\Attendance\RiderRosterService;
use App\Services\Notifications\CompanyNotificationChannels;
use App\Services\Notifications\EmailOutbound;
use App\Services\Notifications\Types\Contracts\ScheduledEvaluator;
use App\Services\Notifications\WhatsAppOutbound;
use App\Services\WhatsApp\WhatsAppTemplateBindingService;
use App\Services\WhatsApp\WhatsAppTemplateInjector;
use App\Support\AppTimezone;
use App\Support\PhoneNumber;
use App\Support\WhatsApp\WhatsAppSendContext;
use Carbon\Carbon;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\Log;

class UpcomingDutyEvaluator implements ScheduledEvaluator
{
    public function __construct(
        private readonly WhatsAppOutbound $whatsApp,
        private readonly EmailOutbound $email,
        private readonly RiderRosterService $roster,
        private readonly WhatsAppTemplateBindingService $bindings,
        private readonly WhatsAppTemplateInjector $injector
    ) {
    }

    public function evaluate(int $companyId, NotificationRule $rule): iterable
    {
        $report = $this->buildReport($companyId, $rule);
        if ($report['abort_reason'] !== null || $report['matches'] === []) {
            return [];
        }

        $triggerKey = 'notification:riders.upcoming_duty';
        $connectionId = $report['whatsapp_connection_id'];
        $sendWhatsApp = (bool) $report['send_whatsapp'];
        $sendEmail = (bool) $report['send_email'];

        $boundTemplate = null;
        if ($sendEmail) {
            $resolved = $this->bindings->resolve($triggerKey);
            if (($resolved['ready'] ?? false) && ($resolved['template'] instanceof WhatsAppTemplate)) {
                $boundTemplate = $resolved['template'];
            }
        }

        foreach ($report['matches'] as $match) {
            /** @var Riders $rider */
            $rider = $match['rider'];
            $context = $match['context'];
            $dedupe = $match['dedupe'];
            $title = $match['title'];
            $toPhone = $match['phone'];
            $riderId = (int) $match['rider_id'];

            if ($sendWhatsApp) {
                if (! PhoneNumber::isValidWhatsAppDigits($toPhone)) {
                    Log::info('notification.upcoming_duty_skipped', [
                        'company_id' => $companyId,
                        'rider_id' => $riderId,
                        'channel' => 'whatsapp',
                        'reason' => 'invalid_phone',
                    ]);
                } elseif ($connectionId === null) {
                    Log::info('notification.upcoming_duty_skipped', [
                        'company_id' => $companyId,
                        'rider_id' => $riderId,
                        'channel' => 'whatsapp',
                        'reason' => 'whatsapp_connection_not_configured',
                    ]);
                } else {
                    $this->whatsApp->sendBoundTemplate(
                        triggerKey: $triggerKey,
                        companyId: $companyId,
                        toPhone: (string) $toPhone,
                        context: $context,
                        dedupeFingerprint: $dedupe.'|whatsapp',
                        participant: $rider,
                        connectionId: $connectionId,
                        rule: $rule
                    );
                }
            }

            if ($sendEmail) {
                $toEmail = strtolower(trim((string) ($rider->email ?? '')));
                if ($toEmail === '' || ! filter_var($toEmail, FILTER_VALIDATE_EMAIL)) {
                    Log::info('notification.upcoming_duty_skipped', [
                        'company_id' => $companyId,
                        'rider_id' => $riderId,
                        'channel' => 'email',
                        'reason' => 'invalid_email',
                    ]);
                } else {
                    $this->email->send(
                        companyId: $companyId,
                        rule: $rule,
                        toEmail: $toEmail,
                        title: $title,
                        body: $this->emailBody($boundTemplate, $context),
                        actionUrl: null,
                        dedupeFingerprint: $dedupe.'|email'
                    );
                }
            }

            // Staff inbox / notification-center rows (in-app recipients on the rule).
            yield [
                'source' => $rider,
                'title' => $title,
                'body' => $this->generalDutyNotice($context),
                'severity' => 'info',
                'action_url' => null,
                'data' => [
                    'rider_id' => $riderId,
                    'rider_code' => $match['rider_code'] ?? null,
                    'rider_name' => $match['rider_name'] ?? null,
                    'duty_at' => $match['duty_at'] ?? null,
                    'hours_left' => $match['hours_left'] ?? null,
                    'whatsapp_to' => $toPhone,
                ],
                'dedupe_context' => [
                    'rider_id' => $riderId,
                    'duty' => (string) ($match['duty_at'] ?? $dedupe),
                ],
            ];
        }
    }

    /**
     * Same matching as evaluate(), but never sends. For artisan dry-run.
     *
     * @return array{
     *   timezone: string,
     *   now: string,
     *   hours_before: int,
     *   from_date: string,
     *   to_date: string,
     *   window_end: string,
     *   send_whatsapp: bool,
     *   send_email: bool,
     *   whatsapp_connection_id: ?int,
     *   project_ids: list<int>,
     *   roster_rows: int,
     *   active_duty_riders: int,
     *   abort_reason: ?string,
     *   matches: list<array<string, mixed>>
     * }
     */
    public function dryRun(int $companyId, NotificationRule $rule): array
    {
        $report = $this->buildReport($companyId, $rule);
        $report['matches'] = array_map(static function (array $match) {
            return [
                'rider_id' => $match['rider_id'],
                'rider_code' => $match['rider_code'],
                'rider_name' => $match['rider_name'],
                'duty_at' => $match['duty_at'],
                'hours_left' => $match['hours_left'],
                'phone' => $match['phone'],
                'whatsapp' => $match['whatsapp_action'],
                'email' => $match['email_action'],
                'notes' => $match['notes'],
            ];
        }, $report['matches']);

        return $report;
    }

    /**
     * @return array{
     *   timezone: string,
     *   now: string,
     *   hours_before: int,
     *   from_date: string,
     *   to_date: string,
     *   window_end: string,
     *   send_whatsapp: bool,
     *   send_email: bool,
     *   whatsapp_connection_id: ?int,
     *   project_ids: list<int>,
     *   roster_rows: int,
     *   active_duty_riders: int,
     *   abort_reason: ?string,
     *   matches: list<array<string, mixed>>
     * }
     */
    private function buildReport(int $companyId, NotificationRule $rule): array
    {
        $config = is_array($rule->config) ? $rule->config : [];
        $hoursBefore = max(1, (int) ($config['hours_before'] ?? 2));
        $projectIds = $config['project_ids'] ?? [];
        if (! is_array($projectIds)) {
            $projectIds = [];
        }
        $projectIds = array_values(array_unique(array_filter(array_map('intval', $projectIds), fn ($id) => $id > 0)));

        $channels = array_values(array_map('strval', is_array($rule->channels) ? $rule->channels : []));
        $entitled = CompanyNotificationChannels::enabledFor($companyId);
        $sendWhatsApp = in_array('whatsapp', $channels, true)
            && in_array(CompanyNotificationChannels::CHANNEL_WHATSAPP, $entitled, true);
        $sendEmail = in_array('email', $channels, true)
            && in_array(CompanyNotificationChannels::CHANNEL_EMAIL, $entitled, true);

        $connectionId = isset($config['whatsapp_connection_id']) ? (int) $config['whatsapp_connection_id'] : null;
        if ($connectionId !== null && $connectionId <= 0) {
            $connectionId = null;
        }

        // Report metadata uses HO tz; per-row matching uses project-branch tz.
        $hoTz = AppTimezone::forCompany($companyId);
        $hoNow = AppTimezone::now($hoTz);
        // Padded calendar window so midnight-skewed branches still enter the query.
        $padDays = max(1, (int) ceil($hoursBefore / 24) + 1);
        $fromDate = $hoNow->copy()->subDays($padDays)->toDateString();
        $toDate = $hoNow->copy()->addDays($padDays)->toDateString();

        $base = [
            'timezone' => $hoTz,
            'now' => $hoNow->toDateTimeString(),
            'hours_before' => $hoursBefore,
            'from_date' => $fromDate,
            'to_date' => $toDate,
            'window_end' => $hoNow->copy()->addHours($hoursBefore)->toDateTimeString(),
            'send_whatsapp' => $sendWhatsApp,
            'send_email' => $sendEmail,
            'whatsapp_connection_id' => $connectionId,
            'project_ids' => $projectIds,
            'roster_rows' => 0,
            'active_duty_riders' => 0,
            'abort_reason' => null,
            'matches' => [],
        ];

        if (! $sendWhatsApp && ! $sendEmail) {
            $base['abort_reason'] = 'no_enabled_channels';

            return $base;
        }

        $company = Company::query()->find($companyId);

        $query = Roster::query()
            ->whereDate('date', '>=', $fromDate)
            ->whereDate('date', '<=', $toDate)
            ->whereHas('rider', function ($q) use ($companyId) {
                $q->where('company_id', $companyId)
                    ->whereNotNull('customer_id')
                    ->where('customer_id', '>', 0)
                    ->whereColumn('riders.customer_id', 'roster.project_id');
            })
            ->with(['rider' => function ($q) {
                $q->select([
                    'id',
                    'company_id',
                    'branch_id',
                    'name',
                    'rider_id',
                    'status',
                    'display_status',
                    'rider_status',
                    'fleet_supervisor',
                    'customer_id',
                    'company_contact',
                    'personal_contact',
                    'email',
                ]);
            }]);

        // Timed roster.value OR any roster_shifts in window (value may be stale).
        $query->where(function ($q) use ($fromDate, $toDate, $companyId) {
            $this->roster->scopeTimedShifts($q);
            $q->orWhereExists(function ($sub) use ($fromDate, $toDate, $companyId) {
                $sub->selectRaw('1')
                    ->from('roster_shifts')
                    ->whereColumn('roster_shifts.rider_id', 'roster.rider_id')
                    ->whereColumn('roster_shifts.project_id', 'roster.project_id')
                    ->whereColumn('roster_shifts.roster_date', 'roster.date')
                    ->where('roster_shifts.company_id', $companyId)
                    ->whereDate('roster_shifts.roster_date', '>=', $fromDate)
                    ->whereDate('roster_shifts.roster_date', '<=', $toDate)
                    ->whereRaw("LOWER(roster_shifts.status) = 'confirmed'");
            });
        });

        if ($projectIds !== []) {
            $query->whereIn('project_id', $projectIds);
        }

        $rows = $query->get();
        $base['roster_rows'] = $rows->count();
        if ($rows->isEmpty()) {
            $base['abort_reason'] = 'no_roster_rows_in_window';

            return $base;
        }

        $projectIdsInRows = $rows->pluck('project_id')->unique()->filter()->map(fn ($id) => (int) $id)->all();
        $projects = Customers::query()
            ->whereIn('id', $projectIdsInRows)
            ->get(['id', 'name', 'branch_id', 'company_id'])
            ->keyBy('id');

        $shiftsByKey = $this->loadConfirmedShifts($companyId, $rows, $fromDate, $toDate);

        /** @var array<int, array{roster: Roster, duty: Carbon, tz: string}> $firstByRider */
        $firstByRider = [];
        foreach ($rows as $row) {
            $rider = $row->rider;
            if (! $rider instanceof Riders) {
                continue;
            }
            if (strtolower(Riders::historyStatusLabel($rider)) !== 'active') {
                continue;
            }
            if ((int) ($rider->customer_id ?? 0) !== (int) $row->project_id) {
                continue;
            }

            $projectId = (int) $row->project_id;
            $riderBranchId = $rider->branch_id !== null && $rider->branch_id !== ''
                ? (int) $rider->branch_id
                : null;
            $tz = AppTimezone::forProject($projectId, $companyId, $riderBranchId);

            $rosterDate = $row->date instanceof Carbon
                ? $row->date->toDateString()
                : (string) $row->date;
            $duty = $this->resolveDutyStart($rosterDate, $row, $shiftsByKey, $tz);
            $now = AppTimezone::now($tz);
            // Ignore past cells so tomorrow's early open hours can win.
            if ($duty === null || $duty->lte($now)) {
                continue;
            }

            $riderId = (int) $rider->id;
            if (! isset($firstByRider[$riderId]) || $duty->lt($firstByRider[$riderId]['duty'])) {
                $firstByRider[$riderId] = [
                    'roster' => $row,
                    'duty' => $duty,
                    'tz' => $tz,
                ];
            }
        }
        $base['active_duty_riders'] = count($firstByRider);

        $companyName = $company?->name;
        $matches = [];

        foreach ($firstByRider as $riderId => $match) {
            /** @var Roster $rosterRow */
            $rosterRow = $match['roster'];
            $duty = $match['duty'];
            $tz = $match['tz'];
            $now = AppTimezone::now($tz);
            $seconds = $duty->getTimestamp() - $now->getTimestamp();
            if ($seconds <= 0) {
                continue;
            }
            $hoursFloat = $seconds / 3600;
            if ($hoursFloat > $hoursBefore) {
                continue;
            }
            // Remaining time until duty (not rule hours_before), 2 decimal places.
            $hoursLabel = number_format(max(0.01, round($hoursFloat, 2)), 2, '.', '');

            $rider = $rosterRow->rider;
            if (! $rider instanceof Riders) {
                continue;
            }

            $projectId = (int) $rosterRow->project_id;
            $projectName = (string) ($projects->get($projectId)?->name ?? '');
            $dutyDate = $duty->format('d M Y');
            $dutyTime = $duty->format('g:i A');

            $phoneRaw = $rider->company_contact ?: $rider->personal_contact;
            $toPhone = PhoneNumber::toWhatsAppDigits(is_string($phoneRaw) ? $phoneRaw : null);

            $notes = [];
            $whatsappAction = 'skip';
            if ($sendWhatsApp) {
                if (! PhoneNumber::isValidWhatsAppDigits($toPhone)) {
                    $notes[] = 'invalid_phone';
                    $whatsappAction = 'skip';
                } elseif ($connectionId === null) {
                    $notes[] = 'whatsapp_connection_not_configured';
                    $whatsappAction = 'skip';
                } else {
                    $whatsappAction = 'would_send';
                }
            } else {
                $whatsappAction = 'channel_off';
            }

            $emailAction = 'skip';
            $toEmail = strtolower(trim((string) ($rider->email ?? '')));
            if ($sendEmail) {
                if ($toEmail === '' || ! filter_var($toEmail, FILTER_VALIDATE_EMAIL)) {
                    $notes[] = 'invalid_email';
                    $emailAction = 'skip';
                } else {
                    $emailAction = 'would_send';
                }
            } else {
                $emailAction = 'channel_off';
            }

            $context = WhatsAppSendContext::fromArray([
                'rider_name' => $rider->name,
                'rider_code' => $rider->rider_id ?: (string) $rider->id,
                'rider_phone' => PhoneNumber::isValidWhatsAppDigits($toPhone) ? $toPhone : null,
                'duty_date' => $dutyDate,
                'duty_time' => $dutyTime,
                'hours' => $hoursLabel,
                'fleet_supervisor' => $rider->fleet_supervisor,
                'company_name' => $companyName,
                'project_name' => $projectName !== '' ? $projectName : null,
                'recipient_phone' => PhoneNumber::isValidWhatsAppDigits($toPhone) ? $toPhone : null,
                'recipient_name' => $rider->name,
            ]);

            $matches[] = [
                'rider_id' => $riderId,
                'rider_code' => $rider->rider_id ?: (string) $rider->id,
                'rider_name' => (string) $rider->name,
                'duty_at' => $duty->toDateTimeString(),
                'hours_left' => round($hoursFloat, 2),
                'phone' => PhoneNumber::isValidWhatsAppDigits($toPhone) ? $toPhone : null,
                'whatsapp_action' => $whatsappAction,
                'email_action' => $emailAction,
                'notes' => $notes,
                'rider' => $rider,
                'context' => $context,
                'title' => __('Upcoming duty in :hours hours', ['hours' => $hoursLabel]),
                'dedupe' => implode('|', [
                    'riders.upcoming_duty',
                    (string) $riderId,
                    $duty->format('Y-m-d H:i'),
                    (string) $projectId,
                ]),
            ];
        }

        $base['matches'] = $matches;

        return $base;
    }

    /**
     * @param  Collection<int, Roster>  $rows
     * @return Collection<string, Collection<int, RosterShift>>
     */
    private function loadConfirmedShifts(int $companyId, Collection $rows, string $fromDate, string $toDate): Collection
    {
        $riderIds = $rows->pluck('rider_id')->unique()->filter()->all();
        if ($riderIds === []) {
            return collect();
        }

        $currentProjectByRider = [];
        foreach ($rows as $row) {
            $rider = $row->rider;
            if ($rider instanceof Riders) {
                $currentProjectByRider[(int) $rider->id] = (int) ($rider->customer_id ?? 0);
            }
        }

        return RosterShift::query()
            ->where('company_id', $companyId)
            ->whereIn('rider_id', $riderIds)
            ->whereDate('roster_date', '>=', $fromDate)
            ->whereDate('roster_date', '<=', $toDate)
            ->whereRaw("LOWER(status) = 'confirmed'")
            ->whereNotNull('start_time')
            ->orderBy('start_time')
            ->get()
            ->filter(function (RosterShift $shift) use ($currentProjectByRider) {
                $currentProjectId = $currentProjectByRider[(int) $shift->rider_id] ?? 0;

                return $currentProjectId > 0 && (int) $shift->project_id === $currentProjectId;
            })
            ->groupBy(function (RosterShift $shift) {
                $date = $shift->roster_date instanceof Carbon
                    ? $shift->roster_date->toDateString()
                    : (string) $shift->roster_date;

                return (int) $shift->rider_id.'|'.(int) $shift->project_id.'|'.$date;
            });
    }

    /**
     * Prefer earliest confirmed roster_shifts.start_time; fallback to roster.value.
     *
     * @param  Collection<string, Collection<int, RosterShift>>  $shiftsByKey
     */
    private function resolveDutyStart(string $rosterDate, Roster $row, Collection $shiftsByKey, string $tz): ?Carbon
    {
        $key = (int) $row->rider_id.'|'.(int) $row->project_id.'|'.$rosterDate;
        $shifts = $shiftsByKey->get($key);
        if ($shifts instanceof Collection && $shifts->isNotEmpty()) {
            $earliest = null;
            foreach ($shifts as $shift) {
                $start = trim((string) ($shift->start_time ?? ''));
                if ($start === '') {
                    continue;
                }
                $duty = AppTimezone::parseLocalDateTime($rosterDate, $start, $tz);
                if ($duty === null) {
                    continue;
                }
                if ($earliest === null || $duty->lt($earliest)) {
                    $earliest = $duty;
                }
            }
            if ($earliest !== null) {
                return $earliest;
            }
        }

        return $this->parseDutyDateTime($rosterDate, (string) $row->value, $tz);
    }

    /**
     * Prefer WhatsApp template free-text preview when bound; otherwise the general notice
     * derived from the upcoming_duty_notification body.
     */
    private function emailBody(?WhatsAppTemplate $boundTemplate, WhatsAppSendContext $context): string
    {
        if ($boundTemplate instanceof WhatsAppTemplate) {
            // Soft-fill missing injects so email still goes out (WhatsApp send stays fail-closed).
            $preview = $this->injector->previewText($boundTemplate, $context, '');
            if (is_string($preview) && trim($preview) !== '') {
                return $preview;
            }
        }

        return $this->generalDutyNotice($context);
    }

    /**
     * Fallback email copy matching the Meta upcoming_duty_notification body_preview.
     */
    private function generalDutyNotice(WhatsAppSendContext $context): string
    {
        $name = (string) ($context->get('rider_name') ?? '');
        $id = (string) ($context->get('rider_code') ?? '');
        $date = (string) ($context->get('duty_date') ?? '');
        $time = (string) ($context->get('duty_time') ?? '');
        $hours = (string) ($context->get('hours') ?? '');
        $supervisor = (string) ($context->get('fleet_supervisor') ?? '');
        $company = (string) ($context->get('company_name') ?? '');

        return "Hello !\n"
            ."Name: {$name}\n"
            ."ID: {$id}\n"
            ."Duty Date: {$date}\n"
            ."Duty Start Time: {$time}\n\n"
            ."Your scheduled duty is set to start in {$hours} hours.\n"
            ."For any clarification regarding your duty schedule, please contact your supervisor {$supervisor}.\n\n"
            ."Regards,\n"
            ."-- {$company} --";
    }

    private function parseDutyDateTime(string $dateYmd, string $shiftLabel, string $tz): ?Carbon
    {
        if (! $this->roster->isShift($shiftLabel)) {
            return null;
        }

        return AppTimezone::parseLocalDateTime($dateYmd, $shiftLabel, $tz);
    }
}
