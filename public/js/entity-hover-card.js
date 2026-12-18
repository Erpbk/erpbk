/**
 * Global entity name hover card (photo → ID → name).
 * Works for any .emp-name-link with data-hv-id / data-hv-name / data-hv-photo / data-hv-initials.
 */
(function () {
  'use strict';

  if (window.__entityHoverCardBound) {
    return;
  }
  window.__entityHoverCardBound = true;

  function ensureTip() {
    // Prefer page tip (#riderHv). Never steal #empHv (employee module owns that card).
    // If both #riderHv and a stray #entityHv exist, keep one tip to avoid double cards.
    var riderTip = document.getElementById('riderHv');
    var entityTip = document.getElementById('entityHv');
    if (riderTip && entityTip && entityTip !== riderTip) {
      entityTip.remove();
      entityTip = null;
    }
    var tip = riderTip || entityTip;
    if (tip) {
      tip.classList.add('emp-hv');
      return tip;
    }
    tip = document.createElement('div');
    tip.id = 'entityHv';
    tip.className = 'emp-hv';
    tip.setAttribute('role', 'tooltip');
    tip.setAttribute('aria-hidden', 'true');
    document.body.appendChild(tip);
    return tip;
  }

  function esc(s) {
    return String(s || '')
      .replace(/&/g, '&amp;')
      .replace(/</g, '&lt;')
      .replace(/>/g, '&gt;')
      .replace(/"/g, '&quot;');
  }

  function findLink(el) {
    if (!el || !el.closest) {
      return null;
    }
    var a = el.closest('a.emp-name-link[data-hv-id], a.emp-name-link[data-hv-name], a.emp-name-link[data-hv-photo]');
    if (!a) {
      return null;
    }
    // Employee lists own their hover via #empHv — skip so we don't show two cards.
    if (document.getElementById('empHv') && a.closest('.emp-demo')) {
      return null;
    }
    return a;
  }

  var tip = null;
  var hideT = null;

  function show(a) {
    tip = ensureTip();
    clearTimeout(hideT);
    var photo = a.getAttribute('data-hv-photo') || '';
    var initials = esc(a.getAttribute('data-hv-initials') || '');
    var id = esc(a.getAttribute('data-hv-id') || '');
    var name = esc(a.getAttribute('data-hv-name') || a.textContent || '');
    var av = photo
      ? '<img class="ava" src="' + esc(photo) + '" alt="">'
      : '<div class="ava ph">' + (initials || '?') + '</div>';

    tip.innerHTML =
      '<div class="rider-hv-card">' +
      av +
      '<div class="rider-hv-meta">' +
      (id ? '<span class="idpill">' + id + '</span>' : '') +
      '<div class="nm">' + name + '</div>' +
      '</div></div>';

    var img = tip.querySelector('img.ava');
    if (img) {
      img.addEventListener(
        'error',
        function () {
          var ph = document.createElement('div');
          ph.className = 'ava ph';
          ph.textContent = a.getAttribute('data-hv-initials') || '?';
          img.replaceWith(ph);
        },
        { once: true }
      );
    }

    tip.classList.add('show');
    tip.setAttribute('aria-hidden', 'false');

    var r = a.getBoundingClientRect();
    var tw = tip.offsetWidth || 176;
    var th = tip.offsetHeight || 210;
    var left = r.left;
    var top = r.bottom + 8;
    if (left + tw > window.innerWidth - 12) {
      left = window.innerWidth - tw - 12;
    }
    if (top + th > window.innerHeight - 12) {
      top = r.top - th - 8;
    }
    tip.style.left = Math.max(8, left) + 'px';
    tip.style.top = Math.max(8, top) + 'px';
  }

  function hide() {
    hideT = setTimeout(function () {
      if (!tip) {
        return;
      }
      tip.classList.remove('show');
      tip.setAttribute('aria-hidden', 'true');
    }, 120);
  }

  document.addEventListener('mouseover', function (e) {
    var a = findLink(e.target);
    if (a) {
      show(a);
    }
  });

  document.addEventListener('mouseout', function (e) {
    var a = findLink(e.target);
    if (!a) {
      return;
    }
    var to = e.relatedTarget;
    if (to && tip && tip.contains(to)) {
      return;
    }
    if (to && findLink(to) === a) {
      return;
    }
    hide();
  });

  document.addEventListener(
    'mouseover',
    function (e) {
      if (!tip) {
        tip = ensureTip();
      }
      if (tip && (e.target === tip || tip.contains(e.target))) {
        clearTimeout(hideT);
      }
    },
    true
  );

  document.addEventListener(
    'mouseout',
    function (e) {
      if (!tip) {
        return;
      }
      if (e.target === tip || (tip.contains(e.target) && (!e.relatedTarget || !tip.contains(e.relatedTarget)))) {
        hide();
      }
    },
    true
  );

  window.EntityHoverCard = {
    show: show,
    hide: hide,
    ensureTip: ensureTip,
  };
})();
