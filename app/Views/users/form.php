<?= $this->extend('layout') ?>
<?= $this->section('content') ?>

<div class="crumb"><a href="<?= base_url('users') ?>">Users</a> / <?= $user ? esc($user['Fullname']) : 'Add user' ?></div>
<div class="head">
    <div>
        <h1><?= $user ? 'Edit user' : 'Add user' ?></h1>
        <p><?= $user ? 'Change this person\'s details or role.' : 'Give someone a login. New accounts start switched on.' ?></p>
    </div>
</div>

<form method="post" action="<?= base_url('users/save') ?>" class="panel max-form">
    <?= csrf_field() ?>

    <?php if ($user): ?>
        <input type="hidden" name="UserID" value="<?= $user['UserID'] ?>">
    <?php endif; ?>

    <div class="panel-body form-grid">
        <div class="field">
            <label class="lbl" for="fullname">Full name</label>
            <input type="text" id="fullname" name="Fullname" class="input" maxlength="100" required
                   value="<?= esc(old('Fullname', $user['Fullname'] ?? '')) ?>">
        </div>

        <div class="field">
            <label class="lbl" for="username">Username</label>
            <input type="text" id="username" name="Username" class="input" maxlength="50" required
                   value="<?= esc(old('Username', $user['Username'] ?? '')) ?>">
        </div>

        <div class="field">
            <label class="lbl" for="password">Password</label>
            <input type="password" id="password" name="Password" class="input" minlength="8" autocomplete="new-password"
                   aria-describedby="password-help" <?= $user ? '' : 'required' ?>>
            <div class="help" id="password-help"><?= $user ? 'Leave this empty to keep the old password.' : 'At least 8 characters.' ?></div>
        </div>

        <div class="field">
            <label class="lbl" for="role">Role</label>
            <select id="role" name="UserType" class="select" style="width:100%;" required>
                <option value="Staff" <?= ($user['UserType'] ?? '') === 'Staff' ? 'selected' : '' ?>>Staff</option>
                <option value="Admin" <?= ($user['UserType'] ?? '') === 'Admin' ? 'selected' : '' ?>>Admin</option>
            </select>
        </div>
    </div>

    <div class="form-foot">
        <a href="<?= base_url('users') ?>" class="btn btn-line">Cancel</a>
        <button type="submit" class="btn btn-amber">Save user</button>
    </div>
</form>

<?= $this->endSection() ?>
