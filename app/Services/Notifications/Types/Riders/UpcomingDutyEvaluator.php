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

        if (! $sendWhatsApp && ! $sendEmail) {
            return [];
        }

        $company = Company::query()->find($companyId);
        $tz = (string) config('app.timezone', 'UTC');
        $now = Carbon::now($tz);
        $windowEnd = $now->copy()->addHours($hoursBefore);
        $fromDate = $now->toDateString();
        $toDate = $windowEnd->toDateString();

        $query = Roster::query()
            ->whereDate('date', '>=', $fromDate)
            ->whereDate('date', '<=', $toDate)
            ->whereIn('value', RiderRosterService::SHIFTS)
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

        if ($projectIds !== []) {
            $query->whereIn('project_id', $projectIds);
        }

        $rows = $query->get();
        if ($rows->isEmpty()) {
            return [];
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
            if ($duty === null) {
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

        $companyName = $company?->name;
        $triggerKey = 'notification:riders.upcoming_duty';
        $connectionId = isset($config['whatsapp_connection_id']) ? (int) $config['whatsapp_connection_id'] : null;
        if ($connectionId !== null && $connectionId <= 0) {
            $connectionId = null;
        }

        $boundTemplate = null;
        if ($sendEmail) {
            $resolved = $this->bindings->resolve($triggerKey);
            if (($resolved['ready'] ?? false) && ($resolved['template'] instanceof WhatsAppTemplate)) {
                $boundTemplate = $resolved['template'];
            }
        }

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
            $hoursLabel = (string) max(1, (int) ceil($hoursFloat));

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

            $title = __('Upcoming duty in :hours hours', ['hours' => $hoursLabel]);
            $dedupe = implode('|', [
                'riders.upcoming_duty',
                (string) $riderId,
                $duty->toDateString(),
                (string) $projectId,
            ]);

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
        }

        // Rider-direct delivery is handled above; no staff inbox fan-out.
        return [];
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
