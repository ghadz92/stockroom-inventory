<?= $this->extend('layout') ?>
<?= $this->section('content') ?>

<div class="head">
    <div>
        <h1>Delivered items</h1>
        <p>The Supply Delivery Slip: every item that arrived, with its purchase request and delivery receipt.</p>
    </div>
</div>

<?php if (! empty($lines) || $pager['filtered']): ?>
    <?php $s = $pager['summary']; ?>
    <!-- Totals for everything the list shows (all pages), following the search and Year / Month -->
    <p class="fig-scope">Totals for <strong><?= esc($pager['scope']) ?></strong></p>
    <?= view('partials/figures', ['figures' => [
        ['count' => $s['units'], 'label' => 'Units delivered', 'icon' => 'box-seam', 'note' => 'Good, damaged and not yet reviewed'],
        ['count' => $s['deliveries'], 'label' => 'Deliveries', 'icon' => 'truck', 'note' => 'Received on purchase orders'],
        ['count' => $s['pending'], 'label' => 'Awaiting review', 'icon' => 'clipboard-check', 'url' => $s['pending'] ? 'dashboard#tab-rev' : null,
         'note' => $s['pending'] ? 'Not in stock until reviewed' : 'All reviewed', 'state' => $s['pending'] ? 'hot' : 'clear'],
        ['count' => $s['damaged'], 'label' => 'Damaged units', 'icon' => 'exclamation-triangle',
         'note' => $s['damaged'] ? 'Kept out of stock' : 'None damaged', 'state' => $s['damaged'] ? 'bad' : 'clear'],
    ]]) ?>
<?php endif; ?>

<section class="panel" aria-labelledby="list-title">
    <h2 class="vh" id="list-title">Delivered item list</h2>

    <?php if (empty($lines) && ! $pager['filtered']): ?>
        <div class="empty"><strong>Nothing delivered yet.</strong>Items show up here when a delivery is received on a purchase order.</div>
    <?php else: ?>
        <?= view('partials/list_toolbar', ['table' => '#deliveredTable', 'pager' => $pager, 'placeholder' => 'Item, code, DR no. or PR no.',
            'print' => base_url('acceptance/items/print'), 'export' => base_url('acceptance/export')]) ?>

        <div class="tbl-wrap">
            <table class="tbl" id="deliveredTable">
                <thead>
                    <tr>
                        <th scope="col">Item code</th>
                        <th scope="col">Item</th>
                        <th scope="col" class="r">Qty</th>
                        <th scope="col">Unit</th>
                        <th scope="col">PR No.</th>
                        <th scope="col">Date requested</th>
                        <th scope="col">Delivery #</th>
                        <th scope="col">Date delivered</th>
                    </tr>
                </thead>
                <tbody>
                    <?php foreach ($lines as $l): ?>
                        <tr data-year="<?= esc(substr($l['AcceptanceDate'], 0, 4), 'attr') ?>"
                            data-month="<?= esc(substr($l['AcceptanceDate'], 5, 2), 'attr') ?>">
                            <td class="num text-muted"><?= esc($l['ItemCode']) ?></td>
                            <td><?= esc($l['ItemName']) ?>
                                <?php if ($l['ItemCondition'] === 'Damaged'): ?><span class="pill pill-low ms-1">Damaged</span><?php elseif ($l['ItemCondition'] === 'Pending'): ?><span class="pill pill-warn ms-1">Awaiting review</span><?php endif; ?></td>
                            <td class="num r"><?= $l['QtyAccepted'] ?></td>
                            <td><?= esc($l['Unit']) ?></td>
                            <td><a href="<?= base_url('requests/view/' . $l['RequestID']) ?>">PR <?= esc($l['PRNumber']) ?></a></td>
                            <td class="num"><?= esc(date('M j, Y', strtotime($l['DateRequested']))) ?></td>
                            <td class="num"><a href="<?= base_url('acceptance/view/' . $l['AcceptanceID']) ?>"><?= $l['DeliveryNo'] !== '' ? esc($l['DeliveryNo']) : 'No DR no.' ?></a><?php if ($l['AllDamaged']): ?> <span class="pill pill-low ms-1">All damaged</span><?php endif; ?></td>
                            <td class="num"><?= esc(date('M j, Y', strtotime($l['AcceptanceDate']))) ?></td>
                        </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
        </div>
        <?= view('partials/list_empty', ['pager' => $pager]) ?>
    <?php endif; ?>
</section>

<?= $this->endSection() ?>
