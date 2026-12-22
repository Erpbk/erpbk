@once
<style>
  #modalTop.ri-inv-modal {
    overflow: auto;
  }
  #modalTop.ri-inv-modal .modal-dialog {
    max-width: 560px;
    max-height: none;
    margin-top: 12px;
    margin-bottom: 12px;
    overflow: visible;
  }
  #modalTop.ri-inv-modal .modal-dialog.modal-xl { max-width: 920px; }
  #modalTop.ri-inv-modal .modal-content {
    border: 0;
    border-radius: 16px;
    overflow: visible;
    max-height: none;
    box-shadow: 0 18px 48px rgba(15, 40, 100, 0.28);
  }
  #modalTop.ri-inv-modal .modal-body,
  #modalTop.ri-inv-modal #modalTopbody {
    padding: 18px 18px 16px;
    background: #F5F8FE;
    min-height: 0 !important;
    overflow: visible !important;
    max-height: none !important;
  }
  #modalTop.ri-inv-modal .select2-container .select2-results__options,
  #modalTop.ri-inv-modal .select2-dropdown .select2-results__options {
    max-height: 340px;
  }
  #modalTop.ri-inv-modal .modal-footer { display: none !important; }
  #modalTop.ri-inv-modal .ri-inv-form { color: #1E293B; }
  #modalTop.ri-inv-modal .ri-inv-meta {
    display: grid;
    grid-template-columns: repeat(3, minmax(0, 1fr));
    gap: 8px;
    margin-bottom: 14px;
  }
  #modalTop.ri-inv-modal .ri-inv-meta.is-2 { grid-template-columns: repeat(2, minmax(0, 1fr)); }
  #modalTop.ri-inv-modal .ri-inv-chip {
    background: #fff;
    border: 1px solid #D5DEEC;
    border-radius: 10px;
    padding: 8px 10px;
    min-width: 0;
  }
  #modalTop.ri-inv-modal .ri-inv-chip span {
    display: block;
    font-size: 10px;
    font-weight: 700;
    letter-spacing: .04em;
    text-transform: uppercase;
    color: #64748B;
  }
  #modalTop.ri-inv-modal .ri-inv-chip b {
    display: block;
    margin-top: 2px;
    font-size: 13px;
    font-weight: 700;
    color: #1E3A8A;
    white-space: nowrap;
    overflow: hidden;
    text-overflow: ellipsis;
  }
  #modalTop.ri-inv-modal .ri-inv-note {
    margin: 0 0 14px;
    padding: 10px 12px;
    border-radius: 10px;
    border: 1px solid #F6D58A;
    background: #FFFBEB;
    color: #92400E;
    font-size: 13px;
    line-height: 1.4;
  }
  #modalTop.ri-inv-modal .ri-inv-note.is-info {
    border-color: #BFDBFE;
    background: #EFF6FF;
    color: #1E3A8A;
  }
  #modalTop.ri-inv-modal .form-group,
  #modalTop.ri-inv-modal .mb-3 { margin-bottom: 12px !important; }
  #modalTop.ri-inv-modal label,
  #modalTop.ri-inv-modal .ri-inv-label {
    display: block;
    margin-bottom: 5px;
    font-size: 12px;
    font-weight: 700;
    color: #1E3A8A;
  }
  #modalTop.ri-inv-modal label.required::after,
  #modalTop.ri-inv-modal .required::after { content: " *"; color: #DC2626; }
  #modalTop.ri-inv-modal .form-control,
  #modalTop.ri-inv-modal .form-select,
  #modalTop.ri-inv-modal .select2-container--default .select2-selection--single {
    min-height: 38px;
    border: 1px solid #C5D0E6 !important;
    border-radius: 9px !important;
    background: #fff !important;
    color: #1E293B;
    box-shadow: none !important;
    font-size: 13px;
  }
  #modalTop.ri-inv-modal .form-control:focus,
  #modalTop.ri-inv-modal .form-select:focus {
    border-color: #2F5FCF !important;
    box-shadow: 0 0 0 3px rgba(191, 219, 254, 0.55) !important;
  }
  #modalTop.ri-inv-modal textarea.form-control { min-height: 84px; }
  #modalTop.ri-inv-modal .ri-inv-section {
    margin: 4px 0 10px;
    padding: 8px 12px;
    border-radius: 10px 10px 0 0;
    background: linear-gradient(100deg, #1E4B8E 0%, #2F5FCF 55%, #4A84E8 100%);
    color: #fff;
    font-size: 13px;
    font-weight: 700;
  }
  #modalTop.ri-inv-modal .ri-inv-items {
    background: #fff;
    border: 1px solid #D5DEEC;
    border-top: 0;
    border-radius: 0 0 10px 10px;
    padding: 10px;
    margin-bottom: 10px;
    overflow-x: auto;
  }
  #modalTop.ri-inv-modal .ri-inv-items > .row,
  #modalTop.ri-inv-modal .assign-item-row {
    display: grid;
    grid-template-columns: minmax(160px, 2.2fr) 72px 96px 110px 32px;
    gap: 8px;
    align-items: end;
    margin-left: 0;
    margin-right: 0;
  }
  #modalTop.ri-inv-modal .ri-inv-items .row > [class*="col-"] {
    width: auto;
    max-width: none;
    flex: none;
    padding-left: 0;
    padding-right: 0;
  }
  #modalTop.ri-inv-modal .ri-inv-actions {
    display: flex;
    justify-content: flex-end;
    gap: 8px;
    margin-top: 6px;
  }
  #modalTop.ri-inv-modal .ri-inv-btn {
    display: inline-flex;
    align-items: center;
    justify-content: center;
    min-height: 36px;
    padding: 0 14px;
    border-radius: 9px;
    border: 1px solid #2F5FCF;
    background: linear-gradient(180deg, #3B74E0 0%, #2F5FCF 100%);
    color: #fff !important;
    font: 700 13px Inter, system-ui, sans-serif;
    box-shadow: 0 4px 12px rgba(47, 95, 207, 0.22);
    cursor: pointer;
  }
  #modalTop.ri-inv-modal .ri-inv-btn.is-warn {
    border-color: #D97706;
    background: linear-gradient(180deg, #F59E0B 0%, #D97706 100%);
    box-shadow: 0 4px 12px rgba(217, 119, 6, 0.22);
  }
  #modalTop.ri-inv-modal .ri-inv-btn.is-danger {
    border-color: #DC2626;
    background: linear-gradient(180deg, #EF4444 0%, #DC2626 100%);
    box-shadow: 0 4px 12px rgba(220, 38, 38, 0.22);
  }
  #modalTop.ri-inv-modal .ri-inv-btn.is-ghost {
    border-color: #93C5FD;
    background: #fff;
    color: #2563EB !important;
    box-shadow: none;
  }
  #modalTop.ri-inv-modal .btn-remove-row { color: #DC2626; }
  @media (max-width: 640px) {
    #modalTop.ri-inv-modal .ri-inv-meta,
    #modalTop.ri-inv-modal .ri-inv-meta.is-2 { grid-template-columns: 1fr; }
  }
</style>
<script>
(function () {
  function applyInventoryModal(root) {
    var form = root && root.querySelector ? root.querySelector('.ri-inv-form') : null;
    if (!form) return;
    var modal = document.getElementById('modalTop');
    if (!modal) return;
    modal.classList.add('ri-inv-modal');
    var header = modal.querySelector('.modal-header');
    var title = document.getElementById('modalTopTitle');
    var sub = form.getAttribute('data-ri-modal-sub') || '';
    if (title && sub && !title.querySelector('.nb-wave-modal-sub')) {
      var label = title.textContent.trim();
      title.innerHTML = '<span class="nb-wave-modal-title"></span><span class="nb-wave-modal-sub d-block"></span>';
      title.querySelector('.nb-wave-modal-title').textContent = label;
      title.querySelector('.nb-wave-modal-sub').textContent = sub;
    }
    if (header) {
      if (window.NbWaveBanner && typeof window.NbWaveBanner.applyModal === 'function') {
        window.NbWaveBanner.applyModal(header, { plus: true });
      } else {
        header.classList.add('nb-wave-modal', 'nb-wave-modal--plus');
      }
    }
  }

  function resetInventoryModal() {
    var modal = document.getElementById('modalTop');
    if (!modal || !modal.classList.contains('ri-inv-modal')) return;
    modal.classList.remove('ri-inv-modal');
    var header = modal.querySelector('.modal-header');
    if (header) {
      header.classList.remove('nb-wave-banner', 'nb-wave-banner--sm', 'nb-wave-modal', 'nb-wave-modal--plus');
      header.querySelectorAll('.nb-wave-banner__layer').forEach(function (el) { el.remove(); });
    }
  }

  if (!window.__riInvModalBound) {
    window.__riInvModalBound = true;
    document.addEventListener('hidden.bs.modal', function (e) {
      if (e.target && e.target.id === 'modalTop') resetInventoryModal();
    });
  }

  applyInventoryModal(document.getElementById('modalTopbody') || document);
})();
</script>
@endonce
