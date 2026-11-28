<?php

use Config\OSPOS;

?>

            </div>
        </div>

        <div id="footer">
            <div class="jumbotron push-spaces">
                <strong>
                    © 2010 - <?= date('Y') ?> ·
                    <a href="https://opensourcepos.org" target="_blank">opensourcepos.org</a> ·
                    <?= esc(config('App')->application_version) ?> -
                    <a target="_blank" href="https://github.com/opensourcepos/opensourcepos/commit/<?= esc(config(OSPOS::class)->commit_sha1) ?>">
                        <?= esc(substr(config(OSPOS::class)->commit_sha1, 0, 6)); ?>
                    </a>
                </strong>
            </div>
        </div>
        <?php if (isset($displayStatus) && $displayStatus === 'completed' && isset($sale_id_num) && $sale_id_num > 0) : ?>
            <?= view('sales/customer_display_payload', compact('config', 'cart', 'taxes', 'subtotal', 'discount', 'total', 'displayStatus')) ?>
        <?php endif; ?>
    </body>
</html>
