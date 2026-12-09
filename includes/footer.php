</main>
        <footer class="app-footer">
            <span><?= e(APP_NAME) ?> v<?= e(APP_VERSION) ?> — Created by Jmsoqty24</span>
            <span>Currency: <?= e($settings['currency_code']) ?> (<?= e($settings['currency_symbol']) ?>)</span>
        </footer>
    </div>
</div>

<div class="modal fade" id="logoutConfirmModal" tabindex="-1" aria-labelledby="logoutConfirmLabel" aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered modal-sm">
        <div class="modal-content apple-modal p-2">
            <div class="modal-body text-center pt-4 pb-3">
                <div class="brand-mark mx-auto mb-3" style="width: 44px; height: 44px; border-radius: 12px; background: rgba(255, 59, 48, 0.12); color: #ff3b30;">
                    <i data-lucide="log-out"></i>
                </div>
                <h2 class="h6 fw-bold mb-1" id="logoutConfirmLabel">Do you want to logout?</h2>
                <p class="small text-secondary mb-0">Your current desk session will end and you will return to the sign-in screen.</p>
            </div>
            <div class="modal-footer border-0 pt-0 pb-3 px-3 d-flex gap-2">
                <button type="button" class="btn btn-apple-secondary btn-sm flex-grow-1 justify-content-center" data-bs-dismiss="modal">
                    Cancel
                </button>
                <form id="logoutConfirmForm" method="post" action="actions/auth_action.php" class="flex-grow-1 m-0">
                    <?= csrfField() ?>
                    <input type="hidden" name="action" value="logout">
                    <button type="submit" class="btn btn-danger btn-sm w-100 justify-content-center fw-medium">
                        <span>Yes, Logout</span>
                    </button>
                </form>
            </div>
        </div>
    </div>
</div>

<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js"></script>
<script src="https://unpkg.com/lucide@latest"></script>
<script src="https://cdn.jsdelivr.net/npm/chart.js@4.4.3/dist/chart.umd.min.js"></script>
<script src="https://cdn.jsdelivr.net/npm/choices.js@11.0.3/public/assets/scripts/choices.min.js"></script>
<script src="assets/js/app.js"></script>
</body>
</html>