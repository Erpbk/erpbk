@php
  $optionIdParam = (string) ($topBarConfig['request']['option_id'] ?? 'top_option_id');
  $statusParam = (string) ($topBarConfig['request']['status'] ?? '');
  $statKeys = array_keys(app(\App\Services\Module\TopBarListingService::class)->statDefinitions($topBarModuleKey));
  $defaultStatuses = $topBarConfig['listing_default_statuses'] ?? $statKeys;
  $sliderId = $sliderId ?? ('erpTopBarSlider_' . preg_replace('/[^a-z0-9_]/', '_', $topBarModuleKey));
@endphp
<script>
(function() {
  var cfg = {
    moduleKey: @json($topBarModuleKey),
    optionIdParam: @json($optionIdParam),
    statusParam: @json($statusParam),
    statusAsArray: @json($statusParam !== '' && !in_array($statusParam, ['bike_top_wh'], true)),
    trackId: @json($trackId),
    sliderId: @json($sliderId),
    defaultStatuses: @json(array_values($defaultStatuses)),
  };

  function isStatusParamKey(key) {
    return key === cfg.statusParam || key.indexOf(cfg.statusParam + '[') === 0;
  }

  function clearStatusParams(url) {
    if (!cfg.statusParam) return;
    Array.from(url.searchParams.keys()).forEach(function(key) {
      if (isStatusParamKey(key)) {
        url.searchParams.delete(key);
      }
    });
  }

  function expandStatusKey(statusKey) {
    if (cfg.moduleKey === 'employees' && statusKey === 'inactive') {
      return ['inactive', 'on_leave'];
    }
    return [statusKey];
  }

  function setStatusParams(url, statuses) {
    if (!cfg.statusParam || !statuses.length) return;
    var expanded = [];
    statuses.forEach(function(s) {
      expandStatusKey(s).forEach(function(v) {
        if (expanded.indexOf(v) === -1) expanded.push(v);
      });
    });
    if (cfg.statusAsArray) {
      expanded.forEach(function(s) {
        url.searchParams.append(cfg.statusParam + '[]', s);
      });
    } else {
      url.searchParams.set(cfg.statusParam, expanded[0]);
    }
  }

  function getStatusValues(url) {
    if (!cfg.statusParam) return [];
    var values = [];
    url.searchParams.forEach(function(value, key) {
      if (!isStatusParamKey(key) || !value) return;
      if (values.indexOf(value) === -1) values.push(value);
    });
    return values;
  }

  function filterByTopOption(optionId) {
    var url = new URL(window.location.href);
    if (url.searchParams.get(cfg.optionIdParam) === String(optionId)) {
      url.searchParams.delete(cfg.optionIdParam);
      clearStatusParams(url);
      window.location.href = url.toString();
      return;
    }
    url.searchParams.delete(cfg.optionIdParam);
    clearStatusParams(url);
    url.searchParams.set(cfg.optionIdParam, String(optionId));
    setStatusParams(url, cfg.defaultStatuses);
    window.location.href = url.toString();
  }

  function filterByTopOptionStatus(optionId, statusKey) {
    var url = new URL(window.location.href);
    var currentOptionId = url.searchParams.get(cfg.optionIdParam);
    var currentStatuses = getStatusValues(url);
    var targetStatuses = expandStatusKey(statusKey);
    var isSelected = targetStatuses.every(function(s) { return currentStatuses.includes(s); });
    var optionOnlySelected = currentOptionId === String(optionId) && currentStatuses.length === 0;

    if (currentOptionId === String(optionId) && (isSelected || optionOnlySelected)) {
      if (optionOnlySelected) {
        url.searchParams.delete(cfg.optionIdParam);
        clearStatusParams(url);
      } else {
        var newStatuses = currentStatuses.filter(function(s) { return targetStatuses.indexOf(s) === -1; });
        clearStatusParams(url);
        setStatusParams(url, newStatuses);
        if (newStatuses.length === 0) {
          url.searchParams.delete(cfg.optionIdParam);
        }
      }
    } else {
      url.searchParams.set(cfg.optionIdParam, String(optionId));
      clearStatusParams(url);
      setStatusParams(url, [statusKey]);
    }
    window.location.href = url.toString();
  }

  function initTickerDrag(tk, track) {
    if (!tk || !track || tk.dataset.dragInit === '1') return;
    tk.dataset.dragInit = '1';
    var down = false;
    var moved = false;
    var sx = 0;
    var baseX = 0;
    var half = 0;
    var reduce = window.matchMedia('(prefers-reduced-motion: reduce)').matches;

    function measure() {
      half = track.scrollWidth / 2;
    }
    function readX() {
      var t = window.getComputedStyle(track).transform;
      if (!t || t === 'none') return 0;
      try { return new DOMMatrixReadOnly(t).m41; } catch (err) { return 0; }
    }
    function wrapX(x) {
      if (half <= 0) return x;
      while (x <= -half) x += half;
      while (x > 0) x -= half;
      return x;
    }
    function applyX(x) {
      track.style.transform = 'translate3d(' + wrapX(x) + 'px,0,0)';
    }
    function enterManual() {
      baseX = readX();
      tk.classList.add('is-manual');
      applyX(baseX);
    }
    function exitManual() {
      tk.classList.remove('is-manual', 'dragging');
      if (!reduce) track.style.removeProperty('transform');
    }

    measure();
    tk.addEventListener('mouseleave', function () {
      if (down) return;
      if (!reduce) exitManual();
    });
    tk.addEventListener('pointerdown', function (e) {
      if (e.pointerType === 'mouse' && e.button !== 0) return;
      down = true;
      moved = false;
      sx = e.clientX;
      enterManual();
      baseX = readX();
      tk.classList.add('dragging');
      try { tk.setPointerCapture(e.pointerId); } catch (err) {}
    });
    tk.addEventListener('pointermove', function (e) {
      if (!down) return;
      var dx = e.clientX - sx;
      if (Math.abs(dx) > 4) moved = true;
      applyX(baseX + dx);
    });
    function endDrag(e) {
      if (!down) return;
      down = false;
      tk.classList.remove('dragging');
      try {
        if (e && e.pointerId != null) tk.releasePointerCapture(e.pointerId);
      } catch (err) {}
      tk.dataset.justDragged = moved ? '1' : '0';
    }
    tk.addEventListener('pointerup', endDrag);
    tk.addEventListener('pointercancel', endDrag);
    tk.addEventListener('wheel', function (e) {
      e.preventDefault();
      enterManual();
      baseX = wrapX(readX() - (Math.abs(e.deltaX) > Math.abs(e.deltaY) ? e.deltaX : e.deltaY));
      applyX(baseX);
    }, { passive: false });
  }

  function initErpTopBarSlider(trackEl) {
    if (!trackEl) return;
    var wrap = document.getElementById(cfg.sliderId);
    var tk = wrap ? wrap.querySelector('.rl-ticker') : null;
    if (window.RlTicker && typeof window.RlTicker.fill === 'function' && tk) {
      window.RlTicker.fill(tk, trackEl);
    }
    initTickerDrag(tk, trackEl);
  }

  document.addEventListener('DOMContentLoaded', function() {
    var wrap = document.getElementById(cfg.sliderId);
    var track = document.getElementById(cfg.trackId);
    if (!wrap || !track) return;

    wrap.addEventListener('click', function (e) {
      var tk = wrap.querySelector('.rl-ticker');
      if (tk && tk.dataset.justDragged === '1') {
        tk.dataset.justDragged = '0';
        return;
      }
      var stat = e.target.closest('.rl-box[data-stat-key]');
      var card = e.target.closest('.rl-card[data-option-id]');
      if (!card || !wrap.contains(card)) return;
      var optionId = card.getAttribute('data-option-id');
      if (stat && wrap.contains(stat)) {
        e.preventDefault();
        e.stopPropagation();
        if (cfg.statusParam) {
          filterByTopOptionStatus(optionId, stat.getAttribute('data-stat-key'));
        } else {
          filterByTopOption(optionId);
        }
        return;
      }
      filterByTopOption(optionId);
    });

    initErpTopBarSlider(track);
  });

  window.filterByTopOption = filterByTopOption;
  window.filterByTopOptionStatus = filterByTopOptionStatus;
  window.initErpTopBarSlider = initErpTopBarSlider;
})();
</script>
