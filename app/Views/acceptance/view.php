<?= $this->extend('layout') ?>
<?= $this->section('content') ?>

<div class="crumb"><a href="<?= base_url('acceptance') ?>">Acceptance</a> / <?= esc($acceptance['PONumber']) ?></div>
<div class="head">
    <div>
        <h1>Delivery for <?= esc($acceptance['PONumber']) ?></h1>
        <p>From <?= esc($acceptance['SupplierName']) ?>, received <?= esc(date('M j, Y', strtotime($acceptance['AcceptanceDate']))) ?>.</p>
    </div>
    <?php if ($acceptance['ReviewStatus'] === 'Pending'): ?>
        <div class="head-actions">
            <a href="<?= base_url('acceptance/review/' . $acceptance['AcceptanceID']) ?>" class="btn btn-amber">Review this delivery <i class="bi bi-arrow-right" aria-hidden="true"></i></a>
        </div>
    <?php elseif (in_array('Damaged', array_column($details, 'ItemCondition'), true)): ?>
        <div class="head-actions">
            <a href="<?= base_url('acceptance/damage/' . $acceptance['AcceptanceID']) ?>" class="btn btn-line"><i class="bi bi-printer" aria-hidden="true"></i> Print damage report</a>
        </div>
    <?php endif; ?>
</div>

<?php if ($acceptance['ReviewStatus'] === 'Pending'): ?>
    <div class="notice notice-info"><i class="bi bi-hourglass-split" aria-hidden="true"></i>
        <span>This delivery is waiting for review. Its items are not in the stockroom yet.</span></div>
<?php endif; ?>

<div class="stack max-form">
    <section class="panel" aria-label="Delivery details">
        <dl class="details">
            <div><dt>Supplier</dt><dd><?= esc($acceptance['SupplierName']) ?></dd></div>
            <div><dt>Delivery # (DR no.)</dt><dd><?= $acceptance['DeliveryNo'] !== '' ? esc($acceptance['DeliveryNo']) : '<span class="text-muted">None</span>' ?></dd></div>
            <div><dt>Date received</dt><dd class="num"><?= esc(date('M j, Y', strtotime($acceptance['AcceptanceDate']))) ?></dd></div>
            <div><dt>Remarks</dt><dd><?= $acceptance['Remarks'] !== '' && $acceptance['Remarks'] !== null ? esc($acceptance['Remarks']) : '<span class="text-muted">None</span>' ?></dd></div>
        </dl>
    </section>

    <section class="panel" aria-labelledby="items-t">
        <div class="panel-h"><h2 id="items-t">Items delivered</h2></div>
        <div class="tbl-wrap">
            <table class="tbl">
                <thead><tr><th scope="col">Item code</th><th scope="col">Item</th><th scope="col" class="r">Quantity</th><th scope="col">Unit</th><th scope="col">Condition</th></tr></thead>
                <tbody>
                    <?php foreach ($details as $d): ?>
                        <tr>
                            <td class="num text-muted"><?= esc($d['ItemCode']) ?></td>
                            <td><?= esc($d['ItemName']) ?></td>
                            <td class="num r"><?= $d['QtyAccepted'] ?></td>
                            <td><?= esc($d['Unit']) ?></td>
                            <td>
                                <?php if ($d['ItemCondition'] === 'Damaged'): ?>
                                    <span class="pill pill-low">Damaged, not added to stock</span>
                                    <?php if ($d['DamageNote'] !== ''): ?><div class="text-muted"><?= esc($d['DamageNote']) ?></div><?php endif; ?>
                                <?php elseif ($d['ItemCondition'] === 'Pending'): ?>
                                    <span class="pill pill-warn">Awaiting review</span>
                                <?php else: ?>
                                    <span class="pill pill-ok"><?= esc($d['ItemCondition']) ?></span>
                                <?php endif; ?>
                            </td>
                        </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
        </div>
    </section>
</div>

<?= $this->endSection() ?>
