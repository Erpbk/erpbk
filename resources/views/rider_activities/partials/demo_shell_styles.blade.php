<link rel="stylesheet" href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700&display=swap">
<link rel="stylesheet" href="{{ asset('css/module-list.css') }}?v={{ @filemtime(public_path('css/module-list.css')) ?: time() }}">
<link rel="stylesheet" href="{{ asset('css/employees-demo.css') }}?v={{ @filemtime(public_path('css/employees-demo.css')) ?: time() }}">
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
  .ra-demo #raInsightBannerWrap {
    margin: 14px 0 0;
  }
  .ra-demo .ra-module-toolbar + #raInsightBannerWrap,
  .ra-demo .rl-toolbar + #raInsightBannerWrap,
  .ra-demo .alert + #raInsightBannerWrap {
    margin-top: 14px;
  }
  .ra-demo #raInsightBanner {
    margin: 0;
    border-radius: 16px 16px 0 0;
    border-bottom: 0;
  }
  .ra-demo #raInsightBanner .nb-wave-banner__stat {
    text-decoration: none;
    color: #fff;
  }
  .ra-demo #raInsightBannerWrap + .ra-tbox,
  .ra-demo #raInsightBanner + .ra-tbox {
    margin-top: 0;
    border-top: 0;
    border-radius: 0 0 12px 12px;
  }

  /* Active tab: same navy→blue as wave banner */
  .ra-demo .module-list .rl-btn.is-active,
  .ra-demo .module-list a.rl-btn.is-active,
  .ra-demo .module-list a.rl-btn.is-active:link,
  .ra-demo .module-list a.rl-btn.is-active:visited {
    background: linear-gradient(135deg, #1E4B8E 0%, #2F5FCF 55%, #4A84E8 100%) !important;
    border-color: #2F5FCF !important;
    color: #fff !important;
    box-shadow: 0 6px 14px rgba(30, 75, 142, 0.28);
  }
  .ra-demo .module-list .rl-btn.is-active svg,
  .ra-demo .module-list a.rl-btn.is-active svg {
    color: #fff !important;
    stroke: #fff !important;
  }
  .ra-demo .module-list .rl-btn.is-active::after,
  .ra-demo .module-list a.rl-btn.is-active::after {
    border-bottom-color: #1E4B8E;
    border-left-color: #1E4B8E;
    border-right-color: #1E4B8E;
  }
  .ra-demo .module-list .rl-btn.is-active:hover,
  .ra-demo .module-list a.rl-btn.is-active:hover {
    background: linear-gradient(135deg, #1A427C 0%, #274FBA 55%, #3F78DB 100%) !important;
    border-color: #274FBA !important;
    color: #fff !important;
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
