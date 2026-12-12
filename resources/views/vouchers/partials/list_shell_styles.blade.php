<link rel="stylesheet" href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700&display=swap">
<script src="https://cdn.jsdelivr.net/npm/sortablejs@1.15.0/Sortable.min.js"></script>
<link rel="stylesheet" href="{{ asset('css/riders-styles.css') }}?v={{ @filemtime(public_path('css/riders-styles.css')) ?: time() }}">
<link rel="stylesheet" href="{{ asset('css/module-list.css') }}?v={{ @filemtime(public_path('css/module-list.css')) ?: time() }}">
<link rel="stylesheet" href="{{ asset('css/demo-pagination.css') }}?v={{ @filemtime(public_path('css/demo-pagination.css')) ?: time() }}">
<link rel="stylesheet" href="{{ asset('css/vouchers-list.css') }}?v={{ @filemtime(public_path('css/vouchers-list.css')) ?: time() }}">
<style>
  /* Column Control modal notes outside .module-list */
  .rl-ov .rl-note { font-size: 11.5px; color: #64748b; }
</style>
