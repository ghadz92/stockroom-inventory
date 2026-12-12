<?php
// The college's official Purchase Order form (Procurement Office), filled in from this PO.
$long = static fn ($date) => $date ? date('F j, Y', strtotime($date)) : '';
$blank = max(0, 3 - count($details));   // the paper leaves room for a few more lines
?>
<!doctype html>
<html lang="en">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Purchase Order <?= esc($order['PONumber']) ?></title>
    <style>
        @page { size: A4 portrait; margin: 12mm; }
        * { box-sizing: border-box; }
        body { margin: 0; background: #f2f0ec; color: #111; font: 12.5px/1.35 "Times New Roman", Times, serif; }
        .sheet { max-width: 210mm; margin: 24px auto; background: #fff; padding: 12mm; box-shadow: 0 2px 12px rgba(0,0,0,.08); }
        .bar { max-width: 210mm; margin: 16px auto 0; display: flex; gap: 8px; justify-content: flex-end; padding: 0 16px;
               font-family: Arial, sans-serif; }
        .bar a, .bar button { font: inherit; font-size: 14px; padding: 8px 16px; border-radius: 10px; border: 1px solid #c9c2b6; background: #fff; color: #111; cursor: pointer; text-decoration: none; }
        .bar button { background: #c8741e; border-color: #c8741e; color: #fff; }

        .top { display: grid; grid-template-columns: 1fr auto; gap: 12px; align-items: start; }
        .letterhead { display: flex; align-items: center; gap: 10px; font-family: Arial, sans-serif; font-size: 11px; line-height: 1.3; }
        .letterhead img { height: 54px; width: auto; }
        .letterhead strong { display: block; font-size: 13px; }
        .letterhead .office { font-weight: 700; font-size: 12px; margin-top: 2px; }
        /* An empty box for the office's RECEIVED rubber stamp, as on the paper copy */
        .stamp { width: 62mm; border: 2px solid #1d4f9c; color: #1d4f9c; font-family: Arial, sans-serif; padding: 4px 8px 6px; }
        .stamp b { display: block; text-align: center; font-size: 17px; letter-spacing: 2px; }
        .stamp div { font-size: 11px; margin-top: 6px; }
        h1 { text-align: center; font-size: 18px; margin: 12px 0 2px; text-decoration: underline; }
        h2 { text-align: center; font-size: 15px; margin: 0 0 10px; text-decoration: underline; font-weight: 700; }

        table { width: 100%; border-collapse: collapse; }
        td, th { border: 1px solid #1d6b3a; padding: 3px 6px; vertical-align: top; }   /* the paper form has green lines */
        th { font-weight: 700; text-align: center; vertical-align: middle; }
        .k { width: 90px; white-space: nowrap; }
        .k2 { width: 150px; white-space: nowrap; }
        .n { text-align: right; white-space: nowrap; font-variant-numeric: tabular-nums; }
        .c { text-align: center; }
        .b { font-weight: 700; }
        .small { font-size: 11px; }
        .supply { font-weight: 700; font-style: italic; }
        .blank td { height: 24px; }
        .clause { padding: 10px 8px; text-indent: 36px; font-style: italic; }
        .sig { border-top: 0; height: 120px; vertical-align: bottom; text-align: center; width: 50%; }
        .sig .name { font-weight: 700; text-decoration: underline; text-transform: uppercase; }
        .lead { text-align: left; font-weight: 700; display: block; margin-bottom: 52px; }
        .conf td { height: 70px; vertical-align: bottom; }
        @media print {
            body { background: #fff; }
            .bar { display: none; }
            .sheet { margin: 0; padding: 0; box-shadow: none; max-width: none; }
        }
    </style>
</head>
<body>

<div class="bar">
    <a href="<?= base_url('orders/view/' . $order['OrderID']) ?>">Back</a>
    <button type="button" data-print>Print</button>
</div>

<main class="sheet">
    <div class="top">
        <div class="letterhead">
            <?php if (is_file(FCPATH . 'img/org-logo.png')): ?>
                <img src="<?= base_url('img/org-logo.png') ?>" alt="">
            <?php endif; ?>
            <div>
                <strong>YOUR ORGANIZATION</strong>
                Street, City, Province<br>
                Tel: 000-000-0000 · Website: www.example.com
                <div class="office">PROCUREMENT OFFICE</div>
            </div>
        </div>
        <div class="stamp" aria-label="Space for the RECEIVED stamp">
            <b>RECEIVED</b>
            <div>DATE: ____________ TIME: _______</div>
            <div>BY: ______________________</div>
        </div>
    </div>

    <h1>PURCHASE ORDER</h1>
    <h2>YOUR ORGANIZATION</h2>

    <table>
        <tr><td class="k">Supplier :</td><td><?= esc($order['SupplierName']) ?></td><td class="k2">P.O. No. :</td><td class="b"><?= esc($order['PONumber']) ?></td></tr>
        <tr><td class="k">Address :</td><td><?= esc($order['SupplierAddress']) ?></td><td class="k2">Date :</td><td><?= esc($long($order['PODate'])) ?></td></tr>
        <tr><td class="k">TIN :</td><td><?= esc($order['SupplierTIN']) ?></td><td class="k2">Mode of Procurement :</td><td><?= esc($order['ModeOfProcurement']) ?></td></tr>
        <tr><td class="k">Tel.No.</td><td><?= esc($order['SupplierTel']) ?></td><td class="k2">SEC Reg. No.</td><td><?= esc($order['SupplierSEC']) ?></td></tr>
        <tr><td class="k">Purpose:</td><td><?= esc($order['Purpose']) ?></td><td class="k2">DTI Reg. No.</td><td><?= esc($order['SupplierDTI']) ?></td></tr>
        <tr><td colspan="4">Gentlemen:<br>
            <span style="padding-left:80px;">Please furnish this Office the following articles subject to the terms and conditions contained herein:</span></td></tr>
        <tr>
            <td colspan="2">Place of Delivery : <?= esc($order['PlaceOfDelivery']) ?><br>Date of Delivery : <?= esc($long($order['TargetDelivery'])) ?></td>
            <td colspan="2">Delivery Term : <?= esc($order['DeliveryTerm']) ?><br>Payment Term : <span class="small"><?= esc($order['Terms']) ?></span></td>
        </tr>
    </table>

    <table style="border-top:0; table-layout:fixed;">
        <thead>
            <tr>
                <th style="width:64px;">Stock/ Property No.</th>
                <th style="width:50px;">Unit</th>
                <th>Description</th>
                <th style="width:62px;">Quantity</th>
                <th style="width:78px;">Unit Cost</th>
                <th style="width:88px;">Amount</th>
            </tr>
        </thead>
        <tbody>
            <tr><td colspan="6" class="supply">Supply and Delivery of the Following:</td></tr>
            <?php foreach ($details as $i => $d): ?>
                <tr>
                    <td class="c"><?= esc($d['ItemCode'] !== '' ? $d['ItemCode'] : $i + 1) ?></td>
                    <td class="c"><?= esc($d['Unit']) ?></td>
                    <td><?= esc($d['ItemName']) ?></td>
                    <td class="c"><?= $d['QtyRequested'] ?></td>
                    <td class="n"><?= number_format($d['Price'], 2) ?></td>
                    <td class="n b"><?= number_format($d['QtyRequested'] * $d['Price'], 2) ?></td>
                </tr>
            <?php endforeach; ?>
            <?php for ($i = 0; $i < $blank; $i++): ?>
                <tr class="blank"><td></td><td></td><td></td><td></td><td></td><td></td></tr>
            <?php endfor; ?>
            <tr>
                <td></td><td></td><td></td>
                <td colspan="2" class="n b">Total Amount:</td>
                <td class="n b"><?= number_format($total, 2) ?></td>
            </tr>
            <tr><td colspan="6"><span class="small b">Total Amount in Words:</span>&nbsp; <span class="b"><?= esc(amount_in_words($total)) ?></span></td></tr>
            <tr><td colspan="6" class="clause">In case of failure to make the full delivery within the time specified above, a penalty of one-tenth (1/10) of one percent
                for every day of delay shall be imposed on the undelivered item/s.</td></tr>
            <tr>
                <td colspan="3" class="sig" style="border-right:0;">
                    <span class="lead">Noted By:</span>
                    <div class="name"><?= esc($order['NotedBy']) ?: '&nbsp;' ?></div>
                    <div class="b"><?= esc($order['NotedByPosition']) ?></div>
                </td>
                <td colspan="3" class="sig" style="border-left:0;">
                    <span class="lead" style="text-align:center;">Very truly yours,</span>
                    <div class="name"><?= esc($order['ApprovedBy']) ?: '&nbsp;' ?></div>
                    <div class="b"><?= esc($order['ApprovedByPosition']) ?></div>
                </td>
            </tr>
            <tr class="conf">
                <td colspan="2" class="b" style="border-right:0;">Conforme:</td>
                <td colspan="4" class="c" style="border-left:0;">
                    <div class="b" style="border-bottom:1px solid #111; max-width:360px; margin:0 auto;"><?= esc($order['SupplierName']) ?></div>
                    <div>Signature Over Printed Name of Supplier</div>
                    <div style="text-align:left; max-width:360px; margin:14px auto 0;">Date: ______________________________</div>
                </td>
            </tr>
        </tbody>
    </table>
</main>

<script src="<?= base_url('js/print.js') ?>"></script>
</body>
</html>
