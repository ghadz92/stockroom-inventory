<?= $this->extend('layout') ?>
<?= $this->section('content') ?>

<div class="head">
    <div>
        <h1>Delivery receipts</h1>
        <p>The receipt the store hands over when it delivers a purchase order. Writing one down does not change the stock; accept and review the delivery on <a href="<?= base_url('acceptance') ?>">Acceptance</a> for that. To add one, open <a href="<?= base_url('orders') ?>">Orders</a> and press Record delivery receipt.</p>
    </div>
</div>

<section class="panel" aria-labelledby="list-title">
    <h2 class="vh" id="list-title">Delivery receipt list</h2>

    <?php if (empty($receipts) && ! $pager['filtered']): ?>
        <div class="empty"><strong>No delivery receipts yet.</strong>When the store delivers, open the purchase order and press Record delivery receipt.</div>
    <?php else: ?>
        <?= view('partials/list_toolbar', ['table' => '#drTable', 'pager' => $pager, 'placeholder' => 'DR no., PO number, supplier or remark', 'export' => base_url('delivery-receipts/export')]) ?>

        <div class="tbl-wrap">
            <table class="tbl" id="drTable">
                <thead>
                    <tr>
                        <th scope="col">DR no.</th>
                        <th scope="col">Date</th>
                        <th scope="col">PO number</th>
                        <th scope="col">Supplier</th>
                        <th scope="col">Delivered by</th>
                        <th scope="col">Remarks</th>
                        <th scope="col"><span class="vh">Actions</span></th>
                    </tr>
                </thead>
                <tbody>
                    <?php foreach ($receipts as $r): ?>
                        <tr data-year="<?= esc(substr($r['DRDate'], 0, 4), 'attr') ?>"
                            data-month="<?= esc(substr($r['DRDate'], 5, 2), 'attr') ?>">
                            <td><a href="<?= base_url('delivery-receipts/view/' . $r['DRID']) ?>"><?= esc($r['DRNo']) ?></a><?php if ($r['AllDamaged']): ?> <span class="pill pill-low ms-1">All damaged</span><?php endif; ?></td>
                            <td class="num"><?= esc(date('M j, Y', strtotime($r['DRDate']))) ?></td>
                            <td><a href="<?= base_url('orders/view/' . $r['OrderID']) ?>"><?= esc($r['PONumber']) ?></a></td>
                            <td><?= esc($r['SupplierName']) ?></td>
                            <td><?= esc($r['DeliveredBy']) ?></td>
                            <td class="text-muted"><?= esc($r['Remarks']) ?></td>
                            <td class="r"><a href="<?= base_url('delivery-receipts/view/' . $r['DRID']) ?>" class="btn btn-line btn-sm">View</a></td>
                        </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
        </div>
        <?= view('partials/list_empty', ['pager' => $pager]) ?>
    <?php endif; ?>
</section>

<?= $this->endSection() ?>
