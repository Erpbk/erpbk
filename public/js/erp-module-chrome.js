/**
 * ERP-wide rider chrome: wave banners + modal wave headers.
 * Skips rider profile pages and any page that already rendered a banner.
 */
(function (window, document) {
  'use strict';

  var BANNER_ID = 'erpAutoWaveBanner';

  function pageTitle() {
    var raw = String(document.title || '').split('|')[0].trim();
    if (raw) return raw;
    var heading = document.querySelector('.content-wrapper h1, .content-wrapper h2, .content-wrapper h4');
    return heading ? String(heading.textContent || '').trim() : 'Module';
  }

  function textOf(el) {
    return el ? String(el.textContent || '').replace(/\s+/g, ' ').trim() : '';
  }

  function isOffPageBanner(el) {
    return !!(el.closest('.modal, .rl-modal, .rl-cc-modal, .offcanvas, .column-control-sidebar, .filter-sidebar, .layout-menu, .layout-navbar'));
  }

  function existingPageBanner() {
    var list = document.querySelectorAll('.nb-wave-banner');
    for (var i = 0; i < list.length; i++) {
      var el = list[i];
      if (el.id === BANNER_ID) continue;
      if (isOffPageBanner(el)) continue;
      return el;
    }
    return null;
  }

  function shouldSkipBanner() {
    if (!document.querySelector('.content-wrapper')) return true;
    if (document.querySelector('.rider-prof, .rt-wrap, .br-expenses-page, .bike-view-layout')) return true;
    if (document.getElementById(BANNER_ID)) return true;
    if (existingPageBanner()) return true;
    if (document.body.classList.contains('blank-layout')) return true;
    return false;
  }

  function collectStats() {
    var stats = [];
    var cards = document.querySelectorAll('.totals-cards .total-card, .stat-card, .summary-card');
    for (var i = 0; i < cards.length && stats.length < 10; i++) {
      var card = cards[i];
      var label = textOf(card.querySelector('.label, .stat-label, small, .text-muted')) || textOf(card.querySelector('span'));
      var value = textOf(card.querySelector('.value, .stat-value, h3, h4, strong, b'));
      if (!value) value = textOf(card);
      label = label.replace(value, '').trim() || 'Total';
      if (!value) continue;
      stats.push({ label: label, value: value });
    }
    if (!stats.length) {
      var heading = document.querySelector('.card-header h3, .card-header .card-title, .card-header h4, .content-header h2, .content-wrapper h3');
      var headings = document.querySelectorAll('.card-header h3, .card-header .card-title, .card-header h4, .content-header h2, .content-header h3, .content-wrapper h3');
      var match = null;
      for (var hi = 0; hi < headings.length; hi++) {
        match = String(headings[hi].textContent || '').match(/(\d[\d,]*)\s*Records/i);
        if (match) break;
      }
      if (!match && heading) {
        match = String(heading.textContent || '').match(/(\d[\d,]*)\s*Records/i);
      }
      if (match) {
        stats.push({ label: 'Records', value: match[1] });
      }
    }
    if (!stats.length) {
      var rows = document.querySelectorAll('.content-wrapper table tbody tr');
      var visible = 0;
      for (var r = 0; r < rows.length; r++) {
        if (rows[r].querySelector('td')) visible++;
      }
      if (visible) stats.push({ label: 'Records', value: String(visible) });
    }
    return stats;
  }

  function findInsertTarget() {
    var selectors = [
      '.module-list .rl-tbox',
      '.module-list .chq-results',
      '.module-list .rr-wrap',
      '.content-wrapper .card:has(table)',
      '.content-wrapper .table-responsive',
      '.content-wrapper table'
    ];
    for (var i = 0; i < selectors.length; i++) {
      try {
        var node = document.querySelector(selectors[i]);
        if (node) return node;
      } catch (err) {}
    }
    return document.querySelector('.content-wrapper .card') || document.querySelector('.content-wrapper');
  }

  function isChromeSkip() {
    if (document.querySelector('.rider-prof, .rt-wrap, .br-expenses-page, .bike-view-layout')) return true;
    if (document.body.classList.contains('blank-layout')) return true;
    return false;
  }

  function visibleKids(el) {
    if (!el) return 0;
    var n = 0;
    for (var i = 0; i < el.children.length; i++) {
      var kid = el.children[i];
      if (kid.classList && kid.classList.contains('erp-auto-wave-hide')) continue;
      if (getComputedStyle(kid).display === 'none') continue;
      if (String(kid.textContent || '').trim() || kid.querySelector('input, button, a, select')) n++;
    }
    return n;
  }

  function moveNode(node, dest) {
    if (!node || !dest || dest.contains(node)) return;
    if (node.closest('.filter-sidebar, .modal, .offcanvas, .column-control-sidebar, table, .bike-view-layout, .rider-prof')) return;
    dest.appendChild(node);
  }

  function listingHost() {
    var ticker = document.querySelector('.content-wrapper .erp-layout-ticker');
    if (ticker && ticker.parentElement) return ticker.parentElement;
    return document.querySelector('.content-wrapper .container-p-y')
      || document.querySelector('.layout-page .container-p-y')
      || document.querySelector('.content-wrapper > .container-fluid')
      || document.querySelector('.content-wrapper');
  }

  function listingAnchor(host) {
    if (!host) return null;
    var selectors = [':scope > .content-header', ':scope > .content', ':scope > .card', ':scope > section', ':scope > .module-list'];
    for (var i = 0; i < selectors.length; i++) {
      var node = host.querySelector(selectors[i]);
      if (node) return node;
    }
    var nested = host.querySelector('.content-header, .content, .card, table');
    while (nested && nested.parentElement && nested.parentElement !== host) nested = nested.parentElement;
    return nested && nested.parentElement === host ? nested : null;
  }

  function isListingControl(el) {
    return !!(el && !el.closest('.filter-sidebar, .modal, .offcanvas, .column-control-sidebar, table, .layout-navbar, .layout-menu, .fleet-supervisor-section, .bike-view-layout, .rider-prof'));
  }

  function isFilterControl(el) {
    if (!el) return false;
    if (el.classList.contains('openFilterSidebar')) return true;
    var target = el.getAttribute('data-bs-target') || el.getAttribute('data-target') || '';
    if (target === '#searchModal' || /filter/i.test(target)) return true;
    return /^filter\b/i.test(textOf(el));
  }

  function moveListingButtons(scope, left, right) {
    if (!scope) return;
    var buttons = scope.querySelectorAll('button, a.btn');
    for (var i = 0; i < buttons.length; i++) {
      var btn = buttons[i];
      if (!isListingControl(btn)) continue;
      if (btn.closest('.erp-list-toolbar, .rl-toolbar')) continue;
      moveNode(btn, isFilterControl(btn) ? right : left);
    }
  }

  function placeSearchControl(right, node) {
    if (!right || !node) return;
    var filter = right.querySelector('.openFilterSidebar, [data-bs-target="#searchModal"], [data-target="#searchModal"]');
    if (filter && filter !== node && !filter.contains(node)) right.insertBefore(node, filter);
    else if (node.parentNode !== right) right.appendChild(node);
  }

  function bindToolbarQuickSearch(input) {
    if (!input || input.dataset.erpQuickSearchBound === '1') return;
    if (document.querySelector('[data-list-filter-ajax]')) return;
    input.dataset.erpQuickSearchBound = '1';
    input.addEventListener('keyup', function (e) {
      if (e.key !== 'Enter' && String(input.value || '').length !== 0) return;
      var url = new URL(window.location.href);
      var value = String(input.value || '').trim();
      if (value) url.searchParams.set('quick_search', value);
      else url.searchParams.delete('quick_search');
      url.searchParams.delete('page');
      window.location.href = url.toString();
    });
  }

  function ensureToolbarQuickSearch(right) {
    if (!right || right.querySelector('#quickSearch, input[placeholder*="Quick Search"], .card-search input')) return;
    var existing = document.querySelector('.content-wrapper #quickSearch, .content-wrapper .card-search input, .content-wrapper input[placeholder*="Quick Search"]');
    if (existing && isListingControl(existing)) {
      var searchWrap = existing.closest('.card-search') || existing;
      moveNode(searchWrap, right);
      placeSearchControl(right, searchWrap);
      return;
    }
    var source = document.querySelector('#searchModal input[name="quick_search"], #searchModal #quick_search, .content-wrapper input[name="quick_search"]');
    if (!source) return;
    var input = document.createElement('input');
    input.type = 'search';
    input.id = 'quickSearch';
    input.className = 'form-control';
    input.placeholder = 'Quick Search...';
    input.setAttribute('aria-label', 'Quick search');
    input.value = new URLSearchParams(window.location.search).get('quick_search') || source.value || '';
    placeSearchControl(right, input);
    bindToolbarQuickSearch(input);
  }

  function unifyToolbar() {
    if (isChromeSkip()) return;
    if (document.getElementById('erpListToolbar')) return;
    if (document.querySelector('.erp-list-toolbar, .module-list .rl-toolbar')) return;

    var toolbar = document.createElement('div');
    toolbar.id = 'erpListToolbar';
    toolbar.className = 'erp-list-toolbar';
    var left = document.createElement('div');
    left.className = 'erp-list-toolbar__left';
    var right = document.createElement('div');
    right.className = 'erp-list-toolbar__right';
    toolbar.appendChild(left);
    toolbar.appendChild(right);

    var header = document.querySelector('.content-wrapper .content-header');
    if (header) {
      var actionBlocks = header.querySelectorAll('.action-dropdown-container, .action-buttons, .d-flex.justify-content-end');
      for (var a = 0; a < actionBlocks.length; a++) {
        moveNode(actionBlocks[a], left);
      }
      moveListingButtons(header, left, right);
    }

    var tabBar = document.querySelector('.content-wrapper .btn-pill');
    tabBar = tabBar ? tabBar.closest('.d-flex') : null;
    if (tabBar && !tabBar.closest('.erp-list-toolbar, .content-header, .card-header')) {
      moveNode(tabBar, left);
    }

    var search = document.querySelector('.content-wrapper #quickSearch, .content-wrapper .card-search input, .content-wrapper input[placeholder*="Quick Search"]');
    if (search && isListingControl(search)) {
      var searchWrap = search.closest('.card-search') || search;
      moveNode(searchWrap, right);
      placeSearchControl(right, searchWrap);
    }

    var cardHeadersForButtons = document.querySelectorAll('.content-wrapper .card > .card-header');
    for (var h = 0; h < cardHeadersForButtons.length; h++) {
      moveListingButtons(cardHeadersForButtons[h], left, right);
    }

    var filters = document.querySelectorAll('.content-wrapper .openFilterSidebar, .content-wrapper button.openFilterSidebar, .content-wrapper [data-bs-target="#searchModal"], .content-wrapper [data-target="#searchModal"]');
    for (var f = 0; f < filters.length; f++) {
      if (!isListingControl(filters[f])) continue;
      moveNode(filters[f], right);
    }

    ensureToolbarQuickSearch(right);

    if (!left.childElementCount && !right.childElementCount) return;

    var ticker = document.querySelector('.content-wrapper .erp-layout-ticker');
    var host = listingHost();
    if (ticker && ticker.parentNode) ticker.parentNode.insertBefore(toolbar, ticker.nextSibling);
    else if (host) {
      var anchor = listingAnchor(host);
      if (anchor) host.insertBefore(toolbar, anchor);
      else host.appendChild(toolbar);
    }

    if (header && !header.querySelector('button, a, input, .alert, .alert-success, .alert-danger')) {
      header.classList.add('erp-auto-wave-hide');
    }
    var cardHeaders = document.querySelectorAll('.content-wrapper .card > .card-header');
    for (var c = 0; c < cardHeaders.length; c++) {
      if (!visibleKids(cardHeaders[c])) cardHeaders[c].classList.add('erp-auto-wave-hide');
    }
  }

  function hideDuplicateChrome() {
    var headings = document.querySelectorAll('.content-header h1, .content-header h2, .content-header h3, .content-wrapper > h1, .content-wrapper > h2, .content-wrapper h3, .card-header h3, .card-header h4, .card-header .card-title');
    for (var i = 0; i < headings.length; i++) {
      headings[i].classList.add('erp-auto-wave-hide');
    }
    var totals = document.querySelectorAll('.totals-cards');
    for (var t = 0; t < totals.length; t++) {
      totals[t].classList.add('erp-auto-wave-hide');
    }
  }

  function buildBanner() {
    var title = pageTitle();
    var stats = collectStats();
    var banner = document.createElement('div');
    banner.id = BANNER_ID;
    banner.className = 'nb-wave-banner erp-auto-wave';
    banner.setAttribute('aria-label', title + ' summary');

    var brand = document.createElement('div');
    brand.className = 'nb-wave-banner__brand';
    brand.innerHTML =
      '<div class="nb-wave-banner__ico" aria-hidden="true"><i class="ti ti-layout-grid"></i></div>' +
      '<div><h2 class="nb-wave-banner__title"></h2><p class="nb-wave-banner__sub">Module summary and listing totals</p></div>';
    brand.querySelector('.nb-wave-banner__title').textContent = title;
    banner.appendChild(brand);

    if (stats.length) {
      var statsWrap = document.createElement('div');
      statsWrap.className = 'nb-wave-banner__stats';
      stats.forEach(function (stat) {
        var chip = document.createElement('div');
        chip.className = 'nb-wave-banner__stat';
        chip.title = stat.label;
        var value = document.createElement('div');
        value.className = 'nb-wave-banner__stat-value';
        value.textContent = stat.value;
        var label = document.createElement('div');
        label.className = 'nb-wave-banner__stat-label';
        label.textContent = stat.label;
        chip.appendChild(value);
        chip.appendChild(label);
        statsWrap.appendChild(chip);
      });
      banner.appendChild(statsWrap);
    }
    return banner;
  }

  function placeBanner(banner, target) {
    if (!target) return;
    var toolbar = document.getElementById('erpListToolbar') || document.querySelector('.erp-list-toolbar, .module-list .rl-toolbar');
    if (toolbar && toolbar.parentNode) {
      toolbar.parentNode.insertBefore(banner, toolbar.nextSibling);
      return;
    }
    var card = target.closest ? target.closest('.card') : null;
    if (target.classList && target.classList.contains('card')) {
      var cardHeader = target.querySelector(':scope > .card-header');
      var totals = target.querySelector(':scope > .totals-cards');
      if (totals) totals.after(banner);
      else if (cardHeader) cardHeader.after(banner);
      else target.insertBefore(banner, target.firstChild);
      return;
    }
    if (card && card.contains(target) && target.tagName === 'TABLE') {
      var header = card.querySelector(':scope > .card-header');
      if (header) header.after(banner);
      else card.insertBefore(banner, card.firstChild);
      return;
    }
    if (target.classList && (target.classList.contains('table-responsive') || target.tagName === 'TABLE')) {
      var hostCard = target.closest('.card');
      if (hostCard) {
        var hostHeader = hostCard.querySelector(':scope > .card-header');
        if (hostHeader) hostHeader.after(banner);
        else hostCard.insertBefore(banner, target);
        return;
      }
    }
    target.parentNode.insertBefore(banner, target);
  }

  function injectBanner() {
    if (shouldSkipBanner()) return;
    var target = findInsertTarget();
    if (!target) return;
    var banner = buildBanner();
    placeBanner(banner, target);
    hideDuplicateChrome();
    if (window.NbWaveBanner && typeof window.NbWaveBanner.refresh === 'function') {
      window.NbWaveBanner.refresh(banner);
    }
  }

  function enhanceModals(root) {
    var scope = root && root.querySelectorAll ? root : document;
    var headers = scope.querySelectorAll('.modal .modal-header');
    for (var i = 0; i < headers.length; i++) {
      var header = headers[i];
      if (header.classList.contains('nb-wave-modal')) continue;
      if (window.NbWaveBanner && typeof window.NbWaveBanner.applyModal === 'function') {
        window.NbWaveBanner.applyModal(header);
      } else {
        header.classList.add('nb-wave-modal', 'nb-wave-modal--plus');
      }
    }
  }

  function liftListingPagers() {
    if (isChromeSkip()) return;
    var pagers = document.querySelectorAll('.content-wrapper .rl-pager, .content-wrapper .global-pagination-container');
    for (var i = 0; i < pagers.length; i++) {
      var pager = pagers[i];
      if (pager.closest('.modal, .rider-prof, .rt-wrap, .filter-sidebar, .offcanvas')) continue;
      var host = pager.parentElement;
      if (host && !host.querySelector('table') && host.querySelectorAll('.rl-pager, .global-pagination-container').length === 1) {
        host.classList.add('erp-pager-wrap');
      }
      var scroller = pager.closest('.table-responsive');
      if (!scroller || !scroller.parentNode) continue;
      var moveNode = (host && host !== scroller && !host.querySelector('table')) ? host : pager;
      if (moveNode.parentNode === scroller || scroller.contains(moveNode)) {
        scroller.parentNode.insertBefore(moveNode, scroller.nextSibling);
      }
    }
  }

  function boot() {
    unifyToolbar();
    injectBanner();
    liftListingPagers();
    enhanceModals(document);
  }

  if (document.readyState === 'loading') {
    document.addEventListener('DOMContentLoaded', boot);
  } else {
    boot();
  }

  document.addEventListener('shown.bs.modal', function (e) {
    enhanceModals(e.target || document);
  });

  if (window.jQuery) {
    window.jQuery(document).on('shown.bs.modal', '.modal', function () {
      enhanceModals(this);
    });
  }

  window.ErpModuleChrome = {
    refresh: boot
  };
})(window, document);
