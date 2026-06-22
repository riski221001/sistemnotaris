<?php if (!empty($_SESSION['app_error'])): ?>
<div class="modal fade show" id="errorModal" tabindex="-1" style="display:block;">
    <div class="modal-dialog modal-dialog-centered">
        <div class="modal-content border-danger">

            <div class="modal-header bg-danger text-white">
                <h5 class="modal-title">
                    <?= e($_SESSION['app_error']['title']); ?>
                </h5>
            </div>

            <div class="modal-body">
                <p><?= nl2br(e($_SESSION['app_error']['message'])); ?></p>

                <?php if (!empty($_SESSION['app_error']['debug']) && defined('DEV_MODE')): ?>
                    <hr>
                    <pre class="bg-light p-2 small">
<?= e($_SESSION['app_error']['debug']); ?>
                    </pre>
                <?php endif; ?>
            </div>

            <div class="modal-footer">
                <a href="javascript:history.back()" class="btn btn-secondary">
                    Kembali
                </a>
            </div>

        </div>
    </div>
</div>

<div class="modal-backdrop fade show"></div>
<?php unset($_SESSION['app_error']); ?>
<?php endif; ?>
