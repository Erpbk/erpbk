@extends('loans.workspace')
@php
  $activeTab = 'documents';
  $pageTitle = 'Documents';
  $canEdit = user_can('loan_edit') || auth()->user()->can('loans_edit');
  $fileExtOf = function ($f) {
    return strtolower(pathinfo((string) ($f->file_name ?? $f->file_type ?? ''), PATHINFO_EXTENSION) ?: (string) ($f->file_type ?? ''));
  };
  $pdfCount = collect($files)->filter(fn ($f) => $fileExtOf($f) === 'pdf')->count();
  $imgCount = collect($files)->filter(fn ($f) => in_array($fileExtOf($f), ['jpg', 'jpeg', 'png'], true))->count();
@endphp

@section('loan_content')
<div class="lm-cards">
  <div class="lm-card c-blue"><div class="l"><i class="ti ti-folder"></i>Total Documents</div><div class="v">{{ count($files) }}</div></div>
  <div class="lm-card c-purple"><div class="l"><i class="ti ti-file"></i>PDF Files</div><div class="v">{{ $pdfCount }}</div></div>
  <div class="lm-card c-green"><div class="l"><i class="ti ti-photo"></i>Images</div><div class="v">{{ $imgCount }}</div></div>
  <div class="lm-card c-amber"><div class="l"><i class="ti ti-calendar"></i>Last Uploaded</div><div class="v" style="font-size:14px">{{ count($files) ? \Carbon\Carbon::parse($files[0]->created_at)->format('d M Y') : '—' }}</div></div>
</div>

<div class="card loan-mcard mb-3">
  <div class="loan-mhdr">
    <div class="loan-hic"><i class="ti ti-files"></i></div>
    <div class="loan-htt">
      <b>Documents</b>
      <span>Loan files</span>
    </div>
    @if($canEdit)
    <div class="loan-mhdr-actions">
      <a class="loan-btn show-modal"
         href="javascript:void(0);"
         data-action="{{ route('files.create', ['type_id' => $loan->id, 'type' => 'loan']) }}"
         data-size="md"
         data-title="Upload File">
        <i class="ti ti-upload"></i> Upload File
      </a>
    </div>
    @endif
  </div>
  <div class="loan-mbody p-0">
    <div class="rl-tbox" id="tbox">
      <table class="table">
        <thead>
          <tr id="rlHead">
            <th class="sorting" tabindex="0">#<span class="ar">⇅</span></th>
            <th class="sorting" tabindex="0">Document<span class="ar">⇅</span></th>
            <th class="sorting" tabindex="0">Type<span class="ar">⇅</span></th>
            <th class="sorting" tabindex="0">Uploaded<span class="ar">⇅</span></th>
            <th class="nosort" tabindex="0">Actions</th>
          </tr>
        </thead>
        <tbody id="rlBody">
          @forelse($files as $i => $file)
          @php
            $displayName = $file->name ?: ($file->file_name ?? 'Document');
            $ext = strtoupper($fileExtOf($file) ?: 'FILE');
            $url = storage_url(trim(($file->type ?? 'loan').'/'.($file->type_id ?? $loan->id).'/'.($file->file_name ?? ''), '/'));
          @endphp
          <tr class="text-center" data-file-id="{{ $file->id }}">
            <td>{{ $i + 1 }}</td>
            <td class="name text-start">
              <span class="nd-fn-name" data-name="{{ $displayName }}">{{ $displayName }}</span>
            </td>
            <td><span class="nd-ty">{{ $ext }}</span></td>
            <td>{{ \Carbon\Carbon::parse($file->created_at)->format('d M Y') }}</td>
            <td>
              <div class="nd-ac">
                <a href="{{ $url }}" target="_blank" title="View"><i class="ti ti-eye"></i></a>
                <a href="{{ $url }}" download title="Download"><i class="ti ti-download"></i></a>
                @if($canEdit)
                <button type="button" class="rename-doc" title="Rename" data-id="{{ $file->id }}" data-name="{{ $displayName }}"><i class="ti ti-pencil"></i></button>
                <button type="button" class="del del-doc" title="Delete" data-id="{{ $file->id }}" data-url="{{ route('files.destroy', $file->id) }}"><i class="ti ti-trash"></i></button>
                @endif
              </div>
            </td>
          </tr>
          @empty
          <tr><td colspan="5" class="rl-empty text-center">No documents uploaded yet.</td></tr>
          @endforelse
        </tbody>
      </table>
    </div>
  </div>
</div>
@endsection

@section('loan_page_script')
<script>
(function () {
  document.querySelectorAll('.rename-doc').forEach(btn => {
    btn.addEventListener('click', function () {
      const name = prompt('Rename document', this.dataset.name);
      if (!name || name === this.dataset.name) return;
      const fd = new FormData();
      fd.append('_token', '{{ csrf_token() }}');
      fd.append('file_name', name);
      const url = @json(route('loans.renameFile', ['id' => $loan->id, 'fileId' => 0])).replace(/\/0\/rename$/, '/' + this.dataset.id + '/rename');
      fetch(url, {
        method: 'POST', body: fd,
        headers: { 'Accept': 'application/json', 'X-Requested-With': 'XMLHttpRequest' }
      }).then(r => r.json()).then(function (data) {
        if (data.success) location.reload();
        else Swal.fire({ icon: 'error', title: data.message || 'Rename failed' });
      });
    });
  });

  document.querySelectorAll('.del-doc').forEach(btn => {
    btn.addEventListener('click', function () {
      if (this.dataset.confirm !== '1') {
        this.dataset.confirm = '1';
        this.classList.add('cf');
        this.title = 'Click again to confirm';
        return;
      }
      const fd = new FormData();
      fd.append('_token', '{{ csrf_token() }}');
      fd.append('_method', 'DELETE');
      fetch(this.dataset.url, {
        method: 'POST', body: fd,
        headers: { 'Accept': 'application/json', 'X-Requested-With': 'XMLHttpRequest' }
      }).then(() => location.reload());
    });
  });
})();
</script>
@endsection
