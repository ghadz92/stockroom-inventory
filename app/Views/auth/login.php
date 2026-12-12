<?= $this->setVar('active', 'login')->extend('auth/layout') ?>
<?= $this->section('form') ?>

<form method="post" action="<?= base_url('login') ?>">
    <?= csrf_field() ?>

    <h1>Welcome back</h1>
    <p class="sub">Use the username the Admin gave you.</p>

    <div class="field">
        <label class="lbl" for="username">Username</label>
        <input type="text" id="username" name="Username" class="input" autocomplete="username" required autofocus>
    </div>

    <div class="field">
        <label class="lbl" for="password">Password</label>
        <input type="password" id="password" name="Password" class="input" autocomplete="current-password" required>
    </div>

    <button type="submit" class="btn btn-amber btn-block">Log in <i class="bi bi-arrow-right" aria-hidden="true"></i></button>
    <p class="auth-alt">No account yet? <a href="<?= base_url('signup') ?>">Create one</a></p>
</form>

<?= $this->endSection() ?>
