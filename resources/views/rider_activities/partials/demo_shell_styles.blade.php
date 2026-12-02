<link rel="stylesheet" href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700&display=swap">
<link rel="stylesheet" href="{{ asset('css/module-list.css') }}?v={{ @filemtime(public_path('css/module-list.css')) ?: time() }}">
<link rel="stylesheet" href="{{ asset('css/rider-activities-demo.css') }}?v={{ @filemtime(public_path('css/rider-activities-demo.css')) ?: time() }}">
<style>
  /* Keep WA count badge readable on the shared rl-btn chrome */
  .ra-module-toolbar .rl-wa-cnt {
    display: inline-flex;
    align-items: center;
    justify-content: center;
    min-width: 20px;
    height: 18px;
    padding: 0 6px;
    border-radius: 999px;
    background: #dbeafe;
    color: #1d4ed8;
    font: 700 11px/1 Inter, system-ui, sans-serif;
  }
  .ra-module-toolbar .rl-btn:hover .rl-wa-cnt {
    background: rgba(255, 255, 255, 0.22);
    color: #fff;
  }
  .ra-module-toolbar .rl-toolbar {
    margin: 8px 0 12px;
  }
</style>
