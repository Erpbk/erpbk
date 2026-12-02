<link rel="stylesheet" href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700&display=swap">
<link rel="stylesheet" href="{{ asset('css/module-list.css') }}?v={{ @filemtime(public_path('css/module-list.css')) ?: time() }}">
<link rel="stylesheet" href="{{ asset('css/rider-activities-demo.css') }}?v={{ @filemtime(public_path('css/rider-activities-demo.css')) ?: time() }}">
<style>
  /* JS ticker drives transform; kill CSS marquee to avoid fighting it */
  .ra-demo .rl-track {
    animation: none !important;
    width: max-content;
  }

  .ra-demo a.rl-card {
    text-decoration: none;
    color: inherit;
    display: block;
  }

  .ra-demo .ra-module-toolbar .rl-toolbar {
    margin: 8px 0 0;
  }

  .ra-demo .rl-chip a {
    border: 0;
    background: transparent;
    color: inherit;
    font-size: 16px;
    line-height: 1;
    padding: 0 2px;
    text-decoration: none;
    cursor: pointer;
  }

  /* Space under toolbar buttons; banner sits flush on the table */
  .ra-demo #raInsightBanner {
    margin: 14px 0 0;
    border-radius: 16px 16px 0 0;
    border-bottom: 0;
  }
  .ra-demo .ra-module-toolbar + #raInsightBanner,
  .ra-demo .rl-toolbar + #raInsightBanner,
  .ra-demo .alert + #raInsightBanner {
    margin-top: 14px;
  }
  .ra-demo #raInsightBanner .nb-wave-banner__stat {
    text-decoration: none;
    color: #fff;
  }
  .ra-demo #raInsightBanner + .ra-tbox {
    margin-top: 0;
    border-top: 0;
    border-radius: 0 0 12px 12px;
  }

  /* Active tab: filled blue like the sample */
  .ra-demo .rl-btn.is-active {
    background: #3b71ca;
    border-color: #3b71ca;
    color: #fff;
    box-shadow: 0 6px 14px rgba(31, 79, 191, 0.28);
  }
  .ra-demo .rl-btn.is-active svg {
    stroke: #fff;
  }
  .ra-demo .rl-btn.is-active:hover {
    background: #2f5fbf;
    border-color: #2f5fbf;
    color: #fff;
  }

  /* WhatsApp outline + green badge */
  .ra-demo .ra-wa-btn {
    border-color: #22c55e;
    color: #15803d;
  }
  .ra-demo .ra-wa-btn svg {
    stroke: #16a34a;
  }
  .ra-demo .ra-wa-btn:hover {
    background: #16a34a;
    border-color: #16a34a;
    color: #fff;
  }
  .ra-demo .ra-wa-btn:hover svg {
    stroke: #fff;
  }
  .ra-demo .rl-wa-cnt {
    display: inline-flex;
    align-items: center;
    justify-content: center;
    min-width: 20px;
    height: 18px;
    padding: 0 6px;
    border-radius: 999px;
    background: #dcfce7;
    color: #15803d;
    font: 700 11px/1 Inter, system-ui, sans-serif;
  }
  .ra-demo .ra-wa-btn:hover .rl-wa-cnt {
    background: rgba(255, 255, 255, 0.22);
    color: #fff;
  }

  .ra-demo .rl-chip.ra-chip-today {
    pointer-events: none;
  }

  .ra-demo .ra-tbox {
    margin-top: 0;
  }
</style>
