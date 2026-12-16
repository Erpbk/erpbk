// Right Side Modal Handler - Slide in from right
$(document).ready(function () {
  // Phones + foldables (< 1200px): keep overlay sidebar closed by default.
  closeModuleMenuOnSmallScreens();
  var __sidebarCloseResizeTimer = null;
  var __lastSidebarWasSmall = isLayoutSmallScreen();
  $(window).on('resize.erpCloseSidebar', function () {
    clearTimeout(__sidebarCloseResizeTimer);
    __sidebarCloseResizeTimer = setTimeout(function () {
      var isSmall = isLayoutSmallScreen();
      // Only force-close when crossing into the small breakpoint (desktop → mobile),
      // or while voucher panels need the overlay menu shut. Do not close on every
      // mobile resize (URL bar / keyboard) — that fights the hamburger toggle.
      if (isSmall && (!__lastSidebarWasSmall || document.body.classList.contains('voucher-panels-open'))) {
        closeModuleMenuOnSmallScreens();
      }
      __lastSidebarWasSmall = isSmall;
    }, 150);
  });

  // Keep action menus above cards/tables: .table-responsive uses overflow which
  // otherwise clips Bootstrap dropdowns (e.g. one-row Agreements list).
  (function enableFixedDropdownMenus() {
    if (typeof bootstrap === 'undefined' || !bootstrap.Dropdown) {
      return;
    }

    const withFixedStrategy = function (defaultConfig) {
      const base = typeof defaultConfig === 'object' && defaultConfig !== null ? defaultConfig : {};
      return Object.assign({}, base, { strategy: 'fixed' });
    };

    const previous = bootstrap.Dropdown.Default.popperConfig;
    bootstrap.Dropdown.Default.popperConfig = function (defaultBsPopperConfig) {
      const resolved =
        typeof previous === 'function'
          ? previous(defaultBsPopperConfig)
          : Object.assign({}, defaultBsPopperConfig || {}, previous || {});
      return withFixedStrategy(resolved);
    };

    document.addEventListener('show.bs.dropdown', function (event) {
      const toggle = event.target.closest('[data-bs-toggle="dropdown"]');
      if (!toggle || typeof bootstrap.Dropdown.getInstance !== 'function') {
        return;
      }
      const instance = bootstrap.Dropdown.getInstance(toggle);
      if (!instance || !instance._config) {
        return;
      }
      const existing = instance._config.popperConfig;
      instance._config.popperConfig = function (defaultBsPopperConfig) {
        const resolved =
          typeof existing === 'function'
            ? existing(defaultBsPopperConfig)
            : Object.assign({}, defaultBsPopperConfig || {}, existing || {});
        return withFixedStrategy(resolved);
      };
    });
  })();

  // Create modal HTML if not exists
  if ($('#rightSideModal').length === 0) {
    $('body').append(`
            <div class="modal fade right-side-modal" id="rightSideModal" tabindex="-1" role="dialog" aria-hidden="true">
                <div class="modal-dialog modal-slide-right" role="document">
                    <div class="modal-content">
                        <div class="modal-body" id="rightSideModalBody" style="padding: 0;">
                            <div class="text-center p-5">
                                <div class="spinner-border text-primary" role="status">
                                    <span class="sr-only">Loading...</span>
                                </div>
                                <p class="mt-2">Loading content...</p>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
        `);

    // Add custom CSS for right side slide animation
    $('head').append(`
            <style>
                /* Right side modal — full usable width on phones / Fold cover / split */
                .right-side-modal .modal-dialog.modal-slide-right {
                    position: fixed;
                    margin: 0;
                    top: 0;
                    right: 0;
                    bottom: 0;
                    left: auto;
                    width: min(960px, 100%);
                    max-width: 100%;
                    height: 100%;
                    height: 100dvh;
                    transform: translateX(100%);
                    transition: transform 0.4s cubic-bezier(0.25, 0.46, 0.45, 0.94);
                }

                .right-side-modal .modal-dialog.modal-slide-right.modal-sm {
                    width: min(420px, 100%);
                }

                .right-side-modal .modal-dialog.modal-slide-right.modal-md {
                    width: min(640px, 100%);
                }

                .right-side-modal .modal-dialog.modal-slide-right.modal-lg,
                .right-side-modal .modal-dialog.modal-slide-right.modal-xl {
                    width: min(960px, 100%);
                    max-width: 100%;
                }
                
                .right-side-modal.show .modal-dialog.modal-slide-right {
                    transform: translateX(0);
                }
                
                .right-side-modal .modal-content {
                    height: 100%;
                    border-radius: 0;
                    border: none;
                    overflow-x: hidden;
                    max-width: 100%;
                }
                
                .right-side-modal .modal-body {
                    overflow-y: auto;
                    overflow-x: hidden;
                    flex: 1;
                    max-width: 100%;
                    -webkit-overflow-scrolling: touch;
                }
                
                .right-side-modal .modal-header {
                    border-radius: 0;
                    padding: 15px 20px;
                }
                
                .right-side-modal .close {
                    font-size: 28px;
                    font-weight: 300;
                    text-shadow: none;
                    opacity: 1;
                    transition: all 0.3s ease;
                }
                
                .right-side-modal .close:hover {
                    transform: rotate(90deg);
                    opacity: 0.8;
                }
                
                /* Overlay animation */
                .right-side-modal.fade .modal-backdrop {
                    opacity: 0;
                    transition: opacity 0.3s ease;
                }
                
                .right-side-modal.fade.show .modal-backdrop {
                    opacity: 0.5;
                }
                
                /* Phones, Fold cover, narrow split: edge-to-edge drawer */
                @media (max-width: 1199.98px) {
                    .right-side-modal .modal-dialog.modal-slide-right,
                    .right-side-modal .modal-dialog.modal-slide-right.modal-sm,
                    .right-side-modal .modal-dialog.modal-slide-right.modal-md,
                    .right-side-modal .modal-dialog.modal-slide-right.modal-lg,
                    .right-side-modal .modal-dialog.modal-slide-right.modal-xl {
                        width: 100% !important;
                        max-width: 100% !important;
                    }
                }
                
                /* Print styles */
                @media print {
                    .right-side-modal .modal-dialog.modal-slide-right {
                        position: absolute;
                        transform: none;
                        width: 100%;
                    }
                    .modal-header, .close {
                        display: none !important;
                    }
                }
            </style>
        `);
  }
});

// Centralized function to open right side modal
function parseModalLoadError(response, xhr) {
  var statusCode = xhr && xhr.status ? xhr.status : '';
  var message = 'Error loading content. Please try again.';

  if (xhr && xhr.responseJSON && xhr.responseJSON.message) {
    message = xhr.responseJSON.message;
  } else if (typeof response === 'string' && response.trim()) {
    if (response.indexOf('modal-load-error') !== -1) {
      return { statusCode: statusCode, html: response };
    }

    try {
      var json = JSON.parse(response);
      if (json && json.message) {
        message = json.message;
      }
    } catch (e) {
      // Response is not JSON; keep default message.
    }
  }

  if (statusCode) {
    message += ' (HTTP ' + statusCode + ')';
  }

  return { statusCode: statusCode, message: message };
}

// Strip <style> tags injected by AJAX-loaded right-panel views so they cannot
// leak into center modals / the rest of the app.
function clearRightSideModalStyles() {
  if (window.jQuery) {
    $('#rightSideModalBody').find('style').remove();
  }
}

/**
 * Extract insertable HTML from a full document response.
 * Never pass a full <!DOCTYPE>/<html> string to .html() — browsers strip <head>
 * and can dump <style> contents as visible text (broken </style> fragments).
 * Head <style> tags are prepended so invoice/modal views keep their CSS.
 */
function extractAjaxBodyHtml(responseHtml) {
  var html = String(responseHtml || '');
  var bodyMatch = html.match(/<body[^>]*>([\s\S]*)<\/body>/i);
  if (bodyMatch) {
    var bodyHtml = bodyMatch[1];
    var headMatch = html.match(/<head[^>]*>([\s\S]*)<\/head>/i);
    if (headMatch) {
      var headStyles = headMatch[1].match(/<style\b[^>]*>[\s\S]*?<\/style>/gi);
      if (headStyles && headStyles.length) {
        var bodyStyles = bodyHtml.match(/<style\b[^>]*>[\s\S]*?<\/style>/gi) || [];
        var toPrepend = headStyles.filter(function (styleTag) {
          return bodyStyles.indexOf(styleTag) === -1;
        });
        if (toPrepend.length) {
          return toPrepend.join('') + bodyHtml;
        }
      }
    }
    return bodyHtml;
  }
  // Fragment response (no body wrapper) — use as-is
  return html;
}

function loadHtmlInto($target, url, done) {
  $.ajax({
    url: url,
    method: 'GET',
    dataType: 'html'
  })
    .done(function (response) {
      $target.html(extractAjaxBodyHtml(response));
      if (typeof done === 'function') {
        done(response, 'success', null);
      }
    })
    .fail(function (xhr) {
      if (typeof done === 'function') {
        done(xhr.responseText || '', 'error', xhr);
      }
    });
}

function openRightSideModal(action, title, size = 'lg', callback = null) {
  // Reset modal size classes
  $('#rightSideModal .modal-dialog').removeClass('modal-sm modal-md modal-lg modal-xl');

  // Add size class if specified
  if (size) {
    $('#rightSideModal .modal-dialog').addClass('modal-' + size);
  }

  // Set title
  $('#rightSideModalTitle').text(title);

  // Drop previous view styles before loading new content
  clearRightSideModalStyles();

  // Show loading state
  $('#rightSideModalBody').html(`
        <div class="text-center p-5">
            <div class="spinner-border text-primary" role="status">
                <span class="sr-only">Loading...</span>
            </div>
            <p class="mt-2">Loading content...</p>
        </div>
    `);

  // Load body-only HTML (full documents break <style> when stuffed into a div)
  loadHtmlInto($('#rightSideModalBody'), action, function (response, status, xhr) {
    if (status === 'error') {
      var err = parseModalLoadError(response, xhr);

      if (err.html) {
        $('#rightSideModalBody').html(err.html);
        return;
      }

      $('#rightSideModalBody').html(`
                <div class="text-center p-5 text-danger modal-load-error">
                    <i class="fas fa-exclamation-circle fa-3x"></i>
                    <p class="mt-2">${err.message}</p>
                    <button class="btn btn-primary" onclick="location.reload()">Refresh</button>
                </div>
            `);
      return;
    }

    // Execute callback if provided
    if (callback && typeof callback === 'function') {
      callback();
    }

    // Re-initialize any components in the loaded content
    if (typeof initializeModalContent === 'function') {
      initializeModalContent();
    }
    if (typeof window.initBikeFormSelect2 === 'function') {
      window.initBikeFormSelect2(document.getElementById('formajax') || document.getElementById('rightSideModalBody'));
    }
  });

  // Show modal
  $('#rightSideModal').modal('show');
}

// Close right side modal function
function closeRightSideModal() {
  // Drop injected view <style> immediately so center modals keep normal padding
  // while the side panel finish-hiding animation runs.
  clearRightSideModalStyles();
  $('#rightSideModal').modal('hide');
}

// Enhanced click handler with more options
$('body').on('click', '.show-modal-right', function () {
  var action = $(this).data('action');
  var title = $(this).data('title');
  var size = $(this).data('size') || 'lg';
  var reloadTable = $(this).data('reload-table');
  var collapseSidebar = $(this).data('collapse-sidebar');
  var onLoadCallback = $(this).data('callback');

  // Open modal
  openRightSideModal(action, title, size, function () {
    // Reload table if specified
    if (reloadTable && $.fn.DataTable.isDataTable('#dataTableBuilder')) {
      $('#dataTableBuilder').DataTable().ajax.reload(null, false);
    }

    // Collapse sidebar if specified (skip while voucher panels keep the module menu open)
    if (collapseSidebar && !$('body').hasClass('voucher-panels-open')) {
      $('.layout-wrapper').addClass('layout-menu-collapsed');
      $('html').addClass('layout-menu-collapsed');
    }

    // Execute custom callback if defined in data-callback attribute
    if (onLoadCallback && window[onLoadCallback]) {
      window[onLoadCallback]();
    }
  });
});

// Reset sidebar when modal closes
$('#rightSideModal').on('hidden.bs.modal', function () {
  $('.layout-wrapper').removeClass('layout-menu-collapsed');

  // Clear modal content to free memory
  setTimeout(function () {
    if (!$('#rightSideModal').hasClass('show')) {
      $('#rightSideModalBody').html(`
                <div class="text-center p-5">
                    <div class="spinner-border text-primary" role="status">
                        <span class="sr-only">Loading...</span>
                    </div>
                    <p class="mt-2">Loading content...</p>
                </div>
            `);
    }
  }, 300);
});

// Handle Escape key
$(document).on('keydown', function (e) {
  if (e.key === 'Escape' && $('#rightSideModal').hasClass('show')) {
    closeRightSideModal();
  }
});

// Prevent modal close when clicking inside modal content
$('#rightSideModal').on('click', '.modal-content', function (e) {
  e.stopPropagation();
});

// Print invoice on the same page — fill one A4 sheet (CSS height fill; no zoom-up).
window.printModalContent = function printModalContent() {
  if (window.__invoicePrinting) {
    return;
  }
  window.__invoicePrinting = true;

  var source = document.querySelector('#rightSideModalBody .invoice-box') || document.querySelector('.invoice-box');

  if (!source) {
    window.__invoicePrinting = false;
    window.print();
    return;
  }

  var printRoot = document.getElementById('invoice-print-root');
  if (!printRoot) {
    printRoot = document.createElement('div');
    printRoot.id = 'invoice-print-root';
    printRoot.setAttribute('aria-hidden', 'true');
    document.body.appendChild(printRoot);
  }

  printRoot.innerHTML = '';
  var box = source.cloneNode(true);
  box.querySelectorAll('.controls, .no-print, script').forEach(function (el) {
    if (el.parentNode) el.parentNode.removeChild(el);
  });

  var rowCount = box.querySelectorAll('table tbody tr').length;
  box.classList.remove('invoice-print-dense', 'invoice-print-ultra', 'invoice-print-tall');
  if (rowCount > 22) box.classList.add('invoice-print-ultra');
  else if (rowCount > 12) box.classList.add('invoice-print-dense');

  var fitWrap = document.createElement('div');
  fitWrap.className = 'invoice-print-fit is-page-frame';
  fitWrap.appendChild(box);
  printRoot.appendChild(fitWrap);
  document.body.classList.add('printing-invoice');

  var runPrint = function () {
    // A4 content box @ 96dpi — matches @page { margin: 4mm }
    var mm = 96 / 25.4;
    var pageW = Math.round(202 * mm);
    var pageH = Math.round(289 * mm);

    printRoot.style.cssText =
      'position:fixed;left:0;top:0;width:' +
      pageW +
      'px;height:' +
      pageH +
      'px;visibility:hidden;pointer-events:none;z-index:-1;overflow:hidden;';

    fitWrap.style.cssText = '';
    fitWrap.className = 'invoice-print-fit is-page-frame';
    fitWrap.style.setProperty('width', pageW + 'px', 'important');
    fitWrap.style.setProperty('height', pageH + 'px', 'important');
    fitWrap.style.setProperty('max-width', 'none', 'important');
    fitWrap.style.setProperty('margin', '0', 'important');
    fitWrap.style.setProperty('overflow', 'hidden', 'important');
    fitWrap.style.setProperty('box-sizing', 'border-box', 'important');

    box.style.cssText = '';
    box.style.setProperty('width', pageW + 'px', 'important');
    box.style.setProperty('max-width', 'none', 'important');
    box.style.setProperty('height', 'auto', 'important');
    box.style.setProperty('margin', '0', 'important');
    box.style.setProperty('transform', 'none', 'important');
    box.style.setProperty('zoom', '1', 'important');
    box.style.setProperty('transform-origin', 'top left', 'important');

    // Force full-page width so wide tables don't shrink the whole sheet
    box.querySelectorAll('.sheet, .tbl-wrap, .parties, .desc, table').forEach(function (el) {
      el.style.setProperty('width', '100%', 'important');
      el.style.setProperty('max-width', 'none', 'important');
    });
    box.querySelectorAll('.tbl-wrap, .rider-template-items').forEach(function (el) {
      el.style.setProperty('overflow', 'hidden', 'important');
    });
    void box.offsetHeight;

    var contentH = Math.max(box.scrollHeight, box.offsetHeight, 1);

    if (contentH > pageH + 2) {
      // Long invoice: scale by HEIGHT only, keep layout width so print fills page width
      var scaleDown = Math.max(0.35, Math.min(1, pageH / contentH));
      box.style.setProperty('width', Math.round(pageW / scaleDown) + 'px', 'important');
      box.style.setProperty('transform', 'scale(' + scaleDown.toFixed(4) + ')', 'important');
    } else {
      // Short invoice: full page width, natural content height (no empty stretch under items)
      box.classList.remove('invoice-print-dense', 'invoice-print-ultra', 'invoice-print-tall');
      box.style.setProperty('width', pageW + 'px', 'important');
      box.style.setProperty('height', 'auto', 'important');
    }

    window.print();
  };

  var cleanup = function () {
    document.body.classList.remove('printing-invoice');
    window.__invoicePrinting = false;
    if (printRoot) {
      printRoot.innerHTML = '';
      printRoot.removeAttribute('style');
    }
    window.removeEventListener('afterprint', cleanup);
  };

  window.addEventListener('afterprint', cleanup);
  setTimeout(cleanup, 5000);
  setTimeout(runPrint, 200);
};

$('body').on('click', '.js-print-modal-content', function (e) {
  e.preventDefault();
  e.stopPropagation();
  window.printModalContent();
});

/**
 * Print only the Visa installment invoice fragment
 * (#rightSideModalBody, #modalTopbody, or standalone .visa-installment-invo-wrap).
 */
function printVisaInstallmentInvoice() {
  var title = 'Installment Invoice';
  var bodyHtml = '';

  if (window.jQuery && $('#rightSideModalBody').length && $('#rightSideModalBody').find('.visa-installment-invo-wrap').length) {
    bodyHtml = $('#rightSideModalBody').html();
    var rightTitle = ($('#rightSideModalTitle').text() || '').trim();
    if (rightTitle) title = rightTitle;
  } else if (window.jQuery && $('#modalTopbody').length && $('#modalTopbody').find('.visa-installment-invo-wrap').length) {
    bodyHtml = $('#modalTopbody').html();
    var t = ($('#modalTopTitle').text() || '').trim();
    if (t) title = t;
  } else {
    var wrap = document.querySelector('.visa-installment-invo-wrap');
    if (!wrap) {
      window.print();
      return;
    }
    var styles = '';
    if (document.head) {
      var styleNodes = document.head.querySelectorAll('style');
      for (var i = 0; i < styleNodes.length; i++) {
        styles += styleNodes[i].outerHTML;
      }
    }
    bodyHtml = styles + wrap.outerHTML;
    if (document.title) title = document.title;
  }

  if (!bodyHtml || !bodyHtml.trim()) {
    window.print();
    return;
  }

  title = String(title).replace(/</g, '');

  var printWindow = window.open('', '_blank');
  if (!printWindow) {
    window.print();
    return;
  }

  printWindow.document.open();
  printWindow.document.write(
    '<!DOCTYPE html><html><head><meta charset="utf-8"><title>' +
      title +
      '</title></head><body>' +
      bodyHtml +
      '</body></html>'
  );
  printWindow.document.close();

  setTimeout(function () {
    try {
      printWindow.focus();
      printWindow.print();
    } catch (e) {}
    printWindow.onafterprint = function () {
      printWindow.close();
    };
  }, 400);
}

// Backward-compatible modal toggler used by .show-modal handlers.
function toggleModalTop(action) {
  var modalEl = document.getElementById('modalTop');
  if (!modalEl) return;

  // Bootstrap 5
  if (window.bootstrap && window.bootstrap.Modal) {
    var instance = bootstrap.Modal.getOrCreateInstance(modalEl);
    if (action === 'show') {
      instance.show();
    } else {
      instance.hide();
    }
    return;
  }

  // Bootstrap 4/jQuery fallback
  if (window.jQuery && $('#modalTop').modal) {
    $('#modalTop').modal(action === 'show' ? 'show' : 'hide');
  }
}

$('body').on('click', '.show-modal', function () {
  var action = $(this).data('action');
  var title = $(this).data('title');
  var size = $(this).data('size');
  var table = $(this).data('table');
  var collapseSidebar = $(this).data('collapse-sidebar');
  var closeRightModal = $(this).data('close-right-modal');

  // When opening a center modal from the invoice side panel, close the panel first.
  if (
    closeRightModal !== false &&
    (closeRightModal || $(this).closest('#rightSideModalBody').length) &&
    $('#rightSideModal').hasClass('show')
  ) {
    clearRightSideModalStyles();
    closeRightSideModal();
  }

  // Reset modal size classes
  $('.modal-dialog').removeClass('modal-sm modal-md modal-lg modal-xl');
  if (size) {
    $('.modal-dialog').addClass('modal-' + size);
  }
  $('#modalTopTitle').text(title);
  // Reset ticket / doc chrome; re-applied below when the loaded body matches.
  $('#modalTop').removeClass('visa-expense-modal rider-doc-modal');
  loadHtmlInto($('#modalTopbody'), action, function (response, status, xhr) {
    unblock();

    if (status === 'error') {
      var err = parseModalLoadError(response, xhr);

      if (err.html) {
        $('#modalTopbody').html(err.html);
      } else {
        $('#modalTopbody').html(`
          <div class="text-center p-5 text-danger modal-load-error">
            <i class="fas fa-exclamation-circle fa-3x"></i>
            <p class="mt-2">${err.message}</p>
          </div>
        `);
      }

      if (typeof toastr !== 'undefined' && err.message) {
        toastr.error(err.message);
      }
      return;
    }

    if ($('#modalTopbody .visa-expense-ticket-form').length) {
      $('#modalTop').addClass('visa-expense-modal');
    }
    if ($('#modalTopbody .rider-doc-create-form, #modalTopbody .rider-doc-upload-form').length) {
      $('#modalTop').addClass('rider-doc-modal');
    }

    if (window.Helpers && typeof window.Helpers.initPasswordToggle === 'function') {
      window.Helpers.initPasswordToggle();
    }
    if (typeof window.initBikeFormSelect2 === 'function') {
      window.initBikeFormSelect2(document.getElementById('formajax') || document.getElementById('modalTopbody'));
    }
    // Fallback Select2 for payment modal fields (Payment Type, etc.) when bike helper is absent.
    if (window.jQuery && $.fn && $.fn.select2) {
      $('#modalTopbody select.select2').each(function () {
        var $select = $(this);
        if ($select.hasClass('select2-hidden-accessible')) {
          return;
        }
        $select.select2({
          width: '100%',
          allowClear: !$select.prop('required'),
          dropdownParent: $('#modalTopbody')
        });
      });
    }
    if (typeof window.initPermissionRoleMatrix === 'function') {
      window.initPermissionRoleMatrix();
    }
    if (typeof window.initPaymentFieldsForm === 'function' && $('#modalTopbody [data-payment-fields-init]').length) {
      window.initPaymentFieldsForm(document.getElementById('formajax') || $('#modalTopbody'));
    }
    if (typeof window.initFundsTransferForm === 'function' && $('#modalTopbody [data-funds-transfer-init]').length) {
      window.initFundsTransferForm(document.getElementById('formajax') || $('#modalTopbody'));
    }
    if ($('#modalTopbody [data-uvf-party-voucher="1"]').length) {
      var $partyForm = $('#modalTopbody [data-uvf-party-voucher="1"]').first();
      var partyTitle = $partyForm.data('modal-title') || 'Voucher';
      var partySubtitle = $partyForm.data('modal-subtitle') || '';
      $('#modalTopTitle').html(
        '<span class="nb-wave-modal-title">' + partyTitle + '</span>' +
          (partySubtitle
            ? '<div class="nb-wave-modal-sub">' + partySubtitle + '</div>'
            : '')
      );
      $('#modalTopbody [data-rpf-inline-header]').addClass('d-none');
    } else if ($('#modalTopbody .rider-payment-form').length) {
      var $rpf = $('#modalTopbody .rider-payment-form').first();
      var rpfTitle = $rpf.data('modal-title') || 'Record Rider Payment';
      var rpfSubtitle = $rpf.data('modal-subtitle') || 'Allocate a payment to rider invoices';
      $('#modalTopTitle').html(
        '<span class="nb-wave-modal-title">' + rpfTitle + '</span>' +
          '<div class="nb-wave-modal-sub">' + rpfSubtitle + '</div>'
      );
      $('#modalTopbody [data-rpf-inline-header]').addClass('d-none');
    } else if ($('#modalTopbody [data-uvf-journal="1"]').length) {
      var $journalForm = $('#modalTopbody [data-uvf-journal="1"]').first();
      var journalTitle = $journalForm.data('modal-title') || 'Journal Voucher';
      var journalSubtitle = $journalForm.data('modal-subtitle') || '';
      $('#modalTopTitle').html(
        '<span class="nb-wave-modal-title">' + journalTitle + '</span>' +
          (journalSubtitle
            ? '<div class="nb-wave-modal-sub">' + journalSubtitle + '</div>'
            : '')
      );
      $('#modalTopbody [data-rpf-inline-header]').addClass('d-none');
    }
  });

  if (table) {
    $('#dataTableBuilder').DataTable().ajax.reload(null, false);
  }

  // Do not hide the module menu while All Vouchers + voucher detail are open.
  if (collapseSidebar && !$('body').hasClass('voucher-panels-open')) {
    $('.layout-wrapper').addClass('layout-menu-collapsed');
    $('html').addClass('layout-menu-collapsed');
  }

  toggleModalTop('show');
  block();
});

$('#modalTop').on('hidden.bs.modal', function () {
  $('#modalTop').removeClass('visa-expense-modal rider-doc-modal vc-voucher-modal coa-account-modal');
  var $hdr = $('#modalTop .modal-header');
  if ($hdr.length) {
    $hdr.removeClass('nb-wave-banner nb-wave-banner--sm nb-wave-modal nb-wave-modal--plus');
  }
  // Keep module menu state while All Vouchers is open.
  if (!$('body').hasClass('voucher-panels-open')) {
    $('.layout-wrapper').removeClass('layout-menu-collapsed');
    $('html').removeClass('layout-menu-collapsed');
  }
});

var __voucherMenuState = null;

function isLayoutSmallScreen() {
  if (window.Helpers && typeof window.Helpers.isSmallScreen === 'function') {
    return !!window.Helpers.isSmallScreen();
  }
  return (window.innerWidth || document.documentElement.clientWidth || 0) < 1200;
}

function closeModuleMenuOnSmallScreens() {
  if (!isLayoutSmallScreen()) {
    return;
  }
  // Overlay/offcanvas menu must stay closed on phones + foldables (< 1200px).
  $('html').removeClass('layout-menu-expanded');
  if (window.Helpers && typeof window.Helpers.setCollapsed === 'function') {
    try {
      window.Helpers.setCollapsed(true, false);
    } catch (e) {
      // ignore
    }
  }
  syncVoucherMenuOffset();
}

function syncVoucherMenuOffset() {
  var menu = document.getElementById('layout-menu');
  var offsetPx = 0;
  if (menu && !$('.layout-wrapper').hasClass('layout-without-menu') && !isLayoutSmallScreen()) {
    var width = menu.getBoundingClientRect().width;
    offsetPx = width > 40 ? Math.round(width) : Math.round(16.25 * 16);
  }
  document.documentElement.style.setProperty('--voucher-menu-offset', offsetPx + 'px');
  document.body.style.setProperty('--voucher-menu-offset', offsetPx + 'px');
}

function ensureModuleMenuVisibleForVouchers() {
  if (__voucherMenuState === null) {
    __voucherMenuState = {
      htmlCollapsed: $('html').hasClass('layout-menu-collapsed'),
      wrapperCollapsed: $('.layout-wrapper').hasClass('layout-menu-collapsed'),
      htmlExpanded: $('html').hasClass('layout-menu-expanded'),
      helpersCollapsed: window.Helpers && typeof window.Helpers.isCollapsed === 'function'
        ? !!window.Helpers.isCollapsed()
        : false
    };
  }

  // Desktop: keep module menu visible beside vouchers.
  // Mobile / fold (< 1200): keep overlay menu closed so voucher looks like desktop content.
  if (isLayoutSmallScreen()) {
    closeModuleMenuOnSmallScreens();
    return;
  }

  $('html, .layout-wrapper').removeClass('layout-menu-collapsed');
  if (window.Helpers && typeof window.Helpers.setCollapsed === 'function') {
    try {
      window.Helpers.setCollapsed(false, false);
    } catch (e) {
      $('html').addClass('layout-menu-expanded');
    }
  } else {
    $('html').addClass('layout-menu-expanded');
  }
  syncVoucherMenuOffset();
}

function restoreModuleMenuAfterVouchers() {
  document.documentElement.style.removeProperty('--voucher-menu-offset');
  document.body.style.removeProperty('--voucher-menu-offset');

  if (!__voucherMenuState) {
    return;
  }

  if (window.Helpers && typeof window.Helpers.setCollapsed === 'function') {
    try {
      window.Helpers.setCollapsed(!!__voucherMenuState.helpersCollapsed, false);
    } catch (e) {
      // fall through to class restore
    }
  }

  $('html').toggleClass('layout-menu-collapsed', !!__voucherMenuState.htmlCollapsed);
  $('.layout-wrapper').toggleClass('layout-menu-collapsed', !!__voucherMenuState.wrapperCollapsed);
  if (__voucherMenuState.htmlExpanded) {
    $('html').addClass('layout-menu-expanded');
  } else {
    $('html').removeClass('layout-menu-expanded');
  }
  __voucherMenuState = null;
}

// Voucher slide-in panel (from right) + left sidebar (voucher list)
$('body').on('click', '.show-voucher-panel', function (e) {
  e.preventDefault();
  var action = $(this).data('action');
  var title = $(this).data('title');
  var customListUrl = $(this).data('list-url');
  if (!action) return;
  var voucherPanelEl = document.getElementById('voucherPanel');
  var voucherOffcanvas = bootstrap.Offcanvas.getOrCreateInstance(voucherPanelEl);
  var panelAlreadyOpen = $(voucherPanelEl).hasClass('show');
  var listSidebar = $('#voucherListSidebar');
  var listBody = $('#voucherListSidebarBody');
  var listUrl =
    customListUrl ||
    $('#vouchers_list_sidebar_url').val() ||
    ($('#base_url').val() || '').replace(/\/$/, '') + '/vouchers/list-sidebar';

  // Module nav: open on desktop, closed on mobile/fold.
  // Voucher numbers list (left): always shown beside the detail panel.
  ensureModuleMenuVisibleForVouchers();
  if (listSidebar.length && listBody.length) {
    listSidebar.addClass('visible').attr('aria-hidden', 'false');
    $('#voucherListSidebarBackdrop').addClass('visible').attr('aria-hidden', 'false');
    $('body').addClass('voucher-panels-open');
    syncVoucherMenuOffset();
    if (!panelAlreadyOpen || !$.trim(listBody.text()).length || listBody.find('.voucher-list-sidebar').length === 0) {
      listBody.html(
        '<div class="p-3 text-center text-muted"><div class="spinner-border spinner-border-sm" role="status"></div><p class="mb-0 mt-2 small">Loading…</p></div>'
      );
      listBody.load(listUrl);
    }
  }
  if (!panelAlreadyOpen) {
    voucherOffcanvas.show();
  }
  // Remeasure after menu expand animation / paint.
  setTimeout(syncVoucherMenuOffset, 50);
  setTimeout(syncVoucherMenuOffset, 250);

  $('#voucherPanelTitle').text(title || 'Voucher');
  $('#voucherPanelFooter').text('—');
  $('#voucherPanelActions').empty();
  $('#voucherPanelBody').html(
    '<div class="p-4 text-center text-muted"><div class="spinner-border spinner-border-sm" role="status"></div><p class="mb-0 mt-2 small">Loading…</p></div>'
  );
  $('#voucherPanelBody').load(action, function () {
    var footerEl = $('#voucherPanelBody').find('#voucher-panel-current');
    if (footerEl.length) {
      var num = footerEl.data('number') || '';
      var amt = footerEl.data('amount') || '';
      $('#voucherPanelFooter').text(num ? num + ' · ' + amt : '—');
      footerEl.remove();
    } else {
      $('#voucherPanelFooter').text('—');
    }
    mountVoucherPanelHeaderActions();
    syncVoucherMenuOffset();
  });
});

function mountVoucherPanelHeaderActions() {
  var $slot = $('#voucherPanelActions');
  var $body = $('#voucherPanelBody');
  if (!$slot.length || !$body.length) return;

  $slot.empty();

  var $actions = $body.find('.vp-panel-actions').first();
  if (!$actions.length) {
    var $toolbar = $body.find('.rpv-toolbar, .vp-toolbar').first();
    if ($toolbar.length) {
      $actions = $toolbar.children('div').last();
    }
  }
  if (!$actions.length) return;

  // Move buttons + nested approval modals into the offcanvas header.
  $slot.append($actions.contents());
  $actions.remove();

  $body.find('.vp-info-line').remove();
  $body.find('.rpv-toolbar, .vp-toolbar').addClass('vp-toolbar-empty');
}

$('#voucherPanel').on('hidden.bs.offcanvas', function () {
  $('body').removeClass('voucher-panels-open');
  $('#voucherListSidebar').removeClass('visible').attr('aria-hidden', 'true');
  $('#voucherListSidebarBackdrop').removeClass('visible').attr('aria-hidden', 'true');
  $('#voucherPanelActions').empty();
  restoreModuleMenuAfterVouchers();
});

$(window).on('resize.voucherPanels', function () {
  if ($('body').hasClass('voucher-panels-open')) {
    syncVoucherMenuOffset();
  }
});

// Pagination and other links inside voucher list sidebar: load in place instead of navigating
$(document).on('click', '#voucherListSidebarBody a[href*="list-sidebar"]', function (e) {
  e.preventDefault();
  var href = $(this).attr('href');
  if (href && href.indexOf('list-sidebar') !== -1) {
    $('#voucherListSidebarBody').load(href);
  }
});

// Clicking backdrop closes the voucher detail panel (and thus the left list sidebar)
$(document).on('click', '#voucherListSidebarBackdrop', function () {
  var el = document.getElementById('voucherPanel');
  if (el) {
    var inst = bootstrap.Offcanvas.getInstance(el);
    if (inst) inst.hide();
  }
});

function reloadDataTable() {
  if ($.fn.DataTable.isDataTable('#dataTableBuilder')) {
    var table = $('#dataTableBuilder').DataTable();

    // Check if table is in server-side mode
    if (table.page.info().serverSide) {
      // Server-side: use ajax.reload
      table.ajax.reload(null, false);
    } else {
      // Client-side: just redraw
      table.draw();
    }
  }
}

$(document).on('submit', 'form#formajax, form.form-ajax-submit', function (e) {
  // Employee/rider create/edit use dedicated handlers
  if ($(this).is('#employee-store-form, #employee-edit-form, #rider-edit-form')) {
    return;
  }

  e.preventDefault();
  block();

  var $form = $(this);
  let formID = 'formajax';
  var action = $form.attr('action');
  var formData = new FormData(this);
  var shouldReloadTable = String($form.data('reload-table')) !== '0';

  // IIS/request-filtering often returns a bare 403 when the original upload
  // filename contains blocked extensions/chars. Re-send files under a safe name.
  (function sanitizeUploadFilenames(fd) {
    var allowedExt = {
      pdf: 1,
      jpg: 1,
      jpeg: 1,
      png: 1,
      gif: 1,
      webp: 1,
      bmp: 1,
      heic: 1,
      heif: 1,
      doc: 1,
      docx: 1,
      xls: 1,
      xlsx: 1,
      csv: 1,
      txt: 1,
      rar: 1,
      zip: 1
    };
    var pending = [];
    fd.forEach(function (value, key) {
      if (typeof File !== 'undefined' && value instanceof File) {
        pending.push({ key: key, file: value });
      }
    });
    if (!pending.length) {
      return;
    }
    var cleared = {};
    pending.forEach(function (item) {
      if (!cleared[item.key]) {
        fd.delete(item.key);
        cleared[item.key] = true;
      }
    });
    pending.forEach(function (item, index) {
      // Skip empty file-input placeholders so optional uploads stay optional on edit.
      if (!item.file || !item.file.name || item.file.size === 0) {
        return;
      }
      var original = item.file.name || 'document';
      var ext = (original.split('.').pop() || '').toLowerCase().replace(/[^a-z0-9]/g, '');
      if (!allowedExt[ext]) {
        ext = 'bin';
      }
      var safeName = 'upload_' + Date.now() + '_' + index + '.' + ext;
      fd.append(item.key, item.file, safeName);
      if (!fd.has('original_filename')) {
        fd.append('original_filename', original);
      }
    });
  })(formData);

  // Dynamic fields ki values ko ek array mein store karein
  var values = [];
  $('.dFields').each(function () {
    values.push($(this).val());
    console.log(values);
  });
  $('#error_message_duplicate_id').html('');
  // Repeat id check karein
  if (values.length !== values.filter((item, index) => values.indexOf(item) === index).length) {
    console.log('Array has duplicates');
    $('#error_message_duplicate_id').html('Array has duplicates');
    unblock();
    return false;
  }

  // Rider/employee payment form client-side checks (payment type, single invoice, balance cap).
  if (
    $form.find('#payment_amount').length
    && typeof window.validatePaymentForm === 'function'
    && !window.validatePaymentForm()
  ) {
    unblock();
    return false;
  }

  if (
    $form.find('[data-funds-transfer-init]').length
    && typeof window.validateFundsTransferForm === 'function'
    && !window.validateFundsTransferForm($form)
  ) {
    unblock();
    return false;
  }

  $.ajax({
    url: action,
    headers: {
      'X-CSRF-TOKEN': $('meta[name="csrf-token"]').attr('content'),
      'X-Requested-With': 'XMLHttpRequest',
      Accept: 'application/json'
    },
    type: 'POST',
    data: formData,
    contentType: false,
    cache: false,
    processData: false,
    beforeSend: function () {
      $form.find('.save_rec').hide();
      $form.find('.loader').show();
    },
    success: function (data, _textStatus, jqXHR) {
      unblock();
      var ct = (jqXHR && jqXHR.getResponseHeader('Content-Type')) || '';
      if (typeof data !== 'object' || data === null || (ct && ct.indexOf('application/json') === -1)) {
        toastr.error('Save failed: server did not return JSON. Check validation or try again.');
        return;
      }
      if (data.message) {
        toastr.success(data.message);
      } else {
        toastr.success('Action performed successfully.');
      }
      // Check for redirect in response data
      if (data.redirect) {
        window.location = data.redirect;
      }
      if (data.reload === true || data.reload_page == 1) {
        setTimeout(function () {
          location.reload();
        }, 1000); // 1000ms = 1 seconds
      }
      if ($form.find('#reload_page').val() == 1) {
        location.reload();
      }
      toggleModalTop('hide');
      if (shouldReloadTable) {
        reloadDataTable();
      }
    },
    error: function (ajaxcontent) {
      unblock();

      var status = ajaxcontent.status;
      var payload = ajaxcontent.responseJSON;
      if (!payload && ajaxcontent.responseText) {
        try {
          payload = JSON.parse(ajaxcontent.responseText);
        } catch (e) {
          payload = null;
        }
      }
      payload = payload || {};

      var message = payload.message || payload.error || null;
      if (Array.isArray(message)) {
        message = message.join(' ');
      }

      if (message) {
        toastr.error(message, 'Error', {
          timeOut: 8000,
          extendedTimeOut: 2000,
          closeButton: true,
          progressBar: true,
          positionClass: 'toast-top-right'
        });
        return false;
      }

      // Handle success false response
      if (payload.success == 'false' && payload.errors) {
        toastr.error(payload.errors);
        return false;
      }

      // Handle Laravel validation errors
      if (payload.errors) {
        vali = payload.errors;
        $form.find('input').css('border', '1px solid #dfdfdf');
        $form.find('input').next('span').remove();

        $.each(vali, function (index, value) {
          $form.find("input[name~='" + index + "']").css('border', '1px solid red');
          $form
            .find("select[name~='" + index + "']")
            .parent()
            .find('.select2-container--default .select2-selection--single')
            .css('border', '1px solid red');
          toastr.error(Array.isArray(value) ? value.join(' ') : value);
        });
        return false;
      }

      if (status === 403) {
        var raw = (ajaxcontent.responseText || '').toString();
        var hint = '';
        if (raw) {
          var match = raw.match(/"message"\s*:\s*"((?:\\.|[^"\\])*)"/);
          if (match && match[1]) {
            hint = match[1].replace(/\\"/g, '"');
          } else if (/access to this resource on the server is denied/i.test(raw) || /403 Forbidden/i.test(raw)) {
            hint =
              'The web server blocked this upload (often due to the file name/extension). Try renaming the file to a simple name like document.pdf and upload again.';
          } else {
            hint = raw
              .replace(/<[^>]+>/g, ' ')
              .replace(/\s+/g, ' ')
              .trim()
              .slice(0, 180);
          }
        }
        toastr.error(hint || 'Access denied (403). Check permission or company access, then try again.');
        return false;
      }
      if (status === 419) {
        toastr.error('Session expired. Please refresh the page and try again.');
        return false;
      }
      if (status === 413) {
        toastr.error('File is too large for the server to accept.');
        return false;
      }

      toastr.error('An error occurred. Please try again.' + (status ? ' (HTTP ' + status + ')' : ''));

      if (shouldReloadTable) {
        reloadDataTable();
      }
    },
    complete: function () {
      $form.find('.save_rec').show();
      $form.find('.loader').hide();
    }
  });
});

$(document).on('submit', '#formajax2', function (e) {
  e.preventDefault();
  block();

  let formID = 'formajax2';
  var action = $(this).attr('action');

  var formData = new FormData(this);
  $.ajax({
    url: action,
    headers: { 'X-CSRF-TOKEN': $('meta[name="csrf-token"]').attr('content') },
    type: 'POST',
    data: formData,
    contentType: false,
    cache: false,
    processData: false,
    success: function (data) {
      if (data && typeof data === 'object' && data.success !== undefined) {
        if (data.image_url) {
          const $img = $('#output');
          if ($img.length) {
            $img.attr('src', data.image_url);
          }
        }
        unblock();
        if (data.message) {
          toastr.success(data.message);
        } else {
          toastr.success('Action performed successfully.');
        }
        return;
      }

      if ($('#reload_modal').length != 0) {
        $('#modalTopbody').load($('#reload_modal').val(), function () {
          unblock();
        });
      } else {
        $('#modalTopbody').html(data);
        reloadDataTable();
      }

      unblock();
      if (data && data.message) {
        toastr.success(data.message);
      } else {
        toastr.success('Action performed successfully.');
      }
    },
    error: function (ajaxcontent) {
      unblock();

      // Handle custom error messages (e.g., inactive entity validation)
      if (ajaxcontent.responseJSON && ajaxcontent.responseJSON.message) {
        toastr.error(ajaxcontent.responseJSON.message, 'Error', {
          timeOut: 8000,
          extendedTimeOut: 2000,
          closeButton: true,
          progressBar: true,
          positionClass: 'toast-top-right'
        });
        return false;
      }

      // Handle success false response
      if (ajaxcontent.responseJSON && ajaxcontent.responseJSON.success == 'false') {
        if (ajaxcontent.responseJSON.errors) {
          toastr.error(ajaxcontent.responseJSON.errors);
        }
        return false;
      }

      // Handle Laravel validation errors
      if (ajaxcontent.responseJSON && ajaxcontent.responseJSON.errors) {
        vali = ajaxcontent.responseJSON.errors;
        $('#' + formID + ' input').css('border', '1px solid #dfdfdf');
        $('#' + formID + ' input')
          .next('span')
          .remove();

        $.each(vali, function (index, value) {
          $('#' + formID + " input[name~='" + index + "']").css('border', '1px solid red');
          $('#' + formID + " input[name~='" + index + "']").after('<span style="color:red;">' + value + '</span>');
          $('#' + formID + " select[name~='" + index + "']")
            .parent()
            .find('.select2-container--default .select2-selection--single')
            .css('border', '1px solid red');
          toastr.error(value);
        });
      } else {
        // Generic error message if no specific error found
        toastr.error('An error occurred. Please try again.');
      }
    }
  });
});
function alertfunction() {
  alert('Hello alert is working');
}

function block() {
  if (!window.jQuery || !$.fn || !$.fn.block) return;
  $('#modalTopbody').block({
    message: '<div class="loading-overlay"><div class="spinner-border text-primary" role="status"></div></div>',
    css: {
      backgroundColor: 'transparent',
      border: '0'
    },
    overlayCSS: {
      backgroundColor: '#fff',
      opacity: 0.8
    }
  });
}
function unblock() {
  if (!window.jQuery || !$.fn || !$.fn.unblock) return;
  $('#modalTopbody').unblock();
}
/* $('select.select2').select2({
  dropdownParent: $('#modalTop'),
            allowClear: true
}); */
// Only native <select class="select2"> — never `.select2` alone (Select2 containers
// also have that class; enhancing them creates an empty duplicate dropdown).
if (window.jQuery && $.fn && $.fn.select2) {
  $('select.select2').select2({
    /* dropdownParent: $('.card ') */
    allowClear: true
  });
}

$("select[name='country']").on('change', function () {
  var country = $(this).val();
  var base_url = $('#base_url').val();
  if (country) {
    bodyblock();
    $.ajax({
      url: base_url + '/getcity?c=' + country,
      success: function (data) {
        $('select[id="cities"]').empty();
        $.each(data, function (key, value) {
          $('select[id="cities"]').append('<option value="' + value + '">' + value + '</option>');
        });
        bodyunblock();
      }
    });
  } else {
    $('select[id="cities"]').empty();
  }
});

function bodyblock() {
  if (!window.jQuery || !$.fn || !$.fn.block) return;
  $('.card').block({
    message: '<div class="loading-overlay"><div class="spinner-border text-primary" role="status"></div></div>',
    css: {
      backgroundColor: 'transparent',
      border: '0'
    },
    overlayCSS: {
      backgroundColor: '#fff',
      opacity: 0.8
    }
  });
}
function bodyunblock() {
  if (!window.jQuery || !$.fn || !$.fn.unblock) return;
  $('.card').unblock();
}

$('#show_hide_password a').on('click', function (event) {
  event.preventDefault();
  if ($('#show_hide_password input').attr('type') == 'text') {
    $('#show_hide_password input').attr('type', 'password');
    $('#show_hide_password i').addClass('bi-eye-slash-fill');
    $('#show_hide_password i').removeClass('bi-eye');
  } else if ($('#show_hide_password input').attr('type') == 'password') {
    $('#show_hide_password input').attr('type', 'text');
    $('#show_hide_password i').removeClass('bi-eye-slash-fill');
    $('#show_hide_password i').addClass('bi-eye-fill');
  }
});

$('#show_hide_confirm_password a').on('click', function (event) {
  event.preventDefault();
  if ($('#show_hide_confirm_password input').attr('type') == 'text') {
    $('#show_hide_confirm_password input').attr('type', 'password');
    $('#show_hide_confirm_password i').addClass('bi-eye-slash-fill');
    $('#show_hide_confirm_password i').removeClass('bi-eye');
  } else if ($('#show_hide_confirm_password input').attr('type') == 'password') {
    $('#show_hide_confirm_password input').attr('type', 'text');
    $('#show_hide_confirm_password i').removeClass('bi-eye-slash-fill');
    $('#show_hide_confirm_password i').addClass('bi-eye-fill');
  }
});

function selectCC(pk) {
  var specific_val = $(pk).val();
  $("#mobileCode option[data-countryCode='" + specific_val + "']").prop('selected', true);
}

/* $(document).ready(function () {
  $(window).keydown(function (event) {
    if (event.keyCode == 13) {
      event.preventDefault();
      return false;
    }
  });
}); */

function setItemTotal(row) {
  const qty = parseFloat(row.find('.qty').val()) || 0;
  const rate = parseFloat(row.find('.rate').val()) || 0;
  const discount = parseFloat(row.find('.discount').val()) || 0;
  const vat = parseFloat(row.find('.vat').val()) || 0;
  const vatAmount = row.find('.vat_amount');

  let subtotal = qty * rate;
  console.log('subtotal: ' + subtotal);
  if (discount > 0) {
    subtotal -= discount;
    console.log('subtotal after discount: ' + subtotal);
  }
  let amount = 0;
  if (vat > 0) {
    amount = subtotal * (vat / 100);
    subtotal += amount;
  }
  vatAmount.val(amount.toFixed(2));

  row.find('.amount').val(subtotal.toFixed(2));
}

function setTotal() {
  let total = 0;
  let subtotal = 0;
  let vat = 0;
  // Calculate sum of all item totals
  $('#rows-container .row').each(function () {
    const itemTotal = parseFloat($(this).find('.amount').val()) || 0;
    const itemVatAmount = parseFloat($(this).find('.vat_amount').val()) || 0;
    const itemQty = parseFloat($(this).find('.qty').val()) || 0;
    const itemPrice = parseFloat($(this).find('.rate').val()) || 0;
    const itemDiscount = parseFloat($(this).find('.discount').val()) || 0;
    const itemSubtotal = itemPrice * itemQty - itemDiscount;
    vat += itemVatAmount;
    subtotal += itemSubtotal;
    total += itemTotal;
  });
  $('#total').val(total.toFixed(2));
  $('#subtotal').val(subtotal.toFixed(2));
  $('#vat_total').val(vat.toFixed(2));
}

$(document).ready(function () {
  // Initialize select2 for the existing select elements
  if (window.jQuery && $.fn && $.fn.select2) {
    $('select.select2').select2({
      allowClear: true
    });
  }

  function uvfLineRowSelector() {
    return '#rows-container .row, #rows-container tr.uvf-line-row';
  }

  // Add new row by cloning the first row
  $(document).on('click', '#add-new-row', function (event) {
    // SIM invoices use a dedicated add-row handler.
    if ($('#sim-add-new-row').length || $('#rows-container .invoice-item-row').length) {
      return;
    }
    event.preventDefault();
    // Clone the first row (legacy .row or UVF table tr)
    const newRow = $(uvfLineRowSelector()).first().clone();
    if (!newRow.length) {
      return;
    }

    // Strip Select2 artifacts from the clone. Select2 stamps data-select2-id on
    // options after a choice is made; cloning those IDs breaks the new dropdown
    // (selection does not show / updates the wrong row).
    newRow.find('select').each(function () {
      var $select = $(this);
      if (window.jQuery && $.fn && $.fn.select2 && $select.data('select2')) {
        $select.select2('destroy');
      }
      $select
        .removeAttr('data-select2-id')
        .removeAttr('aria-hidden')
        .removeAttr('tabindex')
        .removeClass('select2-hidden-accessible');
      $select.find('option').removeAttr('data-select2-id').prop('selected', false);
      $select.find('option:first').prop('selected', true);
    });
    newRow.find('.select2-container').remove();

    // Clear input, textarea, and select values in the cloned row
    newRow.find('input, textarea').val(''); // Clear inputs and textareas
    newRow.find('select').val('');
    // Reset amount field to default value and remove data attribute
    newRow.find('.amount').attr('data-numeric-value', '0');

    // Set default values for qty, rate, discount, tax
    newRow.find('.qty').val('1');
    newRow.find('.rate').val('0');
    newRow.find('.vat').val('0');
    newRow.find('.vat_amount').val('0');
    newRow.find('.discount').val('0');
    newRow.find('.tax').val('0');
    newRow.find('.amount').val('0.00');

    // Append the new row to the container
    $('#rows-container').append(newRow);

    // Reinitialize select2 for the newly added select element
    if (window.jQuery && $.fn && $.fn.select2) {
      newRow.find('select.select2').select2({
        dropdownParent: $('#modalTopbody').length ? $('#modalTopbody') : $(document.body),
        allowClear: true,
        width: '100%'
      });
    }

    // Recalculate total after adding new row
    if (typeof getTotal === 'function') {
      getTotal();
    } else if (typeof setTotal === 'function') {
      setTotal();
    }
  });

  // Remove a row
  $(document).on('click', '.btn-remove-row', function () {
    // SIM invoices use a dedicated remove-row handler.
    if ($(this).closest('.invoice-item-row').length) {
      return;
    }
    if ($(uvfLineRowSelector()).length > 1) {
      $(this).closest('.row, tr.uvf-line-row').remove();
      // Recalculate total after removing row
      if (typeof getTotal === 'function') {
        getTotal();
      } else if (typeof setTotal === 'function') {
        setTotal();
      }
    } else {
      alert('At least one row is required.');
    }
  });

  $(document).on('input change', '.item', function () {
    const row = $(this).closest('.row');
    if (row.hasClass('invoice-item-row')) {
      return;
    }
    const selectedOption = $(this).find('option:selected');
    const itemPrice = parseFloat(selectedOption.data('price')) || 0;
    const itemVat = parseFloat(selectedOption.data('vat')) || 0;
    row.find('.rate').val(itemPrice.toFixed(2));
    row.find('.vat').val(itemVat.toFixed(2));
    setItemTotal(row);
    setTotal();
  });

  $(document).on('input change', '.qty, .rate, .discount, .vat', function () {
    const row = $(this).closest('.row');
    // Skip SIM invoice rows (they use days/tax prorating).
    if (row.hasClass('invoice-item-row')) {
      return;
    }
    setItemTotal(row);
    setTotal();
  });

  $('#checkall').on('change', function () {
    var checked = $(this).is(':checked'); // Checkbox state
    // Select all
    if (checked) {
      $('input:checkbox').each(function () {
        $(this).prop('checked', true);
      });
    } else {
      // Deselect All
      $('input:checkbox').each(function () {
        $(this).prop('checked', false);
      });
    }
  });

  $(document).on('click', '#openFilterSidebar, .openFilterSidebar', function (e) {
    e.preventDefault();
    e.stopPropagation();
    $('#filterSidebar').addClass('open');
    $('#filterOverlay').addClass('show');
  });

  $(document).on('click', '#closeSidebar, #filterOverlay', function (e) {
    e.preventDefault();
    $('#filterSidebar').removeClass('open');
    $('#filterOverlay').removeClass('show');
  });

  // Action dropdown functionality
  $(document).on('click', '#addBikeDropdownBtn', function (e) {
    e.preventDefault();
    e.stopPropagation();
    const dropdown = $('#addBikeDropdown');
    dropdown.toggleClass('show');
  });

  // Close dropdown when clicking outside
  $(document).on('click', function (e) {
    if (!$(e.target).closest('.action-dropdown-container').length) {
      $('#addBikeDropdown').removeClass('show');
    }
  });

  // Close filter sidebar when clicking outside (ignore the open button + Select2 menus)
  $(document).on('click', function (e) {
    if ($(e.target).closest(
      '#filterSidebar, #openFilterSidebar, .openFilterSidebar, .select2-container, .select2-dropdown, .select2-results'
    ).length) {
      return;
    }
    $('#filterSidebar').removeClass('open');
    $('#filterOverlay').removeClass('show');
  });

  // Close dropdown when pressing escape
  $(document).on('keydown', function (e) {
    if (e.key === 'Escape') {
      $('#addBikeDropdown').removeClass('show');
      $('#filterSidebar').removeClass('open');
      $('#filterOverlay').removeClass('show');
    }
  });
});

function bodyblock() {
  if (!window.jQuery || !$.fn || !$.fn.block) return;
  $('#bodyloader').block({
    message: '<div class="loading-overlay"><div class="spinner-border text-primary" role="status"></div></div>',
    css: {
      backgroundColor: 'transparent',
      border: '0'
    },
    overlayCSS: {
      backgroundColor: '#fff',
      opacity: 0.8
    }
  });
}
function bodyunblock() {
  if (!window.jQuery || !$.fn || !$.fn.unblock) return;
  $('#bodyloader').unblock();
}

$(document).on('click', '#edit-icon', function (e) {
  e.preventDefault();
  e.stopPropagation();
  const $root = $(this).closest('.user-avatar-section');
  const $panel = $root.length ? $root.find('#photo-upload-form') : $('#photo-upload-form');
  if ($panel.length) {
    $panel.fadeToggle('fast');
  }
});
