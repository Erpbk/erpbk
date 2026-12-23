(function (global) {
  'use strict';

  var HEADER = 'X-Attendance-Roster-Nav';
  var activeDestroy = null;
  var navAbort = null;
  var popstateBound = false;
  var softNavBusy = false;

  function showRosterLoading(on) {
    var host = document.getElementById('roSoftHost');
    if (!host) return;
    if (window.getComputedStyle(host).position === 'static') {
      host.style.position = 'relative';
    }
    var el = document.getElementById('ro-soft-nav-loading');
    if (el && el.parentNode !== host) {
      el.parentNode.removeChild(el);
      el = null;
    }
    if (!el) {
      el = document.createElement('div');
      el.id = 'ro-soft-nav-loading';
      el.className = 'ro-soft-nav-loading';
      el.setAttribute('aria-hidden', 'true');
      el.innerHTML = '<div class="spinner-border text-primary" role="status"><span class="visually-hidden">Loading…</span></div>';
      host.appendChild(el);
    }
    el.classList.toggle('is-on', !!on);
    if (on) el.setAttribute('aria-busy', 'true');
    else el.removeAttribute('aria-busy');
  }

  function softNavigate(url, push) {
    try {
      url = new URL(url, window.location.origin).href;
    } catch (e) {
      window.location.href = url;
      return Promise.resolve();
    }

    var host = document.getElementById('roSoftHost');
    if (!host) {
      window.location.href = url;
      return Promise.resolve();
    }

    if (navAbort) {
      try { navAbort.abort(); } catch (e) {}
    }
    navAbort = typeof AbortController !== 'undefined' ? new AbortController() : null;
    softNavBusy = true;
    showRosterLoading(true);

    var opts = {
      headers: {
        'Accept': 'text/html',
        'X-Attendance-Roster-Nav': '1',
        'X-Soft-Nav-Fragment': '1'
      },
      credentials: 'same-origin'
    };
    if (navAbort) opts.signal = navAbort.signal;

    return fetch(url, opts).then(function (res) {
      if (!res.ok) throw new Error('Failed to load');
      return res.text();
    }).then(function (html) {
      var doc = new DOMParser().parseFromString(html, 'text/html');
      var frag = doc.querySelector('[data-soft-nav-fragment="attendance-roster-grid"]');
      if (!frag) throw new Error('Missing roster fragment');

      if (typeof activeDestroy === 'function') {
        try { activeDestroy(); } catch (e) {}
        activeDestroy = null;
      }

      var next = document.importNode(frag, true);
      host.replaceWith(next);
      if (push) {
        try { history.pushState({ attendanceRosterNav: 1 }, '', url); } catch (e) {}
      }
      mountRoster();
      showRosterLoading(false);
    }).catch(function (err) {
      if (err && err.name === 'AbortError') return;
      window.location.href = url;
    }).finally(function () {
      softNavBusy = false;
      showRosterLoading(false);
    });
  }

  function mountRoster() {
  var bootEl = document.getElementById('rosterBoot');
  if (!bootEl) return;
  var RO = {};
  try { RO = JSON.parse(bootEl.textContent || '{}'); } catch (e) { return; }

  var docListeners = [];
  var winListeners = [];
  var elCleanups = [];
  var activityTimer = null;
  function onDoc(type, fn, capture) {
    document.addEventListener(type, fn, capture);
    docListeners.push([type, fn, capture]);
  }
  function onWin(type, fn, capture) {
    window.addEventListener(type, fn, capture);
    winListeners.push([type, fn, capture]);
  }
  function onEl(el, type, fn, capture) {
    if (!el) return;
    el.addEventListener(type, fn, capture);
    elCleanups.push(function () {
      el.removeEventListener(type, fn, capture);
    });
  }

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

  // Toolbar chip stays outside the fragment — refresh label from boot after soft-nav.
  var chipLabel = document.querySelector('#rosterDemo .rl-toolbar .rl-chip > span');
  if (chipLabel && RO.project_name) {
    chipLabel.textContent = RO.project_name;
  }
  if (RO.project_name) {
    try { document.title = RO.project_name + ' Activities'; } catch (e) {}
  }

  var view = RO.view_mode === 'week' ? 'w' : (RO.view_mode === 'month' ? 'm' : '15');
  var bootFilters = RO.filters || {};
  var pill = bootFilters.assignment || '';
  var insightKey = RO.insight_card || '';
  var insightIdSet = null;
  var q = bootFilters.q || '';
  var projOpen = false;
  var jobOpen = false;
  var statusOpen = false;
  var liveStatusFilters = [];
  var busy = false;
  var popState = null;

  function placeProjMenu(pj) {
    var btn = pj && (pj.querySelector('.pjb') || pj.querySelector('.ro-job-btn') || pj.querySelector('.ro-status-btn'));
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
  function syncProjectChecks(changed) {
    var menu = panel.querySelector('.ro-pj .pjm');
    if (!menu) return;
    var all = menu.querySelector('.pjck[data-p=""]');
    var items = Array.prototype.slice.call(menu.querySelectorAll('.pjck[data-p]:not([data-p=""])'));
    if (changed && changed.getAttribute('data-p') === '') {
      items.forEach(function (ck) { ck.checked = !!changed.checked; });
    } else if (all) {
      all.checked = items.length > 0 && items.every(function (ck) { return ck.checked; });
    }
    menu.querySelectorAll('.pjrow').forEach(function (row) {
      var ck = row.querySelector('.pjck');
      row.classList.toggle('on', !!(ck && ck.checked && ck.getAttribute('data-p') !== ''));
    });
    var allRow = all && all.closest('.pjrow');
    if (allRow) allRow.classList.toggle('on', !!(all && all.checked));
  }
  function syncJobChecks(changed) {
    var menu = panel.querySelector('.ro-job .pjm');
    if (!menu) return;
    var all = menu.querySelector('.jobck[data-job=""]');
    var items = Array.prototype.slice.call(menu.querySelectorAll('.jobck[data-job]:not([data-job=""])'));
    if (changed && changed.getAttribute('data-job') === '') {
      items.forEach(function (ck) { ck.checked = !!changed.checked; });
    } else if (all) {
      all.checked = items.length > 0 && items.every(function (ck) { return ck.checked; });
    }
    menu.querySelectorAll('.pjrow').forEach(function (row) {
      var ck = row.querySelector('.jobck');
      row.classList.toggle('on', !!(ck && ck.checked));
    });
  }
  function checkedProjectIds() {
    var menu = panel.querySelector('.ro-pj .pjm');
    if (!menu) return selectedProjectIds();
    var all = menu.querySelector('.pjck[data-p=""]');
    if (all && all.checked) return [];
    return Array.prototype.map.call(menu.querySelectorAll('.pjck[data-p]:not([data-p=""])'), function (ck) {
      return ck.checked ? String(ck.getAttribute('data-p') || '') : '';
    }).filter(Boolean);
  }
  function checkedJobs() {
    var menu = panel.querySelector('.ro-job .pjm');
    if (!menu) return splitFilterList(filters.designation);
    var all = menu.querySelector('.jobck[data-job=""]');
    if (all && all.checked) return [];
    return Array.prototype.map.call(menu.querySelectorAll('.jobck[data-job]:not([data-job=""])'), function (ck) {
      return ck.checked ? String(ck.getAttribute('data-job') || '') : '';
    }).filter(Boolean);
  }
  function applyProjectChecks() {
    var ids = checkedProjectIds();
    projOpen = false;
    var url = rosterQueryUrl({ page: '1' });
    if (ids.length) url.searchParams.set('project_id', ids.join(','));
    else url.searchParams.delete('project_id');
    softNavigate(url.toString(), true);
  }
  function currentDateVisible() {
    return rangeDays().indexOf(ti) !== -1;
  }
  function liveStatusFilterActive() {
    return currentDateVisible() && liveStatusFilters.length > 0;
  }
  function liveStatusOptions() {
    return [
      ['online', 'Online'],
      ['offline', 'Offline'],
      ['break', 'Break'],
      ['upcoming', 'Upcoming'],
      ['late', 'Late'],
      ['idle', 'Idle'],
      ['off', 'Off'],
      ['accident', 'Accident'],
      ['suspended', 'Suspended'],
      ['restricted', 'Restricted'],
      ['unmarked', 'Unmarked']
    ];
  }
  function riderLiveDisplayStatus(r) {
    var payload = actCache.live && actCache.live[String(r && r.id)];
    if (!payload) return 'unmarked';
    var resolved = payload.resolved || {};
    var st = String(resolved.status || '').toLowerCase();
    var liveShifts = resolved.shifts || [];
    if (st === 'unmarked' || (st === 'upcoming' && (!liveShifts || !liveShifts.length))) return 'unmarked';
    st = mergedTodayLateStatus(st, resolved, r);
    if (st === 'present' || st === 'online') return 'online';
    if (st === 'absent' || st === 'offline') return 'offline';
    return st || 'unmarked';
  }
  function liveCacheReady() {
    return !!(actCache.live && Object.keys(actCache.live).length);
  }
  function statusButtonLabel() {
    if (!liveStatusFilters.length) return 'All statuses';
    if (liveStatusFilters.length === 1) {
      var match = liveStatusOptions().filter(function (opt) { return opt[0] === liveStatusFilters[0]; })[0];
      return match ? match[1] : liveStatusFilters[0];
    }
    return liveStatusFilters.length + ' statuses';
  }
  function syncStatusChecks(changed) {
    var menu = panel.querySelector('.ro-status .pjm');
    if (!menu) return;
    var all = menu.querySelector('.statusck[data-status=""]');
    var items = Array.prototype.slice.call(menu.querySelectorAll('.statusck[data-status]:not([data-status=""])'));
    if (changed && changed.getAttribute('data-status') === '') {
      items.forEach(function (ck) { ck.checked = !!changed.checked; });
    } else if (all) {
      all.checked = items.length > 0 && items.every(function (ck) { return ck.checked; });
    }
    menu.querySelectorAll('.pjrow').forEach(function (row) {
      var ck = row.querySelector('.statusck');
      row.classList.toggle('on', !!(ck && ck.checked));
    });
  }
  function checkedLiveStatuses() {
    var menu = panel.querySelector('.ro-status .pjm');
    if (!menu) return liveStatusFilters.slice();
    var all = menu.querySelector('.statusck[data-status=""]');
    if (all && all.checked) return [];
    return Array.prototype.map.call(menu.querySelectorAll('.statusck[data-status]:not([data-status=""])'), function (ck) {
      return ck.checked ? String(ck.getAttribute('data-status') || '') : '';
    }).filter(Boolean);
  }
  function applyStatusChecks() {
    liveStatusFilters = checkedLiveStatuses();
    statusOpen = false;
    render();
  }
  function visibleRiderIds() {
    return Array.prototype.map.call(panel.querySelectorAll('tbody tr[data-id]'), function (tr) {
      return String(tr.getAttribute('data-id') || '');
    }).filter(Boolean).sort().join(',');
  }
  function expectedVisibleRiderIds(fd) {
    return (RO.riders || []).filter(function (r) { return riderMatchesFilters(r, fd); })
      .map(function (r) { return String(r.id); })
      .sort()
      .join(',');
  }
  function applyJobChecks() {
    var jobs = checkedJobs();
    filters.designation = jobs.join(',');
    jobOpen = false;
    var jobSide = document.getElementById('roFJob');
    if (jobSide) {
      var selected = splitFilterList(filters.designation);
      Array.prototype.forEach.call(jobSide.options, function (opt) {
        opt.selected = selected.indexOf(opt.value) !== -1;
      });
    }
    updateFilterBadge();
    var jobUrl = rosterQueryUrl({ page: '1' });
    if (filters.designation) jobUrl.searchParams.set('designation', filters.designation);
    else jobUrl.searchParams.delete('designation');
    softNavigate(jobUrl.toString(), true);
  }
  var filters = {
    fleet: bootFilters.fleet || '',
    designation: bootFilters.designation || '',
    favourite: !!bootFilters.favourite,
    assignment: bootFilters.assignment || '',
    off_day: bootFilters.off_day || '',
    break_time: bootFilters.break_time || '',
    rider_id: bootFilters.rider_id ? String(bootFilters.rider_id) : '',
    date_from: bootFilters.date_from || '',
    date_to: bootFilters.date_to || '',
    hour: '',
    under_min: !!bootFilters.under_min
  };

  function emptyFilters() {
    return {
      fleet: '',
      designation: '',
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

  function rosterQueryUrl(extra) {
    var url = new URL(RO.urls.page, window.location.origin);
    var projectParam = rosterProjectParam();
    if (projectParam) url.searchParams.set('project_id', projectParam);
    else url.searchParams.delete('project_id');
    if (RO.date) url.searchParams.set('date', RO.date);
    url.searchParams.set('view_mode', viewModeParam());
    var f = filters || emptyFilters();
    if (f.fleet) url.searchParams.set('fleet', f.fleet);
    if (f.designation) url.searchParams.set('designation', f.designation);
    if (f.favourite) url.searchParams.set('favourite', '1');
    if (f.assignment) url.searchParams.set('assignment', f.assignment);
    if (f.off_day) url.searchParams.set('off_day', f.off_day);
    if (f.break_time) url.searchParams.set('break_time', f.break_time);
    if (f.rider_id) url.searchParams.set('rider_id', f.rider_id);
    if (f.date_from) url.searchParams.set('date_from', f.date_from);
    if (f.date_to) url.searchParams.set('date_to', f.date_to);
    url.searchParams.delete('hour');
    if (f.under_min) url.searchParams.set('under_min', '1');
    if (q) url.searchParams.set('q', q);
    if (insightKey && insightKey !== 'total') url.searchParams.set('insight_card', insightKey);
    var pag = RO.pagination || {};
    if (pag.per_page) url.searchParams.set('per_page', String(pag.per_page));
    if (extra && typeof extra === 'object') {
      Object.keys(extra).forEach(function (k) {
        if (extra[k] == null || extra[k] === '') url.searchParams.delete(k);
        else url.searchParams.set(k, String(extra[k]));
      });
    }
    return url;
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
  function statusNorm(v) {
    return String(v == null ? '' : v)
      .replace(/[\u00a0\u202f\u2007\u2060]/g, ' ')
      .replace(/\s+/g, ' ')
      .trim()
      .toLowerCase();
  }
  /** @returns {{label:string,key:string,color:string}|null} */
  function statusMeta(v) {
    var n = statusNorm(v);
    if (!n) return null;
    for (var i = 0; i < STATUS_TYPES.length; i++) {
      if (statusNorm(STATUS_TYPES[i][0]) === n) {
        return { label: STATUS_TYPES[i][0], key: STATUS_TYPES[i][1], color: STATUS_TYPES[i][2] };
      }
    }
    return null;
  }
  function isStatus(v) { return !!statusMeta(v); }
  function cls(v) {
    var meta = statusMeta(v);
    if (meta) return meta.key;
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
    var raw = String(t || '');
    if (raw.indexOf('23:59') === 0 || raw === '24:00' || raw === '24:00:00') return '12 AM';
    var m = raw.match(/^(\d{1,2}):(\d{2})/);
    if (!m) return t || '';
    var h = parseInt(m[1], 10), mi = parseInt(m[2], 10);
    var suf = h >= 12 ? 'PM' : 'AM';
    var h12 = h % 12; if (h12 === 0) h12 = 12;
    var label = mi === 0 ? (h12 + ' ' + suf) : (h12 + ':' + String(mi).padStart(2, '0') + ' ' + suf);
    return endDay ? (label + ' +1') : label;
  }
  function clockShort(t, endDay) {
    var raw = String(t || '');
    if (raw.indexOf('23:59') === 0 || raw === '24:00' || raw === '24:00:00') return '24';
    var m = raw.match(/^(\d{1,2}):(\d{2})/);
    if (!m) return '';
    return String(parseInt(m[1], 10)).padStart(2, '0') + (endDay ? '+1' : '');
  }
  function multiCellHtml(s, ordersHtml) {
    if (!s || !s.count) return '';
    var first = s.shifts[0];
    var line1 = clock12(first.start_time) + ' – ' + clock12(first.end_time, first.end_next_day);
    var under = !!s.under_min;
    var line2 = (under ? '⚠ ' : '') + s.count + ' shift' + (s.count === 1 ? '' : 's') + ' · ' + s.total_hours + 'h' +
      (under ? (' / ' + (s.min_hours || RO.min_hours_per_day || 11) + 'h') : '');
    return '<div class="ro-merge-top"><b>' + esc(line1) + '</b>' + (ordersHtml || '') +
      '</div><span class="az-subline">' + esc(line2) + '</span>';
  }
  function shiftTimeLabel(r, i) {
    var multi = shiftsOf(r, i);
    if (multi && multi.count > 0) {
      var first = multi.shifts[0];
      return clock12(first.start_time) + ' – ' + clock12(first.end_time, first.end_next_day);
    }
    var v = val(r, i);
    if (!v || isStatus(v)) return '';
    return isShift(v) ? short(v) : v;
  }
  function liveStatusLabel(st) {
    st = String(st || '').toLowerCase();
    if (st === 'present' || st === 'online') return 'Online';
    if (st === 'break') return 'Break';
    if (st === 'absent' || st === 'offline') return 'Offline';
    if (!st) return 'Offline';
    return st.charAt(0).toUpperCase() + st.slice(1);
  }
  function liveLateCardClass(st, resolved) {
    var cls = (resolved && resolved.card_class) || 'lmu-none';
    if (String(st || '').toLowerCase() !== 'late') return cls;
    // Duty warnings stay orange; otherwise late live cards match Online green.
    if (cls === 'lmu-orange' || (resolved && resolved.under_min)) return 'lmu-orange';
    return 'lmu-green';
  }
  var LATE_GRACE_MIN = 15;
  function clockToMinutes(raw) {
    if (raw == null || raw === '') return null;
    var s = String(raw).trim();
    if (!s || s === '—') return null;
    var ampm = s.match(/^(\d{1,2})(?::(\d{2}))?\s*(AM|PM)$/i);
    if (ampm) {
      var h = parseInt(ampm[1], 10);
      var mi = ampm[2] != null ? parseInt(ampm[2], 10) : 0;
      var ap = ampm[3].toUpperCase();
      if (ap === 'AM') { if (h === 12) h = 0; }
      else if (h !== 12) h += 12;
      return h * 60 + mi;
    }
    var hm = s.match(/^(\d{1,2}):(\d{2})(?::\d{2})?/);
    if (!hm) return null;
    return parseInt(hm[1], 10) * 60 + parseInt(hm[2], 10);
  }
  function firstShiftStartMin(r, i, liveShifts) {
    if (liveShifts && liveShifts.length) {
      var liveStart = liveShifts[0].start || liveShifts[0].start_time;
      var liveMin = clockToMinutes(liveStart);
      if (liveMin != null) return liveMin;
    }
    var multi = r ? shiftsOf(r, i) : null;
    if (multi && multi.count > 0 && multi.shifts && multi.shifts[0]) {
      return clockToMinutes(multi.shifts[0].start_time);
    }
    return null;
  }
  function isLateLogin(login, startMin) {
    var loginMin = clockToMinutes(login);
    if (loginMin == null || startMin == null) return false;
    return loginMin > startMin + LATE_GRACE_MIN;
  }
  function mergedTodayLateStatus(st, resolved, r) {
    st = String(st || '').toLowerCase();
    if (resolved && resolved.status_manual) return st;
    if (st === 'late') return 'late';
    if (st !== 'present' && st !== 'online' && st !== 'idle' && st !== 'offline') return st;
    var login = resolved && resolved.login_display;
    if (isLateLogin(login, firstShiftStartMin(r, ti, resolved && resolved.shifts))) return 'late';
    return st;
  }
  function mergedPastLateStatus(st, act, r, i) {
    st = String(st || '').toLowerCase();
    if (st !== 'present' && st !== 'invalid') return st;
    if (isLateLogin(act && act.login, firstShiftStartMin(r, i, null))) return 'late';
    return st;
  }
  global.rosterMergedTodayLateStatus = mergedTodayLateStatus;
  /** One az-blk-sized card: shift time (+ orders) then status/hours on line 2. */
  function rosterMergedCardHtml(r, i, meta) {
    meta = meta || {};
    var multi = shiftsOf(r, i);
    var under = !!(multi && multi.under_min);
    var time = shiftTimeLabel(r, i);
    if (!time && !meta.label) return '';
    var cls = meta.cls || 'lmu-none';
    var line2 = '';
    var ordersPill = '';
    if (meta.label) {
      var statusTxt = (under ? '⚠ ' : '') + meta.label;
      if (meta.showPills) {
        ordersPill = '<span class="lmu-pill ro-merge-ord">📦 ' + esc(String(meta.orders != null ? meta.orders : 0)) + '</span>';
        line2 = '<i class="lmu-dot"></i><b class="ro-merge-st">' + esc(statusTxt) + '</b>' +
          '<span class="lmu-pill">⏱ ' + esc(String(meta.hours != null ? meta.hours : 0)) + 'h</span>';
        if (meta.login) {
          line2 += '<span class="lmu-pill" title="Login time">🕒 ' + esc(String(meta.login)) + '</span>';
        }
        if (meta.logout) {
          line2 += '<span class="lmu-pill" title="Logout time">OUT ' + esc(String(meta.logout)) + '</span>';
        }
      } else {
        line2 = '<i class="lmu-dot"></i><b class="ro-merge-st">' + esc(statusTxt) + '</b>';
      }
    } else if (multi && multi.count) {
      line2 = esc(
        (under ? '⚠ ' : '') + multi.count + ' shift' + (multi.count === 1 ? '' : 's') +
        ' · ' + multi.total_hours + 'h' +
        (under ? (' / ' + (multi.min_hours || RO.min_hours_per_day || 11) + 'h') : '')
      );
    } else if (statusNorm(val(r, i)) === 'week off') {
      line2 = 'Unavailable';
    }
    var attrs = meta.attrs || '';
    var shiftAttrs = meta.readonly
      ? ' class="ro-merge-shift ro-merge-ro" data-i="' + i + '"'
      : (' class="ro-merge-shift" data-i="' + i + '" data-ro-shift="1"' +
        (multi && multi.count ? ' data-multi="1"' : ''));
    var timeLine = (time || ordersPill)
      ? ('<div class="ro-merge-top">' +
        (time ? '<b>' + esc(time) + '</b>' : '') +
        ordersPill +
        '</div>')
      : '';
    return '<div class="lmu-card ' + cls + ' ro-merged' + (under ? ' under-min' : '') + '" ' + attrs + '>' +
      '<div' + shiftAttrs + '>' +
      timeLine +
      (line2 ? '<span class="az-subline">' + line2 + '</span>' : '') +
      '</div></div>';
  }
  function underMinCount(i, list) {
    return (list || activeRiders()).filter(function (r) {
      var s = shiftsOf(r, i);
      return s && s.under_min;
    }).length;
  }
  function designationClass(desig) {
    var d = String(desig || '').trim().toLowerCase();
    if (!d || d === '-') return '';
    if (d.indexOf('cyclist') !== -1) return 'is-cyclist';
    return 'is-rider';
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
  function friendlyError(msg, fallback) {
    var raw = String(msg || '');
    if (!raw) return fallback || 'Something went wrong. Please try again.';
    // Never show raw SQL / stack traces in the dialog.
    if (/SQLSTATE|Integrity constraint|Duplicate entry|Stack trace|vendor\\/i.test(raw)) {
      if (/Duplicate entry/i.test(raw)) {
        return 'A shift already exists for this rider on that date. Refresh the roster and try again.';
      }
      return fallback || 'Could not save shifts. Please refresh and try again.';
    }
    if (raw.length > 240) return fallback || 'Could not save. Please try again.';
    return raw;
  }
  function showDlg(msg, title) {
    var ttl = dlg.querySelector('.az-dlg-ttl') || dlg.querySelector('.hd');
    if (ttl) ttl.textContent = title || 'Can\'t save';
    dlg.querySelector('.bd').textContent = friendlyError(msg, 'Could not save. Please try again.');
    dlg.classList.add('show');
  }
  function exportCellText(r, i) {
    var dayKey = ymd(dateOf(i));
    if (i === ti) {
      var livePayload = actCache.live && actCache.live[String(r.id)];
      if (livePayload && livePayload.resolved) {
        var resolved = livePayload.resolved || {};
        var liveSt = String(resolved.status || '').toLowerCase();
        var liveShifts = resolved.shifts || [];
        if (liveSt && liveSt !== 'unmarked' && !(liveSt === 'upcoming' && (!liveShifts || !liveShifts.length))) {
          var liveParts = [];
          var liveTime = shiftTimeLabel(r, i);
          if (liveTime) liveParts.push(liveTime);
          liveParts.push(liveStatusLabel(resolved.status));
          if (resolved.show_line2) {
            if (resolved.online_hours != null) liveParts.push(String(resolved.online_hours) + 'h');
            if (resolved.orders != null) liveParts.push(String(resolved.orders) + ' ord');
          }
          return liveParts.join(' · ');
        }
      }
    }
    var pastAct = actCache.activities && actCache.activities[String(r.id)] && actCache.activities[String(r.id)][dayKey];
    if (pastAct) {
      var pastParts = [];
      var pastTime = shiftTimeLabel(r, i);
      if (pastTime) pastParts.push(pastTime);
      if (pastAct.status) pastParts.push(String(pastAct.status));
      if (pastAct.hours != null && pastAct.hours !== '') pastParts.push(String(pastAct.hours) + 'h');
      if (pastAct.orders != null && pastAct.orders !== '') pastParts.push(String(pastAct.orders) + ' ord');
      if (pastParts.length) return pastParts.join(' · ');
    }
    var multi = shiftsOf(r, i);
    if (multi && multi.count > 0) {
      var first = multi.shifts[0];
      var line = clock12(first.start_time) + ' – ' + clock12(first.end_time, first.end_next_day);
      line += ' · ' + multi.count + ' shift' + (multi.count === 1 ? '' : 's') + ' · ' + multi.total_hours + 'h';
      if (multi.under_min) line += ' ⚠ under ' + (multi.min_hours || RO.min_hours_per_day || 11) + 'h';
      var o = ordersOf(r, i);
      if (o) line += ' · ' + o + ' ord';
      return line;
    }
    var v = val(r, i);
    if (!v) return '';
    var shown = isShift(v) ? short(v) : v;
    var ord = ordersOf(r, i);
    return ord ? (shown + ' · ' + ord + ' ord') : shown;
  }
  function visibleRosterMatrix() {
    var days = rangeDays();
    var fd = focusIdx(days);
    var riders = RO.riders.filter(function (r) { return riderMatchesFilters(r, fd); })
      .slice()
      .sort(function (x, y) { return (y.favourite ? 1 : 0) - (x.favourite ? 1 : 0); });
    var header = ['Rider', 'Rider ID', 'Status', 'Orders', 'Fleet Supervisor', 'Designation', 'Week Off Day'];
    days.forEach(function (i) {
      header.push(fmt(dateOf(i), { weekday: 'short', day: 'numeric', month: 'short' }));
    });
    var rows = [header];
    var sumRow = ['Work blocks rostered', '', '', '', '', '', ''];
    days.forEach(function (i) {
      var act = activeRiders();
      var c = act.filter(function (r) {
        return hasMultiShifts(r, i) || isShift(val(r, i));
      }).length;
      var under = underMinCount(i);
      var cell = c + ' of ' + act.length;
      if (under > 0) cell += ' · ' + under + ' under ' + (RO.min_hours_per_day || 11) + 'h';
      sumRow.push(cell);
    });
    rows.push(sumRow);
    riders.forEach(function (r) {
      var row = [
        String(r.name || ''),
        String(r.rider_id || ''),
        String(r.status_label || 'Active'),
        String(ordersTotal(r, days)),
        String(r.fleet_supervisor || ''),
        String(r.designation || ''),
        String(r.week_off_day || '')
      ];
      days.forEach(function (i) { row.push(exportCellText(r, i)); });
      rows.push(row);
    });
    return { rows: rows, riders: riders, days: days };
  }
  function csvEscape(val) {
    var s = String(val == null ? '' : val);
    if (/[",\n\r]/.test(s)) return '"' + s.replace(/"/g, '""') + '"';
    return s;
  }
  function matrixToCsv(rows) {
    return rows.map(function (row) {
      return row.map(csvEscape).join(',');
    }).join('\r\n');
  }
  function matrixToTsv(rows) {
    return rows.map(function (row) {
      return row.map(function (cell) {
        return String(cell == null ? '' : cell).replace(/\t/g, ' ').replace(/\r?\n/g, ' ');
      }).join('\t');
    }).join('\n');
  }
  function downloadTextFile(filename, text, mime) {
    var blob = new Blob([text], { type: mime || 'text/plain;charset=utf-8' });
    var url = URL.createObjectURL(blob);
    var a = document.createElement('a');
    a.href = url;
    a.download = filename;
    document.body.appendChild(a);
    a.click();
    a.remove();
    setTimeout(function () { URL.revokeObjectURL(url); }, 1000);
  }
  function exportVisibleRoster() {
    fetchActivities(false).then(function () {
      var pack = visibleRosterMatrix();
      if (!pack.riders.length && pack.rows.length <= 2) {
        toast('Nothing to export', true);
        return;
      }
      var days = pack.days;
      var from = days.length ? ymd(dateOf(days[0])) : ymd(today);
      var to = days.length ? ymd(dateOf(days[days.length - 1])) : from;
      var proj = String(RO.project_name || 'roster').replace(/[^A-Za-z0-9_-]+/g, '-').toLowerCase() || 'roster';
      var csv = '\uFEFF' + matrixToCsv(pack.rows);
      downloadTextFile('roster-' + proj + '-' + from + '_to_' + to + '.csv', csv, 'text/csv;charset=utf-8');
      toast('Exported ' + pack.riders.length + ' riders');
    });
  }
  function copyVisibleRoster() {
    fetchActivities(false).then(function () {
      var pack = visibleRosterMatrix();
      if (!pack.riders.length && pack.rows.length <= 2) {
        toast('Nothing to copy', true);
        return;
      }
      var text = matrixToTsv(pack.rows);
      var done = function () { toast('Copied ' + pack.riders.length + ' riders'); };
      var fail = function () { toast('Could not copy', true); };
      if (navigator.clipboard && navigator.clipboard.writeText) {
        navigator.clipboard.writeText(text).then(done).catch(fail);
        return;
      }
      try {
        var ta = document.createElement('textarea');
        ta.value = text;
        ta.setAttribute('readonly', '');
        ta.style.position = 'fixed';
        ta.style.left = '-9999px';
        document.body.appendChild(ta);
        ta.select();
        var ok = document.execCommand('copy');
        ta.remove();
        if (ok) done(); else fail();
      } catch (err) {
        fail();
      }
    });
  }

  var d0 = parseYmd(RO.range_start);
  var nDays = Math.round((parseYmd(RO.range_end) - d0) / 864e5) + 1;
  // Prefer Dubai "today" from boot so Live Activities cards align with roster.
  var today = RO.today ? parseYmd(RO.today) : new Date();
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
  // Window anchor: boot date (from ?date=) so previous weeks stay open after reload; default = today centred.
  var anchor = RO.date ? parseYmd(RO.date) : new Date(today.getTime());
  anchor.setHours(0, 0, 0, 0);
  var ai = dayIndex(anchor);
  function centeredStart(todayIdx) {
    if (view === 'm') return monthStart(Math.max(0, Math.min(nDays - 1, todayIdx)));
    var back = view === 'w' ? 3 : 7;
    var len = view === 'w' ? 7 : 15;
    return Math.max(0, Math.min(Math.max(0, nDays - len), todayIdx - back));
  }
  function customRangeActive() {
    return !!(filters.date_from || filters.date_to || RO.custom_range);
  }
  var start;
  if (customRangeActive()) {
    start = 0;
  } else if (view === 'm') {
    start = monthStart(Math.max(0, Math.min(nDays - 1, ai)));
  } else if (!RO.date || ymd(anchor) === ymd(today)) {
    start = centeredStart(ti);
  } else {
    start = Math.max(0, Math.min(nDays - 1, ai));
  }
  var actCache = { key: '', live: {}, activities: {}, today: RO.today || ymd(today) };
  var actPop = null;
  var tip = document.createElement('div');
  tip.className = 'az-shift-tip';
  tip.style.display = 'none';
  document.body.appendChild(tip);

  function viewModeParam() {
    return view === '15' || view === '10' ? 'fifteen_days' : (view === 'm' ? 'month' : 'week');
  }
  function splitFilterList(value) {
    return String(value || '').split(',').map(function (part) { return part.trim(); }).filter(Boolean);
  }
  function rosterProjectParam() {
    var ids = Array.isArray(RO.project_ids) ? RO.project_ids : [];
    if (ids.length) return ids.map(function (id) { return String(id); }).join(',');
    return RO.project_id ? String(RO.project_id) : '';
  }
  function selectedProjectIds() {
    return splitFilterList(rosterProjectParam());
  }
  function projectButtonLabel() {
    var ids = selectedProjectIds();
    if (!ids.length) return 'All Projects';
    if (ids.length === 1) {
      var match = (RO.projects || []).filter(function (p) { return String(p.id) === ids[0]; })[0];
      return (match && match.name) ? match.name : (RO.project_name || 'Project');
    }
    return ids.length + ' Projects';
  }
  function jobButtonLabel() {
    var jobs = splitFilterList(filters.designation);
    if (!jobs.length) return 'All jobs';
    if (jobs.length === 1) return jobs[0];
    return jobs.length + ' jobs';
  }
  function riderProjectId(r) {
    if (r && r.customer_id) return +r.customer_id;
    return RO.project_id ? +RO.project_id : null;
  }
  function reloadAt(d) {
    var url = rosterQueryUrl({ date: ymd(d), page: '1' });
    softNavigate(url.toString(), true);
  }
  function syncUrl(d) {
    try {
      var url = rosterQueryUrl({ date: ymd(d) });
      window.history.replaceState({}, '', url.toString());
    } catch (err) {}
  }
  function windowLen() {
    if (customRangeActive()) return nDays;
    if (view === 'w') return 7;
    if (view === '15' || view === '10') return 15;
    return new Date(dateOf(Math.max(0, start)).getFullYear(), dateOf(Math.max(0, start)).getMonth() + 1, 0).getDate();
  }
  function rangeDays() {
    if (customRangeActive()) {
      var customDays = [];
      for (var c = 0; c < nDays; c++) customDays.push(c);
      return customDays;
    }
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
    if (customRangeActive()) {
      var span = Math.max(1, nDays);
      var nextFrom = addDays(d0, dir * span);
      filters.date_from = ymd(nextFrom);
      filters.date_to = ymd(addDays(nextFrom, span - 1));
      return { reload: nextFrom };
    }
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
    var len = view === 'w' ? 7 : 15;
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
  /** Jump ±1 calendar month from the current window start (week / 15-day views). */
  function applyMonthJump(dir) {
    if (view === 'm' || customRangeActive()) return;
    var ds = rangeDays();
    var cur = dateOf(ds[0] != null ? ds[0] : start);
    var target = new Date(cur.getFullYear(), cur.getMonth() + dir, cur.getDate());
    target.setHours(0, 0, 0, 0);
    var idx = dayIndex(target);
    var len = view === 'w' ? 7 : 15;
    if (idx < 0 || idx > nDays - len) {
      reloadAt(target);
      return;
    }
    start = Math.max(0, Math.min(nDays - len, idx));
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
  function closeActPop() {
    if (actPop) { actPop.remove(); actPop = null; }
  }
  function placeActPop(el, anchor) {
    var rc = anchor.getBoundingClientRect();
    var h = el.offsetHeight || 280;
    var w = 300;
    var top = rc.top;
    if (top + h > window.innerHeight - 8) top = Math.max(8, window.innerHeight - h - 8);
    var left = rc.right + 8;
    if (left + w > window.innerWidth - 8) left = Math.max(8, rc.left - w - 8);
    el.style.top = top + 'px';
    el.style.left = left + 'px';
  }
  function formatShiftBars(shifts) {
    shifts = shifts || [];
    if (!shifts.length) return '<div class="ro-act-muted">No shift</div>';
    return shifts.map(function (s) {
      var st = clockShort(s.start_time || s.start, false);
      var en = clockShort(s.end_time || s.end, !!(s.end_next_day));
      return '<div class="ro-act-sbar"><span>' + esc(st) + ' – ' + esc(en) + '</span><span>' +
        esc(String(s.hours != null ? s.hours : '')) + (s.hours != null ? 'h' : '') + '</span></div>';
    }).join('');
  }
  function pastCardHtml(act, r, i) {
    // Only render when real activity exists; otherwise let the roster cell show.
    if (!act) return '';
    var hours = Number(act.hours || 0);
    var orders = Number(act.orders || 0);
    var minH = Number(act.min_hours != null ? act.min_hours : (RO.min_hours_per_day || 11));
    var minO = act.min_orders != null ? Number(act.min_orders) : (RO.min_orders_per_day != null ? Number(RO.min_orders_per_day) : null);
    var mode = String(act.duty_req_mode || RO.duty_req_mode || 'both').toLowerCase();
    var st = act.status;
    if (!st) {
      if (hours <= 0 && orders <= 0) st = 'absent';
      else {
        var hasH = !(act.min_hours == null && RO.min_hours_per_day == null) || minH > 0;
        var hasO = minO != null && !isNaN(minO);
        var hoursOk = !hasH || hours >= minH;
        var ordersOk = !hasO || orders >= minO;
        var ok = (hasH && hasO && mode === 'either') ? (hoursOk || ordersOk) : (hoursOk && ordersOk);
        if (!hasH && !hasO) ok = hours >= minH;
        st = ok ? 'present' : 'invalid';
      }
    }
    st = mergedPastLateStatus(st, act, r, i);
    var label = st === 'present' ? 'Present' : (st === 'invalid' ? 'Invalid' : (st === 'late' ? 'Late' : (st === 'off' ? 'Off' : 'Absent')));
    var cls = st === 'present' ? 'lmu-blue'
      : (st === 'invalid' || st === 'late' ? 'lmu-orange'
        : (st === 'off' ? 'lmu-grey' : 'lmu-red'));
    return rosterMergedCardHtml(r, i, {
      cls: cls + ' ro-act-card',
      label: label,
      showPills: true,
      hours: hours,
      orders: orders,
      login: act.login || '',
      logout: act.logout || '',
      readonly: true,
      attrs: 'data-ro-act="1" data-ro-status="' + esc(st) + '"'
    });
  }
  function todayLiveCardHtml(r) {
    var riderId = r && r.id;
    var payload = actCache.live && actCache.live[String(riderId)];
    if (!payload) {
      // Activities have not loaded yet — keep the planned roster cell.
      return '';
    }
    var resolved = payload.resolved || {};
    var st = String(resolved.status || '').toLowerCase();
    var liveShifts = resolved.shifts || [];
    // No duty and no meaningful live status → show roster cell instead of fake Upcoming.
    if (st === 'unmarked' || (st === 'upcoming' && (!liveShifts || !liveShifts.length))) {
      return '';
    }
    st = mergedTodayLateStatus(st, resolved, r);
    var editable = RO.can_edit_live_manual ? '1' : '0';
    var bootJson = JSON.stringify({
      rider_id: payload.rider_id,
      name: payload.name,
      date: payload.date,
      resolved: payload.resolved
    });
    var label = liveStatusLabel(st);
    var cls = liveLateCardClass(st, resolved);
    if (String(st || '').toLowerCase() === 'late') cls += ' lmu-late';
    var card = rosterMergedCardHtml(r, ti, {
      cls: cls,
      label: label,
      showPills: !!resolved.show_line2,
      hours: resolved.online_hours != null ? resolved.online_hours : 0,
      orders: resolved.orders != null ? resolved.orders : 0,
      login: resolved.login_display || '',
      logout: resolved.logout_display || '',
      attrs: 'data-lmu-card="1"'
    });
    if (!card) {
      card = payload.card_html || '<div class="lmu-card lmu-none ro-merged"><b>No live data</b></div>';
    }
    return '<div class="ro-lmu" data-lmu-row="1" data-rider-db-id="' + riderId + '" data-lmu-editable="' + editable + '">' +
      '<textarea class="lmu-row-payload" hidden>' + esc(bootJson) + '</textarea>' +
      '<div class="lax-att-cell lmu-open" data-lmu-open="1" data-lmu-editable="' + editable + '">' +
      card +
      '</div></div>';
  }
  function activityExtrasHtml(r, i) {
    var key = ymd(dateOf(i));
    if (i === ti) return todayLiveCardHtml(r);
    if (i < ti) {
      var act = (actCache.activities[String(r.id)] || {})[key] || null;
      return pastCardHtml(act, r, i);
    }
    return '';
  }
  function dayStackInnerHtml(r, i) {
    var o = i < ti ? '' : ordersOf(r, i);
    var multi = shiftsOf(r, i);
    var extras = activityExtrasHtml(r, i);
    var v = val(r, i);
    var st = statusMeta(v);
    // Real activity/attendance for that day → activity block only (not roster).
    if (extras && (extras.indexOf('lmu-card') >= 0 || extras.indexOf('ro-lmu') >= 0 || extras.indexOf('ro-act-card') >= 0)) {
      return extras;
    }
    if (st) {
      return '<span class="az-blk ' + st.key + '" data-i="' + i + '">' +
        '<div class="ro-merge-top"><b>' + esc(st.label) + '</b>' +
        (o ? '<span class="az-ord">📦 ' + o + '</span>' : '') +
        '</div>' +
        (st.label === 'Week off' ? '<span class="az-subline">Unavailable</span>' : '') +
        '</span>';
    }
    if (multi && multi.count > 0) {
      var ord = o ? '<span class="az-ord">📦 ' + o + '</span>' : '';
      return '<span class="az-blk tshift' + (multi.under_min ? ' under-min' : '') + '" data-i="' + i + '" data-multi="1">' +
        multiCellHtml(multi, ord) +
        '</span>';
    }
    if (!v) {
      return '<span class="az-empty" data-i="' + i + '">' +
        '<span class="az-blank">+</span>' +
        (o ? '<span class="az-ord e">📦 ' + o + '</span>' : '') +
        '</span>';
    }
    return '<span class="az-blk ' + cls(v) + '" data-i="' + i + '">' +
      '<div class="ro-merge-top"><b>' + esc(isShift(v) ? short(v) : v) + '</b>' +
      (o ? '<span class="az-ord">📦 ' + o + '</span>' : '') +
      '</div>' +
      '</span>';
  }
  function fetchActivities(force) {
    if (!RO.urls || !RO.urls.activities) return Promise.resolve();
    var days = rangeDays();
    if (!days.length) return Promise.resolve();
    var from = ymd(dateOf(days[0]));
    var to = ymd(dateOf(days[days.length - 1]));
    var pageIds = (RO.riders || []).map(function (r) { return String(r.id); }).sort().join(',');
    var projKey = rosterProjectParam() || 'all';
    var key = projKey + '|' + from + '|' + to + '|' + pageIds;
    if (!force && actCache.key === key) return Promise.resolve(actCache);
    var url = RO.urls.activities + (RO.urls.activities.indexOf('?') >= 0 ? '&' : '?') +
      'project_id=' + encodeURIComponent(rosterProjectParam() || '0') +
      '&from=' + encodeURIComponent(from) +
      '&to=' + encodeURIComponent(to);
    if (pageIds) url += '&rider_ids=' + encodeURIComponent(pageIds);
    return fetch(url, { headers: { Accept: 'application/json', 'X-Requested-With': 'XMLHttpRequest' } })
      .then(function (res) { return res.json().then(function (json) { return { ok: res.ok, json: json }; }); })
      .then(function (pack) {
        if (!pack.ok) return;
        actCache.key = key;
        actCache.today = pack.json.today || actCache.today;
        actCache.live = pack.json.live || {};
        actCache.activities = pack.json.activities || {};
        return actCache;
      })
      .catch(function () { /* keep prior cache */ });
  }

  function patchActivityCells(hostPanel) {
    var root = hostPanel || panel;
    var daysNow = rangeDays();
    var from = daysNow.length ? ymd(dateOf(daysNow[0])) : '';
    var to = daysNow.length ? ymd(dateOf(daysNow[daysNow.length - 1])) : '';
    var pageIds = (RO.riders || []).map(function (r) { return String(r.id); }).sort().join(',');
    var key = (RO.project_id ? String(RO.project_id) : 'all') + '|' + from + '|' + to + '|' + pageIds;
    if (actCache.key !== key) return;
    var windowOrders = 0;
    root.querySelectorAll('tr[data-id]').forEach(function (tr) {
      var rid = tr.getAttribute('data-id');
      var rider = riderById(rid) || { id: rid };
      tr.querySelectorAll('td.day').forEach(function (td) {
        var day = td.getAttribute('data-day');
        if (!day) return;
        var idx = dayIndex(parseYmd(day));
        // Only rewrite today + past cells (live/activity merge); future stays roster-only.
        if (idx > ti) return;
        var stack = td.querySelector('.ro-day-stack');
        if (!stack) return;
        stack.innerHTML = dayStackInnerHtml(rider, idx);
      });
      // Orders column: include past activity + today live once overlay is loaded.
      var tot = ordersTotal(rider, daysNow);
      windowOrders += tot;
      var ordTd = tr.querySelector('td.ordc');
      if (ordTd) {
        ordTd.innerHTML = tot > 0
          ? '<span class="az-ord-total">📦 ' + esc(String(tot)) + '</span>'
          : '<span class="az-ord-total is-zero">0</span>';
      }
    });
    var sumOrd = root.querySelector('tr.az-sum td.ordc b');
    if (sumOrd) sumOrd.textContent = windowOrders.toLocaleString('en-US');
  }
  function val(r, i) {
    var key = ymd(dateOf(i));
    var v = r.cells && r.cells[key];
    return v == null || v === '' ? '' : v;
  }
  function ordersOf(r, i) {
    var key = ymd(dateOf(i));
    var rid = String(r && r.id != null ? r.id : '');
    // Past days: attendance boot omits orders — use rider activities overlay.
    if (i < ti) {
      var act = actCache.activities && actCache.activities[rid] && actCache.activities[rid][key];
      if (act && act.orders != null && act.orders !== '') return Number(act.orders) || 0;
      return '';
    }
    // Today: prefer live resolved orders when the overlay has loaded.
    if (i === ti) {
      var live = actCache.live && actCache.live[rid];
      var resolved = live && live.resolved;
      if (resolved && resolved.orders != null && resolved.orders !== '') {
        return Number(resolved.orders) || 0;
      }
    }
    // Today/future boot from attendance.total_orders.
    var boot = r.orders && r.orders[key];
    if (boot !== '' && boot != null) return Number(boot) || 0;
    return '';
  }
  function ordersTotal(r, days) {
    var total = 0;
    (days || rangeDays()).forEach(function (i) {
      var o = ordersOf(r, i);
      if (o !== '' && o != null) total += Number(o) || 0;
    });
    return total;
  }
  function activeRiders() { return RO.riders.slice(); }
  function maxOff() {
    if (RO.max_off != null) return Math.max(0, Number(RO.max_off) || 0);
    return Math.ceil((Number(RO.active_count) || activeRiders().length) / 7);
  }
  function woCount(day, exceptId) {
    if (!day) return 0;
    var counts = RO.week_off_counts || null;
    if (counts && Object.prototype.hasOwnProperty.call(counts, day)) {
      var n = Number(counts[day]) || 0;
      if (exceptId) {
        var ex = riderById(exceptId);
        if (ex && ex.week_off_day === day) n = Math.max(0, n - 1);
      }
      return n;
    }
    return activeRiders().filter(function (r) {
      return r.week_off_day === day && +r.id !== +exceptId;
    }).length;
  }
  function sumCell(i, list) {
    var act = list || activeRiders();
    var c = act.filter(function (r) {
      return hasMultiShifts(r, i) || isShift(val(r, i));
    }).length;
    var under = underMinCount(i, act);
    var minH = RO.min_hours_per_day || 11;
    return '<div class="efd-day">' +
      '<div class="n">' + c + '<small>/' + act.length + '</small></div>' +
      '<div class="u' + (under === 0 ? ' ok' : '') + '" title="' + under + ' riders under ' + minH + 'h">' + under + '</div>' +
      '</div>';
  }
  function activeFilterCount() {
    var n = 0;
    if (insightKey && insightKey !== 'total') n++;
    if (filters.fleet) n++;
    if (filters.designation) n++;
    if (filters.favourite) n++;
    if (filters.assignment || pill) n++;
    if (filters.off_day) n++;
    if (filters.break_time) n++;
    if (filters.rider_id) n++;
    if (filters.date_from || filters.date_to) n++;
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
    if (customRangeActive()) return rangeDays();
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
    if (key === 'off') return statusNorm(v) === 'week off';
    if (key === 'blank') return !v && !hasMultiShifts(r, fd);
    if (key === 'other') return !!(v && !isShift(v) && statusNorm(v) !== 'week off' && !hasMultiShifts(r, fd));
    return statusNorm(v) === statusNorm(key);
  }
  function destroySelect2ById(id) {
    var $ = window.jQuery;
    var sel = document.getElementById(id);
    if (!$ || !$.fn || !$.fn.select2 || !sel) return;
    var $el = $(sel);
    if ($el.hasClass('select2-hidden-accessible')) {
      try { $el.select2('destroy'); } catch (e) {}
    }
    $el.next('.select2-container').remove();
  }
  function destroyRiderSelect2() {
    destroySelect2ById('roFRider');
  }
  function destroyFilterMultiSelect2() {
    destroySelect2ById('roFProject');
    destroySelect2ById('roFJob');
  }
  function initFilterMultiSelect2() {
    var $ = window.jQuery;
    var drawer = document.getElementById('roFilterSidebar');
    if (!$ || !$.fn || !$.fn.select2) return;
    destroyFilterMultiSelect2();
    ['roFProject', 'roFJob'].forEach(function (id) {
      var sel = document.getElementById(id);
      if (!sel) return;
      $(sel).select2({
        width: '100%',
        closeOnSelect: false,
        allowClear: true,
        placeholder: sel.getAttribute('data-placeholder') || (id === 'roFProject' ? 'All projects' : 'All jobs'),
        dropdownParent: $(drawer || document.body)
      });
    });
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
    var source = (RO.rider_options && RO.rider_options.length) ? RO.rider_options : (RO.riders || []);
    source.slice().sort(function (a, b) {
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
    if (insightIdSet && !insightIdSet[String(r.id)]) return false;
    if (filters.rider_id && String(r.id) !== String(filters.rider_id)) return false;
    if (q && !(norm(r.name).indexOf(norm(q)) > -1 || norm(r.rider_id).indexOf(norm(q)) > -1)) return false;
    if (filters.favourite && !r.favourite) return false;
    if (filters.fleet && String(r.fleet_supervisor || '') !== filters.fleet) return false;
    var jobFilters = splitFilterList(filters.designation);
    if (jobFilters.length && jobFilters.indexOf(String(r.designation || '')) === -1) return false;
    if (filters.off_day === '__none__' && r.week_off_day) return false;
    if (filters.off_day && filters.off_day !== '__none__' && r.week_off_day !== filters.off_day) return false;
    if (filters.break_time === '__none__' && r.break_time) return false;
    if (filters.break_time === '__any__' && !r.break_time) return false;
    if (filters.break_time && filters.break_time !== '__none__' && filters.break_time !== '__any__' && r.break_time !== filters.break_time) return false;
    var assignKey = filters.assignment || pill;
    var v = val(r, fd) || '';
    if (!matchAssignment(v, assignKey, r, fd)) return false;

    var scan = filterScanDays(fd);

    if (filters.under_min) {
      var underOk = false;
      for (var ui = 0; ui < scan.length; ui++) {
        if (riderHasUnderMinOnDay(r, scan[ui])) { underOk = true; break; }
      }
      if (!underOk) return false;
    }

    if (liveStatusFilterActive() && liveCacheReady()) {
      if (liveStatusFilters.indexOf(riderLiveDisplayStatus(r)) === -1) return false;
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
    var $ = window.jQuery;
    var fleet = document.getElementById('roFFleet');
    var proj = document.getElementById('roFProject');
    var job = document.getElementById('roFJob');
    var fav = document.getElementById('roFFav');
    var from = document.getElementById('roFDateFrom');
    var to = document.getElementById('roFDateTo');
    var under = document.getElementById('roFUnderMin');
    if (fleet) fleet.value = filters.fleet || '';
    if (proj) {
      var selectedIds = selectedProjectIds();
      Array.prototype.forEach.call(proj.options, function (opt) {
        opt.selected = selectedIds.indexOf(opt.value) !== -1;
      });
    }
    if (job) {
      var selectedJobs = splitFilterList(filters.designation);
      Array.prototype.forEach.call(job.options, function (opt) {
        opt.selected = selectedJobs.indexOf(opt.value) !== -1;
      });
    }
    if (fav) fav.checked = !!filters.favourite;
    fillRiderOptions();
    initFilterMultiSelect2();
    if ($ && proj && $(proj).hasClass('select2-hidden-accessible')) $(proj).trigger('change.select2');
    if ($ && job && $(job).hasClass('select2-hidden-accessible')) $(job).trigger('change.select2');
    if (from) from.value = filters.date_from || '';
    if (to) to.value = filters.date_to || '';
    if (under) under.checked = !!filters.under_min;
  }
  function selectedMultiValues(sel) {
    var $ = window.jQuery;
    if (!sel) return [];
    if ($ && $(sel).hasClass('select2-hidden-accessible')) {
      var raw = $(sel).val();
      if (!raw) return [];
      return (Array.isArray(raw) ? raw : [raw]).map(function (v) { return String(v || ''); }).filter(Boolean);
    }
    return Array.prototype.map.call(sel.selectedOptions || [], function (opt) { return opt.value; }).filter(Boolean);
  }
  function readFilterForm() {
    var $ = window.jQuery;
    var fleet = document.getElementById('roFFleet');
    var job = document.getElementById('roFJob');
    var fav = document.getElementById('roFFav');
    var rider = document.getElementById('roFRider');
    var from = document.getElementById('roFDateFrom');
    var to = document.getElementById('roFDateTo');
    var under = document.getElementById('roFUnderMin');
    filters.fleet = fleet ? (fleet.value || '') : '';
    filters.designation = selectedMultiValues(job).join(',');
    filters.favourite = !!(fav && fav.checked);
    if (rider && $ && $(rider).hasClass('select2-hidden-accessible')) {
      filters.rider_id = String($(rider).val() || '');
    } else {
      filters.rider_id = rider ? String(rider.value || '') : '';
    }
    filters.date_from = from ? (from.value || '') : '';
    filters.date_to = to ? (to.value || '') : '';
    if (filters.date_from && filters.date_to && filters.date_from > filters.date_to) {
      var swapDate = filters.date_from;
      filters.date_from = filters.date_to;
      filters.date_to = swapDate;
    }
    if (filters.date_from && !filters.date_to) filters.date_to = filters.date_from;
    if (filters.date_to && !filters.date_from) filters.date_from = filters.date_to;
    filters.hour = '';
    filters.under_min = !!(under && under.checked);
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
      // Week-off marks clear confirmed shifts for that day (server does the same).
      if (statusNorm(cells[k]) === 'week off' && rider.shifts) {
        delete rider.shifts[k];
      }
    });
  }

  function render() {
    var days = rangeDays();
    var a = dateOf(days[0] || 0);
    var b = dateOf(days[days.length - 1] || 0);
    var fd = focusIdx(days);
    var MX = maxOff();
    var insightCards = Array.isArray(RO.insight_cards) ? RO.insight_cards : [];
    var bannerActiveCount = (function () {
      if (insightCards.length) {
        for (var ci = 0; ci < insightCards.length; ci++) {
          if (String(insightCards[ci].key || '') === 'total') {
            return Number(insightCards[ci].count || 0);
          }
        }
      }
      return Number(RO.active_count || activeRiders().length || 0);
    })();
    var online = Math.max(0, bannerActiveCount - MX);

    function cnt(fn) {
      return RO.riders.filter(function (r) { return fn(val(r, fd) || '', r); }).length;
    }
    var P = [
      ['', bannerActiveCount, 'Total Riders'],
      ['shift', cnt(function (v, r) { return hasMultiShifts(r, fd) || isShift(v); }), 'On Shift'],
      ['off', cnt(function (v) { return statusNorm(v) === 'week off'; }), 'Week Off'],
      ['other', cnt(function (v, r) { return v && !isShift(v) && statusNorm(v) !== 'week off' && !hasMultiShifts(r, fd); }), 'Suspended / Other'],
      ['blank', cnt(function (v, r) { return !v && !hasMultiShifts(r, fd); }), 'Not Marked']
    ];
    var projName = RO.project_name || 'Activities';
    var mod = { '': 'is-warning', shift: 'is-success', off: 'is-warning', other: 'is-danger', blank: '' };
    var crumbHtml =
      '<span class="nb-wave-banner__crumb">Rider Activities</span>' +
      '<span class="nb-wave-banner__crumb-sep" aria-hidden="true">/</span>' +
      '<span class="nb-wave-banner__crumb">Live Activities</span>' +
      '<span class="nb-wave-banner__crumb-sep" aria-hidden="true">/</span>' +
      '<span class="nb-wave-banner__crumb is-current">Roster</span>';

    var statsHtml = insightCards.length
      ? insightCards.map(function (card) {
          var key = String(card.key || '');
          var count = Number(card.count || 0);
          var label = String(card.label || card.title || 'Metric');
          var on = insightKey === key || (!insightKey && key === 'total');
          var title = String(card.title || label);
          return '<a class="nb-wave-banner__stat ro-insight ' + (card.class || '') + (on ? ' is-on' : '') +
            '" href="#" data-insight="' + esc(key) + '" title="' + esc(title) + '">' +
            '<div class="nb-wave-banner__stat-value">' + count.toLocaleString('en-US') + '</div>' +
            '<div class="nb-wave-banner__stat-label">' + esc(label) + '</div>' +
            '</a>';
        }).join('')
      : P.map(function (x) {
          return '<a class="nb-wave-banner__stat ro-pf ' + (mod[x[0]] || '') + (pill === x[0] ? ' is-on' : '') +
            '" href="#" data-f="' + x[0] + '" title="' + esc(x[2]) + '">' +
            '<div class="nb-wave-banner__stat-value">' + x[1].toLocaleString('en-US') + '</div>' +
            '<div class="nb-wave-banner__stat-label">' + esc(x[2]) + '</div>' +
            '</a>';
        }).join('');

    var html = '';
    html += '<div class="nb-wave-stack">' +
      '<div class="nb-wave-banner" id="roStatsBanner" aria-label="Activities stats">' +
      '<div class="nb-wave-banner__brand">' +
      '<div class="nb-wave-banner__ico" aria-hidden="true"><i class="ti ti-calendar-stats"></i></div>' +
      '<div>' +
      '<h2 class="nb-wave-banner__title">' + esc(projName) + ' Activities</h2>' +
      '<p class="nb-wave-banner__sub nb-wave-banner__crumbs">' + crumbHtml + '</p>' +
      '</div></div>' +
      '<div class="nb-wave-banner__stats">' + statsHtml + '</div></div>';

    var lbl = (view === 'm' && !customRangeActive())
      ? fmt(a, { month: 'short', year: 'numeric' })
      : (fmt(a, { day: 'numeric', month: 'short' }) + '–' + fmt(b, { day: 'numeric', month: 'short' }));
    html += '<section class="sheet ro-sheet">' +
      '<div class="ro-tools ro-tools--one">' +
      '<div class="ro-pj' + (projOpen ? ' open' : '') + '">' +
      '<button type="button" class="pjb"><svg width="13" height="13" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2" stroke-linecap="round"><path d="M3 21h18M5 21V7l7-4 7 4v14M9 21v-5h6v5"/></svg>' +
      esc(projectButtonLabel()) +
      ' <svg width="10" height="10" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="3"><path d="m6 9 6 6 6-6"/></svg></button>' +
      '<div class="pjm"><div class="pjh">Projects</div>' +
      (function () {
        var selectedIds = selectedProjectIds();
        var allOn = selectedIds.length === 0;
        var htmlProjects = '<div class="pjrow' + (allOn ? ' on' : '') + '">' +
          '<label class="pji"><input type="checkbox" class="pjck" data-p=""' + (allOn ? ' checked' : '') + '> All Projects <small>combined</small></label></div>';
        htmlProjects += (RO.projects || []).map(function (p) {
          var selected = allOn || selectedIds.indexOf(String(p.id)) !== -1;
          var row = '<div class="pjrow' + (selected && !allOn ? ' on' : '') + '">' +
            '<label class="pji"><input type="checkbox" class="pjck" data-p="' + p.id + '"' + (selected ? ' checked' : '') + '> ' + esc(p.name) +
            ' <small>' + (p.has_roster ? 'roster' : 'no roster') + '</small></label>';
          if (RO.can_import && RO.urls && (RO.urls.unifiedImport || RO.urls.advancedImport || RO.urls.liveImport)) {
            row += '<a class="mimp" href="#" data-import-p="' + p.id + '" title="Import for ' + esc(p.name) + '">' +
              '<i class="ti ti-upload"></i> Import</a>';
          }
          return row + '</div>';
        }).join('');
        htmlProjects += '<div class="pjft"><button type="button" class="pjapply" data-apply="projects">Apply</button></div>';
        return htmlProjects;
      })() +
      '</div></div>' +
      '<div class="ro-job' + (jobOpen ? ' open' : '') + '" title="Filter by job / designation">' +
      '<button type="button" class="ro-job-btn" aria-label="Job"><span class="ro-job-lbl">Job</span> ' + esc(jobButtonLabel()) +
      ' <svg width="10" height="10" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="3"><path d="m6 9 6 6 6-6"/></svg></button>' +
      '<div class="pjm ro-job-menu"><div class="pjh">Jobs</div>' +
      (function () {
        var selectedJobs = splitFilterList(filters.designation);
        var allJobs = selectedJobs.length === 0;
        var htmlJobs = '<div class="pjrow' + (allJobs ? ' on' : '') + '">' +
          '<label class="pji"><input type="checkbox" class="jobck" data-job=""' + (allJobs ? ' checked' : '') + '> All jobs</label></div>';
        htmlJobs += (RO.job_options || []).map(function (opt) {
          var val = String(opt.value || opt.label || '');
          var lab = String(opt.label || opt.value || '');
          if (!val) return '';
          var on = allJobs || selectedJobs.indexOf(val) !== -1;
          return '<div class="pjrow' + (on && !allJobs ? ' on' : '') + '"><label class="pji"><input type="checkbox" class="jobck" data-job="' + esc(val) + '"' + (on ? ' checked' : '') + '> ' + esc(lab) + '</label></div>';
        }).join('');
        htmlJobs += '<div class="pjft"><button type="button" class="pjapply" data-apply="jobs">Apply</button></div>';
        return htmlJobs;
      })() +
      '</div></div>' +
      (currentDateVisible()
        ? ('<div class="ro-job ro-status' + (statusOpen ? ' open' : '') + '" title="Filter by live status">' +
          '<button type="button" class="ro-status-btn" aria-label="Status"><span class="ro-job-lbl">Status</span> ' + esc(statusButtonLabel()) +
          ' <svg width="10" height="10" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="3"><path d="m6 9 6 6 6-6"/></svg></button>' +
          '<div class="pjm ro-job-menu"><div class="pjh">Live status</div>' +
          (function () {
            var allStatuses = liveStatusFilters.length === 0;
            var htmlStatuses = '<div class="pjrow' + (allStatuses ? ' on' : '') + '">' +
              '<label class="pji"><input type="checkbox" class="statusck" data-status=""' + (allStatuses ? ' checked' : '') + '> All statuses</label></div>';
            htmlStatuses += liveStatusOptions().map(function (opt) {
              var on = allStatuses || liveStatusFilters.indexOf(opt[0]) !== -1;
              return '<div class="pjrow' + (on && !allStatuses ? ' on' : '') + '"><label class="pji"><input type="checkbox" class="statusck" data-status="' + esc(opt[0]) + '"' + (on ? ' checked' : '') + '> ' + esc(opt[1]) + '</label></div>';
            }).join('');
            htmlStatuses += '<div class="pjft"><button type="button" class="pjapply" data-apply="statuses">Apply</button></div>';
            return htmlStatuses;
          })() +
          '</div></div>')
        : '') +
      '<span class="ro-lim" title="Max riders off on any one day = active riders ÷ 7, rounded up">Max off/day: <b>' + MX + '</b> · Online: <b>' + online + '</b></span>' +
      '<div class="seg ro-seg" role="tablist" aria-label="Date window">' +
      [['w', '1 Week'], ['15', '15 Days'], ['m', 'Full Month']].map(function (x) {
        return '<button type="button" data-v="' + x[0] + '"' + (!customRangeActive() && view === x[0] ? ' class="on"' : '') + '>' + x[1] + '</button>';
      }).join('') +
      '</div>' +
      '<div class="ro-sheet-actions" aria-label="Sheet actions">' +
      '<button type="button" class="rl-btn rl-btn-sm" id="roCopyViewBtn" title="Copy visible roster to clipboard">' +
      '<svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2"><rect x="9" y="9" width="13" height="13" rx="2"/><path d="M5 15H4a2 2 0 0 1-2-2V4a2 2 0 0 1 2-2h9a2 2 0 0 1 2 2v1"/></svg>' +
      'Copy</button>' +
      '<button type="button" class="rl-btn rl-btn-sm" id="roExportViewBtn" title="Export visible roster as CSV">' +
      '<svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2"><path d="M21 15v4a2 2 0 0 1-2 2H5a2 2 0 0 1-2-2v-4"/><path d="M7 10l5 5 5-5"/><path d="M12 15V3"/></svg>' +
      'Export</button>' +
      '</div>' +
      '<div class="range ro-rg" aria-label="Date window navigation">' +
      (view !== 'm' && !customRangeActive()
        ? ('<button type="button" class="nav month pm" title="Previous month">' +
          '<svg width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2"><path d="m11 17-5-5 5-5"/><path d="m18 17-5-5 5-5"/></svg></button>')
        : '') +
      '<button type="button" class="nav prev pv" title="' + (customRangeActive() ? 'Previous range' : (view === '15' || view === '10' ? 'Previous 15 days' : (view === 'w' ? 'Previous week' : 'Previous month'))) + '">' +
      '<svg width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.4"><path d="m15 18-6-6 6-6"/></svg></button>' +
      '<button type="button" class="pill go" title="Go to today">' + esc(lbl) + '</button>' +
      '<button type="button" class="nav next nx" title="' + (customRangeActive() ? 'Next range' : (view === '15' || view === '10' ? 'Next 15 days' : (view === 'w' ? 'Next week' : 'Next month'))) + '">' +
      '<svg width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.4"><path d="m9 18 6-6-6-6"/></svg></button>' +
      (view !== 'm' && !customRangeActive()
        ? ('<button type="button" class="nav month nm" title="Next month">' +
          '<svg width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2"><path d="m13 17 5-5-5-5"/><path d="m6 17 5-5-5-5"/></svg></button>')
        : '') +
      '</div>' +
      '</div>';

    if (!RO.has_roster_data && RO.riders.length === 0) {
      html += '<div class="ro-empty">No roster uploaded' + (RO.project_id ? (' for ' + esc(projName)) : '') +
        ' yet. Use Projects → Import, or assign shifts once riders exist.</div></section></div>';
      panel.innerHTML = html;
      if (window.NbWaveBanner && typeof window.NbWaveBanner.refresh === 'function') {
        window.NbWaveBanner.refresh(panel);
      }
      return;
    }

    var rs = RO.riders.filter(function (r) { return riderMatchesFilters(r, fd); });
    rs.sort(function (x, y) { return (y.favourite ? 1 : 0) - (x.favourite ? 1 : 0); });
    var headerActiveCount = bannerActiveCount || rs.filter(function (r) {
      var lab = String(r.status_label || 'Active').toLowerCase();
      return lab.indexOf('active') !== -1 && lab.indexOf('inactive') === -1;
    }).length;
    var headerOrdersTotal = rs.reduce(function (sum, r) { return sum + ordersTotal(r, days); }, 0);

    html += '<div class="az-grid" data-ro-view="' + esc(view) + '"><table>' +
      '<colgroup><col class="c0"><col class="cst"><col class="cord">' + days.map(function (i) {
        return i === ti ? '<col class="col-tdy">' : '<col class="col-day">';
      }).join('') + '</colgroup>' +
      '<thead><tr><th class="c0">Rider</th><th class="cst">Status</th><th class="cord" title="Orders in visible date window">Orders</th>';
    days.forEach(function (i) {
      var d = dateOf(i), w = d.getDay();
      var isToday = i === ti;
      html += '<th class="dh' + (i < ti ? ' past' : '') + (isToday ? ' today' : '') + (w === 0 || w === 6 ? ' we' : '') +
        '" title="' + (isToday ? 'Today · ' : '') + fmt(d, { weekday: 'long', month: 'long', day: 'numeric', year: 'numeric' }) + '">' +
        '<small>' + fmt(d, { weekday: 'short' }) + ',</small> <span class="mo">' + fmt(d, { month: 'short' }) +
        '</span> <span class="dn">' + d.getDate() + '</span>' +
        '</th>';
    });
    html += '</tr>';
    html += '<tr class="az-sum"><th class="c0" title="Riders on shift out of Active riders">› Work blocks rostered</th>' +
      '<td class="stc"><span class="efd-sum st" title="Active riders in this list"><b>' + headerActiveCount.toLocaleString('en-US') + '</b></span></td>' +
      '<td class="ordc"><span class="efd-sum or" title="Orders in visible window"><b>' + headerOrdersTotal.toLocaleString('en-US') + '</b></span></td>';
    days.forEach(function (i) { html += '<td class="sumc" data-i="' + i + '">' + sumCell(i, rs) + '</td>'; });
    html += '</tr></thead><tbody>';

    rs.forEach(function (r) {
      var initials = esc(ini(r.name) || 'R');
      var avInner = '<span class="az-av-ini">' + initials + '</span>' +
        (r.photo
          ? '<img src="' + esc(r.photo) + '" alt="" loading="lazy" data-rider-photo="' + r.id + '">'
          : '');
      var avCls = 'az-av' + (r.photo ? ' has-img' : '');
      var ordTot = ordersTotal(r, days);
      var desigRaw = String(r.designation || '').trim();
      var desigCls = designationClass(desigRaw);
      var desigHtml = (desigRaw && desigRaw !== '-' && desigCls)
        ? ('<span class="az-desig ' + desigCls + '" title="Designation">' + esc(desigRaw) + '</span>')
        : '';
      html += '<tr data-id="' + r.id + '" data-rider-db-id="' + r.id + '"><td class="c0"><div class="az-who">' +
        '<button class="az-star' + (r.favourite ? ' on' : '') + '" type="button" title="Favourite">★</button>' +
        (r.profile_url
          ? '<a class="' + avCls + '" href="' + esc(r.profile_url) + '" target="_blank" rel="noopener noreferrer" data-ini="' + initials + '">' + avInner + '</a>'
          : '<span class="' + avCls + '" data-ini="' + initials + '">' + avInner + '</span>') +
        '<div class="az-inf"><div class="az-nm">' +
        (r.profile_url ? '<a href="' + esc(r.profile_url) + '" class="hn la-nm-name" target="_blank" rel="noopener noreferrer">' + esc(r.name) + '</a>' : '<span class="n hn la-nm-name">' + esc(r.name) + '</span>') +
        (r.fleet_supervisor ? '<span class="az-fs" title="Fleet supervisor">' + esc(r.fleet_supervisor) + '</span>' : '') +
        '</div><div class="az-id">' + esc(r.rider_id) + '</div>' +
        '<div class="az-off">Off day: <select class="az-wo' + (r.week_off_day && woCount(r.week_off_day) > MX ? ' over' : '') +
        '" title="' + (r.week_off_day ? (woCount(r.week_off_day) + ' of ' + MX + ' riders off on ' + r.week_off_day) : '') + '">' +
        '<option value="">—</option>' +
        DAYS.map(function (x) { return '<option' + (r.week_off_day === x ? ' selected' : '') + '>' + x + '</option>'; }).join('') +
        '</select></div>' + desigHtml + '</div></div></td>' +
        '<td class="stc"><div class="az-st-wrap"><span class="az-st on">' + esc(r.status_label || 'Active') + '</span>' +
        (r.status_days != null
          ? '<small class="az-st-days" title="' + (r.status_changed_at ? ('Status changed on ' + esc(String(r.status_changed_at))) : 'Days in current status') + '">' +
            esc(String(r.status_days)) + ' ' + (Number(r.status_days) === 1 ? 'day' : 'days') + '</small>'
          : '') +
        '</div></td>' +
        '<td class="ordc" title="Orders in visible window">' +
        (ordTot > 0
          ? ('<span class="az-ord-total">📦 ' + esc(String(ordTot)) + '</span>')
          : '<span class="az-ord-total is-zero">0</span>') +
        '</td>';

      days.forEach(function (i) {
        var past = i < ti;
        var cellOpen = '<td class="day' + (past ? ' past' : '') + (i === ti ? ' tdy' : '') + '" data-day="' + ymd(dateOf(i)) + '">';
        html += cellOpen + '<div class="ro-day-stack">' + dayStackInnerHtml(r, i) + '</div></td>';
      });
      html += '</tr>';
    });

    if (!rs.length) {
      html += '<tr><td colspan="' + (days.length + 3) + '" class="ro-empty">' +
        (RO.has_roster_data || RO.riders.length ? 'No associates match' : ('No roster uploaded for ' + esc(projName) + ' yet')) +
        '</td></tr>';
    }
    html += '</tbody></table></div></section></div>';
    panel.innerHTML = html;
    var azGrid = panel.querySelector('.az-grid');
    var headRow = panel.querySelector('.az-grid thead tr:first-child');
    if (azGrid && headRow) {
      azGrid.style.setProperty('--ro-head-h', Math.ceil(headRow.getBoundingClientRect().height) + 'px');
    }
    // 15-day / month: compact day boxes (fit shift text), not full week stretch width.
    if (azGrid && (view !== 'w' || (customRangeActive() && nDays !== 7))) {
      azGrid.setAttribute('data-ro-wide', '1');
      azGrid.style.setProperty('--ro-day-w', wideDayColPx(azGrid) + 'px');
    }
    if (window.NbWaveBanner && typeof window.NbWaveBanner.refresh === 'function') {
      window.NbWaveBanner.refresh(panel);
    }
    bindAvatarFallbacks(panel);
    updateFilterBadge();
    if (projOpen) {
      var pjOpenEl = panel.querySelector('.ro-pj.open');
      if (pjOpenEl) placeProjMenu(pjOpenEl);
    }
    if (jobOpen) {
      var jobOpenEl = panel.querySelector('.ro-job.open:not(.ro-status)');
      if (jobOpenEl) placeProjMenu(jobOpenEl);
    }
    if (statusOpen) {
      var statusOpenEl = panel.querySelector('.ro-status.open');
      if (statusOpenEl) placeProjMenu(statusOpenEl);
    }
    // Defer live/past overlay until after first paint; only patch today/past cells.
    var runOverlay = function () {
      fetchActivities(false).then(function () {
        patchActivityCells(panel);
        if (liveStatusFilterActive() && visibleRiderIds() !== expectedVisibleRiderIds(fd)) {
          render();
        }
      });
    };
    if (typeof requestAnimationFrame === 'function') {
      requestAnimationFrame(function () { setTimeout(runOverlay, 0); });
    } else {
      setTimeout(runOverlay, 0);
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
  /** Resolve start/end selects into absolute minutes (end may cross midnight → +24h). */
  function shiftBounds(startVal, endVal) {
    var start = minutesOfTime(startVal);
    var endRaw = minutesOfTime(endVal);
    var isEod = endVal === '24:00' || endVal === '24:00:00';
    var nextDay = isEod || endRaw <= start;
    var endAbs = isEod ? (24 * 60) : (nextDay ? endRaw + 24 * 60 : endRaw);
    return {
      start: start,
      end: endAbs,
      nextDay: nextDay,
      hours: Math.max(0, endAbs - start) / 60
    };
  }
  function rosterFormMaxShifts() {
    // Starts from 12 AM today; last may end next day. Soft ceiling for UI/API.
    return Math.max(48, parseInt(RO.max_shifts_per_day, 10) || 0);
  }
  function endSelectMinutes(endTime, endNextDay) {
    if (endTime === '24:00' || endTime === '24:00:00' || String(endTime || '').indexOf('23:59') === 0) {
      return 24 * 60;
    }
    var m = minutesOfTime(endTime);
    // Overnight end is still a clock on the next morning (e.g. 2 AM).
    if (endNextDay && m === 0) return 0;
    return m;
  }
  function buildMultiRows(shifts) {
    var max = rosterFormMaxShifts();
    var rows = (shifts && shifts.length) ? shifts.slice() : [];
    return '<div class="az-ms-list">' + rows.map(function (s, idx) {
      var color = SHIFT_COLORS[idx % SHIFT_COLORS.length];
      return '<div class="az-ms-row" data-idx="' + idx + '">' +
        '<div class="az-ms-badge" style="background:' + color + '">' + (idx + 1) + '</div>' +
        '<div class="az-ms-fields">' +
        '<div class="az-ms-times">' +
        '<select class="az-ms-start" aria-label="Start">' + hourOptions(minutesOfTime(s.start_time), false) + '</select>' +
        '<span class="az-ms-dash">–</span>' +
        '<select class="az-ms-end" aria-label="End">' + hourOptions(endSelectMinutes(s.end_time, s.end_next_day), true) + '</select>' +
        '<button type="button" class="az-ms-rm" title="Remove" aria-label="Remove shift"><i class="ti ti-x"></i></button>' +
        '</div>' +
        '<input type="text" class="az-ms-zone" placeholder="Zone (optional)" value="' + esc(s.zone || '') + '">' +
        '</div></div>';
    }).join('') + '</div>' +
      '<button type="button" class="az-ms-add"' + (rows.length >= max ? ' disabled' : '') + '>' +
      '<i class="ti ti-plus"></i> Add shift' +
      (rows.length >= max ? ' <span class="az-ms-max">(max ' + max + ')</span>' : '') + '</button>' +
      '<div class="az-ms-sum"></div>' +
      '<label class="az-ms-repeat" title="Copies these shifts only (not status) to the next days. Week off days are skipped.">' +
      '<span>Apply shifts for</span>' +
      '<input type="number" class="az-ms-days" id="azMsDays" min="1" max="60" value="1" inputmode="numeric">' +
      '<span>day(s)</span>' +
      '</label>' +
      '<p class="az-ms-repeat-hint">Applies to shifts only. Status is set for this day alone. Week off days in the range are left unchanged.</p>' +
      '<button type="button" class="az-ms-save"><i class="ti ti-device-floppy"></i> Save shifts</button>';
  }
  function shiftsForEditor(r, i) {
    var multi = shiftsOf(r, i);
    if (multi && multi.shifts && multi.shifts.length) {
      return multi.shifts.slice();
    }
    // Legacy single clock cell → one editable range (real saved time, not a blank default).
    var v = val(r, i);
    if (isShift(v)) {
      var parts = parseShiftParts(v);
      var h = parseInt(parts.hour, 10);
      var min = parseInt(parts.minute, 10) || 0;
      if (!h || h < 1 || h > 12) return [];
      if (parts.ampm === 'PM' && h < 12) h += 12;
      if (parts.ampm === 'AM' && h === 12) h = 0;
      var startMin = Math.round((h * 60 + min) / 60) * 60;
      var endMin = Math.min(24 * 60, startMin + 4 * 60);
      return [{
        start_time: String(Math.floor(startMin / 60)).padStart(2, '0') + ':00:00',
        end_time: endMin >= 24 * 60
          ? '24:00'
          : (String(Math.floor(endMin / 60)).padStart(2, '0') + ':00:00'),
        zone: ''
      }];
    }
    // Status / empty day: no pre-filled shift — user adds via + Add shift.
    return [];
  }
  function refreshMultiSummary() {
    if (!pop || !popState) return;
    var rows = [...pop.querySelectorAll('.az-ms-row')];
    var total = 0;
    var ok = true;
    var overnight = false;
    var prevEndSameDay = null;
    rows.forEach(function (row) {
      var startVal = row.querySelector('.az-ms-start').value;
      var endVal = row.querySelector('.az-ms-end').value;
      var b = shiftBounds(startVal, endVal);
      if (b.hours <= 0) ok = false;
      // Overlap only on the roster calendar day (overnight tail is next morning).
      if (prevEndSameDay !== null && b.start < prevEndSameDay) ok = false;
      total += b.hours;
      if (b.nextDay) overnight = true;
      prevEndSameDay = Math.min(b.end, 24 * 60);
    });
    var sum = pop.querySelector('.az-ms-sum');
    if (sum) {
      if (!rows.length) {
        sum.textContent = 'No shifts yet — use + Add shift';
      } else {
        sum.textContent = rows.length + ' shift' + (rows.length === 1 ? '' : 's') +
          ' · ' + Math.round(total * 100) / 100 + 'h' +
          (overnight ? ' · ends next day' : '') +
          (ok ? '' : ' · invalid');
      }
    }
    var save = pop.querySelector('.az-ms-save');
    if (save) save.disabled = !ok || rows.length < 1;
    var daysEl = pop.querySelector('#azMsDays');
    if (daysEl) daysEl.disabled = rows.length < 1;
  }
  function openPop(el, r, i) {
    tip.style.display = 'none';
    // Past days are view-only: show activity detail, never the shift/status editor.
    if (i < ti) {
      var pastCard = el && el.closest ? el.closest('.ro-act-card') : null;
      if (pastCard) openPastActivities(pastCard);
      else toast('Past days are view only');
      return;
    }
    var v = val(r, i);
    var d = dateOf(i);
    var station = RO.station || '';
    var multi = shiftsOf(r, i);
    var editorShifts = shiftsForEditor(r, i);
    var eyebrow = 'ADD WORK BLOCK';
    var title = r.name;
    var sub = fmt(d, { weekday: 'short', month: 'short', day: 'numeric' }) + (station ? (' · ' + station) : '');
    var ico = 'ti-calendar-plus';
    if (v || (multi && multi.count)) {
      if ((multi && multi.count) || isShift(v)) {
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

    var multiBlock = '<div class="az-multi az-sec" id="azMultiBlock">' +
      '<div class="az-sec-ttl">Shifts</div>' +
      buildMultiRows(editorShifts) +
      '</div>';

    var isToday = i === ti;
    var livePayload = isToday && actCache.live ? (actCache.live[String(r.id)] || null) : null;
    var liveRes = (livePayload && livePayload.resolved) || {};
    var liveStatus = liveRes.live_status || null;
    var liveOnlineHmm = (function () {
      var mins = liveRes.online_minutes;
      if (mins == null) return '';
      mins = Math.max(0, Math.round(Number(mins) || 0));
      return Math.floor(mins / 60) + ':' + String(mins % 60).padStart(2, '0');
    })();
    var liveOrders = liveRes.orders != null ? liveRes.orders : (ordersOf(r, i) || '');
    var liveBlock = '';
    if (isToday && RO.can_edit_live_manual) {
      liveBlock =
        '<div class="az-sec az-live-sec" id="azLiveBlock">' +
        '<div class="az-sec-ttl">Live today · Online · Orders</div>' +
        '<div class="az-live-btns" role="group" aria-label="Live now">' +
        '<button type="button" class="az-live-btn' + (liveStatus === 'online' ? ' on g' : '') + '" data-live="online">Online</button>' +
        '<button type="button" class="az-live-btn' + (liveStatus === 'offline' ? ' on r' : '') + '" data-live="offline">Offline</button>' +
        '<button type="button" class="az-live-btn' + (!liveStatus ? ' on gy' : '') + '" data-live="">Not set</button>' +
        '</div>' +
        '<div class="az-live-grid">' +
        '<label>Online time (h:mm)<input type="text" id="azLiveOnline" value="' + esc(liveOnlineHmm) + '" placeholder="3:12 or 3.2"></label>' +
        '<label>Orders<input type="number" id="azLiveOrders" min="0" value="' + esc(String(liveOrders === '' ? '' : liveOrders)) + '" placeholder="0"></label>' +
        '<label>Exact login time<input type="text" id="azLiveExact" readonly value="' + esc(liveRes.login_display || '—') + '" title="From Live login time (import or online calc)"></label>' +
        '</div>' +
        '<div class="az-live-calc" id="azLiveCalc"></div>' +
        '</div>';
    }

    pop.innerHTML = '<div class="hd nb-wave-banner nb-wave-modal az-pop-wave" id="azPopWave">' + head +
      '<button type="button" class="btn-close" aria-label="Close"></button></div>' +
      '<div class="az-body">' +
      multiBlock + liveBlock +
      '<div class="az-sec az-status-sec">' +
      '<div class="az-sec-ttl">Status</div>' +
      '<div class="lst">' +
      STATUS_TYPES.map(function (t) {
        var on = t[0] === v;
        return '<button type="button" class="it' + (on ? ' on' : '') + '" data-status="' + esc(t[0]) + '"' +
          (on ? ' title="Click again to clear status"' : '') + '>' +
          '<i style="border-color:' + t[2] + ';background:' + (on ? t[2] : 'transparent') + '"></i>' +
          '<span>' + t[0] + '</span></button>';
      }).join('') +
      '</div></div>' +
      '<div class="ft"><button type="button" class="un"' + ((v || (multi && multi.count)) ? '' : ' disabled') + '><i class="ti ti-trash"></i> Unassign work block</button></div>' +
      '</div>';
    popState = { r: r, i: i, live_status: liveStatus };
    pop.classList.add('show');
    if (window.NbWaveBanner && typeof window.NbWaveBanner.refresh === 'function') {
      window.NbWaveBanner.refresh(document.getElementById('azPopWave'));
    }
    bindAzLiveControls();
    var bb = el.getBoundingClientRect();
    var left = Math.min(bb.left, innerWidth - 360);
    var top = bb.bottom + 8;
    if (top + 520 > innerHeight - 8) top = Math.max(8, bb.top - 520);
    pop.style.left = left + 'px';
    pop.style.top = top + 'px';
    refreshMultiSummary();
  }

  function parseAzOnline(v) {
    v = String(v || '').trim();
    if (!v) return null;
    var m = /^(\d+):(\d{1,2})$/.exec(v);
    if (m) return parseInt(m[1], 10) * 60 + parseInt(m[2], 10);
    if (!isNaN(parseFloat(v))) return Math.round(parseFloat(v) * 60);
    return null;
  }
  function refreshAzLiveExact() {
    if (!pop || !popState) return;
    var onlineEl = pop.querySelector('#azLiveOnline');
    var exactEl = pop.querySelector('#azLiveExact');
    var calcEl = pop.querySelector('#azLiveCalc');
    if (!exactEl) return;
    var live = popState.live_status || null;
    var mins = parseAzOnline(onlineEl && onlineEl.value);
    var exactLbl = '—';
    if (live === 'online' && mins != null) {
      var login = new Date(Date.now() - mins * 60000);
      exactLbl = login.toLocaleTimeString('en-US', {
        hour: 'numeric',
        minute: '2-digit',
        timeZone: RO.ops_timezone || undefined
      });
      if (calcEl) {
        calcEl.innerHTML = '🕒 Now − ' + Math.floor(mins / 60) + ':' + String(mins % 60).padStart(2, '0') +
          ' h online = logged in at <b>' + esc(exactLbl) + '</b>';
      }
    } else if (calcEl) {
      calcEl.textContent = live === 'online'
        ? 'Enter online time to calculate exact login time.'
        : 'Set Live to Online + online time to get exact login time.';
    }
    exactEl.value = exactLbl;
  }
  function bindAzLiveControls() {
    if (!pop || !pop.querySelector('#azLiveBlock')) return;
    pop.querySelectorAll('.az-live-btn').forEach(function (b) {
      b.onclick = function () {
        popState.live_status = b.getAttribute('data-live') || null;
        pop.querySelectorAll('.az-live-btn').forEach(function (x) {
          x.classList.remove('on', 'g', 'r', 'gy');
        });
        b.classList.add('on', b.getAttribute('data-live') === 'online' ? 'g'
          : (b.getAttribute('data-live') === 'offline' ? 'r' : 'gy'));
        refreshAzLiveExact();
      };
    });
    var onlineEl = pop.querySelector('#azLiveOnline');
    if (onlineEl) onlineEl.oninput = refreshAzLiveExact;
    refreshAzLiveExact();
  }
  function snapshotAzLiveDetails() {
    if (!pop || !popState || popState.i !== ti || !RO.can_edit_live_manual) return null;
    var onlineEl = pop.querySelector('#azLiveOnline');
    var ordersEl = pop.querySelector('#azLiveOrders');
    if (!onlineEl && !ordersEl) return null;
    return {
      riderId: popState.r && popState.r.id,
      live_status: popState.live_status || null,
      online_time: onlineEl ? onlineEl.value : null,
      online_minutes: parseAzOnline(onlineEl && onlineEl.value),
      orders_manual: ordersEl && ordersEl.value !== '' ? parseInt(ordersEl.value, 10) : null
    };
  }
  function saveAzLiveDetails(r, snap) {
    snap = snap || snapshotAzLiveDetails();
    if (!snap || !RO.can_edit_live_manual) return Promise.resolve();
    var boot = window.LMU_BOOT || {};
    if (!boot.saveUrl) return Promise.resolve();
    var riderId = (r && r.id) || snap.riderId;
    if (!riderId) return Promise.resolve();
    var url = String(boot.saveUrl).replace('__RIDER__', encodeURIComponent(String(riderId)));
    var body = {
      date: ymd(today),
      live_status: snap.live_status || null,
      online_time: snap.online_time,
      online_minutes: snap.online_minutes,
      orders_manual: snap.orders_manual
    };
    return fetch(url, {
      method: 'POST',
      headers: {
        'Content-Type': 'application/json',
        Accept: 'application/json',
        'X-CSRF-TOKEN': RO.csrf,
        'X-Requested-With': 'XMLHttpRequest'
      },
      body: JSON.stringify(body)
    }).then(function (res) {
      return res.json().then(function (j) {
        if (!res.ok) throw new Error(j.message || 'Live save failed');
        if (j && j.resolved) {
          actCache.live = actCache.live || {};
          actCache.live[String(riderId)] = j;
        }
        return j;
      });
    });
  }
  function setVal(v, opts) {
    if (!popState || busy) return;
    opts = opts || {};
    var keepShifts = !!opts.keepShifts;
    var r = popState.r, i = popState.i;
    var existing = shiftsOf(r, i);
    if (!keepShifts && existing && existing.count > 0) {
      if (!confirm('Remove ' + existing.count + ' shifts for this day?')) return;
    }
    var liveSnap = (i === ti) ? snapshotAzLiveDetails() : null;
    pop.classList.remove('show');
    popState = null;
    busy = true;
    var cellPid = riderProjectId(r);
    if (!cellPid) {
      toast('Select a project for this rider first', true);
      return;
    }
    post(RO.urls.cell, {
      project_id: cellPid,
      rider_id: r.id,
      date: ymd(dateOf(i)),
      value: v,
      range_end: RO.range_end,
      keep_shifts: keepShifts ? 1 : 0
    }).then(function (j) {
      applyCells(r, j.cells);
      if (j.shifts && j.shifts.date) {
        if (!r.shifts) r.shifts = {};
        if (keepShifts && j.shifts.payload && j.shifts.payload.count > 0) {
          r.shifts[j.shifts.date] = j.shifts.payload;
        } else if (keepShifts && existing && existing.count > 0) {
          r.shifts[j.shifts.date] = existing;
        } else {
          r.shifts[j.shifts.date] = j.shifts.payload;
        }
      } else if (existing && !keepShifts) {
        if (!r.shifts) r.shifts = {};
        delete r.shifts[ymd(dateOf(i))];
      }
      var prevOff = r.week_off_day || '';
      if (j.settings) {
        r.week_off_day = j.settings.week_off_day;
        r.break_time = j.settings.break_time;
      }
      if (!RO.week_off_counts) RO.week_off_counts = {};
      if (prevOff !== (r.week_off_day || '')) {
        if (prevOff) RO.week_off_counts[prevOff] = Math.max(0, (Number(RO.week_off_counts[prevOff]) || 0) - 1);
        if (r.week_off_day) RO.week_off_counts[r.week_off_day] = (Number(RO.week_off_counts[r.week_off_day]) || 0) + 1;
      }
      RO.has_roster_data = true;
      var liveSave = liveSnap ? saveAzLiveDetails(r, liveSnap) : Promise.resolve();
      return liveSave.then(function () { return j; });
    }).then(function (j) {
      render();
      toast(j.toast || 'Saved');
    }).catch(function (err) {
      showDlg(err.message || 'Could not save', 'Can\'t save');
      render();
    }).finally(function () { busy = false; });
  }

  function saveMultiShifts() {
    if (!popState || busy || !RO.urls.shifts) return;
    var r = popState.r, i = popState.i;
    var shiftPid = riderProjectId(r);
    if (!shiftPid) {
      toast('Select a project for this rider first', true);
      return;
    }
    var dbId = r && r.id != null ? String(r.id) : '';
    if (!dbId || dbId === '0' || dbId === '__RIDER__') {
      showDlg('Rider id is missing. Refresh the page and try again.', 'Rider not found');
      return;
    }
    var date = ymd(dateOf(i));
    if (!/^\d{4}-\d{2}-\d{2}$/.test(date) || date.indexOf('1970-') === 0) {
      showDlg('Invalid day selected. Refresh the page and try again.', 'Can\'t save shifts');
      return;
    }
    var payload = [];
    pop.querySelectorAll('.az-ms-row').forEach(function (row) {
      var start = row.querySelector('.az-ms-start').value;
      var end = row.querySelector('.az-ms-end').value;
      var b = shiftBounds(start, end);
      payload.push({
        start_time: start.length === 5 ? start + ':00' : start,
        end_time: end === '24:00' ? '24:00' : (end.length === 5 ? end + ':00' : end),
        end_next_day: !!b.nextDay,
        zone: (row.querySelector('.az-ms-zone').value || '').trim() || null
      });
    });
    var url = String(RO.urls.shifts)
      .split('__RIDER__').join(encodeURIComponent(dbId))
      .split('__DATE__').join(encodeURIComponent(date));
    if (url.indexOf('__RIDER__') !== -1 || url.indexOf('__DATE__') !== -1 || url.indexOf('undefined') !== -1) {
      showDlg('Could not build save URL. Refresh the page and try again.', 'Can\'t save');
      return;
    }
    // Guard against swapped path segments (…/date/riderId/shifts).
    var pathBits = url.split('/');
    var dateIdx = pathBits.indexOf(date);
    var riderIdx = pathBits.indexOf(dbId);
    if (dateIdx !== -1 && riderIdx !== -1 && dateIdx < riderIdx) {
      showDlg('Save URL looks wrong. Hard-refresh the page (Ctrl+F5) and try again.', 'Can\'t save shifts');
      return;
    }
    var daysEl = pop.querySelector('#azMsDays');
    var applyDays = daysEl ? parseInt(daysEl.value, 10) : 1;
    if (!isFinite(applyDays) || applyDays < 1) applyDays = 1;
    if (applyDays > 60) applyDays = 60;
    var liveSnap = snapshotAzLiveDetails();
    busy = true;
    fetch(url, {
      method: 'PUT',
      headers: {
        'Content-Type': 'application/json',
        'Accept': 'application/json',
        'X-CSRF-TOKEN': RO.csrf,
        'X-Requested-With': 'XMLHttpRequest'
      },
      body: JSON.stringify({
        project_id: shiftPid,
        rider_id: +dbId,
        date: date,
        shifts: payload,
        apply_days: applyDays
      })
    }).then(function (res) {
      return res.json().then(function (j) {
        if (!res.ok) throw new Error((j && j.message) || 'Save failed');
        return j;
      }).catch(function (parseErr) {
        if (!res.ok) throw new Error('Could not save shifts. Please refresh and try again.');
        throw parseErr;
      });
    })
      .then(function (j) {
        applyCells(r, j.cells);
        if (!r.shifts) r.shifts = {};
        if (j.shifts_by_date && typeof j.shifts_by_date === 'object') {
          Object.keys(j.shifts_by_date).forEach(function (ymdKey) {
            r.shifts[ymdKey] = j.shifts_by_date[ymdKey];
          });
        } else {
          r.shifts[date] = j.shifts;
        }
        RO.has_roster_data = true;
        return saveAzLiveDetails(r, liveSnap).then(function () { return j; });
      }).then(function (j) {
        pop.classList.remove('show');
        popState = null;
        render();
        toast(j.toast || 'Shifts saved');
      }).catch(function (err) {
        showDlg(err.message || 'Could not save shifts', 'Can\'t save shifts');
      }).finally(function () { busy = false; });
  }

  panel.addEventListener('click', function (e) {
    var t = e.target;
    if (t.closest('#roExportViewBtn')) {
      e.preventDefault();
      exportVisibleRoster();
      return;
    }
    if (t.closest('#roCopyViewBtn')) {
      e.preventDefault();
      copyVisibleRoster();
      return;
    }
    var insight = t.closest('.ro-insight');
    if (insight && panel.contains(insight)) {
      e.preventDefault();
      var nextKey = insight.getAttribute('data-insight') || '';
      if (!nextKey || nextKey === 'total' || nextKey === insightKey) {
        insightKey = '';
        insightIdSet = null;
        softNavigate(rosterQueryUrl({ insight_card: '', page: '1' }).toString(), true);
      } else {
        insightKey = nextKey;
        insightIdSet = null;
        softNavigate(rosterQueryUrl({ insight_card: nextKey, page: '1' }).toString(), true);
      }
      return;
    }
    var pf = t.closest('.ro-pf');
    if (pf && panel.contains(pf)) {
      e.preventDefault();
      pill = pf.getAttribute('data-f') || '';
      filters.assignment = pill;
      var assignSel = document.getElementById('roFAssign');
      if (assignSel) assignSel.value = pill;
      softNavigate(rosterQueryUrl({ assignment: pill || '', page: '1' }).toString(), true);
      return;
    }
    if (t.closest('.ro-seg button, .seg.ro-seg button')) {
      var nextView = t.closest('button').dataset.v;
      if (!nextView || (nextView === view && !customRangeActive())) return;
      // Week / 15-day / month clear any from/to dates and take the window back.
      filters.date_from = '';
      filters.date_to = '';
      view = nextView;
      var focusI = (ti >= 0 && ti < nDays) ? ti : Math.max(0, Math.min(nDays - 1, start));
      var focusDate = (ti >= 0 && ti < nDays) ? today : dateOf(focusI);
      softNavigate(rosterQueryUrl({
        date: ymd(focusDate),
        date_from: '',
        date_to: '',
        page: '1'
      }).toString(), true);
      return;
    }
    if (t.closest('.ro-rg .pv, .range .pv')) { applyStep(-1); return; }
    if (t.closest('.ro-rg .nx, .range .nx')) { applyStep(1); return; }
    if (t.closest('.ro-rg .pm, .range .pm')) { applyMonthJump(-1); return; }
    if (t.closest('.ro-rg .nm, .range .nm')) { applyMonthJump(1); return; }
    if (t.closest('.ro-rg .go, .range .go')) {
      if (customRangeActive()) {
        filters.date_from = '';
        filters.date_to = '';
        softNavigate(rosterQueryUrl({ date: ymd(today), date_from: '', date_to: '', page: '1' }).toString(), true);
        return;
      }
      if (ti < 0 || ti >= nDays) {
        reloadAt(today);
        return;
      }
      start = centeredStart(ti);
      syncUrl(today);
      render();
      return;
    }
    if (t.closest('.ro-pj .pjb')) {
      e.preventDefault();
      e.stopPropagation();
      projOpen = !projOpen;
      jobOpen = false;
      statusOpen = false;
      var pj = panel.querySelector('.ro-pj');
      var jobClose = panel.querySelector('.ro-job:not(.ro-status)');
      var statusClose = panel.querySelector('.ro-status');
      if (jobClose) jobClose.classList.remove('open');
      if (statusClose) statusClose.classList.remove('open');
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
      var importPid = imp.getAttribute('data-import-p') || String(RO.project_id || '');
      var unifiedBase = (RO.urls && (RO.urls.unifiedImport || RO.urls.liveImport || RO.urls.advancedImport))
        ? String(RO.urls.unifiedImport || RO.urls.liveImport || RO.urls.advancedImport).split('#')[0]
        : '';
      var impUrl;
      if (unifiedBase) {
        try {
          var uniNav = new URL(unifiedBase, window.location.origin);
          if (importPid) {
            uniNav.searchParams.set('customer_id', String(importPid));
            uniNav.searchParams.set('project_id', String(importPid));
          }
          uniNav.searchParams.set('from_roster', '1');
          if (!uniNav.searchParams.get('module')) {
            uniNav.searchParams.set('module', 'rider');
          }
          impUrl = uniNav.pathname + uniNav.search;
        } catch (err) {
          impUrl = unifiedBase;
          if (importPid) {
            impUrl += (impUrl.indexOf('?') > -1 ? '&' : '?') +
              'customer_id=' + encodeURIComponent(importPid) +
              '&project_id=' + encodeURIComponent(importPid) +
              '&module=rider&from_roster=1';
          }
        }
      } else {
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
    if (t.closest('.ro-pj .pjck, .ro-pj .pji')) {
      e.stopPropagation();
      return;
    }
    if (t.closest('.pjapply[data-apply="projects"]')) {
      e.preventDefault();
      e.stopPropagation();
      applyProjectChecks();
      return;
    }
    if (t.closest('.ro-job-btn')) {
      e.preventDefault();
      e.stopPropagation();
      jobOpen = !jobOpen;
      projOpen = false;
      statusOpen = false;
      var jobWrap = panel.querySelector('.ro-job:not(.ro-status)');
      var pjClose = panel.querySelector('.ro-pj');
      var statusCloseJob = panel.querySelector('.ro-status');
      if (pjClose) pjClose.classList.remove('open');
      if (statusCloseJob) statusCloseJob.classList.remove('open');
      if (jobWrap) {
        jobWrap.classList.toggle('open', jobOpen);
        if (jobOpen) placeProjMenu(jobWrap);
      }
      return;
    }
    if (t.closest('.ro-status-btn')) {
      e.preventDefault();
      e.stopPropagation();
      statusOpen = !statusOpen;
      projOpen = false;
      jobOpen = false;
      var statusWrap = panel.querySelector('.ro-status');
      var pjCloseStatus = panel.querySelector('.ro-pj');
      var jobCloseStatus = panel.querySelector('.ro-job:not(.ro-status)');
      if (pjCloseStatus) pjCloseStatus.classList.remove('open');
      if (jobCloseStatus) jobCloseStatus.classList.remove('open');
      if (statusWrap) {
        statusWrap.classList.toggle('open', statusOpen);
        if (statusOpen) placeProjMenu(statusWrap);
      }
      return;
    }
    if (t.closest('.ro-job .jobck, .ro-job .pji')) {
      e.stopPropagation();
      return;
    }
    if (t.closest('.pjapply[data-apply="jobs"]')) {
      e.preventDefault();
      e.stopPropagation();
      applyJobChecks();
      return;
    }
    if (t.closest('.ro-status .statusck, .ro-status .pji')) {
      e.stopPropagation();
      return;
    }
    if (t.closest('.pjapply[data-apply="statuses"]')) {
      e.preventDefault();
      e.stopPropagation();
      applyStatusChecks();
      return;
    }

    var sb = t.closest('.az-star');
    if (sb) {
      var tr = sb.closest('tr');
      var r = riderById(tr.getAttribute('data-id'));
      if (!r || busy) return;
      var favPid = riderProjectId(r);
      if (!favPid) {
        toast('Select a project first', true);
        return;
      }
      busy = true;
      post(RO.urls.favourite, { project_id: favPid, rider_id: r.id }).then(function (j) {
        r.favourite = !!j.favourite;
        render();
      }).catch(function (err) {
        toast(err.message || 'Could not save favourite', true);
      }).finally(function () { busy = false; });
      return;
    }

    // Today live badges: live-activities-manual handles click=detail / dblclick=edit.
    var mergeShift = t.closest('.ro-merge-shift[data-ro-shift="1"]');
    if (mergeShift) {
      if (mergeShift.closest('[data-lmu-open]')) return;
      if (e.detail > 1) return;
      e.preventDefault();
      e.stopPropagation();
      var msRider = riderById(mergeShift.closest('tr').getAttribute('data-id'));
      showShiftTip(mergeShift, msRider, +mergeShift.dataset.i);
      return;
    }

    var blk = t.closest('.az-blk, .az-empty');
    if (blk) {
      if (e.detail > 1) return;
      var dayI = +blk.dataset.i;
      e.preventDefault();
      e.stopPropagation();
      if (dayI < ti) {
        var pastAct = blk.closest('td.day') && blk.closest('td.day').querySelector('.ro-act-card');
        if (pastAct) openPastActivities(pastAct);
        else toast('Past days are view only');
        return;
      }
      // Future / today roster cells: single click = detail tip.
      showShiftTip(blk, riderById(blk.closest('tr').getAttribute('data-id')), dayI);
    }
  });

  panel.addEventListener('dblclick', function (e) {
    var t = e.target;
    var mergeShift = t.closest('.ro-merge-shift[data-ro-shift="1"]');
    if (mergeShift) {
      if (mergeShift.closest('[data-lmu-open]')) return;
      e.preventDefault();
      e.stopPropagation();
      tip.style.display = 'none';
      openPop(mergeShift, riderById(mergeShift.closest('tr').getAttribute('data-id')), +mergeShift.dataset.i);
      return;
    }
    var blk = t.closest('.az-blk, .az-empty');
    if (!blk) return;
    var dayI = +blk.dataset.i;
    e.preventDefault();
    e.stopPropagation();
    if (dayI < ti) {
      toast('Past days are view only');
      return;
    }
    tip.style.display = 'none';
    openPop(blk, riderById(blk.closest('tr').getAttribute('data-id')), dayI);
  });

  var woPending = null;
  function getWoDlg() {
    return document.getElementById('az-wo-dlg');
  }
  function ensureWoDlg() {
    var woDlg = getWoDlg();
    if (!woDlg) {
      woDlg = document.createElement('div');
      woDlg.id = 'az-wo-dlg';
      woDlg.setAttribute('aria-hidden', 'true');
      woDlg.innerHTML =
        '<div class="bx">' +
        '<div class="hd"><span>Set off day</span>' +
        '<button type="button" class="az-x" aria-label="Close">×</button></div>' +
        '<div class="bd">' +
        '<p class="az-wo-lead">Apply <b id="azWoDayLbl">—</b> as Week off for:</p>' +
        '<label class="az-wo-opt"><input type="radio" name="azWoScope" value="1" checked><span>This week only</span></label>' +
        '<label class="az-wo-opt"><input type="radio" name="azWoScope" value="n"><span>Next</span>' +
        '<input type="number" id="azWoWeeks" min="1" max="52" value="4" class="az-wo-weeks"><span>weeks</span></label>' +
        '<p class="az-wo-hint">Past days are skipped. Preferred off day is updated either way.</p>' +
        '</div>' +
        '<div class="ft">' +
        '<button type="button" class="az-wo-cancel">Cancel</button>' +
        '<button type="button" class="az-wo-ok">Apply</button>' +
        '</div></div>';
      document.body.appendChild(woDlg);
    }
    bindWoDlg(woDlg);
    return woDlg;
  }
  function bindWoDlg(woDlg) {
    if (!woDlg) return;
    // Soft-nav remount clears prior onEl listeners — always rebind for this mount.
    if (woDlg.getAttribute('data-wo-bound') === '1') return;
    woDlg.setAttribute('data-wo-bound', '1');
    onEl(woDlg, 'click', function (e) {
      var dlg = getWoDlg();
      if (!dlg) return;
      if (e.target === dlg || e.target.closest('.az-wo-cancel, .az-x')) {
        closeWoDlg(true);
        return;
      }
      if (!e.target.closest('.az-wo-ok') || !woPending) return;
      var scope = dlg.querySelector('input[name="azWoScope"]:checked');
      var weeks = 1;
      if (scope && scope.value === 'n') {
        var weeksInp = document.getElementById('azWoWeeks');
        weeks = Math.max(1, Math.min(52, parseInt(weeksInp && weeksInp.value, 10) || 4));
      }
      var pending = woPending;
      woPending = null;
      closeWoDlg(false);
      saveWeekOff(pending.r, pending.woPid, pending.day, weeks, pending.fromDate);
    });
    onEl(document.getElementById('azWoWeeks'), 'focus', function () {
      var dlg = getWoDlg();
      var scopeN = dlg && dlg.querySelector('input[name="azWoScope"][value="n"]');
      if (scopeN) scopeN.checked = true;
    });
  }
  function closeWoDlg(revert) {
    var woDlg = getWoDlg();
    if (woDlg) {
      woDlg.classList.remove('show');
      woDlg.setAttribute('aria-hidden', 'true');
    }
    if (revert && woPending && woPending.select) {
      woPending.select.value = woPending.prev || '';
    }
    woPending = null;
  }
  function weekdayNameOf(d) {
    return ['Sunday', 'Monday', 'Tuesday', 'Wednesday', 'Thursday', 'Friday', 'Saturday'][d.getDay()];
  }
  function saveWeekOff(r, woPid, day, weeks, fromDate) {
    busy = true;
    return post(RO.urls.weekOff, {
      project_id: woPid,
      rider_id: r.id,
      week_off_day: day || null,
      from_date: fromDate || ymd(today),
      range_end: RO.range_end,
      weeks: weeks
    }).then(function (j) {
      applyCells(r, j.cells);
      var prevOff = r.week_off_day || '';
      if (j.settings) {
        r.week_off_day = j.settings.week_off_day;
        r.break_time = j.settings.break_time;
      }
      if (!RO.week_off_counts) RO.week_off_counts = {};
      if (prevOff) RO.week_off_counts[prevOff] = Math.max(0, (Number(RO.week_off_counts[prevOff]) || 0) - 1);
      var nextOff = r.week_off_day || '';
      if (nextOff) RO.week_off_counts[nextOff] = (Number(RO.week_off_counts[nextOff]) || 0) + 1;
      RO.has_roster_data = true;
      render();
      toast(j.toast || 'Saved');
    }).catch(function (err) {
      showDlg(err.message || 'Could not save', 'Can\'t save');
      render();
    }).finally(function () { busy = false; });
  }
  function openWoDlg(selectEl, r, woPid, day, prev, opts) {
    opts = opts || {};
    var woDlg = ensureWoDlg();
    if (!woDlg) {
      if (selectEl) selectEl.value = prev || '';
      return;
    }
    woPending = {
      select: selectEl || null,
      r: r,
      woPid: woPid,
      day: day,
      prev: prev,
      fromDate: opts.fromDate || ymd(today)
    };
    var lbl = document.getElementById('azWoDayLbl');
    if (lbl) lbl.textContent = day;
    var scopeWeek = woDlg.querySelector('input[name="azWoScope"][value="1"]');
    var scopeN = woDlg.querySelector('input[name="azWoScope"][value="n"]');
    var weeksInp = document.getElementById('azWoWeeks');
    if (scopeWeek) scopeWeek.checked = true;
    if (scopeN) scopeN.checked = false;
    if (weeksInp) weeksInp.value = '4';
    // Open after the current click finishes so the same click cannot dismiss it.
    window.setTimeout(function () {
      var dlg = getWoDlg();
      if (!dlg || !woPending) return;
      dlg.classList.add('show');
      dlg.setAttribute('aria-hidden', 'false');
    }, 0);
  }
  ensureWoDlg();

  panel.addEventListener('change', function (e) {
    var projectCheck = e.target.closest('.ro-pj .pjck');
    if (projectCheck) {
      syncProjectChecks(projectCheck);
      return;
    }
    var jobCheck = e.target.closest('.ro-job:not(.ro-status) .jobck');
    if (jobCheck) {
      syncJobChecks(jobCheck);
      return;
    }
    var statusCheck = e.target.closest('.ro-status .statusck');
    if (statusCheck) {
      syncStatusChecks(statusCheck);
      return;
    }
    var s = e.target.closest('.az-wo');
    if (!s || busy) return;
    var r = riderById(s.closest('tr').getAttribute('data-id'));
    if (!r) return;
    var woPid = riderProjectId(r);
    if (!woPid) {
      toast('Select a project for this rider first', true);
      render();
      return;
    }
    var prev = r.week_off_day || '';
    var day = s.value || '';
    if (!day) {
      saveWeekOff(r, woPid, null, 0);
      return;
    }
    openWoDlg(s, r, woPid, day, prev);
  });

  onEl(pop, 'click', function (e) {
    if (e.target.closest('.btn-close, .az-x')) {
      e.preventDefault();
      pop.classList.remove('show');
      return;
    }
    if (e.target.closest('.az-body, .az-multi')) e.stopPropagation();
    if (e.target.closest('.az-ms-add')) {
      e.preventDefault();
      var max = rosterFormMaxShifts();
      var wrap = document.getElementById('azMultiBlock');
      if (!wrap) return;
      var list = wrap.querySelector('.az-ms-list') || wrap;
      var existing = [...list.querySelectorAll('.az-ms-row')];
      if (existing.length >= max) {
        toast('Maximum ' + max + ' shifts for this day', true);
        return;
      }
      // Next block starts when the previous one ends on today's clock (capped at midnight).
      var start = 0;
      if (existing.length) {
        var lastRow = existing[existing.length - 1];
        var lastBounds = shiftBounds(
          lastRow.querySelector('.az-ms-start').value,
          lastRow.querySelector('.az-ms-end').value
        );
        start = Math.min(24 * 60, lastBounds.end);
      }
      if (start >= 24 * 60) {
        toast('Cannot add another shift — previous block already ends at/after midnight. Starts must be today (from 12 AM).', true);
        return;
      }
      var endAbs = start + 4 * 60;
      var endSelect = endAbs > 24 * 60 ? (endAbs - 24 * 60) : endAbs;
      if (endAbs === 24 * 60) endSelect = 24 * 60;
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
        '<select class="az-ms-end" aria-label="End">' + hourOptions(endSelect, true) + '</select>' +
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
        var maxRm = rosterFormMaxShifts();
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
    var it = e.target.closest('.it');
    if (it) {
      e.preventDefault();
      e.stopPropagation();
      var statusVal = (it.getAttribute('data-status') || it.getAttribute('data-v') || '').trim();
      // Clicking the active status again clears status only — shifts stay.
      if (it.classList.contains('on')) {
        setVal('', { keepShifts: true });
        return;
      }
      // Week off → same preferred-off dialog (this week / next N weeks + capacity rules).
      if (statusNorm(statusVal) === 'week off') {
        if (!popState || busy) return;
        var rWo = popState.r;
        var iWo = popState.i;
        var woPidForm = riderProjectId(rWo);
        if (!woPidForm) {
          toast('Select a project for this rider first', true);
          return;
        }
        var dayDate = dateOf(iWo);
        var dayName = weekdayNameOf(dayDate);
        var prevWo = rWo.week_off_day || '';
        var fromYmd = ymd(dayDate);
        pop.classList.remove('show');
        popState = null;
        openWoDlg(null, rWo, woPidForm, dayName, prevWo, { fromDate: fromYmd });
        return;
      }
      if (statusVal) setVal(statusVal);
      return;
    }
    if (e.target.closest('.un')) setVal('');
  });
  onEl(pop, 'change', function (e) {
    if (e.target.closest('.az-ms-row')) refreshMultiSummary();
  });
  onDoc('click', function (e) {
    if (!pop.contains(e.target) && !e.target.closest('.az-blk, .az-empty') && !e.target.closest('.az-shift-tip') && !e.target.closest('.ro-merge-shift')) pop.classList.remove('show');
    if (tip.style.display !== 'none' && !e.target.closest('.az-shift-tip') && !e.target.closest('.az-blk, .az-empty') && !e.target.closest('.ro-merge-shift')) {
      tip.style.display = 'none';
    }
    if (projOpen && !e.target.closest('.ro-pj')) {
      projOpen = false;
      var pj = panel.querySelector('.ro-pj');
      if (pj) pj.classList.remove('open');
    }
    if (jobOpen && !e.target.closest('.ro-job:not(.ro-status)')) {
      jobOpen = false;
      var jobMenu = panel.querySelector('.ro-job:not(.ro-status)');
      if (jobMenu) jobMenu.classList.remove('open');
    }
    if (statusOpen && !e.target.closest('.ro-status')) {
      statusOpen = false;
      var statusMenu = panel.querySelector('.ro-status');
      if (statusMenu) statusMenu.classList.remove('open');
    }
  });

  // Click popover for roster day badges (hover removed — click = detail, dblclick = edit)
  function showShiftTip(el, r, i) {
    if (!r || i == null || isNaN(i)) { tip.style.display = 'none'; return; }
    var s = shiftsOf(r, i);
    var v = val(r, i);
    var d = dateOf(i);
    var editable = i >= ti;
    var editHint = editable ? '<div class="az-tip-ft">Double-click to edit</div>' : '';
    var dayLbl = fmt(d, { weekday: 'short', day: '2-digit', month: 'short' });
    if (!s || !s.count) {
      tip.innerHTML = '<div class="az-tip-nm">' + esc(r.name) + '</div>' +
        '<div class="az-tip-d">' + dayLbl + '</div>' +
        '<div class="az-tip-meta">' + esc(v || 'No shifts scheduled') + '</div>' +
        editHint;
      tip.style.display = 'block';
      var bb0 = el.getBoundingClientRect();
      tip.style.left = Math.min(bb0.left, innerWidth - 250) + 'px';
      var top0 = bb0.bottom + 8;
      if (top0 + tip.offsetHeight > innerHeight - 8) top0 = Math.max(8, bb0.top - tip.offsetHeight - 8);
      tip.style.top = top0 + 'px';
      return;
    }
    var bars = (s.shifts || []).map(function (sh, idx) {
      var color = SHIFT_COLORS[idx % SHIFT_COLORS.length];
      return '<div class="az-tip-bar" style="background:' + color + '">' +
        '<span>' + clockShort(sh.start_time) + '–' + clockShort(sh.end_time, sh.end_next_day) + '</span>' +
        '<span>' + esc(sh.zone_code || '') + '</span></div>' +
        '<div class="az-tip-meta">Shift ' + (sh.shift_no || (idx + 1)) + ' · ' + esc(sh.zone || '—') + ' · ' + sh.hours + 'h</div>';
    }).join('');
    tip.innerHTML = '<div class="az-tip-nm">' + esc(r.name) + '</div>' +
      '<div class="az-tip-d">' + dayLbl + ' · Confirmed shifts</div>' +
      bars +
      (s.under_min ? ('<div class="az-tip-warn">⚠ Short by ' + Math.round(((s.min_hours || 11) - s.total_hours) * 10) / 10 + 'h — rider needs ' + (s.min_hours || 11) + 'h total</div>') : '') +
      '<div class="az-tip-ft">' + s.count + ' shifts · Total ' + s.total_hours + 'h' +
      (editable ? ' · Double-click to edit' : '') + '</div>';
    tip.style.display = 'block';
    var bb = el.getBoundingClientRect();
    var left = Math.min(bb.left, innerWidth - 250);
    var top = bb.bottom + 8;
    if (top + tip.offsetHeight > innerHeight - 8) top = Math.max(8, bb.top - tip.offsetHeight - 8);
    tip.style.left = left + 'px';
    tip.style.top = top + 'px';
  }
  function wideDayColPx(grid) {
    // Snug width for shift labels (e.g. "2 PM – 2 AM +1"); avoid week-column empty side space.
    var stickyW = 261 + 64 + 58;
    var weekDayW = Math.max(100, Math.floor(((grid && grid.clientWidth) || 900) - stickyW) / 7);
    var fit = 114;
    return Math.max(100, Math.min(weekDayW, fit));
  }
  onWin('resize', function () {
    var grid = panel && panel.querySelector('.az-grid[data-ro-wide="1"]');
    if (grid) grid.style.setProperty('--ro-day-w', wideDayColPx(grid) + 'px');
    if (!projOpen) return;
    var pj = panel.querySelector('.ro-pj.open');
    if (pj) placeProjMenu(pj);
  });
  onWin('scroll', function () {
    if (!projOpen) return;
    var pj = panel.querySelector('.ro-pj.open');
    if (pj) placeProjMenu(pj);
  }, true);
  onEl(dlg, 'click', function (e) {
    if (e.target === dlg || e.target.closest('button')) dlg.classList.remove('show');
  });

  if (search) {
    if (q) search.value = q;
    var searchTimer = null;
    onEl(search, 'input', function () {
      q = search.value || '';
      clearTimeout(searchTimer);
      searchTimer = setTimeout(function () {
        softNavigate(rosterQueryUrl({ q: q || '', page: '1' }).toString(), true);
      }, 400);
    });
  }

  (function bindPager() {
    var wrap = document.getElementById('roPagerWrap');
    if (!wrap) return;
    onEl(wrap, 'change', function (e) {
      if (!e.target || e.target.id !== 'rlPerPage') return;
      var url = rosterQueryUrl({ per_page: e.target.value, page: '1' });
      softNavigate(url.toString(), true);
    });
    onEl(wrap, 'click', function (e) {
      var a = e.target.closest('a.rl-pg[href]');
      if (!a || !wrap.contains(a)) return;
      if (e.defaultPrevented) return;
      if (e.button !== 0 || e.metaKey || e.ctrlKey || e.shiftKey || e.altKey) return;
      var href = a.getAttribute('href');
      if (!href || href.charAt(0) === '#') return;
      e.preventDefault();
      softNavigate(href, true);
    });
  })();

  (function bindFilterSidebar() {
    var btn = document.getElementById('roFilterBtn');
    var ov = document.getElementById('roFilterOv');
    var closeBtn = document.getElementById('roFilterClose');
    var form = document.getElementById('roFilterForm');
    var resetBtn = document.getElementById('roFilterReset');
    onEl(btn, 'click', openFilterSidebar);
    onEl(closeBtn, 'click', closeFilterSidebar);
    onEl(ov, 'click', closeFilterSidebar);
    onEl(resetBtn, 'click', function () {
      filters = emptyFilters();
      pill = '';
      insightKey = '';
      insightIdSet = null;
      q = '';
      if (search) search.value = '';
      var proj = document.getElementById('roFProject');
      if (proj) {
        var selectedIds = selectedProjectIds();
        Array.prototype.forEach.call(proj.options, function (opt) {
          opt.selected = opt.value !== '' && selectedIds.indexOf(opt.value) !== -1;
        });
      }
      syncFilterForm();
      closeFilterSidebar();
      var url = rosterQueryUrl({
        fleet: '', designation: '', favourite: '', assignment: '', off_day: '', break_time: '',
        rider_id: '', date_from: '', date_to: '', hour: '', under_min: '',
        q: '', insight_card: '', page: '1'
      });
      softNavigate(url.toString(), true);
    });
    onEl(form, 'submit', function (e) {
      e.preventDefault();
      var proj = document.getElementById('roFProject');
      var nextProjects = selectedMultiValues(proj);
      readFilterForm();
      closeFilterSidebar();
      var url = rosterQueryUrl({
        page: '1',
        date: filters.date_from || RO.date || ''
      });
      if (nextProjects.length) url.searchParams.set('project_id', nextProjects.join(','));
      else url.searchParams.delete('project_id');
      if (!filters.date_from) url.searchParams.delete('date_from');
      if (!filters.date_to) url.searchParams.delete('date_to');
      softNavigate(url.toString(), true);
    });
    onDoc('keydown', function (e) {
      if (e.key === 'Escape') closeFilterSidebar();
    });
  })();

  var cur = null, tm = null;
  function hideHoverCard() {
    clearTimeout(tm);
    cur = null;
    if (!hc) return;
    hc.classList.remove('show');
    hc.setAttribute('aria-hidden', 'true');
  }
  function placeHoverCard(tr) {
    var r = riderById(tr.getAttribute('data-id'));
    if (!r || !hc) return;
    var nameEl = hc.querySelector('.bd .n');
    var idEl = hc.querySelector('.bd .id');
    var ph = hc.querySelector('.ph');
    if (nameEl) nameEl.textContent = r.name || '—';
    if (idEl) {
      var code = String(r.rider_id || '').trim();
      idEl.textContent = code;
      idEl.style.display = code ? '' : 'none';
    }
    var initials = esc(ini(r.name) || 'R');
    ph.innerHTML = '<div class="in">' + initials + '</div>' +
      (r.photo ? '<img src="' + esc(r.photo) + '" alt="">' : '');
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
    // Anchor beside the avatar so the card does not cover the name row awkwardly.
    var anchor = tr.querySelector('.az-av') || tr.querySelector('.az-who') || tr;
    var bb = anchor.getBoundingClientRect();
    hc.classList.add('show');
    hc.setAttribute('aria-hidden', 'false');
    var cardW = hc.offsetWidth || 220;
    var cardH = hc.offsetHeight || 280;
    var left = bb.right + 10;
    if (left + cardW > innerWidth - 8) {
      left = Math.max(8, bb.left - cardW - 10);
    }
    var top = bb.top;
    if (top + cardH > innerHeight - 8) {
      top = Math.max(8, innerHeight - cardH - 8);
    }
    if (top < 8) top = 8;
    hc.style.left = Math.round(left) + 'px';
    hc.style.top = Math.round(top) + 'px';
  }
  panel.addEventListener('mouseover', function (e) {
    // Only the profile avatar opens the enlarged photo / info card — not the whole rider column.
    var av = e.target.closest('.az-av');
    if (!av || !panel.contains(av)) return;
    var tr = av.closest('tr');
    if (!tr || cur === tr) return;
    cur = tr;
    clearTimeout(tm);
    tm = setTimeout(function () { placeHoverCard(tr); }, 160);
  });
  panel.addEventListener('mouseout', function (e) {
    var av = e.target.closest('.az-av');
    if (!av || !panel.contains(av)) return;
    var to = e.relatedTarget;
    if (to && (av.contains(to) || (hc && hc.contains(to)))) return;
    hideHoverCard();
  });
  onEl(hc, 'mouseleave', hideHoverCard);
  onDoc('scroll', function (e) {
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
    var closeImp = function () { impBox.classList.remove('show'); };
    onEl(impClose, 'click', closeImp);
    var impX = document.getElementById('roImpX');
    onEl(impX, 'click', closeImp);
    onEl(impBox, 'click', function (e) { if (e.target === impBox) closeImp(); });
  }
  if (impForm) {
    onEl(impForm, 'submit', function (e) {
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
        else softNavigate(window.location.href, false);
      }).catch(function (err) {
        toast(err.message || 'Import failed', true);
      });
    });
  }

  if (location.hash === '#roster') {
    try { history.replaceState(null, '', location.pathname + location.search + '#roster'); } catch (e) {}
  }

  function openPastActivities(card) {
    var td = card.closest('td.day');
    var tr = card.closest('tr[data-id]');
    if (!td || !tr) return;
    var rid = tr.getAttribute('data-id');
    var day = td.getAttribute('data-day');
    var rider = riderById(rid);
    var act = ((actCache.activities || {})[String(rid)] || {})[day] || null;
    var shifts = ((rider && rider.shifts) || {})[day];
    var shiftList = (shifts && shifts.shifts) ? shifts.shifts : [];
    var name = (rider && rider.name) || 'Rider';
    var dayLbl = '';
    try {
      dayLbl = parseYmd(day).toLocaleDateString('en-US', { weekday: 'short', month: 'short', day: 'numeric' }).toUpperCase();
    } catch (err) { dayLbl = day || ''; }
    var status = act ? act.status : null;
    if (act && !status) {
      var h = Number(act.hours || 0);
      var o = Number(act.orders || 0);
      var mh = Number(act.min_hours != null ? act.min_hours : (RO.min_hours_per_day || 11));
      if (h <= 0 && o <= 0) status = 'absent';
      else if (h >= mh) status = 'present';
      else status = 'invalid';
    }
    if (act) {
      var dayIdx = dayIndex(parseYmd(day));
      status = mergedPastLateStatus(status, act, rider, dayIdx);
    }
    var statusHtml = !act
      ? 'No activity imported'
      : (status === 'present' ? '<span class="ok">● Present</span>'
        : (status === 'invalid' ? '<span class="warn">● Invalid</span>'
          : (status === 'late' ? '<span class="warn">● Late</span>'
            : (status === 'off' ? '<span class="off">○ Off</span>' : '<span class="bad">● Absent</span>'))));
    var link = (RO.urls && RO.urls.riderActivities)
      ? String(RO.urls.riderActivities).split('__RIDER__').join(encodeURIComponent((rider && rider.rider_id) || rid))
      : '#';
    var mailBtn = '';
    if (RO.can_email && RO.urls && RO.urls.sendEmail) {
      var mailUrl = String(RO.urls.sendEmail).split('__RIDER__').join(encodeURIComponent(String(rid)));
      var mailTitle = name + ((rider && rider.rider_id) ? (' (' + rider.rider_id + ')') : '');
      mailBtn = '<a href="javascript:void(0);" class="ro-mail-btn show-modal" data-action="' + esc(mailUrl) +
        '" data-size="md" data-title="' + esc(mailTitle) + '" title="Send email"><i class="ti ti-mail"></i></a>';
    }
    var timelineBtn = '';
    if (RO.can_timeline && RO.urls && RO.urls.timeline) {
      var timelineUrl = String(RO.urls.timeline).split('__RIDER__').join(encodeURIComponent(String(rid)));
      timelineBtn = '<a href="javascript:void(0);" class="ro-mail-btn ro-timeline-btn show-modal" data-action="' + esc(timelineUrl) +
        '" data-size="md" data-title="Add Timeline" title="Rider timeline"><i class="ti ti-timeline"></i></a>';
    }
    var actionBtns = (mailBtn || timelineBtn) ? '<span class="ro-hd-actions">' + mailBtn + timelineBtn + '</span>' : '';
    closeActPop();
    actPop = document.createElement('div');
    actPop.id = 'ro-act-pop';
    var loginOut = (act && (act.login || act.logout))
      ? (esc(act.login || '—') + ' → ' + esc(act.logout || '—'))
      : '—';
    actPop.innerHTML =
      '<div class="hd"><div class="ic">🗓</div><div class="tx"><span>' + esc(dayLbl) + ' · ACTIVITIES</span><b>' + esc(name) +
      '</b></div>' + actionBtns + '<button type="button" class="x" data-ro-act-close="1">×</button></div>' +
      '<div class="bd">' +
      '<div class="sec"><div class="lbl">STATUS</div><div>' + statusHtml + '</div></div>' +
      '<div class="sec"><div class="lbl">LOGIN · LOGOUT</div><div>' + loginOut + '</div></div>' +
      '<div class="sec"><div class="lbl">ONLINE · ORDERS</div><div>⏱ ' + esc(String(act ? act.hours : 0)) + ' h · 📦 ' + esc(String(act ? act.orders : 0)) + '</div></div>' +
      '<div class="sec"><div class="lbl">ON-TIME · REJECTED</div><div>' + esc(act ? act.ontime : '—') + ' · ✖ ' + esc(String(act ? act.rejected : 0)) + '</div></div>' +
      '<div class="sec"><div class="lbl">SHIFTS (ROSTER)</div>' + formatShiftBars(shiftList) + '</div>' +
      '<a class="ro-act-link" href="' + esc(link) + '" target="_blank" rel="noopener">Open rider activities →</a>' +
      '</div>';
    document.body.appendChild(actPop);
    placeActPop(actPop, card);
    var closeBtn = actPop.querySelector('[data-ro-act-close]');
    if (closeBtn) closeBtn.addEventListener('click', closeActPop);
  }

  // Past activity badges: click = detail only (no hover, no edit).
  panel.addEventListener('click', function (e) {
    var card = e.target.closest('.ro-act-card');
    if (card && panel.contains(card)) {
      e.preventDefault();
      e.stopPropagation();
      tip.style.display = 'none';
      openPastActivities(card);
      return;
    }
    if (actPop && !actPop.contains(e.target)) closeActPop();
  }, true);
  onDoc('keydown', function (e) {
    if (e.key === 'Escape') closeActPop();
  });

  activityTimer = setInterval(function () {
    fetchActivities(true).then(function () {
      if (!panel) return;
      patchActivityCells(panel);
      if (liveStatusFilterActive()) {
        var fdNow = focusIdx(rangeDays());
        if (visibleRiderIds() !== expectedVisibleRiderIds(fdNow)) render();
      }
    });
  }, 5 * 60 * 1000);

  syncFilterForm();
  render();

  activeDestroy = function destroyRosterMount() {
    if (activityTimer) {
      clearInterval(activityTimer);
      activityTimer = null;
    }
    docListeners.forEach(function (row) {
      document.removeEventListener(row[0], row[1], row[2]);
    });
    docListeners = [];
    winListeners.forEach(function (row) {
      window.removeEventListener(row[0], row[1], row[2]);
    });
    winListeners = [];
    elCleanups.forEach(function (fn) {
      try { fn(); } catch (e) {}
    });
    elCleanups = [];
    tip.style.display = 'none';
    if (tip.parentNode) tip.parentNode.removeChild(tip);
    closeActPop();
    hideHoverCard();
    pop.classList.remove('show');
    closeWoDlg(false);
    var woDlgEl = getWoDlg();
    if (woDlgEl) woDlgEl.removeAttribute('data-wo-bound');
    destroyRiderSelect2();
    destroyFilterMultiSelect2();
    if (panel) panel.innerHTML = '';
  };
  } // end mountRoster

  mountRoster();

  if (!popstateBound) {
    popstateBound = true;
    window.addEventListener('popstate', function () {
      if (!document.getElementById('roSoftHost')) return;
      softNavigate(window.location.href, false);
    });
  }

  global.rosterDemo = {
    header: HEADER,
    mount: mountRoster,
    softNavigate: softNavigate
  };
})(window);
