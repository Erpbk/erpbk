@php
$template = $template ?? null;
$injectKeys = $injectKeys ?? config('whatsapp_templates.inject_keys', []);
$variables = old('variables', $template?->relationLoaded('variables')
    ? $template->variables->map(fn ($v) => [
        'id' => $v->id,
        'component' => $v->component,
        'position' => $v->position,
        'parameter_name' => $v->parameter_name,
        'placeholder_key' => $v->placeholder_key,
    ])->values()->all()
    : []);
@endphp
<div class="row g-3">
    <div class="col-md-6">
        <label class="form-label" for="label">{{ __('Label') }}</label>
        <input type="text" name="label" id="label" class="form-control @error('label') is-invalid @enderror"
               value="{{ old('label', $template->label ?? '') }}" maxlength="255">
        @error('label')<div class="invalid-feedback">{{ $message }}</div>@enderror
    </div>
    <div class="col-md-6">
        <label class="form-label required" for="name">{{ __('Meta template name') }}</label>
        <input type="text" name="name" id="name" class="form-control @error('name') is-invalid @enderror"
               value="{{ old('name', $template->name ?? '') }}" required maxlength="128"
               placeholder="upcoming_duty_notification">
        @error('name')<div class="invalid-feedback">{{ $message }}</div>@enderror
        <div class="form-text">{{ __('Must match Meta exactly. Map Meta parameters to inject keys below.') }}</div>
    </div>
    <div class="col-md-3">
        <label class="form-label required" for="language">{{ __('Language') }}</label>
        <input type="text" name="language" id="language" class="form-control"
               value="{{ old('language', $template->language ?? 'en') }}" required maxlength="16">
    </div>
    <div class="col-md-3">
        <label class="form-label" for="category">{{ __('Category') }}</label>
        <select name="category" id="category" class="form-select no-select2" data-no-select2>
            @php $cat = old('category', $template->category ?? ''); @endphp
            <option value="">{{ __('—') }}</option>
            <option value="utility" @selected($cat === 'utility')>{{ __('Utility') }}</option>
            <option value="marketing" @selected($cat === 'marketing')>{{ __('Marketing') }}</option>
            <option value="authentication" @selected($cat === 'authentication')>{{ __('Authentication') }}</option>
        </select>
    </div>
    <div class="col-md-3">
        <label class="form-label required" for="param_style">{{ __('Parameter style') }}</label>
        <select name="param_style" id="param_style" class="form-select no-select2" data-no-select2 required>
            <option value="positional" @selected(old('param_style', $template->param_style ?? '') === 'positional')>{{ __('Positional') }}</option>
            <option value="named" @selected(old('param_style', $template->param_style ?? 'named') === 'named')>{{ __('Named') }}</option>
        </select>
    </div>
    <div class="col-md-3">
        <label class="form-label required" for="status">{{ __('Status') }}</label>
        <select name="status" id="status" class="form-select no-select2" data-no-select2 required>
            <option value="active" @selected(old('status', $template->status ?? 'active') === 'active')>{{ __('Active') }}</option>
            <option value="inactive" @selected(old('status', $template->status ?? '') === 'inactive')>{{ __('Inactive') }}</option>
        </select>
    </div>
    <div class="col-12">
        <label class="form-label" for="body_preview">{{ __('Body preview') }}</label>
        <textarea name="body_preview" id="body_preview" rows="4" class="form-control" maxlength="2000">{{ old('body_preview', $template->body_preview ?? '') }}</textarea>
        <div class="form-text">{{ __('Used for free-text sends when the 24h window is open. Keep Meta placeholders like') }} <code>@{{name}}</code>.</div>
    </div>

    @php $templateButtons = ($template && is_array($template->buttons)) ? $template->buttons : []; @endphp
    @if($template && $templateButtons !== [])
        <div class="col-12">
            <div class="fw-semibold mb-2">{{ __('Template buttons') }}</div>
            <div class="table-responsive">
                <table class="table table-sm align-middle">
                    <thead>
                        <tr>
                            <th>{{ __('Index') }}</th>
                            <th>{{ __('Type') }}</th>
                            <th>{{ __('Label') }}</th>
                            <th>{{ __('Details') }}</th>
                        </tr>
                    </thead>
                    <tbody>
                        @foreach($templateButtons as $button)
                            @php
                                $btn = is_array($button) ? $button : [];
                                $details = [];
                                if (! empty($btn['url'])) $details[] = $btn['url'];
                                if (! empty($btn['phone_number'])) $details[] = $btn['phone_number'];
                                if (! empty($btn['flow_id'])) $details[] = 'Flow '.$btn['flow_id'];
                                if (! empty($btn['navigate_screen'])) $details[] = $btn['navigate_screen'];
                            @endphp
                            <tr>
                                <td>{{ $btn['index'] ?? '' }}</td>
                                <td>{{ $btn['type'] ?? '' }}</td>
                                <td>{{ $btn['text'] ?? '' }}</td>
                                <td class="text-muted">{{ $details !== [] ? implode(' · ', $details) : '—' }}</td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>
            <div class="form-text">{{ __('Synced from Meta. Flow buttons are attached automatically when this template is sent.') }}</div>
        </div>
    @endif

    @if($template)
        <div class="col-12">
            <div class="d-flex align-items-center justify-content-between mb-2">
                <div class="fw-semibold">{{ __('Variable inject mappings') }}</div>
                <button type="button" class="btn btn-sm btn-outline-primary" id="wa-add-variable">{{ __('Add variable') }}</button>
            </div>
            <div class="table-responsive">
                <table class="table table-sm align-middle" id="wa-variables-table">
                    <thead>
                        <tr>
                            <th>{{ __('Component') }}</th>
                            <th>{{ __('Position') }}</th>
                            <th>{{ __('Parameter name') }}</th>
                            <th>{{ __('Inject key') }}</th>
                            <th></th>
                        </tr>
                    </thead>
                    <tbody>
                        @forelse($variables as $i => $var)
                            <tr>
                                <td>
                                    <input type="hidden" name="variables[{{ $i }}][id]" value="{{ $var['id'] ?? '' }}">
                                    <select name="variables[{{ $i }}][component]" class="form-select form-select-sm no-select2" data-no-select2>
                                        @foreach(['body','header','button'] as $comp)
                                            <option value="{{ $comp }}" @selected(($var['component'] ?? 'body') === $comp)>{{ $comp }}</option>
                                        @endforeach
                                    </select>
                                </td>
                                <td>
                                    <input type="number" min="1" max="20" class="form-control form-control-sm"
                                           name="variables[{{ $i }}][position]" value="{{ $var['position'] ?? ($i + 1) }}">
                                </td>
                                <td>
                                    <input type="text" class="form-control form-control-sm"
                                           name="variables[{{ $i }}][parameter_name]" value="{{ $var['parameter_name'] ?? '' }}" maxlength="64">
                                </td>
                                <td>
                                    <select name="variables[{{ $i }}][placeholder_key]" class="form-select form-select-sm no-select2" data-no-select2>
                                        <option value="">{{ __('— unmapped —') }}</option>
                                        @foreach($injectKeys as $key => $label)
                                            <option value="{{ $key }}" @selected(($var['placeholder_key'] ?? '') === $key)>{{ $key }} ({{ $label }})</option>
                                        @endforeach
                                    </select>
                                </td>
                                <td>
                                    <button type="button" class="btn btn-sm btn-outline-danger wa-remove-variable">×</button>
                                </td>
                            </tr>
                        @empty
                        @endforelse
                    </tbody>
                </table>
            </div>
            <div class="form-text">{{ __('Map each Meta parameter to a typed inject key. Unmapped parameters are ignored until set.') }}</div>
        </div>
        <template id="wa-variable-row-template">
            <tr>
                <td>
                    <input type="hidden" name="variables[__INDEX__][id]" value="">
                    <select name="variables[__INDEX__][component]" class="form-select form-select-sm no-select2" data-no-select2>
                        <option value="body">body</option>
                        <option value="header">header</option>
                        <option value="button">button</option>
                    </select>
                </td>
                <td>
                    <input type="number" min="1" max="20" class="form-control form-control-sm"
                           name="variables[__INDEX__][position]" value="1">
                </td>
                <td>
                    <input type="text" class="form-control form-control-sm"
                           name="variables[__INDEX__][parameter_name]" value="" maxlength="64">
                </td>
                <td>
                    <select name="variables[__INDEX__][placeholder_key]" class="form-select form-select-sm no-select2" data-no-select2>
                        <option value="">{{ __('— unmapped —') }}</option>
                        @foreach($injectKeys as $key => $label)
                            <option value="{{ $key }}">{{ $key }} ({{ $label }})</option>
                        @endforeach
                    </select>
                </td>
                <td>
                    <button type="button" class="btn btn-sm btn-outline-danger wa-remove-variable">×</button>
                </td>
            </tr>
        </template>
        <script>
            (function () {
                const table = document.getElementById('wa-variables-table');
                const addBtn = document.getElementById('wa-add-variable');
                const tpl = document.getElementById('wa-variable-row-template');
                if (!table || !addBtn || !tpl) return;
                let index = table.querySelectorAll('tbody tr').length;
                addBtn.addEventListener('click', function () {
                    const html = tpl.innerHTML.replaceAll('__INDEX__', String(index++));
                    table.querySelector('tbody').insertAdjacentHTML('beforeend', html);
                });
                table.addEventListener('click', function (e) {
                    const btn = e.target.closest('.wa-remove-variable');
                    if (!btn) return;
                    btn.closest('tr')?.remove();
                });
            })();
        </script>
    @endif
</div>
