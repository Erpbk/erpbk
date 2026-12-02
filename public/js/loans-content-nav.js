/**
 * Loans module soft-nav: swap #bodyloader for shell routes without reloading menu/navbar.
 *
 * Modes (do not mix):
 * 1) List-filter AJAX — X-Requested-With → JSON (tableData/pagination). Never send that header from here.
 * 2) Soft-nav (today) — X-Loans-Content-Nav: 1 → full HTML; client keeps #bodyloader.
 * 3) Future partial HTML — same header + X-Soft-Nav-Fragment: 1 → loans.partials.content.*.
 *
 * See docs/soft-navigation.md
 */
(function () {
  if (window.__loansContentNavBound) return;
  window.__loansContentNavBound = true;

  var navAbort = null;
  var HEADER = 'X-Loans-Content-Nav';

  function isShellUrl(href) {
    try {
      var u = new URL(href, window.location.origin);
      if (u.origin !== window.location.origin) return false;
      return pathIsShell(u.pathname);
    } catch (e) {
      return false;
    }
  }

  function pathIsShell(pathname) {
    var p = String(pathname || '').replace(/\/+$/, '') || '/';
    return /\/loans$/.test(p)
      || /\/loans\/upcoming-installments$/.test(p)
      || /\/loans\/interest-summary$/.test(p)
      || /\/loans\/create$/.test(p);
  }

  function ensureBodyRelative(host) {
    if (!host) return;
    var cs = window.getComputedStyle(host);
    if (cs.position === 'static') {
      host.style.position = 'relative';
    }
  }

  function getLoader(host) {
    var el = document.getElementById('loans-content-nav-loading');
    if (el && host && el.parentNode !== host) {
      el.parentNode && el.parentNode.removeChild(el);
      el = null;
    }
    if (!el && host) {
      el = document.createElement('div');
      el.id = 'loans-content-nav-loading';
      el.className = 'loans-content-nav-loading';
      el.setAttribute('aria-hidden', 'true');
      el.innerHTML = '<div class="spinner-border text-primary" role="status"><span class="visually-hidden">Loading…</span></div>';
      host.appendChild(el);
    }
    return el;
  }

  function showLoading(on) {
    var host = document.getElementById('bodyloader');
    if (!host) return;
    ensureBodyRelative(host);
    var el = getLoader(host);
    if (!el) return;
    if (on) {
      el.classList.add('is-on');
      el.setAttribute('aria-busy', 'true');
    } else {
      el.classList.remove('is-on');
      el.removeAttribute('aria-busy');
    }
  }

  function runScripts(root) {
    if (!root) return;
    var scripts = root.querySelectorAll('script');
    scripts.forEach(function (old) {
      var s = document.createElement('script');
      Array.prototype.forEach.call(old.attributes || [], function (attr) {
        s.setAttribute(attr.name, attr.value);
      });
      if (old.src) {
        s.src = old.src;
      } else {
        s.textContent = old.textContent;
      }
      old.parentNode.replaceChild(s, old);
    });
  }

  function syncMenuActive(url) {
    try {
      var path = new URL(url, window.location.origin).pathname.replace(/\/+$/, '');
      document.querySelectorAll('.layout-menu .menu-link, #layout-menu .menu-link').forEach(function (a) {
        var href = a.getAttribute('href');
        if (!href) return;
        try {
          var ap = new URL(href, window.location.origin).pathname.replace(/\/+$/, '');
          var on = ap === path || (/\/loans$/.test(ap) && /\/loans(\/|$)/.test(path) && pathIsShell(path));
          a.classList.toggle('active', on);
          var item = a.closest('.menu-item');
          if (item) item.classList.toggle('active', on);
        } catch (e) {}
      });
    } catch (e) {}
  }

  function bindShellChrome() {
    var root = document.getElementById('loansListModule');
    if (!root || root.dataset.loansChromeBound === '1') return;
    root.dataset.loansChromeBound = '1';

    var actBtn = document.getElementById('actBtn');
    var actMenu = document.getElementById('actMenu');
    if (actBtn && actMenu) {
      actBtn.addEventListener('click', function (e) {
        e.stopPropagation();
        var open = !actMenu.hidden;
        actMenu.hidden = open;
        actBtn.setAttribute('aria-expanded', open ? 'false' : 'true');
      });
    }

    root.addEventListener('click', function (e) {
      var star = e.target.closest('.rl-star');
      if (!star) return;
      e.preventDefault();
      e.stopPropagation();
      var id = star.getAttribute('data-fav');
      if (!id || !root.dataset.toggleFavorite) return;
      fetch(root.dataset.toggleFavorite + '/' + id, {
        method: 'POST',
        headers: {
          'X-CSRF-TOKEN': root.dataset.csrf || '',
          'Accept': 'application/json',
          'X-Requested-With': 'XMLHttpRequest'
        }
      }).then(function (r) { return r.json(); }).then(function (data) {
        if (!data.success) return;
        star.classList.toggle('on', !!data.favorited);
        star.setAttribute('aria-label', data.favorited ? 'Remove from favorites' : 'Add to favorites');
      }).catch(function () {});
    });
  }

  /** Shared re-init soft-nav (and future partials) call after injecting HTML. */
  function reinitAfterSwap(root) {
    runScripts(root);
    bindShellChrome();
    if (typeof window.loansIndexReinit === 'function') {
      try { window.loansIndexReinit(); } catch (e) {}
    }
    if (typeof window.loansUpcomingReinit === 'function') {
      try { window.loansUpcomingReinit(); } catch (e) {}
    }
    if (typeof window.loansContentReinit === 'function') {
      try { window.loansContentReinit(root); } catch (e) {}
    }
    document.dispatchEvent(new CustomEvent('soft-nav:loans-content', { detail: { root: root } }));
  }

  function afterSwap() {
    bindShellChrome();
  }

  function closeActMenuOnce(e) {
    var actMenu = document.getElementById('actMenu');
    var actBtn = document.getElementById('actBtn');
    if (!actMenu || !actBtn) return;
    if (actBtn.contains(e.target) || actMenu.contains(e.target)) return;
    actMenu.hidden = true;
    actBtn.setAttribute('aria-expanded', 'false');
  }

  /**
   * Future partial path: response is only [data-soft-nav-fragment] (no #bodyloader shell).
   * Controllers can honor SoftNavigation::wantsLoansContentFragment.
   */
  function tryInjectFragment(doc, cur) {
    var frag = doc.querySelector('[data-soft-nav-fragment]');
    if (!frag || !cur) return false;
    if (doc.querySelector('#bodyloader')) return false;
    cur.innerHTML = '';
    cur.appendChild(document.importNode(frag, true));
    reinitAfterSwap(cur);
    return true;
  }

  function swapTo(url, push) {
    if (navAbort) {
      try { navAbort.abort(); } catch (e) {}
    }
    navAbort = typeof AbortController !== 'undefined' ? new AbortController() : null;
    showLoading(true);

    // Do not send X-Requested-With — list-filter AJAX returns JSON.
    var opts = {
      headers: {
        'Accept': 'text/html',
        'X-Loans-Content-Nav': '1'
      },
      credentials: 'same-origin'
    };
    if (navAbort) opts.signal = navAbort.signal;

    return fetch(url, opts).then(function (res) {
      if (!res.ok) throw new Error('Failed to load');
      return res.text();
    }).then(function (html) {
      var doc = new DOMParser().parseFromString(html, 'text/html');
      var cur = document.querySelector('#bodyloader');
      if (!cur) {
        window.location.href = url;
        return;
      }

      if (tryInjectFragment(doc, cur)) {
        document.title = doc.title || document.title;
        if (push) history.pushState({ loansContentNav: 1 }, '', url);
        syncMenuActive(url);
        window.scrollTo(0, 0);
        return;
      }

      var next = doc.querySelector('#bodyloader');
      if (!next) {
        window.location.href = url;
        return;
      }
      cur.innerHTML = next.innerHTML;
      showLoading(true);
      document.title = doc.title || document.title;
      reinitAfterSwap(cur);
      if (push) {
        history.pushState({ loansContentNav: 1 }, '', url);
      }
      syncMenuActive(url);
      window.scrollTo(0, 0);
    }).catch(function (err) {
      if (err && err.name === 'AbortError') return;
      window.location.href = url;
    }).finally(function () {
      showLoading(false);
    });
  }

  function navigate(url, push) {
    var abs = new URL(url, window.location.origin).href;
    return swapTo(abs, push !== false);
  }

  function onShellClick(e) {
    if (e.defaultPrevented) return;
    if (e.button !== 0 || e.metaKey || e.ctrlKey || e.shiftKey || e.altKey) return;
    var a = e.target.closest('a[href]');
    if (!a) return;
    if (a.target && a.target !== '_self') return;
    if (a.hasAttribute('download')) return;
    var href = a.getAttribute('href');
    if (!href || href.charAt(0) === '#') return;
    if (!isShellUrl(href)) return;

    e.preventDefault();
    e.stopPropagation();
    var abs = new URL(href, window.location.origin).href;
    if (abs === window.location.href) {
      swapTo(abs, false);
      return;
    }
    swapTo(abs, true);
  }

  function onShellSubmit(e) {
    var form = e.target;
    if (!form || form.tagName !== 'FORM') return;
    var method = (form.getAttribute('method') || 'GET').toUpperCase();
    if (method !== 'GET') return;
    var action = form.getAttribute('action') || window.location.href;
    if (!isShellUrl(action)) return;
    e.preventDefault();
    e.stopPropagation();
    var abs = new URL(action, window.location.origin);
    var fd = new FormData(form);
    fd.forEach(function (value, key) {
      if (value === '' || value == null) abs.searchParams.delete(key);
      else abs.searchParams.set(key, String(value));
    });
    swapTo(abs.href, true);
  }

  document.addEventListener('click', onShellClick, true);
  document.addEventListener('submit', onShellSubmit, true);

  window.addEventListener('popstate', function () {
    if (!pathIsShell(window.location.pathname)) {
      window.location.reload();
      return;
    }
    swapTo(window.location.href, false);
  });

  document.addEventListener('click', closeActMenuOnce);
  afterSwap();

  window.loansContentNav = {
    header: HEADER,
    isShellUrl: isShellUrl,
    navigate: navigate,
    swapTo: swapTo,
    reinitAfterSwap: reinitAfterSwap
  };
})();
