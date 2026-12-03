<?php

namespace App\Services\WhatsApp;

use App\Models\WhatsAppConnection;
use App\Models\WhatsAppTemplate;
use App\Models\WhatsAppTemplateVariable;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;

class WhatsAppTemplateCatalogSyncService
{
    public function __construct(private readonly WhatsAppCloudApiClient $client)
    {
    }

    /**
     * @return array{ok: bool, synced?: int, skipped?: int, error?: string}
     */
    public function syncFromConnection(WhatsAppConnection $connection): array
    {
        $result = $this->client->listMessageTemplates($connection);
        if (! ($result['ok'] ?? false)) {
            return [
                'ok' => false,
                'error' => (string) ($result['error'] ?? 'Failed to list Meta templates.'),
            ];
        }

        $templates = is_array($result['templates'] ?? null) ? $result['templates'] : [];
        $synced = 0;
        $skipped = 0;

        foreach ($templates as $row) {
            if (! is_array($row)) {
                $skipped++;
                continue;
            }
            $name = trim((string) ($row['name'] ?? ''));
            $language = trim((string) (data_get($row, 'language') ?? 'en')) ?: 'en';
            if ($name === '') {
                $skipped++;
                continue;
            }

            $statusRaw = strtoupper(trim((string) ($row['status'] ?? '')));
            $status = in_array($statusRaw, ['APPROVED', 'ACTIVE'], true)
                ? WhatsAppTemplate::STATUS_ACTIVE
                : WhatsAppTemplate::STATUS_INACTIVE;

            $category = strtolower(trim((string) ($row['category'] ?? ''))) ?: null;
            $components = is_array($row['components'] ?? null) ? $row['components'] : [];
            [$bodyPreview, $variables, $paramStyle] = $this->parseComponents($components);

            try {
                DB::transaction(function () use ($name, $language, $status, $category, $bodyPreview, $variables, $paramStyle, &$synced) {
                    /** @var WhatsAppTemplate $template */
                    $template = WhatsAppTemplate::query()->firstOrNew([
                        'name' => $name,
                        'language' => $language,
                    ]);

                    $template->fill([
                        'label' => $template->label ?: $name,
                        'category' => $category,
                        'param_style' => $paramStyle,
                        'status' => $status,
                        'body_preview' => $bodyPreview !== '' ? $bodyPreview : $template->body_preview,
                    ]);
                    $template->save();

                    $existingByKey = $template->variables()
                        ->get()
                        ->keyBy(fn (WhatsAppTemplateVariable $v) => $v->component.'|'.$v->position);

                    $keepIds = [];
                    foreach ($variables as $variable) {
                        $key = $variable['component'].'|'.$variable['position'];
                        /** @var WhatsAppTemplateVariable|null $existing */
                        $existing = $existingByKey->get($key);
                        $placeholder = $existing?->placeholder_key;
                        if ($placeholder === null || trim((string) $placeholder) === '') {
                            // Try preserve by parameter_name match across positions.
                            $param = (string) ($variable['parameter_name'] ?? '');
                            if ($param !== '') {
                                $byParam = $template->variables()
                                    ->where('parameter_name', $param)
                                    ->whereNotNull('placeholder_key')
                                    ->where('placeholder_key', '!=', '')
                                    ->first();
                                if ($byParam) {
                                    $placeholder = $byParam->placeholder_key;
                                }
                            }
                        }

                        if ($existing) {
                            $existing->fill([
                                'parameter_name' => $variable['parameter_name'],
                                'placeholder_key' => $placeholder !== null && trim((string) $placeholder) !== ''
                                    ? $placeholder
                                    : $existing->placeholder_key,
                                'label' => $existing->label ?: $variable['parameter_name'],
                                'sample_value' => $variable['sample_value'],
                                'is_required' => true,
                            ]);
                            $existing->save();
                            $keepIds[] = $existing->id;
                        } else {
                            $created = $template->variables()->create([
                                'component' => $variable['component'],
                                'position' => $variable['position'],
                                'parameter_name' => $variable['parameter_name'],
                                'placeholder_key' => $placeholder !== null && trim((string) $placeholder) !== ''
                                    ? $placeholder
                                    : null,
                                'label' => $variable['parameter_name'],
                                'sample_value' => $variable['sample_value'],
                                'is_required' => true,
                            ]);
                            $keepIds[] = $created->id;
                        }
                    }

                    if ($keepIds !== []) {
                        $template->variables()->whereNotIn('id', $keepIds)->delete();
                    }

                    $synced++;
                });
            } catch (\Throwable $e) {
                Log::warning('whatsapp.template_sync_row_failed', [
                    'name' => $name,
                    'language' => $language,
                    'error' => $e->getMessage(),
                ]);
                $skipped++;
            }
        }

        return [
            'ok' => true,
            'synced' => $synced,
            'skipped' => $skipped,
        ];
    }

    /**
     * @param  list<array<string, mixed>>  $components
     * @return array{0: string, 1: list<array<string, mixed>>, 2: string}
     */
    private function parseComponents(array $components): array
    {
        $bodyPreview = '';
        $variables = [];
        $paramStyle = WhatsAppTemplate::PARAM_POSITIONAL;
        $namedDetected = false;

        foreach ($components as $component) {
            if (! is_array($component)) {
                continue;
            }
            $type = strtolower(trim((string) ($component['type'] ?? '')));
            if (! in_array($type, ['body', 'header', 'button'], true)) {
                continue;
            }

            $text = (string) ($component['text'] ?? '');
            if ($type === 'body' && $text !== '') {
                $bodyPreview = $text;
            }

            $examples = data_get($component, 'example.body_text.0');
            if (! is_array($examples)) {
                $examples = data_get($component, 'example.header_text');
            }
            if (! is_array($examples)) {
                $examples = [];
            }

            if (preg_match_all('/\{\{\s*([a-zA-Z0-9_]+)\s*\}\}/', $text, $matches)) {
                $names = $matches[1] ?? [];
                foreach ($names as $i => $paramName) {
                    $paramName = trim((string) $paramName);
                    if ($paramName === '') {
                        continue;
                    }
                    if (! ctype_digit($paramName)) {
                        $namedDetected = true;
                    }
                    $variables[] = [
                        'component' => $type,
                        'position' => $i + 1,
                        'parameter_name' => ctype_digit($paramName) ? null : $paramName,
                        'sample_value' => isset($examples[$i]) ? (string) $examples[$i] : null,
                    ];
                }
            } elseif ($examples !== []) {
                foreach (array_values($examples) as $i => $sample) {
                    $variables[] = [
                        'component' => $type,
                        'position' => $i + 1,
                        'parameter_name' => null,
                        'sample_value' => (string) $sample,
                    ];
                }
            }
        }

        if ($namedDetected) {
            $paramStyle = WhatsAppTemplate::PARAM_NAMED;
        }

        return [$bodyPreview, $variables, $paramStyle];
    }
}
