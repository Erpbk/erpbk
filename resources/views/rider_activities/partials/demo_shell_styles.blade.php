<link rel="stylesheet" href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700&display=swap">
<link rel="stylesheet" href="{{ asset('css/module-list.css') }}?v={{ @filemtime(public_path('css/module-list.css')) ?: time() }}">
<link rel="stylesheet" href="{{ asset('css/employees-demo.css') }}?v={{ @filemtime(public_path('css/employees-demo.css')) ?: time() }}">
<link rel="stylesheet" href="{{ asset('css/rider-activities-demo.css') }}?v={{ @filemtime(public_path('css/rider-activities-demo.css')) ?: time() }}">
{{-- Re-assert shared hover card after page CSS so photo stays edge-to-edge --}}
<link rel="stylesheet" href="{{ asset('css/entity-hover-card.css') }}?v={{ @filemtime(public_path('css/entity-hover-card.css')) ?: time() }}">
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
  .ra-demo #raInsightBanner .nb-wave-banner__stat.is-on,
  .ra-demo #raInsightBanner .nb-wave-banner__stat:first-child {
    outline: 2px solid #fff;
    outline-offset: -2px;
  }
  .ra-demo #raInsightBannerWrap + .ra-tbox,
  .ra-demo #raInsightBanner + .ra-tbox {
    margin-top: 0;
    border-top: 0;
    border-radius: 0 0 12px 12px;
  }
  .ra-demo #raInsightBannerWrap + .la-strip { margin-top: 0; }
  .ra-demo .la-strip + .ra-tbox {
    margin-top: 0;
    border-top: 0;
    border-radius: 0 0 12px 12px;
  }

  /* Grey strip under banner (Projects / legend / Dubai clock) */
  .ra-demo .la-strip {
    display: flex;
    align-items: center;
    justify-content: space-between;
    gap: 12px;
    background: #f5f7fb;
    border: 1px solid #e5e9f2;
    border-top: 0;
    padding: 6px 12px;
    flex-wrap: wrap;
  }
  .ra-demo .la-strip-l { display: flex; align-items: center; gap: 8px; position: relative; }
  .ra-demo .la-pj { position: relative; }
  .ra-demo .la-pbtn {
    display: inline-flex; align-items: center; gap: 8px; height: 32px; padding: 0 10px;
    border: 1px solid #e3e8f1; border-radius: 8px; background: #fff; color: #101828;
    font-weight: 700; font-size: 14px; cursor: pointer;
  }
  .ra-demo .la-pbtn-name { color: #1e4fc2; }
  .ra-demo .la-pmenu {
    display: none; position: absolute; top: 38px; left: 0; z-index: 40; min-width: 290px;
    background: #fff; border: 1px solid #e5e9f2; border-radius: 14px;
    box-shadow: 0 12px 32px rgba(16,24,40,.16); padding: 6px 0;
  }
  .ra-demo .la-pmenu.is-open { display: block; }
  .ra-demo .la-pmenu-hd { padding: 8px 14px; font-size: 13px; font-weight: 700; color: #667085; border-bottom: 1px solid #eef1f6; }
  .ra-demo .la-prow { display: flex; align-items: center; justify-content: space-between; gap: 10px; padding: 0 10px 0 0; }
  .ra-demo .la-prow:hover { background: #f5f8ff; }
  .ra-demo .la-prow.is-sel { background: #e9f0fd; }
  .ra-demo .la-pnm { flex: 1; padding: 10px 14px; color: #1e4fc2; font-weight: 600; font-size: 15px; text-decoration: none; }
  .ra-demo .la-pnm small { color: #667085; font-size: 12px; font-weight: 600; margin-left: 6px; }
  .ra-demo .la-mimp {
    display: inline-flex; align-items: center; gap: 5px; height: 26px; padding: 0 9px;
    border: 1px solid #cfdaf3; border-radius: 7px; background: #fff; color: #1e4fc2;
    font-size: 12px; font-weight: 700; text-decoration: none; white-space: nowrap;
  }
  .ra-demo .la-mimp:hover,
  .ra-demo .la-mimp:hover i,
  .ra-demo .la-mimp:focus-visible {
    background: #1e4fc2;
    border-color: #1e4fc2;
    color: #fff !important;
  }
  .ra-demo .la-legend { display: flex; align-items: center; gap: 14px; color: #475467; font-size: 13px; flex-wrap: wrap; }
  .ra-demo .la-legend span { display: inline-flex; align-items: center; gap: 5px; }
  .ra-demo .la-legend i { width: 12px; height: 12px; border-radius: 3px; border: 1.6px solid; display: inline-block; background: transparent; }
  .ra-demo .la-dnav { display: flex; gap: 8px; flex-wrap: wrap; }
  .ra-demo .la-box {
    height: 32px; display: inline-flex; align-items: center; gap: 8px; padding: 0 10px;
    border: 1px solid #cfdaf3; border-radius: 8px; background: #fff; color: #1e4fc2;
    font-weight: 600; font-size: 13px; white-space: nowrap;
  }
  .ra-demo .la-box.la-live { border-color: #bbf7d0; color: #15803d; }
  .ra-demo .la-dot { width: 8px; height: 8px; border-radius: 50%; background: #22c55e; box-shadow: 0 0 0 3px rgba(34,197,94,.2); }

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

  /* Hover card photo: full card width (photo → ID → name) */
  #entityHv.emp-hv .ava,
  #riderHv.emp-hv .ava {
    width: 100% !important;
    max-width: 100% !important;
    height: 148px !important;
    margin: 0 !important;
    border: 0 !important;
    border-radius: 0 !important;
    object-fit: cover !important;
    object-position: center top !important;
    display: block !important;
  }
</style>
