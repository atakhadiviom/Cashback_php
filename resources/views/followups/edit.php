<h1 class="h3 mb-4">ویرایش پیگیری فروش</h1>
<div class="card"><div class="card-body">
    <form method="post" action="<?= e(url('/followups/edit')) ?>" enctype="multipart/form-data">
        <?php require __DIR__ . '/_form.php'; ?>
    </form>
</div></div>
<?php require __DIR__ . '/_manager_notes.php'; ?>
