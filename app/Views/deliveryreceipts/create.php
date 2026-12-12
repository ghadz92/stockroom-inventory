<?= $this->extend('layout') ?>
<?= $this->section('content') ?>

<div class="crumb"><a href="<?= base_url('orders') ?>">Orders</a> / <a href="<?= base_url('orders/view/' . $order['OrderID']) ?>"><?= esc($order['PONumber']) ?></a> / Delivery receipt</div>
<div class="head">
    <div>
        <h1>Record delivery receipt</h1>
        <p>For purchase order <b><?= esc($order['PONumber']) ?></b> from <b><?= esc($order['SupplierName']) ?></b>.
            Copy what is written on the store's delivery receipt.</p>
    </div>
</div>

<div class="notice notice-info">
    <i class="bi bi-info-circle" aria-hidden="true"></i>
    <span>This only writes the receipt down. The stock goes up later: press <b>Receive</b> on the purchase order to accept the delivery, then review it for damaged goods.</span>
</div>

<form method="post" action="<?= base_url('delivery-receipts/save') ?>" class="panel">
    <?= csrf_field() ?>
    <input type="hidden" name="OrderID" value="<?= $order['OrderID'] ?>">

    <div class="panel-body form-grid">
        <div class="field">
            <label class="lbl" for="dr-no">DR no.</label>
            <input type="text" id="dr-no" name="DRNo" class="input" maxlength="50" required autofocus value="<?= esc(old('DRNo')) ?>">
        </div>
        <div class="field">
            <label class="lbl" for="dr-date">Date delivered</label>
            <input type="date" id="dr-date" name="DRDate" class="input" required value="<?= esc(old('DRDate', date('Y-m-d'))) ?>">
        </div>
        <div class="field">
            <label class="lbl" for="delivered-by">Delivered by (optional)</label>
            <input type="text" id="delivered-by" name="DeliveredBy" class="input" maxlength="100" placeholder="The store's driver or staff" value="<?= esc(old('DeliveredBy')) ?>">
        </div>
        <div class="field">
            <label class="lbl" for="remarks">Remarks (optional)</label>
            <input type="text" id="remarks" name="Remarks" class="input" maxlength="255" value="<?= esc(old('Remarks')) ?>">
        </div>
    </div>

    <div class="tbl-wrap">
        <table class="tbl tbl-cards cards-dr">
            <thead>
                <tr>
                    <th scope="col">Item code</th>
                    <th scope="col">Item</th>
                    <th scope="col" class="r">Ordered</th>
                    <th scope="col" class="r">Still to come</th>
                    <th scope="col" class="col-140">On this receipt</th>
                </tr>
            </thead>
            <tbody>
                <?php foreach ($details as $d): ?>
                    <tr>
                        <td class="num text-muted" data-label="Item code"><?= esc($d['ItemCode']) ?></td>
                        <td>
                            <?= esc($d['ItemName']) ?> <small class="text-muted"><?= esc($d['Unit']) ?></small>
                            <input type="hidden" name="ItemID[]" value="<?= $d['ItemID'] ?>">
                        </td>
                        <td class="num r" data-label="Ordered"><?= $d['QtyRequested'] ?></td>
                        <td class="num r" data-label="Still to come"><strong><?= $d['Left'] ?></strong></td>
                        <td class="ctl" data-label="On this receipt">
                            <input type="number" name="QtyDelivered[]" class="input num" min="0" max="<?= $d['Left'] ?>"
                                   aria-label="Quantity of <?= esc($d['ItemName'], 'attr') ?> on this receipt" value="<?= $d['Left'] ?>" required>
                        </td>
                    </tr>
                <?php endforeach; ?>
            </tbody>
        </table>
    </div>

    <div class="form-foot">
        <a href="<?= base_url('orders/view/' . $order['OrderID']) ?>" class="btn btn-line">Cancel</a>
        <button type="submit" class="btn btn-amber">Save delivery receipt</button>
    </div>
</form>

<?= $this->endSection() ?>
