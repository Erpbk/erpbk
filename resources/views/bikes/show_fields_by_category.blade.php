@include('bikes.partials.field_card_styles')
@foreach($fieldsByCategory as $group)
@php
    $rfpGroupVisible = collect($group->fields)->contains(function ($item) {
        $fn = $item->kind === 'fixed' ? $item->field_key : ('cf_' . $item->field->id);
        return field_visible('bike', (string) $fn);
    });
    $showMulkiyaActions = $loop->first;
@endphp
@if($rfpGroupVisible)
<div class="col-12 bike-info-group">
    <div class="card border mb-4">
        <div class="card-header bike-category-header">
            <b>{{ $group->category->label }}</b>
            @if($showMulkiyaActions)
            <div class="bike-category-header-actions">
                @if($mulkiyaFile)
                <a href="{{ storage_url($mulkiyaFile->type . '/' . $mulkiyaFile->type_id . '/' . $mulkiyaFile->file_name) }}" target="_blank" class="btn btn-light bike-header-btn">
                    <i class="ti ti-download"></i><span>Mulkiya</span>
                </a>
                @else
                <span class="bike-header-muted">No Mulkiya</span>
                @endif
            </div>
            @endif
        </div>
        <div class="card-body">
            <div class="row bike-info-fields">
                @php
                $isNoteOrDetailField = function ($item) {
                    $key = strtolower((string) ($item->field_key ?? ''));
                    $label = strtolower((string) ($item->kind === 'fixed' ? ($item->label ?? '') : ($item->field->label ?? '')));
                    return str_contains($key, 'note')
                        || str_contains($key, 'detail')
                        || str_contains($label, 'note')
                        || str_contains($label, 'detail');
                };

                $regularFields = collect($group->fields)->filter(fn ($item) => !$isNoteOrDetailField($item));
                $noteFields = collect($group->fields)->filter(fn ($item) => $isNoteOrDetailField($item));
                @endphp

                @foreach($regularFields as $item)
                @include('bikes._show_field', ['item' => $item, 'fullWidth' => false])
                @endforeach

                @foreach($noteFields as $item)
                @include('bikes._show_field', ['item' => $item, 'fullWidth' => true])
                @endforeach
            </div>
        </div>
    </div>
</div>
@endif
@endforeach
