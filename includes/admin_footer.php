<?php defined('APP_ROOT') || exit; ?>
        </main>
    </div>
</div>

<!-- Shared confirmation modal (driven by forms with data-confirm, see assets/js/admin.js) -->
<div class="modal" id="confirm-modal" role="dialog" aria-modal="true" aria-labelledby="confirm-title" aria-describedby="confirm-message" hidden>
    <div class="modal-backdrop" data-modal-cancel></div>
    <div class="modal-dialog" role="document">
        <div class="modal-icon"><i class="fas fa-exclamation-triangle" aria-hidden="true"></i></div>
        <h2 class="modal-title" id="confirm-title">Are you sure?</h2>
        <p class="modal-message" id="confirm-message"></p>
        <div class="modal-actions">
            <button type="button" class="btn btn-outline" data-modal-cancel>Cancel</button>
            <button type="button" class="btn btn-danger" id="confirm-ok">Delete</button>
        </div>
    </div>
</div>
</body>
</html>
