@php
$label = $label ?? ($field->resolvedLabel() ?? 'Vehicle condition photos');
$required = (bool) ($required ?? false);
$controlRequired = (bool) ($controlRequired ?? $required);
$colClass = $colClass ?? 'col-md-8';
$groupClass = $groupClass ?? '';
$wrapperId = $wrapperId ?? 'assign-field-condition_images';
$inputId = $inputId ?? 'condition_images';
$cameraInputId = $cameraInputId ?? ($inputId . '_camera');
$scannerInputId = $scannerInputId ?? ($inputId . '_scanner');
$previewId = $previewId ?? ($inputId . '_preview');
$hintId = $hintId ?? ($inputId . '_hint');
$selectedId = $selectedId ?? ($inputId . '_selected');
@endphp
@include('bikes.partials.assign_modal_styles')
<div class="{{ $colClass }} form-group {{ $groupClass }} document-scan-field document-scan-field--dropzone" id="{{ $wrapperId }}" data-assign-field="condition_images" data-condition-images-root="1" data-document-scan-root data-universal-document-upload data-scan-variant="dropzone">
    <label for="{{ $inputId }}">{{ $label }}@if($required)<span class="text-danger">*</span>@endif</label>

    <div class="bike-condition-attach-box">
        <input
            type="file"
            name="condition_images[]"
            id="{{ $inputId }}"
            class="document-scan-file-input document-scan-native-file condition-images-input"
            multiple
            accept="image/*,.pdf,application/pdf,.heic,.heif"
            @if($controlRequired) required data-assign-required="1" @endif>

        <input
            type="file"
            id="{{ $cameraInputId }}"
            class="document-scan-camera-input document-scan-native-file condition-images-camera-input"
            accept="image/*"
            capture="environment"
            tabindex="-1"
            aria-hidden="true">

        <input
            type="file"
            id="{{ $scannerInputId }}"
            class="document-scan-scanner-input document-scan-native-file"
            accept="image/*,application/pdf,.jpg,.jpeg,.png,.tif,.tiff,.pdf"
            multiple
            tabindex="-1"
            aria-hidden="true">

        <div class="document-scan-dropzone-wrap">
            <div class="document-scan-dropzone" role="button" tabindex="0" title="Click to upload" data-dropzone-for="{{ $inputId }}">
                <div class="document-scan-dropzone-placeholder">
                    <i class="fa fa-image document-scan-dropzone-icon"></i>
                    <span class="document-scan-dropzone-text">Click to upload</span>
                </div>
                <img class="document-scan-dropzone-image" alt="Preview" hidden>
                <div class="document-scan-dropzone-pdf" hidden>
                    <i class="fa fa-file-pdf-o"></i>
                    <span>PDF File</span>
                </div>
            </div>

            <div class="document-scan-dropzone-actions">
                <button type="button" class="btn btn-outline-primary btn-sm document-scan-upload-btn w-100" data-file-input="{{ $inputId }}">
                    <i class="ti ti-upload me-1"></i>Upload File
                </button>
                <button type="button" class="btn btn-outline-secondary btn-sm document-scan-camera-btn w-100"
                    data-file-input="{{ $inputId }}"
                    data-camera-input="{{ $cameraInputId }}"
                    data-scanner-input="{{ $scannerInputId }}"
                    data-scan-source="camera">
                    <i class="ti ti-camera me-1"></i>Scan with Camera
                </button>
                <button type="button" class="btn btn-outline-secondary btn-sm document-scan-scanner-btn w-100"
                    data-file-input="{{ $inputId }}"
                    data-camera-input="{{ $cameraInputId }}"
                    data-scanner-input="{{ $scannerInputId }}"
                    data-scan-source="scanner">
                    Document Scanner
                </button>
            </div>
        </div>

        <div class="document-scan-selected small mt-2" id="{{ $selectedId }}" data-selected-for="{{ $inputId }}" data-empty-text="No file selected">
            No file selected
        </div>

        <div class="bike-condition-attach-hint" id="{{ $hintId }}">
            Upload a file or scan with a connected scanner. Multiple pages are combined into one PDF.
        </div>
        <div class="bike-condition-attach-hint">
            One file is stored as uploaded. Multiple images are combined into a single PDF.
        </div>

        <div id="{{ $previewId }}" class="condition-images-preview d-flex flex-wrap gap-2"></div>
    </div>
</div>
<style>
    .condition-images-preview .condition-image-thumb {
        position: relative;
        width: 88px;
        height: 88px;
        border: 1px solid #dee2e6;
        border-radius: 0.375rem;
        overflow: hidden;
        background: #f8f9fa;
        flex: 0 0 auto;
    }
    .condition-images-preview .condition-image-thumb img,
    .condition-images-preview .condition-image-thumb .condition-image-file-icon {
        width: 100%;
        height: 100%;
        object-fit: cover;
        display: block;
    }
    .condition-images-preview .condition-image-file-icon {
        display: flex;
        align-items: center;
        justify-content: center;
        flex-direction: column;
        gap: 0.25rem;
        padding: 0.35rem;
        text-align: center;
        font-size: 0.65rem;
        color: #6c757d;
        word-break: break-all;
        line-height: 1.15;
    }
    .condition-images-preview .condition-image-file-icon i {
        font-size: 1.35rem;
    }
    .condition-images-preview .condition-image-remove {
        position: absolute;
        top: 2px;
        right: 2px;
        width: 22px;
        height: 22px;
        padding: 0;
        border: 0;
        border-radius: 50%;
        background: rgba(220, 53, 69, 0.92);
        color: #fff;
        line-height: 22px;
        font-size: 14px;
        cursor: pointer;
        display: inline-flex;
        align-items: center;
        justify-content: center;
    }
    .condition-images-preview .condition-image-remove:hover {
        background: #b02a37;
    }
</style>
<script>
    (function() {
        var root = document.getElementById(@json($wrapperId));
        if (!root || root.dataset.conditionImagesBound === '1') {
            return;
        }
        root.dataset.conditionImagesBound = '1';

        var input = document.getElementById(@json($inputId));
        var hint = document.getElementById(@json($hintId));
        var selectedLabel = document.getElementById(@json($selectedId));
        var preview = document.getElementById(@json($previewId));
        if (!input || !preview) {
            return;
        }

        var selectedFiles = [];
        var objectUrls = [];
        var syncing = false;

        function revokeObjectUrls() {
            objectUrls.forEach(function(url) {
                try { URL.revokeObjectURL(url); } catch (e) {}
            });
            objectUrls = [];
        }

        function isImageFile(file) {
            if (!file) return false;
            if (file.type && file.type.indexOf('image/') === 0) return true;
            var name = (file.name || '').toLowerCase();
            return /\.(jpe?g|png|gif|webp|bmp|heic|heif)$/.test(name);
        }

        function isPdfFile(file) {
            if (!file) return false;
            return file.type === 'application/pdf' || /\.pdf$/i.test(file.name || '');
        }

        function refreshDropzone() {
            var zone = root.querySelector('[data-dropzone-for="' + input.id + '"]');
            if (!zone) return;
            var placeholder = zone.querySelector('.document-scan-dropzone-placeholder');
            var imageEl = zone.querySelector('.document-scan-dropzone-image');
            var pdfEl = zone.querySelector('.document-scan-dropzone-pdf');
            var file = selectedFiles[0] || null;

            function showPlaceholder() {
                if (placeholder) placeholder.hidden = false;
                if (imageEl) {
                    imageEl.hidden = true;
                    imageEl.removeAttribute('src');
                }
                if (pdfEl) pdfEl.hidden = true;
            }

            if (!file) {
                showPlaceholder();
                return;
            }

            if (isPdfFile(file)) {
                if (placeholder) placeholder.hidden = true;
                if (imageEl) {
                    imageEl.hidden = true;
                    imageEl.removeAttribute('src');
                }
                if (pdfEl) pdfEl.hidden = false;
                return;
            }

            if (isImageFile(file) && !(file.name || '').toLowerCase().match(/\.heic$|\.heif$/)) {
                var url = URL.createObjectURL(file);
                objectUrls.push(url);
                if (placeholder) placeholder.hidden = true;
                if (pdfEl) pdfEl.hidden = true;
                if (imageEl) {
                    imageEl.hidden = false;
                    imageEl.src = url;
                }
                return;
            }

            showPlaceholder();
        }

        function syncInputFiles() {
            var dt = new DataTransfer();
            selectedFiles.forEach(function(file) {
                dt.items.add(file);
            });
            syncing = true;
            input.files = dt.files;
            syncing = false;

            if (input.hasAttribute('data-assign-required')) {
                if (selectedFiles.length > 0) {
                    input.removeAttribute('required');
                } else {
                    input.setAttribute('required', 'required');
                }
            }

            updateHint();
            renderPreview();
            refreshDropzone();
        }

        function updateHint() {
            var n = selectedFiles.length;
            if (selectedLabel) {
                if (n > 1) {
                    selectedLabel.textContent = n + ' files selected';
                    selectedLabel.classList.add('is-set');
                } else if (n === 1) {
                    selectedLabel.textContent = selectedFiles[0].name || '1 file selected';
                    selectedLabel.classList.add('is-set');
                } else {
                    selectedLabel.textContent = 'No file selected';
                    selectedLabel.classList.remove('is-set');
                }
            }
            if (!hint) return;
            if (n > 1) {
                hint.textContent = n + ' files selected — images will be saved as one PDF.';
            } else if (n === 1) {
                hint.textContent = '1 file selected — it will be stored as-is.';
            } else {
                hint.textContent = 'Upload a file or scan with a connected scanner. Multiple pages are combined into one PDF.';
            }
        }

        function renderPreview() {
            revokeObjectUrls();
            preview.innerHTML = '';

            selectedFiles.forEach(function(file, index) {
                var thumb = document.createElement('div');
                thumb.className = 'condition-image-thumb';
                thumb.title = file.name || ('File ' + (index + 1));

                if (isImageFile(file) && !(file.name || '').toLowerCase().match(/\.heic$|\.heif$/)) {
                    var url = URL.createObjectURL(file);
                    objectUrls.push(url);
                    var img = document.createElement('img');
                    img.src = url;
                    img.alt = file.name || 'Selected image';
                    thumb.appendChild(img);
                } else {
                    var iconWrap = document.createElement('div');
                    iconWrap.className = 'condition-image-file-icon';
                    var icon = document.createElement('i');
                    icon.className = isPdfFile(file) ? 'ti ti-file-type-pdf' : 'ti ti-file';
                    iconWrap.appendChild(icon);
                    var nameSpan = document.createElement('span');
                    nameSpan.textContent = file.name || ('File ' + (index + 1));
                    iconWrap.appendChild(nameSpan);
                    thumb.appendChild(iconWrap);
                }

                var removeBtn = document.createElement('button');
                removeBtn.type = 'button';
                removeBtn.className = 'condition-image-remove';
                removeBtn.setAttribute('aria-label', 'Remove ' + (file.name || 'file'));
                removeBtn.innerHTML = '&times;';
                removeBtn.addEventListener('click', function(e) {
                    e.preventDefault();
                    e.stopPropagation();
                    selectedFiles.splice(index, 1);
                    syncInputFiles();
                });
                thumb.appendChild(removeBtn);
                preview.appendChild(thumb);
            });
        }

        function appendFiles(fileList) {
            if (!fileList || !fileList.length) return;
            var picked = Array.prototype.slice.call(fileList);
            var pickedPdf = picked.some(isPdfFile);
            var selectedPdf = selectedFiles.some(isPdfFile);

            if (pickedPdf) {
                if (picked.length === 1 && isPdfFile(picked[0])) {
                    selectedFiles = [picked[0]];
                } else {
                    if (hint) {
                        hint.textContent = 'Upload either one file, or multiple images (not PDFs) to combine into a PDF.';
                    }
                    syncInputFiles();
                    return;
                }
            } else if (selectedPdf) {
                selectedFiles = [];
                picked.forEach(function(file) {
                    selectedFiles.push(file);
                });
            } else {
                picked.forEach(function(file) {
                    selectedFiles.push(file);
                });
            }

            if (selectedFiles.length > 20) {
                selectedFiles = selectedFiles.slice(0, 20);
                if (hint) {
                    hint.textContent = 'Maximum 20 files allowed. Extra files were not added.';
                }
            }
            syncInputFiles();
        }

        input.addEventListener('change', function() {
            if (syncing) return;
            var picked = this.files ? Array.prototype.slice.call(this.files) : [];
            this.value = '';
            appendFiles(picked);
        });

        var form = root.closest('form');
        if (form) {
            form.addEventListener('reset', function() {
                selectedFiles = [];
                syncInputFiles();
            });
        }
    })();
</script>
