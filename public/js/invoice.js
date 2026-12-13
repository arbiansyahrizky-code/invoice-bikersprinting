/**
 * Renderer Invoice A4 Potret (mendukung multi-halaman otomatis) + Ekspor PDF/PNG via html2canvas & jsPDF.
 */
window.BPInvoiceRenderer = (function () {
    const PAGE_W = 794;
    const PAGE_H = 1123;
    const FIRST_PAGE_SINGLE_MAX_ROWS = 11;
    const FIRST_PAGE_MULTI_MAX_ROWS = 16;
    const NEXT_PAGE_MAX_ROWS = 18;
    const LAST_PAGE_MAX_ROWS = 12;
    const MIN_TABLE_ROWS = 5;

    function defaultLogoSvg() {
        return `<svg viewBox="0 0 80 80" xmlns="http://www.w3.org/2000/svg" class="inv-brand-logo">
            <rect width="80" height="80" rx="14" fill="#0B1426"/>
            <rect x="4" y="4" width="72" height="72" rx="11" fill="none" stroke="#637AA6" stroke-width="2.5"/>
            <text x="40" y="50" text-anchor="middle" fill="#ffffff" font-family="Plus Jakarta Sans, Arial, sans-serif" font-weight="800" font-size="30">BP</text>
        </svg>`;
    }

    function defaultWatermarkSvg() {
        return `<svg viewBox="0 0 220 220" xmlns="http://www.w3.org/2000/svg">
            <circle cx="110" cy="110" r="98" fill="none" stroke="#0B1426" stroke-width="10"/>
            <circle cx="110" cy="110" r="82" fill="none" stroke="#2F4068" stroke-width="3"/>
            <text x="110" y="118" text-anchor="middle" fill="#0B1426" font-family="Plus Jakarta Sans, Arial, sans-serif" font-weight="800" font-size="58">BP</text>
            <text x="110" y="152" text-anchor="middle" fill="#0B1426" font-family="Plus Jakarta Sans, Arial, sans-serif" font-weight="700" font-size="15" letter-spacing="2">BIKERS PRINTING</text>
        </svg>`;
    }

    function defaultStampSvg(businessName) {
        const label = BPApp.escapeHtml((businessName || 'BIKERS PRINTING.').toUpperCase());
        return `<svg viewBox="0 0 120 120" xmlns="http://www.w3.org/2000/svg">
            <circle cx="60" cy="60" r="54" fill="none" stroke="#1d4ed8" stroke-width="3.5"/>
            <circle cx="60" cy="60" r="46" fill="none" stroke="#1d4ed8" stroke-width="1.2" stroke-dasharray="3 2"/>
            <rect x="8" y="47" width="104" height="26" rx="4" fill="#ffffff" fill-opacity="0.7" stroke="#1d4ed8" stroke-width="2"/>
            <text x="60" y="64" text-anchor="middle" fill="#1d4ed8" font-family="Arial, sans-serif" font-weight="800" font-size="10.5">${label.slice(0, 16)}</text>
            <text x="60" y="33" text-anchor="middle" fill="#1d4ed8" font-family="Arial, sans-serif" font-weight="700" font-size="8.5" letter-spacing="1.2">OFFICIAL</text>
            <text x="60" y="93" text-anchor="middle" fill="#1d4ed8" font-family="Arial, sans-serif" font-weight="700" font-size="8.5" letter-spacing="1">KOTA MALANG</text>
        </svg>`;
    }

    function splitIntoPages(items) {
        if (items.length <= FIRST_PAGE_SINGLE_MAX_ROWS) {
            return [items];
        }

        const pages = [];
        let cursor = 0;

        // Halaman pertama tanpa ringkasan bawah bisa muat lebih banyak baris
        const takeFirst = Math.min(FIRST_PAGE_MULTI_MAX_ROWS, items.length);
        pages.push(items.slice(0, takeFirst));
        cursor = takeFirst;

        while (cursor < items.length) {
            const remaining = items.length - cursor;
            if (remaining <= LAST_PAGE_MAX_ROWS) {
                pages.push(items.slice(cursor));
                break;
            }
            const chunk = Math.min(NEXT_PAGE_MAX_ROWS, remaining);
            pages.push(items.slice(cursor, cursor + chunk));
            cursor += chunk;
        }

        // Jika halaman terakhir ternyata masih penuh > LAST_PAGE_MAX_ROWS, pindahkan footer summary ke halaman baru
        if (pages[pages.length - 1].length > LAST_PAGE_MAX_ROWS) {
            const last = pages.pop();
            pages.push(last.slice(0, LAST_PAGE_MAX_ROWS));
            pages.push(last.slice(LAST_PAGE_MAX_ROWS));
        }

        return pages;
    }

    function renderLogoHtml(setting) {
        if (setting.logo_url) {
            return `<img src="${BPApp.escapeHtml(setting.logo_url)}" alt="Logo" class="inv-brand-logo" crossorigin="anonymous">`;
        }
        return defaultLogoSvg();
    }

    function renderWatermarkHtml(setting) {
        if (setting.logo_url) {
            return `<img src="${BPApp.escapeHtml(setting.logo_url)}" alt="" crossorigin="anonymous">`;
        }
        return defaultWatermarkSvg();
    }

    function renderStampHtml(setting) {
        if (setting.stempel_url) {
            return `<img src="${BPApp.escapeHtml(setting.stempel_url)}" alt="Stempel" crossorigin="anonymous">`;
        }
        return defaultStampSvg(setting.nama_usaha);
    }

    function renderTtdHtml(setting) {
        if (setting.ttd_url) {
            return `<img src="${BPApp.escapeHtml(setting.ttd_url)}" alt="Tanda Tangan" class="inv-ttd-img" crossorigin="anonymous">`;
        }
        return `<div style="height: 60px;"></div>`;
    }

    function buildPageHtml(data, setting, pageItems, pageIndex, totalPages) {
        const isFirst = pageIndex === 0;
        const isLast = pageIndex === totalPages - 1;
        const rowTarget = isFirst ? Math.max(MIN_TABLE_ROWS, pageItems.length) : Math.max(1, pageItems.length);

        let rowsHtml = '';
        for (let i = 0; i < rowTarget; i++) {
            const item = pageItems[i];
            if (item) {
                const harga = Number(item.harga) || 0;
                const jumlah = Number(item.jumlah) || 0;
                const subtotal = harga * jumlah;
                rowsHtml += `
                    <tr>
                        <td class="inv-col-desc">${BPApp.escapeHtml(item.deskripsi)}</td>
                        <td class="inv-col-price">${BPApp.formatRupiah(harga)}</td>
                        <td class="inv-col-qty">${BPApp.formatQty(jumlah)}</td>
                        <td class="inv-col-total">${BPApp.formatRupiah(subtotal)}</td>
                    </tr>`;
            } else {
                rowsHtml += `
                    <tr>
                        <td class="inv-col-desc">&nbsp;</td>
                        <td class="inv-col-price"></td>
                        <td class="inv-col-qty"></td>
                        <td class="inv-col-total"></td>
                    </tr>`;
            }
        }

        const siplahLine = data.jenis_transaksi === 'SIPLah' && data.no_pesanan_siplah
            ? `<div class="inv-tx-item"><span class="inv-tx-label">Dana Masuk Siplah</span><span class="inv-tx-val">${BPApp.escapeHtml(data.no_pesanan_siplah)}</span></div>`
            : '';

        const metaHtml = isFirst
            ? `<div class="inv-meta-row">
                    <div class="inv-to-block">
                        <div class="inv-to-label">KE</div>
                        <div class="inv-to-name">${BPApp.escapeHtml(data.pelanggan_nama || 'Nama Pelanggan')}</div>
                        <div class="inv-to-address">${BPApp.escapeHtml(data.pelanggan_alamat || '-')}</div>
                    </div>
                    <div class="inv-tx-block">
                        <div class="inv-tx-item">
                            <span class="inv-tx-label">No. Invoice</span>
                            <span class="inv-tx-val">${BPApp.escapeHtml(data.no_invoice || 'BP...')}</span>
                        </div>
                        <div class="inv-tx-item">
                            <span class="inv-tx-label">Transaksi</span>
                            <span class="inv-tx-val">${BPApp.escapeHtml(data.jenis_transaksi || '-')}</span>
                        </div>
                        ${siplahLine}
                        <div class="inv-tx-item">
                            <span class="inv-tx-label">Tgl/Bulan</span>
                            <span class="inv-tx-val">${BPApp.escapeHtml(BPApp.tanggalIndo(data.tanggal))}</span>
                        </div>
                    </div>
               </div>`
            : `<div class="inv-meta-row" style="margin-bottom: 14px;">
                    <div class="inv-to-block">
                        <div class="inv-to-label">LANJUTAN INVOICE — ${BPApp.escapeHtml(data.no_invoice || '')}</div>
                        <div class="inv-to-name" style="font-size:14px;">${BPApp.escapeHtml(data.pelanggan_nama || '')}</div>
                    </div>
                    <div class="inv-tx-block">
                        <div class="inv-tx-item">
                            <span class="inv-tx-label">Tgl/Bulan</span>
                            <span class="inv-tx-val">${BPApp.escapeHtml(BPApp.tanggalIndo(data.tanggal))}</span>
                        </div>
                    </div>
               </div>`;

        const sisaVal = Number(data.sisa_bayar) || 0;
        const sisaColor = sisaVal > 0 ? '#ff5a5f' : '#ffffff';

        const summaryAndBottomHtml = isLast
            ? `<div class="inv-summary-wrap">
                    <div class="inv-note-box">
                        ${data.catatan ? `<strong>Catatan:</strong><br>${BPApp.escapeHtml(data.catatan).replace(/\n/g, '<br>')}` : ''}
                    </div>
                    <table class="inv-summary-table">
                        <tr>
                            <td class="inv-summary-label">TOTAL</td>
                            <td class="inv-summary-val">${BPApp.formatRupiah(data.total)}</td>
                        </tr>
                        <tr>
                            <td class="inv-summary-label">DP</td>
                            <td class="inv-summary-val">${BPApp.formatRupiah(data.dp)}</td>
                        </tr>
                        <tr class="inv-summary-row-sisa">
                            <td class="inv-summary-label" style="background:#0B1426;color:#fff;">SISA BAYAR</td>
                            <td class="inv-summary-val" style="color:${sisaColor};">${BPApp.formatRupiahSisa(sisaVal)}</td>
                        </tr>
                    </table>
               </div>
               <div class="inv-bottom-section">
                    <div class="inv-payment-watermark">${BPApp.escapeHtml(setting.watermark_text || 'BIKERS PRINTING 089604246681')}</div>
                    <div class="inv-payment-box">
                        <div class="inv-payment-title">CARA PEMBAYARAN</div>
                        <div class="inv-payment-grid">
                            <span class="lbl">Name</span><span>:</span><span class="val">${BPApp.escapeHtml(setting.atas_nama || 'Arbiansyah Rizki')}</span>
                            <span class="lbl">Id Bank</span><span>:</span><span class="val">${BPApp.escapeHtml(setting.no_rekening || '')}</span>
                            <span class="lbl">Bank</span><span>:</span><span class="val">${BPApp.escapeHtml(setting.nama_bank || '')}</span>
                        </div>
                    </div>
                    <div class="inv-sign-box">
                        <div class="inv-sign-visual">
                            <div class="inv-stamp-wrap">${renderStampHtml(setting)}</div>
                            ${renderTtdHtml(setting)}
                        </div>
                        <div class="inv-sign-name">${BPApp.escapeHtml(setting.atas_nama || 'Arbiansyah Rizki')}</div>
                        <div class="inv-sign-role">${BPApp.escapeHtml(setting.jabatan_penanda_tangan || 'Owner')}</div>
                    </div>
               </div>`
            : `<div class="text-end small text-muted mt-3 fst-italic">Bersambung ke halaman ${pageIndex + 2}...</div>`;

        return `
        <div class="invoice-page-slot">
            <div class="invoice-page">
                <div class="inv-header">
                    <div>
                        <div class="inv-title-main">INVOICE</div>
                        <div class="inv-title-sub">PEMBAYARAN</div>
                    </div>
                    <div class="inv-brand-right">
                        ${renderLogoHtml(setting)}
                        <div class="inv-brand-name">${BPApp.escapeHtml(setting.nama_usaha || 'BIKERS PRINTING.')}</div>
                    </div>
                    <div class="inv-header-bars">
                        <div class="inv-bar-1"></div>
                        <div class="inv-bar-2"></div>
                        <div class="inv-bar-3"></div>
                        <div class="inv-bar-4"></div>
                    </div>
                </div>

                <div class="inv-body">
                    ${metaHtml}

                    <div class="inv-table-area">
                        <div class="inv-center-watermark">${renderWatermarkHtml(setting)}</div>
                        <table class="inv-table">
                            <thead>
                                <tr>
                                    <th class="inv-col-desc">DESKRIPSI BARANG</th>
                                    <th class="inv-col-price">HARGA</th>
                                    <th class="inv-col-qty">JUMLAH</th>
                                    <th class="inv-col-total">TOTAL</th>
                                </tr>
                            </thead>
                            <tbody>
                                ${rowsHtml}
                            </tbody>
                        </table>
                    </div>

                    ${summaryAndBottomHtml}
                </div>

                <div class="inv-footer">
                    <div class="inv-footer-left-deco">
                        <span></span>
                        <span></span>
                    </div>
                    <div class="inv-footer-info">
                        <div class="inv-footer-row">
                            <span class="inv-footer-lbl">No. Hp</span>
                            <span class="inv-footer-val">: ${BPApp.escapeHtml(setting.no_hp || '')}</span>
                        </div>
                        <div class="inv-footer-row">
                            <span class="inv-footer-lbl">ALAMAT</span>
                            <span class="inv-footer-val">: ${BPApp.escapeHtml(setting.alamat || '')}</span>
                        </div>
                    </div>
                    <div class="inv-page-num">${totalPages > 1 ? `Hal ${pageIndex + 1} / ${totalPages}` : ''}</div>
                    <div class="inv-footer-bars">
                        <div class="inv-bar-mid"></div>
                        <div class="inv-bar-light"></div>
                    </div>
                </div>
            </div>
        </div>`;
    }

    function fitPagesToContainer(container) {
        const availableW = Math.max(260, container.clientWidth - 28);
        const scale = Math.min(1, availableW / PAGE_W);
        container.querySelectorAll('.invoice-page-slot').forEach(function (slot) {
            const page = slot.querySelector('.invoice-page');
            slot.style.width = Math.round(PAGE_W * scale) + 'px';
            slot.style.height = Math.round(PAGE_H * scale) + 'px';
            if (page) {
                page.style.transform = `scale(${scale})`;
            }
        });
    }

    function render(container, data, setting) {
        if (!container) return;
        const validItems = (data.items || []).filter(it => (it.deskripsi || '').trim() !== '' || (Number(it.harga) || 0) > 0);
        const pages = splitIntoPages(validItems);

        let html = '';
        pages.forEach(function (pageItems, idx) {
            html += buildPageHtml(data, setting, pageItems, idx, pages.length);
        });
        container.innerHTML = html;
        fitPagesToContainer(container);
    }

    async function captureUnscaledPages(container) {
        const pages = container.querySelectorAll('.invoice-page');
        if (!pages.length) {
            throw new Error('Tidak ada halaman invoice untuk diekspor.');
        }

        // Buat sandbox offscreen tanpa transform scale agar hasil html2canvas tajam presisi 794x1123
        const sandbox = document.createElement('div');
        sandbox.style.position = 'fixed';
        sandbox.style.left = '-99999px';
        sandbox.style.top = '0';
        sandbox.style.width = PAGE_W + 'px';
        sandbox.style.background = '#ffffff';
        sandbox.style.zIndex = '-1';
        document.body.appendChild(sandbox);

        const canvases = [];
        try {
            for (const srcPage of pages) {
                const clone = srcPage.cloneNode(true);
                clone.style.transform = 'none';
                clone.style.width = PAGE_W + 'px';
                clone.style.height = PAGE_H + 'px';
                sandbox.innerHTML = '';
                sandbox.appendChild(clone);

                const canvas = await window.html2canvas(clone, {
                    scale: 2,
                    useCORS: true,
                    backgroundColor: '#ffffff',
                    width: PAGE_W,
                    height: PAGE_H,
                    windowWidth: PAGE_W,
                    windowHeight: PAGE_H
                });
                canvases.push(canvas);
            }
        } finally {
            document.body.removeChild(sandbox);
        }

        return canvases;
    }

    async function downloadPdf(container, filename) {
        const canvases = await captureUnscaledPages(container);
        const { jsPDF } = window.jspdf;
        const pdf = new jsPDF({
            orientation: 'portrait',
            unit: 'mm',
            format: 'a4',
            compress: true
        });

        canvases.forEach(function (canvas, idx) {
            if (idx > 0) {
                pdf.addPage('a4', 'portrait');
            }
            const imgData = canvas.toDataURL('image/jpeg', 0.96);
            pdf.addImage(imgData, 'JPEG', 0, 0, 210, 297, undefined, 'FAST');
        });

        pdf.save((filename || 'invoice') + '.pdf');
    }

    async function downloadPng(container, filename) {
        const canvases = await captureUnscaledPages(container);
        canvases.forEach(function (canvas, idx) {
            const suffix = canvases.length > 1 ? `-hal-${idx + 1}` : '';
            const link = document.createElement('a');
            link.download = (filename || 'invoice') + suffix + '.png';
            link.href = canvas.toDataURL('image/png');
            document.body.appendChild(link);
            link.click();
            document.body.removeChild(link);
        });
    }

    return {
        render,
        fitPagesToContainer,
        downloadPdf,
        downloadPng
    };
})();

