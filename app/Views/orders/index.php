<?= $this->extend('layout') ?>
<?= $this->section('content') ?>

<div class="head">
    <div>
        <h1>Purchase orders</h1>
        <p>A purchase order is made from a request. Open <a href="<?= base_url('requests') ?>">Requests</a> and press Create PO.</p>
    </div>
</div>

<section class="panel" aria-labelledby="list-title">
    <h2 class="vh" id="list-title">Purchase order list</h2>

    <?php if (empty($orders) && ! $pager['filtered']): ?>
        <div class="empty"><strong>No purchase orders yet.</strong>Create one from a request on the Requests page.</div>
    <?php else: ?>
        <!-- Type a PO number, a supplier, a name or a status such as "Pending" -->
        <?= view('partials/list_toolbar', ['table' => '#orderTable', 'pager' => $pager, 'placeholder' => 'PO number, supplier, person or status', 'export' => base_url('orders/export')]) ?>

        <div class="tbl-wrap">
            <table class="tbl" id="orderTable">
                <thead>
                    <tr>
                        <th scope="col">PO number</th>
                        <th scope="col">PO date</th>
                        <th scope="col">Supplier</th>
                        <th scope="col">From request of</th>
                        <th scope="col">Status</th>
                        <th scope="col"><span class="vh">Actions</span></th>
                    </tr>
                </thead>
                <tbody>
                    <?php foreach ($orders as $o): ?>
                        <tr data-year="<?= esc(substr($o['PODate'], 0, 4), 'attr') ?>"
                            data-month="<?= esc(substr($o['PODate'], 5, 2), 'attr') ?>">
                            <td><a href="<?= base_url('orders/view/' . $o['OrderID']) ?>"><?= esc($o['PONumber']) ?></a></td>
                            <td class="num"><?= esc(date('M j, Y', strtotime($o['PODate']))) ?></td>
                            <td><?= esc($o['SupplierName']) ?></td>
                            <td><?= esc($o['Fullname']) ?></td>
                            <td>
                                <?php if ($o['OrderStatus'] === 'Received'): ?>
                                    <span class="pill pill-ok">Received</span>
                                <?php elseif ($o['OrderStatus'] === 'Partial'): ?>
                                    <span class="pill pill-warn">Partly received</span>
                                <?php else: ?>
                                    <span class="pill pill-warn">Pending</span>
                                <?php endif; ?>
                                <?php if ($o['AllDamaged']): ?><span class="pill pill-low ms-1" title="Everything delivered so far arrived damaged">All damaged</span><?php endif; ?>
                                <?php if (\App\Models\OrderModel::isLate($o)): ?>
                                    <span class="pill pill-low ms-1" title="Ordered more than <?= \App\Models\OrderModel::LATE_AFTER_DAYS ?> days ago and not fully received">Late?</span>
                                <?php endif; ?>
                            </td>
                            <td class="r">
                                <!-- The one thing to do next is the filled button -->
                                <?php if ($o['OrderStatus'] !== 'Received'): ?>
                                    <a href="<?= base_url('acceptance/create/' . $o['OrderID']) ?>" class="btn btn-amber btn-sm">Receive</a>
                                <?php else: ?>
                                    <a href="<?= base_url('orders/view/' . $o['OrderID']) ?>" class="btn btn-line btn-sm">View</a>
                                <?php endif; ?>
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
