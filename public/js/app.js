document.addEventListener('DOMContentLoaded', function () {
    const sidebar = document.getElementById('appSidebar');
    const backdrop = document.getElementById('sidebarBackdrop');
    const openBtn = document.getElementById('openSidebarBtn');
    const closeBtn = document.getElementById('closeSidebarBtn');

    function closeSidebar() {
        sidebar?.classList.remove('show');
        backdrop?.classList.remove('show');
    }

    openBtn?.addEventListener('click', function () {
        sidebar?.classList.add('show');
        backdrop?.classList.add('show');
    });

    closeBtn?.addEventListener('click', closeSidebar);
    backdrop?.addEventListener('click', closeSidebar);
});

window.BPApp = {
    baseUrl() {
        return document.body.dataset.baseUrl || '';
    },
    csrfToken() {
        return document.body.dataset.csrf || '';
    },
    url(path) {
        const clean = String(path || '').replace(/^\/+/, '');
        return this.baseUrl() + (clean ? '/' + clean : '/');
    },
    formatRupiah(num) {
        const val = Math.round(Number(num) || 0);
        return 'Rp ' + val.toLocaleString('id-ID');
    },
    formatRupiahSisa(num) {
        const val = Math.round(Number(num) || 0);
        if (val < 0) {
            return '+ Rp ' + Math.abs(val).toLocaleString('id-ID');
        }
        if (val > 0) {
            return '- Rp ' + val.toLocaleString('id-ID');
        }
        return 'Rp 0';
    },
    formatNumber(num) {
        const val = Math.round(Number(num) || 0);
        return val.toLocaleString('id-ID');
    },
    formatQty(num) {
        const n = Number(num) || 0;
        if (Math.abs(n - Math.round(n)) < 0.0001) {
            return String(Math.round(n));
        }
        return n.toLocaleString('id-ID', { maximumFractionDigits: 2 });
    },
    tanggalIndo(dateStr) {
        if (!dateStr) return '-';
        const parts = dateStr.split('-');
        if (parts.length !== 3) return dateStr;
        const bulan = [
            '', 'Januari', 'Februari', 'Maret', 'April', 'Mei', 'Juni',
            'Juli', 'Agustus', 'September', 'Oktober', 'November', 'Desember'
        ];
        const y = parts[0];
        const m = parseInt(parts[1], 10);
        const d = parseInt(parts[2], 10);
        return d + ' ' + (bulan[m] || '') + ' ' + y;
    },
    escapeHtml(str) {
        return String(str ?? '')
            .replace(/&/g, '&amp;')
            .replace(/</g, '&lt;')
            .replace(/>/g, '&gt;')
            .replace(/"/g, '&quot;')
            .replace(/'/g, '&#39;');
    }
};

