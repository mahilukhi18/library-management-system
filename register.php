<?php
require_once __DIR__ . '/db.php';
if (!empty($_SESSION['admin_id'])) {
    redirect('dashboard.php');
}
$error = '';
$locked = false;
try {
    $locked = (int) db_select(db(), 'SELECT COUNT(*) AS total FROM admins')->fetch_assoc()['total'] > 0;
} catch (RuntimeException | mysqli_sql_exception $exception) {
    error_log('Unable to check admin registration status: ' . $exception->getMessage());
    $error = 'Registration is temporarily unavailable. Please check the database configuration and import database.sql.';
}
if (($_SERVER['REQUEST_METHOD'] ?? 'GET') === 'POST') {
    verify_csrf();
    if ($locked) {
        $error = 'Admin registration is closed because an admin account already exists.';
    } else {
        $name = post_string('name');
        $email = post_string('email');
        $password = is_string($_POST['password'] ?? null) ? $_POST['password'] : '';
        $confirmation = is_string($_POST['password_confirmation'] ?? null) ? $_POST['password_confirmation'] : '';
        if ($name === '' || strlen($name) > 100 || !filter_var($email, FILTER_VALIDATE_EMAIL) || strlen($password) < 10 || $password !== $confirmation) {
            $error = 'Enter a name and valid email, and use a password of at least 10 characters that matches the confirmation.';
        } else {
            $connection = null;
            try {
                $connection = db();
                $connection->begin_transaction();
                $guard = db_select($connection, 'SELECT id FROM admin_setup_guard WHERE id = 1 FOR UPDATE');
                if ($guard->num_rows !== 1) {
                    throw new RuntimeException('Admin registration lock is not configured. Re-import database.sql.');
                }
                $count = (int) db_select($connection, 'SELECT COUNT(*) AS total FROM admins')->fetch_assoc()['total'];
                if ($count > 0) {
                    $connection->rollback();
                    $locked = true;
                    $error = 'Admin registration is closed because an admin account already exists.';
                } else {
                    $hash = password_hash($password, PASSWORD_DEFAULT);
                    $statement = $connection->prepare('INSERT INTO admins (name, email, password_hash) VALUES (?, ?, ?)');
                    $statement->bind_param('sss', $name, $email, $hash);
                    $statement->execute();
                    $adminId = (int) $connection->insert_id;
                    $connection->commit();
                    session_regenerate_id(true);
                    $_SESSION['admin_id'] = $adminId;
                    $_SESSION['admin_name'] = $name;
                    flash('success', 'Your admin account is ready. Welcome to BlueShelf!');
                    redirect('dashboard.php');
                }
            } catch (mysqli_sql_exception $exception) {
                if ($connection instanceof mysqli) {
                    try {
                        $connection->rollback();
                    } catch (mysqli_sql_exception $cleanupException) {
                        error_log('Unable to roll back admin registration: ' . $cleanupException->getMessage());
                    }
                }
                if ((int) $exception->getCode() === 1062 || (int) ($exception->errno ?? 0) === 1062) {
                    $error = 'An admin account already uses that email address.';
                } else {
                    error_log('Admin registration failed: ' . $exception->getMessage());
                    $error = 'Registration could not be completed. Please try again.';
                }
            } catch (RuntimeException $exception) {
                if ($connection instanceof mysqli) {
                    try {
                        $connection->rollback();
                    } catch (mysqli_sql_exception $cleanupException) {
                        error_log('Unable to roll back admin registration: ' . $cleanupException->getMessage());
                    }
                }
                error_log('Admin registration setup failed: ' . $exception->getMessage());
                $error = 'Registration is temporarily unavailable. Please check the database configuration and import database.sql.';
            }
        }
    }
}
page_start('Create your admin account', true);
?>
<section class="auth-wrap"><div class="auth-aside"><span class="eyebrow">YOUR LIBRARY, YOUR WAY</span><h1>Good things<br>start with a<br><span>first page.</span></h1><p>Create the administrator account to set up your BlueShelf workspace.</p><div class="auth-quote">Registration closes automatically after the first admin account is created.</div></div><div class="auth-card"><span class="auth-symbol">✳</span><h2><?= $locked ? 'Registration closed' : 'Create your account' ?></h2><p class="muted"><?= $locked ? 'An administrator has already set up this library.' : 'Set up the first administrator for your library.' ?></p><?php if ($error !== ''): ?><div class="alert alert-error"><?= e($error) ?></div><?php endif; ?><?php if (!$locked): ?><form method="post" action="register.php" class="form-stack"><?= csrf_field() ?><label>Full name<input type="text" name="name" maxlength="100" autocomplete="name" required value="<?= e(post_string('name')) ?>"></label><label>Email address<input type="email" name="email" autocomplete="email" required value="<?= e(post_string('email')) ?>"></label><label>Password <span class="label-hint">10 characters minimum</span><input type="password" name="password" minlength="10" autocomplete="new-password" required></label><label>Confirm password<input type="password" name="password_confirmation" minlength="10" autocomplete="new-password" required></label><button class="button button-primary button-full" type="submit">Create admin account <span>→</span></button></form><?php endif; ?><p class="auth-switch">Already have an account? <a href="login.php">Sign in</a></p></div></section>
<?php page_end(true); ?>
