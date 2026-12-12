<?php
// The official Purchase Request form (Reference/PR.png), filled in from one request.
// The list of all requested items prints on its own page: requests/items_print.php.
$formRows = 27;                                         // the paper form has 27 item lines
$blank    = max(0, $formRows - count($details));
?>
<!doctype html>
<html lang="en">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Purchase Request <?= esc($request['PRNumber']) ?></title>
    <style>
        /* Kept on its own page so the app's menu never prints. */
        @page { size: A4 portrait; margin: 12mm; }
        * { box-sizing: border-box; }
        body { margin: 0; background: #f2f0ec; color: #111; font: 12.5px/1.3 "Times New Roman", Times, serif; }
        .sheet { max-width: 210mm; margin: 24px auto; background: #fff; padding: 12mm; box-shadow: 0 2px 12px rgba(0,0,0,.08); }
        .bar { max-width: 210mm; margin: 16px auto 0; display: flex; gap: 8px; justify-content: flex-end; padding: 0 16px; font-family: Arial, sans-serif; }
        .bar a, .bar button { font: inherit; font-size: 14px; padding: 8px 16px; border-radius: 10px; border: 1px solid #c9c2b6; background: #fff; color: #111; cursor: pointer; text-decoration: none; }
        .bar button { background: #c8741e; border-color: #c8741e; color: #fff; }

        h1 { text-align: center; font-size: 26px; letter-spacing: .01em; margin: 4px 0 22px; }
        .entity { margin: 0 0 4px; }
        table { width: 100%; border-collapse: collapse; table-layout: fixed; }
        /* As on the paper: heavy lines around the boxes and between columns, thin lines between items */
        th, td { border: 2px solid #111; padding: 2px 6px; vertical-align: top; overflow-wrap: anywhere; }
        .top td { height: 46px; border-bottom: 0; }
        th { height: 36px; vertical-align: middle; text-align: center; }
        th.s { font-size: 10.5px; padding: 2px; }
        .lines td { height: 22px; vertical-align: middle; border-top: 1px solid #777; border-bottom: 1px solid #777; }
        .lines tr { break-inside: avoid; }
        thead { display: table-header-group; }          /* a long PR repeats the column titles on the next page */
        .lines .total td { font-weight: 700; border-bottom: 2px solid #111; }
        .n { text-align: right; white-space: nowrap; font-variant-numeric: tabular-nums; }
        .c { text-align: center; }

        /* Purpose and signatures: a box joined to the table, never split over two pages */
        .foot { break-inside: avoid; border: 2px solid #111; border-top: 0; }
        .purpose { min-height: 74px; padding: 3px 6px 8px; border-bottom: 2px solid #111; }
        .purpose > div { position: relative; overflow: hidden; margin: 2px 90px 0 52px; line-height: 22px; min-height: 44px; overflow-wrap: anywhere; }
        .purpose i { position: absolute; left: 0; right: 0; height: 22px; border-bottom: 1px solid #111; }   /* the ruled lines: two, or one per line of words */
        .signs { display: grid; grid-template-columns: 100px 1fr 1fr; gap: 0 28px; padding: 4px 6px 22px; align-items: end; }
        .signs .h { align-self: start; padding-bottom: 4px; }
        .signs .sig { height: 26px; }
        .signs .name { border-bottom: 1px solid #111; text-align: center; font-weight: 700; text-transform: uppercase; min-height: 18px; }
        .signs .pos { text-align: center; min-height: 18px; }
        .signs > * { max-width: 100%; overflow-wrap: anywhere; }
        .signs > :nth-child(3n) { margin-right: 16px; }
        @media print {
            body { background: #fff; }
            .bar { display: none; }
            .sheet { margin: 0; padding: 0; box-shadow: none; max-width: none; }
        }
    </style>
</head>
<body>

<div class="bar">
    <a href="<?= base_url('requests/view/' . $request['RequestID']) ?>">Back</a>
    <button type="button" data-print>Print</button>
</div>

<main class="sheet">
    <h1>PURCHASE REQUEST</h1>
    <p class="entity"><b>Entity Name:</b> Your Organization</p>

    <table class="top">
        <colgroup><col style="width:22.5%"><col><col style="width:26.5%"></colgroup>
        <tr>
            <td>Office/Section :<br>Production Office</td>
            <td><b>PR No.:</b> <?= esc($request['PRNumber']) ?></td>
            <td><b>Date:</b> <?= esc(date('F j, Y', strtotime($request['DateRequested']))) ?></td>
        </tr>
    </table>

    <table>
        <colgroup><col style="width:15.7%"><col style="width:6.8%"><col><col style="width:9.1%"><col style="width:11.3%"><col style="width:15.2%"></colgroup>
        <thead>
            <tr>
                <th class="s" scope="col">Stock/ Property No.</th>
                <th scope="col" style="padding:2px;">Unit</th>
                <th scope="col">Item Description</th>
                <th scope="col" style="padding:2px;">Quantity</th>
                <th scope="col">Unit Cost</th>
                <th scope="col">Total Cost</th>
            </tr>
        </thead>
        <tbody class="lines">
            <?php foreach ($details as $d): ?>
                <tr>
                    <td class="c"><?= esc($d['ItemCode']) ?></td>
                    <td class="c" style="padding:2px;"><?= esc($d['Unit']) ?></td>
                    <td><?= esc($d['ItemName']) ?></td>
                    <td class="c"><?= $d['QtyRequested'] ?></td>
                    <td class="n"><?= number_format($d['UnitPrice'], 2) ?></td>
                    <td class="n"><?= number_format($d['QtyRequested'] * $d['UnitPrice'], 2) ?></td>
                </tr>
            <?php endforeach; ?>
            <?php for ($i = 0; $i < $blank; $i++): ?>
                <tr><td></td><td></td><td></td><td></td><td></td><td></td></tr>
            <?php endfor; ?>
            <tr class="total">
                <td></td><td></td><td></td><td></td>
                <td class="c">TOTAL</td>
                <td class="n"><?= $total > 0 ? number_format($total, 2) : '-' ?></td>
            </tr>
        </tbody>
    </table>

    <div class="foot">
        <div class="purpose">Purpose:<div>
            <?php for ($i = 0; $i < 5; $i++): /* 255 characters fit on 5; more would spill onto a blank page */ ?><i style="top:<?= $i * 22 ?>px"></i><?php endfor; ?>
            <?= esc($request['Purpose']) ?>
        </div></div>
        <div class="signs">
            <span></span><span class="h">Requested by:</span><span class="h">Approved by:</span>
            <span>Signature :</span><span class="sig"></span><span class="sig"></span>
            <span>Printed Name :</span><span class="name"><?= esc($request['Fullname']) ?></span><span class="name"><?= esc($request['ApprovedBy']) ?></span>
            <span>Designation :</span><span class="pos"><?= esc($request['RequestedByPosition']) ?></span><span class="pos"><?= esc($request['ApprovedByPosition']) ?></span>
        </div>
    </div>
</main>

<script src="<?= base_url('js/print.js') ?>"></script>
</body>
</html>
