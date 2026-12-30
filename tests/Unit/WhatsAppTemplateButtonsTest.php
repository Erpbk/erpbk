<?php

namespace Tests\Unit;

use App\Models\WhatsAppTemplate;
use App\Models\WhatsAppTemplateVariable;
use App\Services\WhatsApp\WhatsAppCloudApiClient;
use App\Services\WhatsApp\WhatsAppTemplateCatalogSyncService;
use App\Services\WhatsApp\WhatsAppTemplateInjector;
use App\Support\WhatsApp\WhatsAppSendContext;
use Tests\TestCase;

class WhatsAppTemplateButtonsTest extends TestCase
{
    public function test_parse_components_keeps_flow_buttons(): void
    {
        $sync = new WhatsAppTemplateCatalogSyncService(app(WhatsAppCloudApiClient::class));
        [$preview, $variables, $style, $buttons] = $sync->parseComponents([
            [
                'type' => 'BODY',
                'text' => 'Name: {{name}}',
            ],
            [
                'type' => 'BUTTONS',
                'buttons' => [
                    [
                        'type' => 'FLOW',
                        'text' => 'Respond',
                        'flow_id' => 1651289009483420,
                        'flow_action' => 'NAVIGATE',
                        'navigate_screen' => 'QUESTION_ONE',
                    ],
                ],
            ],
        ]);

        $this->assertSame('Name: {{name}}', $preview);
        $this->assertSame('named', $style);
        $this->assertCount(1, $variables);
        $this->assertSame('FLOW', $buttons[0]['type'] ?? null);
        $this->assertSame('0', $buttons[0]['index'] ?? null);
        $this->assertSame('Respond', $buttons[0]['text'] ?? null);
        $this->assertSame('1651289009483420', $buttons[0]['flow_id'] ?? null);
    }

    public function test_injector_adds_flow_button_component(): void
    {
        $template = new WhatsAppTemplate([
            'name' => 'late_for_duty',
            'language' => 'en',
            'param_style' => 'named',
            'status' => 'active',
            'buttons' => [[
                'index' => '0',
                'type' => 'FLOW',
                'text' => 'Respond',
                'flow_id' => '1651289009483420',
            ]],
        ]);
        $template->setRelation('variables', collect([
            new WhatsAppTemplateVariable([
                'component' => 'body',
                'position' => 1,
                'parameter_name' => 'name',
                'placeholder_key' => 'rider_name',
            ]),
        ]));

        $built = app(WhatsAppTemplateInjector::class)->build(
            $template,
            WhatsAppSendContext::fromArray(['rider_name' => 'Ada'])
        );

        $this->assertTrue($built['ok'] ?? false, $built['error'] ?? 'build failed');
        $this->assertSame('body', $built['components'][0]['type'] ?? null);
        $button = $built['components'][1] ?? [];
        $this->assertSame('button', $button['type'] ?? null);
        $this->assertSame('flow', $button['sub_type'] ?? null);
        $this->assertSame('0', $button['index'] ?? null);
        $this->assertSame('action', $button['parameters'][0]['type'] ?? null);
        $this->assertSame('unused', $button['parameters'][0]['action']['flow_token'] ?? null);
    }

    public function test_body_only_template_does_not_add_buttons(): void
    {
        $template = new WhatsAppTemplate([
            'name' => 'absent_report',
            'language' => 'en',
            'param_style' => 'named',
            'status' => 'active',
        ]);
        $template->setRelation('variables', collect([
            new WhatsAppTemplateVariable([
                'component' => 'body',
                'position' => 1,
                'parameter_name' => 'name',
                'placeholder_key' => 'rider_name',
            ]),
        ]));

        $built = app(WhatsAppTemplateInjector::class)->build(
            $template,
            WhatsAppSendContext::fromArray(['rider_name' => 'Ada'])
        );

        $this->assertTrue($built['ok'] ?? false, $built['error'] ?? 'build failed');
        $this->assertCount(1, $built['components']);
        $this->assertSame('body', $built['components'][0]['type']);
    }

    public function test_ordered_values_use_named_parameters_and_flow_button(): void
    {
        $template = new WhatsAppTemplate([
            'name' => 'late_for_duty',
            'language' => 'en',
            'param_style' => 'named',
            'status' => 'active',
            'buttons' => [[
                'index' => '0',
                'type' => 'FLOW',
                'text' => 'Respond',
            ]],
        ]);
        $template->setRelation('variables', collect([
            new WhatsAppTemplateVariable([
                'component' => 'body',
                'position' => 1,
                'parameter_name' => 'name',
                'placeholder_key' => 'rider_name',
            ]),
            new WhatsAppTemplateVariable([
                'component' => 'body',
                'position' => 2,
                'parameter_name' => 'id',
                'placeholder_key' => 'rider_code',
            ]),
        ]));

        $components = app(WhatsAppTemplateInjector::class)
            ->componentsFromOrderedValues($template, ['Ada', '2292']);

        $this->assertSame('body', $components[0]['type'] ?? null);
        $this->assertSame('name', $components[0]['parameters'][0]['parameter_name'] ?? null);
        $this->assertSame('Ada', $components[0]['parameters'][0]['text'] ?? null);
        $this->assertSame('id', $components[0]['parameters'][1]['parameter_name'] ?? null);
        $this->assertSame('2292', $components[0]['parameters'][1]['text'] ?? null);
        $this->assertSame('flow', $components[1]['sub_type'] ?? null);
    }

    public function test_sample_components_fill_missing_values_for_test_send(): void
    {
        $template = new WhatsAppTemplate([
            'name' => 'late_for_duty',
            'language' => 'en',
            'param_style' => 'named',
            'status' => 'active',
            'buttons' => [[
                'index' => '0',
                'type' => 'FLOW',
                'text' => 'Respond',
            ]],
        ]);
        $template->setRelation('variables', collect([
            new WhatsAppTemplateVariable([
                'component' => 'body',
                'position' => 1,
                'parameter_name' => 'name',
                'sample_value' => 'Sample Rider',
            ]),
            new WhatsAppTemplateVariable([
                'component' => 'body',
                'position' => 2,
                'parameter_name' => 'id',
                'sample_value' => null,
            ]),
        ]));

        $components = app(WhatsAppTemplateInjector::class)->componentsFromSamples($template);

        $this->assertSame('Sample Rider', $components[0]['parameters'][0]['text'] ?? null);
        $this->assertSame('-', $components[0]['parameters'][1]['text'] ?? null);
        $this->assertSame('id', $components[0]['parameters'][1]['parameter_name'] ?? null);
        $this->assertSame('flow', $components[1]['sub_type'] ?? null);
    }
}
