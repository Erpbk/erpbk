<?php

namespace App\Services\Notifications\Types\Riders;

use App\Models\Company;
use App\Models\Customers;
use App\Models\NotificationRule;
use App\Models\Roster;
use App\Models\Riders;
use App\Models\WhatsAppTemplate;
use App\Services\Attendance\RiderRosterService;
use App\Services\Notifications\CompanyNotificationChannels;
use App\Services\Notifications\EmailOutbound;
use App\Services\Notifications\Types\Contracts\ScheduledEvaluator;
use App\Services\Notifications\WhatsAppOutbound;
use App\Services\WhatsApp\WhatsAppTemplateBindingService;
use App\Services\WhatsApp\WhatsAppTemplateInjector;
use App\Support\PhoneNumber;
use App\Support\WhatsApp\WhatsAppSendContext;
use Carbon\Carbon;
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

        $tz = (string) config('app.timezone', 'UTC');
        $now = Carbon::now($tz);
        $windowEnd = $now->copy()->addHours($hoursBefore);
        $fromDate = $now->toDateString();
        $toDate = $windowEnd->toDateString();

        $base = [
            'timezone' => $tz,
            'now' => $now->toDateTimeString(),
            'hours_before' => $hoursBefore,
            'from_date' => $fromDate,
            'to_date' => $toDate,
            'window_end' => $windowEnd->toDateTimeString(),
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
                $q->where('company_id', $companyId);
            })
            ->with(['rider' => function ($q) {
                $q->select([
                    'id',
                    'company_id',
                    'name',
                    'rider_id',
                    'status',
                    'rider_status',
                    'fleet_supervisor',
                    'customer_id',
                    'company_contact',
                    'personal_contact',
                    'email',
                ]);
            }]);
        $query = $this->roster->scopeTimedShifts($query);

        if ($projectIds !== []) {
            $query->whereIn('project_id', $projectIds);
        }

        $rows = $query->get();
        $base['roster_rows'] = $rows->count();
        if ($rows->isEmpty()) {
            $base['abort_reason'] = 'no_roster_rows_in_window';

            return $base;
        }

        $projectNames = Customers::query()
            ->whereIn('id', $rows->pluck('project_id')->unique()->filter()->all())
            ->pluck('name', 'id');

        /** @var array<int, array{roster: Roster, duty: Carbon}> $firstByRider */
        $firstByRider = [];
        foreach ($rows as $row) {
            $rider = $row->rider;
            if (! $rider instanceof Riders) {
                continue;
            }
            if (strtolower(Riders::historyStatusLabel($rider)) !== 'active') {
                continue;
            }

            $rosterDate = $row->date instanceof Carbon
                ? $row->date->toDateString()
                : (string) $row->date;
            $duty = $this->parseDutyDateTime($rosterDate, (string) $row->value, $tz);
            // Ignore past cells from "today" so tomorrow's early open hours can win.
            if ($duty === null || $duty->lte($now)) {
                continue;
            }

            $riderId = (int) $rider->id;
            if (! isset($firstByRider[$riderId]) || $duty->lt($firstByRider[$riderId]['duty'])) {
                $firstByRider[$riderId] = [
                    'roster' => $row,
                    'duty' => $duty,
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
            $projectName = (string) ($projectNames[$projectId] ?? '');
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
                    $duty->toDateString(),
                    (string) $projectId,
                ]),
            ];
        }

        $base['matches'] = $matches;

        return $base;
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

        try {
            return Carbon::parse($dateYmd.' '.$shiftLabel, $tz);
        } catch (\Throwable $e) {
            return null;
        }
    }
}
