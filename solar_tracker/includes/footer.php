<?php if (current_user()): ?>
        </main>
        <footer class="footer no-print">&copy; <?= date("Y") ?> <?= e(APP_NAME) ?> &middot; Solar Installation, Warranty &amp; Service Visit Tracker</footer>
    </div>
</div>
<?php endif; ?>
<script src="<?= e(vendor_asset("bootstrap/bootstrap.bundle.min.js", "https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js")) ?>"></script>
<script src="<?= e(url("assets/js/app.js")) ?>"></script>
</body>
</html>
