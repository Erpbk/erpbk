/**
 * NbWaveBanner — inject full-width wave layers + keep them animating.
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

  var LAYER = 'nb-wave-banner__layer';
  var WAVE = 'nb-wave-banner__wave';
  var FRONT = 'nb-wave-banner__wave--front';
  var looping = false;
  var t0 = null;

  function ensureLayer(el) {
    if (!el) return null;
    el.setAttribute('data-nb-wave', '1');
    var layer = el.querySelector('.' + LAYER);
    if (!layer) {
      layer = document.createElement('div');
      layer.className = LAYER;
      layer.setAttribute('aria-hidden', 'true');
      layer.innerHTML =
        '<span class="' + WAVE + '"></span>' +
        '<span class="' + WAVE + ' ' + FRONT + '"></span>';
      el.insertBefore(layer, el.firstChild);
    } else if (!layer.querySelector('.' + WAVE)) {
      layer.innerHTML =
        '<span class="' + WAVE + '"></span>' +
        '<span class="' + WAVE + ' ' + FRONT + '"></span>';
    }

    var nodes = layer.querySelectorAll('.' + WAVE);
    for (var i = 0; i < nodes.length; i++) {
      nodes[i].style.animation = 'none';
      nodes[i].style.transform = 'none';
      nodes[i].style.willChange = 'background-position';
    }
    return layer;
  }

  function isModalWave(node) {
    return !!(node && node.closest && node.closest('.nb-wave-modal'));
  }

  function refresh(root) {
    var scope = root && root.querySelectorAll ? root : document;
    var list = scope.querySelectorAll(SEL);
    for (var i = 0; i < list.length; i++) ensureLayer(list[i]);
    if (root && root.matches && root.matches(SEL)) {
      ensureLayer(root);
    }
    startLoop();
  }

  function applyModal(header, opts) {
    if (!header) return null;
    opts = opts || {};
    header.classList.add('nb-wave-modal');
    if (opts.plus !== false) header.classList.add('nb-wave-modal--plus');
    header.classList.remove('nb-wave-banner', 'nb-wave-banner--sm');
    ensureLayer(header);
    startLoop();
    return header;
  }

  function startLoop() {
    if (looping) return;
    looping = true;
    t0 = null;
    function frame(ts) {
      if (t0 == null) t0 = ts;
      var t = (ts - t0) / 1000;
      var backs = document.querySelectorAll('.' + WAVE + ':not(.' + FRONT + ')');
      var fronts = document.querySelectorAll('.' + FRONT);
      var i;
      for (i = 0; i < backs.length; i++) {
        var backSpeed = isModalWave(backs[i]) ? 110 : 80;
        backs[i].style.backgroundPosition = (-((t * backSpeed) % 640)) + 'px bottom';
      }
      for (i = 0; i < fronts.length; i++) {
        var frontSpeed = isModalWave(fronts[i]) ? 95 : 72;
        fronts[i].style.backgroundPosition = (-((t * frontSpeed) % 360)) + 'px bottom';
      }
      window.requestAnimationFrame(frame);
    }
    window.requestAnimationFrame(frame);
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
