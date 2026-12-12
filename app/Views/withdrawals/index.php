<?= $this->extend('layout') ?>
<?= $this->section('content') ?>

<div class="head">
    <div>
        <h1>Withdrawals</h1>
        <p>Items taken out of the stockroom for office use or any other use. Each slip lowers the stock.</p>
    </div>
    <div class="head-actions">
        <a href="<?= base_url('withdrawals/create') ?>" class="btn btn-amber">Release items <i class="bi bi-arrow-right" aria-hidden="true"></i></a>
    </div>
</div>

<section class="panel" aria-labelledby="list-title">
    <h2 class="vh" id="list-title">Release slip list</h2>

    <?php if (empty($withdrawals) && ! $pager['filtered']): ?>
        <div class="empty"><strong>Nothing has been released yet.</strong>Press Release items when someone takes items from the stockroom.</div>
    <?php else: ?>
        <?= view('partials/list_toolbar', ['table' => '#withdrawalTable', 'pager' => $pager, 'placeholder' => 'Slip number, name or purpose', 'export' => base_url('withdrawals/export')]) ?>

        <div class="tbl-wrap">
            <table class="tbl" id="withdrawalTable">
                <thead>
                    <tr>
                        <th scope="col">Withdrawal No.</th>
                        <th scope="col">Date released</th>
                        <th scope="col">Withdrawn by</th>
                        <th scope="col">Purpose</th>
                        <th scope="col"><span class="vh">Actions</span></th>
                    </tr>
                </thead>
                <tbody>
                    <?php foreach ($withdrawals as $w): ?>
                        <tr data-year="<?= esc(substr($w['ReleaseDate'], 0, 4), 'attr') ?>"
                            data-month="<?= esc(substr($w['ReleaseDate'], 5, 2), 'attr') ?>">
                            <td><a href="<?= base_url('withdrawals/view/' . $w['WithdrawalID']) ?>"><?= wd_no($w['WithdrawalID']) ?></a></td>
                            <td class="num"><?= esc(date('M j, Y', strtotime($w['ReleaseDate']))) ?></td>
                            <td><?= esc($w['Fullname']) ?></td>
                            <td><?= esc($w['Purpose']) ?></td>
                            <td class="r"><a href="<?= base_url('withdrawals/view/' . $w['WithdrawalID']) ?>" class="btn btn-line btn-sm">View</a></td>
                        </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
        </div>
        <?= view('partials/list_empty', ['pager' => $pager]) ?>
    <?php endif; ?>
</section>

<?= $this->endSection() ?>
