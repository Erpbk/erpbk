@if(empty($isPdf))
<script>
    (function() {
        /**
         * Browser print: keep screen-readable sizes and let long invoices
         * flow onto additional pages (no shrink-to-fit / CSS scale).
         */
        window.printModalContent = function printModalContent() {
            if (window.__invoicePrinting) return;
            window.__invoicePrinting = true;

            var source = document.querySelector('#rightSideModalBody .invoice-box') ||
                document.querySelector('.invoice-box');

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
            box.querySelectorAll('.controls, .no-print, script').forEach(function(el) {
                if (el.parentNode) el.parentNode.removeChild(el);
            });

            box.classList.remove(
                'invoice-print-dense',
                'invoice-print-ultra',
                'invoice-print-tall',
                'invoice-print-fill'
            );

            var fitWrap = document.createElement('div');
            fitWrap.className = 'invoice-print-fit';
            fitWrap.appendChild(box);
            printRoot.appendChild(fitWrap);
            document.body.classList.add('printing-invoice');

            var runPrint = function() {
                printRoot.style.cssText = '';
                fitWrap.style.cssText = '';

                box.style.cssText = '';
                box.style.setProperty('width', '100%', 'important');
                box.style.setProperty('max-width', '100%', 'important');
                box.style.setProperty('height', 'auto', 'important');
                box.style.setProperty('min-height', '0', 'important');
                box.style.setProperty('margin', '0', 'important');
                box.style.setProperty('box-shadow', 'none', 'important');
                box.style.setProperty('transform', 'none', 'important');
                box.style.setProperty('box-sizing', 'border-box', 'important');
                box.style.setProperty('overflow', 'visible', 'important');

                box.querySelectorAll('.tbl-wrap, .parties, .desc, table, .sheet').forEach(function(el) {
                    el.style.setProperty('width', '100%', 'important');
                    el.style.setProperty('max-width', '100%', 'important');
                    el.style.setProperty('box-sizing', 'border-box', 'important');
                    el.style.setProperty('overflow', 'visible', 'important');
                });

                box.querySelectorAll('table.items-table').forEach(function(table) {
                    table.style.setProperty('table-layout', 'fixed', 'important');
                });

                var sheet = box.querySelector('.sheet');
                if (sheet) {
                    sheet.style.setProperty('display', 'block', 'important');
                    sheet.style.setProperty('width', '100%', 'important');
                    sheet.style.setProperty('max-width', '100%', 'important');
                    sheet.style.setProperty('box-sizing', 'border-box', 'important');
                    sheet.style.setProperty('height', 'auto', 'important');
                    sheet.style.setProperty('min-height', '0', 'important');
                    sheet.style.setProperty('padding', '2px 0', 'important');

                    var signs = sheet.querySelector('.ri-ss-signs');
                    var notes = sheet.querySelector('.inv-footnotes');

                    // Normalize signature cells: stamp → line → label
                    if (signs) {
                        signs.querySelectorAll('.cell').forEach(function(cell) {
                            cell.style.setProperty('padding-top', '0', 'important');
                            cell.style.setProperty('border-top', '0', 'important');
                            if (!cell.querySelector('.ri-ss-line')) {
                                var labelText = (cell.textContent || '').trim();
                                cell.innerHTML = '';
                                var stamp = document.createElement('span');
                                stamp.className = 'ri-ss-stamp';
                                stamp.setAttribute('aria-hidden', 'true');
                                stamp.style.cssText = 'display:block;height:40px;width:100%;';
                                var line = document.createElement('span');
                                line.className = 'ri-ss-line';
                                line.setAttribute('aria-hidden', 'true');
                                line.style.cssText = 'display:block;width:100%;border-top:1px solid #94a3b8;margin:0 0 4px;height:0;';
                                var lab = document.createElement('span');
                                lab.className = 'ri-ss-label';
                                lab.textContent = labelText;
                                lab.style.cssText = 'display:block;line-height:1.25;';
                                cell.appendChild(stamp);
                                cell.appendChild(line);
                                cell.appendChild(lab);
                            } else {
                                var st = cell.querySelector('.ri-ss-stamp');
                                if (st) st.style.cssText = 'display:block;height:40px;width:100%;';
                                var ln = cell.querySelector('.ri-ss-line');
                                if (ln) ln.style.cssText = 'display:block;width:100%;border-top:1px solid #94a3b8;margin:0 0 4px;height:0;';
                            }
                        });
                    }

                    var foot = sheet.querySelector('.invoice-print-foot');
                    if (signs && !foot) {
                        foot = document.createElement('div');
                        foot.className = 'invoice-print-foot';
                        foot.style.cssText = 'width:100%;display:block;';
                        sheet.insertBefore(foot, signs);
                        foot.appendChild(signs);
                        if (notes) foot.appendChild(notes);
                    }
                }

                box.querySelectorAll('.invoice-print-spacer').forEach(function(el) {
                    if (el.parentNode) el.parentNode.removeChild(el);
                });

                window.print();
            };

            var cleanup = function() {
                document.body.classList.remove('printing-invoice');
                window.__invoicePrinting = false;
                if (printRoot) {
                    printRoot.innerHTML = '';
                    printRoot.removeAttribute('style');
                }
                window.removeEventListener('afterprint', cleanup);
            };

            window.addEventListener('afterprint', cleanup);
            setTimeout(cleanup, 12000);
            setTimeout(runPrint, 300);
        };

        function bindPrintButtons(root) {
            (root || document).querySelectorAll('.js-print-modal-content').forEach(function(btn) {
                if (btn.getAttribute('data-print-bound') === '1') return;
                btn.setAttribute('data-print-bound', '1');
                btn.addEventListener('click', function(e) {
                    e.preventDefault();
                    e.stopPropagation();
                    if (typeof window.printModalContent === 'function') {
                        window.printModalContent();
                    } else {
                        window.print();
                    }
                });
            });
        }

        bindPrintButtons(document);
        if (window.jQuery) {
            $(document).on('shown.bs.modal', '#rightSideModal, #modalTop', function() {
                bindPrintButtons(this);
            });
        }
    })();
</script>
@endif
