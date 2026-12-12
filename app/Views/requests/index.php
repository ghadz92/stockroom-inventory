<?= $this->extend('layout') ?>
<?= $this->section('content') ?>

<?php $isAdmin = session()->get('UserType') === 'Admin'; ?>

<div class="head">
    <div>
        <h1>Requests</h1>
        <p><?= $isAdmin ? 'Every item slip from staff. Turn the ones without a PO into a purchase order.' : 'The item slips you have filed and where each one is now.' ?></p>
    </div>
    <div class="head-actions">
        <a href="<?= base_url('requests/create') ?>" class="btn btn-amber">New request <i class="bi bi-arrow-right" aria-hidden="true"></i></a>
    </div>
</div>

<section class="panel" aria-labelledby="list-title">
    <h2 class="vh" id="list-title">Request list</h2>

    <?php if (empty($requests) && ! $pager['filtered']): ?>
        <div class="empty"><strong>No requests yet.</strong>Press New request to ask for the items you need.</div>
    <?php else: ?>
        <!-- Type a name, a date, a PO number or a status such as "No PO yet" -->
        <?= view('partials/list_toolbar', ['table' => '#requestTable', 'pager' => $pager, 'placeholder' => 'Name, PO number or status', 'export' => base_url('requests/export')]) ?>

        <div class="tbl-wrap">
            <table class="tbl" id="requestTable">
                <thead>
                    <tr>
                        <th scope="col">PR No.</th>
                        <th scope="col">Date</th>
                        <th scope="col">Requested by</th>
                        <th scope="col">Status</th>
                        <th scope="col"><span class="vh">Actions</span></th>
                    </tr>
                </thead>
                <tbody>
                    <?php foreach ($requests as $r): ?>
                        <tr data-year="<?= esc(substr($r['DateRequested'], 0, 4), 'attr') ?>"
                            data-month="<?= esc(substr($r['DateRequested'], 5, 2), 'attr') ?>">
                            <td class="num"><a href="<?= base_url('requests/view/' . $r['RequestID']) ?>">PR <?= esc($r['PRNumber']) ?></a></td>
                            <td class="num"><?= esc(date('M j, Y', strtotime($r['DateRequested']))) ?></td>
                            <td><?= esc($r['Fullname']) ?></td>
                            <td>
                                <!-- Where this request is on its way: no PO -> ordered -> received -->
                                <?php if (! $r['OrderID']): ?>
                                    <span class="pill pill-idle">No PO yet</span>
                                <?php elseif ($r['OrderStatus'] === 'Received'): ?>
                                    <span class="pill pill-ok">Received</span>
                                    <small class="text-muted ms-1"><?= esc($r['PONumber']) ?></small>
                                <?php elseif ($r['OrderStatus'] === 'Partial'): ?>
                                    <span class="pill pill-warn">Partly received</span>
                                    <small class="text-muted ms-1"><?= esc($r['PONumber']) ?></small>
                                <?php else: ?>
                                    <span class="pill pill-warn">Ordered</span>
                                    <small class="text-muted ms-1"><?= esc($r['PONumber']) ?></small>
                                <?php endif; ?>
                            </td>
                            <td class="r">
                                <?php if ($isAdmin && ! $r['OrderID']): ?>
                                    <a href="<?= base_url('orders/create/' . $r['RequestID']) ?>" class="btn btn-amber btn-sm">Create PO</a>
                                <?php else: ?>
                                    <a href="<?= base_url('requests/view/' . $r['RequestID']) ?>" class="btn btn-line btn-sm">View</a>
                                <?php endif; ?>
                            </td>
                        </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
        </div>
        <?= view('partials/list_empty', ['pager' => $pager]) ?>
    <?php endif; ?>
</section>

<?= $this->endSection() ?>
