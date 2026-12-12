<?= $this->extend('layout') ?>
<?= $this->section('content') ?>

<?php
// $before = the stock before the oldest row shown (what is left after undoing every movement listed)
$before = $moves ? end($moves)['after'] - end($moves)['change'] : (int) $item['Qty'];
$kinds  = [
    'delivery'   => ['icon' => 'truck', 'label' => 'Delivery'],
    'withdrawal' => ['icon' => 'box-arrow-up-right', 'label' => 'Withdrawal'],
    'correction' => ['icon' => 'pencil-square', 'label' => 'Correction'],
];
?>

<div class="crumb"><a href="<?= base_url('items') ?>">Items</a> / <a href="<?= base_url('items/edit/' . $item['ItemID']) ?>"><?= esc($item['ItemName']) ?></a> / History</div>
<div class="head">
    <div>
        <h1><?= esc($item['ItemName']) ?><?php if ($item['ItemCode'] !== ''): ?> <small class="text-muted" style="font-size:18px;">(<?= esc($item['ItemCode']) ?>)</small><?php endif; ?></h1>
        <p>Every delivery, withdrawal and stock correction, newest first, with the stock right after each one.</p>
    </div>
    <div class="head-actions">
        <a href="<?= base_url('items/edit/' . $item['ItemID']) ?>" class="btn btn-line">Edit item</a>
        <a href="<?= base_url('requests/create?item=' . $item['ItemID']) ?>" class="btn btn-amber">Restock <i class="bi bi-arrow-right" aria-hidden="true"></i></a>
    </div>
</div>

<?= view('partials/figures', ['figures' => [
    ['count' => $item['Qty'], 'label' => 'On hand now', 'icon' => 'box-seam',
     'note' => (int) $item['Qty'] === 0 ? 'Out of stock' : 'Reorder at ' . $item['ReorderLevel'] . ' ' . $item['Unit'],
     'state' => (int) $item['Qty'] === 0 ? 'bad' : ((int) $item['Qty'] <= (int) $item['ReorderLevel'] ? 'hot' : '')],
    ['count' => $totals['in'], 'label' => 'Received', 'icon' => 'truck', 'note' => 'Good items from reviewed deliveries'],
    ['count' => $totals['out'], 'label' => 'Withdrawn', 'icon' => 'box-arrow-up-right', 'note' => 'On release slips'],
    ['count' => $totals['fix'], 'label' => 'Corrected', 'icon' => 'pencil-square', 'note' => 'Added on Stock correction'],
]]) ?>

<section class="panel" aria-labelledby="hist-t">
    <div class="panel-h"><h2 id="hist-t">Stock movements</h2></div>

    <?php if (empty($moves)): ?>
        <div class="empty"><strong>No movements yet.</strong>Deliveries, withdrawals and stock corrections of this item show up here.</div>
    <?php else: ?>
        <div class="tbl-wrap">
            <table class="tbl">
                <thead>
                    <tr>
                        <th scope="col">Date</th>
                        <th scope="col">What happened</th>
                        <th scope="col">Who</th>
                        <th scope="col" class="r">Change</th>
                        <th scope="col" class="r">Stock after</th>
                    </tr>
                </thead>
                <tbody>
                    <?php foreach ($moves as $m): ?>
                        <tr>
                            <td class="num"><?= esc(date('M j, Y', strtotime($m['date']))) ?></td>
                            <td>
                                <i class="bi bi-<?= $kinds[$m['kind']]['icon'] ?> text-muted" aria-hidden="true"></i>
                                <?= $kinds[$m['kind']]['label'] ?>:
                                <?php if ($m['url']): ?><a href="<?= base_url($m['url']) ?>"><?= esc($m['ref']) ?></a><?php else: ?><?= esc($m['ref']) ?><?php endif; ?>
                                <?php if ($m['condition'] === 'Damaged'): ?><span class="pill pill-low ms-1">Damaged, not added</span>
                                <?php elseif ($m['condition'] === 'Pending'): ?><span class="pill pill-warn ms-1">Awaiting review</span><?php endif; ?>
                                <?php if ($m['note'] !== ''): ?><small class="d-block text-muted"><?= esc($m['note']) ?></small><?php endif; ?>
                            </td>
                            <td><?= esc($m['who']) ?></td>
                            <td class="num r">
                                <?php if ($m['change'] > 0): ?><span style="color:var(--sage-text);">+<?= $m['change'] ?></span>
                                <?php elseif ($m['change'] < 0): ?><span style="color:var(--rose-text);">&minus;<?= -$m['change'] ?></span>
                                <?php else: ?><span class="text-muted" title="Not counted in stock">(<?= $m['qty'] ?>)</span><?php endif; ?>
                            </td>
                            <td class="num r"><strong><?= $m['after'] ?></strong></td>
                        </tr>
                    <?php endforeach; ?>
                </tbody>
                <tfoot>
                    <tr>
                        <td colspan="4">
                            <?php if ($complete): ?>
                                Starting stock, or edits typed on the Edit item page
                                <small class="d-block text-muted">What the records above do not explain.<?= $before < 0 ? ' Below zero means the stock was lowered by hand at some point.' : '' ?></small>
                            <?php else: ?>
                                Stock before the oldest movement shown
                                <small class="d-block text-muted">Only the newest <?= $limit ?> movements of each kind are listed.</small>
                            <?php endif; ?>
                        </td>
                        <td class="num r"><strong><?= $before ?></strong></td>
                    </tr>
                </tfoot>
            </table>
        </div>
    <?php endif; ?>
</section>

<?= $this->endSection() ?>
