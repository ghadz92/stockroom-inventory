<?= $this->extend('layout') ?>
<?= $this->section('content') ?>

<div class="crumb"><a href="<?= base_url('orders') ?>">Orders</a> / <a href="<?= base_url('orders/view/' . $order['OrderID']) ?>"><?= esc($order['PONumber']) ?></a> / Receive delivery</div>
<div class="head">
    <div>
        <h1><?= $order['OrderStatus'] === 'Partial' ? 'Receive next delivery' : 'Receive delivery' ?></h1>
        <p>For purchase order <b><?= esc($order['PONumber']) ?></b> from <b><?= esc($order['SupplierName']) ?></b>.
            Only what is still to come is listed.</p>
    </div>
</div>

<?php if (! empty($receipt)): ?>
    <div class="notice notice-info">
        <i class="bi bi-receipt" aria-hidden="true"></i>
        <span>Filled in from delivery receipt <b><?= esc($receipt['DRNo']) ?></b>. Check it against what actually arrived before saving.</span>
    </div>
<?php endif; ?>

<div class="notice notice-info">
    <i class="bi bi-info-circle" aria-hidden="true"></i>
    <span>Enter only what arrived in this delivery. Put <b>0</b> for items that did not come yet; the order stays open for them.
        The stock is <b>not</b> changed yet: next you review the delivery for damaged goods, and the good items are then added to the stockroom.</span>
</div>

<form method="post" action="<?= base_url('acceptance/save') ?>" class="panel">
    <?= csrf_field() ?>
    <input type="hidden" name="OrderID" value="<?= $order['OrderID'] ?>">
    <?php if (! empty($receipt)): ?>
        <input type="hidden" name="DRID" value="<?= (int) $receipt['DRID'] ?>">
    <?php endif; ?>

    <div class="panel-body form-grid">
        <div class="field">
            <label class="lbl" for="accept-date">Date delivered</label>
            <input type="date" id="accept-date" name="AcceptanceDate" class="input" required value="<?= esc(old('AcceptanceDate', date('Y-m-d'))) ?>">
        </div>
        <div class="field">
            <label class="lbl" for="dr-no">Delivery # (DR no.)</label>
            <input type="text" id="dr-no" name="DeliveryNo" class="input" maxlength="50" aria-describedby="dr-help" value="<?= esc(old('DeliveryNo', $receipt['DRNo'] ?? '')) ?>">
            <div class="help" id="dr-help">The number on the supplier's delivery receipt.</div>
        </div>
        <div class="field">
            <label class="lbl" for="remarks">Remarks (optional)</label>
            <input type="text" id="remarks" name="Remarks" class="input" maxlength="255" placeholder="For example: 2 boxes short" value="<?= esc(old('Remarks')) ?>">
        </div>
    </div>

    <div class="tbl-wrap">
        <table class="tbl tbl-cards cards-acc">
            <thead>
                <tr>
                    <th scope="col">Item code</th>
                    <th scope="col">Item</th>
                    <th scope="col" class="r">Ordered</th>
                    <th scope="col" class="r">Already in</th>
                    <th scope="col" class="r">Still to come</th>
                    <th scope="col" class="col-140">Delivered now</th>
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
                        <td class="num r" data-label="Already in"><?= $d['Received'] ?></td>
                        <td class="num r" data-label="Still to come"><strong><?= $d['Left'] ?></strong></td>
                        <td class="ctl" data-label="Delivered now">
                            <input type="number" name="QtyAccepted[]" class="input num" min="0" max="<?= $d['Left'] ?>"
                                   aria-label="Quantity of <?= esc($d['ItemName'], 'attr') ?> in this delivery"
                                   value="<?= $d['Suggested'] ?? $d['Left'] ?>" required>
                        </td>
                    </tr>
                <?php endforeach; ?>
            </tbody>
        </table>
    </div>

    <div class="form-foot">
        <a href="<?= base_url('orders/view/' . $order['OrderID']) ?>" class="btn btn-line">Cancel</a>
        <button type="submit" class="btn btn-amber">Accept delivery</button>
    </div>
</form>

<?= $this->endSection() ?>
