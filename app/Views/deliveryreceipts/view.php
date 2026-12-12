<?= $this->extend('layout') ?>
<?= $this->section('content') ?>

<div class="crumb"><a href="<?= base_url('delivery-receipts') ?>">Delivery receipts</a> / <?= esc($receipt['DRNo']) ?></div>
<div class="head">
    <div>
        <h1>Delivery receipt <?= esc($receipt['DRNo']) ?></h1>
        <p>From <?= esc($receipt['SupplierName']) ?>, delivered <?= esc(date('M j, Y', strtotime($receipt['DRDate']))) ?>.</p>
    </div>
    <div class="head-actions">
        <a href="<?= base_url('delivery-receipts/print/' . $receipt['DRID']) ?>" class="btn btn-line" target="_blank" rel="noopener"><i class="bi bi-printer" aria-hidden="true"></i> Print</a>
        <?php if (! $acceptance && $receipt['OrderStatus'] !== 'Received'): ?>
            <a href="<?= base_url('acceptance/create/' . $receipt['OrderID'] . '?dr=' . $receipt['DRID']) ?>" class="btn btn-amber">Receive this delivery <i class="bi bi-arrow-right" aria-hidden="true"></i></a>
        <?php endif; ?>
    </div>
</div>

<div class="stack max-form">
    <section class="panel" aria-label="Delivery receipt details">
        <dl class="details">
            <div><dt>DR no.</dt><dd><?= esc($receipt['DRNo']) ?></dd></div>
            <div><dt>Date delivered</dt><dd class="num"><?= esc(date('M j, Y', strtotime($receipt['DRDate']))) ?></dd></div>
            <div><dt>Purchase order</dt><dd><a href="<?= base_url('orders/view/' . $receipt['OrderID']) ?>"><?= esc($receipt['PONumber']) ?></a></dd></div>
            <div><dt>Supplier</dt><dd><?= esc($receipt['SupplierName']) ?></dd></div>
            <div><dt>Delivered by</dt><dd><?= $receipt['DeliveredBy'] !== '' ? esc($receipt['DeliveredBy']) : '<span class="text-muted">Not set</span>' ?></dd></div>
            <div><dt>Remarks</dt><dd><?= $receipt['Remarks'] !== '' && $receipt['Remarks'] !== null ? esc($receipt['Remarks']) : '<span class="text-muted">None</span>' ?></dd></div>
            <div><dt>Recorded by</dt><dd><?= esc($receipt['Fullname']) ?></dd></div>
            <div><dt>Accepted / in stock</dt><dd>
                <?php if ($acceptance): ?>
                    <a href="<?= base_url('acceptance/view/' . $acceptance['AcceptanceID']) ?>">Accepted on <?= esc(date('M j, Y', strtotime($acceptance['AcceptanceDate']))) ?></a>
                    <?php if ($acceptance['ReviewStatus'] === 'Pending'): ?><span class="pill pill-warn ms-1">Awaiting review</span><?php elseif ($acceptance['AllDamaged']): ?><span class="pill pill-low ms-1">All damaged</span><?php else: ?><span class="pill pill-ok ms-1">In stock</span><?php endif; ?>
                <?php else: ?>
                    <span class="pill pill-warn">Not yet</span>
                <?php endif; ?>
            </dd></div>
        </dl>
    </section>

    <section class="panel" aria-labelledby="items-t">
        <div class="panel-h"><h2 id="items-t">Items on this receipt</h2></div>
        <div class="tbl-wrap">
            <table class="tbl">
                <thead><tr><th scope="col">Item code</th><th scope="col">Item</th><th scope="col" class="r">Quantity</th><th scope="col">Unit</th></tr></thead>
                <tbody>
                    <?php foreach ($details as $d): ?>
                        <tr>
                            <td class="num text-muted"><?= esc($d['ItemCode']) ?></td>
                            <td><?= esc($d['ItemName']) ?></td>
                            <td class="num r"><?= $d['QtyDelivered'] ?></td>
                            <td><?= esc($d['Unit']) ?></td>
                        </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
        </div>
    </section>
</div>

<?= $this->endSection() ?>
