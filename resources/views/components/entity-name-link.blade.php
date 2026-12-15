@props([
    'name' => '',
    'code' => '',
    'photo' => null,
    'imageName' => null,
    'href' => 'javascript:void(0);',
    'label' => null,
])
@php
    $displayName = trim((string) ($name ?? ''));
    $code = trim((string) ($code ?? ''));
    $photoUrl = trim((string) ($photo ?? ''));
    if ($photoUrl === '' && $imageName !== null) {
        $imageName = trim((string) $imageName);
        if ($imageName !== '' && ! in_array(strtolower($imageName), ['default.png', 'default.jpg'], true)) {
            $photoUrl = (string) (storage_url('profile/' . $imageName) ?: '');
        }
    }
    $initials = collect(preg_split('/\s+/', $displayName))
        ->filter()
        ->take(2)
        ->map(static fn ($w) => mb_strtoupper(mb_substr($w, 0, 1)))
        ->implode('');
    $initials = $initials !== '' ? $initials : 'R';
    $text = $label !== null ? (string) $label : $displayName;
    $hrefStr = trim((string) $href);
    $openInNewTab = $hrefStr !== ''
        && ! str_starts_with(strtolower($hrefStr), 'javascript:')
        && $hrefStr !== '#';
@endphp
<a
    href="{{ $href }}"
    {{ $attributes
        ->class(['emp-name-link'])
        ->merge($openInNewTab ? ['target' => '_blank', 'rel' => 'noopener noreferrer'] : []) }}
    data-hv-id="{{ $code }}"
    data-hv-name="{{ $displayName }}"
    data-hv-photo="{{ $photoUrl }}"
    data-hv-initials="{{ $initials }}"
>{{ $text !== '' ? $text : '—' }}</a>
