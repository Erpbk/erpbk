<link rel="stylesheet" href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700&display=swap">
<link rel="stylesheet" href="{{ asset('css/riders-styles.css') }}?v={{ @filemtime(public_path('css/riders-styles.css')) ?: time() }}">
<link rel="stylesheet" href="{{ asset('css/module-list.css') }}?v={{ @filemtime(public_path('css/module-list.css')) ?: time() }}">
<style>
  .filter-sidebar .select2-container { width: 100% !important; }
  body > .select2-container { z-index: 12000 !important; }
  body > .select2-container .select2-dropdown { z-index: 12001 !important; }
  .module-list .nb-wave-banner { margin-bottom: 0; border-radius: 16px 16px 0 0; border-bottom: 0; }
  .module-list .nb-wave-banner__stat { cursor: default; }
  .module-list .nb-wave-banner__stat[data-other] { cursor: pointer; }
  .module-list .nb-wave-banner__stat.is-active { box-shadow: inset 0 0 0 2px rgba(37, 99, 235, 0.45); }
  .module-list .rl-empty { text-align: left !important; }
  .module-list .rl-empty-msg { display: inline-block; padding-left: 16px; }
</style>
