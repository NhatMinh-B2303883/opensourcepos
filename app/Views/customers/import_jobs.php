<?= view('partial/header') ?>

<div class="d-flex align-items-center justify-content-between flex-wrap gap-2 my-3">
    <h1 class="h4 mb-0"><?= esc(lang('CustomerImportJobs.title')) ?></h1>
    <a href="<?= esc(site_url('customers'), 'attr') ?>" class="btn btn-outline-secondary btn-sm">
        <?= esc(lang('Module.customers')) ?>
    </a>
</div>
<?php if ($notice): ?>
    <p class="alert alert-info" role="status"><?= esc($notice) ?></p>
<?php endif; ?>
<div class="table-responsive">
    <table class="table table-striped align-middle">
        <thead>
            <tr>
                <th scope="col">ID</th>
                <th scope="col"><?= esc(lang('CustomerImportJobs.status')) ?></th>
                <th scope="col"><?= esc(lang('CustomerImportJobs.rows')) ?></th>
                <th scope="col"><?= esc(lang('CustomerImportJobs.attempts')) ?></th>
                <th scope="col"><?= esc(lang('CustomerImportJobs.created')) ?></th>
                <th scope="col"><?= esc(lang('CustomerImportJobs.action')) ?></th>
            </tr>
        </thead>
        <tbody>
            <?php foreach ($jobs as $job): ?>
                <tr>
                    <td><?= esc($job['job_id']) ?></td>
                    <td>
                        <span><?= esc(lang('CustomerImportJobs.status_' . $job['status'])) ?></span>
                        <?php if ($job['error'] !== null): ?>
                            <div class="small text-danger"><?= esc($job['error']) ?></div>
                        <?php endif; ?>
                    </td>
                    <td><?= esc($job['row_count']) ?></td>
                    <td><?= esc($job['attempts']) ?></td>
                    <td><?= esc($job['created_at']) ?></td>
                    <td>
                        <?php if ($job['status'] === 'pending' || $job['status'] === 'paused'): ?>
                            <?php $action = $job['status'] === 'pending' ? 'pause' : 'resume'; ?>
                            <?= form_open('customer_import_jobs/' . $action . '/' . (int) $job['job_id']) ?>
                            <button type="submit" class="btn btn-sm btn-outline-primary">
                                <?= esc(lang('CustomerImportJobs.' . $action)) ?>
                            </button>
                            <?= form_close() ?>
                        <?php endif; ?>
                    </td>
                </tr>
            <?php endforeach; ?>
            <?php if ($jobs === []): ?>
                <tr><td colspan="6"><?= esc(lang('CustomerImportJobs.empty')) ?></td></tr>
            <?php endif; ?>
        </tbody>
    </table>
</div>

<?= view('partial/footer') ?>
