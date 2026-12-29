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
  var toastTimer;

  function currentQueryParams() {
    return Object.fromEntries(new URL(window.location.href).searchParams.entries());
  }

  function searchInput() {
    return document.getElementById('q') || document.getElementById('quickSearch');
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
    var next = value == null ? '' : String(value);
    if (el.tagName === 'SELECT' && next !== '') {
      var hasOption = Array.prototype.some.call(el.options, function (opt) {
        return String(opt.value) === next;
      });
      if (!hasOption) {
        var opt = document.createElement('option');
        opt.value = next;
        opt.textContent = next;
        el.appendChild(opt);
      }
    }
    el.value = next;
    if (window.jQuery && window.jQuery(el).hasClass('select2-hidden-accessible')) {
      window.jQuery(el).val(el.value).trigger('change.select2');
    }
  }

  function initFuelRiderSearch() {
    if (!window.jQuery || !window.jQuery.fn || !window.jQuery.fn.select2) return;
    var $ = window.jQuery;
    $('.fuel-rider-search').each(function () {
      var $el = $(this);
      var url = $el.data('search-riders') || '';
      if (!url) return;
      if ($el.hasClass('select2-hidden-accessible')) {
        $el.select2('destroy');
      }
      $el.select2({
        dropdownParent: $(document.body),
        allowClear: true,
        width: '100%',
        placeholder: $el.data('placeholder') || 'Type rider ID or name…',
        minimumInputLength: 1,
        ajax: {
          url: url,
          dataType: 'json',
          delay: 250,
          data: function (params) {
            return { q: params.term || '' };
          },
          processResults: function (data) {
            return { results: data.results || [] };
          },
          cache: true
        }
      });
    });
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
    var btn = document.getElementById('filterBtn');
    if (sidebar) sidebar.classList.remove('open');
    if (overlay) overlay.classList.remove('show');
    if (btn) btn.classList.remove('is-open');
  }

  function closeActions() {
    var menu = document.getElementById('actMenu');
    var btn = document.getElementById('actBtn');
    if (menu) menu.hidden = true;
    if (btn) {
      btn.setAttribute('aria-expanded', 'false');
      btn.classList.remove('is-open');
      var dd = btn.closest('.rl-dd');
      if (dd) dd.classList.remove('is-open');
    }
  }

  function applyStats(stats) {
    if (!stats) return;
    var map = {
      total: ['total_orders', 'total_companies', 'total_transactions'],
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
        if (!el) return;
        var value = stats[key];
        if (id === 'total_transactions') {
          value = Number(value || 0).toLocaleString();
        }
        el.textContent = value;
      });
    });
    if (window.NbWaveBanner && typeof window.NbWaveBanner.sanitizeStats === 'function') {
      window.NbWaveBanner.sanitizeStats(document);
    }
  }

  function syncCardStatLinks() {
    var root = listRoot();
    if (!root) return;
    var links = root.querySelectorAll('[data-other]');
    if (!links.length) return;
    var params = currentQueryParams();
    var currentOther = String(params.other || '').toLowerCase();
    if (currentOther === 'vehicle-changed') currentOther = 'vehicle_changed';

    Array.prototype.forEach.call(links, function (link) {
      if (!link.classList.contains('nb-wave-banner__stat') && !link.classList.contains('total-card')) return;
      var other = link.getAttribute('data-other');
      var active = currentOther === other;
      link.classList.toggle('is-active', active);
      var next = Object.assign({}, params);
      delete next.page;
      if (active) delete next.other;
      else next.other = other;
      var query = new URLSearchParams(next).toString();
      if (link.tagName === 'A') {
        link.setAttribute('href', indexUrl() + (query ? '?' + query : ''));
      }
      link.setAttribute('title', active ? link.getAttribute('data-clear-title') : link.getAttribute('data-filter-title'));
    });
  }

  function replaceTable(html, paginationHtml) {
    var tbox = document.getElementById('tbox');
    var pagerWrap = document.getElementById('rlPagerWrap');
    if (tbox) {
      if (window.jQuery) window.jQuery(tbox).html(html || '');
      else tbox.innerHTML = html || '';
    }
    if (pagerWrap) pagerWrap.innerHTML = paginationHtml || '';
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
        replaceTable(data.html || data.tableData || '', data.pagination || data.paginationLinks || '');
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

  function toast(msg) {
    var el = document.getElementById('rlToast');
    if (!el) return;
    el.textContent = msg;
    el.hidden = false;
    clearTimeout(toastTimer);
    toastTimer = setTimeout(function () { el.hidden = true; }, 2400);
  }

  function copyTable() {
    var table = document.getElementById('dataTableBuilder');
    if (!table) return;
    var headers = Array.prototype.map.call(table.querySelectorAll('thead th'), function (th) {
      return String((th.childNodes[0] && th.childNodes[0].textContent) || th.textContent || '').replace(/[⇅↑↓]/g, '').trim();
    });
    var rows = Array.prototype.filter.call(table.querySelectorAll('tbody tr'), function (tr) {
      return !tr.querySelector('.rl-empty');
    });
    var lines = [headers.join('\t')];
    rows.forEach(function (tr) {
      lines.push(Array.prototype.map.call(tr.children, function (td) {
        return String(td.innerText || '').replace(/\s+/g, ' ').trim();
      }).join('\t'));
    });
    if (navigator.clipboard && navigator.clipboard.writeText) {
      navigator.clipboard.writeText(lines.join('\n')).then(function () {
        toast('Copied ' + rows.length + ' row' + (rows.length === 1 ? '' : 's') + ' to clipboard');
      }).catch(function () {
        toast('Could not copy to clipboard');
      });
      return;
    }
    toast('Could not copy to clipboard');
  }

  function resetList() {
    var url = indexUrl();
    if (window.fuelContentNav && typeof window.fuelContentNav.swapTo === 'function') {
      window.fuelContentNav.swapTo(url, true);
      return;
    }
    window.location.href = url;
  }

  window.loadFuelList = loadList;
  window.fuelListAjaxReinit = function () {
    syncCardStatLinks();
    closeActions();
    closeFilter();
    initFuelRiderSearch();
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

  document.addEventListener('keydown', function (e) {
    if (!listRoot()) return;
    var input = e.target;
    if (!input || (input.id !== 'q' && input.id !== 'quickSearch')) return;
    if (e.key !== 'Enter') return;
    e.preventDefault();
    var hidden = document.querySelector('#filterForm input[name="quick_search"]');
    if (hidden) hidden.value = String(input.value || '').trim();
    loadList(buildParams({ page: 1 }));
  }, true);

  document.addEventListener('search', function (e) {
    if (!listRoot()) return;
    var input = e.target;
    if (!input || (input.id !== 'q' && input.id !== 'quickSearch')) return;
    if (input.value) return;
    loadList(buildParams({ page: 1 }));
  }, true);

  document.addEventListener('click', function (e) {
    var root = listRoot();
    if (!root) {
      return;
    }

    if (e.target.closest('#actBtn')) {
      e.stopPropagation();
      var menu = document.getElementById('actMenu');
      var btn = document.getElementById('actBtn');
      var open = menu && menu.hidden;
      if (menu) menu.hidden = !open;
      if (btn) {
        btn.setAttribute('aria-expanded', open ? 'true' : 'false');
        btn.classList.toggle('is-open', !!open);
        var dd = btn.closest('.rl-dd');
        if (dd) dd.classList.toggle('is-open', !!open);
      }
      return;
    }
    if (!e.target.closest('.rl-dd')) closeActions();

    if (e.target.closest('#copyBtn')) {
      copyTable();
      return;
    }
    if (e.target.closest('#resetFiltersBtn')) {
      resetList();
      return;
    }

    var statLink = e.target.closest('[data-other]');
    if (statLink && root.contains(statLink) && (statLink.classList.contains('nb-wave-banner__stat') || statLink.classList.contains('total-card'))) {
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

    var pageLink = e.target.closest('#rlPagerWrap a[data-page], .rl-pager a.rl-pg, .global-pagination-container a.rl-pg');
    if (!pageLink) return;
    if (pageLink.closest('.modal, .filter-sidebar')) return;
    var page = pageLink.getAttribute('data-page');
    if (!page && pageLink.getAttribute('href')) {
      try {
        page = new URL(pageLink.href, window.location.origin).searchParams.get('page');
      } catch (err) {
        page = null;
      }
    }
    if (!page) return;
    e.preventDefault();
    loadList(buildParams({ page: page }));
  }, true);

  document.addEventListener('change', function (e) {
    if (!listRoot()) return;
    if (!e.target) return;
    if (e.target.id !== 'rlPerPage' && !e.target.classList.contains('gp-per-page')) return;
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

  if (listRoot()) {
    syncCardStatLinks();
    initFuelRiderSearch();
  }
})(window, document);
