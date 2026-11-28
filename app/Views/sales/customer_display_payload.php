<?php

$displayPayload = [
    'company' => (string) $config['company'],
    'status' => $displayStatus,
    'items' => array_values(array_map(static fn (array $item): array => [
        (string) $item['name'],
        to_quantity_decimals($item['quantity']),
        to_currency($item['price']),
        (int) $item['discount_type'] === FIXED ? to_currency($item['discount']) : to_decimals($item['discount']) . '%',
        to_currency($item['discounted_total'])
    ], $cart)),
    'taxes' => array_values(array_map(static fn (array $tax): array => [
        (string) $tax['tax_group'],
        to_currency_tax($tax['sale_tax_amount'])
    ], $taxes)),
    'subtotal' => to_currency($subtotal),
    'discount' => to_currency($discount),
    'total' => to_currency($total)
];
?>
<script type="application/json" id="customer-display-data"><?= json_encode($displayPayload, JSON_HEX_TAG | JSON_HEX_AMP | JSON_INVALID_UTF8_SUBSTITUTE) ?></script>
<script src="<?= esc(base_url('js/customer_display.js'), 'attr') ?>" defer></script>
