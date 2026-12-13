    </main>
    <footer class="app-footer d-print-none">
        <div class="d-flex flex-wrap justify-content-between align-items-center gap-2 small text-muted">
            <span>&copy; <?= date('Y') ?> <?= Helpers::e($appSetting['nama_usaha'] ?? 'BIKERS PRINTING.') ?></span>
            <span>Aplikasi Invoice Pembayaran</span>
        </div>
    </footer>
</div>
</div>

<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js"></script>
<script src="https://cdn.jsdelivr.net/npm/html2canvas@1.4.1/dist/html2canvas.min.js"></script>
<script src="https://cdn.jsdelivr.net/npm/jspdf@2.5.1/dist/jspdf.umd.min.js"></script>
<script src="<?= Helpers::asset('public/js/app.js') ?>"></script>
</body>
</html>

