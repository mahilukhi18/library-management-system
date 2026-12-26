<?php
declare(strict_types=1);

const DB_HOST = 'DB_HOST';
const DB_USER = 'DB_USER';
const DB_PASSWORD = 'DB_PASSWORD';
const DB_NAME = 'DB_NAME';

error_reporting(E_ALL);
ini_set('log_errors', '1');
ini_set('display_errors', getenv('APP_ENV') === 'development' ? '1' : '0');

$https = isset($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off';
ini_set('session.cookie_httponly', '1');
ini_set('session.cookie_samesite', 'Lax');
ini_set('session.cookie_secure', $https ? '1' : '0');
if (session_status() !== PHP_SESSION_ACTIVE) {
    session_start();
}

mysqli_report(MYSQLI_REPORT_ERROR | MYSQLI_REPORT_STRICT);

function db(): mysqli
{
    static $connection = null;
    if ($connection instanceof mysqli) {
        return $connection;
    }

    if (in_array(DB_HOST, ['DB_HOST', 'your-mysql-host'], true) ||
        in_array(DB_USER, ['DB_USER', 'your-mysql-username'], true) ||
        in_array(DB_PASSWORD, ['DB_PASSWORD', 'your-mysql-password'], true) ||
        in_array(DB_NAME, ['DB_NAME', 'your-database-name'], true)) {
        throw new RuntimeException('Database configuration is incomplete. Update DB_HOST, DB_USER, DB_PASSWORD, and DB_NAME in db.php.');
    }

    try {
        $connection = new mysqli(DB_HOST, DB_USER, DB_PASSWORD, DB_NAME);
        $connection->set_charset('utf8mb4');
    } catch (mysqli_sql_exception $exception) {
        error_log('Library database connection failed: ' . $exception->getMessage());
        if (getenv('APP_ENV') === 'development') {
            throw new RuntimeException('Database connection failed. Check your local database settings and ensure the database server is running.', 0, $exception);
        }
        throw new RuntimeException('The database is temporarily unavailable. Please try again later.', 0, $exception);
    }

    return $connection;
}

function db_select(mysqli $connection, string $sql): mysqli_result
{
    $statement = $connection->prepare($sql);
    $statement->execute();
    return $statement->get_result();
}

function e($value): string
{
    return htmlspecialchars((string) $value, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
}

function csrf_token(): string
{
    if (empty($_SESSION['csrf_token'])) {
        $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
    }
    return $_SESSION['csrf_token'];
}

function csrf_field(): string
{
    return '<input type="hidden" name="csrf_token" value="' . e(csrf_token()) . '">';
}

function verify_csrf(): void
{
    $submitted = $_POST['csrf_token'] ?? '';
    if (!is_string($submitted) || !hash_equals(csrf_token(), $submitted)) {
        http_response_code(400);
        exit('The form expired or was invalid. Please go back, reload the page, and try again.');
    }
}

function require_admin(): void
{
    if (empty($_SESSION['admin_id'])) {
        flash('error', 'Please sign in to continue.');
        header('Location: login.php');
        exit;
    }
}

function flash(string $type, string $message): void
{
    $_SESSION['flash_messages'][] = ['type' => $type, 'message' => $message];
}

function render_flashes(): void
{
    $messages = $_SESSION['flash_messages'] ?? [];
    unset($_SESSION['flash_messages']);
    foreach ($messages as $message) {
        $type = $message['type'] === 'success' ? 'success' : 'error';
        echo '<div class="alert alert-' . $type . '" role="status">' . e($message['message']) . '</div>';
    }
}

function page_start(string $title, bool $public = false): void
{
    $loggedIn = !empty($_SESSION['admin_id']);
    $pageTitle = e($title);
    echo '<!doctype html><html lang="en"><head><meta charset="utf-8"><meta name="viewport" content="width=device-width, initial-scale=1"><meta name="theme-color" content="#123b6d"><title>' . $pageTitle . ' · BlueShelf Library</title><link rel="stylesheet" href="style.css"></head><body>';
    echo '<header class="topbar"><a class="brand" href="index.php"><span class="brand-mark" aria-hidden="true">B</span><span>BlueShelf<span class="brand-sub">LIBRARY</span></span></a><button class="menu-toggle" type="button" aria-label="Toggle navigation" aria-expanded="false">☰</button><nav class="topnav" aria-label="Main navigation">';
    echo '<a href="index.php">Home</a>';
    if ($loggedIn) {
        echo '<a href="dashboard.php">Dashboard</a><a href="books.php">Books</a><a href="students.php">Students</a><a href="issue_book.php">Loans</a><form class="nav-logout" method="post" action="logout.php">' . csrf_field() . '<button class="nav-login" type="submit">Sign out</button></form>';
    } elseif ($public) {
        echo '<a href="login.php">Admin login</a><a class="nav-login" href="register.php">Get started</a>';
    }
    echo '</nav></header>';

    if ($loggedIn && !$public) {
        echo '<div class="app-shell"><aside class="sidebar"><div class="sidebar-label">LIBRARY ADMIN</div><a href="dashboard.php">▦ <span>Overview</span></a><a href="books.php">▤ <span>Book catalog</span></a><a href="students.php">♙ <span>Students</span></a><a href="issue_book.php">⇄ <span>Issue / return</span></a><a href="search.php">⌕ <span>Search catalog</span></a><div class="sidebar-bottom"><span>Signed in as</span><strong>' . e($_SESSION['admin_name'] ?? 'Admin') . '</strong><form method="post" action="logout.php">' . csrf_field() . '<button class="sidebar-logout" type="submit">Sign out →</button></form></div></aside><main class="main-content"><div class="content-inner">';
        render_flashes();
        return;
    }
    echo '<main class="public-content">';
    render_flashes();
}

function page_end(bool $public = false): void
{
    if (!empty($_SESSION['admin_id']) && !$public) {
        echo '</div></main></div>';
    } else {
        echo '</main>';
    }
    echo '<footer class="footer"><span>© ' . date('Y') . ' BlueShelf Library</span><span>Built for curious minds.</span></footer><script src="script.js" defer></script></body></html>';
}

function redirect(string $location): void
{
    header('Location: ' . $location);
    exit;
}

function post_string(string $key): string
{
    $value = $_POST[$key] ?? '';
    return is_string($value) ? trim($value) : '';
}

function get_string(string $key): string
{
    $value = $_GET[$key] ?? '';
    return is_string($value) ? trim($value) : '';
}
