<?php
require_once __DIR__ . '/db.php';
if (!empty($_SESSION['admin_id'])) {
    redirect('dashboard.php');
}
$error = '';
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    verify_csrf();
    $email = post_string('email');
    $password = is_string($_POST['password'] ?? null) ? $_POST['password'] : '';
    if (!filter_var($email, FILTER_VALIDATE_EMAIL) || $password === '') {
        $error = 'Enter a valid email address and password.';
    } else {
        $statement = db()->prepare('SELECT id, name, password_hash FROM admins WHERE email = ? LIMIT 1');
        $statement->bind_param('s', $email);
        $statement->execute();
        $admin = $statement->get_result()->fetch_assoc();
        if ($admin && password_verify($password, $admin['password_hash'])) {
            session_regenerate_id(true);
            $_SESSION['admin_id'] = (int) $admin['id'];
            $_SESSION['admin_name'] = $admin['name'];
            flash('success', 'Welcome back, ' . $admin['name'] . '.');
            redirect('dashboard.php');
        }
        $error = 'The email or password you entered is incorrect.';
    }
}
page_start('Admin sign in', true);
?>
<section class="auth-wrap"><div class="auth-aside"><span class="eyebrow">WELCOME BACK</span><h1>Your library is<br>waiting for you.</h1><p>Sign in to manage your collection, readers, and everyday lending.</p><div class="auth-quote">“A library is not a luxury but one of the necessities of life.”<small>— Henry Ward Beecher</small></div></div><div class="auth-card"><span class="auth-symbol">↗</span><h2>Admin sign in</h2><p class="muted">Use your library administrator account.</p><?php if ($error !== ''): ?><div class="alert alert-error"><?= e($error) ?></div><?php endif; ?><form method="post" action="login.php" class="form-stack"><?= csrf_field() ?><label>Email address<input type="email" name="email" autocomplete="username" required value="<?= e(post_string('email')) ?>"></label><label>Password<input type="password" name="password" autocomplete="current-password" required></label><button class="button button-primary button-full" type="submit">Sign in <span>→</span></button></form><p class="auth-switch">New library? <a href="register.php">Create the first admin account</a></p></div></section>
<?php page_end(true); ?>
