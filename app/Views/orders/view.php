<?= $this->extend('layout') ?>
<?= $this->section('content') ?>

<div class="crumb"><a href="<?= base_url('orders') ?>">Orders</a> / <?= esc($order['PONumber']) ?></div>
<div class="head">
    <div>
        <h1>Purchase order <?= esc($order['PONumber']) ?></h1>
        <p>To <?= esc($order['SupplierName']) ?>, dated <?= esc(date('M j, Y', strtotime($order['PODate']))) ?>.</p>
    </div>
    <div class="head-actions">
        <a href="<?= base_url('orders/print/' . $order['OrderID']) ?>" class="btn btn-line" target="_blank" rel="noopener"><i class="bi bi-printer" aria-hidden="true"></i> Print PO</a>
        <?php if ($order['OrderStatus'] !== 'Received'): ?>
            <!-- The store's delivery receipt is written down first; the delivery is then received into stock -->
            <a href="<?= base_url('delivery-receipts/create/' . $order['OrderID']) ?>" class="btn btn-line"><i class="bi bi-file-earmark-check" aria-hidden="true"></i> Record delivery receipt</a>
            <a href="<?= base_url('acceptance/create/' . $order['OrderID']) ?>" class="btn btn-amber"><?= $order['OrderStatus'] === 'Partial' ? 'Receive next delivery' : 'Receive this delivery' ?> <i class="bi bi-arrow-right" aria-hidden="true"></i></a>
        <?php endif; ?>
    </div>
</div>

<div class="stack">
    <section class="panel" aria-label="Purchase order details">
        <dl class="details">
            <div><dt>PO date</dt><dd class="num"><?= esc(date('M j, Y', strtotime($order['PODate']))) ?></dd></div>
            <div><dt>Supplier</dt><dd><?= esc($order['SupplierName']) ?>
                <small class="text-muted d-block"><?= esc(implode(' · ', array_filter([$order['SupplierAddress'],
                    $order['SupplierTIN'] !== '' ? 'TIN ' . $order['SupplierTIN'] : '', $order['SupplierTel']]))) ?></small></dd></div>
            <div><dt>Mode of procurement</dt><dd><?= esc($order['ModeOfProcurement']) ?></dd></div>
            <div><dt>Purpose</dt><dd><?= $order['Purpose'] !== '' ? esc($order['Purpose']) : '<span class="text-muted">Not set</span>' ?></dd></div>
            <div><dt>Place of delivery</dt><dd><?= esc($order['PlaceOfDelivery']) ?>
                <?php if ($order['DeliveryTerm'] !== ''): ?><small class="text-muted d-block"><?= esc($order['DeliveryTerm']) ?></small><?php endif; ?></dd></div>
            <div><dt>Quote no.</dt><dd><?= $order['QuoteNo'] !== '' ? esc($order['QuoteNo']) : '<span class="text-muted">None</span>' ?>
                <?php if ($order['QuoteDate']): ?><small class="text-muted d-block">dated <?= esc(date('M j, Y', strtotime($order['QuoteDate']))) ?></small><?php endif; ?></dd></div>
            <div><dt>Date of delivery</dt><dd class="num"><?= $order['TargetDelivery'] ? esc(date('M j, Y', strtotime($order['TargetDelivery']))) : '<span class="text-muted">Not set</span>' ?></dd></div>
            <div><dt>Payment term</dt><dd><?= $order['Terms'] !== '' ? esc($order['Terms']) : '<span class="text-muted">Not set</span>' ?></dd></div>
            <div><dt>Total amount</dt><dd class="num">Php <?= number_format($total, 2) ?></dd></div>
            <div><dt>From PR</dt><dd><a href="<?= base_url('requests/view/' . $order['RequestID']) ?>">PR <?= esc($order['PRNumber']) ?></a>
                <small class="text-muted d-block">by <?= esc($order['Fullname']) ?>, <?= esc(date('M j, Y', strtotime($order['DateRequested']))) ?></small></dd></div>
            <div><dt>Signatories</dt><dd><?= esc($order['NotedBy'] ?: 'Not set') ?> <small class="text-muted">(noted)</small>
                <small class="d-block"><?= esc($order['ApprovedBy'] ?: 'Not set') ?> <span class="text-muted">(very truly yours)</span></small></dd></div>
            <div><dt>Status</dt><dd>
                <?php if ($order['OrderStatus'] === 'Received'): ?>
                    <span class="pill pill-ok">Received</span>
                <?php elseif ($order['OrderStatus'] === 'Partial'): ?>
                    <span class="pill pill-warn">Partly received</span>
                <?php else: ?>
                    <span class="pill pill-warn">Pending</span>
                <?php endif; ?>
            </dd></div>
        </dl>
    </section>

    <section class="panel" aria-labelledby="items-t">
        <div class="panel-h"><h2 id="items-t">Items ordered</h2></div>
        <div class="tbl-wrap">
            <table class="tbl">
                <thead>
                    <tr>
                        <th scope="col">#</th><th scope="col">Item</th><th scope="col">Category</th>
                        <th scope="col" class="r">Qty</th><th scope="col">Unit</th>
                        <th scope="col" class="r">Unit price</th><th scope="col" class="r">Extended price</th>
                    </tr>
                </thead>
                <tbody>
                    <?php foreach ($details as $i => $d): ?>
                        <tr>
                            <td class="num text-muted"><?= $i + 1 ?></td>
                            <td><?= esc($d['ItemName']) ?></td>
                            <td><?= esc($d['Category']) ?></td>
                            <td class="num r"><?= $d['QtyRequested'] ?></td>
                            <td><?= esc($d['Unit']) ?></td>
                            <td class="num r"><?= number_format($d['Price'], 2) ?>
                                <?php if ($d['QuotedPrice'] === null): ?><small class="text-muted d-block">estimate</small><?php endif; ?></td>
                            <td class="num r"><?= number_format($d['QtyRequested'] * $d['Price'], 2) ?></td>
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
