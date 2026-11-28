<?php
/**
 * @var array $stock_locations
 * @var array $item_count
 */
?>

<?= view('partial/header') ?>

<script type="text/javascript">
    dialog_support.init("a.modal-dlg");
</script>

<div id="page_title"><?= lang('Reports.report_input') ?></div>

<?php
if (isset($error)) {
    echo '<div class="alert alert-dismissible alert-danger">' . esc($error) . '</div>';
}
?>

<?= form_open('#', ['id' => 'item_form', 'enctype' => 'multipart/form-data', 'class' => 'form-horizontal']) ?>

    <div class="form-group form-group-sm">
        <?= form_label(lang('Reports.stock_location'), 'reports_stock_location_label', ['class' => 'control-label col-2 text-danger required']) ?>
        <div id="report_stock_location" class="col-3">
            <?= form_dropdown('stock_location', $stock_locations, 'all', 'id="location_id" class="form-control"') ?>
        </div>
    </div>

    <div class="form-group form-group-sm">
        <?= form_label(lang('Reports.item_count'), 'reports_item_count_label', ['class' => 'control-label col-2 text-danger required']) ?>
        <div id="report_item_count" class="col-3">
            <?= form_dropdown('item_count', $item_count, 'all', 'id="item_count" class="form-control"') ?>
        </div>
    </div>

    <div class="form-group form-group-sm">
        <?= form_label(lang('Reports.inventory_from_date'), 'from_date', ['class' => 'control-label col-2']) ?>
        <div class="col-3">
            <input type="date" id="from_date" name="from_date" class="form-control">
        </div>
        <?= form_label(lang('Reports.inventory_to_date'), 'to_date', ['class' => 'control-label col-2']) ?>
        <div class="col-3">
            <input type="date" id="to_date" name="to_date" class="form-control">
        </div>
    </div>
    <?php
    echo form_button([
        'name'    => 'generate_report',
        'id'      => 'generate_report',
        'content' => lang('Common.submit'),
        'class'   => 'btn btn-primary btn-sm'
    ]) ?>

<?= form_close() ?>

<?= view('partial/footer') ?>

<script type="text/javascript">
    $(document).ready(function() {
        $("#generate_report").click(function() {
            const base = <?= json_encode(site_url('reports/inventory_summary'), JSON_HEX_TAG) ?>;
            const selection = [$("#location_id").val(), $("#item_count").val()].map(encodeURIComponent);
            const report = new URL([base, ...selection].join("/"));
            const from = $("#from_date").val();
            const to = $("#to_date").val();
            if (from || to) {
                report.searchParams.set("from_date", from);
                report.searchParams.set("to_date", to);
            }
            window.location.assign(report);
        });
    });
</script>
