<?php

namespace App\Services\WhatsApp;

use App\Models\WhatsAppTemplate;
use App\Models\WhatsAppTemplateVariable;
use App\Support\WhatsApp\WhatsAppSendContext;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\Log;

class WhatsAppTemplateInjector
{
    /**
     * Build Meta template components from DB variables + typed context.
     * Fail-closed when any required inject is missing, unless $missingPlaceholder
     * is provided (e.g. "-") — then missing values are filled with that string.
     *
     * @return array{
     *   ok: bool,
     *   components?: list<array<string, mixed>>,
     *   error?: string,
     *   missing_injects?: list<string>,
     *   template_name?: string,
     *   language?: string
     * }
     */
    public function build(WhatsAppTemplate $template, WhatsAppSendContext $context, ?string $missingPlaceholder = null): array
    {
        $name = trim((string) $template->name);
        $language = trim((string) ($template->language ?: 'en')) ?: 'en';
        $variables = $this->variablesFor($template);

        if ($variables->isEmpty()) {
            $buttonComponents = $this->buttonSendComponents($template);
            if ($buttonComponents !== []) {
                return [
                    'ok' => true,
                    'components' => $buttonComponents,
                    'missing_injects' => [],
                    'template_name' => $name,
                    'language' => $language,
                ];
            }

            return [
                'ok' => false,
                'error' => "No injection variables for template [{$name}/{$language}].",
                'missing_injects' => [],
                'template_name' => $name,
                'language' => $language,
            ];
        }

        $paramStyle = (string) ($template->param_style ?? 'positional');
        $allowedInjectKeys = array_keys(config('whatsapp_templates.inject_keys', []));

        $byComponent = [];
        $missingInjects = [];
        $mappedVariables = $variables->filter(fn (WhatsAppTemplateVariable $row) => trim((string) ($row->placeholder_key ?? '')) !== '');
        if ($mappedVariables->isEmpty()) {
            $buttonComponents = $this->buttonSendComponents($template);
            if ($buttonComponents !== []) {
                return [
                    'ok' => true,
                    'components' => $buttonComponents,
                    'missing_injects' => [],
                    'template_name' => $name,
                    'language' => $language,
                ];
            }

            return [
                'ok' => false,
                'error' => "No mapped inject keys for template [{$name}/{$language}].",
                'missing_injects' => [],
                'template_name' => $name,
                'language' => $language,
            ];
        }

        foreach ($mappedVariables as $index => $row) {
            $injectKey = trim((string) ($row->placeholder_key ?? ''));
            if ($injectKey === '' || ! in_array($injectKey, $allowedInjectKeys, true)) {
                return [
                    'ok' => false,
                    'error' => "Invalid inject key [{$injectKey}] at variable index {$index}.",
                    'missing_injects' => [],
                    'template_name' => $name,
                    'language' => $language,
                ];
            }

            $value = $context->get($injectKey);
            if ($value === null) {
                $missingInjects[] = $injectKey;
                if ($missingPlaceholder === null) {
                    continue;
                }
                $value = $missingPlaceholder;
            }

            $component = strtolower(trim((string) ($row->component ?? 'body'))) ?: 'body';
            if (! in_array($component, ['body', 'header', 'button'], true)) {
                $component = 'body';
            }

            $param = [
                'type' => 'text',
                'text' => mb_substr($value, 0, 1024),
            ];
            if ($paramStyle === 'named' && $component !== 'button') {
                $parameterName = trim((string) ($row->parameter_name ?? ''));
                if ($parameterName === '') {
                    return [
                        'ok' => false,
                        'error' => "Named template [{$name}] missing parameter_name at index {$index}.",
                        'missing_injects' => [],
                        'template_name' => $name,
                        'language' => $language,
                    ];
                }
                $param['parameter_name'] = $parameterName;
            }

            if ($component === 'button') {
                $position = max(1, (int) ($row->position ?? 1));
                $byComponent['button'][$position - 1] = $param;
            } else {
                $byComponent[$component][] = $param;
            }
        }

        $missingInjects = array_values(array_unique($missingInjects));
        if ($missingInjects !== []) {
            Log::info('whatsapp.inject_missing', [
                'template' => $name,
                'injects' => $missingInjects,
                'filled_with' => $missingPlaceholder,
            ]);
        }

        if ($missingInjects !== [] && $missingPlaceholder === null) {
            return [
                'ok' => false,
                'error' => 'Missing required inject value(s): '.implode(', ', $missingInjects).'.',
                'missing_injects' => $missingInjects,
                'template_name' => $name,
                'language' => $language,
            ];
        }

        $components = [];
        foreach (['header', 'body'] as $component) {
            if (empty($byComponent[$component])) {
                continue;
            }
            $components[] = [
                'type' => $component,
                'parameters' => $byComponent[$component],
            ];
        }
        foreach ($this->buttonSendComponents($template, $byComponent['button'] ?? []) as $buttonComponent) {
            $components[] = $buttonComponent;
        }

        return [
            'ok' => true,
            'components' => $components,
            'missing_injects' => $missingInjects,
            'template_name' => $name,
            'language' => $language,
        ];
    }

    /**
     * Button components Meta requires at send time (Flow, dynamic URL, copy code).
     *
     * @param  list<array<string, mixed>>  $mappedButtonParams
     * @return list<array<string, mixed>>
     */
    public function buttonSendComponents(WhatsAppTemplate $template, array $mappedButtonParams = []): array
    {
        $buttons = is_array($template->buttons) ? $template->buttons : [];
        $out = [];

        if ($buttons === []) {
            if ($mappedButtonParams === []) {
                return [];
            }

            return [[
                'type' => 'button',
                'sub_type' => 'quick_reply',
                'index' => '0',
                'parameters' => $mappedButtonParams,
            ]];
        }

        foreach (array_values($buttons) as $i => $button) {
            if (! is_array($button)) {
                continue;
            }
            $index = trim((string) ($button['index'] ?? $i));
            if ($index === '') {
                $index = (string) $i;
            }
            $buttonType = strtoupper(trim((string) ($button['type'] ?? '')));
            $mapped = $mappedButtonParams[(int) $index] ?? $mappedButtonParams[$i] ?? null;

            if ($buttonType === 'FLOW') {
                $out[] = [
                    'type' => 'button',
                    'sub_type' => 'flow',
                    'index' => $index,
                    'parameters' => [[
                        'type' => 'action',
                        'action' => [
                            'flow_token' => 'unused',
                        ],
                    ]],
                ];
                continue;
            }

            if ($buttonType === 'URL' && (is_array($mapped) || $this->urlHasVariable((string) ($button['url'] ?? '')))) {
                $text = is_array($mapped) ? trim((string) ($mapped['text'] ?? '')) : '';
                if ($text === '') {
                    continue;
                }
                $out[] = [
                    'type' => 'button',
                    'sub_type' => 'url',
                    'index' => $index,
                    'parameters' => [[
                        'type' => 'text',
                        'text' => $text,
                    ]],
                ];
                continue;
            }

            if ($buttonType === 'COPY_CODE') {
                $code = is_array($mapped) ? trim((string) ($mapped['text'] ?? '')) : '';
                if ($code === '' && is_array($button['example'] ?? null)) {
                    $code = trim((string) (($button['example'][0] ?? '') ?: ''));
                } elseif ($code === '' && is_string($button['example'] ?? null)) {
                    $code = trim((string) $button['example']);
                }
                if ($code === '') {
                    continue;
                }
                $out[] = [
                    'type' => 'button',
                    'sub_type' => 'copy_code',
                    'index' => $index,
                    'parameters' => [[
                        'type' => 'coupon_code',
                        'coupon_code' => $code,
                    ]],
                ];
                continue;
            }

            if ($buttonType === 'QUICK_REPLY' && is_array($mapped)) {
                $payload = trim((string) ($mapped['text'] ?? ''));
                if ($payload === '') {
                    continue;
                }
                $out[] = [
                    'type' => 'button',
                    'sub_type' => 'quick_reply',
                    'index' => $index,
                    'parameters' => [[
                        'type' => 'payload',
                        'payload' => $payload,
                    ]],
                ];
            }
        }

        return $out;
    }

    /**
     * Build Meta components from ordered compose/test values plus catalog buttons.
     *
     * @param  list<string>  $values
     * @return list<array<string, mixed>>
     */
    public function componentsFromOrderedValues(WhatsAppTemplate $template, array $values): array
    {
        $values = array_values(array_map(fn ($value) => (string) $value, $values));
        $bodyVariables = $this->variablesFor($template)
            ->filter(fn (WhatsAppTemplateVariable $row) => strtolower(trim((string) ($row->component ?? 'body'))) === 'body')
            ->sortBy('position')
            ->values();

        $parameters = [];
        if ($bodyVariables->isEmpty()) {
            foreach ($values as $value) {
                $parameters[] = [
                    'type' => 'text',
                    'text' => mb_substr($value, 0, 1024),
                ];
            }
        } else {
            $paramStyle = (string) ($template->param_style ?? 'positional');
            foreach ($bodyVariables as $index => $row) {
                if (! array_key_exists($index, $values)) {
                    break;
                }
                $param = [
                    'type' => 'text',
                    'text' => mb_substr($values[$index], 0, 1024),
                ];
                if ($paramStyle === 'named') {
                    $parameterName = trim((string) ($row->parameter_name ?? ''));
                    if ($parameterName !== '') {
                        $param['parameter_name'] = $parameterName;
                    }
                }
                $parameters[] = $param;
            }
        }

        $components = [];
        if ($parameters !== []) {
            $components[] = [
                'type' => 'body',
                'parameters' => $parameters,
            ];
        }
        foreach ($this->buttonSendComponents($template) as $buttonComponent) {
            $components[] = $buttonComponent;
        }

        return $components;
    }

    /**
     * Sample/fallback components for admin test sends.
     *
     * @return list<array<string, mixed>>
     */
    public function componentsFromSamples(WhatsAppTemplate $template, string $fallback = '-'): array
    {
        $values = [];
        $bodyVariables = $this->variablesFor($template)
            ->filter(fn (WhatsAppTemplateVariable $row) => strtolower(trim((string) ($row->component ?? 'body'))) === 'body')
            ->sortBy('position')
            ->values();
        foreach ($bodyVariables as $row) {
            $sample = trim((string) ($row->sample_value ?? ''));
            $values[] = $sample !== '' ? $sample : $fallback;
        }

        return $this->componentsFromOrderedValues($template, $values);
    }

    private function urlHasVariable(string $url): bool
    {
        return preg_match('/\{\{\s*[a-zA-Z0-9_]+\s*\}\}/', $url) === 1;
    }

    /**
     * Preview body text by substituting inject values into body_preview or parameter list.
     */
    public function previewText(WhatsAppTemplate $template, WhatsAppSendContext $context, ?string $missingPlaceholder = null): ?string
    {
        $payload = $this->previewPayload($template, $context, $missingPlaceholder);

        return $payload['text'] ?? null;
    }

    /**
     * Single-pass inject + preview. On success also returns Meta send fields
     * (template_name / language / components) so callers need not call build() again.
     *
     * @return array{
     *   ok: bool,
     *   text: ?string,
     *   missing_injects: list<string>,
     *   missing_inject_labels: list<string>,
     *   error: ?string,
     *   template_name?: string,
     *   language?: string,
     *   components?: list<array<string, mixed>>
     * }
     */
    public function previewPayload(WhatsAppTemplate $template, WhatsAppSendContext $context, ?string $missingPlaceholder = null): array
    {
        $built = $this->build($template, $context, $missingPlaceholder);
        $missing = is_array($built['missing_injects'] ?? null) ? $built['missing_injects'] : [];
        $labelsMap = config('whatsapp_templates.inject_keys', []);
        $labels = [];
        foreach ($missing as $key) {
            $labels[] = is_string($labelsMap[$key] ?? null) && $labelsMap[$key] !== ''
                ? (string) $labelsMap[$key]
                : (string) $key;
        }

        if (! ($built['ok'] ?? false)) {
            return [
                'ok' => false,
                'text' => null,
                'missing_injects' => $missing,
                'missing_inject_labels' => $labels,
                'error' => (string) ($built['error'] ?? 'inject_failed'),
                'template_name' => $built['template_name'] ?? null,
                'language' => $built['language'] ?? null,
            ];
        }

        $meta = [
            'template_name' => (string) ($built['template_name'] ?? $template->name),
            'language' => (string) ($built['language'] ?? ($template->language ?: 'en')),
            'components' => $built['components'] ?? [],
        ];

        $preview = trim((string) ($template->body_preview ?? ''));
        if ($preview !== '') {
            foreach ($this->variablesFor($template) as $row) {
                $param = trim((string) ($row->parameter_name ?? ''));
                $inject = trim((string) ($row->placeholder_key ?? ''));
                $value = $context->get($inject);
                if ($value === null) {
                    $value = $missingPlaceholder ?? '';
                }
                if ($param !== '') {
                    $preview = str_replace('{{'.$param.'}}', $value, $preview);
                }
            }

            return array_merge([
                'ok' => true,
                'text' => $preview,
                'missing_injects' => $missing,
                'missing_inject_labels' => $labels,
                'error' => null,
            ], $meta);
        }

        $parts = [];
        foreach ($built['components'] as $component) {
            foreach ($component['parameters'] ?? [] as $param) {
                $parts[] = (string) ($param['text'] ?? '');
            }
        }

        return array_merge([
            'ok' => true,
            'text' => implode(' · ', array_filter($parts, fn ($p) => $p !== '')),
            'missing_injects' => $missing,
            'missing_inject_labels' => $labels,
            'error' => null,
        ], $meta);
    }

    /**
     * True when the template has at least one mapped variable row.
     */
    public function hasMappedVariables(WhatsAppTemplate $template): bool
    {
        return $this->variablesFor($template)->contains(function (WhatsAppTemplateVariable $row) {
            return trim((string) ($row->placeholder_key ?? '')) !== '';
        });
    }

    /**
     * True when every template variable has an inject mapping.
     *
     * @param  list<string>  $requiredInjects
     */
    public function hasFullyMappedVariables(WhatsAppTemplate $template, array $requiredInjects = []): bool
    {
        $variables = $this->variablesFor($template);
        if ($variables->isEmpty()) {
            return false;
        }

        $mappedInjects = [];
        foreach ($variables as $row) {
            $inject = trim((string) ($row->placeholder_key ?? ''));
            if ($inject === '') {
                return false;
            }
            $mappedInjects[$inject] = true;
        }

        foreach ($requiredInjects as $inject) {
            $inject = trim((string) $inject);
            if ($inject !== '' && ! isset($mappedInjects[$inject])) {
                return false;
            }
        }

        return true;
    }

    /**
     * @return array{language?: string, param_style?: string, variables: list<array<string, mixed>>}|null
     */
    public function injectionFor(string $templateName, string $language = 'en'): ?array
    {
        $template = WhatsAppTemplate::query()
            ->with('variables')
            ->where('name', trim($templateName))
            ->where('language', trim($language) ?: 'en')
            ->first();

        if (! $template instanceof WhatsAppTemplate || ! $this->hasMappedVariables($template)) {
            return null;
        }

        $variables = [];
        foreach ($this->variablesFor($template) as $row) {
            $variables[] = [
                'component' => (string) $row->component,
                'parameter_name' => (string) ($row->parameter_name ?? ''),
                'inject' => (string) ($row->placeholder_key ?? ''),
                'position' => (int) $row->position,
            ];
        }

        return [
            'language' => (string) ($template->language ?: 'en'),
            'param_style' => (string) ($template->param_style ?: 'named'),
            'variables' => $variables,
        ];
    }

    /**
     * @return list<string>
     */
    public function triggerKeysForTemplateName(string $templateName): array
    {
        // Trigger bindings live in whatsapp_template_bindings; config no longer lists per-template triggers.
        $templateIds = WhatsAppTemplate::query()
            ->where('name', trim($templateName))
            ->pluck('id')
            ->all();
        if ($templateIds === []) {
            return [];
        }

        return \App\Models\WhatsAppTemplateBinding::query()
            ->whereIn('whatsapp_template_id', $templateIds)
            ->pluck('trigger_key')
            ->map(fn ($k) => (string) $k)
            ->values()
            ->all();
    }

    /**
     * @return Collection<int, WhatsAppTemplateVariable>
     */
    private function variablesFor(WhatsAppTemplate $template): Collection
    {
        if ($template->relationLoaded('variables')) {
            return $template->variables
                ->sortBy([
                    ['component', 'asc'],
                    ['position', 'asc'],
                ])
                ->values();
        }

        if (! $template->exists) {
            return collect();
        }

        return $template->variables()->orderBy('component')->orderBy('position')->get();
    }
}
