/**
 * Fuel module soft-nav: swap #bodyloader for Cards / Companies / Transactions / Invoices
 * without reloading the app menu or navbar.
 *
 * Modes (do not mix):
 * 1) List-filter AJAX — X-Requested-With → JSON. Never send that header from here.
 * 2) Soft-nav — X-Fuel-Content-Nav: 1 → full HTML; client keeps #bodyloader.
 *
 * See docs/soft-navigation.md
 */
(function () {
  if (window.__fuelContentNavBound) return;
  window.__fuelContentNavBound = true;

  var navAbort = null;
  var HEADER = 'X-Fuel-Content-Nav';
  var lastPath = window.location.pathname;

  function pathIsShell(pathname) {
    var p = String(pathname || '').replace(/\/+$/, '') || '/';
    return /\/fuelCards$/.test(p)
      || /\/fuelCompanies$/.test(p)
      || /\/fuel_data$/.test(p)
      || /\/fuel_data\/summary$/.test(p);
  }

  function isShellUrl(href) {
    try {
      var u = new URL(href, window.location.origin);
      if (u.origin !== window.location.origin) return false;
      return pathIsShell(u.pathname);
    } catch (e) {
      return false;
    }
  }

  function hostEl() {
    return document.getElementById('bodyloader');
  }

  function ensureRelative(host) {
    if (!host) return;
    if (window.getComputedStyle(host).position === 'static') {
      host.style.position = 'relative';
    }
  }

  function getLoader(host) {
    var el = document.getElementById('fuel-content-nav-loading');
    if (el && host && el.parentNode !== host) {
      el.parentNode.removeChild(el);
      el = null;
    }
    if (!el && host) {
      el = document.createElement('div');
      el.id = 'fuel-content-nav-loading';
      el.className = 'fuel-content-nav-loading';
      el.setAttribute('aria-hidden', 'true');
      el.innerHTML = '<div class="spinner-border text-primary" role="status"><span class="visually-hidden">Loading…</span></div>';
      host.appendChild(el);
    }
    return el;
  }

  function showLoading(on) {
    var host = hostEl();
    if (!host) return;
    ensureRelative(host);
    var el = getLoader(host);
    if (!el) return;
    el.classList.toggle('is-on', !!on);
    if (on) el.setAttribute('aria-busy', 'true');
    else el.removeAttribute('aria-busy');
  }

  function destroySelect2(root) {
    if (!window.jQuery || !window.jQuery.fn || !window.jQuery.fn.select2) return;
    window.jQuery(root).find('.select2-hidden-accessible').each(function () {
      try { window.jQuery(this).select2('destroy'); } catch (e) {}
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

  function syncHead(doc) {
    Array.prototype.forEach.call(doc.head.querySelectorAll('link[rel="stylesheet"], style'), function (node) {
      if (node.tagName === 'LINK') {
        var href = node.getAttribute('href');
        if (!href) return;
        var exists = Array.prototype.some.call(document.head.querySelectorAll('link[rel="stylesheet"]'), function (link) {
          return link.getAttribute('href') === href;
        });
        if (!exists) document.head.appendChild(node.cloneNode(true));
        return;
      }
      var text = node.textContent || '';
      var existsStyle = Array.prototype.some.call(document.head.querySelectorAll('style'), function (style) {
        return style.textContent === text;
      });
      if (!existsStyle) document.head.appendChild(node.cloneNode(true));
    });
  }

  function extractPageScripts(doc) {
    var out = [];
    var bodyloader = doc.querySelector('#bodyloader');
    doc.querySelectorAll('script').forEach(function (s) {
      if (bodyloader && bodyloader.contains(s)) return;
      if (s.hasAttribute('data-fuel-page-script')) {
        out.push(s);
        return;
      }
      var src = s.getAttribute('src') || '';
      var text = s.textContent || '';
      if (src && /fuel-list-ajax\.js/.test(src)) {
        out.push(s);
        return;
      }
      if (/__erpbkDeleteConfirm|confirmDelete/.test(text) && /Fuel /.test(text)) {
        out.push(s);
      }
    });
    return out;
  }

  function runPageScripts(scripts) {
    try { window.confirmDelete = undefined; } catch (e) {}
    var host = document.getElementById('fuelPageScriptHost');
    if (!host) {
      host = document.createElement('div');
      host.id = 'fuelPageScriptHost';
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
      else s.textContent = old.textContent;
      host.appendChild(s);
    });
  }

  function reinitAfterSwap(doc, root) {
    runScripts(root);
    runPageScripts(extractPageScripts(doc));
    if (typeof window.fuelListAjaxReinit === 'function') {
      try { window.fuelListAjaxReinit(); } catch (e) {}
    }
    if (typeof window.initFuelMonthlyInvoices === 'function' && document.getElementById('fuelMonthlyInvoicesList')) {
      try { window.initFuelMonthlyInvoices(); } catch (e) {}
    }
    if (window.ErpModuleChrome && typeof window.ErpModuleChrome.refresh === 'function') {
      window.ErpModuleChrome.refresh();
    }
    if (window.NbWaveBanner && typeof window.NbWaveBanner.refresh === 'function') {
      window.NbWaveBanner.refresh(document);
    }
  }

  function swapTo(url, push) {
    var cur = hostEl();
    if (!cur) {
      window.location.href = url;
      return Promise.resolve();
    }

    if (navAbort) {
      try { navAbort.abort(); } catch (e) {}
    }
    navAbort = typeof AbortController !== 'undefined' ? new AbortController() : null;
    showLoading(true);

    var opts = {
      headers: {
        'Accept': 'text/html',
        'X-Fuel-Content-Nav': '1'
      },
      credentials: 'same-origin'
    };
    if (navAbort) opts.signal = navAbort.signal;

    return fetch(url, opts).then(function (res) {
      if (!res.ok) throw new Error('Failed to load');
      return res.text();
    }).then(function (html) {
      var doc = new DOMParser().parseFromString(html, 'text/html');
      var next = doc.querySelector('#bodyloader');
      if (!next) {
        window.location.href = url;
        return;
      }
      destroySelect2(cur);
      syncHead(doc);
      cur.innerHTML = next.innerHTML;
      showLoading(true);
      document.title = doc.title || document.title;
      reinitAfterSwap(doc, cur);
      lastPath = new URL(url, window.location.origin).pathname;
      if (push) history.pushState({ fuelContentNav: 1 }, '', url);
      window.scrollTo(0, 0);
    }).catch(function (err) {
      if (err && err.name === 'AbortError') return;
      window.location.href = url;
    }).finally(function () {
      showLoading(false);
    });
  }

  function onShellClick(e) {
    if (e.defaultPrevented) return;
    if (e.button !== 0 || e.metaKey || e.ctrlKey || e.shiftKey || e.altKey) return;
    if (!pathIsShell(window.location.pathname)) return;
    var a = e.target.closest('a.fuel-nav-tab[href], a[href]');
    if (!a) return;
    if (!a.classList.contains('fuel-nav-tab')) return;
    if (a.target && a.target !== '_self') return;
    var href = a.getAttribute('href');
    if (!href || href.charAt(0) === '#') return;
    if (!isShellUrl(href)) return;

    e.preventDefault();
    e.stopPropagation();
    var abs = new URL(href, window.location.origin).href;
    swapTo(abs, abs !== window.location.href);
  }

  document.addEventListener('click', onShellClick, true);

  window.addEventListener('popstate', function () {
    if (!pathIsShell(window.location.pathname) && !pathIsShell(lastPath)) return;
    if (!pathIsShell(window.location.pathname)) {
      window.location.reload();
      return;
    }
    if (window.location.pathname.replace(/\/+$/, '') !== String(lastPath || '').replace(/\/+$/, '')) {
      swapTo(window.location.href, false);
      return;
    }
    lastPath = window.location.pathname;
  });

  window.fuelContentNav = {
    header: HEADER,
    isShellUrl: isShellUrl,
    showLoading: showLoading,
    swapTo: swapTo
  };
})();
