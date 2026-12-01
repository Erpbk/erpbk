/**
 * NbWaveBanner — mark wave hosts + apply modal header classes.
 * Wave visuals/SVG animation live in CSS (::after + exact demo SVGs).
 *
 * Page banners:  class="nb-wave-banner"
 * Modal headers: class="modal-header nb-wave-modal" (+ optional nb-wave-modal--plus)
 * Rider profile: auto-enhances .rider-mhdr / section headers / .rt-head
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

  function ensureLayer(el) {
    if (!el) return null;
    el.setAttribute('data-nb-wave', '1');
    return el;
  }

  function refresh(root) {
    var scope = root && root.querySelectorAll ? root : document;
    var list = scope.querySelectorAll(SEL);
    for (var i = 0; i < list.length; i++) ensureLayer(list[i]);
    if (root && root.matches && root.matches(SEL)) {
      ensureLayer(root);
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
    applyModal: applyModal
  };

  if (document.readyState === 'loading') {
    document.addEventListener('DOMContentLoaded', function () { refresh(); });
  } else {
    refresh();
  }

  document.addEventListener('shown.bs.modal', function (e) {
    refresh(e.target || document);
  });

  if (window.jQuery) {
    window.jQuery(document).on('shown.bs.modal', '.modal', function () {
      refresh(this);
    });
  }
})(window, document);
