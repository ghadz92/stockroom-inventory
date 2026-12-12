<?php // Damaged Goods Report: the damaged lines of one delivery, to hand to the supplier. ?>
<!doctype html>
<html lang="en">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Damaged Goods Report</title>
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
        .meta { width: 100%; margin: 8px 0 10px; border: 0; }
        .meta td { border: 0; padding: 2px 6px 2px 0; height: auto; }
        .meta .k { width: 17%; color: #444; }
        .note { text-align: left; }
        .signs { display: flex; gap: 24px; margin-top: 44px; }
        .signs div { flex: 1; border-top: 1px solid #111; padding-top: 4px; text-align: center; font-size: 11.5px; }
    </style>
</head>
<body>
<?php
$d8    = static fn ($date) => $date ? date('F j, Y', strtotime($date)) : '';
$blank = max(0, 8 - count($lines));   // a few empty lines to write more on by hand
?>
<div class="bar">
    <a href="<?= base_url('acceptance/view/' . (int) $acceptance['AcceptanceID']) ?>">Back</a>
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
    <h2>DAMAGED GOODS REPORT</h2>

    <table class="meta">
        <tr><td class="k">Supplier</td><td><?= esc($acceptance['SupplierName']) ?></td><td class="k">P.O. No.</td><td><?= esc($acceptance['PONumber']) ?></td></tr>
        <tr><td class="k">Delivery #</td><td><?= esc($acceptance['DeliveryNo'] !== '' ? $acceptance['DeliveryNo'] : '-') ?></td><td class="k">Date received</td><td><?= esc($d8($acceptance['AcceptanceDate'])) ?></td></tr>
        <tr><td class="k">Checked on</td><td><?= esc($d8($acceptance['ReviewedAt'] ?? '')) ?></td><td class="k">Checked by</td><td><?= esc((string) ($acceptance['ReviewedByName'] ?? '')) ?></td></tr>
    </table>

    <table>
        <thead>
            <tr>
                <th style="width:5%;">No.</th>
                <th style="width:13%;">Item Code</th>
                <th style="width:25%;">Item</th>
                <th style="width:8%;">Unit</th>
                <th style="width:9%;">QTY Damaged</th>
                <th style="width:40%;">What is wrong</th>
            </tr>
        </thead>
        <tbody>
            <?php foreach ($lines as $i => $l): ?>
                <tr>
                    <td class="c"><?= $i + 1 ?></td>
                    <td class="c"><?= esc($l['ItemCode']) ?></td>
                    <td><?= esc($l['ItemName']) ?></td>
                    <td class="c"><?= esc(strtoupper($l['Unit'])) ?></td>
                    <td class="c"><?= (int) $l['QtyAccepted'] ?></td>
                    <td class="note"><?= esc($l['DamageNote'] !== '' ? $l['DamageNote'] : '-') ?></td>
                </tr>
            <?php endforeach; ?>
            <?php for ($i = 0; $i < $blank; $i++): ?>
                <tr><td></td><td></td><td></td><td></td><td></td><td></td></tr>
            <?php endfor; ?>
        </tbody>
    </table>

    <p style="margin-top:10px;">These items were not added to the stockroom and are still owed by the supplier.</p>

    <div class="signs">
        <div>Reported by<br><?= esc((string) ($acceptance['ReviewedByName'] ?? '')) ?></div>
        <div>Noted by</div>
        <div>Supplier representative</div>
    </div>
</main>

<script src="<?= base_url('js/print.js') ?>"></script>
</body>
</html>
