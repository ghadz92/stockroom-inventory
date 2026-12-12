<?= $this->setVar('active', 'signup')->extend('auth/layout') ?>
<?= $this->section('form') ?>

<form method="post" action="<?= base_url('signup') ?>">
    <?= csrf_field() ?>

    <h1>Create account</h1>
    <p class="sub">Request access to the stockroom system.</p>

    <div class="notice notice-info">
        <i class="bi bi-shield-check" aria-hidden="true"></i>
        <span>An Admin approves new accounts before they can log in.</span>
    </div>

    <fieldset class="group">
        <legend class="group-title">About you</legend>

        <div class="field">
            <label class="lbl" for="fullname">Full name</label>
            <input type="text" id="fullname" name="Fullname" class="input" maxlength="100" autocomplete="name"
                   value="<?= esc(old('Fullname')) ?>" required autofocus>
        </div>

        <!-- Account type: two real radio buttons shown as cards (keyboard: Tab to the group, arrows to switch) -->
        <fieldset class="field">
            <legend class="lbl">Account type</legend>
            <?php $type = old('UserType', 'Staff'); ?>
            <div class="choices">
                <label class="choice" for="usertype-staff">
                    <input type="radio" id="usertype-staff" name="UserType" value="Staff" <?= $type !== 'Admin' ? 'checked' : '' ?>>
                    <span class="choice-t"><i class="bi bi-person" aria-hidden="true"></i> Staff</span>
                    <small>Request and withdraw items</small>
                </label>
                <label class="choice" for="usertype-admin">
                    <input type="radio" id="usertype-admin" name="UserType" value="Admin" <?= $type === 'Admin' ? 'checked' : '' ?>>
                    <span class="choice-t"><i class="bi bi-shield-lock" aria-hidden="true"></i> Admin</span>
                    <small>Manage stock, orders and users</small>
                </label>
            </div>
        </fieldset>
    </fieldset>

    <fieldset class="group">
        <legend class="group-title">Sign-in details</legend>

        <div class="field">
            <label class="lbl" for="username">Username</label>
            <input type="text" id="username" name="Username" class="input" maxlength="50" autocomplete="username"
                   value="<?= esc(old('Username')) ?>" required>
        </div>

        <div class="field-row">
            <div class="field">
                <label class="lbl" for="password">Password</label>
                <input type="password" id="password" name="Password" class="input" minlength="8" autocomplete="new-password"
                       aria-describedby="password-help" required>
                <div class="help" id="password-help">At least 8 characters.</div>
            </div>
            <div class="field">
                <label class="lbl" for="password2">Confirm password</label>
                <input type="password" id="password2" name="PasswordConfirm" class="input" minlength="8" autocomplete="new-password" required>
            </div>
        </div>
    </fieldset>

    <button type="submit" class="btn btn-amber btn-block">Create account <i class="bi bi-arrow-right" aria-hidden="true"></i></button>
    <p class="auth-alt">Already have an account? <a href="<?= base_url('login') ?>">Log in</a></p>
</form>

<?= $this->endSection() ?>
