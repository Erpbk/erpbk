<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (! Schema::hasTable('whatsapp_templates') || ! Schema::hasTable('whatsapp_template_variables')) {
            return;
        }

        $injections = $this->seedInjections();
        $now = now();

        foreach ($injections as $templateName => $row) {
            $name = trim((string) $templateName);
            $language = trim((string) ($row['language'] ?? 'en')) ?: 'en';
            $paramStyle = trim((string) ($row['param_style'] ?? 'named')) ?: 'named';
            if ($name === '') {
                continue;
            }

            $templateId = DB::table('whatsapp_templates')
                ->where('name', $name)
                ->where('language', $language)
                ->value('id');

            if (! $templateId) {
                $templateId = DB::table('whatsapp_templates')->insertGetId([
                    'label' => $name,
                    'name' => $name,
                    'language' => $language,
                    'category' => null,
                    'param_style' => in_array($paramStyle, ['named', 'positional'], true) ? $paramStyle : 'named',
                    'status' => 'active',
                    'body_preview' => $row['body_preview'] ?? null,
                    'created_at' => $now,
                    'updated_at' => $now,
                ]);
            } else {
                $update = [
                    'param_style' => in_array($paramStyle, ['named', 'positional'], true) ? $paramStyle : 'named',
                    'updated_at' => $now,
                ];
                if (! empty($row['body_preview'])) {
                    $existingPreview = DB::table('whatsapp_templates')->where('id', $templateId)->value('body_preview');
                    if (trim((string) $existingPreview) === '') {
                        $update['body_preview'] = $row['body_preview'];
                    }
                }
                DB::table('whatsapp_templates')->where('id', $templateId)->update($update);
            }

            $variables = is_array($row['variables'] ?? null) ? $row['variables'] : [];
            $positionByComponent = [];
            foreach ($variables as $variable) {
                if (! is_array($variable)) {
                    continue;
                }
                $component = strtolower(trim((string) ($variable['component'] ?? 'body'))) ?: 'body';
                if (! in_array($component, ['body', 'header', 'button'], true)) {
                    $component = 'body';
                }
                $positionByComponent[$component] = ($positionByComponent[$component] ?? 0) + 1;
                $position = $positionByComponent[$component];
                $parameterName = trim((string) ($variable['parameter_name'] ?? '')) ?: null;
                $inject = trim((string) ($variable['inject'] ?? '')) ?: null;
                if ($inject === null || $inject === '') {
                    continue;
                }

                $existingId = DB::table('whatsapp_template_variables')
                    ->where('whatsapp_template_id', $templateId)
                    ->where('component', $component)
                    ->where('position', $position)
                    ->value('id');

                $payload = [
                    'parameter_name' => $parameterName,
                    'placeholder_key' => $inject,
                    'label' => $inject,
                    'is_required' => true,
                    'updated_at' => $now,
                ];

                if ($existingId) {
                    DB::table('whatsapp_template_variables')->where('id', $existingId)->update($payload);
                } else {
                    DB::table('whatsapp_template_variables')->insert(array_merge($payload, [
                        'whatsapp_template_id' => $templateId,
                        'component' => $component,
                        'position' => $position,
                        'sample_value' => null,
                        'created_at' => $now,
                    ]));
                }
            }
        }
    }

    public function down(): void
    {
        // Keep seeded variable rows; they may have been edited in admin.
    }

    /**
     * @return array<string, array<string, mixed>>
     */
    private function seedInjections(): array
    {
        return [
            'absent_report' => [
                'language' => 'en',
                'param_style' => 'named',
                'variables' => [
                    ['component' => 'body', 'parameter_name' => 'name', 'inject' => 'rider_name'],
                    ['component' => 'body', 'parameter_name' => 'id', 'inject' => 'rider_code'],
                    ['component' => 'body', 'parameter_name' => 'absent_date', 'inject' => 'alert_date'],
                    ['component' => 'body', 'parameter_name' => 'supervisor', 'inject' => 'fleet_supervisor'],
                    ['component' => 'body', 'parameter_name' => 'company_name', 'inject' => 'company_name'],
                ],
            ],
            'multiple_absents_report' => [
                'language' => 'en',
                'param_style' => 'named',
                'variables' => [
                    ['component' => 'body', 'parameter_name' => 'name', 'inject' => 'rider_name'],
                    ['component' => 'body', 'parameter_name' => 'id', 'inject' => 'rider_code'],
                    ['component' => 'body', 'parameter_name' => 'absent_days', 'inject' => 'days_absent'],
                    ['component' => 'body', 'parameter_name' => 'last_date', 'inject' => 'last_worked_date'],
                    ['component' => 'body', 'parameter_name' => 'supervisor', 'inject' => 'fleet_supervisor'],
                    ['component' => 'body', 'parameter_name' => 'company_name', 'inject' => 'company_name'],
                ],
            ],
            'hours_report' => [
                'language' => 'en',
                'param_style' => 'named',
                'variables' => [
                    ['component' => 'body', 'parameter_name' => 'name', 'inject' => 'rider_name'],
                    ['component' => 'body', 'parameter_name' => 'id', 'inject' => 'rider_code'],
                    ['component' => 'body', 'parameter_name' => 'hours', 'inject' => 'hours'],
                    ['component' => 'body', 'parameter_name' => 'reference_date', 'inject' => 'alert_date'],
                    ['component' => 'body', 'parameter_name' => 'supervisor', 'inject' => 'fleet_supervisor'],
                    ['component' => 'body', 'parameter_name' => 'company_name', 'inject' => 'company_name'],
                ],
            ],
            'orders_report' => [
                'language' => 'en',
                'param_style' => 'named',
                'variables' => [
                    ['component' => 'body', 'parameter_name' => 'name', 'inject' => 'rider_name'],
                    ['component' => 'body', 'parameter_name' => 'id', 'inject' => 'rider_code'],
                    ['component' => 'body', 'parameter_name' => 'orders', 'inject' => 'orders'],
                    ['component' => 'body', 'parameter_name' => 'reference_date', 'inject' => 'alert_date'],
                    ['component' => 'body', 'parameter_name' => 'supervisor', 'inject' => 'fleet_supervisor'],
                    ['component' => 'body', 'parameter_name' => 'company_name', 'inject' => 'company_name'],
                ],
            ],
            'upcoming_duty_notification' => [
                'language' => 'en',
                'param_style' => 'named',
                'body_preview' => "Hello !\r\nName: {{name}}\r\nID: {{id}}\r\nDuty Date: {{date}}\r\nDuty Start Time: {{time}}\r\n\r\nYour scheduled duty is set to start in {{hours}} hours.\r\nFor any clarification regarding your duty schedule, please contact your supervisor {{supervisor}}.\r\n\r\nRegards,\r\n-- {{comppany_name}} --",
                'variables' => [
                    ['component' => 'body', 'parameter_name' => 'name', 'inject' => 'rider_name'],
                    ['component' => 'body', 'parameter_name' => 'id', 'inject' => 'rider_code'],
                    ['component' => 'body', 'parameter_name' => 'date', 'inject' => 'duty_date'],
                    ['component' => 'body', 'parameter_name' => 'time', 'inject' => 'duty_time'],
                    ['component' => 'body', 'parameter_name' => 'hours', 'inject' => 'hours'],
                    ['component' => 'body', 'parameter_name' => 'supervisor', 'inject' => 'fleet_supervisor'],
                    ['component' => 'body', 'parameter_name' => 'comppany_name', 'inject' => 'company_name'],
                ],
            ],
        ];
    }
};
