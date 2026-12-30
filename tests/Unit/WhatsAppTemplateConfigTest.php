<?php

namespace Tests\Unit;

use App\Models\WhatsAppTemplate;
use App\Models\WhatsAppTemplateVariable;
use App\Services\WhatsApp\Context\NotificationContextBuilder;
use App\Services\WhatsApp\Context\RiderActivityAlertContextBuilder;
use App\Services\WhatsApp\Context\WhatsAppContextBuilderRegistry;
use App\Services\WhatsApp\WhatsAppTemplateInjector;
use App\Support\WhatsApp\WhatsAppSendContext;
use Illuminate\Support\Collection;
use Tests\TestCase;

class WhatsAppTemplateConfigTest extends TestCase
{
    public function test_whatsapp_template_config_is_internally_consistent(): void
    {
        $errors = $this->app->make(WhatsAppContextBuilderRegistry::class)->validateConfig();

        $this->assertSame([], $errors, implode("\n", $errors));
    }

    public function test_rider_activity_builder_covers_core_injects(): void
    {
        $builder = $this->app->make(RiderActivityAlertContextBuilder::class);
        $provides = $builder->provides();

        foreach (['rider_name', 'rider_code', 'alert_date', 'fleet_supervisor', 'company_name', 'hours', 'orders', 'duty_date', 'duty_time'] as $inject) {
            $this->assertContains($inject, $provides, "Missing provide for {$inject}");
        }

        $context = $builder->build([
            'rider' => [
                'name' => 'Test Rider',
                'code' => 'R-1',
                'phone' => '971501234567',
                'days_absent' => 2,
                'last_date' => '01 Jan 2026',
                'alert_date' => '2026-11-18',
                'hours' => 7.5,
                'orders' => 12,
                'target' => 10,
                'sup' => 'Supervisor',
                'company_name' => 'FleetValue',
                'duty_date' => '2026-12-30',
                'duty_time' => '10 AM',
            ],
        ]);

        $this->assertInstanceOf(WhatsAppSendContext::class, $context);
        $this->assertSame('Test Rider', $context->get('rider_name'));
        $this->assertSame('R-1', $context->get('rider_code'));
        $this->assertSame('2', $context->get('days_absent'));
        $this->assertSame('01 Jan 2026', $context->get('last_worked_date'));
        $this->assertSame('18 Nov 2026', $context->get('alert_date'));
        $this->assertSame('7.5', $context->get('hours'));
        $this->assertSame('12', $context->get('orders'));
        $this->assertSame('10', $context->get('target'));
        $this->assertSame('Supervisor', $context->get('fleet_supervisor'));
        $this->assertSame('FleetValue', $context->get('company_name'));
        $this->assertSame('30 Dec 2026', $context->get('duty_date'));
        $this->assertSame('10 AM', $context->get('duty_time'));
    }

    public function test_notification_builder_provides_duty_injects(): void
    {
        $builder = $this->app->make(NotificationContextBuilder::class);
        $provides = $builder->provides();
        foreach (['duty_date', 'duty_time', 'hours', 'rider_name', 'rider_code', 'fleet_supervisor', 'company_name'] as $inject) {
            $this->assertContains($inject, $provides);
        }

        $context = $builder->build([
            'company_name' => 'FleetValue',
            'rider_name' => 'Ada',
            'rider_code' => 'A1',
            'duty_date' => '03 Dec 2026',
            'duty_time' => '10:00 AM',
            'hours' => '2',
            'fleet_supervisor' => 'Sam',
        ]);

        $this->assertSame('03 Dec 2026', $context->get('duty_date'));
        $this->assertSame('10:00 AM', $context->get('duty_time'));
        $this->assertSame('2', $context->get('hours'));
    }

    public function test_injector_builds_named_components_from_db_variables(): void
    {
        $template = new WhatsAppTemplate([
            'name' => 'absent_report',
            'language' => 'en',
            'param_style' => 'named',
            'status' => 'active',
            'body_preview' => 'Name: {{name}} ID: {{id}} on {{absent_date}} sup={{supervisor}} co={{company_name}}',
        ]);
        $template->setRelation('variables', $this->variables([
            ['parameter_name' => 'name', 'inject' => 'rider_name'],
            ['parameter_name' => 'id', 'inject' => 'rider_code'],
            ['parameter_name' => 'absent_date', 'inject' => 'alert_date'],
            ['parameter_name' => 'supervisor', 'inject' => 'fleet_supervisor'],
            ['parameter_name' => 'company_name', 'inject' => 'company_name'],
        ]));

        $context = WhatsAppSendContext::fromArray([
            'rider_name' => 'Ada',
            'rider_code' => 'A1',
            'alert_date' => '18 Nov 2026',
            'fleet_supervisor' => 'Sam',
            'company_name' => 'FleetValue',
        ]);

        $built = $this->app->make(WhatsAppTemplateInjector::class)->build($template, $context);
        $this->assertTrue($built['ok'] ?? false, $built['error'] ?? 'build failed');
        $this->assertSame('absent_report', $built['template_name']);
        $params = $built['components'][0]['parameters'] ?? [];
        $byName = collect($params)->keyBy('parameter_name');
        $this->assertSame('Ada', $byName['name']['text']);
        $this->assertSame('A1', $byName['id']['text']);
        $this->assertSame('18 Nov 2026', $byName['absent_date']['text']);
        $this->assertSame('Sam', $byName['supervisor']['text']);

        $preview = $this->app->make(WhatsAppTemplateInjector::class)->previewText($template, $context);
        $this->assertStringContainsString('Ada', (string) $preview);
        $this->assertStringContainsString('A1', (string) $preview);
        $this->assertStringContainsString('18 Nov 2026', (string) $preview);
    }

    public function test_injector_builds_late_for_duty_template(): void
    {
        $template = new WhatsAppTemplate([
            'name' => 'late_for_duty',
            'language' => 'en',
            'param_style' => 'named',
            'status' => 'active',
            'body_preview' => '{{name}} {{id}} {{date}} {{time}} {{hours}} {{supervisor}} {{comppany_name}}',
        ]);
        $template->setRelation('variables', $this->variables([
            ['parameter_name' => 'name', 'inject' => 'rider_name'],
            ['parameter_name' => 'id', 'inject' => 'rider_code'],
            ['parameter_name' => 'date', 'inject' => 'duty_date'],
            ['parameter_name' => 'time', 'inject' => 'duty_time'],
            ['parameter_name' => 'hours', 'inject' => 'hours'],
            ['parameter_name' => 'supervisor', 'inject' => 'fleet_supervisor'],
            ['parameter_name' => 'comppany_name', 'inject' => 'company_name'],
        ]));

        $context = WhatsAppSendContext::fromArray([
            'rider_name' => 'Ada',
            'rider_code' => 'A1',
            'duty_date' => '30 Dec 2026',
            'duty_time' => '10 AM',
            'hours' => '1.5',
            'fleet_supervisor' => 'Sam',
            'company_name' => 'FleetValue',
        ]);

        $template->buttons = [[
            'index' => '0',
            'type' => 'FLOW',
            'text' => 'Respond',
        ]];

        $built = $this->app->make(WhatsAppTemplateInjector::class)->build($template, $context);
        $this->assertTrue($built['ok'] ?? false, $built['error'] ?? 'build failed');
        $byName = collect($built['components'][0]['parameters'] ?? [])->keyBy('parameter_name');
        $this->assertSame('10 AM', $byName['time']['text']);
        $this->assertSame('1.5', $byName['hours']['text']);
        $this->assertSame('30 Dec 2026', $byName['date']['text']);
        $this->assertSame('flow', $built['components'][1]['sub_type'] ?? null);
    }

    public function test_injector_builds_upcoming_duty_template(): void
    {
        $template = new WhatsAppTemplate([
            'name' => 'upcoming_duty_notification',
            'language' => 'en',
            'param_style' => 'named',
            'status' => 'active',
            'body_preview' => '{{name}} {{id}} {{date}} {{time}} {{hours}} {{supervisor}} {{comppany_name}}',
        ]);
        $template->setRelation('variables', $this->variables([
            ['parameter_name' => 'name', 'inject' => 'rider_name'],
            ['parameter_name' => 'id', 'inject' => 'rider_code'],
            ['parameter_name' => 'date', 'inject' => 'duty_date'],
            ['parameter_name' => 'time', 'inject' => 'duty_time'],
            ['parameter_name' => 'hours', 'inject' => 'hours'],
            ['parameter_name' => 'supervisor', 'inject' => 'fleet_supervisor'],
            ['parameter_name' => 'comppany_name', 'inject' => 'company_name'],
        ]));

        $context = WhatsAppSendContext::fromArray([
            'rider_name' => 'Ada',
            'rider_code' => 'A1',
            'duty_date' => '03 Dec 2026',
            'duty_time' => '10:00 AM',
            'hours' => '2',
            'fleet_supervisor' => 'Sam',
            'company_name' => 'FleetValue',
        ]);

        $built = $this->app->make(WhatsAppTemplateInjector::class)->build($template, $context);
        $this->assertTrue($built['ok'] ?? false, $built['error'] ?? 'build failed');
        $byName = collect($built['components'][0]['parameters'] ?? [])->keyBy('parameter_name');
        $this->assertSame('2', $byName['hours']['text']);
        $this->assertSame('10:00 AM', $byName['time']['text']);
        $this->assertSame('FleetValue', $byName['comppany_name']['text']);
    }

    public function test_builder_treats_em_dash_last_date_as_missing(): void
    {
        $context = $this->app->make(RiderActivityAlertContextBuilder::class)->build([
            'rider' => [
                'name' => 'X',
                'code' => '1',
                'last_date' => '—',
                'sup' => 'S',
                'company_name' => 'C',
                'days_absent' => 1,
            ],
        ]);

        $this->assertNull($context->get('last_worked_date'));
    }

    public function test_off_multi_day_triggers_are_removed(): void
    {
        $triggers = config('whatsapp_templates.triggers', []);
        $this->assertArrayNotHasKey('rider_activity:off2', $triggers);
        $this->assertArrayNotHasKey('rider_activity:off4', $triggers);
        $this->assertArrayNotHasKey('rider_activity:off6', $triggers);
        $this->assertArrayHasKey('rider_activity:off', $triggers);
        $this->assertArrayHasKey('notification:riders.upcoming_duty', $triggers);
        $this->assertArrayNotHasKey('rider_activity:labs', $triggers);
        $this->assertArrayNotHasKey('rider_activity:lhrs', $triggers);
        $this->assertArrayNotHasKey('rider_activity:lord', $triggers);
        $this->assertArrayHasKey('rider_activity:late', $triggers);
    }

    public function test_preview_payload_lists_all_missing_injects(): void
    {
        $template = new WhatsAppTemplate([
            'name' => 'absent_report',
            'language' => 'en',
            'param_style' => 'named',
            'status' => 'active',
            'body_preview' => 'Name: {{name}}',
        ]);
        $template->setRelation('variables', $this->variables([
            ['parameter_name' => 'name', 'inject' => 'rider_name'],
            ['parameter_name' => 'id', 'inject' => 'rider_code'],
            ['parameter_name' => 'absent_date', 'inject' => 'alert_date'],
            ['parameter_name' => 'supervisor', 'inject' => 'fleet_supervisor'],
            ['parameter_name' => 'company_name', 'inject' => 'company_name'],
        ]));

        $context = WhatsAppSendContext::fromArray([
            'rider_name' => 'Ada',
            'rider_code' => 'A1',
        ]);

        $payload = $this->app->make(WhatsAppTemplateInjector::class)->previewPayload($template, $context);
        $this->assertFalse($payload['ok']);
        $this->assertNull($payload['text']);
        $this->assertEqualsCanonicalizing(
            ['alert_date', 'fleet_supervisor', 'company_name'],
            $payload['missing_injects']
        );
        $this->assertNotEmpty($payload['missing_inject_labels']);
        $this->assertCount(count($payload['missing_injects']), $payload['missing_inject_labels']);
    }

    /**
     * @param  list<array{parameter_name: string, inject: string}>  $rows
     * @return Collection<int, WhatsAppTemplateVariable>
     */
    private function variables(array $rows): Collection
    {
        $out = collect();
        foreach ($rows as $i => $row) {
            $out->push(new WhatsAppTemplateVariable([
                'component' => 'body',
                'position' => $i + 1,
                'parameter_name' => $row['parameter_name'],
                'placeholder_key' => $row['inject'],
                'is_required' => true,
            ]));
        }

        return $out;
    }
}
