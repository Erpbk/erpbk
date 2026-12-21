@extends('layouts.app')
@section('title', ($projectName ?? 'Rider') . ' Activities')

@php
  $userType = 'rider';
  $projectId = $projectId ?? null;
  $projectName = $projectName ?? 'Roster';
  $boot = $boot ?? [];
@endphp

@push('third_party_stylesheets')
<link rel="stylesheet" href="https://fonts.googleapis.com/css2?family=Public+Sans:wght@400;500;600;700&display=swap">
<link rel="stylesheet" href="{{ asset('css/module-list.css') }}?v={{ @filemtime(public_path('css/module-list.css')) ?: time() }}">
<link rel="stylesheet" href="{{ asset('css/employees-demo.css') }}?v={{ @filemtime(public_path('css/employees-demo.css')) ?: time() }}">
<link rel="stylesheet" href="{{ asset('css/riders-styles.css') }}?v={{ @filemtime(public_path('css/riders-styles.css')) ?: time() }}">
<link rel="stylesheet" href="{{ asset('css/attendance-demo.css') }}?v={{ @filemtime(public_path('css/attendance-demo.css')) ?: time() }}">
<link rel="stylesheet" href="{{ asset('css/roster-demo.css') }}?v={{ @filemtime(public_path('css/roster-demo.css')) ?: time() }}">
<link rel="stylesheet" href="{{ asset('css/demo-pagination.css') }}?v={{ @filemtime(public_path('css/demo-pagination.css')) ?: time() }}">
<style>
  #roFilterSidebar .select2-container {
    width: 100% !important;
  }

  body>.select2-container {
    z-index: 12050 !important;
  }

  body>.select2-container .select2-dropdown {
    z-index: 12051 !important;
  }

  .lmu-open {
    cursor: pointer;
  }

  .lmu-open:hover .lmu-card {
    outline: 2px solid #f5b301;
    outline-offset: 1px;
  }

  .lmu-card {
    display: flex;
    flex-direction: column;
    justify-content: center;
    gap: 0;
    padding: 0 3px;
    border-radius: 3px;
    cursor: pointer;
    width: 100%;
    max-width: 100%;
    height: 100%;
    min-height: 0;
    box-sizing: border-box;
    text-align: left;
    overflow: hidden;
    border-width: 1px;
    font-size: 11px;
    line-height: 1.15;
  }

  .lmu-card.ro-merged,
  .lmu-card:has(.ro-merge-shift) {
    height: 100% !important;
    min-height: 0 !important;
    max-height: none !important;
    gap: 0;
    padding: 0 3px;
    margin: 0;
  }

  .ro-merge-shift {
    position: relative;
    z-index: 1;
    line-height: 1.15;
    min-width: 0;
    max-width: 100%;
    overflow: hidden;
  }

  .ro-merge-top {
    display: flex;
    align-items: center;
    justify-content: flex-start;
    gap: 3px;
    min-width: 0;
    max-width: 100%;
    overflow: hidden;
  }

  .ro-merge-shift>b,
  .ro-merge-top>b {
    display: block;
    font-size: 10px;
    font-weight: 700;
    color: inherit;
    white-space: nowrap;
    overflow: hidden;
    text-overflow: ellipsis;
    min-width: 0;
    flex: 0 1 auto;
  }

  .ro-merge-top .lmu-pill,
  .ro-merge-top .az-ord {
    flex: 0 0 auto;
    margin: 0;
    font-size: 9px;
    padding: 0 2px;
    line-height: 1.2;
  }

  .ro-merge-shift .az-subline {
    display: flex;
    align-items: center;
    gap: 2px;
    font-size: 9px;
    opacity: .95;
    line-height: 1.15;
    white-space: nowrap;
    overflow: hidden;
    min-width: 0;
  }

  .ro-merge-shift .ro-merge-st {
    display: inline;
    font-size: 9px;
    font-weight: 700;
    white-space: nowrap;
  }

  .ro-merge-shift .az-subline .lmu-pill {
    font-size: 9px;
    padding: 0 2px;
  }

  .lmu-card.lmu-blue .ro-merge-shift,
  .lmu-card.lmu-blue .ro-merge-shift>b,
  .lmu-card.lmu-blue .ro-merge-top>b,
  .lmu-card.lmu-blue .ro-merge-shift .az-subline {
    color: #1e3a8a;
  }

  .lmu-card.lmu-teal .ro-merge-shift,
  .lmu-card.lmu-teal .ro-merge-shift>b,
  .lmu-card.lmu-teal .ro-merge-top>b,
  .lmu-card.lmu-teal .ro-merge-shift .az-subline {
    color: #115e59;
  }

  .lmu-card.lmu-orange .ro-merge-shift,
  .lmu-card.lmu-orange .ro-merge-shift>b,
  .lmu-card.lmu-orange .ro-merge-top>b,
  .lmu-card.lmu-orange .ro-merge-shift .az-subline,
  .lmu-card.lmu-orange .ro-merge-st,
  .lmu-card.lmu-orange .lmu-dot,
  .lmu-card.lmu-orange .lmu-pill,
  .lmu-card.lmu-orange.under-min .ro-merge-shift .az-subline {
    color: #9a3412;
  }

  .lmu-card.lmu-purple .ro-merge-shift,
  .lmu-card.lmu-purple .ro-merge-shift>b,
  .lmu-card.lmu-purple .ro-merge-top>b,
  .lmu-card.lmu-purple .ro-merge-shift .az-subline {
    color: #5b21b6;
  }

  .lmu-card.lmu-green .ro-merge-shift {
    color: #14532d;
  }

  .lmu-card.lmu-none .ro-merge-shift>b,
  .lmu-card.lmu-none .ro-merge-top>b {
    color: #334155;
  }

  .lmu-card.lmu-none .ro-merge-shift .az-subline {
    color: #64748b;
  }

  .lmu-card.under-min .ro-merge-shift .az-subline {
    color: #b45309;
  }

  .lmu-card.lmu-orange .lmu-pill {
    background: rgba(180, 83, 9, .12);
  }

  .lmu-l1 {
    display: flex;
    align-items: center;
    gap: 4px;
    font-size: 11px;
    font-weight: 700;
    min-height: 0;
  }

  .lmu-dot {
    width: 5px;
    height: 5px;
    border-radius: 50%;
    background: currentColor;
    flex: 0 0 5px;
    opacity: .9;
  }

  .lmu-tag {
    display: none !important;
  }

  .lmu-l2 {
    display: flex;
    flex-wrap: nowrap;
    align-items: center;
    gap: 2px;
    min-height: 0;
    height: auto;
    overflow: hidden;
  }

  .lmu-pill {
    display: inline-block;
    font-size: 9px;
    font-weight: 700;
    border-radius: 3px;
    padding: 0 2px;
    background: rgba(255, 255, 255, .18);
    white-space: nowrap;
    flex: 0 0 auto;
    line-height: 1.2;
  }

  .day.past .lmu-pill {
    font-size: 9px;
  }

  .az-grid tbody td.day {
    position: relative;
    height: 1px;
    padding: 0 !important;
    overflow: hidden;
  }

  .az-grid tbody td.day .ro-day-stack {
    position: absolute;
    inset: 0;
    display: flex;
    flex-direction: column;
  }

  .az-grid td.day .lmu-card,
  .az-grid td.day .az-blk,
  .az-grid td.day .az-empty,
  .az-grid td.day .ro-lmu,
  .az-grid td.day .ro-lmu .lmu-open,
  .az-grid td.day .ro-lmu .lmu-card,
  .az-grid td.day .ro-act-card {
    width: 100%;
    max-width: 100%;
    flex: 1 1 auto;
    height: 100% !important;
    min-height: 0 !important;
    max-height: none !important;
    margin: 0 !important;
  }

  .lmu-blue {
    color: #1e3a8a;
    border: 1px solid #93c5fd;
    background: repeating-linear-gradient(135deg, #dbeafe 0 8px, #eff6ff 8px 16px);
  }

  .lmu-blue .lmu-pill {
    background: rgba(37, 99, 235, .12);
    color: #1e3a8a;
  }

  .lmu-blue .lmu-dot {
    background: #2563eb;
  }

  .lmu-green {
    color: #14532d;
    border: 1px solid #86efac;
    background: repeating-linear-gradient(135deg, #bbf7d0 0 8px, #dcfce7 8px 16px);
  }

  .lmu-green .lmu-pill {
    background: rgba(22, 163, 74, .14);
    color: #14532d;
  }

  .lmu-card.ro-merged.lmu-late .lmu-pill[title="Login time"] {
    color: #dc2626;
  }

  .lmu-green .lmu-dot {
    background: #16a34a;
  }

  .lmu-red {
    color: #9f1239;
    border: 1px solid #fda4af;
    background: repeating-linear-gradient(135deg, #fecdd3 0 8px, #ffe4e6 8px 16px);
  }

  .lmu-red .lmu-pill {
    background: rgba(225, 29, 72, .12);
    color: #9f1239;
  }

  .lmu-red .lmu-dot {
    background: #e11d48;
  }

  .lmu-grey {
    color: #475569;
    border: 1px solid #cbd5e1;
    background: repeating-linear-gradient(135deg, #f1f5f9 0 8px, #f8fafc 8px 16px);
  }

  .lmu-grey .lmu-pill {
    background: #e2e8f0;
    color: #475569;
  }

  .lmu-orange {
    color: #9a3412;
    border: 1px solid #fdba74;
    background: repeating-linear-gradient(135deg, #fed7aa 0 8px, #ffedd5 8px 16px);
  }

  .lmu-orange .lmu-pill {
    background: rgba(194, 65, 12, .12);
    color: #9a3412;
  }

  .lmu-orange .lmu-dot {
    background: #ea580c;
  }

  .lmu-teal {
    color: #115e59;
    border: 1px solid #5eead4;
    background: repeating-linear-gradient(135deg, #99f6e4 0 8px, #ccfbf1 8px 16px);
  }

  .lmu-teal .lmu-pill {
    background: rgba(13, 148, 136, .12);
    color: #115e59;
  }

  .lmu-teal .lmu-dot {
    background: #0d9488;
  }

  .lmu-purple {
    color: #5b21b6;
    border: 1px solid #c4b5fd;
    background: repeating-linear-gradient(135deg, #ddd6fe 0 8px, #ede9fe 8px 16px);
  }

  .lmu-purple .lmu-pill {
    background: rgba(124, 58, 237, .12);
    color: #5b21b6;
  }

  .lmu-purple .lmu-dot {
    background: #7c3aed;
  }

  .lmu-upcoming {
    color: #1d4ed8;
    border: 1px dashed #93c5fd;
    background: #fff;
  }

  .lmu-none {
    color: #64748b;
    border: 1px dashed #cbd5e1;
    background: #fff;
  }

  #lmu-hover,
  #lmu-edit,
  #ro-act-pop {
    position: fixed;
    z-index: 99999;
    width: 300px;
    background: #fff;
    border-radius: 16px;
    box-shadow: 0 16px 40px rgba(15, 35, 90, .3);
    max-height: calc(100vh - 16px);
    overflow: auto;
    font-family: inherit;
  }

  #lmu-hover {
    pointer-events: auto;
    width: 380px;
    max-width: calc(100vw - 16px);
  }

  #lmu-hover .ro-hd-actions,
  #ro-act-pop .ro-hd-actions {
    margin-left: auto;
    display: inline-flex;
    align-items: center;
    gap: 6px;
  }

  #lmu-hover .ro-mail-btn,
  #ro-act-pop .ro-mail-btn {
    margin-left: 0;
    border: 0;
    background: rgba(255, 255, 255, .18);
    color: #fff;
    width: 28px;
    height: 28px;
    border-radius: 50%;
    display: inline-flex;
    align-items: center;
    justify-content: center;
    cursor: pointer;
    text-decoration: none;
    flex: 0 0 28px;
    line-height: 1;
  }

  #lmu-hover .ro-mail-btn:hover,
  #ro-act-pop .ro-mail-btn:hover {
    background: rgba(255, 255, 255, .32);
    color: #fff;
  }

  #lmu-hover .ro-mail-btn i,
  #ro-act-pop .ro-mail-btn i {
    font-size: 15px;
  }

  #lmu-hover .hd,
  #lmu-edit .hd,
  #ro-act-pop .hd {
    background: linear-gradient(135deg, #1e40af, #3b82f6);
    color: #fff;
    padding: 10px 12px;
    display: flex;
    align-items: center;
    gap: 8px;
  }

  #lmu-hover .ic,
  #lmu-edit .ic,
  #ro-act-pop .ic {
    width: 28px;
    height: 28px;
    border-radius: 999px;
    background: #f5b301;
    display: flex;
    align-items: center;
    justify-content: center;
  }

  #lmu-hover .tx span,
  #lmu-edit .tx span,
  #ro-act-pop .tx span {
    display: block;
    font-size: 9.5px;
    letter-spacing: .06em;
    opacity: .85;
  }

  #lmu-hover .tx b,
  #lmu-edit .tx b,
  #ro-act-pop .tx b {
    display: block;
    font-size: 12.5px;
  }

  #lmu-hover .pill {
    margin-left: 0;
    background: rgba(255, 255, 255, .2);
    border-radius: 999px;
    padding: 2px 8px;
    font-size: 9.5px;
    font-weight: 700;
  }

  #lmu-hover .x,
  #lmu-edit .x,
  #ro-act-pop .x {
    margin-left: 4px;
    border: 0;
    background: rgba(255, 255, 255, .18);
    color: #fff;
    width: 28px;
    height: 28px;
    border-radius: 50%;
    font-size: 18px;
    cursor: pointer;
    line-height: 1;
    display: inline-flex;
    align-items: center;
    justify-content: center;
    flex: 0 0 28px;
    padding: 0;
  }

  #lmu-hover .x:hover,
  #lmu-edit .x:hover,
  #ro-act-pop .x:hover {
    background: rgba(255, 255, 255, .32);
  }

  #ro-act-pop .x {
    margin-left: 4px;
  }

  #lmu-hover .hd .tx,
  #lmu-edit .hd .tx,
  #ro-act-pop .hd .tx {
    flex: 1;
    min-width: 0;
  }

  #lmu-hover .bd,
  #lmu-edit .bd,
  #ro-act-pop .bd {
    padding: 10px;
  }

  #lmu-hover .bd.lmu-grid {
    display: grid;
    grid-template-columns: 1fr 1fr;
    gap: 6px;
    padding: 8px;
  }

  #lmu-hover .bd.lmu-grid .sec {
    margin-bottom: 0;
    padding: 6px 8px;
    min-width: 0;
  }

  #lmu-hover .bd.lmu-grid .lmu-span2 {
    grid-column: 1 / -1;
  }

  #lmu-hover .bd.lmu-grid .val {
    font-size: 12px;
    font-weight: 600;
    color: #0f172a;
    line-height: 1.3;
    margin-top: 2px;
    word-break: break-word;
  }

  #lmu-hover .sec,
  #lmu-edit .sec,
  #ro-act-pop .sec {
    background: #f8fafc;
    border: 1px solid #e2e8f0;
    border-radius: 8px;
    padding: 8px;
    margin-bottom: 8px;
  }

  #lmu-hover .lbl,
  #lmu-edit .lbl,
  #ro-act-pop .lbl {
    font-size: 9.5px;
    font-weight: 700;
    color: #64748b;
    letter-spacing: .07em;
  }

  #ro-act-pop .ok {
    color: #15803d;
    font-weight: 700;
  }

  #ro-act-pop .bad {
    color: #b91c1c;
    font-weight: 700;
  }

  #ro-act-pop .warn {
    color: #b45309;
    font-weight: 700;
  }

  #ro-act-pop .off {
    color: #64748b;
    font-weight: 700;
  }

  #ro-act-pop .ro-act-link {
    display: inline-block;
    margin-top: 4px;
    font-weight: 700;
    color: #1d4ed8;
    text-decoration: none;
  }

  .ro-act-sbar {
    display: flex;
    justify-content: space-between;
    gap: 8px;
    margin-top: 5px;
    padding: 6px 8px;
    border-radius: 8px;
    color: #fff;
    font-size: 12px;
    font-weight: 700;
    background: #2f5fd0 repeating-linear-gradient(135deg, rgba(255, 255, 255, .08) 0 6px, transparent 6px 12px);
  }

  .ro-act-muted {
    font-size: 12px;
    color: #64748b;
    margin-top: 4px;
  }

  #lmu-hover .row,
  #lmu-edit .row {
    display: flex;
    justify-content: space-between;
    align-items: center;
    gap: 8px;
    font-size: 12px;
  }

  #lmu-hover .lmu-sbar {
    display: flex;
    justify-content: space-between;
    gap: 6px;
    margin-top: 4px;
    padding: 5px 8px;
    border-radius: 6px;
    color: #1e3a8a;
    font-size: 11px;
    font-weight: 700;
    border: 1px solid #93c5fd;
    background: repeating-linear-gradient(135deg, #dbeafe 0 8px, #eff6ff 8px 16px);
  }

  #lmu-hover .lmu-sbar.lmu-now {
    outline: 2px solid #f5b301;
  }

  #lmu-hover .lmu-sbar em {
    font-style: normal;
    background: #f5b301;
    color: #1e3a8a;
    border-radius: 4px;
    padding: 0 4px;
    font-size: 9px;
  }

  #lmu-hover .lmu-alert {
    background: #fef2f2;
    border-left: 3px solid #dc2626;
    padding: 5px 7px;
    margin-top: 4px;
    font-size: 11px;
    color: #991b1b;
  }

  #lmu-edit .livebtns {
    display: flex;
    gap: 6px;
    margin: 6px 0;
  }

  #lmu-edit .livebtns button {
    flex: 1;
    height: 32px;
    border-radius: 8px;
    border: 1px solid #e2e8f0;
    background: #fff;
    font-weight: 700;
    font-size: 12px;
    cursor: pointer;
  }

  #lmu-edit .livebtns button.on.g {
    background: #16a34a;
    color: #fff;
    border-color: #15803d;
  }

  #lmu-edit .livebtns button.on.r {
    background: #dc2626;
    color: #fff;
    border-color: #b91c1c;
  }

  #lmu-edit .livebtns button.on.gy {
    background: #64748b;
    color: #fff;
    border-color: #475569;
  }

  #lmu-edit .grid2 {
    display: grid;
    grid-template-columns: 1fr 1fr;
    gap: 6px;
  }

  #lmu-edit label {
    display: block;
    font-size: 10px;
    font-weight: 600;
    color: #64748b;
  }

  #lmu-edit input,
  #lmu-edit select,
  #lmu-edit textarea {
    width: 100%;
    box-sizing: border-box;
    margin-top: 3px;
    height: 32px;
    border: 1px solid #cbd5e1;
    border-radius: 8px;
    padding: 0 8px;
    font-size: 12.5px;
    font-weight: 600;
  }

  #lmu-edit textarea {
    height: 44px;
    padding: 6px 8px;
    resize: none;
  }

  #lmu-edit #lmu-exact {
    background: #f8fafc;
    color: #1e3a8a;
    font-weight: 700;
  }

  #lmu-edit .calc {
    margin-top: 6px;
    background: #eff6ff;
    border: 1px solid #bfdbfe;
    border-radius: 8px;
    padding: 7px 8px;
    font-size: 11.5px;
    color: #1e3a8a;
  }

  #lmu-edit .snote {
    font-size: 11px;
    margin: 4px 0 6px;
  }

  #lmu-edit .snote .ok {
    color: #166534;
  }

  #lmu-edit .snote .chg {
    color: #b45309;
  }

  #lmu-edit .snote .link {
    border: 0;
    background: transparent;
    color: #2563eb;
    font-weight: 700;
    cursor: pointer;
  }

  #lmu-edit .scard {
    background: #fff;
    border: 1px solid #e2e8f0;
    border-radius: 8px;
    padding: 7px;
    margin-bottom: 6px;
  }

  #lmu-edit .scard.current {
    border-color: #f5b301;
    box-shadow: 0 0 0 1px #f5b301;
  }

  #lmu-edit .scard .top {
    display: flex;
    align-items: center;
    gap: 5px;
  }

  #lmu-edit .scard select {
    width: auto;
    flex: 1;
  }

  #lmu-edit .scard .badge {
    font-size: 9px;
    font-weight: 800;
    padding: 2px 5px;
    border-radius: 4px;
    background: #e2e8f0;
    color: #475569;
  }

  #lmu-edit .scard.current .badge {
    background: #f5b301;
    color: #1e3a8a;
  }

  #lmu-edit .atts {
    display: flex;
    flex-wrap: wrap;
    gap: 4px;
    margin-top: 5px;
  }

  #lmu-edit .atts .att {
    border: 1px solid #e2e8f0;
    background: #fff;
    border-radius: 6px;
    padding: 3px 6px;
    font-size: 10.5px;
    font-weight: 700;
    cursor: pointer;
  }

  #lmu-edit .atts .att.on {
    background: #1e40af;
    color: #fff;
    border-color: #1e3a8a;
  }

  #lmu-edit .add {
    width: 100%;
    height: 32px;
    border: 1px dashed #93c5fd;
    background: #f8fbff;
    color: #1d4ed8;
    border-radius: 8px;
    font-weight: 700;
    cursor: pointer;
    margin-top: 4px;
  }

  #lmu-edit .chips {
    display: grid;
    grid-template-columns: 1fr 1fr 1fr;
    gap: 5px;
    margin-top: 6px;
  }

  #lmu-edit .chip {
    border: 1px solid #e2e8f0;
    background: #fff;
    border-radius: 7px;
    padding: 6px 4px;
    font-size: 11px;
    font-weight: 700;
    cursor: pointer;
    color: #334155;
  }

  #lmu-edit .chip.on {
    border-color: var(--c);
    color: var(--c);
    background: #f8fafc;
    box-shadow: inset 0 0 0 1px var(--c);
  }

  #lmu-edit .hint {
    font-size: 10.5px;
    color: #64748b;
    margin: 5px 0;
  }

  #lmu-edit .al {
    display: flex;
    justify-content: space-between;
    align-items: center;
    background: #fff;
    border: 1px solid #fecaca;
    border-radius: 6px;
    padding: 4px 7px;
    margin-bottom: 4px;
    font-size: 11.5px;
  }

  #lmu-edit .al button {
    border: 0;
    background: transparent;
    color: #dc2626;
    cursor: pointer;
  }

  #lmu-edit .addrow {
    display: flex;
    gap: 5px;
  }

  #lmu-edit .addrow button {
    width: 34px;
    border: 1px solid #cbd5e1;
    border-radius: 8px;
    background: #fff;
    font-weight: 800;
    cursor: pointer;
  }

  #lmu-edit .ft {
    display: flex;
    flex-wrap: wrap;
    gap: 6px;
    margin-top: 4px;
  }

  #lmu-edit .ft .cancel {
    flex: 1;
    height: 36px;
    border: 1px solid #e2e8f0;
    border-radius: 9px;
    background: #fff;
    font-weight: 700;
    cursor: pointer;
  }

  #lmu-edit .ft .save {
    flex: 1.4;
    height: 36px;
    border: 0;
    border-radius: 9px;
    background: linear-gradient(135deg, #1e3a8a, #2563eb);
    color: #fff;
    font-weight: 700;
    cursor: pointer;
  }

  #lmu-edit .ft .rst {
    width: 100%;
    height: 32px;
    border: 1px solid #fecaca;
    border-radius: 9px;
    background: #fff;
    color: #dc2626;
    font-weight: 600;
    font-size: 12px;
    cursor: pointer;
  }
</style>
@endpush

@section('content')
@can('riders_attendance_view')
<div class="module-list att-demo ro-page" id="rosterDemo">
  <div class="rl-wrap" id="roWrap">
    <div class="rl-toolbar">
      <div class="rl-tb-left">
        <a class="rl-btn is-active" href="{{ route('attendance.roster', array_filter(['project_id' => $projectId])) }}#roster" aria-current="page">
          <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round">
            <rect x="3" y="5" width="18" height="16" rx="2" />
            <path d="M16 3v4M8 3v4M3 10h18M8 14h3M8 17h6" />
          </svg>
          Activities
        </a>
        <a class="rl-btn" href="{{ route('attendance.summary', array_filter(['user_type' => 'rider', 'project_id' => $projectId])) }}">
          <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
            <rect x="3" y="4" width="18" height="18" rx="2" />
            <path d="M16 2v4M8 2v4M3 10h18" />
          </svg>
          Attendance
        </a>
        <a class="rl-btn" href="{{ route('attendance.index', array_filter(['ref_type' => 'rider', 'project_id' => $projectId])) }}">
          <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
            <path d="M3 3v18h18" />
            <path d="M7 15l4-4 3 3 5-6" />
          </svg>
          Report
        </a>
        @if($projectName)
        <span class="rl-chip">
          <span>{{ $projectName }}</span>
        </span>
        @endif
      </div>
      <div class="rl-tb-right">
        @can('riders_activities_view')
        <button type="button" class="rl-btn ra-wa-btn" id="raWaBtn" title="WhatsApp alerts">
          <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2" stroke-linecap="round" stroke-linejoin="round">
            <path d="M21 11.5a8.4 8.4 0 0 1-12.6 7.3L3 20l1.3-5.1A8.5 8.5 0 1 1 21 11.5z" />
          </svg>
          WhatsApp
          <span class="rl-wa-cnt" id="raWaCnt">{{ number_format((int) ($alertsCount ?? 0)) }}</span>
        </button>
        @endcan
        <input class="rl-search" id="roQuickSearch" type="search" placeholder="Quick Search..." aria-label="Quick search">
        <button type="button" class="rl-btn" id="roFilterBtn">
          <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.4">
            <path d="M4 5h16M7 12h10M10 19h4" />
          </svg>
          Filter
          <span class="cnt" id="roFilterCnt" hidden>0</span>
        </button>
      </div>
    </div>

    @if(session('success'))
      <div class="alert alert-success mb-2">{{ session('success') }}</div>
    @endif
    @if(session('error'))
      <div class="alert alert-danger mb-2">{{ session('error') }}</div>
    @endif

    @include('attendance.partials.content.roster_grid')
    @if(request()->boolean('import'))
    <script>
      document.addEventListener('DOMContentLoaded', function() {
        var b = document.getElementById('roImpBackdrop');
        b && b.classList.add('show');
      });
    </script>
    @endif
  </div>
</div>

<div id="az-pop" aria-hidden="true"></div>
<div id="az-hc" class="emp-hv" aria-hidden="true" role="tooltip">
  <div class="rider-hv-card">
    <div class="ph ava" aria-hidden="true"></div>
    <div class="bd rider-hv-meta">
      <span class="id idpill"></span>
      <div class="n nm"></div>
    </div>
  </div>
</div>
<div id="az-toast" aria-live="polite"></div>
<div id="az-dlg" aria-hidden="true">
  <div class="bx">
    <div class="hd">
      <span class="az-dlg-ttl">Can't save</span>
      <button type="button" class="az-x" aria-label="Close">×</button>
    </div>
    <div class="bd"></div>
    <div class="ft"><button type="button">OK</button></div>
  </div>
</div>
<div id="az-wo-dlg" aria-hidden="true">
  <div class="bx">
    <div class="hd">
      <span>Set off day</span>
      <button type="button" class="az-x" aria-label="Close">×</button>
    </div>
    <div class="bd">
      <p class="az-wo-lead">Apply <b id="azWoDayLbl">—</b> as Week off for:</p>
      <label class="az-wo-opt">
        <input type="radio" name="azWoScope" value="1" checked>
        <span>This week only</span>
      </label>
      <label class="az-wo-opt">
        <input type="radio" name="azWoScope" value="n">
        <span>Next</span>
        <input type="number" id="azWoWeeks" min="1" max="52" value="4" class="az-wo-weeks">
        <span>weeks</span>
      </label>
      <p class="az-wo-hint">Past days are skipped. Preferred off day is updated either way.</p>
    </div>
    <div class="ft">
      <button type="button" class="az-wo-cancel">Cancel</button>
      <button type="button" class="az-wo-ok">Apply</button>
    </div>
  </div>
</div>

<div class="ro-imp-backdrop" id="roImpBackdrop" aria-hidden="true">
  <div class="ro-imp" role="dialog" aria-labelledby="roImpTitle">
    <div class="hd">
      <span id="roImpTitle">Import roster</span>
      <button type="button" class="az-x" id="roImpX" aria-label="Close">×</button>
    </div>
    <form id="roImpForm" class="bd" enctype="multipart/form-data">
      <p class="mb-2" style="color:#475569;font-size:13px;line-height:1.45">
        Columns: <code>Date, Rider Name, Transporter ID, Status, Break Time, Week Off Day, Shift / Status</code>.
        Import applies to the <b>selected project</b>.
      </p>
      <input type="hidden" name="project_id" value="{{ $projectId }}">
      <input type="file" name="file" accept=".csv,.txt,.xlsx,.xls" required class="form-control">
      <p class="mb-2" style="margin-top:8px">
        Prefer the Projects → <b>Import</b> button, which opens the full roster import page.
      </p>
      <div class="ft" style="padding:14px 0 0;display:flex;gap:8px;justify-content:flex-end">
        <a href="{{ route('attendance.roster.import.template', array_filter(['project_id' => $projectId])) }}">Template</a>
        <button type="button" id="roImpClose">Cancel</button>
        <button type="submit" class="go">Upload</button>
      </div>
    </form>
  </div>
</div>

{{-- Filter sidebar outside list wrapper so fixed positioning / z-index work --}}
<div id="roFilterOv" class="filter-overlay"></div>
<aside id="roFilterSidebar" class="filter-sidebar riders-filter-sidebar" role="dialog" aria-label="Filter Roster">
  <div class="filter-header">
    <div class="rider-htt"><b>Filter</b><span>Narrow the roster list</span></div>
    <button type="button" class="btn-close" id="roFilterClose" aria-label="Close"></button>
  </div>
  <div class="filter-body" id="roFilterBody">
    <form id="roFilterForm" class="rider-form-layout" data-rfp-skip-lock="1">
      <div class="rider-info-group">
        <div class="card riders-filter-card">
          <div class="card-header">
            <div class="rider-htt"><b>Project &amp; people</b></div>
          </div>
          <div class="card-body">
            <div class="rider-info-fields">
              <div class="rider-info-field">
                <label for="roFProject">Project</label>
                <select id="roFProject" name="project_id[]" class="form-control form-select" multiple size="6">
                  @foreach(($projects ?? collect()) as $project)
                    <option value="{{ $project->id }}" {{ in_array((int) $project->id, array_map('intval', (array) ($boot['project_ids'] ?? [])), true) ? 'selected' : '' }}>{{ $project->name }}</option>
                  @endforeach
                </select>
              </div>
              <div class="rider-info-field">
                <label for="roFJob">Job</label>
                <select id="roFJob" name="designation[]" class="form-control form-select" multiple size="6">
                  @foreach(($jobFilterOptions ?? []) as $jobOption)
                    @php
                      $selectedJobs = array_filter(array_map('trim', explode(',', (string) ($boot['filters']['designation'] ?? request('designation', '')))));
                    @endphp
                    <option value="{{ $jobOption['value'] }}" {{ in_array($jobOption['value'], $selectedJobs, true) ? 'selected' : '' }}>
                      {{ $jobOption['label'] }}
                    </option>
                  @endforeach
                </select>
              </div>
              <div class="rider-info-field">
                <label for="roFRider">Rider name / ID</label>
                <select id="roFRider" name="rider_id" class="form-control form-select" data-placeholder="All riders">
                  <option value="">All riders</option>
                </select>
              </div>
              <div class="rider-info-field">
                <label for="roFFleet">Fleet supervisor</label>
                <select id="roFFleet" name="fleet_supervisor" class="form-control form-select">
                  <option value="">All supervisors</option>
                  @foreach(($fleetSupervisors ?? collect()) as $supervisor)
                    <option value="{{ $supervisor }}">{{ $supervisor }}</option>
                  @endforeach
                </select>
              </div>
              <div class="rider-info-field">
                <label class="form-check-label" for="roFFav" style="display:flex;align-items:center;gap:8px;cursor:pointer">
                  <input type="checkbox" id="roFFav" name="favourite" value="1" class="form-check-input" style="width:16px;height:16px;margin:0">
                  Favourites only
                </label>
              </div>
            </div>
          </div>
        </div>
      </div>

      <div class="rider-info-group">
        <div class="card riders-filter-card">
          <div class="card-header">
            <div class="rider-htt"><b>Date &amp; hours</b></div>
          </div>
          <div class="card-body">
            <div class="rider-info-fields">
              <div class="rider-info-field">
                <label for="roFDateFrom">Date from</label>
                <input type="date" id="roFDateFrom" name="date_from" class="form-control">
              </div>
              <div class="rider-info-field">
                <label for="roFDateTo">Date to</label>
                <input type="date" id="roFDateTo" name="date_to" class="form-control">
              </div>
              <div class="rider-info-field">
                <label for="roFHour">Duty start hour</label>
                <select id="roFHour" name="hour" class="form-control form-select">
                  <option value="">All hours</option>
                  @for($h = 0; $h < 24; $h++)
                    @php
                    $h12=$h % 12; if ($h12===0) $h12=12;
                    $ampm=$h < 12 ? 'AM' : 'PM' ;
                    $label=$h12 . ' ' . $ampm;
                    @endphp
                    <option value="{{ $h }}">{{ $label }}</option>
                  @endfor
                </select>
              </div>
              <div class="rider-info-field">
                <label class="form-check-label" for="roFUnderMin" style="display:flex;align-items:center;gap:8px;cursor:pointer">
                  <input type="checkbox" id="roFUnderMin" name="under_min" value="1" class="form-check-input" style="width:16px;height:16px;margin:0">
                  Shift less than {{ (int) ($minHoursPerDay ?? 11) }}h
                </label>
              </div>
            </div>
          </div>
        </div>
      </div>

      <div class="rider-info-group">
        <div class="card riders-filter-card">
          <div class="card-header">
            <div class="rider-htt"><b>Roster day</b></div>
          </div>
          <div class="card-body">
            <div class="rider-info-fields">
              <div class="rider-info-field">
                <label for="roFAssign">Assignment (focus day)</label>
                <select id="roFAssign" name="assignment" class="form-control form-select">
                  <option value="">All</option>
                  <option value="shift">On shift</option>
                  <option value="3:00 PM">3 PM</option>
                  <option value="2:00 PM">2 PM</option>
                  <option value="10:00 AM">10 AM</option>
                  <option value="6:00 PM">6 PM</option>
                  <option value="off">Week off</option>
                  <option value="other">Suspended / Other</option>
                  <option value="Suspended">Suspended</option>
                  <option value="Accident">Accident</option>
                  <option value="Absent">Absent</option>
                  <option value="Extra work">Extra work</option>
                  <option value="blank">Not marked</option>
                  <option value="under_min">Under minimum hours</option>
                </select>
              </div>
              <div class="rider-info-field">
                <label for="roFOffDay">Off day</label>
                <select id="roFOffDay" name="week_off_day" class="form-control form-select">
                  <option value="">All</option>
                  <option value="__none__">Not set</option>
                  @foreach(['Monday','Tuesday','Wednesday','Thursday','Friday','Saturday','Sunday'] as $day)
                    <option value="{{ $day }}">{{ $day }}</option>
                  @endforeach
                </select>
              </div>
              <div class="rider-info-field">
                <label for="roFBreak">Break time</label>
                <select id="roFBreak" name="break_time" class="form-control form-select">
                  <option value="">All</option>
                  <option value="__none__">Not set</option>
                  <option value="__any__">Has break</option>
                </select>
              </div>
            </div>
          </div>
        </div>
      </div>

      <div class="riders-filter-ft">
        <button type="button" class="rider-btn" id="roFilterReset">Reset</button>
        <button type="submit" class="rider-btn">Apply</button>
      </div>
    </form>
  </div>
</aside>

@can('riders_activities_view')
@include('rider_activities.partials.whatsapp_alerts_drawer', [
  'demoMode' => 'activities',
  'showWaModeTabs' => true,
  'projects' => $projects ?? collect(),
  'fleetSupervisors' => $fleetSupervisors ?? collect(),
])
@if(!empty($projectId))
<script>
  (function () {
    var el = document.getElementById('raWaProj');
    if (el) el.value = @json((string) $projectId);
  })();
</script>
@endif
@endcan
@else
  <div class="alert alert-danger">You do not have permission to view rider roster.</div>
@endcan
@endsection

@push('third_party_scripts')
@can('riders_attendance_view')
@php
  $lmuCanEdit = (bool) ($canEditManual ?? false);
  $lmuTodayUrl = route('rider.live_activities_manual_today', ['rider' => '__RIDER__']);
  $lmuSaveUrl = route('rider.live_activities_manual_save', ['rider' => '__RIDER__']);
  $lmuResetUrl = route('rider.live_activities_manual_reset', ['rider' => '__RIDER__']);
  $lmuSendEmailUrl = safe_route('rider.sendemail', ['id' => '__RIDER__'], 'riders/sendemail/__RIDER__');
  $lmuCanEmail = (bool) auth()->user()?->can('email_create');
  $lmuTimelineUrl = safe_route('rider.job_status', ['id' => '__RIDER__'], 'riders/job_status/__RIDER__');
  $lmuCanTimeline = (bool) auth()->user()?->can('riders_timeline_create');
@endphp
<script type="text/javascript">
  window.LMU_BOOT = {
    canEdit: @json($lmuCanEdit),
    canEmail: @json($lmuCanEmail),
    canTimeline: @json($lmuCanTimeline),
    todayUrl: @json($lmuTodayUrl),
    saveUrl: @json($lmuSaveUrl),
    resetUrl: @json($lmuResetUrl),
    sendEmailUrl: @json($lmuSendEmailUrl),
    timelineUrl: @json($lmuTimelineUrl),
  };
</script>
<script src="https://cdn.jsdelivr.net/npm/sweetalert2@11"></script>
<script src="{{ asset('js/live-activities-manual.js') }}?v={{ @filemtime(public_path('js/live-activities-manual.js')) ?: time() }}"></script>
<script src="{{ asset('js/roster-demo.js') }}?v={{ @filemtime(public_path('js/roster-demo.js')) ?: time() }}"></script>
@can('riders_activities_view')
@include('rider_activities.partials.demo_scripts')
@endcan
@endcan
@endpush