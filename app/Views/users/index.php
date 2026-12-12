<?= $this->extend('layout') ?>
<?= $this->section('content') ?>

<div class="head">
    <div>
        <h1>Users</h1>
        <p>Who can log in. New sign-ups wait here as "Not active" until you set their role and switch them on.</p>
    </div>
    <div class="head-actions">
        <a href="<?= base_url('users/create') ?>" class="btn btn-amber">Add user <i class="bi bi-arrow-right" aria-hidden="true"></i></a>
    </div>
</div>

<section class="panel" aria-labelledby="list-title">
    <h2 class="vh" id="list-title">User list</h2>

    <?= view('partials/list_toolbar', ['table' => '#userTable', 'pager' => $pager, 'placeholder' => 'Name, username or role']) ?>

    <div class="tbl-wrap">
        <table class="tbl" id="userTable">
            <thead>
                <tr>
                    <th scope="col">Full name</th>
                    <th scope="col">Username</th>
                    <th scope="col">Role</th>
                    <th scope="col">Status</th>
                    <th scope="col"><span class="vh">Actions</span></th>
                </tr>
            </thead>
            <tbody>
                <?php foreach ($users as $u): ?>
                    <tr>
                        <td><?= esc($u['Fullname']) ?></td>
                        <td><?= esc($u['Username']) ?></td>
                        <td><?= esc($u['UserType']) ?></td>
                        <td>
                            <?php if ($u['isActive']): ?>
                                <span class="pill pill-ok">Active</span>
                            <?php else: ?>
                                <span class="pill pill-idle">Not active</span>
                            <?php endif; ?>
                        </td>
                        <td class="r">
                            <a href="<?= base_url('users/edit/' . $u['UserID']) ?>" class="btn btn-line btn-sm">Edit</a>
                            <form method="post" action="<?= base_url('users/toggle/' . $u['UserID']) ?>" style="display:inline;">
                                <?= csrf_field() ?>
                                <?php if ($u['isActive']): ?>
                                    <button type="submit" class="btn btn-line btn-sm">Switch off</button>
                                <?php else: ?>
                                    <!-- Turning an account on is the step a new sign-up is waiting for -->
                                    <button type="submit" class="btn btn-amber btn-sm">Switch on</button>
                                <?php endif; ?>
                            </form>
                        </td>
                    </tr>
                <?php endforeach; ?>
            </tbody>
        </table>
    </div>
    <?= view('partials/list_empty', ['pager' => $pager]) ?>
</section>

<?= $this->endSection() ?>
