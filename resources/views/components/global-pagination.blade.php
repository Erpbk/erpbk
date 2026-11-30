@props([
    'paginator',
    'perPageOptions' => [20, 50, 100, 'all'],
    'defaultPerPage' => 50,
    'theme' => 'demo',
    'itemLabel' => 'entries',
])

@php
$currentPerPage = request()->input('per_page', $defaultPerPage);
$isDemoTheme = $theme !== 'classic';

// Handle 'all' and -1 options
if ($currentPerPage === 'all' || $currentPerPage === -1 || $currentPerPage === '-1') {
    $isShowingAll = true;
    $displayPerPage = 'all';
} else {
    $currentPerPage = is_numeric($currentPerPage) ? (int) $currentPerPage : $defaultPerPage;
    $currentPerPage = $currentPerPage > 0 ? $currentPerPage : $defaultPerPage;
    $isShowingAll = $currentPerPage >= $paginator->total();
    $displayPerPage = $isShowingAll ? 'all' : $currentPerPage;
}

$fromItem = $paginator->firstItem() ?? 0;
$toItem = $paginator->lastItem() ?? 0;
$showingLabel = 'Showing ' . $fromItem . '-' . $toItem . ' of ' . $paginator->total() . ' ' . $itemLabel;

$perPageSelectId = 'perPageSelect_' . uniqid();
@endphp

@if ($paginator->hasPages() || $paginator->total() > 0)
<div class="global-pagination-container{{ $isDemoTheme ? ' gp-demo' : '' }}">
    <div class="pagination-single-row d-flex justify-content-between align-items-center">
        <div class="records-info d-flex align-items-center gap-2">
            <span class="gp-showing">{{ $showingLabel }}</span>
            <div class="per-page-dropdown">
                @unless($isDemoTheme)
                <label for="{{ $perPageSelectId }}" class="form-label me-2 mb-0">Show:</label>
                @endunless
                <select id="{{ $perPageSelectId }}" class="form-select form-select-sm gp-per-page" aria-label="Rows per page">
                    @foreach($perPageOptions as $option)
                    @if($option === 'all' || $option === -1 || $option === '-1')
                    <option value="{{ $option }}" {{ ($displayPerPage === 'all' || $currentPerPage == -1 || $currentPerPage == '-1') ? 'selected' : '' }}>
                        All
                    </option>
                    @else
                    <option value="{{ $option }}" {{ $currentPerPage == $option ? 'selected' : '' }}>
                        {{ $option }}
                    </option>
                    @endif
                    @endforeach
                </select>
            </div>
        </div>

        @if($paginator->hasPages())
        <div class="pagination-links">
            <nav aria-label="Pagination Navigation">
                <ul class="pagination mb-0">
                    @if ($paginator->onFirstPage())
                    <li class="page-item disabled">
                        <span class="page-link">‹ Previous</span>
                    </li>
                    @else
                    <li class="page-item">
                        <a class="page-link" href="{{ $paginator->appends(request()->query())->previousPageUrl() }}">‹ Previous</a>
                    </li>
                    @endif

                    @php
                    $total = $paginator->lastPage();
                    $current = $paginator->currentPage();
                    $start = max(1, $current - 2);
                    $end = min($total, $current + 2);
                    @endphp

                    @if ($start > 1)
                    <li class="page-item">
                        <a class="page-link" href="{{ $paginator->appends(request()->query())->url(1) }}">1</a>
                    </li>
                    @if ($start > 2)
                    <li class="page-item disabled">
                        <span class="page-link">…</span>
                    </li>
                    @endif
                    @endif

                    @for ($i = $start; $i <= $end; $i++)
                        @if ($i == $current)
                        <li class="page-item active" aria-current="page">
                            <span class="page-link">{{ $i }}</span>
                        </li>
                        @else
                        <li class="page-item">
                            <a class="page-link" href="{{ $paginator->appends(request()->query())->url($i) }}">{{ $i }}</a>
                        </li>
                        @endif
                    @endfor

                    @if ($end < $total)
                        @if ($end < $total - 1)
                        <li class="page-item disabled">
                            <span class="page-link">…</span>
                        </li>
                        @endif
                        <li class="page-item">
                            <a class="page-link" href="{{ $paginator->appends(request()->query())->url($total) }}">{{ $total }}</a>
                        </li>
                    @endif

                    @if ($paginator->hasMorePages())
                    <li class="page-item">
                        <a class="page-link" href="{{ $paginator->appends(request()->query())->nextPageUrl() }}">Next ›</a>
                    </li>
                    @else
                    <li class="page-item disabled">
                        <span class="page-link">Next ›</span>
                    </li>
                    @endif
                </ul>
            </nav>
        </div>
        @endif
    </div>
</div>

<script>
    (function () {
        var select = document.getElementById(@json($perPageSelectId));
        if (!select || select.dataset.gpBound === '1') return;
        select.dataset.gpBound = '1';
        select.addEventListener('change', function () {
            var selectedValue = this.value;
            var url = new URL(window.location.href);
            if (selectedValue === 'all') {
                url.searchParams.set('per_page', 'all');
            } else {
                url.searchParams.set('per_page', selectedValue);
            }
            url.searchParams.delete('page');
            window.location.href = url.toString();
        });
    })();
</script>

<style>
    .global-pagination-container {
        margin-top: 14px;
        padding: 0;
        border-top: none;
    }

    .pagination-single-row {
        background: #fff;
        border: 1px solid #D7E3F4;
        border-radius: 12px;
        padding: 10px 14px;
        margin-bottom: 0;
        gap: 12px;
        flex-wrap: wrap;
        box-shadow: none;
    }

    .records-info {
        white-space: nowrap;
        flex-shrink: 0;
        gap: 10px;
    }

    .gp-showing,
    .records-info .text-muted {
        color: #64748B;
        font-size: 13px;
        font-weight: 500;
    }

    .per-page-dropdown {
        display: flex;
        align-items: center;
        white-space: nowrap;
    }

    .per-page-dropdown .form-select,
    .gp-per-page {
        height: 34px;
        min-width: 64px;
        width: auto;
        display: inline-block;
        padding: 0 28px 0 10px;
        border: 1px solid #C9D7EA;
        border-radius: 8px;
        font-size: 13px;
        font-weight: 600;
        color: #1E293B;
        background-color: #fff;
        box-shadow: none;
    }

    .pagination-links .pagination {
        margin-bottom: 0;
        display: flex;
        flex-wrap: wrap;
        gap: 6px;
        align-items: center;
    }

    .pagination-links .page-item {
        margin: 0;
    }

    .pagination-links .page-link {
        min-width: 34px;
        height: 34px;
        padding: 0 12px;
        margin: 0;
        display: inline-flex;
        align-items: center;
        justify-content: center;
        background: #fff;
        color: #64748B;
        border: 1px solid #D5DEE9;
        border-radius: 8px;
        font-size: 13px;
        font-weight: 600;
        line-height: 1;
        box-shadow: none;
        transition: background-color .15s ease, border-color .15s ease, color .15s ease;
    }

    .pagination-links .page-link:hover {
        background: #F1F5F9;
        color: #334155;
        border-color: #CBD5E1;
    }

    .pagination-links .page-item.active .page-link {
        background: #2F6BFF;
        border-color: #2F6BFF;
        color: #fff;
        box-shadow: 0 0 0 2px rgba(47, 107, 255, 0.18);
    }

    .pagination-links .page-item.disabled .page-link {
        color: #94A3B8;
        background: #fff;
        border-color: #E2E8F0;
        cursor: default;
        pointer-events: none;
    }

    @media (max-width: 768px) {
        .pagination-single-row {
            flex-direction: column;
            align-items: stretch !important;
        }

        .pagination-links .pagination {
            justify-content: center;
        }

        .records-info {
            justify-content: center;
            flex-wrap: wrap;
        }
    }
</style>
@endif
