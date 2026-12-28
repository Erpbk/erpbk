/**
 * Fuel Cards / Companies / Transactions list-filter AJAX.
 * Uses X-Requested-With JSON fragments (not shell soft-nav headers).
 */
(function (window, document) {
  'use strict';

  function listRoot() {
    return document.querySelector('[data-list-filter-ajax]');
  }

  function indexUrl() {
    var root = listRoot();
    return (root && root.getAttribute('data-index-url')) || window.location.pathname;
  }

  var ajaxSeq = 0;

  function currentQueryParams() {
    return Object.fromEntries(new URL(window.location.href).searchParams.entries());
  }

  function searchInput() {
    return document.getElementById('quickSearch');
  }

  function buildParams(extra) {
    var params = {};
    var form = document.getElementById('filterForm');
    if (form) {
      new FormData(form).forEach(function (value, key) {
        if (key === '_token') return;
        var v = String(value || '').trim();
        if (v !== '') params[key] = v;
      });
    }

    var search = searchInput();
    if (search) {
      var q = String(search.value || '').trim();
      if (q) params.quick_search = q;
      else delete params.quick_search;
    }

    var current = currentQueryParams();
    if (current.per_page) params.per_page = current.per_page;
    if (!document.getElementById('other') && current.other && !params.other) {
      params.other = current.other;
    }

    var merged = Object.assign(params, extra || {});
    Object.keys(merged).forEach(function (key) {
      if (merged[key] === '' || merged[key] == null) delete merged[key];
    });
    return merged;
  }

  function setFieldValue(el, value) {
    if (!el) return;
    el.value = value == null ? '' : String(value);
    if (window.jQuery && window.jQuery(el).hasClass('select2-hidden-accessible')) {
      window.jQuery(el).val(el.value).trigger('change.select2');
    }
  }

  function syncFormFromParams(params) {
    var form = document.getElementById('filterForm');
    if (form) {
      Array.prototype.forEach.call(form.elements, function (el) {
        if (!el.name || el.name === '_token') return;
        setFieldValue(el, params[el.name] || '');
      });
    }
    var search = searchInput();
    if (search) search.value = params.quick_search || '';
  }

  function closeFilter() {
    var sidebar = document.getElementById('filterSidebar');
    var overlay = document.getElementById('filterOverlay');
    if (sidebar) sidebar.classList.remove('open');
    if (overlay) overlay.classList.remove('show');
  }

  function removeLiftedPagers() {
    var tableData = document.getElementById('table-data');
    var card = tableData && tableData.closest('.card');
    if (!card) return;
    Array.prototype.forEach.call(Array.prototype.slice.call(card.children), function (child) {
      if (child === tableData) return;
      if (
        child.classList.contains('erp-pager-wrap') ||
        child.classList.contains('global-pagination-container') ||
        child.classList.contains('rl-pager') ||
        child.querySelector('.global-pagination-container, .rl-pager')
      ) {
        child.remove();
      }
    });
  }

  function applyStats(stats) {
    if (!stats) return;
    var map = {
      total: ['total_orders', 'total_companies'],
      active: ['avg_ontime', 'active_companies'],
      inactive: ['inactive_companies'],
      deactivated: ['total_rejected'],
      lost: ['total_lost'],
      in_office: ['total_in_office'],
      absconded: ['total_absconded'],
      no_vehicle: ['total_no_vehicle'],
      vehicle_changed: ['total_vehicle_changed']
    };
    Object.keys(map).forEach(function (key) {
      if (stats[key] == null) return;
      map[key].forEach(function (id) {
        var el = document.getElementById(id);
        if (el) el.textContent = stats[key];
      });
    });

    var chips = document.querySelectorAll('.nb-wave-banner .nb-wave-banner__stat');
    var cards = document.querySelectorAll('.totals-cards .total-card');
    for (var i = 0; i < chips.length && i < cards.length; i++) {
      var valueEl = chips[i].querySelector('.nb-wave-banner__stat-value');
      var cardValue = cards[i].querySelector('.value');
      if (valueEl && cardValue) valueEl.textContent = cardValue.textContent;
    }
    if (window.NbWaveBanner && typeof window.NbWaveBanner.sanitizeStats === 'function') {
      window.NbWaveBanner.sanitizeStats(document);
    }
  }

  function syncCardStatLinks() {
    var root = listRoot();
    if (!root) return;
    var links = root.querySelectorAll('a.total-card[data-other]');
    if (!links.length) return;
    var params = currentQueryParams();
    var currentOther = String(params.other || '').toLowerCase();
    if (currentOther === 'vehicle-changed') currentOther = 'vehicle_changed';

    Array.prototype.forEach.call(links, function (link) {
      var other = link.getAttribute('data-other');
      var active = currentOther === other;
      link.classList.toggle('is-active', active);
      var next = Object.assign({}, params);
      delete next.page;
      if (active) delete next.other;
      else next.other = other;
      var query = new URLSearchParams(next).toString();
      link.setAttribute('href', indexUrl() + (query ? '?' + query : ''));
      link.setAttribute('title', active ? link.getAttribute('data-clear-title') : link.getAttribute('data-filter-title'));
    });
  }

  function replaceTable(html) {
    var tableData = document.getElementById('table-data');
    if (!tableData) return;
    removeLiftedPagers();
    if (window.jQuery) {
      window.jQuery(tableData).html(html || '');
    } else {
      tableData.innerHTML = html || '';
    }
    if (window.ErpModuleChrome && typeof window.ErpModuleChrome.refresh === 'function') {
      window.ErpModuleChrome.refresh();
    }
  }

  function showListLoading(on) {
    var overlay = document.getElementById('loading-overlay');
    if (overlay) overlay.style.display = on ? 'flex' : 'none';
  }

  function loadList(params, pushHistory) {
    if (!listRoot()) return;
    var seq = ++ajaxSeq;
    showListLoading(true);
    var loaderStart = Date.now();
    var requestParams = Object.assign({}, params || {});
    delete requestParams._token;
    var urlBase = indexUrl();

    var query = new URLSearchParams(requestParams).toString();
    fetch(urlBase + (query ? '?' + query : ''), {
      method: 'GET',
      headers: {
        'X-Requested-With': 'XMLHttpRequest',
        'Accept': 'application/json'
      }
    })
      .then(function (r) { return r.json(); })
      .then(function (data) {
        if (seq !== ajaxSeq) return;
        replaceTable(data.html || data.tableData || '');
        applyStats(data.stats);
        if (pushHistory !== false) {
          history.pushState(null, '', urlBase + (query ? '?' + query : ''));
        }
        syncCardStatLinks();
      })
      .catch(function (err) { console.error(err); })
      .finally(function () {
        var elapsed = Date.now() - loaderStart;
        var remaining = 1000 - elapsed;
        setTimeout(function () {
          if (seq === ajaxSeq) showListLoading(false);
        }, remaining > 0 ? remaining : 0);
      });
  }

  window.loadFuelList = loadList;
  window.fuelListAjaxReinit = function () {
    syncCardStatLinks();
  };

  if (window.__fuelListAjaxBound) {
    window.fuelListAjaxReinit();
    return;
  }
  window.__fuelListAjaxBound = true;

  document.addEventListener('submit', function (e) {
    var form = e.target;
    if (!form || form.id !== 'filterForm' || !listRoot()) return;
    e.preventDefault();
    closeFilter();
    loadList(buildParams({ page: 1 }));
  });

  document.addEventListener('keyup', function (e) {
    if (!listRoot()) return;
    var input = e.target;
    if (!input || input.id !== 'quickSearch') return;
    if (e.key !== 'Enter' && String(input.value || '').length !== 0) return;
    e.preventDefault();
    e.stopImmediatePropagation();
    var hidden = document.querySelector('#filterForm input[name="quick_search"]');
    if (hidden) hidden.value = String(input.value || '').trim();
    loadList(buildParams({ page: 1 }));
  }, true);

  document.addEventListener('click', function (e) {
    var root = listRoot();
    if (!root) return;
    var statLink = e.target.closest('a.total-card[data-other]');
    if (statLink && root.contains(statLink)) {
      e.preventDefault();
      var other = statLink.getAttribute('data-other') || '';
      var currentOther = String(currentQueryParams().other || '').toLowerCase();
      if (currentOther === 'vehicle-changed') currentOther = 'vehicle_changed';
      var params = buildParams({ page: 1 });
      if (currentOther === other) delete params.other;
      else params.other = other;
      var otherSelect = document.getElementById('other');
      if (otherSelect) setFieldValue(otherSelect, params.other || '');
      loadList(params);
      return;
    }

    var pageLink = e.target.closest('.global-pagination-container a.rl-pg, .rl-pager a.rl-pg, .erp-pager-wrap a.rl-pg');
    if (!pageLink || !pageLink.getAttribute('href')) return;
    if (pageLink.closest('.modal, .filter-sidebar')) return;
    e.preventDefault();
    var url = new URL(pageLink.href, window.location.origin);
    loadList(buildParams({ page: url.searchParams.get('page') || '1' }));
  }, true);

  document.addEventListener('change', function (e) {
    if (!listRoot()) return;
    if (!e.target || !e.target.classList.contains('gp-per-page')) return;
    if (e.target.closest('.modal, .filter-sidebar')) return;
    e.preventDefault();
    e.stopImmediatePropagation();
    var params = buildParams({ per_page: e.target.value });
    delete params.page;
    loadList(params);
  }, true);

  window.addEventListener('popstate', function () {
    var root = listRoot();
    if (!root) return;
    var listPath = new URL(indexUrl(), window.location.origin).pathname.replace(/\/+$/, '');
    var currentPath = window.location.pathname.replace(/\/+$/, '');
    if (currentPath !== listPath) return;
    var params = currentQueryParams();
    syncFormFromParams(params);
    loadList(params, false);
  });

  if (listRoot()) syncCardStatLinks();
})(window, document);
