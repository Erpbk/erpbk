{{--
  Shared AJAX submit handler for rider/live activity import forms.
  @param string $formId
  @param string $errorsRoute
  @param bool $reloadOnSuccess  when true, reload/redirect after success (standalone pages)
  @param bool $confirmWrongRows when true, confirm before import if preview marked wrong rows
  @param string|null $previewPrefix used with confirmWrongRows to read validation state
  @param string|null $successRedirect optional URL after successful import
--}}
@php
  $formId = $formId ?? 'rider-activities-import-form';
  $errorsRoute = $errorsRoute ?? '';
  $reloadOnSuccess = $reloadOnSuccess ?? true;
  $confirmWrongRows = $confirmWrongRows ?? false;
  $previewPrefix = $previewPrefix ?? null;
  $successRedirect = $successRedirect ?? null;
@endphp
<script src="https://cdn.jsdelivr.net/npm/sweetalert2@11"></script>
<script>
(function() {
  const form = document.getElementById(@json($formId));
  if (!form || form.dataset.ajaxBound === '1') {
    return;
  }
  form.dataset.ajaxBound = '1';

  const errorsRoute = @json($errorsRoute);
  const reloadOnSuccess = @json((bool) $reloadOnSuccess);
  const confirmWrongRows = @json((bool) $confirmWrongRows);
  const previewPrefix = @json($previewPrefix);
  const successRedirect = @json($successRedirect);

  const escapeHtml = (value) => {
    if (value === null || value === undefined) return '';
    return String(value)
      .replace(/&/g, '&amp;')
      .replace(/</g, '&lt;')
      .replace(/>/g, '&gt;')
      .replace(/"/g, '&quot;')
      .replace(/'/g, '&#039;');
  };

  const csrfToken = document.querySelector('meta[name="csrf-token"]')?.getAttribute('content')
    || form.querySelector('input[name="_token"]')?.value
    || '';

  const showError = (message, summary) => {
    const parts = String(message || 'Import failed.').split(' | ').filter(Boolean);
    const summaryErrors = Array.isArray(summary?.errors) ? summary.errors : [];

    if (summaryErrors.length) {
      let html = '<div style="text-align:left"><div class="alert alert-danger" style="max-height:360px;overflow:auto;margin-bottom:0">';
      html += '<ul style="margin:0;padding-left:18px">';
      summaryErrors.slice(0, 40).forEach((err) => {
        html += '<li style="margin-bottom:6px"><strong>Row ' + escapeHtml(err.row ?? 'N/A') + '</strong>: '
          + escapeHtml(err.error_type ?? 'Error') + ' — ' + escapeHtml(err.message ?? '')
          + (err.rider_id ? ' (' + escapeHtml(err.rider_id) + ')' : '')
          + '</li>';
      });
      if (summaryErrors.length > 40) {
        html += '<li>…and ' + (summaryErrors.length - 40) + ' more</li>';
      }
      html += '</ul></div></div>';

      Swal.fire({
        icon: 'error',
        title: 'Import Failed',
        html,
        width: '720px',
        showCancelButton: !!errorsRoute,
        confirmButtonText: errorsRoute ? 'View Error Report' : 'OK',
        cancelButtonText: 'Close',
        confirmButtonColor: '#dc3545'
      }).then((result) => {
        if (result.isConfirmed && errorsRoute) {
          window.open(errorsRoute, '_blank');
        }
      });
      return;
    }

    if (parts.length > 1) {
      Swal.fire({
        icon: 'error',
        title: 'Import Failed',
        html: '<ul style="text-align:left;margin:0;padding-left:20px;max-height:360px;overflow:auto">'
          + parts.map((p) => '<li style="margin-bottom:6px">' + escapeHtml(p) + '</li>').join('')
          + '</ul>',
        width: '700px',
        confirmButtonColor: '#dc3545'
      });
      return;
    }

    Swal.fire({
      icon: 'error',
      title: 'Import Failed',
      text: message || 'Import failed.',
      confirmButtonColor: '#dc3545'
    });
  };

  const runImport = () => {
    const submitBtn = form.querySelector('button[type="submit"]');
    if (submitBtn) {
      submitBtn.disabled = true;
    }

    Swal.fire({
      title: 'Importing…',
      html: 'Please wait while we process your file using this project’s import settings.'
        + '<div style="height:10px;background:#e2e8f0;border-radius:10px;overflow:hidden;margin:14px 0 6px"><div id="ira-import-prog" style="height:100%;width:18%;background:linear-gradient(90deg,#1d4ed8,#3b82f6);transition:width .2s"></div></div>'
        + '<div id="ira-import-prog-t" style="font-size:12px;color:#64748b">Working…</div>',
      allowOutsideClick: false,
      allowEscapeKey: false,
      showConfirmButton: false,
      didOpen: () => {
        let w = 18;
        const bar = document.getElementById('ira-import-prog');
        const label = document.getElementById('ira-import-prog-t');
        const timer = setInterval(() => {
          w = Math.min(92, w + Math.max(1, Math.round((92 - w) / 8)));
          if (bar) bar.style.width = w + '%';
          if (label) label.textContent = w + '%';
        }, 180);
        Swal.getPopup().dataset.progTimer = String(timer);
      },
      willClose: () => {
        const timer = Swal.getPopup()?.dataset.progTimer;
        if (timer) clearInterval(Number(timer));
      }
    });

    const formData = new FormData(form);

    fetch(form.action, {
      method: 'POST',
      body: formData,
      headers: {
        'X-Requested-With': 'XMLHttpRequest',
        'Accept': 'application/json',
        ...(csrfToken ? { 'X-CSRF-TOKEN': csrfToken } : {})
      },
      credentials: 'same-origin'
    })
      .then(async (response) => {
        let data = {};
        try {
          data = await response.json();
        } catch (e) {
          data = {};
        }

        if (!response.ok || data.success === false) {
          let message = data.message || 'Import failed.';
          if (!data.message && data.errors) {
            message = Object.values(data.errors).flat().filter(Boolean).join(' | ') || message;
          }
          throw { message, summary: data.summary || null };
        }

        return data;
      })
      .then((data) => {
        const summary = data.summary || {};
        const imported = summary.imported ?? summary.success ?? summary.success_count ?? null;
        const skipped = summary.skipped ?? summary.failed_count ?? summary.error_count ?? null;
        const total = summary.total ?? summary.rows_in_file
          ?? ((imported !== null || skipped !== null) ? (Number(imported || 0) + Number(skipped || 0)) : null);
        const text = data.message || 'Import completed successfully.';
        const goUrl = successRedirect || data.redirect || null;

        let html = '<p style="margin:0 0 10px">' + escapeHtml(text) + '</p>';
        if (total !== null || imported !== null || skipped !== null) {
          html = '<div style="display:flex;gap:8px;margin-top:4px">'
            + '<div style="flex:1;border-radius:12px;padding:10px;text-align:center;font-weight:700;font-size:11px;text-transform:uppercase;background:#eff6ff;color:#1e40af"><b style="display:block;font-size:22px">' + escapeHtml(total ?? '—') + '</b>Rows in file</div>'
            + '<div style="flex:1;border-radius:12px;padding:10px;text-align:center;font-weight:700;font-size:11px;text-transform:uppercase;background:#dcfce7;color:#166534"><b style="display:block;font-size:22px">' + escapeHtml(imported ?? '—') + '</b>Imported</div>'
            + '<div style="flex:1;border-radius:12px;padding:10px;text-align:center;font-weight:700;font-size:11px;text-transform:uppercase;background:#fee2e2;color:#b91c1c"><b style="display:block;font-size:22px">' + escapeHtml(skipped ?? '—') + '</b>Skipped</div>'
            + '</div>'
            + (Number(skipped) > 0 ? '<p style="margin:10px 0 0;color:#64748b;font-size:13px">Skipped rows are listed in <b>Last Import Errors</b>.</p>' : '');
        }

        Swal.fire({
          icon: 'success',
          title: 'Import finished',
          html,
          width: 560,
          showCancelButton: !!(errorsRoute && Number(skipped) > 0),
          confirmButtonText: goUrl ? 'Go to Rider Activities' : 'OK',
          cancelButtonText: 'View errors',
          confirmButtonColor: '#2563eb',
          cancelButtonColor: '#b45309'
        }).then((result) => {
          if (result.dismiss === Swal.DismissReason.cancel && errorsRoute) {
            window.open(errorsRoute, '_blank');
            return;
          }
          if (!reloadOnSuccess) {
            return;
          }
          if (goUrl) {
            window.location.href = goUrl;
          } else {
            window.location.reload();
          }
        });
      })
      .catch((error) => {
        showError(error?.message || 'Import failed.', error?.summary || null);
      })
      .finally(() => {
        if (submitBtn) {
          submitBtn.disabled = false;
        }
      });
  };

  form.addEventListener('submit', function(event) {
    event.preventDefault();
    event.stopImmediatePropagation();

    const fileInput = form.querySelector('input[type="file"]');
    if (!fileInput || !fileInput.files || !fileInput.files.length) {
      Swal.fire({
        icon: 'warning',
        title: 'File required',
        text: 'Please select a file to upload.'
      });
      return;
    }

    const validation = (previewPrefix && window['__iraValidation_' + previewPrefix])
      || window.__iraPreviewValidation
      || null;

    if (confirmWrongRows && validation && Number(validation.bad) > 0) {
      Swal.fire({
        icon: 'warning',
        title: 'Some rows are wrong',
        html: '<p style="margin:0;text-align:left"><b>' + validation.bad + '</b> of ' + validation.total
          + ' rows have problems (shown in red). They will be <b>skipped</b> and listed in Last Import Errors. Import the other <b>'
          + validation.ok + '</b> rows?</p>',
        showCancelButton: true,
        confirmButtonText: 'Import ' + validation.ok + ' rows',
        cancelButtonText: 'Go back and fix',
        confirmButtonColor: '#2563eb',
        cancelButtonColor: '#b45309'
      }).then((result) => {
        if (result.isConfirmed) {
          runImport();
        }
      });
      return;
    }

    runImport();
  }, true);
})();
</script>
