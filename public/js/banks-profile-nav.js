/**
 * Bank profile soft-nav: swap .lp-main (tabs + content) without reloading sidebar/chrome.
 *
 * Modes (do not mix):
 * 1) List-filter AJAX — X-Requested-With → JSON (tableData). Never send that header from here.
 * 2) Soft-nav (today) — X-Banks-Profile-Nav: 1 → full HTML; client keeps .lp-main.
 * 3) Future partial HTML — same header + X-Soft-Nav-Fragment: 1 → banks.partials.content.*.
 *
 * See docs/soft-navigation.md
 */
(function () {
  if (window.__banksProfileNavBound) return;
  window.__banksProfileNavBound = true;

  var navAbort = null;
  var HEADER = 'X-Banks-Profile-Nav';

  function pathIsBankProfile(pathname) {
    var p = String(pathname || '').replace(/\/+$/, '') || '/';
    return /\/banks\/\d+$/.test(p)
      || /\/banks\/(ledger|files|receipts|payments|cheques)\/\d+$/.test(p);
  }

  function isProfileTabUrl(href) {
    try {
      var u = new URL(href, window.location.origin);
      if (u.origin !== window.location.origin) return false;
      return pathIsBankProfile(u.pathname);
    } catch (e) {
      return false;
    }
  }

  function sameBank(href) {
    try {
      var next = new URL(href, window.location.origin).pathname.replace(/\/+$/, '');
      var cur = window.location.pathname.replace(/\/+$/, '');
      var nextId = (next.match(/\/banks\/(?:ledger|files|receipts|payments|cheques)\/(\d+)$/) || next.match(/\/banks\/(\d+)$/) || [])[1];
      var curId = (cur.match(/\/banks\/(?:ledger|files|receipts|payments|cheques)\/(\d+)$/) || cur.match(/\/banks\/(\d+)$/) || [])[1];
      return nextId && curId && String(nextId) === String(curId);
    } catch (e) {
      return false;
    }
  }

  function ensureRelative(host) {
    if (!host) return;
    if (window.getComputedStyle(host).position === 'static') {
      host.style.position = 'relative';
    }
  }

  function getLoader(host) {
    var el = document.getElementById('banks-profile-nav-loading');
    if (el && host && el.parentNode !== host) {
      el.parentNode.removeChild(el);
      el = null;
    }
    if (!el && host) {
      el = document.createElement('div');
      el.id = 'banks-profile-nav-loading';
      el.className = 'banks-profile-nav-loading';
      el.setAttribute('aria-hidden', 'true');
      el.innerHTML = '<div class="spinner-border text-primary" role="status"><span class="visually-hidden">Loading…</span></div>';
      host.appendChild(el);
    }
    return el;
  }

  function showLoading(on) {
    // Overlay content only — keep the tab navbar clickable/visible during soft-nav.
    var host = document.querySelector('.bank-prof #cardBody')
      || document.querySelector('.bank-prof .lp-main');
    if (!host) return;
    ensureRelative(host);
    var el = getLoader(host);
    if (!el) return;
    el.classList.toggle('is-on', !!on);
    if (on) el.setAttribute('aria-busy', 'true');
    else el.removeAttribute('aria-busy');
  }

  function destroyDataTables(root) {
    if (!window.jQuery || !window.jQuery.fn || !window.jQuery.fn.DataTable) return;
    var $ = window.jQuery;
    $(root).find('table').add('table#dataTableBuilder').each(function () {
      if ($.fn.DataTable.isDataTable(this)) {
        try { $(this).DataTable().destroy(); } catch (e) {}
      }
    });
  }

  function runScripts(root) {
    if (!root) return;
    root.querySelectorAll('script').forEach(function (old) {
      var s = document.createElement('script');
      Array.prototype.forEach.call(old.attributes || [], function (attr) {
        s.setAttribute(attr.name, attr.value);
      });
      if (old.src) s.src = old.src;
      else s.textContent = old.textContent;
      old.parentNode.replaceChild(s, old);
    });
  }

  function clearDelegatedHandlers() {
    if (!window.jQuery) return;
    var $ = window.jQuery;
    $(document).off('.bankProfNav');
  }

  function extractExternalPageScripts(doc) {
    var out = [];
    var bodyloader = doc.querySelector('#bodyloader');
    doc.querySelectorAll('script').forEach(function (s) {
      if (bodyloader && bodyloader.contains(s)) return;
      var src = s.getAttribute('src') || '';
      var text = s.textContent || '';
      if (src && /datatables|dataTables/i.test(src)) {
        out.push(s);
        return;
      }
      if (!text) return;
      if (/quickSearch|delete-cheque|delete-payment|dataTableBuilder|LaravelDataTables|files-table|file-search|bank-ledger|getLedgerParams|confirmDelete|banks-profile-nav/i.test(text)) {
        if (/__banksProfileNavBound|banks-profile-nav\.js/.test(text) && !/quickSearch|delete-cheque|delete-payment|dataTableBuilder|LaravelDataTables|files-table|bank-ledger|getLedgerParams/.test(text)) {
          return;
        }
        out.push(s);
      }
    });
    return out;
  }

  function runExternalScripts(scripts) {
    clearDelegatedHandlers();
    var host = document.getElementById('bankProfileScriptHost');
    if (!host) {
      host = document.createElement('div');
      host.id = 'bankProfileScriptHost';
      host.style.display = 'none';
      document.body.appendChild(host);
    }
    host.innerHTML = '';
    scripts.forEach(function (old) {
      var s = document.createElement('script');
      Array.prototype.forEach.call(old.attributes || [], function (attr) {
        s.setAttribute(attr.name, attr.value);
      });
      if (old.src) s.src = old.src;
      else {
        var text = old.textContent || '';
        text = text.replace(/\$\(document\)\.on\('click'/g, "$(document).on('click.bankProfNav'");
        text = text.replace(/\$\(document\)\.on\("click"/g, '$(document).on("click.bankProfNav"');
        s.textContent = text;
      }
      host.appendChild(s);
    });
  }

  /** Shared re-init hook soft-nav (and future partials) call after injecting HTML. */
  function reinitAfterSwap(root) {
    runScripts(root);
    if (typeof window.banksProfileTabInit === 'function') {
      try { window.banksProfileTabInit(root); } catch (e) {}
    }
    document.dispatchEvent(new CustomEvent('soft-nav:banks-profile', { detail: { root: root } }));
  }

  /**
   * Future partial path: response is only [data-soft-nav-fragment] (no .bank-prof shell).
   * Controllers already honor SoftNavigation::wantsBanksProfileFragment.
   */
  function tryInjectFragment(doc) {
    var frag = doc.querySelector('[data-soft-nav-fragment]');
    var card = document.getElementById('cardBody');
    if (!frag || !card) return false;
    // Only treat as fragment-only when the full profile shell is absent.
    if (doc.querySelector('.bank-prof .lp-main')) return false;
    destroyDataTables(card);
    card.innerHTML = '';
    card.appendChild(document.importNode(frag, true));
    reinitAfterSwap(card);
    return true;
  }

  function swapTo(url, push) {
    var main = document.querySelector('.bank-prof .lp-main');
    if (!main) {
      window.location.href = url;
      return Promise.resolve();
    }

    if (navAbort) {
      try { navAbort.abort(); } catch (e) {}
    }
    navAbort = typeof AbortController !== 'undefined' ? new AbortController() : null;
    showLoading(true);

    // Do not send X-Requested-With — list-filter AJAX returns JSON.
    var opts = {
      headers: {
        'Accept': 'text/html',
        'X-Banks-Profile-Nav': '1'
      },
      credentials: 'same-origin'
    };
    if (navAbort) opts.signal = navAbort.signal;

    return fetch(url, opts).then(function (res) {
      if (!res.ok) throw new Error('Failed to load');
      return res.text();
    }).then(function (html) {
      var doc = new DOMParser().parseFromString(html, 'text/html');

      if (tryInjectFragment(doc)) {
        document.title = doc.title || document.title;
        if (push) history.pushState({ banksProfileNav: 1 }, '', url);
        var tboxFrag = document.getElementById('cardBody');
        if (tboxFrag) tboxFrag.scrollTop = 0;
        return;
      }

      var nextMain = doc.querySelector('.bank-prof .lp-main');
      if (!nextMain) {
        window.location.href = url;
        return;
      }
      destroyDataTables(main);
      main.innerHTML = nextMain.innerHTML;
      showLoading(true);
      document.title = doc.title || document.title;
      reinitAfterSwap(main);
      runExternalScripts(extractExternalPageScripts(doc));
      if (push) history.pushState({ banksProfileNav: 1 }, '', url);
      var tbox = document.getElementById('cardBody');
      if (tbox) tbox.scrollTop = 0;
    }).catch(function (err) {
      if (err && err.name === 'AbortError') return;
      window.location.href = url;
    }).finally(function () {
      showLoading(false);
    });
  }

  function onTabClick(e) {
    if (e.defaultPrevented) return;
    if (e.button !== 0 || e.metaKey || e.ctrlKey || e.shiftKey || e.altKey) return;
    var root = document.querySelector('.bank-prof');
    if (!root) return;
    var a = e.target.closest('#bankMainNavigation a.nav-link[href]');
    if (!a || !root.contains(a)) return;
    if (a.classList.contains('disabled')) return;
    var href = a.getAttribute('href');
    if (!href || href.charAt(0) === '#') return;
    if (!isProfileTabUrl(href) || !sameBank(href)) return;

    e.preventDefault();
    e.stopPropagation();
    var abs = new URL(href, window.location.origin).href;
    if (abs === window.location.href) {
      swapTo(abs, false);
      return;
    }
    swapTo(abs, true);
  }

  function onContentGetSubmit(e) {
    var root = document.querySelector('.bank-prof');
    if (!root) return;
    var form = e.target;
    if (!form || form.tagName !== 'FORM' || !root.contains(form)) return;
    var method = (form.getAttribute('method') || 'GET').toUpperCase();
    if (method !== 'GET') return;
    var action = form.getAttribute('action') || window.location.href;
    if (!isProfileTabUrl(action) && !isProfileTabUrl(window.location.href)) return;
    e.preventDefault();
    var abs = new URL(action || window.location.href, window.location.origin);
    var fd = new FormData(form);
    fd.forEach(function (value, key) {
      if (value === '' || value == null) abs.searchParams.delete(key);
      else abs.searchParams.set(key, String(value));
    });
    swapTo(abs.href, true);
  }

  document.addEventListener('click', onTabClick, true);
  document.addEventListener('submit', onContentGetSubmit, true);

  window.addEventListener('popstate', function () {
    if (!pathIsBankProfile(window.location.pathname)) {
      window.location.reload();
      return;
    }
    if (!document.querySelector('.bank-prof')) {
      window.location.reload();
      return;
    }
    swapTo(window.location.href, false);
  });

  window.banksProfileNav = {
    header: HEADER,
    swapTo: swapTo,
    isProfileTabUrl: isProfileTabUrl,
    reinitAfterSwap: reinitAfterSwap
  };
})();
