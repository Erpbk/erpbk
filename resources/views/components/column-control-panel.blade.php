{{-- Advanced Column Control Panel Component --}}
@php
$tableId = $tableId ?? 'dataTableBuilder';
$tableColumns = $tableColumns ?? [];
$exportRoute = $exportRoute ?? null;
$tableIdentifier = $tableIdentifier ?? 'default_table';
$fixedColumnsCount = (int) ($fixedColumnsCount ?? 2); // Fixed trailing columns (search/control or Actions)
$explicitModuleKey = $moduleKey ?? null;
$moduleSettingsMap = config('module_settings_sync.table_identifier_to_module', []);
$resolvedModuleKey = $explicitModuleKey ?: ($moduleSettingsMap[$tableIdentifier] ?? null);

if ($resolvedModuleKey && class_exists(\App\Models\ModuleFieldCategoryAssignment::class)) {
    $assignmentRows = \App\Models\ModuleFieldCategoryAssignment::query()
        ->where('module_key', $resolvedModuleKey)
        ->get()
        ->keyBy('field_key');

    if ($assignmentRows->isNotEmpty()) {
        $tableColumns = array_values(array_filter(array_map(function ($column) use ($assignmentRows, $resolvedModuleKey) {
            $columnKey = $column['data'] ?? $column['key'] ?? null;
            if (!$columnKey || in_array($columnKey, ['search', 'control', 'action'], true)) {
                return $column;
            }

            $assignment = $assignmentRows->get($columnKey);
            if (!$assignment) {
                return $column;
            }

            if (!(bool) $assignment->is_visible) {
                // Riders list: keep status/project/contact/designation in column control even if module marks them hidden
                if ($resolvedModuleKey === 'riders_list' && in_array($columnKey, ['status', 'customer_id', 'company_contact', 'designation'], true)) {
                    $effectiveLabel = trim((string) ($assignment->display_label ?: $assignment->field_label ?: ''));
                    if ($effectiveLabel !== '') {
                        $column['title'] = $columnKey === 'customer_id' && strcasecmp($effectiveLabel, 'Customer') === 0
                            ? 'Project'
                            : $effectiveLabel;
                    } elseif ($columnKey === 'customer_id') {
                        $column['title'] = 'Project';
                    } elseif ($columnKey === 'company_contact') {
                        $column['title'] = 'Company Contact';
                    } elseif ($columnKey === 'designation') {
                        $column['title'] = 'Designation';
                    }
                    return $column;
                }
                return null;
            }

            $effectiveLabel = trim((string) ($assignment->display_label ?: $assignment->field_label ?: ''));
            if ($effectiveLabel !== '') {
                $column['title'] = ($resolvedModuleKey === 'riders_list' && $columnKey === 'customer_id' && strcasecmp($effectiveLabel, 'Customer') === 0)
                    ? 'Project'
                    : $effectiveLabel;
            }

            return $column;
        }, $tableColumns)));
    }
}
@endphp

@php
$ccControllableCount = 0;
foreach ($tableColumns as $__i => $__col) {
    $__key = $__col['data'] ?? $__col['key'] ?? $__i;
    $__fixed = ['search', 'control'];
    if ($fixedColumnsCount >= 3) {
        $__fixed[] = 'action';
    }
    if (!in_array($__key, $__fixed, true)
        && !str_contains((string) $__key, 'search')
        && !str_contains((string) $__key, 'control')) {
        $ccControllableCount++;
    }
}
@endphp
<div id="columnControlSidebar" class="column-control-sidebar" style="z-index: 1111;">
    <div class="column-control-header nb-wave-banner">
        <div class="nb-wave-banner__brand">
            <div class="nb-wave-banner__ico" aria-hidden="true"><i class="ti ti-columns"></i></div>
            <div>
                <h5 class="nb-wave-banner__title">Column Control</h5>
                <p class="nb-wave-banner__sub">Show, hide &amp; reorder columns</p>
            </div>
        </div>
        <button type="button" class="column-control-close" id="closeColumnControlSidebar" aria-label="Close">&times;</button>
    </div>
    <div class="column-control-body">
        <div class="cc-sect">
            <div class="cc-sect-label">Column visibility</div>
            <div class="cc-sect-note">Tick to show, untick to hide. Drag rows to change order.</div>
            <div class="column-list cc-cols" id="columnList">
                @foreach($tableColumns as $index => $column)
                @php
                $columnKey = $column['data'] ?? $column['key'] ?? $index;
                // Skip search/control always. When fixedColumnsCount includes Actions (3+),
                // also skip 'action' so reorder/hide cannot drop the Actions column.
                $fixedTrailingKeys = ['search', 'control'];
                if ($fixedColumnsCount >= 3) {
                    $fixedTrailingKeys[] = 'action';
                }
                $isActionColumn = in_array($columnKey, $fixedTrailingKeys, true) ||
                str_contains((string) $columnKey, 'search') ||
                str_contains((string) $columnKey, 'control');
                @endphp

                @if(!$isActionColumn)
                <label class="column-item cc-colrow" data-column-index="{{ $index }}" data-column-key="{{ $columnKey }}" for="col_{{ $index }}">
                    <span class="drag-handle cc-grip" title="Drag to reorder" aria-hidden="true">⋮⋮</span>
                    <input class="form-check-input column-visibility-checkbox"
                        type="checkbox"
                        checked
                        data-column-index="{{ $index }}"
                        id="col_{{ $index }}">
                    <span class="cc-col-label">{{ $column['title'] ?? $column['name'] ?? 'Column ' . ($index + 1) }}</span>
                    <code>{{ $columnKey }}</code>
                </label>
                @endif
                @endforeach
            </div>
        </div>

        <div class="cc-sect">
            <div class="cc-sect-label">Quick actions</div>
            <div class="cc-row3">
                <button type="button" class="cc-ghost" id="showAllColumns">Show All</button>
                <button type="button" class="cc-ghost" id="hideAllColumns">Hide All</button>
                <button type="button" class="cc-ghost" id="resetColumns">Reset to Default</button>
            </div>
        </div>

        @if($exportRoute)
        <div class="cc-sect">
            <div class="cc-sect-label">Export options</div>
            <div class="cc-row3">
                <button type="button" class="exp e-x export-btn" data-format="excel">Export to Excel</button>
                <button type="button" class="exp e-c export-btn" data-format="csv">Export to CSV</button>
                <button type="button" class="exp e-p export-btn" data-format="pdf">Export to PDF</button>
            </div>
            <div class="cc-sect-note">Only visible columns will be exported in the current order.</div>
        </div>
        @endif

        <div class="column-stats cc-stats">
            <strong>Visible:</strong>
            <span id="visibleCount">{{ $ccControllableCount }}</span>
            of
            <span id="totalCount">{{ $ccControllableCount }}</span>
            columns
        </div>
    </div>
</div>

{{-- Overlay --}}
<div class="column-control-overlay" id="columnControlOverlay"></div>

<style>
    .column-control-sidebar {
        position: fixed;
        top: 0;
        right: -420px;
        width: 420px;
        height: 100%;
        background: #ffffff;
        box-shadow: -2px 0 8px rgba(0, 0, 0, .1);
        z-index: 1051;
        transition: right .3s ease;
        overflow-y: auto;
        border-left: 1px solid #dee2e6;
    }

    .column-control-sidebar.open {
        right: 0;
    }

    .column-control-overlay {
        position: fixed;
        top: 0;
        left: 0;
        width: 100%;
        height: 100%;
        background: rgba(0, 0, 0, .4);
        z-index: 1050;
        display: none;
    }

    .column-control-overlay.show {
        display: block;
    }

    .column-control-header.nb-wave-banner {
        margin: 0;
        border-radius: 0;
        flex-wrap: nowrap;
        gap: 12px;
        min-height: 64px;
        padding: 12px 14px;
    }
    .column-control-header .nb-wave-banner__title {
        margin: 0;
        font-size: 15px;
        font-weight: 800;
        color: #fff;
    }
    .column-control-header .nb-wave-banner__sub {
        margin: 2px 0 0;
        font-size: 11px;
        font-weight: 500;
        color: rgba(255, 255, 255, 0.9);
    }
    .column-control-close {
        width: 32px;
        height: 32px;
        padding: 0;
        border: 1px solid rgba(255, 255, 255, 0.35);
        border-radius: 9px;
        background: rgba(255, 255, 255, 0.14);
        color: #fff;
        font-size: 22px;
        line-height: 1;
        cursor: pointer;
        display: inline-flex;
        align-items: center;
        justify-content: center;
        position: relative;
        z-index: 1;
        flex: 0 0 auto;
    }
    .column-control-close:hover {
        background: rgba(255, 255, 255, 0.24);
        color: #fff;
    }

    .column-control-body {
        padding: 14px;
        height: calc(100vh - 70px);
        overflow-y: auto;
        background: #dde4f4;
        display: flex;
        flex-direction: column;
        gap: 12px;
        font-family: Inter, system-ui, sans-serif;
    }

    .cc-sect {
        background: #fff;
        border: 1px solid #E0ECFF;
        border-radius: 12px;
        padding: 12px;
        box-shadow: 0 1px 2px rgba(30, 64, 175, 0.04);
    }
    .cc-sect-label {
        font-size: 11px;
        font-weight: 800;
        letter-spacing: 0.06em;
        text-transform: uppercase;
        color: #1e3a8a;
        margin-bottom: 4px;
    }
    .cc-sect-note {
        font-size: 12px;
        color: #64748b;
        margin-bottom: 10px;
        line-height: 1.4;
    }
    .cc-cols.column-list {
        display: flex;
        flex-direction: column;
        gap: 6px;
        max-height: min(320px, 40vh);
        overflow-y: auto;
        padding-right: 2px;
    }
    .cc-colrow.column-item {
        display: flex;
        align-items: center;
        gap: 10px;
        padding: 8px 10px;
        margin: 0;
        border: 1px solid #e0ecff;
        border-radius: 9px;
        background: #f8fbff;
        font-size: 13px;
        color: #1e293b;
        cursor: default;
        transition: border-color .15s ease, box-shadow .15s ease, transform .15s ease;
    }
    .cc-colrow.column-item:hover {
        border-color: #93C5FD;
        transform: translateX(2px);
    }
    .cc-colrow.column-item.dragging,
    .cc-colrow.column-item.sortable-ghost {
        opacity: 0.45;
    }
    .cc-grip.drag-handle {
        color: #64748b;
        letter-spacing: -2px;
        cursor: grab;
        user-select: none;
        flex: none;
        font-weight: 700;
    }
    .cc-grip.drag-handle:active { cursor: grabbing; }
    .cc-col-label {
        flex: 1;
        min-width: 0;
        font-weight: 600;
    }
    .cc-colrow code {
        margin-left: auto;
        font-size: 11px;
        color: #64748b;
        flex: none;
    }
    .cc-colrow .column-visibility-checkbox {
        width: 16px;
        height: 16px;
        margin: 0;
        flex: none;
        accent-color: #2563EB;
        cursor: pointer;
    }
    .cc-row3 {
        display: grid;
        grid-template-columns: repeat(3, minmax(0, 1fr));
        gap: 8px;
    }
    .cc-ghost {
        min-height: 34px;
        padding: 8px 10px;
        border: 1px solid #93C5FD;
        border-radius: 9px;
        background: linear-gradient(180deg, #FFFFFF 0%, #F2F7FF 100%);
        color: #2563EB;
        font: 700 12.5px Inter, system-ui, sans-serif;
        box-shadow: 0 1px 3px rgba(47, 95, 207, 0.10);
        cursor: pointer;
        white-space: nowrap;
    }
    .cc-ghost:hover {
        background: #eff6ff;
        color: #1d4ed8;
    }
    .column-control-body .exp {
        min-height: 34px;
        padding: 8px 10px;
        border: 0;
        border-radius: 9px;
        color: #fff;
        font: 700 12px Inter, system-ui, sans-serif;
        cursor: pointer;
        white-space: nowrap;
    }
    .column-control-body .e-x { background: #16a34a; }
    .column-control-body .e-c { background: #0891b2; }
    .column-control-body .e-p { background: #dc2626; }
    .cc-stats.column-stats {
        margin: 0;
        padding: 10px 12px;
        border-radius: 10px;
        background: #fff;
        border: 1px solid #E0ECFF;
        color: #64748b;
        font-size: 12.5px;
        font-weight: 600;
        box-shadow: 0 1px 2px rgba(30, 64, 175, 0.04);
    }
    .cc-stats strong { color: #0f1e36; }

    /* Custom scrollbar */
    .column-control-body::-webkit-scrollbar,
    .column-list::-webkit-scrollbar {
        width: 6px;
    }

    .column-control-body::-webkit-scrollbar-track,
    .column-list::-webkit-scrollbar-track {
        background: #f1f1f1;
        border-radius: 3px;
    }

    .column-control-body::-webkit-scrollbar-thumb,
    .column-list::-webkit-scrollbar-thumb {
        background: #c1c1c1;
        border-radius: 3px;
    }

    .column-control-body::-webkit-scrollbar-thumb:hover,
    .column-list::-webkit-scrollbar-thumb:hover {
        background: #a8a8a8;
    }

    @media (max-width: 576px) {
        .column-control-sidebar {
            width: 100%;
            right: -100%;
        }
    }

    /* Animation for column hiding */
    .table th.column-hidden,
    .table td.column-hidden {
        display: none !important;
    }

    /* Keep action toggles visible; menus use Popper fixed strategy to escape table overflow */
    .table td .dropdown .btn {
        visibility: visible !important;
        display: inline-block !important;
    }

    .table td .dropdown-menu {
        z-index: 1080 !important;
    }

    /* Sortable list styles */
    .column-item.sortable-chosen {
        transform: rotate(5deg);
    }

    .column-item.sortable-ghost {
        opacity: 0.3;
    }
</style>

<script>
    document.addEventListener('DOMContentLoaded', function() {
        const ColumnController = {
            tableId: '{{ $tableId }}',
            tableIdentifier: '{{ $tableIdentifier }}',
            exportRoute: '{{ $exportRoute }}',
            fixedColumnsCount: {{ $fixedColumnsCount }},
            columns: @json($tableColumns),
            isInitialLoad: true, // Flag to prevent saving during initial load

            init() {
                this.setupEventListeners();
                this.initializeSortable();

                // Add a small delay to ensure table DOM is fully loaded
                setTimeout(() => {
                    this.loadUserSettings();
                    this.initializeDropdowns();
                }, 100);
            },

            setupEventListeners() {
                // Open/Close sidebar
                document.addEventListener('click', (e) => {
                    if (e.target.closest('.openColumnControlSidebar')) {
                        this.openSidebar();
                    }
                });

                document.getElementById('closeColumnControlSidebar')?.addEventListener('click', () => {
                    this.closeSidebar();
                });

                document.getElementById('columnControlOverlay')?.addEventListener('click', () => {
                    this.closeSidebar();
                });

                // Column visibility checkboxes
                document.querySelectorAll('.column-visibility-checkbox').forEach(checkbox => {
                    checkbox.addEventListener('change', (e) => {
                        // Mark as user interaction so toggleColumnVisibility persists the change
                        this.isInitialLoad = false;
                        this.toggleColumnVisibility(e.target.dataset.columnIndex, e.target.checked);
                    });
                });

                // Quick actions
                document.getElementById('showAllColumns')?.addEventListener('click', () => {
                    this.showAllColumns();
                });

                document.getElementById('hideAllColumns')?.addEventListener('click', () => {
                    this.hideAllColumns();
                });

                document.getElementById('resetColumns')?.addEventListener('click', () => {
                    this.resetColumns();
                });

                // Export buttons
                document.querySelectorAll('.export-btn').forEach(btn => {
                    btn.addEventListener('click', (e) => {
                        this.exportTable(e.target.dataset.format);
                    });
                });
            },

            initializeSortable() {
                if (typeof Sortable !== 'undefined') {
                    const columnList = document.getElementById('columnList');
                    if (columnList) {
                        new Sortable(columnList, {
                            handle: '.drag-handle',
                            animation: 150,
                            ghostClass: 'sortable-ghost',
                            chosenClass: 'sortable-chosen',
                            onEnd: (evt) => {
                                // Mark as user interaction
                                this.isInitialLoad = false;
                                this.reorderColumns(evt.oldIndex, evt.newIndex);
                            }
                        });
                    }
                }
            },

            openSidebar() {
                document.getElementById('columnControlSidebar').classList.add('open');
                document.getElementById('columnControlOverlay').classList.add('show');
            },

            closeSidebar() {
                document.getElementById('columnControlSidebar').classList.remove('open');
                document.getElementById('columnControlOverlay').classList.remove('show');
            },

            toggleColumnVisibility(columnIndex, isVisible, persist = true) {
                const table = document.getElementById(this.tableId);
                if (!table) return;

                // Get total headers and check if this is a fixed trailing column
                const headerCells = table.querySelectorAll('thead th');
                const fixed = this.fixedColumnsCount || 0;
                const totalDataColumns = Math.max(0, headerCells.length - fixed);

                // Only toggle visibility for data columns (not action columns)
                if (columnIndex < totalDataColumns && headerCells[columnIndex]) {
                    headerCells[columnIndex].classList.toggle('column-hidden', !isVisible);
                }

                // Toggle body cells (only data cells, not action cells)
                const rows = table.querySelectorAll('tbody tr');
                rows.forEach(row => {
                    if (columnIndex < totalDataColumns && row.children[columnIndex]) {
                        row.children[columnIndex].classList.toggle('column-hidden', !isVisible);
                    }
                });

                this.updateColumnStats();

                // Only persist on real user changes, never while restoring saved layout
                if (persist && !this.isInitialLoad) {
                    this.saveSettings();
                }
            },

            reorderColumns(oldIndex, newIndex) {
                // Store the new column order
                this.applyColumnOrder();

                // Only save settings if not during initial load
                if (!this.isInitialLoad) {
                    this.saveSettings();
                }
            },

            applyColumnOrder() {
                const table = document.getElementById(this.tableId);
                if (!table) return;

                // Get current column order from the sidebar
                const columnItems = document.querySelectorAll('.column-item');
                const newOrder = Array.from(columnItems).map(item =>
                    parseInt(item.dataset.columnIndex)
                );

                // Reorder header (but preserve last 2 action columns)
                const headerRow = table.querySelector('thead tr');
                const originalHeaders = Array.from(headerRow.children);

                // Separate data columns from fixed trailing columns
                const fixed = this.fixedColumnsCount || 0;
                const dataHeaders = fixed > 0 ? originalHeaders.slice(0, -fixed) : originalHeaders.slice();
                const actionHeaders = fixed > 0 ? originalHeaders.slice(-fixed) : [];

                // Reorder only the data columns
                const reorderedDataHeaders = newOrder
                    .filter(index => index < dataHeaders.length)
                    .map(index => dataHeaders[index])
                    .filter(cell => cell); // Remove undefined cells

                // Clear header and rebuild with reordered data + action columns
                headerRow.innerHTML = '';
                reorderedDataHeaders.forEach(cell => headerRow.appendChild(cell));
                actionHeaders.forEach(cell => headerRow.appendChild(cell));

                // Reorder body cells (but preserve last 2 action columns)
                const bodyRows = table.querySelectorAll('tbody tr');
                bodyRows.forEach(row => {
                    const originalCells = Array.from(row.children);

                    const fixed = this.fixedColumnsCount || 0;
                    const dataCells = fixed > 0 ? originalCells.slice(0, -fixed) : originalCells.slice();
                    const actionCells = fixed > 0 ? originalCells.slice(-fixed) : [];

                    // Reorder only the data cells
                    const reorderedDataCells = newOrder
                        .filter(index => index < dataCells.length)
                        .map(index => dataCells[index])
                        .filter(cell => cell); // Remove undefined cells

                    // Clear row and rebuild with reordered data + action cells
                    row.innerHTML = '';
                    reorderedDataCells.forEach(cell => row.appendChild(cell));
                    actionCells.forEach(cell => row.appendChild(cell));
                });
            },

            showAllColumns() {
                // Mark as user interaction
                this.isInitialLoad = false;

                document.querySelectorAll('.column-visibility-checkbox').forEach(checkbox => {
                    checkbox.checked = true;
                    this.toggleColumnVisibility(checkbox.dataset.columnIndex, true);
                });
            },

            hideAllColumns() {
                // Mark as user interaction
                this.isInitialLoad = false;

                // Keep at least the first column visible
                document.querySelectorAll('.column-visibility-checkbox').forEach((checkbox, index) => {
                    const shouldHide = index !== 0;
                    checkbox.checked = !shouldHide;
                    this.toggleColumnVisibility(checkbox.dataset.columnIndex, !shouldHide);
                });
            },

            resetColumns() {
                // Reset user settings in database
                fetch('{{ route("user-table-settings.reset") }}', {
                        method: 'DELETE',
                        headers: {
                            'Content-Type': 'application/json',
                            'X-CSRF-TOKEN': document.querySelector('meta[name="csrf-token"]')?.getAttribute('content') || ''
                        },
                        body: JSON.stringify({
                            table_identifier: this.tableIdentifier
                        })
                    })
                    .then(response => response.json())
                    .then(data => {
                        if (data.success) {
                            this.showNotification('Settings reset successfully', 'success');
                            // Apply default settings
                            this.applyDefaultSettings();
                            // Reload the page to ensure clean state
                            setTimeout(() => location.reload(), 1000);
                        } else {
                            console.error('Failed to reset settings:', data.message);
                            this.showNotification('Failed to reset settings', 'error');
                        }
                    })
                    .catch(error => {
                        console.error('Error resetting settings:', error);
                        this.showNotification('Error resetting settings', 'error');
                    });
            },

            updateColumnStats() {
                const visibleCount = document.querySelectorAll('.column-visibility-checkbox:checked').length;
                const totalCount = document.querySelectorAll('.column-visibility-checkbox').length;

                document.getElementById('visibleCount').textContent = visibleCount;
                document.getElementById('totalCount').textContent = totalCount;
            },

            exportTable(format) {
                if (!this.exportRoute) return;

                // Get visible columns (only data columns, not action columns)
                const visibleColumns = [];
                const columnOrder = [];

                document.querySelectorAll('.column-item').forEach(item => {
                    const checkbox = item.querySelector('.column-visibility-checkbox');
                    const columnKey = item.dataset.columnKey;

                    // Only include data columns (exclude search and control icons, but include action column)
                    if (columnKey && !columnKey.includes('search') && !columnKey.includes('control')) {
                        columnOrder.push(columnKey);

                        if (checkbox.checked) {
                            visibleColumns.push(columnKey);
                        }
                    }
                });

                // Create export URL with column parameters
                const url = new URL(this.exportRoute, window.location.origin);
                url.searchParams.set('format', format);
                url.searchParams.set('visible_columns', JSON.stringify(visibleColumns));
                url.searchParams.set('column_order', JSON.stringify(columnOrder));

                // Include current filter parameters if available
                const currentUrl = new URL(window.location);
                const filterParams = ['rider_id', 'name', 'fleet_supervisor', 'status', 'emirate_hub', 'quick_search'];
                filterParams.forEach(param => {
                    const value = currentUrl.searchParams.get(param);
                    if (value) {
                        url.searchParams.set(param, value);
                    }
                });

                // Trigger download
                window.location.href = url.toString();
            },

            saveSettings() {
                const settings = {
                    visible_columns: [],
                    column_order: []
                };

                document.querySelectorAll('.column-item').forEach(item => {
                    const checkbox = item.querySelector('.column-visibility-checkbox');
                    const columnKey = item.dataset.columnKey;

                    // Only save data columns (exclude search and control icons, but include action column)
                    if (columnKey && !columnKey.includes('search') && !columnKey.includes('control')) {
                        settings.column_order.push(columnKey);

                        if (checkbox.checked) {
                            settings.visible_columns.push(columnKey);
                        }
                    }
                });

                // Save to database via AJAX
                this.saveToDatabase(settings);
            },

            saveToDatabase(settings) {
                fetch('{{ route("user-table-settings.save") }}', {
                        method: 'POST',
                        headers: {
                            'Content-Type': 'application/json',
                            'X-CSRF-TOKEN': document.querySelector('meta[name="csrf-token"]')?.getAttribute('content') || ''
                        },
                        body: JSON.stringify({
                            table_identifier: this.tableIdentifier,
                            visible_columns: settings.visible_columns,
                            column_order: settings.column_order
                        })
                    })
                    .then(response => response.json())
                    .then(data => {
                        if (!data.success) {
                            console.error('Failed to save settings:', data.message);
                            this.showNotification('Failed to save column settings', 'error');
                        } else {
                            this.showNotification('Column settings saved', 'success');
                        }
                    })
                    .catch(error => {
                        console.error('Error saving settings:', error);
                        this.showNotification('Error saving column settings', 'error');
                    });
            },

            loadUserSettings() {
                // Load settings from database via AJAX
                fetch(`{{ route("user-table-settings.get") }}?table_identifier=${encodeURIComponent(this.tableIdentifier)}`, {
                        method: 'GET',
                        headers: {
                            'Content-Type': 'application/json',
                            'X-CSRF-TOKEN': document.querySelector('meta[name="csrf-token"]')?.getAttribute('content') || ''
                        }
                    })
                    .then(response => response.json())
                    .then(data => {
                        if (data.success && data.data && Array.isArray(data.data.visible_columns)) {
                            this.applyUserSettings(data.data);
                        } else {
                            // No saved preferences — keep rendered defaults
                            this.applyDefaultSettings();
                        }
                    })
                    .catch(error => {
                        console.warn('Failed to load user table settings:', error);
                        // Apply default settings if loading fails
                        this.applyDefaultSettings();
                    });
            },

            applyUserSettings(settings) {
                try {
                    const availableColumnKeys = Array.from(document.querySelectorAll('.column-item'))
                        .map(item => item.dataset.columnKey)
                        .filter(Boolean);
                    const hasAnyMatchingVisibleColumn = settings.visible_columns.some(key => availableColumnKeys.includes(key));

                    // If saved settings no longer match current table columns
                    // (e.g. module column schema changed), fall back to defaults.
                    if (!hasAnyMatchingVisibleColumn && availableColumnKeys.length > 0) {
                        this.applyDefaultSettings();
                        return;
                    }

                    const knownKeys = Array.isArray(settings.column_order) && settings.column_order.length
                        ? settings.column_order
                        : settings.visible_columns;

                    document.querySelectorAll('.column-visibility-checkbox').forEach(checkbox => {
                        const columnKey = checkbox.closest('.column-item').dataset.columnKey;
                        // New columns added after the user last saved settings stay visible by default.
                        const isNewColumn = !knownKeys.includes(columnKey);
                        const isVisible = isNewColumn || settings.visible_columns.includes(columnKey);

                        checkbox.checked = isVisible;
                        this.toggleColumnVisibility(checkbox.dataset.columnIndex, isVisible, false);
                    });

                    // Apply column order if available
                    if (Array.isArray(settings.column_order) && settings.column_order.length) {
                        this.applyColumnOrderFromSettings(settings.column_order);
                    }

                    this.updateColumnStats();

                    // Mark initial load as complete
                    setTimeout(() => {
                        this.isInitialLoad = false;
                    }, 500);

                } catch (e) {
                    console.warn('Failed to apply user settings:', e);
                    this.applyDefaultSettings();
                }
            },

            applyDefaultSettings() {
                // Show all columns by default
                document.querySelectorAll('.column-visibility-checkbox').forEach(checkbox => {
                    checkbox.checked = true;
                    this.toggleColumnVisibility(checkbox.dataset.columnIndex, true, false);
                });
                this.updateColumnStats();

                // Mark initial load as complete
                setTimeout(() => {
                    this.isInitialLoad = false;
                }, 500);
            },

            applyColumnOrderFromSettings(columnOrder) {
                const columnList = document.getElementById('columnList');
                if (!columnList) return;

                // Create a map of current items
                const itemsMap = new Map();
                const currentItems = Array.from(columnList.querySelectorAll('.column-item'));

                currentItems.forEach(item => {
                    const columnKey = item.dataset.columnKey;
                    itemsMap.set(columnKey, item);
                });

                // Clear the list
                columnList.innerHTML = '';

                // Add items in the specified order
                columnOrder.forEach(columnKey => {
                    const item = itemsMap.get(columnKey);
                    if (item) {
                        columnList.appendChild(item);
                    }
                });

                // Add any remaining items that weren't in the saved order
                itemsMap.forEach((item, columnKey) => {
                    if (!columnOrder.includes(columnKey)) {
                        columnList.appendChild(item);
                    }
                });

                // Apply the column order to the actual table
                this.applyColumnOrder();
            },

            // Method to reapply settings after table content updates
            reapplySettings() {
                // Restoring layout after AJAX must not look like a user save
                this.isInitialLoad = true;
                this.loadUserSettings();
                this.initializeDropdowns();
            },

            // Initialize Bootstrap dropdowns
            initializeDropdowns() {
                // Wait a bit for the DOM to be ready
                setTimeout(() => {
                    if (typeof bootstrap === 'undefined' || !bootstrap.Dropdown) {
                        return;
                    }

                    const dropdownElements = document.querySelectorAll(
                        '#' + this.tableId + ' [data-bs-toggle="dropdown"], .table [data-bs-toggle="dropdown"]'
                    );
                    dropdownElements.forEach(element => {
                        // Remove any existing Bootstrap dropdown instance
                        const existingDropdown = bootstrap.Dropdown.getInstance(element);
                        if (existingDropdown) {
                            existingDropdown.dispose();
                        }

                        // Fixed strategy escapes .table-responsive overflow clipping
                        new bootstrap.Dropdown(element, {
                            popperConfig(defaultConfig) {
                                return {
                                    ...defaultConfig,
                                    strategy: 'fixed',
                                    modifiers: [
                                        ...(defaultConfig.modifiers || []),
                                        {
                                            name: 'preventOverflow',
                                            options: {
                                                boundary: 'viewport',
                                            },
                                        },
                                    ],
                                };
                            },
                        });
                    });
                }, 200);
            },

            // Debug method to check table structure
            debugTableStructure() {
                const table = document.getElementById(this.tableId);
                if (!table) {
                    console.log('Table not found');
                    return;
                }

                const headers = table.querySelectorAll('thead th');
                console.log('Total headers:', headers.length);
                console.log('Data columns (including Actions):', headers.length - 2);
                console.log('Fixed action columns (search, control):', 2);

                headers.forEach((header, index) => {
                    console.log(`Column ${index}:`, header.textContent.trim());
                });
            },

            showNotification(message, type = 'info') {
                // Create notification element
                const notification = document.createElement('div');
                notification.className = `alert alert-${type === 'success' ? 'success' : type === 'error' ? 'danger' : 'info'} alert-dismissible fade show`;
                notification.style.cssText = 'position: fixed; top: 20px; right: 20px; z-index: 9999; min-width: 300px;';

                notification.innerHTML = `
                ${message}
                <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
            `;

                document.body.appendChild(notification);

                // Auto remove after 3 seconds
                setTimeout(() => {
                    if (notification.parentNode) {
                        notification.remove();
                    }
                }, 3000);
            }
        };

        // Initialize the column controller
        ColumnController.init();

        // Make it globally accessible
        window.ColumnController = ColumnController;
    });
</script>