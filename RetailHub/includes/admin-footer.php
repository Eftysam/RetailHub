<?php
/**
 * RetailHub - Admin Dashboard Footer
 */
?>
        </main>

        <footer class="bg-white border-top px-4 py-3 text-muted small d-flex flex-column flex-sm-row justify-content-between align-items-center gap-2">
            <span>&copy; <?= date('Y') ?> <?= APP_NAME ?> Admin Panel</span>
            <span>All monetary values reported in Bangladeshi Taka (৳ BDT)</span>
        </footer>
    </div>
</div>

<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js"></script>
<?php if (!empty($loadChartJs)): ?>
<script src="https://cdn.jsdelivr.net/npm/chart.js@4.4.4/dist/chart.umd.min.js"></script>
<?php endif; ?>
<script src="<?= e(url('assets/js/admin.js')) ?>"></script>
</body>
</html>
