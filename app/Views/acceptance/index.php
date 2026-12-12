<?= $this->extend('layout') ?>
<?= $this->section('content') ?>

<div class="head">
    <div>
        <h1>Deliveries received</h1>
        <p>A delivery is received against a purchase order. Open <a href="<?= base_url('orders') ?>">Orders</a> and press Receive.</p>
    </div>
</div>

<section class="panel" aria-labelledby="list-title">
    <h2 class="vh" id="list-title">Delivery list</h2>

    <?php if (empty($acceptances) && ! $pager['filtered']): ?>
        <div class="empty"><strong>No deliveries received yet.</strong>When a delivery arrives, press Receive on its purchase order.</div>
    <?php else: ?>
        <?= view('partials/list_toolbar', ['table' => '#acceptanceTable', 'pager' => $pager, 'placeholder' => 'PO number, DR no., supplier or remark', 'export' => base_url('acceptance/export')]) ?>

        <div class="tbl-wrap">
            <table class="tbl" id="acceptanceTable">
                <thead>
                    <tr>
                        <th scope="col">PO number</th>
                        <th scope="col">Supplier</th>
                        <th scope="col">Delivery #</th>
                        <th scope="col">Date received</th>
                        <th scope="col">Remarks</th>
                        <th scope="col">Status</th>
                        <th scope="col"><span class="vh">Actions</span></th>
                    </tr>
                </thead>
                <tbody>
                    <?php foreach ($acceptances as $a): ?>
                        <tr data-year="<?= esc(substr($a['AcceptanceDate'], 0, 4), 'attr') ?>"
                            data-month="<?= esc(substr($a['AcceptanceDate'], 5, 2), 'attr') ?>">
                            <td><a href="<?= base_url('acceptance/view/' . $a['AcceptanceID']) ?>"><?= esc($a['PONumber']) ?></a></td>
                            <td><?= esc($a['SupplierName']) ?></td>
                            <td class="num"><?= esc($a['DeliveryNo']) ?></td>
                            <td class="num"><?= esc(date('M j, Y', strtotime($a['AcceptanceDate']))) ?></td>
                            <td class="text-muted"><?= esc($a['Remarks']) ?></td>
                            <td><?php if ($a['ReviewStatus'] === 'Pending'): ?><span class="pill pill-warn">Awaiting review</span><?php elseif ($a['AllDamaged']): ?><span class="pill pill-low">All damaged</span><?php else: ?><span class="pill pill-ok">In stock</span><?php endif; ?></td>
                            <td class="r">
                                <?php if ($a['ReviewStatus'] === 'Pending'): ?>
                                    <a href="<?= base_url('acceptance/review/' . $a['AcceptanceID']) ?>" class="btn btn-amber btn-sm">Review</a>
                                <?php endif; ?>
                                <a href="<?= base_url('acceptance/view/' . $a['AcceptanceID']) ?>" class="btn btn-line btn-sm">View</a>
                            </td>
                        </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
        </div>
        <?= view('partials/list_empty', ['pager' => $pager]) ?>
    <?php endif; ?>
</section>

<?= $this->endSection() ?>
