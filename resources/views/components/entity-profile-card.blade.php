@props([
    'icon' => 'ti ti-building',
    'isActive' => true,
    'statusLabel' => 'Active',
    'statusClass' => '',
    'name' => 'not-set',
    'subtitle' => null,
    'photo' => null,
    'initials' => null,
    'showAvatar' => true,
    'editUrl' => null,
    'editHref' => null,
    'editTitle' => 'Edit',
    'editSize' => 'lg',
    'nameId' => null,
    'statusId' => null,
    'sectionTitle' => 'Basic Information',
])

@php
    $resolvedInitials = $initials;
    if ($resolvedInitials === null || $resolvedInitials === '') {
        $parts = preg_split('/\s+/', trim((string) $name)) ?: [];
        $resolvedInitials = strtoupper(
            (string) mb_substr($parts[0] ?? '?', 0, 1)
            . (string) mb_substr($parts[1] ?? ($parts[0] ?? ''), 0, 1)
        );
    }
@endphp

<div {{ $attributes->class(['card entity-view-card mb-6', 'entity-view-card--no-avatar' => ! $showAvatar]) }}>
    <div class="user-avatar-section">
        <div class="entity-view-card-hero">
            {{-- Demo .pc-top: star/edit left · Active + days right --}}
            <div class="entity-view-card-top">
                <div class="entity-view-card-top-start">
                    {{ $heroStart ?? '' }}
                    @if($editHref)
                        <a href="{{ $editHref }}"
                           class="entity-view-card-edit"
                           title="{{ $editTitle }}">
                            <i class="ti ti-pencil"></i>
                        </a>
                    @elseif($editUrl)
                        <a href="javascript:void(0);"
                           class="entity-view-card-edit show-modal"
                           data-action="{{ $editUrl }}"
                           data-title="{{ $editTitle }}"
                           data-size="{{ $editSize }}"
                           title="{{ $editTitle }}">
                            <i class="ti ti-pencil"></i>
                        </a>
                    @endif
                </div>
                <div class="entity-view-card-status">
                    <span @if($statusId) id="{{ $statusId }}" @endif class="entity-view-card-active {{ $isActive ? '' : 'is-inactive' }} {{ $statusClass }}">{{ $statusLabel }}</span>
                    {{ $statusExtra ?? '' }}
                </div>
            </div>

            @if($showAvatar)
            <div class="entity-view-card-photo-wrap">
                @isset($heroVisual)
                    {{ $heroVisual }}
                @else
                <div id="entity-profile-initials"
                     class="entity-view-card-photo-icon entity-view-card-initials{{ $photo ? ' d-none' : '' }}"
                     aria-hidden="true">{{ $resolvedInitials }}</div>
                @if($photo)
                    <img src="{{ $photo }}"
                         id="output"
                         class="entity-view-card-photo"
                         alt=""
                         onerror="this.classList.add('d-none');var i=document.getElementById('entity-profile-initials');if(i){i.classList.remove('d-none');}" />
                @else
                    <img id="output" class="entity-view-card-photo d-none" alt="" />
                @endif
                @endisset
                {{ $photoAction ?? '' }}
            </div>
            @endif
        </div>
        <div class="card-body pt-3">
            <div class="user-info text-center mb-3">
                <h6 class="mb-0"><b @if($nameId) id="{{ $nameId }}" @endif>{{ $name ?: 'not-set' }}</b></h6>
                @if($subtitle)
                    <div class="entity-view-card-id mt-1">{{ $subtitle }}</div>
                @endif
                {{ $meta ?? '' }}
            </div>
            {{ $afterHero ?? '' }}
        </div>
    </div>
    <div class="card-body pt-0">
        <div class="info-container">
            @if($sectionTitle)
                <h6 class="entity-view-card-section-title">{{ $sectionTitle }}</h6>
            @endif
            <ul class="p-0 mb-3 entity-view-card-list">
                {{ $slot }}
            </ul>
            {{ $footer ?? '' }}
        </div>
    </div>
</div>
