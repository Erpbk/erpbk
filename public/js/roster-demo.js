(function () {
  'use strict';

  var bootEl = document.getElementById('rosterBoot');
  if (!bootEl) return;
  var RO = {};
  try { RO = JSON.parse(bootEl.textContent || '{}'); } catch (e) { return; }

  var STATUS_TYPES = [
    ['Week off', 'off', '#d5dbdb'],
    ['Suspended', 'sus', '#d13212'],
    ['Accident', 'acc', '#a4161a'],
    ['Absent', 'abs', '#f43f5e'],
    ['Extra work', 'ext', '#ff9900']
  ];
  var TYPES = STATUS_TYPES.slice();
  var DAYS = ['Monday', 'Tuesday', 'Wednesday', 'Thursday', 'Friday', 'Saturday', 'Sunday'];
  var KEEP = ['Absent', 'Accident', 'Suspended'];

  var panel = document.getElementById('roPanel');
  var search = document.getElementById('roQuickSearch');
  var pop = document.getElementById('az-pop');
  var hc = document.getElementById('az-hc');
  var tst = document.getElementById('az-toast');
  var dlg = document.getElementById('az-dlg');
  if (!panel || !pop || !hc || !tst || !dlg) return;

  var view = RO.view_mode === 'ten_days' ? '10' : (RO.view_mode === 'month' ? 'm' : 'w');
  var pill = '';
  var q = '';
  var projOpen = false;
  var busy = false;
  var popState = null;

  function placeProjMenu(pj) {
    var btn = pj && pj.querySelector('.pjb');
    var menu = pj && pj.querySelector('.pjm');
    if (!btn || !menu) return;
    var r = btn.getBoundingClientRect();
    var w = Math.max(220, r.width);
    var left = Math.min(r.left, Math.max(8, window.innerWidth - w - 8));
    var top = r.bottom + 4;
    if (top + 200 > window.innerHeight - 8) {
      top = Math.max(8, r.top - Math.min(280, menu.scrollHeight || 200) - 4);
    }
    menu.style.top = top + 'px';
    menu.style.left = left + 'px';
    menu.style.minWidth = w + 'px';
  }
  var filters = {
    fleet: '',
    favourite: false,
    assignment: '',
    off_day: '',
    break_time: '',
    rider_id: '',
    date_from: '',
    date_to: '',
    hour: '',
    under_min: false
  };

  function emptyFilters() {
    return {
      fleet: '',
      favourite: false,
      assignment: '',
      off_day: '',
      break_time: '',
      rider_id: '',
      date_from: '',
      date_to: '',
      hour: '',
      under_min: false
    };
  }

  function esc(s) {
    return String(s == null ? '' : s).replace(/[&<>"]/g, function (c) {
      return { '&': '&amp;', '<': '&lt;', '>': '&gt;', '"': '&quot;' }[c];
    });
  }
  function norm(s) { return String(s || '').toLowerCase().replace(/[^a-z0-9]/g, ''); }
  function ini(n) {
    return String(n || '').split(/\s+/).filter(Boolean).slice(0, 2).map(function (w) { return w[0]; }).join('').toUpperCase();
  }
  function parseYmd(s) {
    var p = String(s).split('-');
    return new Date(+p[0], +p[1] - 1, +p[2]);
  }
  function ymd(d) {
    return d.getFullYear() + '-' + ('0' + (d.getMonth() + 1)).slice(-2) + '-' + ('0' + d.getDate()).slice(-2);
  }
  function addDays(d, n) {
    var x = new Date(d.getTime());
    x.setDate(x.getDate() + n);
    return x;
  }
  function fmt(d, o) { return d.toLocaleDateString('en-US', o); }
  function isShift(v) { return /^\d{1,2}:\d{2}\s*(AM|PM)$/i.test(String(v || '').trim()); }
  function short(v) { return isShift(v) ? String(v).replace(':00', '') : v; }
  function cls(v) {
    for (var i = 0; i < STATUS_TYPES.length; i++) if (STATUS_TYPES[i][0] === v) return STATUS_TYPES[i][1];
    if (isShift(v)) return 'tshift';
    return 'tshift';
  }
  var SHIFT_COLORS = ['#2563eb', '#0891b2', '#7c3aed', '#db2777'];
  function shiftsOf(r, i) {
    var key = ymd(dateOf(i));
    return (r.shifts && r.shifts[key]) || null;
  }
  function hasMultiShifts(r, i) {
    var s = shiftsOf(r, i);
    return !!(s && s.count > 0);
  }
  function clock12(t, endDay) {
    if (endDay || String(t).indexOf('23:59') === 0) return '12 AM';
    var m = String(t || '').match(/^(\d{1,2}):(\d{2})/);
    if (!m) return t || '';
    var h = parseInt(m[1], 10), mi = parseInt(m[2], 10);
    var suf = h >= 12 ? 'PM' : 'AM';
    var h12 = h % 12; if (h12 === 0) h12 = 12;
    return mi === 0 ? (h12 + ' ' + suf) : (h12 + ':' + String(mi).padStart(2, '0') + ' ' + suf);
  }
  function clockShort(t, endDay) {
    if (endDay || String(t).indexOf('23:59') === 0) return '24';
    var m = String(t || '').match(/^(\d{1,2}):(\d{2})/);
    if (!m) return '';
    return String(parseInt(m[1], 10)).padStart(2, '0');
  }
  function multiCellHtml(s) {
    if (!s || !s.count) return '';
    var first = s.shifts[0];
    var line1 = clock12(first.start_time) + ' – ' + clock12(first.end_time, first.end_next_day);
    var under = !!s.under_min;
    var line2 = (under ? '⚠ ' : '') + s.count + ' shift' + (s.count === 1 ? '' : 's') + ' · ' + s.total_hours + 'h' +
      (under ? (' / ' + (s.min_hours || RO.min_hours_per_day || 11) + 'h') : '');
    return '<b>' + esc(line1) + '</b><span class="az-subline">' + esc(line2) + '</span>';
  }
  function underMinCount(i) {
    return activeRiders().filter(function (r) {
      var s = shiftsOf(r, i);
      return s && s.under_min;
    }).length;
  }
  function parseShiftParts(v) {
    var m = String(v || '').trim().match(/^(\d{1,2}):(\d{2})\s*(AM|PM)$/i);
    if (!m) return { hour: '', minute: '00', ampm: 'AM' };
    return { hour: String(parseInt(m[1], 10)), minute: m[2], ampm: m[3].toUpperCase() };
  }
  function formatShift(hour, minute, ampm) {
    var h = parseInt(hour, 10);
    var min = parseInt(minute, 10);
    if (!h || h < 1 || h > 12 || isNaN(min) || min < 0 || min > 59) return null;
    ampm = String(ampm || 'AM').toUpperCase() === 'PM' ? 'PM' : 'AM';
    return h + ':' + ('0' + min).slice(-2) + ' ' + ampm;
  }
  function toast(t, err) {
    tst.textContent = t;
    tst.classList.toggle('err', !!err);
    tst.classList.add('show');
    clearTimeout(tst._t);
    tst._t = setTimeout(function () { tst.classList.remove('show'); }, 2200);
  }
  function showDlg(msg) {
    dlg.querySelector('.bd').textContent = msg;
    dlg.classList.add('show');
  }

  var d0 = parseYmd(RO.range_start);
  var nDays = Math.round((parseYmd(RO.range_end) - d0) / 864e5) + 1;
  // Use the browser's local calendar day so the grid "today" column matches what the user sees.
  var today = new Date();
  today.setHours(0, 0, 0, 0);
  var ti = Math.round(
    (Date.UTC(today.getFullYear(), today.getMonth(), today.getDate()) -
      Date.UTC(d0.getFullYear(), d0.getMonth(), d0.getDate())) / 864e5
  );

  function dateOf(i) { return addDays(d0, i); }
  function weekStartIdx(i) {
    var d = dateOf(i);
    return i - d.getDay();
  }
  function monthStart(i) {
    var d = dateOf(i);
    return i - (d.getDate() - 1);
  }
  function weekNo(si) {
    var ref = new Date(2026, 10, 15);
    return 47 + Math.round((dateOf(si) - ref) / (7 * 864e5));
  }

  function dayIndex(d) {
    return Math.round(
      (Date.UTC(d.getFullYear(), d.getMonth(), d.getDate()) -
        Date.UTC(d0.getFullYear(), d0.getMonth(), d0.getDate())) / 864e5
    );
  }
  // Window anchor: boot date (from ?date=) so previous weeks stay open after reload; default = today.
  var anchor = RO.date ? parseYmd(RO.date) : new Date(today.getTime());
  anchor.setHours(0, 0, 0, 0);
  var ai = dayIndex(anchor);
  var start = Math.max(0, Math.min(nDays - 1, ai));
  if (view === 'm') start = monthStart(Math.max(0, Math.min(nDays - 1, ai)));

  function viewModeParam() {
    return view === '10' ? 'ten_days' : (view === 'm' ? 'month' : 'week');
  }
  function reloadAt(d) {
    var url = new URL(RO.urls.page, window.location.origin);
    if (RO.project_id) url.searchParams.set('project_id', String(RO.project_id));
    url.searchParams.set('date', ymd(d));
    url.searchParams.set('view_mode', viewModeParam());
    window.location.href = url.toString();
  }
  function syncUrl(d) {
    try {
      var url = new URL(window.location.href);
      if (RO.project_id) url.searchParams.set('project_id', String(RO.project_id));
      url.searchParams.set('date', ymd(d));
      url.searchParams.set('view_mode', viewModeParam());
      window.history.replaceState({}, '', url.toString());
    } catch (err) {}
  }
  function windowLen() {
    if (view === 'w') return 7;
    if (view === '10') return 10;
    return new Date(dateOf(Math.max(0, start)).getFullYear(), dateOf(Math.max(0, start)).getMonth() + 1, 0).getDate();
  }
  function rangeDays() {
    var len = windowLen();
    if (view === 'm') start = monthStart(start);
    var out = [];
    for (var k = 0; k < len; k++) {
      var x = start + k;
      if (x < 0 || x >= nDays) break;
      out.push(x);
    }
    return out;
  }
  function step(dir) {
    var ds = rangeDays();
    if (view === 'm') {
      if (dir < 0) {
        var prev = monthStart(Math.max(0, ds[0] - 1));
        if (ds[0] <= 0) return { reload: addDays(dateOf(0), -1) };
        return { start: prev };
      }
      var nx = ds[ds.length - 1] + 1;
      if (nx >= nDays) return { reload: addDays(dateOf(nDays - 1), 1) };
      return { start: nx };
    }
    var len = view === 'w' ? 7 : 10;
    var s = start + dir * len;
    if (s < 0) return { reload: addDays(d0, s) };
    if (s > nDays - len) return { reload: addDays(d0, s) };
    return { start: s };
  }
  function applyStep(dir) {
    var res = step(dir);
    if (res.reload) {
      reloadAt(res.reload);
      return;
    }
    start = res.start;
    syncUrl(dateOf(start));
    render();
  }
  function focusIdx(ds) {
    if (ds.indexOf(ti) > -1) return ti;
    for (var k = 0; k < ds.length; k++) if (ds[k] >= 0 && ds[k] < nDays) return ds[k];
    return 0;
  }
  function riderById(id) {
    id = +id;
    for (var i = 0; i < RO.riders.length; i++) if (+RO.riders[i].id === id) return RO.riders[i];
    return null;
  }
  function val(r, i) {
    var key = ymd(dateOf(i));
    var v = r.cells && r.cells[key];
    return v == null || v === '' ? '' : v;
  }
  function ordersOf(r, i) {
    var key = ymd(dateOf(i));
    return (r.orders && r.orders[key]) || '';
  }
  function activeRiders() { return RO.riders.slice(); }
  function maxOff() { return Math.ceil(activeRiders().length / 7); }
  function woCount(day, exceptId) {
    if (!day) return 0;
    return activeRiders().filter(function (r) {
      return r.week_off_day === day && +r.id !== +exceptId;
    }).length;
  }
  function sumCell(i) {
    var act = activeRiders();
    var c = act.filter(function (r) {
      return hasMultiShifts(r, i) || isShift(val(r, i));
    }).length;
    var under = underMinCount(i);
    return '<span class="' + (c === 0 ? 'bad' : '') + '">' + (c === 0 ? '⚠ ' : '') + c + ' of ' + act.length + '</span>' +
      (under > 0 ? '<div class="az-under-h">⚠ ' + under + ' under ' + (RO.min_hours_per_day || 11) + 'h</div>' : '');
  }
  function activeFilterCount() {
    var n = 0;
    if (filters.fleet) n++;
    if (filters.favourite) n++;
    if (filters.assignment || pill) n++;
    if (filters.off_day) n++;
    if (filters.break_time) n++;
    if (filters.rider_id) n++;
    if (filters.date_from || filters.date_to) n++;
    if (filters.hour !== '' && filters.hour != null) n++;
    if (filters.under_min) n++;
    return n;
  }

  function startHour24FromClock(t) {
    var m = String(t || '').match(/^(\d{1,2}):(\d{2})/);
    if (!m) return null;
    return parseInt(m[1], 10);
  }
  function startHour24FromLabel(v) {
    var m = String(v || '').trim().match(/^(\d{1,2}):(\d{2})\s*(AM|PM)$/i);
    if (!m) return null;
    var h = parseInt(m[1], 10) % 12;
    if (String(m[3]).toUpperCase() === 'PM') h += 12;
    return h;
  }
  function dayInDateFilter(i) {
    var d = dateOf(i);
    d.setHours(0, 0, 0, 0);
    if (filters.date_from) {
      var from = parseYmd(filters.date_from);
      from.setHours(0, 0, 0, 0);
      if (d < from) return false;
    }
    if (filters.date_to) {
      var to = parseYmd(filters.date_to);
      to.setHours(0, 0, 0, 0);
      if (d > to) return false;
    }
    return true;
  }
  function filterScanDays(fd) {
    if (filters.date_from || filters.date_to) {
      var out = [];
      for (var i = 0; i < nDays; i++) {
        if (dayInDateFilter(i)) out.push(i);
      }
      return out;
    }
    return [fd];
  }
  function riderHasHourOnDay(r, i, hour) {
    var multi = shiftsOf(r, i);
    if (multi && multi.shifts && multi.shifts.length) {
      for (var s = 0; s < multi.shifts.length; s++) {
        if (startHour24FromClock(multi.shifts[s].start_time) === hour) return true;
      }
    }
    var v = val(r, i) || '';
    if (isShift(v) && startHour24FromLabel(v) === hour) return true;
    return false;
  }
  function riderHasUnderMinOnDay(r, i) {
    var multi = shiftsOf(r, i);
    if (multi && multi.under_min) return true;
    return false;
  }
  function riderHasAnyMarkOnDay(r, i) {
    if (hasMultiShifts(r, i)) return true;
    return !!(val(r, i) || '');
  }
  function updateFilterBadge() {
    var el = document.getElementById('roFilterCnt');
    if (!el) return;
    var n = activeFilterCount();
    el.textContent = String(n);
    el.hidden = n < 1;
  }
  function matchAssignment(v, key, r, fd) {
    if (!key) return true;
    if (key === 'under_min') {
      var s = shiftsOf(r, fd);
      return !!(s && s.under_min);
    }
    if (key === 'shift') return hasMultiShifts(r, fd) || isShift(v);
    if (key === 'off') return v === 'Week off';
    if (key === 'blank') return !v && !hasMultiShifts(r, fd);
    if (key === 'other') return !!(v && !isShift(v) && v !== 'Week off' && !hasMultiShifts(r, fd));
    return v === key;
  }
  function destroyRiderSelect2() {
    var $ = window.jQuery;
    var sel = document.getElementById('roFRider');
    if (!$ || !$.fn || !$.fn.select2 || !sel) return;
    var $el = $(sel);
    if ($el.hasClass('select2-hidden-accessible')) {
      try { $el.select2('destroy'); } catch (e) {}
    }
    $el.next('.select2-container').remove();
  }

  function initRiderSelect2() {
    var $ = window.jQuery;
    var sel = document.getElementById('roFRider');
    var drawer = document.getElementById('roFilterSidebar');
    if (!$ || !$.fn || !$.fn.select2 || !sel) return;
    destroyRiderSelect2();
    $(sel).select2({
      width: '100%',
      allowClear: true,
      placeholder: 'All riders',
      dropdownParent: $(drawer || document.body),
      minimumResultsForSearch: 0
    });
  }

  function fillRiderOptions() {
    var sel = document.getElementById('roFRider');
    if (!sel) return;
    var cur = filters.rider_id || sel.value || '';
    destroyRiderSelect2();
    var opts = ['<option value="">All riders</option>'];
    (RO.riders || []).slice().sort(function (a, b) {
      return String(a.name || '').localeCompare(String(b.name || ''));
    }).forEach(function (r) {
      var label = String(r.name || 'Rider') + (r.rider_id ? (' · ' + r.rider_id) : '');
      opts.push('<option value="' + esc(String(r.id)) + '">' + esc(label) + '</option>');
    });
    sel.innerHTML = opts.join('');
    if (cur) sel.value = String(cur);
    initRiderSelect2();
  }

  function riderMatchesFilters(r, fd) {
    if (filters.rider_id && String(r.id) !== String(filters.rider_id)) return false;
    if (q && !(norm(r.name).indexOf(norm(q)) > -1 || norm(r.rider_id).indexOf(norm(q)) > -1)) return false;
    if (filters.favourite && !r.favourite) return false;
    if (filters.fleet && String(r.fleet_supervisor || '') !== filters.fleet) return false;
    if (filters.off_day === '__none__' && r.week_off_day) return false;
    if (filters.off_day && filters.off_day !== '__none__' && r.week_off_day !== filters.off_day) return false;
    if (filters.break_time === '__none__' && r.break_time) return false;
    if (filters.break_time === '__any__' && !r.break_time) return false;
    if (filters.break_time && filters.break_time !== '__none__' && filters.break_time !== '__any__' && r.break_time !== filters.break_time) return false;
    var assignKey = filters.assignment || pill;
    var v = val(r, fd) || '';
    if (!matchAssignment(v, assignKey, r, fd)) return false;

    var scan = filterScanDays(fd);
    if ((filters.date_from || filters.date_to) && scan.length === 0) return false;
    if (filters.date_from || filters.date_to) {
      var anyInRange = false;
      for (var di = 0; di < scan.length; di++) {
        if (riderHasAnyMarkOnDay(r, scan[di])) { anyInRange = true; break; }
      }
      // If only date range is set (no hour/under_min), keep riders with any mark in range;
      // if range is set with other filters, still require at least one day in range for hour/under checks.
      if (!filters.under_min && (filters.hour === '' || filters.hour == null) && !anyInRange) return false;
    }

    if (filters.hour !== '' && filters.hour != null) {
      var hour = parseInt(filters.hour, 10);
      var hourOk = false;
      for (var hi = 0; hi < scan.length; hi++) {
        if (riderHasHourOnDay(r, scan[hi], hour)) { hourOk = true; break; }
      }
      if (!hourOk) return false;
    }

    if (filters.under_min) {
      var underOk = false;
      for (var ui = 0; ui < scan.length; ui++) {
        if (riderHasUnderMinOnDay(r, scan[ui])) { underOk = true; break; }
      }
      if (!underOk) return false;
    }

    return true;
  }
  function fillBreakOptions() {
    var sel = document.getElementById('roFBreak');
    if (!sel) return;
    var cur = sel.value || filters.break_time || '';
    var seen = {};
    var opts = ['<option value="">All</option>', '<option value="__none__">Not set</option>', '<option value="__any__">Has break</option>'];
    (RO.riders || []).forEach(function (r) {
      var b = String(r.break_time || '').trim();
      if (!b || seen[b]) return;
      seen[b] = true;
      opts.push('<option value="' + esc(b) + '">' + esc(b) + '</option>');
    });
    sel.innerHTML = opts.join('');
    if (cur) sel.value = cur;
  }
  function syncFilterForm() {
    var fleet = document.getElementById('roFFleet');
    var fav = document.getElementById('roFFav');
    var assign = document.getElementById('roFAssign');
    var off = document.getElementById('roFOffDay');
    var brk = document.getElementById('roFBreak');
    var from = document.getElementById('roFDateFrom');
    var to = document.getElementById('roFDateTo');
    var hour = document.getElementById('roFHour');
    var under = document.getElementById('roFUnderMin');
    if (fleet) fleet.value = filters.fleet || '';
    if (fav) fav.checked = !!filters.favourite;
    if (assign) assign.value = filters.assignment || pill || '';
    if (off) off.value = filters.off_day || '';
    fillBreakOptions();
    if (brk) brk.value = filters.break_time || '';
    fillRiderOptions();
    if (from) from.value = filters.date_from || '';
    if (to) to.value = filters.date_to || '';
    if (hour) hour.value = (filters.hour === 0 || filters.hour === '0') ? '0' : (filters.hour !== '' && filters.hour != null ? String(filters.hour) : '');
    if (under) under.checked = !!filters.under_min;
  }
  function readFilterForm() {
    var $ = window.jQuery;
    var fleet = document.getElementById('roFFleet');
    var fav = document.getElementById('roFFav');
    var assign = document.getElementById('roFAssign');
    var off = document.getElementById('roFOffDay');
    var brk = document.getElementById('roFBreak');
    var rider = document.getElementById('roFRider');
    var from = document.getElementById('roFDateFrom');
    var to = document.getElementById('roFDateTo');
    var hour = document.getElementById('roFHour');
    var under = document.getElementById('roFUnderMin');
    filters.fleet = fleet ? (fleet.value || '') : '';
    filters.favourite = !!(fav && fav.checked);
    filters.assignment = assign ? (assign.value || '') : '';
    filters.off_day = off ? (off.value || '') : '';
    filters.break_time = brk ? (brk.value || '') : '';
    if (rider && $ && $(rider).hasClass('select2-hidden-accessible')) {
      filters.rider_id = String($(rider).val() || '');
    } else {
      filters.rider_id = rider ? String(rider.value || '') : '';
    }
    filters.date_from = from ? (from.value || '') : '';
    filters.date_to = to ? (to.value || '') : '';
    filters.hour = hour && hour.value !== '' ? hour.value : '';
    filters.under_min = !!(under && under.checked);
    // Keep banner pills in sync for the shared assignment buckets.
    if (filters.assignment === 'shift' || filters.assignment === 'off' || filters.assignment === 'other' || filters.assignment === 'blank' || filters.assignment === '') {
      pill = filters.assignment;
    } else {
      pill = '';
    }
  }
  function openFilterSidebar() {
    var ov = document.getElementById('roFilterOv');
    var drawer = document.getElementById('roFilterSidebar');
    syncFilterForm();
    ov && ov.classList.add('show');
    drawer && drawer.classList.add('open');
  }
  function closeFilterSidebar() {
    var ov = document.getElementById('roFilterOv');
    var drawer = document.getElementById('roFilterSidebar');
    ov && ov.classList.remove('show');
    drawer && drawer.classList.remove('open');
  }

  function post(url, body) {
    return fetch(url, {
      method: 'POST',
      credentials: 'include',
      headers: {
        'Content-Type': 'application/json',
        'Accept': 'application/json',
        'X-CSRF-TOKEN': RO.csrf,
        'X-Requested-With': 'XMLHttpRequest'
      },
      body: JSON.stringify(body)
    }).then(function (res) {
      return res.json().then(function (j) {
        if (!res.ok) throw new Error((j && j.message) || 'Request failed');
        return j;
      });
    });
  }

  function applyCells(rider, cells) {
    if (!cells) return;
    rider.cells = rider.cells || {};
    Object.keys(cells).forEach(function (k) {
      if (cells[k] == null || cells[k] === '') delete rider.cells[k];
      else rider.cells[k] = cells[k];
    });
  }

  function render() {
    var days = rangeDays();
    var a = dateOf(days[0] || 0);
    var b = dateOf(days[days.length - 1] || 0);
    var fd = focusIdx(days);
    var MX = maxOff();
    var online = Math.max(0, activeRiders().length - MX);

    function cnt(fn) {
      return RO.riders.filter(function (r) { return fn(val(r, fd) || '', r); }).length;
    }
    var P = [
      ['', RO.riders.length, 'Total Riders'],
      ['shift', cnt(function (v, r) { return hasMultiShifts(r, fd) || isShift(v); }), 'On Shift'],
      ['off', cnt(function (v) { return v === 'Week off'; }), 'Week Off'],
      ['other', cnt(function (v, r) { return v && !isShift(v) && v !== 'Week off' && !hasMultiShifts(r, fd); }), 'Suspended / Other'],
      ['blank', cnt(function (v, r) { return !v && !hasMultiShifts(r, fd); }), 'Not Marked']
    ];
    var fdl = dateOf(fd).toLocaleDateString('en-GB', { weekday: 'short', day: '2-digit', month: 'short' });
    var projName = RO.project_name || 'Roster';
    var mod = { '': 'is-warning', shift: 'is-success', off: 'is-warning', other: 'is-danger', blank: '' };

    var html = '';
    html += '<div class="nb-wave-stack">' +
      '<div class="nb-wave-banner" id="roStatsBanner" aria-label="Roster stats">' +
      '<div class="nb-wave-banner__brand">' +
      '<div class="nb-wave-banner__ico" aria-hidden="true"><i class="ti ti-calendar-stats"></i></div>' +
      '<div>' +
      '<h2 class="nb-wave-banner__title">' + esc(projName) + ' Roster</h2>' +
      '<p class="nb-wave-banner__sub">Shift roster for project riders · ' +
      dateOf(fd).toLocaleDateString('en-GB', { month: 'long', year: 'numeric' }) +
      ' · counts for ' + fdl + '</p>' +
      '</div></div>' +
      '<div class="nb-wave-banner__stats">' +
      P.map(function (x) {
        return '<a class="nb-wave-banner__stat ro-pf ' + (mod[x[0]] || '') + (pill === x[0] ? ' is-on' : '') +
          '" href="#" data-f="' + x[0] + '" title="' + esc(x[2]) + '">' +
          '<div class="nb-wave-banner__stat-value">' + x[1].toLocaleString('en-US') + '</div>' +
          '<div class="nb-wave-banner__stat-label">' + esc(x[2]) + '</div></a>';
      }).join('') +
      '</div></div>';

    var todayLbl = fmt(today, { weekday: 'short', month: 'short', day: 'numeric', year: 'numeric' });
    var rangeLbl = view === 'm'
      ? (fmt(a, { month: 'short', year: 'numeric' }))
      : (fmt(a, { day: 'numeric', month: 'short' }) + ' – ' + fmt(b, { day: 'numeric', month: 'short' }));
    var lbl = 'Today · ' + todayLbl + (view === 'm' ? '' : (' · ' + rangeLbl));
    var statusLegend = STATUS_TYPES.filter(function (t) {
      return t[0] !== 'Week off';
    });

    html += '<section class="sheet ro-sheet">' +
      '<div class="ro-tools ro-tools--one">' +
      '<div class="ro-pj' + (projOpen ? ' open' : '') + '">' +
      '<button type="button" class="pjb"><svg width="13" height="13" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2" stroke-linecap="round"><path d="M3 21h18M5 21V7l7-4 7 4v14M9 21v-5h6v5"/></svg>' +
      esc(projName) +
      ' <svg width="10" height="10" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="3"><path d="m6 9 6 6 6-6"/></svg></button>' +
      '<div class="pjm"><div class="pjh">Projects</div>' +
      (RO.projects || []).map(function (p) {
        var selected = +p.id === +RO.project_id;
        var row = '<div class="pjrow' + (selected ? ' on' : '') + '">' +
          '<a class="pji" href="#" data-p="' + p.id + '">' + esc(p.name) +
          ' <small>' + (p.has_roster ? 'roster' : 'no roster') + '</small></a>';
        if (RO.can_import && RO.urls && RO.urls.advancedImport) {
          var adv = String(RO.urls.advancedImport).split('#')[0];
          // Always rebuild query so the clicked project is the one preselected on the import page.
          try {
            var advUrl = new URL(adv, window.location.origin);
            advUrl.searchParams.set('project_id', String(p.id));
            adv = advUrl.pathname + advUrl.search;
          } catch (err) {
            adv = adv.replace(/([?&])project_id=[^&]*/g, '').replace(/\?&/, '?').replace(/[?&]$/, '');
            adv += (adv.indexOf('?') > -1 ? '&' : '?') + 'project_id=' + encodeURIComponent(p.id);
          }
          row += '<a class="mimp" href="' + esc(adv) + '" data-import-p="' + p.id + '" title="Import roster for ' + esc(p.name) + '">' +
            '<i class="ti ti-upload"></i> Import</a>';
        }
        return row + '</div>';
      }).join('') +
      '</div></div>' +
      '<span class="ro-lim" title="Max riders off on any one day = active riders ÷ 7, rounded up">Max off/day: <b>' + MX + '</b> · Online: <b>' + online + '</b></span>' +
      '<div class="seg ro-seg" role="tablist" aria-label="Date window">' +
      [['w', '1 Week'], ['10', '10 Days'], ['m', 'Full Month']].map(function (x) {
        return '<button type="button" data-v="' + x[0] + '"' + (view === x[0] ? ' class="on"' : '') + '>' + x[1] + '</button>';
      }).join('') +
      '</div>' +
      '<div class="legend ro-lg" aria-label="Status legend">' +
      statusLegend.map(function (t) {
        return '<span title="' + esc(t[0]) + '"><i style="border-color:' + t[2] + ';background:' +
          (t[1] === 'sus' || t[1] === 'acc' || t[1] === 'abs' ? t[2] : '#fff') +
          '"></i>' + esc(t[0]) + '</span>';
      }).join('') +
      '<span title="Blank"><i style="background:#fff;border:1px dashed #C3CAD8"></i>Blank</span>' +
      '</div>' +
      '<div class="range ro-rg" aria-label="Date window navigation">' +
      '<button type="button" class="nav prev pv" title="Previous">' +
      '<svg width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.4"><path d="m15 18-6-6 6-6"/></svg></button>' +
      '<button type="button" class="pill go" title="Go to today">' + esc(lbl) + '</button>' +
      '<button type="button" class="nav next nx" title="Next">' +
      '<svg width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.4"><path d="m9 18 6-6-6-6"/></svg></button>' +
      '<button type="button" class="nav month pm" title="Previous month">' +
      '<svg width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2"><path d="m11 17-5-5 5-5"/><path d="m18 17-5-5 5-5"/></svg></button>' +
      '<button type="button" class="nav month nm" title="Next month">' +
      '<svg width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2"><path d="m13 17 5-5-5-5"/><path d="m6 17 5-5-5-5"/></svg></button>' +
      '</div></div>';

    if (!RO.project_id) {
      html += '<div class="ro-empty">Select a project to view its roster.</div></section></div>';
      panel.innerHTML = html;
      if (window.NbWaveBanner && typeof window.NbWaveBanner.refresh === 'function') {
        window.NbWaveBanner.refresh(panel);
      }
      return;
    }

    if (!RO.has_roster_data && RO.riders.length === 0) {
      html += '<div class="ro-empty">No roster uploaded for ' + esc(projName) + ' yet. Use Projects → Import, or assign shifts once riders exist on this project.</div></section></div>';
      panel.innerHTML = html;
      if (window.NbWaveBanner && typeof window.NbWaveBanner.refresh === 'function') {
        window.NbWaveBanner.refresh(panel);
      }
      return;
    }

    html += '<div class="az-grid"><table style="min-width:' + (452 + days.length * (view === 'm' ? 76 : 78)) + 'px">' +
      '<colgroup><col class="c0"><col class="cst">' + days.map(function () { return '<col>'; }).join('') + '</colgroup>' +
      '<thead><tr><th class="c0">Rider</th><th class="cst">Status</th>';
    days.forEach(function (i) {
      var d = dateOf(i), w = d.getDay();
      var isToday = i === ti;
      html += '<th class="dh' + (i < ti ? ' past' : '') + (isToday ? ' today' : '') + (w === 0 || w === 6 ? ' we' : '') +
        '" title="' + (isToday ? 'Today · ' : '') + fmt(d, { weekday: 'long', month: 'long', day: 'numeric', year: 'numeric' }) + '">' +
        '<small>' + fmt(d, { weekday: 'short' }) + ',</small> <span class="mo">' + fmt(d, { month: 'short' }) +
        '</span> <span class="dn">' + d.getDate() + '</span>' +
        '</th>';
    });
    html += '</tr></thead><tbody>';
    html += '<tr class="az-sum"><th title="Riders on shift out of Active riders">› Work blocks rostered</th><td></td>';
    days.forEach(function (i) { html += '<td class="sumc" data-i="' + i + '">' + sumCell(i) + '</td>'; });
    html += '</tr>';

    var rs = RO.riders.filter(function (r) { return riderMatchesFilters(r, fd); });
    rs.sort(function (x, y) { return (y.favourite ? 1 : 0) - (x.favourite ? 1 : 0); });

    rs.forEach(function (r) {
      var initials = esc(ini(r.name) || 'R');
      var avInner = '<span class="az-av-ini">' + initials + '</span>' +
        (r.photo
          ? '<img src="' + esc(r.photo) + '" alt="" loading="lazy" data-rider-photo="' + r.id + '">'
          : '');
      html += '<tr data-id="' + r.id + '"><td class="c0"><div class="az-who">' +
        '<button class="az-star' + (r.favourite ? ' on' : '') + '" type="button" title="Favourite">★</button>' +
        (r.profile_url
          ? '<a class="az-av" href="' + esc(r.profile_url) + '" data-ini="' + initials + '">' + avInner + '</a>'
          : '<span class="az-av" data-ini="' + initials + '">' + avInner + '</span>') +
        '<div class="az-inf"><div class="az-nm">' +
        (r.profile_url ? '<a href="' + esc(r.profile_url) + '" class="hn">' + esc(r.name) + '</a>' : '<span class="n hn">' + esc(r.name) + '</span>') +
        '</div><div class="az-id">' + esc(r.rider_id) + '</div>' +
        '<div class="az-off">Off day: <select class="az-wo' + (r.week_off_day && woCount(r.week_off_day) > MX ? ' over' : '') +
        '" title="' + (r.week_off_day ? (woCount(r.week_off_day) + ' of ' + MX + ' riders off on ' + r.week_off_day) : '') + '">' +
        '<option value="">—</option>' +
        DAYS.map(function (x) { return '<option' + (r.week_off_day === x ? ' selected' : '') + '>' + x + '</option>'; }).join('') +
        '</select></div></div></div></td>' +
        '<td class="stc"><span class="az-st on">' + esc(r.status_label || 'Active') + '</span></td>';

      days.forEach(function (i) {
        var v = val(r, i);
        var past = i < ti;
        var o = ordersOf(r, i);
        var multi = shiftsOf(r, i);
        if (multi && multi.count > 0) {
          html += '<td class="day' + (past ? ' past' : '') + (i === ti ? ' tdy' : '') + '">' +
            '<span class="az-blk tshift' + (multi.under_min ? ' under-min' : '') + '" data-i="' + i + '" data-multi="1">' +
            multiCellHtml(multi) +
            (o ? '<span class="az-ord">📦 ' + o + ' orders</span>' : '') +
            '</span></td>';
          return;
        }
        if (!v) {
          html += '<td class="day' + (past ? ' past' : '') + (i === ti ? ' tdy' : '') + '">' +
            '<span class="az-empty" data-i="' + i + '">' +
            '<span class="az-blank">+</span>' +
            (o ? '<span class="az-ord e">📦 ' + o + ' orders</span>' : '') +
            '</span></td>';
          return;
        }
        html += '<td class="day' + (past ? ' past' : '') + (i === ti ? ' tdy' : '') + '">' +
          '<span class="az-blk ' + cls(v) + '" data-i="' + i + '">' +
          '<b>' + esc(isShift(v) ? short(v) : v) + '</b>' +
          (v === 'Week off' ? '<span class="az-subline">Unavailable</span>' : '') +
          (o ? '<span class="az-ord">📦 ' + o + ' orders</span>' : '') +
          '</span></td>';
      });
      html += '</tr>';
    });

    if (!rs.length) {
      html += '<tr><td colspan="' + (days.length + 2) + '" class="ro-empty">' +
        (RO.has_roster_data || RO.riders.length ? 'No associates match' : ('No roster uploaded for ' + esc(projName) + ' yet')) +
        '</td></tr>';
    }
    html += '</tbody></table></div></section></div>';
    panel.innerHTML = html;
    if (window.NbWaveBanner && typeof window.NbWaveBanner.refresh === 'function') {
      window.NbWaveBanner.refresh(panel);
    }
    bindAvatarFallbacks(panel);
    updateFilterBadge();
    if (projOpen) {
      var pjOpenEl = panel.querySelector('.ro-pj.open');
      if (pjOpenEl) placeProjMenu(pjOpenEl);
    }
  }

  function clearRiderPhoto(riderId) {
    var r = riderById(riderId);
    if (r) r.photo = null;
  }
  function bindAvatarFallbacks(root) {
    if (!root) return;
    root.querySelectorAll('.az-av img[data-rider-photo]').forEach(function (img) {
      var apply = function () {
        var av = img.closest('.az-av');
        clearRiderPhoto(img.getAttribute('data-rider-photo'));
        if (av) av.classList.remove('has-img');
        img.remove();
      };
      img.addEventListener('error', apply, { once: true });
      img.addEventListener('load', function () {
        var av = img.closest('.az-av');
        if (av) av.classList.add('has-img');
      }, { once: true });
      if (img.complete && img.naturalWidth === 0) apply();
    });
  }

  function hourOptions(selectedMin, endMode) {
    var opts = [];
    for (var h = 0; h < 24; h++) {
      var label = clock12(String(h).padStart(2, '0') + ':00:00');
      var val = String(h).padStart(2, '0') + ':00';
      opts.push('<option value="' + val + '"' + (selectedMin === h * 60 ? ' selected' : '') + '>' + label + '</option>');
    }
    if (endMode) {
      opts.push('<option value="24:00"' + (selectedMin === 24 * 60 ? ' selected' : '') + '>12 AM (end)</option>');
    }
    return opts.join('');
  }
  function minutesOfTime(t) {
    if (t === '24:00' || t === '24:00:00' || String(t).indexOf('23:59') === 0) return 24 * 60;
    var m = String(t || '').match(/^(\d{1,2}):(\d{2})/);
    return m ? (parseInt(m[1], 10) * 60 + parseInt(m[2], 10)) : 0;
  }
  function buildMultiRows(shifts) {
    var max = RO.max_shifts_per_day || 4;
    var rows = (shifts && shifts.length) ? shifts.slice() : [{ start_time: '09:00:00', end_time: '13:00:00', zone: '' }];
    return '<div class="az-ms-list">' + rows.map(function (s, idx) {
      var color = SHIFT_COLORS[idx % SHIFT_COLORS.length];
      return '<div class="az-ms-row" data-idx="' + idx + '">' +
        '<div class="az-ms-badge" style="background:' + color + '">' + (idx + 1) + '</div>' +
        '<div class="az-ms-fields">' +
        '<div class="az-ms-times">' +
        '<select class="az-ms-start" aria-label="Start">' + hourOptions(minutesOfTime(s.start_time), false) + '</select>' +
        '<span class="az-ms-dash">–</span>' +
        '<select class="az-ms-end" aria-label="End">' + hourOptions(minutesOfTime(s.end_time), true) + '</select>' +
        '<button type="button" class="az-ms-rm" title="Remove" aria-label="Remove shift"><i class="ti ti-x"></i></button>' +
        '</div>' +
        '<input type="text" class="az-ms-zone" placeholder="Zone (optional)" value="' + esc(s.zone || '') + '">' +
        '</div></div>';
    }).join('') + '</div>' +
      '<button type="button" class="az-ms-add"' + (rows.length >= max ? ' disabled' : '') + '>' +
      '<i class="ti ti-plus"></i> Add shift' +
      (rows.length >= max ? ' <span class="az-ms-max">(max ' + max + ')</span>' : '') + '</button>' +
      '<div class="az-ms-sum"></div>' +
      '<button type="button" class="az-ms-save"><i class="ti ti-device-floppy"></i> Save shifts</button>';
  }
  function refreshMultiSummary() {
    if (!pop || !popState || popState.mode !== 'multi') return;
    var rows = [...pop.querySelectorAll('.az-ms-row')];
    var total = 0;
    var ok = true;
    var prevEnd = null;
    rows.forEach(function (row, i) {
      var start = minutesOfTime(row.querySelector('.az-ms-start').value);
      var end = minutesOfTime(row.querySelector('.az-ms-end').value);
      if (end <= start) ok = false;
      if (prevEnd !== null && start < prevEnd) ok = false;
      total += Math.max(0, end - start) / 60;
      prevEnd = end;
    });
    var sum = pop.querySelector('.az-ms-sum');
    if (sum) sum.textContent = rows.length + ' shift' + (rows.length === 1 ? '' : 's') + ' · ' + Math.round(total * 100) / 100 + 'h' + (ok ? '' : ' · invalid');
    var save = pop.querySelector('.az-ms-save');
    if (save) save.disabled = !ok || rows.length < 1;
  }
  function openPop(el, r, i) {
    var v = val(r, i);
    var d = dateOf(i);
    var station = RO.station || '';
    var multi = shiftsOf(r, i);
    var mode = (multi && multi.count > 0) ? 'multi' : 'single';
    var eyebrow = 'ADD WORK BLOCK';
    var title = r.name;
    var sub = fmt(d, { weekday: 'short', month: 'short', day: 'numeric' }) + (station ? (' · ' + station) : '');
    var ico = 'ti-calendar-plus';
    if (v || (multi && multi.count)) {
      if (mode === 'multi' || isShift(v)) {
        eyebrow = 'WORK BLOCK';
        ico = 'ti-calendar-time';
        sub = (station ? (station + ' · ') : '') + fmt(d, { weekday: 'short', month: 'short', day: 'numeric' });
      } else {
        eyebrow = 'STATUS';
        title = v;
        ico = 'ti-flag';
        sub = fmt(d, { weekday: 'short', month: 'short', day: 'numeric' });
      }
    }
    var head =
      '<div class="nb-wave-banner__brand">' +
      '<div class="nb-wave-banner__ico" aria-hidden="true"><i class="ti ' + ico + '"></i></div>' +
      '<div>' +
      '<div class="nb-wave-banner__kicker">' + esc(eyebrow) + '</div>' +
      '<h2 class="nb-wave-banner__title">' + esc(title) + '</h2>' +
      '<p class="nb-wave-banner__sub">' + esc(sub) + '</p>' +
      '</div></div>';

    var parts = isShift(v) ? parseShiftParts(v) : { hour: '', minute: '00', ampm: 'AM' };
    var minuteOpts = ['00', '15', '30', '45'];
    if (parts.minute && minuteOpts.indexOf(parts.minute) < 0) minuteOpts = [parts.minute].concat(minuteOpts);

    var singleBlock = '<div class="az-time az-sec" id="azSingleBlock">' +
      '<div class="az-sec-ttl">Shift time</div>' +
      '<div class="az-time-row">' +
      '<input type="number" class="az-time-h" min="1" max="12" step="1" inputmode="numeric" placeholder="Hr" value="' + esc(parts.hour) + '" aria-label="Hour">' +
      '<span class="az-time-sep">:</span>' +
      '<select class="az-time-m" aria-label="Minutes">' +
      minuteOpts.map(function (m) {
        return '<option value="' + m + '"' + (parts.minute === m ? ' selected' : '') + '>' + m + '</option>';
      }).join('') +
      '</select>' +
      '<div class="az-ampm" role="group" aria-label="AM or PM">' +
      '<button type="button" class="az-ampm-btn' + (parts.ampm === 'AM' ? ' on' : '') + '" data-ampm="AM">AM</button>' +
      '<button type="button" class="az-ampm-btn' + (parts.ampm === 'PM' ? ' on' : '') + '" data-ampm="PM">PM</button>' +
      '</div>' +
      '</div>' +
      '<button type="button" class="az-time-add">Save shift time</button>' +
      '<div class="az-time-hint">Hour 1–12 · minutes · AM/PM</div>' +
      '</div>';

    var multiBlock = '<div class="az-multi az-sec" id="azMultiBlock" style="display:none">' +
      '<div class="az-sec-ttl">Shifts</div>' +
      buildMultiRows(multi && multi.shifts ? multi.shifts : []) +
      '</div>';

    pop.innerHTML = '<div class="hd nb-wave-banner nb-wave-modal az-pop-wave" id="azPopWave">' + head + '</div>' +
      '<div class="az-body">' +
      '<div class="az-mode" role="tablist" aria-label="Shift mode">' +
      '<button type="button" class="az-mode-btn' + (mode === 'single' ? ' on' : '') + '" data-mode="single"><i class="ti ti-clock"></i> Single</button>' +
      '<button type="button" class="az-mode-btn' + (mode === 'multi' ? ' on' : '') + '" data-mode="multi"><i class="ti ti-layers-linked"></i> Multiple</button>' +
      '</div>' +
      singleBlock + multiBlock +
      '<div class="az-sec az-status-sec">' +
      '<div class="az-sec-ttl">Status</div>' +
      '<div class="lst">' +
      STATUS_TYPES.map(function (t) {
        return '<button type="button" class="it' + (t[0] === v ? ' on' : '') + '" data-v="' + t[0] + '">' +
          '<i style="border-color:' + t[2] + ';background:' + (t[0] === v ? t[2] : 'transparent') + '"></i>' +
          '<span>' + t[0] + '</span></button>';
      }).join('') +
      '</div></div>' +
      '<div class="ft"><button type="button" class="un"' + ((v || (multi && multi.count)) ? '' : ' disabled') + '><i class="ti ti-trash"></i> Unassign work block</button></div>' +
      '</div>';
    popState = { r: r, i: i, ampm: parts.ampm || 'AM', mode: mode };
    pop.classList.add('show');
    if (window.NbWaveBanner && typeof window.NbWaveBanner.refresh === 'function') {
      window.NbWaveBanner.refresh(document.getElementById('azPopWave'));
    }
    setPopMode(mode);
    var bb = el.getBoundingClientRect();
    var left = Math.min(bb.left, innerWidth - 360);
    var top = bb.bottom + 8;
    if (top + 520 > innerHeight - 8) top = Math.max(8, bb.top - 520);
    pop.style.left = left + 'px';
    pop.style.top = top + 'px';
    var hourInput = pop.querySelector('.az-time-h');
    if (hourInput && mode === 'single') {
      setTimeout(function () { hourInput.focus(); hourInput.select && hourInput.select(); }, 0);
    }
    refreshMultiSummary();
  }
  function setPopMode(mode) {
    if (!popState) return;
    popState.mode = mode;
    pop.querySelectorAll('.az-mode-btn').forEach(function (b) {
      b.classList.toggle('on', b.getAttribute('data-mode') === mode);
    });
    var single = document.getElementById('azSingleBlock');
    var multi = document.getElementById('azMultiBlock');
    if (single) single.style.display = mode === 'single' ? '' : 'none';
    if (multi) multi.style.display = mode === 'multi' ? '' : 'none';
    refreshMultiSummary();
  }

  function setVal(v) {
    if (!popState || busy) return;
    var r = popState.r, i = popState.i;
    var existing = shiftsOf(r, i);
    if (existing && existing.count > 0) {
      if (!confirm('Remove ' + existing.count + ' shifts for this day?')) return;
    }
    pop.classList.remove('show');
    popState = null;
    busy = true;
    post(RO.urls.cell, {
      project_id: RO.project_id,
      rider_id: r.id,
      date: ymd(dateOf(i)),
      value: v,
      range_end: RO.range_end
    }).then(function (j) {
      applyCells(r, j.cells);
      if (j.shifts && j.shifts.date) {
        if (!r.shifts) r.shifts = {};
        r.shifts[j.shifts.date] = j.shifts.payload;
      } else if (existing) {
        if (!r.shifts) r.shifts = {};
        delete r.shifts[ymd(dateOf(i))];
      }
      if (j.settings) {
        r.week_off_day = j.settings.week_off_day;
        r.break_time = j.settings.break_time;
      }
      RO.has_roster_data = true;
      render();
      toast(j.toast || 'Saved');
    }).catch(function (err) {
      showDlg(err.message || 'Could not save');
      render();
    }).finally(function () { busy = false; });
  }

  function saveMultiShifts() {
    if (!popState || busy || !RO.urls.shifts) return;
    var r = popState.r, i = popState.i;
    var date = ymd(dateOf(i));
    var payload = [];
    pop.querySelectorAll('.az-ms-row').forEach(function (row) {
      var start = row.querySelector('.az-ms-start').value;
      var end = row.querySelector('.az-ms-end').value;
      payload.push({
        start_time: start.length === 5 ? start + ':00' : start,
        end_time: end === '24:00' ? '24:00' : (end.length === 5 ? end + ':00' : end),
        end_next_day: end === '24:00',
        zone: (row.querySelector('.az-ms-zone').value || '').trim() || null
      });
    });
    var url = String(RO.urls.shifts).replace('__RIDER__', r.id).replace('__DATE__', date);
    busy = true;
    fetch(url, {
      method: 'PUT',
      headers: {
        'Content-Type': 'application/json',
        'Accept': 'application/json',
        'X-CSRF-TOKEN': RO.csrf,
        'X-Requested-With': 'XMLHttpRequest'
      },
      body: JSON.stringify({ project_id: RO.project_id, shifts: payload })
    }).then(function (res) { return res.json().then(function (j) { if (!res.ok) throw new Error(j.message || 'Save failed'); return j; }); })
      .then(function (j) {
        applyCells(r, j.cells);
        if (!r.shifts) r.shifts = {};
        r.shifts[date] = j.shifts;
        RO.has_roster_data = true;
        pop.classList.remove('show');
        popState = null;
        render();
        toast(j.toast || 'Shifts saved');
      }).catch(function (err) {
        showDlg(err.message || 'Could not save shifts');
      }).finally(function () { busy = false; });
  }

  panel.addEventListener('click', function (e) {
    var t = e.target;
    var pf = t.closest('.ro-pf, .nb-wave-banner__stat');
    if (pf && panel.contains(pf)) {
      e.preventDefault();
      pill = pf.getAttribute('data-f') || '';
      filters.assignment = pill;
      var assignSel = document.getElementById('roFAssign');
      if (assignSel) assignSel.value = pill;
      render();
      return;
    }
    if (t.closest('.ro-seg button, .seg.ro-seg button')) {
      view = t.closest('button').dataset.v;
      if (view === 'm') start = monthStart(Math.max(0, Math.min(nDays - 1, start)));
      syncUrl(dateOf(Math.max(0, Math.min(nDays - 1, start))));
      render();
      return;
    }
    if (t.closest('.ro-rg .pv, .range .pv')) { applyStep(-1); return; }
    if (t.closest('.ro-rg .nx, .range .nx')) { applyStep(1); return; }
    if (t.closest('.ro-rg .pm, .range .pm')) {
      var cur0 = rangeDays()[0] || start;
      if (cur0 <= 0) {
        reloadAt(addDays(dateOf(0), -1));
        return;
      }
      start = monthStart(Math.max(0, monthStart(cur0) - 1));
      syncUrl(dateOf(start));
      render();
      return;
    }
    if (t.closest('.ro-rg .nm, .range .nm')) {
      var ms = monthStart(rangeDays()[0] || start);
      var nx = ms + new Date(dateOf(ms).getFullYear(), dateOf(ms).getMonth() + 1, 0).getDate();
      if (nx >= nDays) {
        reloadAt(addDays(dateOf(nDays - 1), 1));
        return;
      }
      start = nx;
      syncUrl(dateOf(start));
      render();
      return;
    }
    if (t.closest('.ro-rg .go, .range .go')) {
      if (ti < 0 || ti >= nDays) {
        reloadAt(today);
        return;
      }
      start = view === 'm' ? monthStart(ti) : ti;
      syncUrl(today);
      render();
      return;
    }
    if (t.closest('.ro-pj .pjb')) {
      e.preventDefault();
      e.stopPropagation();
      projOpen = !projOpen;
      var pj = panel.querySelector('.ro-pj');
      if (pj) {
        pj.classList.toggle('open', projOpen);
        if (projOpen) placeProjMenu(pj);
      }
      return;
    }
    var imp = t.closest('.ro-pj .mimp');
    if (imp) {
      e.preventDefault();
      e.stopPropagation();
      var importPid = imp.getAttribute('data-import-p');
      if (!importPid) return;
      var advBase = (RO.urls && RO.urls.advancedImport) ? String(RO.urls.advancedImport).split('#')[0] : '';
      var impUrl;
      if (advBase) {
        try {
          var advNav = new URL(advBase, window.location.origin);
          advNav.searchParams.set('project_id', String(importPid));
          impUrl = advNav.pathname + advNav.search;
        } catch (err) {
          impUrl = advBase.replace(/([?&])project_id=[^&]*/g, '').replace(/\?&/, '?').replace(/[?&]$/, '');
          impUrl += (impUrl.indexOf('?') > -1 ? '&' : '?') + 'project_id=' + encodeURIComponent(importPid);
        }
      } else {
        // Fallback: legacy modal only if advanced import route is unavailable
        if (+importPid === +RO.project_id) {
          projOpen = false;
          var pjClose = panel.querySelector('.ro-pj');
          if (pjClose) pjClose.classList.remove('open');
          if (impBox) impBox.classList.add('show');
          return;
        }
        impUrl = RO.urls.page + '?project_id=' + encodeURIComponent(importPid) + '&import=1';
        if (RO.date) impUrl += '&date=' + encodeURIComponent(RO.date);
      }
      location.href = impUrl;
      return;
    }
    var pi = t.closest('.ro-pj .pji');
    if (pi) {
      e.preventDefault();
      e.stopPropagation();
      var url = RO.urls.page + '?project_id=' + encodeURIComponent(pi.dataset.p);
      if (RO.date) url += (url.indexOf('?') > -1 ? '&' : '?') + 'date=' + encodeURIComponent(RO.date);
      location.href = url;
      return;
    }

    var sb = t.closest('.az-star');
    if (sb) {
      var tr = sb.closest('tr');
      var r = riderById(tr.getAttribute('data-id'));
      if (!r || busy) return;
      busy = true;
      post(RO.urls.favourite, { project_id: RO.project_id, rider_id: r.id }).then(function (j) {
        r.favourite = !!j.favourite;
        render();
      }).catch(function (err) {
        toast(err.message || 'Could not save favourite', true);
      }).finally(function () { busy = false; });
      return;
    }

    var blk = t.closest('.az-blk, .az-empty');
    if (blk) {
      e.stopPropagation();
      openPop(blk, riderById(blk.closest('tr').getAttribute('data-id')), +blk.dataset.i);
    }
  });

  panel.addEventListener('change', function (e) {
    var s = e.target.closest('.az-wo');
    if (!s || busy) return;
    var r = riderById(s.closest('tr').getAttribute('data-id'));
    if (!r) return;
    var day = s.value || '';
    var tomorrow = new Date(today.getTime()); tomorrow.setDate(tomorrow.getDate() + 1);
    busy = true;
    post(RO.urls.weekOff, {
      project_id: RO.project_id,
      rider_id: r.id,
      week_off_day: day || null,
      from_date: ymd(tomorrow),
      range_end: RO.range_end
    }).then(function (j) {
      applyCells(r, j.cells);
      if (j.settings) {
        r.week_off_day = j.settings.week_off_day;
        r.break_time = j.settings.break_time;
      }
      RO.has_roster_data = true;
      render();
      toast(j.toast || 'Saved');
    }).catch(function (err) {
      showDlg(err.message || 'Could not save');
      render();
    }).finally(function () { busy = false; });
  });

  pop.addEventListener('click', function (e) {
    if (e.target.closest('.az-body, .az-multi, .az-mode')) e.stopPropagation();
    var modeBtn = e.target.closest('.az-mode-btn');
    if (modeBtn) {
      e.preventDefault();
      setPopMode(modeBtn.getAttribute('data-mode') || 'single');
      return;
    }
    if (e.target.closest('.az-ms-add')) {
      e.preventDefault();
      var max = RO.max_shifts_per_day || 4;
      var wrap = document.getElementById('azMultiBlock');
      if (!wrap) return;
      var list = wrap.querySelector('.az-ms-list') || wrap;
      var existing = [...list.querySelectorAll('.az-ms-row')];
      if (existing.length >= max) return;
      var lastEnd = existing.length
        ? minutesOfTime(existing[existing.length - 1].querySelector('.az-ms-end').value)
        : 9 * 60;
      var start = Math.min(22 * 60, lastEnd);
      var end = Math.min(24 * 60, start + 4 * 60);
      var zone = existing.length ? (existing[existing.length - 1].querySelector('.az-ms-zone').value || '') : '';
      var addBtn = wrap.querySelector('.az-ms-add');
      var color = SHIFT_COLORS[existing.length % SHIFT_COLORS.length];
      var idx = existing.length;
      var div = document.createElement('div');
      div.className = 'az-ms-row';
      div.setAttribute('data-idx', String(idx));
      div.innerHTML = '<div class="az-ms-badge" style="background:' + color + '">' + (idx + 1) + '</div>' +
        '<div class="az-ms-fields"><div class="az-ms-times">' +
        '<select class="az-ms-start" aria-label="Start">' + hourOptions(start, false) + '</select>' +
        '<span class="az-ms-dash">–</span>' +
        '<select class="az-ms-end" aria-label="End">' + hourOptions(end, true) + '</select>' +
        '<button type="button" class="az-ms-rm" title="Remove" aria-label="Remove shift"><i class="ti ti-x"></i></button>' +
        '</div><input type="text" class="az-ms-zone" placeholder="Zone (optional)" value="' + esc(zone) + '"></div>';
      list.appendChild(div);
      if (existing.length + 1 >= max) {
        addBtn.disabled = true;
        addBtn.innerHTML = '<i class="ti ti-plus"></i> Add shift <span class="az-ms-max">(max ' + max + ')</span>';
      }
      refreshMultiSummary();
      return;
    }
    if (e.target.closest('.az-ms-rm')) {
      e.preventDefault();
      var rmRow = e.target.closest('.az-ms-row');
      if (rmRow) rmRow.remove();
      var wrapRm = document.getElementById('azMultiBlock');
      if (wrapRm) {
        var rowsLeft = wrapRm.querySelectorAll('.az-ms-row');
        rowsLeft.forEach(function (row, i) {
          row.setAttribute('data-idx', String(i));
          var badge = row.querySelector('.az-ms-badge');
          if (badge) {
            badge.textContent = String(i + 1);
            badge.style.background = SHIFT_COLORS[i % SHIFT_COLORS.length];
          }
        });
        var addBtnRm = wrapRm.querySelector('.az-ms-add');
        var maxRm = RO.max_shifts_per_day || 4;
        if (addBtnRm) {
          addBtnRm.disabled = rowsLeft.length >= maxRm;
          addBtnRm.innerHTML = '<i class="ti ti-plus"></i> Add shift' +
            (rowsLeft.length >= maxRm ? ' <span class="az-ms-max">(max ' + maxRm + ')</span>' : '');
        }
      }
      refreshMultiSummary();
      return;
    }
    if (e.target.closest('.az-ms-save')) {
      e.preventDefault();
      saveMultiShifts();
      return;
    }
    var ampmBtn = e.target.closest('.az-ampm-btn');
    if (ampmBtn) {
      e.preventDefault();
      popState = popState || {};
      popState.ampm = ampmBtn.getAttribute('data-ampm') || 'AM';
      pop.querySelectorAll('.az-ampm-btn').forEach(function (b) {
        b.classList.toggle('on', b === ampmBtn);
      });
      return;
    }
    if (e.target.closest('.az-time-add')) {
      e.preventDefault();
      var hEl = pop.querySelector('.az-time-h');
      var mEl = pop.querySelector('.az-time-m');
      var onBtn = pop.querySelector('.az-ampm-btn.on');
      var ampm = (onBtn && onBtn.getAttribute('data-ampm'))
        || (popState && popState.ampm)
        || 'AM';
      var formatted = formatShift(hEl && hEl.value, mEl && mEl.value, ampm);
      if (!formatted) {
        toast('Enter a valid time (1–12) with AM/PM', true);
        if (hEl) hEl.focus();
        return;
      }
      setVal(formatted);
      return;
    }
    var it = e.target.closest('.it');
    if (it) { setVal(it.dataset.v); return; }
    if (e.target.closest('.un')) setVal('');
  });
  pop.addEventListener('change', function (e) {
    if (e.target.closest('.az-ms-row')) refreshMultiSummary();
  });
  pop.addEventListener('keydown', function (e) {
    if (e.key !== 'Enter') return;
    if (!e.target.closest('.az-time')) return;
    e.preventDefault();
    var addBtn = pop.querySelector('.az-time-add');
    if (addBtn) addBtn.click();
  });
  document.addEventListener('click', function (e) {
    if (!pop.contains(e.target) && !e.target.closest('.az-blk, .az-empty') && !e.target.closest('.az-shift-tip')) pop.classList.remove('show');
    if (projOpen && !e.target.closest('.ro-pj')) {
      projOpen = false;
      var pj = panel.querySelector('.ro-pj');
      if (pj) pj.classList.remove('open');
    }
  });

  // Hover / tap popover for multi-shift cells
  var tip = document.createElement('div');
  tip.className = 'az-shift-tip';
  tip.style.display = 'none';
  document.body.appendChild(tip);
  function showShiftTip(el, r, i) {
    var s = shiftsOf(r, i);
    if (!s || !s.count) { tip.style.display = 'none'; return; }
    var d = dateOf(i);
    var bars = (s.shifts || []).map(function (sh, idx) {
      var color = SHIFT_COLORS[idx % SHIFT_COLORS.length];
      return '<div class="az-tip-bar" style="background:' + color + '">' +
        '<span>' + clockShort(sh.start_time) + '–' + clockShort(sh.end_time, sh.end_next_day) + '</span>' +
        '<span>' + esc(sh.zone_code || '') + '</span></div>' +
        '<div class="az-tip-meta">Shift ' + (sh.shift_no || (idx + 1)) + ' · ' + esc(sh.zone || '—') + ' · ' + sh.hours + 'h</div>';
    }).join('');
    tip.innerHTML = '<div class="az-tip-nm">' + esc(r.name) + '</div>' +
      '<div class="az-tip-d">' + fmt(d, { weekday: 'short', day: '2-digit', month: 'short' }) + ' · Confirmed shifts</div>' +
      bars +
      (s.under_min ? ('<div class="az-tip-warn">⚠ Short by ' + Math.round(((s.min_hours || 11) - s.total_hours) * 10) / 10 + 'h — rider needs ' + (s.min_hours || 11) + 'h total</div>') : '') +
      '<div class="az-tip-ft">' + s.count + ' shifts · Total ' + s.total_hours + 'h</div>';
    tip.style.display = 'block';
    var bb = el.getBoundingClientRect();
    var left = Math.min(bb.left, innerWidth - 250);
    var top = bb.bottom + 8;
    if (top + tip.offsetHeight > innerHeight - 8) top = Math.max(8, bb.top - tip.offsetHeight - 8);
    tip.style.left = left + 'px';
    tip.style.top = top + 'px';
  }
  panel.addEventListener('mouseover', function (e) {
    var blk = e.target.closest('.az-blk[data-multi="1"]');
    if (!blk) return;
    var tr = blk.closest('tr');
    if (!tr) return;
    showShiftTip(blk, riderById(tr.getAttribute('data-id')), +blk.dataset.i);
  });
  panel.addEventListener('mouseout', function (e) {
    var blk = e.target.closest('.az-blk[data-multi="1"]');
    if (!blk) return;
    if (!e.relatedTarget || !blk.contains(e.relatedTarget)) tip.style.display = 'none';
  });
  panel.addEventListener('touchstart', function (e) {
    var blk = e.target.closest('.az-blk[data-multi="1"]');
    if (!blk) return;
    var tr = blk.closest('tr');
    if (!tr) return;
    showShiftTip(blk, riderById(tr.getAttribute('data-id')), +blk.dataset.i);
  }, { passive: true });
  window.addEventListener('resize', function () {
    if (!projOpen) return;
    var pj = panel.querySelector('.ro-pj.open');
    if (pj) placeProjMenu(pj);
  });
  window.addEventListener('scroll', function () {
    if (!projOpen) return;
    var pj = panel.querySelector('.ro-pj.open');
    if (pj) placeProjMenu(pj);
  }, true);
  dlg.addEventListener('click', function (e) {
    if (e.target === dlg || e.target.closest('button')) dlg.classList.remove('show');
  });

  if (search) {
    search.addEventListener('input', function () {
      q = search.value || '';
      render();
    });
  }

  (function bindFilterSidebar() {
    var btn = document.getElementById('roFilterBtn');
    var ov = document.getElementById('roFilterOv');
    var closeBtn = document.getElementById('roFilterClose');
    var form = document.getElementById('roFilterForm');
    var resetBtn = document.getElementById('roFilterReset');
    btn && btn.addEventListener('click', openFilterSidebar);
    closeBtn && closeBtn.addEventListener('click', closeFilterSidebar);
    ov && ov.addEventListener('click', closeFilterSidebar);
    resetBtn && resetBtn.addEventListener('click', function () {
      filters = emptyFilters();
      pill = '';
      q = '';
      if (search) search.value = '';
      var proj = document.getElementById('roFProject');
      if (proj && RO.project_id) proj.value = String(RO.project_id);
      syncFilterForm();
      render();
      closeFilterSidebar();
    });
    form && form.addEventListener('submit', function (e) {
      e.preventDefault();
      var proj = document.getElementById('roFProject');
      var nextProject = proj ? String(proj.value || '') : '';
      readFilterForm();
      if (nextProject && String(RO.project_id || '') !== nextProject) {
        var url = new URL(RO.urls.page, window.location.origin);
        url.searchParams.set('project_id', nextProject);
        if (RO.date) url.searchParams.set('date', RO.date);
        url.searchParams.set('view_mode', viewModeParam());
        window.location.href = url.toString();
        return;
      }
      closeFilterSidebar();
      render();
    });
    document.addEventListener('keydown', function (e) {
      if (e.key === 'Escape') closeFilterSidebar();
    });
  })();

  var cur = null, tm = null;
  function hideHoverCard() {
    clearTimeout(tm);
    cur = null;
    hc.classList.remove('show');
  }
  function placeHoverCard(tr) {
    var r = riderById(tr.getAttribute('data-id'));
    if (!r) return;
    var nameEl = hc.querySelector('.n');
    var idEl = hc.querySelector('.id');
    var ph = hc.querySelector('.ph');
    if (nameEl) nameEl.textContent = r.name || '';
    if (idEl) idEl.textContent = r.rider_id || '—';
    var initials = esc(ini(r.name) || 'R');
    ph.innerHTML = '<div class="in">' + initials + '</div>' +
      (r.photo ? '<img src="' + esc(r.photo) + '" alt="' + esc(r.name || '') + '">' : '');
    ph.classList.toggle('has-img', !!r.photo);
    var img = ph.querySelector('img');
    if (img) {
      var fail = function () {
        clearRiderPhoto(r.id);
        img.remove();
        ph.classList.remove('has-img');
        var rowImg = tr.querySelector('.az-av img[data-rider-photo]');
        if (rowImg) {
          var av = rowImg.closest('.az-av');
          if (av) av.classList.remove('has-img');
          rowImg.remove();
        }
      };
      img.addEventListener('error', fail, { once: true });
      img.addEventListener('load', function () { ph.classList.add('has-img'); }, { once: true });
      if (img.complete && img.naturalWidth === 0) fail();
    }
    // Anchor over the rider name (not off to the side of the row).
    var anchor = tr.querySelector('.az-nm, .hn, .az-av, .az-who') || tr;
    var bb = anchor.getBoundingClientRect();
    var cardW = 240;
    var cardH = 280;
    var left = Math.min(Math.max(8, bb.left), Math.max(8, innerWidth - cardW - 8));
    var top = bb.bottom + 6;
    if (top + cardH > innerHeight - 8) {
      top = Math.max(8, bb.top - cardH - 6);
    }
    hc.style.left = left + 'px';
    hc.style.top = top + 'px';
    hc.classList.add('show');
  }
  panel.addEventListener('mouseover', function (e) {
    var who = e.target.closest('.az-who');
    if (!who || !panel.contains(who)) return;
    var tr = who.closest('tr');
    if (!tr || cur === tr) return;
    cur = tr;
    clearTimeout(tm);
    tm = setTimeout(function () { placeHoverCard(tr); }, 160);
  });
  panel.addEventListener('mouseout', function (e) {
    var who = e.target.closest('.az-who');
    if (!who || !panel.contains(who)) return;
    var to = e.relatedTarget;
    if (to && (who.contains(to) || hc.contains(to))) return;
    hideHoverCard();
  });
  hc.addEventListener('mouseleave', hideHoverCard);
  document.addEventListener('scroll', function (e) {
    var t = e.target;
    if (t === document || t === document.documentElement || t === document.body) {
      hideHoverCard();
      pop.classList.remove('show');
      return;
    }
    if (t && t.closest && t.closest('.az-grid')) {
      hideHoverCard();
      pop.classList.remove('show');
    }
  }, true);

  // Import modal (opened from Projects → Import)
  var impBox = document.getElementById('roImpBackdrop');
  var impForm = document.getElementById('roImpForm');
  var impClose = document.getElementById('roImpClose');
  if (impBox) {
    if (impClose) impClose.addEventListener('click', function () { impBox.classList.remove('show'); });
    impBox.addEventListener('click', function (e) { if (e.target === impBox) impBox.classList.remove('show'); });
  }
  if (impForm) {
    impForm.addEventListener('submit', function (e) {
      e.preventDefault();
      if (!RO.project_id) { toast('Select a project first', true); return; }
      var fd = new FormData(impForm);
      fd.set('project_id', RO.project_id);
      fetch(RO.urls.import, {
        method: 'POST',
        credentials: 'include',
        headers: { 'X-CSRF-TOKEN': RO.csrf, 'Accept': 'application/json', 'X-Requested-With': 'XMLHttpRequest' },
        body: fd
      }).then(function (res) {
        return res.json().then(function (j) {
          if (!res.ok) throw new Error((j && j.message) || 'Import failed');
          return j;
        });
      }).then(function (j) {
        toast(j.message || 'Imported');
        if (j.redirect) location.href = j.redirect;
        else location.reload();
      }).catch(function (err) {
        toast(err.message || 'Import failed', true);
      });
    });
  }

  // Export month → refresh export href (YYYY-MM → YYYY-MM-01)
  var exportBtn = document.getElementById('roExportBtn');
  var exportMonth = document.getElementById('roExportMonth');
  if (exportBtn && exportMonth) {
    var syncExportHref = function () {
      var month = String(exportMonth.value || '').trim();
      if (!/^\d{4}-\d{2}$/.test(month)) return;
      try {
        var url = new URL(exportBtn.href, window.location.origin);
        url.searchParams.set('date', month + '-01');
        if (RO.project_id) url.searchParams.set('project_id', String(RO.project_id));
        exportBtn.href = url.pathname + url.search;
      } catch (err) { /* keep original href */ }
    };
    exportMonth.addEventListener('change', syncExportHref);
    syncExportHref();
  }

  if (location.hash === '#roster') {
    try { history.replaceState(null, '', location.pathname + location.search + '#roster'); } catch (e) {}
  }

  render();
})();
