<?php

use App\Services\WhatsApp\Context\NotificationContextBuilder;
use App\Services\WhatsApp\Context\RiderActivityAlertContextBuilder;

/**
 * WhatsApp inject contracts (typed context keys, builders, trigger labels).
 * Per-template Meta parameter → inject mappings live in whatsapp_template_variables (admin / Meta sync).
 */
return [
    /**
     * Whitelist of inject keys (labels for admin/docs).
     *
     * @var array<string, string>
     */
    'inject_keys' => [
        'rider_name' => 'Rider display name',
        'rider_code' => 'Rider ID / code (rider_id)',
        'rider_phone' => 'Rider WhatsApp phone',
        'days_absent' => 'Days not worked (filter / calculated)',
        'last_worked_date' => 'Last worked date (formatted)',
        'fleet_supervisor' => 'Fleet supervisor',
        'company_name' => 'Company name',
        'project_name' => 'Project / customer name',
        'hours' => 'Hours (duty remaining or worked)',
        'orders' => 'Delivered orders (filter date)',
        'target' => 'Hours or orders target from filter',
        'alert_date' => 'Filter / reference date (formatted)',
        'duty_date' => 'Duty date (formatted)',
        'duty_time' => 'Duty start time',
        'notification_title' => 'Notification title',
        'notification_body' => 'Notification body',
        'cheque_number' => 'Cheque number',
        'amount' => 'Amount',
        'cheque_date' => 'Cheque date',
        'recipient_name' => 'Recipient name',
        'recipient_phone' => 'Recipient phone',
    ],

    /**
     * Context builders keyed by trigger (exact) or prefix wildcard (*).
     *
     * @var array<string, class-string>
     */
    'builders' => [
        'rider_activity:*' => RiderActivityAlertContextBuilder::class,
        'notification:*' => NotificationContextBuilder::class,
    ],

    /**
     * Human labels for trigger keys used in bindings UI.
     *
     * @var array<string, string>
     */
    'triggers' => [
        'rider_activity:abs' => 'Rider Activities — Absent',
        'rider_activity:off' => 'Rider Activities — Not working',
        'rider_activity:hrs' => 'Rider Activities — Duty hours not completed',
        'rider_activity:ord' => 'Rider Activities — Daily target not met',
        'rider_activity:labs' => 'Rider Live — Absent today',
        'rider_activity:lhrs' => 'Rider Live — Low hours',
        'rider_activity:lord' => 'Rider Live — Low orders',
        'notification:cheques.due_soon' => 'Notification — Cheque due soon',
        'notification:cheques.overdue' => 'Notification — Cheque overdue',
        'notification:delete_request_pending' => 'Notification — Delete request pending',
        'notification:riders.upcoming_duty' => 'Notification — Upcoming duty reminder',
    ],
];
