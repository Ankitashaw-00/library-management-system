<?php
// includes/footer.php — Common page footer
?>
<footer class="lms-footer mt-auto">
    <div class="container text-center py-3">
        <small class="text-muted">
            &copy; <?php echo date('Y'); ?> LibraryMS &mdash; Library Management System &nbsp;|&nbsp;
            Built for BCA Project
        </small>
    </div>
</footer>

<!-- Bootstrap 5 JS Bundle -->
<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/js/bootstrap.bundle.min.js"></script>
<!-- Custom JS -->
<script src="<?php echo $jsPath ?? '../js/script.js'; ?>"></script>
