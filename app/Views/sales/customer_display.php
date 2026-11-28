<?php

use Config\OSPOS;

?>
<!doctype html>
<html lang="<?= esc(current_language_code(), 'attr') ?>">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title><?= esc(lang('CustomerDisplay.title')) ?></title>
    <link rel="stylesheet" href="<?= esc(base_url('resources/bootswatch5/flatly/bootstrap.min.css'), 'attr') ?>">
    <script src="<?= esc(base_url('js/customer_display.js'), 'attr') ?>" defer></script>
</head>
<body class="bg-body-tertiary">
<main id="customer-display-screen" class="container py-4">
    <h1 class="display-5 fw-bold mb-3" id="display-company"><?= esc(lang('CustomerDisplay.title')) ?></h1>
    <p id="display-status" class="lead" role="status" aria-live="polite"
       data-waiting="<?= esc(lang('CustomerDisplay.waiting'), 'attr') ?>"
       data-idle="<?= esc(lang('CustomerDisplay.idle'), 'attr') ?>"
       data-active="<?= esc(lang('CustomerDisplay.active'), 'attr') ?>"
       data-paid="<?= esc(lang('CustomerDisplay.paid'), 'attr') ?>"
       data-completed="<?= esc(lang('CustomerDisplay.completed'), 'attr') ?>"
       data-cancelled="<?= esc(lang('CustomerDisplay.cancelled'), 'attr') ?>"
       data-suspended="<?= esc(lang('CustomerDisplay.suspended'), 'attr') ?>"><?= esc(lang('CustomerDisplay.waiting')) ?></p>
    <div class="table-responsive bg-body rounded border">
        <table class="table table-striped align-middle mb-0 fs-5">
            <thead>
                <tr>
                    <th scope="col"><?= esc(lang('Sales.item_name')) ?></th>
                    <th scope="col" class="text-end"><?= esc(lang('Sales.quantity')) ?></th>
                    <th scope="col" class="text-end"><?= esc(lang('Sales.price')) ?></th>
                    <th scope="col" class="text-end"><?= esc(lang('Sales.discount')) ?></th>
                    <th scope="col" class="text-end"><?= esc(lang('Sales.total')) ?></th>
                </tr>
            </thead>
            <tbody id="display-items"></tbody>
        </table>
    </div>
    <dl class="row g-2 mt-4 fs-5">
        <dt class="col-7"><?= esc(lang('Sales.sub_total')) ?></dt>
        <dd id="display-subtotal" class="col-5 text-end mb-0"></dd>
        <dt class="col-7"><?= esc(lang('Sales.discount')) ?></dt>
        <dd id="display-discount" class="col-5 text-end mb-0"></dd>
    </dl>
    <dl id="display-taxes" class="row g-2 fs-5"></dl>
    <div class="d-flex justify-content-between border-top pt-3 fs-2 fw-bold text-primary">
        <span><?= esc(lang('Sales.total')) ?></span>
        <output id="display-total" aria-live="polite"></output>
    </div>
</main>
<footer class="text-center py-4 small">
    <strong>© 2010 - <?= date('Y') ?> ·
        <a href="https://opensourcepos.org" target="_blank">opensourcepos.org</a> ·
        <?= esc(config('App')->application_version) ?> -
        <a target="_blank" href="https://github.com/opensourcepos/opensourcepos/commit/<?= esc(config(OSPOS::class)->commit_sha1) ?>">
            <?= esc(substr(config(OSPOS::class)->commit_sha1, 0, 6)) ?>
        </a>
    </strong>
</footer>
</body>
</html>
