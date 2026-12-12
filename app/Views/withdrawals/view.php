<?= $this->extend('layout') ?>
<?= $this->section('content') ?>

<?php $no = wd_no($withdrawal['WithdrawalID']); ?>
<div class="crumb"><a href="<?= base_url('withdrawals') ?>">Withdrawals</a> / <?= $no ?></div>
<div class="head">
    <div>
        <h1>Material withdrawal</h1>
        <p>Items taken out of the stockroom, and how many were on hand at the time.</p>
    </div>
    <div class="head-actions">
        <a href="<?= base_url('withdrawals/print/' . $withdrawal['WithdrawalID']) ?>" class="btn btn-line" target="_blank" rel="noopener"><i class="bi bi-printer" aria-hidden="true"></i> Print</a>
    </div>
</div>

<!-- One card, read top to bottom: who and when, what went out, why, and its status -->
<section class="panel slip max-form" aria-label="Withdrawal <?= $no ?>">
    <dl class="slip-grid">
        <div><dt>Withdrawal No.</dt><dd><strong><?= $no ?></strong></dd></div>
        <div><dt>Date</dt><dd><?= esc(date('F j, Y', strtotime($withdrawal['ReleaseDate']))) ?></dd></div>
        <div><dt>Withdrawn by</dt><dd><?= esc($withdrawal['Fullname']) ?></dd></div>
        <div><dt>Released by</dt><dd><?= esc($withdrawal['ReleasedByName'] ?? '—') ?></dd></div>
    </dl>

    <div class="slip-items">
        <table class="tbl tbl-fit">
            <thead><tr><th scope="col">Item</th><th scope="col" class="r">Stock</th><th scope="col" class="r">Withdraw qty</th></tr></thead>
            <tbody>
                <?php foreach ($details as $d): ?>
                    <tr>
                        <td><?= esc($d['ItemName']) ?><?php if ($d['ItemCode'] !== ''): ?> <small class="text-muted">(<?= esc($d['ItemCode']) ?>)</small><?php endif; ?></td>
                        <!-- on hand just before this withdrawal; "—" if it was never recorded -->
                        <td class="num r"><?= $d['StockBefore'] === null ? '—' : $d['StockBefore'] . ' ' . esc($d['Unit']) ?></td>
                        <td class="num r"><?= $d['QtyReleased'] . ' ' . esc($d['Unit']) ?></td>
                    </tr>
                <?php endforeach; ?>
            </tbody>
        </table>
    </div>

    <dl class="slip-foot">
        <div><dt>Purpose</dt><dd><?= esc($withdrawal['Purpose']) ?></dd></div>
        <!-- saving a withdrawal releases it at once, so every saved one is released -->
        <div><dt>Status</dt><dd><span class="pill pill-ok">Released / Withdrawn</span></dd></div>
    </dl>
</section>

<?= $this->endSection() ?>
