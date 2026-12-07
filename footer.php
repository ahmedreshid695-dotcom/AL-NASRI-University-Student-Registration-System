</main>
<footer class="bg-dark text-light py-4 mt-5 no-print">
    <div class="container d-flex flex-column flex-md-row justify-content-between align-items-center gap-2 small">
        <div>&copy; <?= date('Y') ?> <?= e($siteName ?? 'ALNASRI') ?>. All rights reserved.</div>
        <div class="text-secondary">
            <?= e($web['contact_email'] ?? '') ?> | <?= e($web['contact_phone'] ?? '') ?>
        </div>
    </div>
</footer>
<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js"></script>
<script src="assets/js/app.js"></script>
</body>
</html>
