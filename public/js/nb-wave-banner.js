/**
 * NbWaveBanner — mark wave hosts + apply modal header classes.
 * Wave visuals/SVG animation live in CSS (::after + exact demo SVGs).
 *
 * Page banners:  class="nb-wave-banner"
 * Modal headers: class="modal-header nb-wave-modal" (+ optional nb-wave-modal--plus)
 * Rider profile: auto-enhances .rider-mhdr / section headers / .rt-head
 *
 * Stat cards: strip currency symbols + icon images from .nb-wave-banner__stat-value
 *
 * Call window.NbWaveBanner.refresh(root) after dynamic HTML inserts.
 */
(function (window, document) {
  'use strict';

  var SEL = [
    '.nb-wave-banner',
    '.nb-wave-modal',
    '.rider-prof .rider-mhdr',
    '.rider-prof .rider-docs-header',
    '.rider-prof .section-header',
    '.rider-prof .exp-card .section-header',
    '.rider-prof .card > .card-header',
    '.rider-prof .rt-head',
    '.rt-wrap .rt-head'
  ].join(', ');

  var CURRENCY_CODE_RE = /\b(?:AED|USD|EUR|GBP|PKR|INR|SAR|QAR|OMR|BHD|KWD|EGP|CAD|AUD|CHF|JPY|CNY|TRY|AFN)\b/gi;

  function ensureLayer(el) {
    if (!el) return null;
    el.setAttribute('data-nb-wave', '1');
    return el;
  }

  function cleanStatText(text) {
    var out = String(text || '')
      .replace(CURRENCY_CODE_RE, ' ')
      .replace(/[\$€£¥₹₽₩₪฿₫₴₦₡₱₲₵₸₺₼₾]/g, ' ')
      .replace(/\s+/g, ' ')
      .trim();
    return out;
  }

  function sanitizeStatValues(scope) {
    var root = scope && scope.querySelectorAll ? scope : document;
    var values = root.querySelectorAll('.nb-wave-banner__stat-value');
    for (var i = 0; i < values.length; i++) {
      var el = values[i];
      var icons = el.querySelectorAll('img.app-currency-icon, .app-currency-icon, img');
      for (var j = 0; j < icons.length; j++) {
        icons[j].remove();
      }
      if (el.childElementCount === 0) {
        var cleaned = cleanStatText(el.textContent);
        if (cleaned !== el.textContent) {
          el.textContent = cleaned;
        }
      } else {
        // Keep non-currency children; scrub text nodes only.
        for (var n = 0; n < el.childNodes.length; n++) {
          var node = el.childNodes[n];
          if (node.nodeType === 3) {
            var next = cleanStatText(node.nodeValue);
            if (next !== String(node.nodeValue || '').trim()) {
              node.nodeValue = next ? (' ' + next + ' ') : ' ';
            }
          }
        }
      }
    }
  }

  function refresh(root) {
    var scope = root && root.querySelectorAll ? root : document;
    var list = scope.querySelectorAll(SEL);
    for (var i = 0; i < list.length; i++) ensureLayer(list[i]);
    if (root && root.matches && root.matches(SEL)) {
      ensureLayer(root);
    }
    sanitizeStatValues(scope);
    if (root && root.classList && root.classList.contains('nb-wave-banner')) {
      sanitizeStatValues(root);
    }
  }

  function applyModal(header, opts) {
    if (!header) return null;
    opts = opts || {};
    header.classList.add('nb-wave-modal');
    if (opts.plus !== false) header.classList.add('nb-wave-modal--plus');
    header.classList.remove('nb-wave-banner', 'nb-wave-banner--sm');
    ensureLayer(header);
    return header;
  }

  window.NbWaveBanner = {
    refresh: refresh,
    ensure: ensureLayer,
    applyModal: applyModal,
    sanitizeStats: sanitizeStatValues
  };

  if (document.readyState === 'loading') {
    document.addEventListener('DOMContentLoaded', function () { refresh(); });
  } else {
    refresh();
  }

  document.addEventListener('shown.bs.modal', function (e) {
    refresh(e.target || document);
  });

  if (window.MutationObserver) {
    var moTimer = null;
    var mo = new MutationObserver(function () {
      if (moTimer) clearTimeout(moTimer);
      moTimer = setTimeout(function () { sanitizeStatValues(document); }, 80);
    });
    function observe() {
      if (!document.body) return;
      mo.observe(document.body, { childList: true, subtree: true, characterData: true });
    }
    if (document.body) observe();
    else document.addEventListener('DOMContentLoaded', observe);
  }

  if (window.jQuery) {
    window.jQuery(document).on('shown.bs.modal', '.modal', function () {
      refresh(this);
    });
  }
})(window, document);
