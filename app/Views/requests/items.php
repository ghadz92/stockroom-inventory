<?= $this->extend('layout') ?>
<?= $this->section('content') ?>

<?php $isAdmin = session()->get('UserType') === 'Admin'; ?>

<div class="head">
    <div>
        <h1>Requested items</h1>
        <p><?= $isAdmin ? 'Every line from every request, like the paper Purchase Request.' : 'Every line from the requests you have filed.' ?></p>
    </div>
</div>

<section class="panel" aria-labelledby="list-title">
    <h2 class="vh" id="list-title">Requested item list</h2>

    <?php if (empty($lines) && ! $pager['filtered']): ?>
        <div class="empty"><strong>No items requested yet.</strong>Lines show up here once a request is saved.</div>
    <?php else: ?>
        <?= view('partials/list_toolbar', ['table' => '#lineTable', 'pager' => $pager, 'placeholder' => 'Item, source or name',
            'print' => base_url('requests/items/print'), 'export' => base_url('requests/export')]) ?>

        <div class="tbl-wrap">
            <table class="tbl req-lines" id="lineTable">
                <thead>
                    <tr>
                        <th scope="col">PR No.</th>
                        <th scope="col">Date</th>
                        <th scope="col">Source</th>
                        <th scope="col">Item</th>
                        <th scope="col" class="r">Qty</th>
                        <th scope="col">Unit</th>
                        <th scope="col" class="r">Price</th>
                        <th scope="col" class="r">Total</th>
                        <?php if ($isAdmin): ?><th scope="col">Requested by</th><?php endif; ?>
                    </tr>
                </thead>
                <tbody>
                    <?php foreach ($lines as $l): ?>
                        <?php $amount = $l['QtyRequested'] * (float) $l['UnitPrice']; ?>
                        <tr data-year="<?= esc(substr($l['DateRequested'], 0, 4), 'attr') ?>"
                            data-month="<?= esc(substr($l['DateRequested'], 5, 2), 'attr') ?>"
                            data-amount="<?= $amount ?>">
                            <td><a href="<?= base_url('requests/view/' . $l['RequestID']) ?>">PR <?= esc($l['PRNumber']) ?></a></td>
                            <td class="num"><?= esc(date('M j, Y', strtotime($l['DateRequested']))) ?></td>
                            <td><?= esc($l['Source']) ?></td>
                            <td><?= esc($l['ItemName']) ?></td>
                            <td class="num r"><?= $l['QtyRequested'] ?></td>
                            <td><?= esc($l['Unit']) ?></td>
                            <td class="num r"><?= number_format($l['UnitPrice'], 2) ?></td>
                            <td class="num r"><?= number_format($amount, 2) ?></td>
                            <?php if ($isAdmin): ?><td><?= esc($l['Fullname']) ?></td><?php endif; ?>
                        </tr>
                    <?php endforeach; ?>
                </tbody>
                <tfoot>
                    <tr>
                        <th scope="row" colspan="7" class="r">Total of the lines on this page</th>
                        <td class="num r"><strong>Php <?= number_format(array_sum(array_map(static fn ($l) => $l['QtyRequested'] * (float) $l['UnitPrice'], $lines)), 2) ?></strong></td>
                        <?php if ($isAdmin): ?><td></td><?php endif; ?>
                    </tr>
                </tfoot>
            </table>
        </div>
        <?= view('partials/list_empty', ['pager' => $pager]) ?>
    <?php endif; ?>
</section>

<?= $this->endSection() ?>
