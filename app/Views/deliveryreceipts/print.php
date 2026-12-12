<?php
// A printable copy of the store's delivery receipt, as recorded in the system.
$long  = static fn ($date) => $date ? date('F j, Y', strtotime($date)) : '';
$blank = max(0, 8 - count($details));   // leave a few empty lines like a paper form
?>
<!doctype html>
<html lang="en">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Delivery Receipt <?= esc($receipt['DRNo']) ?></title>
    <style>
        @page { size: A4 portrait; margin: 12mm; }
        * { box-sizing: border-box; }
        body { margin: 0; background: #f2f0ec; color: #111; font: 13px/1.4 "Times New Roman", Times, serif; }
        .sheet { max-width: 210mm; margin: 24px auto; background: #fff; padding: 12mm; box-shadow: 0 2px 12px rgba(0,0,0,.08); }
        .bar { max-width: 210mm; margin: 16px auto 0; display: flex; gap: 8px; justify-content: flex-end; padding: 0 16px; font-family: Arial, sans-serif; }
        .bar a, .bar button { font: inherit; font-size: 14px; padding: 8px 16px; border-radius: 10px; border: 1px solid #c9c2b6; background: #fff; color: #111; cursor: pointer; text-decoration: none; }
        .bar button { background: #c8741e; border-color: #c8741e; color: #fff; }
        h1 { text-align: center; font-size: 20px; margin: 0 0 2px; text-decoration: underline; }
        .sub { text-align: center; margin: 0 0 14px; font-size: 12px; }
        table { width: 100%; border-collapse: collapse; }
        td, th { border: 1px solid #111; padding: 4px 8px; vertical-align: top; }
        th { text-align: center; vertical-align: middle; }
        .k { width: 110px; white-space: nowrap; }
        .c { text-align: center; }
        .blank td { height: 24px; }
        .sig td { border-top: 0; height: 90px; vertical-align: bottom; text-align: center; width: 50%; }
        .sig .line { border-top: 1px solid #111; margin: 0 24px; padding-top: 2px; font-weight: 700; }
        @media print { body { background: #fff; } .bar { display: none; } .sheet { margin: 0; padding: 0; box-shadow: none; max-width: none; } }
    </style>
</head>
<body>

<div class="bar">
    <a href="<?= base_url('delivery-receipts/view/' . $receipt['DRID']) ?>">Back</a>
    <button type="button" data-print>Print</button>
</div>

<main class="sheet">
    <h1>DELIVERY RECEIPT</h1>
    <p class="sub">Your Organization · Procurement Office</p>

    <table>
        <tr><td class="k">Supplier :</td><td><?= esc($receipt['SupplierName']) ?><?= $receipt['SupplierAddress'] !== '' ? '<br><small>' . esc($receipt['SupplierAddress']) . '</small>' : '' ?></td>
            <td class="k">DR No. :</td><td><b><?= esc($receipt['DRNo']) ?></b></td></tr>
        <tr><td class="k">P.O. No. :</td><td><?= esc($receipt['PONumber']) ?></td>
            <td class="k">Date :</td><td><?= esc($long($receipt['DRDate'])) ?></td></tr>
        <tr><td class="k">Delivered by :</td><td colspan="3"><?= esc($receipt['DeliveredBy']) ?></td></tr>
    </table>

    <table style="border-top:0;">
        <thead>
            <tr>
                <th style="width:60px;">No.</th>
                <th style="width:90px;">Item code</th>
                <th>Description</th>
                <th style="width:70px;">Unit</th>
                <th style="width:90px;">Quantity</th>
            </tr>
        </thead>
        <tbody>
            <?php foreach ($details as $i => $d): ?>
                <tr>
                    <td class="c"><?= $i + 1 ?></td>
                    <td class="c"><?= esc($d['ItemCode']) ?></td>
                    <td><?= esc($d['ItemName']) ?></td>
                    <td class="c"><?= esc($d['Unit']) ?></td>
                    <td class="c"><?= $d['QtyDelivered'] ?></td>
                </tr>
            <?php endforeach; ?>
            <?php for ($i = 0; $i < $blank; $i++): ?>
                <tr class="blank"><td></td><td></td><td></td><td></td><td></td></tr>
            <?php endfor; ?>
            <?php if ($receipt['Remarks'] !== '' && $receipt['Remarks'] !== null): ?>
                <tr><td colspan="5"><b>Remarks:</b> <?= esc($receipt['Remarks']) ?></td></tr>
            <?php endif; ?>
            <tr class="sig">
                <td colspan="3">Delivered by<div class="line"><?= esc($receipt['DeliveredBy']) ?: '&nbsp;' ?></div>Signature over printed name</td>
                <td colspan="2">Received by<div class="line">&nbsp;</div>Signature over printed name / Date</td>
            </tr>
        </tbody>
    </table>
</main>

<script src="<?= base_url('js/print.js') ?>"></script>
</body>
</html>
