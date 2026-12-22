(function () {
  'use strict';

  var boot = window.LMU_BOOT || null;
  if (!boot) return;
  var canEditBoot = !!boot.canEdit;

  var csrf = document.querySelector('meta[name="csrf-token"]')?.getAttribute('content') || '';
  var hoverPop = null;
  var editPop = null;
  var hoverTimer = null;
  var state = null;
  var payloadCache = Object.create(null);
  var inflight = Object.create(null);

  function rowHost(el) {
    if (!el) return null;
    return el.closest('[data-lmu-row]') || el.closest('tr');
  }
  function riderIdFromHost(host) {
    if (!host) return '';
    return host.dataset.riderDbId || host.getAttribute('data-rider-db-id') || '';
  }

  function esc(s) {
    return String(s == null ? '' : s)
      .replace(/&/g, '&amp;').replace(/</g, '&lt;').replace(/>/g, '&gt;').replace(/"/g, '&quot;');
  }

  function hmOptions(selected) {
    var html = '';
    for (var h = 0; h < 24; h++) {
      for (var m = 0; m < 60; m += 15) {
        var v = String(h).padStart(2, '0') + ':' + String(m).padStart(2, '0');
        html += '<option value="' + v + '"' + (v === selected ? ' selected' : '') + '>' + v + '</option>';
      }
    }
    return html;
  }

  function minutesToHmm(mins) {
    mins = Math.max(0, Math.round(mins || 0));
    return Math.floor(mins / 60) + ':' + String(mins % 60).padStart(2, '0');
  }

  function liveStatusLabel(st) {
    st = String(st || '').toLowerCase();
    if (st === 'present' || st === 'online') return 'Online';
    if (st === 'break') return 'Break';
    if (st === 'absent' || st === 'offline') return 'Offline';
    if (!st) return 'Offline';
    return st.charAt(0).toUpperCase() + st.slice(1);
  }
  function parseOnline(v) {
    v = String(v || '').trim();
    if (!v) return null;
    var m = /^(\d+):(\d{1,2})$/.exec(v);
    if (m) return parseInt(m[1], 10) * 60 + parseInt(m[2], 10);
    if (!isNaN(parseFloat(v))) return Math.round(parseFloat(v) * 60);
    return null;
  }

  function shiftHours(start, end) {
    var a = hmToMin(start), b = hmToMin(end);
    if (a == null || b == null) return 0;
    if (b <= a) b += 1440;
    return Math.round(((b - a) / 60) * 100) / 100;
  }

  function hmToMin(hm) {
    var m = /^(\d{1,2}):(\d{2})$/.exec(String(hm || ''));
    if (!m) return null;
    return parseInt(m[1], 10) * 60 + parseInt(m[2], 10);
  }

  function displayHm(hm) {
    var mins = hmToMin(hm);
    if (mins == null) return hm || '—';
    var h = Math.floor(mins / 60), m = mins % 60, ap = h >= 12 ? 'PM' : 'AM';
    h = h % 12; if (!h) h = 12;
    return m ? h + ':' + String(m).padStart(2, '0') + ' ' + ap : h + ' ' + ap;
  }

  function dateLabel(ymd) {
    if (!ymd) return '';
    var parts = String(ymd).split('-');
    if (parts.length !== 3) return ymd;
    var y = parseInt(parts[0], 10), m = parseInt(parts[1], 10) - 1, d = parseInt(parts[2], 10);
    var dt = new Date(Date.UTC(y, m, d));
    if (isNaN(dt.getTime())) return ymd;
    return dt.toLocaleDateString('en-US', { weekday: 'short', month: 'short', day: '2-digit', timeZone: 'UTC' });
  }

  function addDaysYmd(ymd, days) {
    var parts = String(ymd || '').split('-');
    if (parts.length !== 3) return ymd;
    var dt = new Date(Date.UTC(parseInt(parts[0], 10), parseInt(parts[1], 10) - 1, parseInt(parts[2], 10)));
    if (isNaN(dt.getTime())) return ymd;
    dt.setUTCDate(dt.getUTCDate() + days);
    var y = dt.getUTCFullYear();
    var m = String(dt.getUTCMonth() + 1).padStart(2, '0');
    var d = String(dt.getUTCDate()).padStart(2, '0');
    return y + '-' + m + '-' + d;
  }

  function opsTimezone() {
    return (state && state.timezone) || (boot && boot.timezone) || 'Asia/Dubai';
  }

  function nowMinOps() {
    try {
      var parts = new Intl.DateTimeFormat('en-US', { timeZone: opsTimezone(), hour: 'numeric', minute: '2-digit', hour12: false }).formatToParts(new Date());
      var get = function (t) { return (parts.find(function (p) { return p.type === t; }) || {}).value || '0'; };
      return parseInt(get('hour'), 10) * 60 + parseInt(get('minute'), 10);
    } catch (e) {
      var d = new Date();
      return d.getHours() * 60 + d.getMinutes();
    }
  }

  function shiftPhase(s) {
    var now = nowMinOps();
    var a = hmToMin(s.start), b = hmToMin(s.end);
    if (a == null || b == null) return 'next';
    var end = b <= a ? b + 1440 : b;
    var n = now;
    if (b <= a && n < a) n += 1440;
    if (n >= a && n < end) return 'current';
    if (n >= end) return 'past';
    return 'next';
  }

  function withRider(url, riderId) {
    return String(url || '').split('__RIDER__').join(encodeURIComponent(riderId));
  }
  function urlToday(riderId) {
    return withRider(boot.todayUrl, riderId) + (window.location.search || '');
  }
  function urlSave(riderId) {
    return withRider(boot.saveUrl, riderId) + (window.location.search || '');
  }
  function urlReset(riderId) {
    return withRider(boot.resetUrl, riderId) + (window.location.search || '');
  }

  function placePop(el, anchor) {
    var rc = anchor.getBoundingClientRect();
    var h = el.offsetHeight || 320;
    var top = rc.bottom + 6;
    if (top + h > window.innerHeight - 8) top = Math.max(8, rc.top - h - 6);
    var w = el.offsetWidth || 380;
    var left = Math.min(Math.max(8, rc.right - w), window.innerWidth - w - 8);
    el.style.top = top + 'px';
    el.style.left = left + 'px';
  }

  function closeHover() {
    if (hoverPop) { hoverPop.remove(); hoverPop = null; }
  }
  function closeEdit() {
    if (editPop) { editPop.remove(); editPop = null; state = null; }
  }

  function updateInsight(counts) {
    if (!counts) return;
    if (counts.insightBannerHtml) {
      var wrap = document.querySelector('#raInsightBannerWrap');
      if (wrap) { wrap.innerHTML = counts.insightBannerHtml; return; }
    }
    var set = function (key, val) {
      if (typeof val !== 'number') return;
      document.querySelectorAll('#raInsightBanner [data-ins="' + key + '"] .nb-wave-banner__stat-value').forEach(function (el) {
        el.textContent = String(val);
      });
    };
    set('pres', counts.present);
    set('labs', counts.absent);
  }

  function applyRow(tr, payload) {
    if (!tr || !payload) return;
    var host = rowHost(tr) || tr;
    var duty = host.querySelector('td.lax-duty, .lax-duty');
    var att = host.querySelector('td.lax-att-cell, .lax-att-cell');
    if (duty && payload.duty_html) duty.innerHTML = payload.duty_html;
    if (att && payload.card_html) {
      var keepShift = att.querySelector('.ro-merge-shift');
      var timeEl = keepShift && (keepShift.querySelector('.ro-merge-top > b') || keepShift.querySelector(':scope > b') || keepShift.querySelector('b'));
      var timeTxt = timeEl ? String(timeEl.textContent || '').trim() : '';
      var dayIdx = keepShift ? keepShift.getAttribute('data-i') : '';
      var multi = keepShift && keepShift.getAttribute('data-multi') === '1';
      var inRoster = !!att.closest('.ro-day-stack, .ro-lmu');
      var resolved = payload.resolved || {};
      if (inRoster && (timeTxt || keepShift)) {
        var st = resolved.status || 'absent';
        if (typeof window.rosterMergedTodayLateStatus === 'function') {
          st = window.rosterMergedTodayLateStatus(st, resolved, null);
        }
        var label = liveStatusLabel(st);
        var cls = (resolved.card_class || 'lmu-none');
        if (String(st || '').toLowerCase() === 'late' && cls !== 'lmu-orange' && !resolved.under_min) {
          cls = 'lmu-green';
        }
        if (String(st || '').toLowerCase() === 'late') cls += ' lmu-late';
        var under = keepShift && keepShift.closest('.under-min');
        var hoursPill = '';
        var ordersPill = '';
        var loginPill = '';
        if (resolved.show_line2) {
          hoursPill = '<span class="lmu-pill">⏱ ' + esc(String(resolved.online_hours != null ? resolved.online_hours : 0)) + 'h</span>';
          ordersPill = '<span class="lmu-pill ro-merge-ord">📦 ' + esc(String(resolved.orders != null ? resolved.orders : 0)) + '</span>';
          if (resolved.login_display) {
            loginPill = '<span class="lmu-pill" title="Login time">🕒 ' + esc(String(resolved.login_display)) + '</span>';
          }
        }
        att.innerHTML =
          '<div class="lmu-card ' + cls + ' ro-merged' + (under ? ' under-min' : '') + '" data-lmu-card="1">' +
          '<div class="ro-merge-shift" data-i="' + esc(String(dayIdx || '')) + '" data-ro-shift="1"' +
          (multi ? ' data-multi="1"' : '') + '>' +
          ((timeTxt || ordersPill)
            ? ('<div class="ro-merge-top">' + (timeTxt ? '<b>' + esc(timeTxt) + '</b>' : '') + ordersPill + '</div>')
            : '') +
          '<span class="az-subline"><i class="lmu-dot"></i><b class="ro-merge-st">' + esc(label) + '</b>' + hoursPill + loginPill + '</span>' +
          '</div></div>';
      } else {
        att.innerHTML = payload.card_html;
      }
    }
    var r = payload.resolved || {};
    host.dataset.lmuOnline = r.live_status === 'online' ? '1' : '0';
    host.dataset.lmuOnlineMin = String(r.online_minutes || 0);
    host.dataset.lmuOnlineSaved = r.online_saved_at || '';
    host.dataset.lmuSched = String(r.scheduled_hours || 0);
    host.dataset.lmuStatus = r.status || '';
    host.dataset.hasManual = r.has_manual ? '1' : '0';
    if (payload.rider_id) {
      payloadCache[String(payload.rider_id)] = payload;
      var bootJson = JSON.stringify({
        rider_id: payload.rider_id,
        name: payload.name,
        date: payload.date,
        resolved: payload.resolved
      });
      var bootEl = host.querySelector('script.lmu-row-payload, textarea.lmu-row-payload');
      if (bootEl) {
        try { bootEl.textContent = bootJson; } catch (e) { /* ignore */ }
      }
    }
  }

  function payloadFromRow(tr) {
    var host = rowHost(tr) || tr;
    var el = host && host.querySelector('script.lmu-row-payload, textarea.lmu-row-payload');
    if (!el) return null;
    try {
      return JSON.parse(el.value || el.textContent || '');
    } catch (e) {
      return null;
    }
  }

  function riderNameFromRow(tr) {
    var host = rowHost(tr) || tr;
    var nameEl = host && host.querySelector('.la-nm-name');
    return nameEl ? (nameEl.textContent || '').trim() : 'Rider';
  }

  function attLabel(a) {
    if (a === 'yes') return '✓ Attended';
    if (a === 'part') return '◐ Partial';
    if (a === 'no') return '✗ Missed';
    return 'Auto';
  }

  function attendedHours(shifts) {
    var sum = 0;
    (shifts || []).forEach(function (s) {
      if ((s.attendance || 'auto') === 'no') return;
      sum += Number(s.hours != null ? s.hours : shiftHours(s.start, s.end)) || 0;
    });
    return Math.round(sum * 100) / 100;
  }

  function capOnlineInputToAttended() {
    if (!editPop || !state) return;
    var inp = editPop.querySelector('#lmu-online');
    if (!inp) return;
    var mins = parseOnline(inp.value);
    if (mins == null) return;
    var capH = attendedHours(state.shifts);
    var cap = Math.round(capH * 60);
    if ((state.shifts || []).length && mins > cap) {
      inp.value = minutesToHmm(cap);
      calcBox();
    }
  }

  function renderHover(payload, anchor) {
    closeHover();
    var r = payload.resolved || {};
    var shifts = r.shifts || [];
    var totalH = r.total_shift_hours != null ? r.total_shift_hours : (r.scheduled_hours || 0);
    var baseYmd = payload.date || '';
    var baseLbl = dateLabel(baseYmd);
    var shiftBars = shifts.map(function (s) {
      var ph = shiftPhase(s);
      var op = ph === 'past' ? ' style="opacity:.55"' : '';
      var now = ph === 'current' ? ' lmu-now' : '';
      var endYmd = s.end_next_day ? addDaysYmd(baseYmd, 1) : baseYmd;
      var spanLbl = baseLbl && endYmd && endYmd !== baseYmd
        ? (baseLbl + ' → ' + dateLabel(endYmd))
        : baseLbl;
      return '<div class="lmu-sbar' + now + '"' + op + '><span>' + esc(displayHm(s.start)) + ' – ' + esc(displayHm(s.end))
        + (ph === 'current' ? ' <em>NOW</em>' : '') + '</span><span>' + esc(spanLbl || '-') + ' · ' + esc(attLabel(s.attendance)) + ' · ' + esc(String(s.hours || shiftHours(s.start, s.end))) + 'h</span></div>';
    }).join('');

    var alerts = (r.alerts || []).map(function (a) {
      return '<div class="lmu-alert">' + esc(a) + '</div>';
    }).join('');
    shifts.forEach(function (s) {
      if (s.attendance === 'no') alerts += '<div class="lmu-alert">Missed ' + esc(displayHm(s.start)) + ' – ' + esc(displayHm(s.end)) + '</div>';
    });

    var host = rowHost(anchor);
    var rid = riderIdFromHost(host) || (payload.rider_id != null ? String(payload.rider_id) : '');
    var mailBtn = '';
    if (boot.canEmail && boot.sendEmailUrl && rid) {
      var mailUrl = String(boot.sendEmailUrl).split('__RIDER__').join(encodeURIComponent(String(rid)));
      var mailTitle = (payload.name || 'Rider') + (payload.rider_code ? (' (' + payload.rider_code + ')') : '');
      mailBtn = '<a href="javascript:void(0);" class="ro-mail-btn show-modal" data-action="' + esc(mailUrl) +
        '" data-size="md" data-title="' + esc(mailTitle) + '" title="Send email"><i class="ti ti-mail"></i></a>';
    }
    var timelineBtn = '';
    if (boot.canTimeline && boot.timelineUrl && rid) {
      var timelineUrl = String(boot.timelineUrl).split('__RIDER__').join(encodeURIComponent(String(rid)));
      timelineBtn = '<a href="javascript:void(0);" class="ro-mail-btn ro-timeline-btn show-modal" data-action="' + esc(timelineUrl) +
        '" data-size="md" data-title="Add Timeline" title="Rider timeline"><i class="ti ti-timeline"></i></a>';
    }
    var actionBtns = (mailBtn || timelineBtn) ? '<span class="ro-hd-actions">' + mailBtn + timelineBtn + '</span>' : '';
    hoverPop = document.createElement('div');
    hoverPop.id = 'lmu-hover';
    hoverPop.innerHTML =
      '<div class="hd"><div class="ic">🗓</div><div class="tx"><span>SHIFT DETAILS</span><b>' + esc(payload.name || 'Rider')
      + '</b></div>' + actionBtns +
      '<button type="button" class="x" data-lmu-hover-close="1" aria-label="Close">×</button></div>'
      + '<div class="bd lmu-grid">'
      + (baseLbl ? '<div class="sec"><span class="lbl">DATE</span><div class="val">' + esc(baseLbl) + '</div></div>' : '')
      + '<div class="sec"><span class="lbl">STATUS</span><div class="val">● ' + esc(liveStatusLabel(r.status)) + (r.tag ? ' · ' + esc(r.tag) : '') + '</div></div>'
      + '<div class="sec"><span class="lbl">LOGGED IN · OUT</span><div class="val">'
      + esc(r.login_display || '—') + ' · '
      + esc(r.logout_display || (r.went_offline_at ? displayHm(r.went_offline_at) : '') || '—')
      + '</div></div>'
      + '<div class="sec"><span class="lbl">ONLINE · ORDERS</span><div class="val">⏱ ' + esc(minutesToHmm(r.online_minutes || 0)) + ' h · 📦 ' + esc(String(r.orders || 0)) + '</div></div>'
      + '<div class="sec lmu-span2"><div class="row"><span class="lbl">SHIFTS' + (r.changed_from_roster ? ' (changed from roster)' : '') + '</span><span class="val">' + shifts.length + ' blocks · ' + esc(String(totalH)) + 'h</span></div>'
      + (shiftBars || '<div class="muted">No shifts</div>') + '</div>'
      + (r.area ? '<div class="sec' + (alerts || r.note ? '' : ' lmu-span2') + '"><span class="lbl">AREA</span><div class="val">📍 ' + esc(r.area) + '</div></div>' : '')
      + (alerts ? '<div class="sec' + (r.area ? '' : ' lmu-span2') + '"><span class="lbl">ALERTS</span>' + alerts + '</div>' : '')
      + (r.note ? '<div class="sec lmu-span2"><span class="lbl">NOTE</span><div class="val">' + esc(r.note) + '</div></div>' : '')
      + '</div>';
    document.body.appendChild(hoverPop);
    placePop(hoverPop, anchor);
  }

  function showDetailFor(open) {
    var host = rowHost(open);
    var rid = riderIdFromHost(host);
    if (!rid) return;
    var local = payloadCache[rid] || payloadFromRow(host);
    if (local) {
      if (!local.name) local.name = riderNameFromRow(host);
      renderHover(local, open);
      return;
    }
    fetchToday(rid).then(function (payload) {
      renderHover(payload, open);
    }).catch(function (err) {
      if (window.Swal) Swal.fire({ icon: 'error', title: 'Could not open', text: err.message || 'Error' });
      else alert(err.message || 'Error');
    });
  }

  function openEditFor(open) {
    var host = rowHost(open);
    var rid = riderIdFromHost(host);
    if (!rid) return;
    var canEdit = canEditBoot && (
      open.dataset.lmuEditable === '1' ||
      (host && host.dataset.lmuEditable === '1')
    );
    if (!canEdit) {
      showDetailFor(open);
      return;
    }
    closeHover();
    var local = payloadCache[rid] || payloadFromRow(host);
    if (local) {
      if (!local.name) local.name = riderNameFromRow(host);
      openEdit(host, local);
      fetchToday(rid, true).then(function (fresh) {
        payloadCache[rid] = fresh;
        applyRow(host, fresh);
      }).catch(function () { /* keep local modal */ });
      return;
    }
    fetchToday(rid).then(function (payload) {
      openEdit(host, payload);
    }).catch(function (err) {
      if (window.Swal) Swal.fire({ icon: 'error', title: 'Could not open', text: err.message || 'Error' });
      else alert(err.message || 'Error');
    });
  }

  function exactLoginLabel(mins, live, wentOff) {
    if (mins == null) return '';
    if (live === 'online') {
      var login = new Date(Date.now() - mins * 60000);
      return login.toLocaleTimeString('en-US', { hour: 'numeric', minute: '2-digit', timeZone: opsTimezone() });
    }
    if (live === 'offline' && wentOff) {
      var offMins = hmToMin(wentOff);
      if (offMins == null) return '';
      var startMins = offMins - mins;
      while (startMins < 0) startMins += 1440;
      var h = Math.floor(startMins / 60) % 24;
      var m = startMins % 60;
      var ap = h >= 12 ? 'PM' : 'AM';
      var h12 = h % 12; if (!h12) h12 = 12;
      return m ? (h12 + ':' + String(m).padStart(2, '0') + ' ' + ap) : (h12 + ' ' + ap);
    }
    return '';
  }

  function calcBox() {
    if (!editPop || !state) return;
    var box = editPop.querySelector('#lmu-calc');
    var exact = editPop.querySelector('#lmu-exact');
    var live = state.live_status;
    var mins = parseOnline(editPop.querySelector('#lmu-online')?.value);
    var off = editPop.querySelector('#lmu-went')?.value;
    var exactLbl = exactLoginLabel(mins, live, off);
    if (exact) exact.value = exactLbl || '—';
    if (!box) return;
    if (live === 'online' && mins != null && exactLbl) {
      box.innerHTML = '🕒 Now − ' + esc(minutesToHmm(mins)) + ' h online = logged in at <b>' + esc(exactLbl) + '</b>';
    } else if (live === 'offline' && mins != null && off && exactLbl) {
      box.innerHTML = '🕒 Offline at ' + esc(displayHm(off)) + ' − ' + esc(minutesToHmm(mins)) + ' h online = logged in at <b>' + esc(exactLbl) + '</b>';
    } else {
      box.textContent = 'Set Live now + online time to calculate exact login time.';
    }
  }

  function shiftsEqual(a, b) {
    a = a || []; b = b || [];
    if (a.length !== b.length) return false;
    for (var i = 0; i < a.length; i++) {
      if (a[i].start !== b[i].start || a[i].end !== b[i].end) return false;
    }
    return true;
  }

  function renderShiftCards() {
    if (!editPop || !state) return;
    var host = editPop.querySelector('#lmu-shifts');
    var note = editPop.querySelector('#lmu-shift-note');
    var same = shiftsEqual(state.shifts, state.roster_shifts);
    var total = 0;
    (state.shifts || []).forEach(function (s) { total += shiftHours(s.start, s.end); });
    var attended = attendedHours(state.shifts);
    var hd = (state.shifts || []).length + ' · ' + (Math.round(total * 100) / 100) + 'h';
    if (attended < total) hd += ' · online max ' + attended + 'h';
    if (!(state.roster_shifts || []).length) hd += ' · roster start only';
    editPop.querySelector('#lmu-shift-hd').textContent = hd;
    if (note) {
      note.innerHTML = same
        ? '<span class="ok">✓ Same as Roster</span>'
        : '<span class="chg">✎ Changed from Roster — saves to Live Activities only, Roster stays the same</span>'
          + ' <button type="button" class="link" id="lmu-load-roster">↺ Load Roster shifts</button>';
      var btn = note.querySelector('#lmu-load-roster');
      if (btn) btn.onclick = function () {
        state.shifts = JSON.parse(JSON.stringify(state.roster_shifts || [])).map(function (s) {
          s.attendance = s.attendance || 'auto';
          return s;
        });
        renderShiftCards();
        capOnlineInputToAttended();
      };
    }
    host.innerHTML = (state.shifts || []).map(function (s, idx) {
      var ph = shiftPhase(s);
      var badge = ph === 'past' ? 'PAST' : (ph === 'current' ? 'CURRENT' : 'NEXT');
      var attBtns = (ph === 'past' || ph === 'current')
        ? ['auto', 'yes', 'part', 'no'].map(function (a) {
            var lab = a === 'auto' ? 'Auto' : (a === 'yes' ? '✓ Attended' : (a === 'part' ? '◐ Partial' : '✗ Missed'));
            return '<button type="button" class="att' + (s.attendance === a ? ' on' : '') + '" data-i="' + idx + '" data-a="' + a + '">' + lab + '</button>';
          }).join('')
        : '';
      return '<div class="scard ' + ph + '">'
        + '<div class="top"><select data-k="start" data-i="' + idx + '">' + hmOptions(s.start) + '</select>'
        + '<span>–</span><select data-k="end" data-i="' + idx + '">' + hmOptions(s.end) + '</select>'
        + '<span class="badge">' + badge + '</span>'
        + '<button type="button" class="x" data-del="' + idx + '">×</button></div>'
        + (s.zone ? '<div class="zn">📍 ' + esc(s.zone) + '</div>' : '')
        + (attBtns ? '<div class="atts">' + attBtns + '</div>' : '')
        + '</div>';
    }).join('') || '<div class="muted">No shifts — add one or load roster</div>';

    host.querySelectorAll('select').forEach(function (sel) {
      sel.onchange = function () {
        var i = +sel.dataset.i;
        state.shifts[i][sel.dataset.k] = sel.value;
        state.shifts[i].hours = shiftHours(state.shifts[i].start, state.shifts[i].end);
        renderShiftCards();
        capOnlineInputToAttended();
      };
    });
    host.querySelectorAll('[data-del]').forEach(function (b) {
      b.onclick = function () {
        state.shifts.splice(+b.dataset.del, 1);
        renderShiftCards();
        capOnlineInputToAttended();
      };
    });
    host.querySelectorAll('button.att').forEach(function (b) {
      b.onclick = function () {
        state.shifts[+b.dataset.i].attendance = b.dataset.a;
        renderShiftCards();
        capOnlineInputToAttended();
      };
    });
  }

  function openEdit(tr, payload) {
    closeHover();
    closeEdit();
    var r = payload.resolved || {};
    state = {
      riderId: payload.rider_id,
      date: payload.date,
      timezone: r.timezone || (boot && boot.timezone) || 'Asia/Dubai',
      live_status: r.live_status || null,
      status_manual: r.status_manual || null,
      shifts: JSON.parse(JSON.stringify(r.shifts && r.shifts.length ? r.shifts : (r.roster_shifts || []))),
      roster_shifts: JSON.parse(JSON.stringify(r.roster_shifts || [])),
      alerts: (r.alerts || []).slice(),
      tr: tr
    };
    if (!state.shifts.length && r.roster_label && r.roster_label !== '—' && r.roster_label !== 'Not rostered') {
      // keep empty — roster start only
    }

    var statuses = [
      ['', 'Auto', '#0ea5e9'],
      ['present', 'Online', '#86efac'],
      ['online', 'Online', '#4ade80'],
      ['idle', 'Idle', '#0d9488'],
      ['break', 'Break', '#86efac'],
      ['offline', 'Offline', '#dc2626'],
      ['late', 'Late', '#f59e0b'],
      ['absent', 'Offline', '#b91c1c'],
      ['off', 'Off', '#64748b'],
      ['accident', 'Accident', '#991b1b'],
      ['suspended', 'Suspended', '#7f1d1d'],
      ['restricted', 'Restricted', '#7c3aed']
    ];

    editPop = document.createElement('div');
    editPop.id = 'lmu-edit';
    editPop.innerHTML =
      '<div class="hd"><div class="ic">🗓</div><div class="tx"><span>MANUAL UPDATE</span><b>' + esc(payload.name || 'Rider')
      + '</b></div><button type="button" class="x" id="lmu-x">×</button></div>'
      + '<div class="bd">'
      + '<div class="sec"><div class="lbl">LIVE NOW · ONLINE TIME · ORDERS</div><div class="livebtns">'
      + '<button type="button" data-live="online" class="' + (state.live_status === 'online' ? 'on g' : '') + '">Online</button>'
      + '<button type="button" data-live="offline" class="' + (state.live_status === 'offline' ? 'on r' : '') + '">Offline</button>'
      + '<button type="button" data-live="" class="' + (!state.live_status ? 'on gy' : '') + '">Not set</button></div>'
      + '<div class="grid2"><label>Online time today (h:mm)<input id="lmu-online" value="' + esc(minutesToHmm(r.online_minutes || 0)) + '" placeholder="3:12 or 3.2"></label>'
      + '<label>Orders today<input id="lmu-orders" type="number" min="0" value="' + esc(String(r.orders != null ? r.orders : r.imported_orders || 0)) + '" placeholder="' + esc(String(r.imported_orders || 0)) + '"></label></div>'
      + '<div class="grid2" style="margin-top:6px"><label>Exact login time<input id="lmu-exact" type="text" readonly value="' + esc(r.login_display || '—') + '" title="From Live login time (import or online calc)"></label>'
      + '<div id="lmu-went-wrap" style="' + (state.live_status === 'offline' ? '' : 'display:none') + '"><label>Went offline at<select id="lmu-went">' + hmOptions(r.went_offline_at || '00:00') + '</select></label></div></div>'
      + '<div class="calc" id="lmu-calc"></div></div>'
      + '<div class="sec"><div class="row"><span class="lbl">SHIFTS — from Roster today</span><span id="lmu-shift-hd"></span></div>'
      + '<div id="lmu-shift-note" class="snote"></div><div id="lmu-shifts"></div>'
      + '<button type="button" class="add" id="lmu-add">+ Add shift</button></div>'
      + '<div class="sec"><div class="lbl">STATUS</div><div class="chips">' + statuses.map(function (s) {
        return '<button type="button" class="chip' + ((state.status_manual || '') === s[0] ? ' on' : '') + '" data-st="' + s[0] + '" style="--c:' + s[2] + '">' + s[1] + '</button>';
      }).join('') + '</div><div class="hint">Auto = from Live now, online time and shifts</div>'
      + '<textarea id="lmu-note" placeholder="Note (optional)">' + esc(r.note || '') + '</textarea></div>'
      + '<div class="sec"><div class="lbl">AREA</div><input id="lmu-area" value="' + esc(r.area || '') + '" placeholder="Zone / area"></div>'
      + '<div class="sec"><div class="lbl">ALERTS</div><div id="lmu-alerts"></div>'
      + '<div class="addrow"><input id="lmu-alert-in" placeholder="Add alert"><button type="button" id="lmu-alert-add">+</button></div></div>'
      + '<div class="ft">'
      + (r.has_manual ? '<button type="button" class="rst" id="lmu-reset">↺ Reset to import & roster</button>' : '')
      + '<button type="button" class="cancel" id="lmu-cancel">Cancel</button>'
      + '<button type="button" class="save" id="lmu-save">Save</button></div>'
      + '</div>';
    document.body.appendChild(editPop);
    placePop(editPop, tr.querySelector('[data-lmu-open]') || tr);

    function renderAlerts() {
      var host = editPop.querySelector('#lmu-alerts');
      host.innerHTML = state.alerts.map(function (a, i) {
        return '<div class="al"><span>' + esc(a) + '</span><button type="button" data-ai="' + i + '">×</button></div>';
      }).join('');
      host.querySelectorAll('[data-ai]').forEach(function (b) {
        b.onclick = function () { state.alerts.splice(+b.dataset.ai, 1); renderAlerts(); };
      });
    }
    renderAlerts();
    renderShiftCards();
    calcBox();

    editPop.querySelectorAll('[data-live]').forEach(function (b) {
      b.onclick = function () {
        state.live_status = b.dataset.live || null;
        editPop.querySelectorAll('[data-live]').forEach(function (x) { x.classList.remove('on', 'g', 'r', 'gy'); });
        b.classList.add('on', b.dataset.live === 'online' ? 'g' : (b.dataset.live === 'offline' ? 'r' : 'gy'));
        editPop.querySelector('#lmu-went-wrap').style.display = state.live_status === 'offline' ? '' : 'none';
        calcBox();
      };
    });
    editPop.querySelectorAll('.chip').forEach(function (b) {
      b.onclick = function () {
        state.status_manual = b.dataset.st || null;
        editPop.querySelectorAll('.chip').forEach(function (x) { x.classList.toggle('on', x === b); });
      };
    });
    editPop.querySelector('#lmu-online').oninput = calcBox;
    editPop.querySelector('#lmu-went').onchange = calcBox;
    editPop.querySelector('#lmu-add').onclick = function () {
      if (state.shifts.length >= 4) return;
      var last = state.shifts[state.shifts.length - 1];
      var start = last ? last.end : '09:00';
      var sm = hmToMin(start) || 540;
      var em = (sm + 120) % 1440;
      state.shifts.push({
        start: String(Math.floor(sm / 60)).padStart(2, '0') + ':' + String(sm % 60).padStart(2, '0'),
        end: String(Math.floor(em / 60)).padStart(2, '0') + ':' + String(em % 60).padStart(2, '0'),
        zone: last ? last.zone : (r.area || null),
        attendance: 'auto',
        hours: 2
      });
      renderShiftCards();
    };
    editPop.querySelector('#lmu-alert-add').onclick = function () {
      var v = (editPop.querySelector('#lmu-alert-in').value || '').trim();
      if (!v) return;
      state.alerts.push(v);
      editPop.querySelector('#lmu-alert-in').value = '';
      renderAlerts();
    };
    editPop.querySelector('#lmu-x').onclick = closeEdit;
    editPop.querySelector('#lmu-cancel').onclick = closeEdit;
    editPop.querySelector('#lmu-save').onclick = async function () {
      capOnlineInputToAttended();
      var onlineMins = parseOnline(editPop.querySelector('#lmu-online').value);
      if (onlineMins != null && (state.shifts || []).length) {
        onlineMins = Math.min(onlineMins, Math.round(attendedHours(state.shifts) * 60));
      }
      var body = {
        date: state.date,
        live_status: state.live_status,
        online_time: editPop.querySelector('#lmu-online').value,
        online_minutes: onlineMins,
        went_offline_at: state.live_status === 'offline' ? editPop.querySelector('#lmu-went').value : null,
        orders_manual: editPop.querySelector('#lmu-orders').value === '' ? null : parseInt(editPop.querySelector('#lmu-orders').value, 10),
        shifts: state.shifts,
        status_manual: state.status_manual,
        area: editPop.querySelector('#lmu-area').value,
        alerts: state.alerts,
        note: editPop.querySelector('#lmu-note').value
      };
      try {
        var res = await fetch(urlSave(state.riderId), {
          method: 'POST',
          headers: { 'Content-Type': 'application/json', Accept: 'application/json', 'X-CSRF-TOKEN': csrf, 'X-Requested-With': 'XMLHttpRequest' },
          body: JSON.stringify(body)
        });
        var json = await res.json();
        if (!res.ok) throw new Error(json.message || 'Save failed');
        applyRow(state.tr, json);
        updateInsight(json.counts);
        closeEdit();
      } catch (err) {
        if (window.Swal) Swal.fire({ icon: 'error', title: 'Could not save', text: err.message || 'Error' });
        else alert(err.message || 'Error');
      }
    };
    var rst = editPop.querySelector('#lmu-reset');
    if (rst) rst.onclick = async function () {
      try {
        var res = await fetch(urlReset(state.riderId) + (urlReset(state.riderId).indexOf('?') >= 0 ? '&' : '?') + 'date=' + encodeURIComponent(state.date), {
          method: 'DELETE',
          headers: { Accept: 'application/json', 'X-CSRF-TOKEN': csrf, 'X-Requested-With': 'XMLHttpRequest' }
        });
        var json = await res.json();
        if (!res.ok) throw new Error(json.message || 'Reset failed');
        applyRow(state.tr, json);
        updateInsight(json.counts);
        closeEdit();
      } catch (err) {
        if (window.Swal) Swal.fire({ icon: 'error', title: 'Could not reset', text: err.message || 'Error' });
        else alert(err.message || 'Error');
      }
    };
  }

  async function fetchToday(riderId, force) {
    var key = String(riderId);
    if (!force && payloadCache[key]) return payloadCache[key];
    if (!force && inflight[key]) return inflight[key];
    inflight[key] = (async function () {
      var res = await fetch(urlToday(riderId), {
        headers: { Accept: 'application/json', 'X-Requested-With': 'XMLHttpRequest' }
      });
      var json = await res.json();
      if (!res.ok) throw new Error(json.message || 'Load failed');
      payloadCache[key] = json;
      return json;
    })();
    try {
      return await inflight[key];
    } finally {
      delete inflight[key];
    }
  }

  // Single click = details, double-click = edit. Hover popovers removed.
  document.addEventListener('click', function (e) {
    if (e.detail > 1) return; // ignore click that is part of a double-click
    if (e.target.closest('[data-lmu-hover-close]')) {
      e.preventDefault();
      e.stopPropagation();
      closeHover();
      return;
    }
    if (editPop && editPop.contains(e.target)) return;
    if (hoverPop && hoverPop.contains(e.target)) return;
    var open = e.target.closest('[data-lmu-open]');
    if (!open) {
      if (hoverPop && !e.target.closest('#lmu-hover')) closeHover();
      return;
    }
    e.preventDefault();
    e.stopPropagation();
    showDetailFor(open);
  }, true);

  document.addEventListener('dblclick', function (e) {
    var open = e.target.closest('[data-lmu-open]');
    if (!open) return;
    e.preventDefault();
    e.stopPropagation();
    openEditFor(open);
  }, true);

  document.addEventListener('keydown', function (e) {
    if (e.key !== 'Escape') return;
    if (editPop) closeEdit();
    else closeHover();
  });

  // Online minutes tick on cards
  setInterval(function () {
    document.querySelectorAll('tr[data-lmu-online="1"]').forEach(function (tr) {
      var saved = tr.dataset.lmuOnlineSaved;
      var base = parseInt(tr.dataset.lmuOnlineMin || '0', 10) || 0;
      if (!saved) return;
      var extra = Math.max(0, Math.floor((Date.now() - Date.parse(saved)) / 60000));
      var mins = base; // base already includes server-side extra at render; recompute from saved stamp if available
      // Prefer recomputing from original stored minutes: data-lmu-online-min is live total from server at paint.
      // Tick by comparing to page load is hard; bump displayed pill from current text + 1/min is noisy.
      // Instead refresh pill using online_saved_at as anchor and subtract known live total offset.
      var card = tr.querySelector('.lmu-card .lmu-l2 .lmu-pill');
      if (!card) return;
      var sched = tr.dataset.lmuSched || '0';
      var hours = Math.round(((base + Math.max(0, Math.floor((Date.now() - Date.parse(saved)) / 60000) - 0)) / 60) * 10) / 10;
      // Server already added (now-saved) into online_minutes at render; only advance past that.
      var paintedAt = tr.dataset.lmuPaintedAt || (tr.dataset.lmuPaintedAt = String(Date.now()));
      var advance = Math.max(0, Math.floor((Date.now() - parseInt(paintedAt, 10)) / 60000));
      hours = Math.round(((base + advance) / 60) * 10) / 10;
      card.textContent = '⏱ ' + hours + '/' + sched + 'h';
    });
  }, 30000);
})();
