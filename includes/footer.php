    </main> <!-- End Main Workspace -->
    </div> <!-- End App Container -->

    <!-- Common Javascript Scripts -->
    <script>
        // Form generic interceptor for CSRF Protection (if sending fetch API requests later)
        const csrfToken = "<?php echo isset($_SESSION['csrf_token']) ? $_SESSION['csrf_token'] : ''; ?>";
    </script>
    <script src="<?php echo SITE_URL; ?>/assets/js/main.js"></script>
    <script src="<?php echo SITE_URL; ?>/assets/js/validation.js"></script>
    
    <?php if (isset($extra_js)) echo $extra_js; ?>
</body>
</html>
