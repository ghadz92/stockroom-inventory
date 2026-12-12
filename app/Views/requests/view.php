<?= $this->extend('layout') ?>
<?= $this->section('content') ?>

<?php $isAdmin = session()->get('UserType') === 'Admin'; ?>

<div class="crumb"><a href="<?= base_url('requests') ?>">Requests</a> / PR <?= esc($request['PRNumber']) ?></div>
<div class="head">
    <div>
        <h1>PR <?= esc($request['PRNumber']) ?></h1>
        <p>Filed by <?= esc($request['Fullname']) ?> on <?= esc(date('M j, Y', strtotime($request['DateRequested']))) ?>.</p>
    </div>

    <!-- The next step for this request. Purchase orders are for the Admin only. -->
    <div class="head-actions">
        <a href="<?= base_url('requests/print/' . $request['RequestID']) ?>" class="btn btn-line" target="_blank" rel="noopener"><i class="bi bi-printer" aria-hidden="true"></i> Print</a>
        <?php if ($isAdmin): ?>
            <?php if ($request['OrderID']): ?>
                <a href="<?= base_url('orders/view/' . $request['OrderID']) ?>" class="btn btn-line">View <?= esc($request['PONumber']) ?></a>
            <?php else: ?>
                <a href="<?= base_url('orders/create/' . $request['RequestID']) ?>" class="btn btn-amber">Create PO <i class="bi bi-arrow-right" aria-hidden="true"></i></a>
            <?php endif; ?>
        <?php endif; ?>
    </div>
</div>

<div class="stack">
    <section class="panel" aria-label="Request details">
        <dl class="details">
            <div><dt>Requested by</dt><dd><?= esc($request['Fullname']) ?></dd></div>
            <div><dt>Date requested</dt><dd class="num"><?= esc(date('M j, Y', strtotime($request['DateRequested']))) ?></dd></div>
            <div><dt>Status</dt><dd>
                <?php if (! $request['OrderID']): ?>
                    <span class="pill pill-idle">No PO yet</span>
                <?php elseif ($request['OrderStatus'] === 'Received'): ?>
                    <span class="pill pill-ok">Received</span>
                <?php elseif ($request['OrderStatus'] === 'Partial'): ?>
                    <span class="pill pill-warn">Partly received</span>
                <?php else: ?>
                    <span class="pill pill-warn">Ordered</span>
                <?php endif; ?>
            </dd></div>
            <div><dt>Total amount</dt><dd class="num">Php <?= number_format($total, 2) ?></dd></div>
            <?php if ($request['OrderID']): ?>
                <div><dt>Purchase order</dt><dd><?= esc($request['PONumber']) ?></dd></div>
            <?php endif; ?>
            <?php if ($request['Purpose'] !== ''): ?>
                <div><dt>Purpose</dt><dd><?= esc($request['Purpose']) ?></dd></div>
            <?php endif; ?>
            <?php if ($request['ApprovedBy'] !== ''): ?>
                <div><dt>Approved by</dt><dd><?= esc($request['ApprovedBy']) ?></dd></div>
            <?php endif; ?>
        </dl>
    </section>

    <section class="panel" aria-labelledby="items-t">
        <div class="panel-h"><h2 id="items-t">Items requested</h2></div>
        <div class="tbl-wrap">
            <table class="tbl">
                <thead>
                    <tr>
                        <th scope="col">#</th><th scope="col">Source</th><th scope="col">Item</th>
                        <th scope="col" class="r">Qty</th><th scope="col">Unit</th>
                        <th scope="col" class="r">Price</th><th scope="col" class="r">Total</th>
                    </tr>
                </thead>
                <tbody>
                    <?php foreach ($details as $i => $d): ?>
                        <tr>
                            <td class="num text-muted"><?= $i + 1 ?></td>
                            <td><?= esc($d['Source']) ?></td>
                            <td><?= esc($d['ItemName']) ?> <small class="text-muted"><?= esc($d['Category']) ?></small></td>
                            <td class="num r"><?= $d['QtyRequested'] ?></td>
                            <td><?= esc($d['Unit']) ?></td>
                            <td class="num r"><?= number_format($d['UnitPrice'], 2) ?></td>
                            <td class="num r"><?= number_format($d['QtyRequested'] * $d['UnitPrice'], 2) ?></td>
                        </tr>
                    <?php endforeach; ?>
                </tbody>
                <tfoot>
                    <tr><th scope="row" colspan="6" class="r">Grand total</th><td class="num r"><strong>Php <?= number_format($total, 2) ?></strong></td></tr>
                </tfoot>
            </table>
        </div>
    </section>
</div>

<?= $this->endSection() ?>
