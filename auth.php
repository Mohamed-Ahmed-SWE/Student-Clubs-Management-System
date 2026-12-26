<?php
// Shared login, role and form checks. Every page that needs a session includes this file.

require_once __DIR__ . "/connect.php";

if (session_status() === PHP_SESSION_NONE) {
    session_start(['cookie_httponly' => true, 'cookie_samesite' => 'Lax']);
}

// Read the role from the database, so a removed admin or a deleted account loses access at once.
function require_login() {
    global $conn;

    if (isset($_SESSION['user_id'])) {
        $stmt = $conn->prepare("SELECT role FROM register WHERE id = ?");
        $stmt->bind_param("i", $_SESSION['user_id']);
        $stmt->execute();
        $user = $stmt->get_result()->fetch_assoc();
        $stmt->close();

        if ($user) {
            $_SESSION['role'] = $user['role'];
            return;
        }

        session_unset();
    }

    header("Location: Login.php");
    exit();
}

function require_admin() {
    require_login();

    if ($_SESSION['role'] !== 'admin') {
        header("Location: index.php");
        exit();
    }
}

function csrf_field() {
    if (empty($_SESSION['csrf_token'])) {
        $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
    }

    return '<input type="hidden" name="csrf_token" value="' . $_SESSION['csrf_token'] . '">';
}

// Accept a change only when it comes from a form on this site.
function check_csrf() {
    $token = $_POST['csrf_token'] ?? '';

    if ($_SERVER['REQUEST_METHOD'] !== 'POST' || !is_string($token)
        || empty($_SESSION['csrf_token']) || !hash_equals($_SESSION['csrf_token'], $token)) {
        http_response_code(403);
        exit("This request is not valid. Go back, refresh the page and try again.");
    }
}

// Stop password guessing: five wrong passwords block the account's login for 15 minutes.
function too_many_logins($account) {
    global $conn;

    $key = hash('sha256', $account);
    $stmt = $conn->prepare("SELECT COUNT(*) FROM login_attempts WHERE account = ? AND attempted_at > NOW() - INTERVAL 15 MINUTE");
    $stmt->bind_param("s", $key);
    $stmt->execute();

    return $stmt->get_result()->fetch_row()[0] >= 5;
}

function add_failed_login($account) {
    global $conn;

    $conn->query("DELETE FROM login_attempts WHERE attempted_at < NOW() - INTERVAL 1 DAY");
    $key = hash('sha256', $account);
    $stmt = $conn->prepare("INSERT INTO login_attempts (account) VALUES (?)");
    $stmt->bind_param("s", $key);
    $stmt->execute();
}

function clear_failed_logins($account) {
    global $conn;

    $key = hash('sha256', $account);
    $stmt = $conn->prepare("DELETE FROM login_attempts WHERE account = ?");
    $stmt->bind_param("s", $key);
    $stmt->execute();
}
