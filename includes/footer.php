<?php
// includes/footer.php
?>
<footer class="footer">
    <div class="container">
        <div class="footer-logo">Gaming<span>House</span></div>
        <p>&copy; <?= date('Y') ?> GamingHouse. All Rights Reserved. Top Up Game Instan & Otomatis 24/7.</p>
        <div style="font-size: 0.8rem; color: var(--text-muted);">
            Dibuat dengan PHP Native, MySQL, & Midtrans.
        </div>
    </div>
</footer>
<script src="<?= BASE_URL ?>assets/js/main.js"></script>
<?php if (isset($_SESSION['user_id']) && $_SESSION['user_role'] === 'admin'): ?>
    <script src="<?= BASE_URL ?>assets/js/admin.js"></script>
<?php endif; ?>
</body>
</html>
