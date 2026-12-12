<!doctype html>
<html lang="en">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Purchase Request items</title>
    <link href="<?= base_url('vendor/fonts/jost.css') ?>" rel="stylesheet">
    <style>
        /* Every requested item of the picked Year / Month (one PR prints with print.php). Kept on its own page so the app's menu never prints. */
        @page { size: A4 portrait; margin: 14mm; }
        * { box-sizing: border-box; }
        body { margin: 0; background: #f2f0ec; color: #111; font: 13px/1.4 Jost, Arial, sans-serif; }
        .sheet { max-width: 210mm; margin: 24px auto; background: #fff; padding: 16mm 14mm; box-shadow: 0 2px 12px rgba(0,0,0,.08); }
        .bar { max-width: 210mm; margin: 16px auto 0; display: flex; gap: 8px; justify-content: flex-end; padding: 0 16px; }
        .bar a, .bar button { font: inherit; font-size: 14px; padding: 8px 16px; border-radius: 10px; border: 1px solid #c9c2b6; background: #fff; color: #111; cursor: pointer; text-decoration: none; }
        .bar button { background: #c8741e; border-color: #c8741e; color: #fff; }
        header { text-align: center; margin-bottom: 18px; }
        .school { font-size: 17px; font-weight: 600; }
        .office { margin-top: 14px; font-size: 16px; font-weight: 600; letter-spacing: .02em; }
        .title { font-weight: 600; }
        .meta { display: flex; justify-content: space-between; gap: 12px; margin-bottom: 8px; }
        table { width: 100%; border-collapse: collapse; }
        th, td { border: 1px solid #111; padding: 4px 6px; vertical-align: top; }
        th { text-align: left; font-weight: 500; }
        .n { text-align: right; white-space: nowrap; font-variant-numeric: tabular-nums; }
        .c { text-align: center; }
        .money { display: flex; justify-content: space-between; gap: 8px; white-space: nowrap; font-variant-numeric: tabular-nums; }
        tfoot td { font-weight: 600; }
        .signs { display: grid; grid-template-columns: 1fr 1fr; gap: 40px; margin-top: 48px; }
        .line { border-top: 1px solid #111; padding-top: 4px; text-align: center; margin-top: 36px; }
        .line small { display: block; color: #555; }
        @media print {
            body { background: #fff; }
            .bar { display: none; }
            .sheet { margin: 0; padding: 0; box-shadow: none; max-width: none; }
        }
    </style>
</head>
<body>

<div class="bar">
    <a href="<?= base_url('requests/items') ?>">Back</a>
    <button type="button" data-print>Print</button>
</div>

<main class="sheet">
    <header>
        <div class="school">Your Organization</div>
        <div>Street, City, Province</div>
        <div class="office">PRODUCTION OFFICE</div>
        <div class="title">Purchase Request</div>
    </header>

    <div class="meta">
        <span>All requested items</span>
        <span><?= esc($period) ?></span>
    </div>

    <table>
        <thead>
            <tr>
                <th class="c" style="width:32px;">No.</th>
                <th class="c" style="width:70px;">PR No.</th>
                <th style="width:110px;">Source</th>
                <th>Item</th>
                <th class="c" style="width:44px;">Qty</th>
                <th class="c" style="width:56px;">Unit</th>
                <th style="width:110px;">Price</th>
                <th style="width:120px;">Total</th>
            </tr>
        </thead>
        <tbody>
            <?php foreach ($details as $i => $d): ?>
                <tr>
                    <td class="n"><?= $i + 1 ?></td>
                    <td class="c"><?= esc($d['PRNumber']) ?></td>
                    <td><?= esc($d['Source']) ?></td>
                    <td><?= esc($d['ItemName']) ?></td>
                    <td class="c"><?= $d['QtyRequested'] ?></td>
                    <td class="c"><?= esc($d['Unit']) ?></td>
                    <td><span class="money"><span>Php</span><span><?= number_format($d['UnitPrice'], 2) ?></span></span></td>
                    <td><span class="money"><span>Php</span><span><?= number_format($d['QtyRequested'] * $d['UnitPrice'], 2) ?></span></span></td>
                </tr>
            <?php endforeach; ?>
        </tbody>
        <tfoot>
            <tr>
                <td colspan="7" class="n">Grand total</td>
                <td><span class="money"><span>Php</span><span><?= number_format($total, 2) ?></span></span></td>
            </tr>
        </tfoot>
    </table>

    <?php if (! $details): ?><p>No items were requested in this period.</p><?php endif; ?>

    <div class="signs">
        <div class="line">&nbsp;<small>Prepared by</small></div>
        <div class="line">&nbsp;<small>Approved by</small></div>
    </div>
</main>

<script src="<?= base_url('js/print.js') ?>"></script>
</body>
</html>
