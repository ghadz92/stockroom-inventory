<?= $this->extend('layout') ?>
<?= $this->section('content') ?>

<?php $isAdmin = session()->get('UserType') === 'Admin'; ?>

<div class="head">
    <div>
        <h1>Withdrawn items</h1>
        <p><?= $isAdmin ? 'Every item taken out of the stockroom: who withdrew it, when, how many and what for. Search an item to see who took it.'
                        : 'Every item you have withdrawn from the stockroom.' ?></p>
    </div>
</div>

<?php if (! empty($lines) || $pager['filtered']): ?>
    <?php $s = $pager['summary']; ?>
    <!-- Totals for everything the list shows (all pages), following the search and Year / Month -->
    <p class="fig-scope">Totals for <strong><?= esc($pager['scope']) ?></strong></p>
    <?= view('partials/figures', ['figures' => array_values(array_filter([
        ['count' => $s['units'], 'label' => 'Units withdrawn', 'icon' => 'box-arrow-up-right', 'note' => 'Taken out of the stockroom'],
        ['count' => $s['slips'], 'label' => 'Release slips', 'icon' => 'receipt', 'note' => 'One per withdrawal'],
        ['count' => $s['items'], 'label' => 'Different items', 'icon' => 'tags', 'note' => 'Kinds of items taken'],
        $isAdmin ? ['count' => $s['people'], 'label' => 'People', 'icon' => 'people', 'note' => 'Staff and Admins who withdrew'] : null,
    ]))]) ?>
<?php endif; ?>

<section class="panel" aria-labelledby="list-title">
    <h2 class="vh" id="list-title">Withdrawn item list</h2>

    <?php if (empty($lines) && ! $pager['filtered']): ?>
        <div class="empty"><strong>Nothing withdrawn yet.</strong>Items show up here when a release slip is saved.</div>
    <?php else: ?>
        <?= view('partials/list_toolbar', ['table' => '#withdrawnTable', 'pager' => $pager,
            'placeholder' => 'Item, code, name, purpose or slip no.', 'export' => base_url('withdrawals/export')]) ?>

        <div class="tbl-wrap">
            <table class="tbl" id="withdrawnTable">
                <thead>
                    <tr>
                        <th scope="col">Date</th>
                        <th scope="col">Withdrawal No.</th>
                        <th scope="col">Item</th>
                        <th scope="col" class="r">Qty</th>
                        <th scope="col">Withdrawn by</th>
                        <th scope="col">Purpose</th>
                        <th scope="col">Released by</th>
                    </tr>
                </thead>
                <tbody>
                    <?php foreach ($lines as $l): ?>
                        <tr>
                            <td class="num"><?= esc(date('M j, Y', strtotime($l['ReleaseDate']))) ?></td>
                            <td><a href="<?= base_url('withdrawals/view/' . $l['WithdrawalID']) ?>"><?= wd_no($l['WithdrawalID']) ?></a></td>
                            <td><?= esc($l['ItemName']) ?><?php if ($l['ItemCode'] !== ''): ?> <small class="text-muted">(<?= esc($l['ItemCode']) ?>)</small><?php endif; ?></td>
                            <td class="num r"><?= (int) $l['QtyReleased'] ?> <small class="text-muted"><?= esc($l['Unit']) ?></small></td>
                            <td><?= esc($l['Fullname']) ?></td>
                            <td><?= esc($l['Purpose']) ?></td>
                            <td class="text-muted"><?= esc($l['ReleasedByName'] ?? '—') ?></td>
                        </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
        </div>
        <?= view('partials/list_empty', ['pager' => $pager]) ?>
    <?php endif; ?>
</section>

<?= $this->endSection() ?>
