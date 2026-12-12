<?php
// The Director for Production's Supply Delivery Slip, filled in from the deliveries received.
$d8    = static fn ($date) => $date ? date('m-d-y', strtotime($date)) : '';
$blank = max(0, 12 - count($lines));   // the paper form has room for a dozen lines
?>
<!doctype html>
<html lang="en">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Supply Delivery Slip</title>
    <style>
        @page { size: A4 portrait; margin: 12mm; }
        * { box-sizing: border-box; }
        body { margin: 0; background: #f2f0ec; color: #111; font: 12.5px/1.35 Arial, Helvetica, sans-serif; }
        .sheet { max-width: 210mm; margin: 24px auto; background: #fff; padding: 12mm; box-shadow: 0 2px 12px rgba(0,0,0,.08); }
        .bar { max-width: 210mm; margin: 16px auto 0; display: flex; gap: 8px; justify-content: flex-end; padding: 0 16px; }
        .bar a, .bar button { font: inherit; font-size: 14px; padding: 8px 16px; border-radius: 10px; border: 1px solid #c9c2b6; background: #fff; color: #111; cursor: pointer; text-decoration: none; }
        .bar button { background: #c8741e; border-color: #c8741e; color: #fff; }

        .letterhead { padding-left: 14%; line-height: 1.3; font-size: 12px; }
        .letterhead strong { display: block; font-size: 13.5px; }
        h1 { margin: 6px 0 0; padding-bottom: 2px; text-align: center; font-size: 22px; letter-spacing: .02em; border-bottom: 2px solid #111; }
        h2 { margin: 8px 0 2px; text-align: center; font-size: 15px; }
        .period { text-align: center; color: #444; margin-bottom: 10px; }

        table { width: 100%; border-collapse: collapse; table-layout: fixed; }
        th, td { border: 1px solid #111; padding: 4px 6px; vertical-align: middle; }
        th { font-weight: 700; text-align: center; }
        td { height: 26px; }
        .c { text-align: center; }
        .dmg { font-size: 10.5px; font-style: italic; }
        @media print {
            body { background: #fff; }
            .bar { display: none; }
            .sheet { margin: 0; padding: 0; box-shadow: none; max-width: none; }
        }
    </style>
</head>
<body>

<div class="bar">
    <a href="<?= base_url('acceptance/items') ?>">Back</a>
    <button type="button" data-print>Print</button>
</div>

<main class="sheet">
    <div class="letterhead">
        Republic of the Philippines
        <strong>YOUR ORGANIZATION</strong>
        Street, City, Province<br>
        Tel: 000-000-0000<br>
        www.example.com
    </div>

    <h1>DIRECTOR FOR PRODUCTION</h1>
    <h2>SUPPLY DELIVERY SLIP</h2>
    <div class="period"><?= esc($period) ?></div>

    <table>
        <thead>
            <tr>
                <th style="width:12%;">Item Code</th>
                <th style="width:26%;">Item</th>
                <th style="width:7%;">QTY</th>
                <th style="width:8%;">Unit</th>
                <th style="width:12%;">PR No.</th>
                <th style="width:12%;">Date Requested</th>
                <th style="width:11%;">Delivery #</th>
                <th style="width:12%;">Date Delivered</th>
            </tr>
        </thead>
        <tbody>
            <?php foreach ($lines as $l): ?>
                <tr>
                    <td class="c"><?= esc($l['ItemCode']) ?></td>
                    <td><?= esc($l['ItemName']) ?><?php if ($l['ItemCondition'] === 'Damaged'): ?> <span class="dmg">(damaged)</span><?php elseif ($l['ItemCondition'] === 'Pending'): ?> <span class="dmg">(awaiting review)</span><?php endif; ?></td>
                    <td class="c"><?= $l['QtyAccepted'] ?></td>
                    <td class="c"><?= esc(strtoupper($l['Unit'])) ?></td>
                    <td class="c"><?= esc($l['PRNumber']) ?></td>
                    <td class="c"><?= esc($d8($l['DateRequested'])) ?></td>
                    <td class="c"><?= esc($l['DeliveryNo']) ?><?php if ($l['AllDamaged']): ?><br><span class="dmg">(all damaged)</span><?php endif; ?></td>
                    <td class="c"><?= esc($d8($l['AcceptanceDate'])) ?></td>
                </tr>
            <?php endforeach; ?>
            <?php for ($i = 0; $i < $blank; $i++): ?>
                <tr><td></td><td></td><td></td><td></td><td></td><td></td><td></td><td></td></tr>
            <?php endfor; ?>
        </tbody>
    </table>
</main>

<script src="<?= base_url('js/print.js') ?>"></script>
</body>
</html>
