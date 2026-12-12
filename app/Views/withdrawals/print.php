<!doctype html>
<html lang="en">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Release Slip <?= wd_no($withdrawal['WithdrawalID']) ?></title>
    <link href="<?= base_url('vendor/fonts/jost.css') ?>" rel="stylesheet">
    <style>
        /* The release slip on paper, same look as the requested items printout. Own page, so the app's menu never prints. */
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
        .meta { display: grid; grid-template-columns: 1fr 1fr; gap: 4px 24px; margin-bottom: 10px; }
        .meta b { font-weight: 500; }
        table { width: 100%; border-collapse: collapse; }
        th, td { border: 1px solid #111; padding: 4px 6px; vertical-align: top; }
        th { text-align: left; font-weight: 500; }
        .n { text-align: right; white-space: nowrap; font-variant-numeric: tabular-nums; }
        .c { text-align: center; }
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
    <a href="<?= base_url('withdrawals/view/' . $withdrawal['WithdrawalID']) ?>">Back</a>
    <button type="button" data-print>Print</button>
</div>

<main class="sheet">
    <header>
        <div class="school">Your Organization</div>
        <div>Street, City, Province</div>
        <div class="office">PRODUCTION OFFICE</div>
        <div class="title">Release Slip</div>
    </header>

    <div class="meta">
        <span><b>Withdrawal No.</b> <?= wd_no($withdrawal['WithdrawalID']) ?></span>
        <span><b>Date:</b> <?= esc(date('F j, Y', strtotime($withdrawal['ReleaseDate']))) ?></span>
        <span><b>Withdrawn by:</b> <?= esc($withdrawal['Fullname']) ?></span>
        <span><b>Purpose:</b> <?= esc($withdrawal['Purpose']) ?></span>
    </div>

    <table>
        <thead>
            <tr>
                <th class="c" style="width:32px;">No.</th>
                <th style="width:90px;">Item code</th>
                <th>Item</th>
                <th class="c" style="width:60px;">Qty</th>
                <th class="c" style="width:70px;">Unit</th>
            </tr>
        </thead>
        <tbody>
            <?php foreach ($details as $i => $d): ?>
                <tr>
                    <td class="n"><?= $i + 1 ?></td>
                    <td><?= esc($d['ItemCode']) ?></td>
                    <td><?= esc($d['ItemName']) ?></td>
                    <td class="c"><?= (int) $d['QtyReleased'] ?></td>
                    <td class="c"><?= esc($d['Unit']) ?></td>
                </tr>
            <?php endforeach; ?>
        </tbody>
        <tfoot>
            <tr>
                <td colspan="3" class="n">Total quantity</td>
                <td class="c"><?= array_sum(array_map('intval', array_column($details, 'QtyReleased'))) ?></td>
                <td></td>
            </tr>
        </tfoot>
    </table>

    <div class="signs">
        <div class="line"><?= esc($withdrawal['ReleasedByName'] ?? '') ?: '&nbsp;' ?><small>Released by</small></div>
        <div class="line"><?= esc($withdrawal['Fullname']) ?><small>Received by</small></div>
    </div>
</main>

<script src="<?= base_url('js/print.js') ?>"></script>
</body>
</html>
