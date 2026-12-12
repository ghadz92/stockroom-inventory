<?= $this->extend('layout') ?>
<?= $this->section('content') ?>

<?php
// How long ago a date was, in words: "today", "yesterday", "12 days ago".
$daysAgo = static fn (string $date): int => max(0, (int) floor((strtotime('today') - strtotime(date('Y-m-d', strtotime($date)))) / 86400));
$agoText = static fn (int $d): string => $d === 0 ? 'today' : ($d === 1 ? 'yesterday' : $d . ' days ago');
$oldest  = static function (array $rows, string $col) use ($daysAgo): int {
    return $rows ? max(array_map(static fn ($r) => $daysAgo($r[$col]), $rows)) : 0;
};
$lateAfter = \App\Models\OrderModel::LATE_AFTER_DAYS;   // a PO older than this gets a "Late?" hint (a nudge, not a rule)

// Year / Month picked: links to the list pages keep it, and a work card still says how many wait in all months,
// so old work is never hidden by the drop-downs.
$withPeriod = static fn (string $url): string => $url . ($periodQuery ? '?' . http_build_query($periodQuery) : '');
$workState  = static fn (int $shown, int $all): string => $shown ? 'hot' : ($all ? '' : 'clear');
$workNote   = static fn (int $all, string $note): string => $filtered && $all ? 'of ' . $all . ' overall' : $note;
// The message of an empty list: when a Year / Month is picked, only that period is known to be empty
$emptyText  = static fn (string $title, string $text): string => $filtered
    ? '<strong>Nothing for ' . esc($periodLabel) . '.</strong>Pick another year or month, or show all dates.'
    : '<strong>' . $title . '</strong>' . $text;

// ===== THE SUMMARY CARDS =====
// In the order the work should be done. A card turns amber only when something needs doing,
// rose when something is out of stock, and stays calm (with a check) when there is nothing.
if ($isAdmin) {
    $figures = [
        ['count' => count($toReview), 'label' => 'To review', 'icon' => 'clipboard-check', 'url' => '#tab-rev',
         'note' => $workNote($toReviewAll, 'Stock is added after review'), 'state' => $workState(count($toReview), $toReviewAll)],
        ['count' => count($pendingOrders), 'label' => 'Deliveries expected', 'icon' => 'truck', 'url' => '#tab-del',
         'note' => $workNote($pendingOrdersAll, $pendingOrders ? 'Oldest ordered ' . $agoText($oldest($pendingOrders, 'PODate')) : 'All clear'),
         'state' => $workState(count($pendingOrders), $pendingOrdersAll)],
        ['count' => count($waitingRequests), 'label' => 'Requests without a PO', 'icon' => 'file-earmark-text', 'url' => '#tab-req',
         'note' => $workNote($waitingAll, $waitingRequests ? 'Oldest filed ' . $agoText($oldest($waitingRequests, 'DateRequested')) : 'All clear'),
         'state' => $workState(count($waitingRequests), $waitingAll)],
        ['count' => $lowCount, 'label' => 'Running low', 'icon' => 'box-seam', 'url' => 'items?filter=low',
         'note' => $outOfStock ? $outOfStock . ' out of stock' : ($lowCount ? 'None out of stock' : 'All clear'),
         'state' => $outOfStock ? 'bad' : ($lowCount ? 'hot' : 'clear')],
    ];
} else {
    $figures = [
        ['count' => $myWaitingCount, 'label' => 'Waiting for a PO', 'icon' => 'hourglass-split', 'url' => $withPeriod('requests'),
         'note' => $workNote($waitingAll, $myWaitingCount ? 'The Admin orders these next' : 'All clear'), 'state' => $workState($myWaitingCount, $waitingAll)],
        ['count' => $myRequestCount, 'label' => 'My requests', 'icon' => 'file-earmark-text', 'url' => $withPeriod('requests'), 'note' => $filtered ? $periodLabel : 'All time', 'state' => ''],
        ['count' => $myWithdrawalCount, 'label' => 'My withdrawals', 'icon' => 'box-arrow-up-right', 'url' => $withPeriod('withdrawals'), 'note' => $filtered ? $periodLabel : 'All time', 'state' => ''],
    ];
}

$hour     = (int) date('G');
$greeting = ($hour < 12 ? 'Good morning' : ($hour < 18 ? 'Good afternoon' : 'Good evening')) . ', ' . $firstName;
$todo     = $isAdmin ? $toReviewAll + $pendingOrdersAll + $waitingAll : 0;   // everything, whatever the Year / Month
$subtitle = date('l, F j') . ($todo ? ' · ' . $todo . ($todo === 1 ? ' thing needs' : ' things need') . ' you today.' : '');

// Admin work queue: open the first tab that has something in it.
if ($isAdmin) {
    $tabs = [
        'rev' => ['label' => 'To review',  'count' => count($toReview)],
        'del' => ['label' => 'Deliveries', 'count' => count($pendingOrders)],
        'req' => ['label' => 'Requests',   'count' => count($waitingRequests)],
        'rel' => ['label' => 'Recent releases', 'count' => null],
    ];
    $open = 'rev';
    foreach ($tabs as $k => $t) {
        if ($t['count']) { $open = $k; break; }
    }
}
?>

<div class="head">
    <div>
        <h1><?= esc($greeting) ?></h1>
        <p><?= esc($subtitle) ?></p>
    </div>

    <!-- ===== Shortcuts to the things people do most ===== -->
    <div class="head-actions">
        <a href="<?= base_url('withdrawals/create') ?>" class="btn-line btn">Release items</a>
        <a href="<?= base_url('requests/create') ?>" class="btn-amber btn">New request <i class="bi bi-arrow-right" aria-hidden="true"></i></a>
    </div>
</div>

<!-- ===== Show only one Year / Month (Running low is always the stock right now) ===== -->
<form class="period-bar" method="get" aria-label="Show a year and month" data-autosubmit>
    <?= view('partials/period_selects', ['id' => 'dash', 'years' => $years, 'year' => $periodQuery['year'] ?? '', 'month' => $periodQuery['month'] ?? '']) ?>
    <noscript><button type="submit" class="btn btn-line btn-sm">Show</button></noscript>
    <?php if ($filtered): ?>
        <span class="period-now">Showing <strong><?= esc($periodLabel) ?></strong> · <a href="<?= base_url('dashboard') ?>">Show all dates</a></span>
    <?php endif; ?>
</form>

<?= view('partials/figures', ['figures' => $figures]) ?>

<div class="layout">
    <?php if ($isAdmin): ?>
        <!-- ===== ADMIN: the work that is waiting, one tab per kind ===== -->
        <section class="panel" id="work" aria-label="Work queue">
            <div class="ptabs" role="tablist" aria-label="Work queue">
                <?php foreach ($tabs as $k => $t): ?>
                    <button type="button" role="tab" id="tab-<?= $k ?>" aria-controls="pan-<?= $k ?>"
                            aria-selected="<?= $k === $open ? 'true' : 'false' ?>" <?= $k === $open ? '' : 'tabindex="-1"' ?>><?= esc($t['label']) ?><?php if ($t['count'] !== null): ?><span class="count"><?= $t['count'] ?></span><?php endif; ?></button>
                <?php endforeach; ?>
            </div>

            <div id="pan-rev" role="tabpanel" aria-labelledby="tab-rev" class="tbl-wrap" <?= $open === 'rev' ? '' : 'hidden' ?>>
                <?php if (empty($toReview)): ?>
                    <div class="empty"><?= $emptyText('Every delivery has been reviewed.', 'Accepted deliveries wait here until their items are checked and put into stock.') ?></div>
                <?php else: ?>
                    <table class="tbl">
                        <thead><tr><th scope="col">PO number</th><th scope="col">Supplier</th><th scope="col">Arrived</th><th scope="col" class="r">Lines</th><th scope="col"><span class="vh">Action</span></th></tr></thead>
                        <tbody>
                            <?php foreach ($toReview as $a): ?>
                                <tr>
                                    <td><?= esc($a['PONumber']) ?></td>
                                    <td><?= esc($a['SupplierName']) ?></td>
                                    <td><span class="num"><?= esc(date('M j, Y', strtotime($a['AcceptanceDate']))) ?></span> <span class="age"><?= $agoText($daysAgo($a['AcceptanceDate'])) ?></span></td>
                                    <td class="num r"><?= $a['LineCount'] ?></td>
                                    <td class="r"><a href="<?= base_url('acceptance/review/' . $a['AcceptanceID']) ?>" class="btn btn-amber btn-sm">Review</a></td>
                                </tr>
                            <?php endforeach; ?>
                        </tbody>
                    </table>
                <?php endif; ?>
            </div>

            <div id="pan-del" role="tabpanel" aria-labelledby="tab-del" class="tbl-wrap" <?= $open === 'del' ? '' : 'hidden' ?>>
                <?php if (empty($pendingOrders)): ?>
                    <div class="empty"><?= $emptyText('No deliveries are expected right now.', 'New purchase orders show up here until they are received.') ?></div>
                <?php else: ?>
                    <table class="tbl">
                        <thead><tr><th scope="col">PO number</th><th scope="col">Supplier</th><th scope="col">Ordered</th><th scope="col"><span class="vh">Action</span></th></tr></thead>
                        <tbody>
                            <?php foreach ($pendingOrders as $o): ?>
                                <?php $age = $daysAgo($o['PODate']); ?>
                                <tr>
                                    <td><a href="<?= base_url('orders/view/' . $o['OrderID']) ?>"><?= esc($o['PONumber']) ?></a>
                                        <?php if ($o['OrderStatus'] === 'Partial'): ?><span class="pill pill-warn ms-1">Partly received</span><?php endif; ?></td>
                                    <td><?= esc($o['SupplierName']) ?></td>
                                    <td><span class="num"><?= esc(date('M j, Y', strtotime($o['PODate']))) ?></span> <span class="age"><?= $agoText($age) ?></span>
                                        <?php if (\App\Models\OrderModel::isLate($o)): ?><span class="pill pill-low ms-1" title="Ordered more than <?= $lateAfter ?> days ago">Late?</span><?php endif; ?></td>
                                    <td class="r"><a href="<?= base_url('acceptance/create/' . $o['OrderID']) ?>" class="btn btn-amber btn-sm">Receive</a></td>
                                </tr>
                            <?php endforeach; ?>
                        </tbody>
                    </table>
                <?php endif; ?>
            </div>

            <div id="pan-req" role="tabpanel" aria-labelledby="tab-req" class="tbl-wrap" <?= $open === 'req' ? '' : 'hidden' ?>>
                <?php if (empty($waitingRequests)): ?>
                    <div class="empty"><?= $emptyText('Every request already has a purchase order.', 'New requests from staff show up here.') ?></div>
                <?php else: ?>
                    <table class="tbl">
                        <thead><tr><th scope="col">Request</th><th scope="col">Requested by</th><th scope="col">Filed</th><th scope="col"><span class="vh">Action</span></th></tr></thead>
                        <tbody>
                            <?php foreach ($waitingRequests as $r): ?>
                                <tr>
                                    <td><a href="<?= base_url('requests/view/' . $r['RequestID']) ?>">PR <?= esc($r['PRNumber']) ?></a></td>
                                    <td><?= esc($r['Fullname']) ?></td>
                                    <td><span class="num"><?= esc(date('M j, Y', strtotime($r['DateRequested']))) ?></span> <span class="age"><?= $agoText($daysAgo($r['DateRequested'])) ?></span></td>
                                    <td class="r"><a href="<?= base_url('orders/create/' . $r['RequestID']) ?>" class="btn btn-line btn-sm">Create PO</a></td>
                                </tr>
                            <?php endforeach; ?>
                        </tbody>
                    </table>
                <?php endif; ?>
            </div>

            <div id="pan-rel" role="tabpanel" aria-labelledby="tab-rel" class="tbl-wrap" <?= $open === 'rel' ? '' : 'hidden' ?>>
                <?php if (empty($recentReleases)): ?>
                    <div class="empty"><?= $emptyText('Nothing has been released yet.', 'Release slips show up here once items are handed out.') ?></div>
                <?php else: ?>
                    <table class="tbl">
                        <thead><tr><th scope="col">Withdrawal No.</th><th scope="col">Withdrawn by</th><th scope="col">Date</th><th scope="col" class="r">Lines</th></tr></thead>
                        <tbody>
                            <?php foreach ($recentReleases as $w): ?>
                                <tr>
                                    <td><a href="<?= base_url('withdrawals/view/' . $w['WithdrawalID']) ?>"><?= wd_no($w['WithdrawalID']) ?></a></td>
                                    <td><?= esc($w['Fullname']) ?></td>
                                    <td class="num"><?= esc(date('M j, Y', strtotime($w['ReleaseDate']))) ?></td>
                                    <td class="num r"><?= $w['LineCount'] ?></td>
                                </tr>
                            <?php endforeach; ?>
                        </tbody>
                    </table>
                    <div class="panel-f">
                        <span>The newest <?= count($recentReleases) ?></span>
                        <a href="<?= esc(base_url($withPeriod('withdrawals')), 'attr') ?>">See all <i class="bi bi-arrow-right" aria-hidden="true"></i></a>
                    </div>
                <?php endif; ?>
            </div>
        </section>
    <?php else: ?>
        <!-- ===== STAFF: what happened to my latest requests ===== -->
        <section class="panel" aria-labelledby="mine-t">
            <div class="panel-h"><h2 id="mine-t">My latest requests</h2><a href="<?= esc(base_url($withPeriod('requests')), 'attr') ?>" style="font-size:14px;">See all</a></div>
            <?php if (empty($myRequests)): ?>
                <div class="empty"><?= $emptyText('You have not filed a request yet.', 'Press New request to ask for the items you need.') ?></div>
            <?php else: ?>
                <div class="tbl-wrap">
                    <table class="tbl">
                        <thead><tr><th scope="col">Request</th><th scope="col">Filed</th><th scope="col">Status</th></tr></thead>
                        <tbody>
                            <?php foreach ($myRequests as $r): ?>
                                <tr>
                                    <td><a href="<?= base_url('requests/view/' . $r['RequestID']) ?>">PR <?= esc($r['PRNumber']) ?></a></td>
                                    <td><span class="num"><?= esc(date('M j, Y', strtotime($r['DateRequested']))) ?></span> <span class="age"><?= $agoText($daysAgo($r['DateRequested'])) ?></span></td>
                                    <td>
                                        <?php if (! $r['OrderID']): ?>
                                            <span class="pill pill-idle">No PO yet</span>
                                        <?php elseif ($r['OrderStatus'] === 'Received'): ?>
                                            <span class="pill pill-ok">Received</span>
                                        <?php elseif ($r['OrderStatus'] === 'Partial'): ?>
                                            <span class="pill pill-warn">Partly received</span>
                                        <?php else: ?>
                                            <span class="pill pill-warn">Ordered</span>
                                        <?php endif; ?>
                                    </td>
                                </tr>
                            <?php endforeach; ?>
                        </tbody>
                    </table>
                </div>
            <?php endif; ?>
        </section>
    <?php endif; ?>

    <!-- ===== Items that are running low: the most urgent six ===== -->
    <section class="panel" id="low" aria-labelledby="low-t">
        <div class="panel-h">
            <h2 id="low-t">Running low</h2>
            <?php if (! empty($lowStock)): ?>
                <!-- Opens the request form already filled in with the low items -->
                <span style="display:flex; gap:8px;">
                    <a href="<?= base_url('dashboard/low-print') ?>" class="btn btn-line btn-sm" target="_blank" rel="noopener" title="Print every low item as a checklist"><i class="bi bi-printer" aria-hidden="true"></i><span class="vh">Print low stock checklist</span></a>
                    <a href="<?= base_url('requests/create?low=1') ?>" class="btn btn-line btn-sm">Request these</a>
                </span>
            <?php endif; ?>
        </div>
        <?php if (empty($lowStock)): ?>
            <div class="empty"><strong>Nothing is running low.</strong>Items show up here when they reach their reorder level.</div>
        <?php else: ?>
            <ul class="low-list">
                <?php foreach ($lowStock as $item): ?>
                    <?php
                    $qty  = (int) $item['Qty'];
                    $pct  = (int) $item['ReorderLevel'] > 0 ? min(100, (int) round($qty / $item['ReorderLevel'] * 100)) : 0;
                    ?>
                    <li class="<?= $qty === 0 ? 'is-out' : '' ?>">
                        <div class="low-main">
                            <div class="low-top">
                                <span>
                                    <!-- Only the Admin can open the item page -->
                                    <?php if ($isAdmin): ?>
                                        <a href="<?= base_url('items/edit/' . $item['ItemID']) ?>"><?= esc($item['ItemName']) ?></a>
                                    <?php else: ?>
                                        <?= esc($item['ItemName']) ?>
                                    <?php endif; ?>
                                    <small><?= esc($item['Category']) ?> · reorder at <?= $item['ReorderLevel'] ?></small>
                                </span>
                                <?php if ($qty === 0): ?>
                                    <span class="pill pill-low">Out of stock</span>
                                <?php else: ?>
                                    <span class="pill pill-warn num"><?= $qty ?> left</span>
                                <?php endif; ?>
                            </div>
                            <span class="stock-bar" aria-hidden="true"><span style="width:<?= max($pct, $qty > 0 ? 4 : 0) ?>%"></span></span>
                        </div>
                    </li>
                <?php endforeach; ?>
            </ul>
        <?php endif; ?>
        <div class="panel-f">
            <span><?= $lowCount ?> of <?= $totalItems ?> items are low<?= $filtered ? ' now' : '' ?></span>
            <?php if ($isAdmin && $lowCount > 0): ?><!-- the Items page is Admin only -->
                <a href="<?= base_url('items?filter=low') ?>">See all<?= $lowCount > count($lowStock) ? ' ' . $lowCount : '' ?> <i class="bi bi-arrow-right" aria-hidden="true"></i></a>
            <?php endif; ?>
        </div>
    </section>
</div>

<?= $this->endSection() ?>
