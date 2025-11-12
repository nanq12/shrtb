<?php
if (session_status() === PHP_SESSION_NONE) {
    session_start(); // Hanya panggil session_start() jika session belum aktif
}

require_once 'db.php';

function isLoggedIn() {
    return isset($_SESSION['user_id']);
}

function isDeveloper() {
    return isset($_SESSION['role']) && $_SESSION['role'] === 'developer';
}

function login($username, $password, $remember = false) {
    global $conn;
    $stmt = $conn->prepare("SELECT id, password, role FROM users WHERE username = ?");
    $stmt->bind_param("s", $username);
    $stmt->execute();
    $stmt->store_result();
    $stmt->bind_result($id, $hashed_password, $role);
    if ($stmt->fetch() && password_verify($password, $hashed_password)) {
        $_SESSION['user_id'] = $id;
        $_SESSION['role'] = $role;

        // Jika "Ingat Saya" dicentang, set cookie
        if ($remember) {
            $token = bin2hex(random_bytes(32));
            $expiry = time() + (7 * 24 * 60 * 60); // 1 week
            $expiry_db = date('Y-m-d H:i:s', $expiry);

            $stmt_update = $conn->prepare("UPDATE users SET remember_token = ?, remember_token_expiry = ? WHERE id = ?");
            $stmt_update->bind_param("ssi", $token, $expiry_db, $id);
            $stmt_update->execute();

            setcookie('remember_me', $token, $expiry, "/");
        }

        return true;
    }
    return false;
}

function logout() {
    global $conn;
    if (isset($_SESSION['user_id'])) {
        $stmt = $conn->prepare("UPDATE users SET remember_token = NULL, remember_token_expiry = NULL WHERE id = ?");
        $stmt->bind_param("i", $_SESSION['user_id']);
        $stmt->execute();
    }
    session_destroy();
    setcookie('remember_me', '', time() - 3600, "/"); // Hapus cookie
    header('Location: ../pages/login.php');
    exit;
}

function loginWithCookie() {
    if (!isLoggedIn() && isset($_COOKIE['remember_me'])) {
        global $conn;
        $token = $_COOKIE['remember_me'];

        $stmt = $conn->prepare("SELECT id, role FROM users WHERE remember_token = ? AND remember_token_expiry > NOW()");
        $stmt->bind_param("s", $token);
        $stmt->execute();
        $stmt->store_result();
        $stmt->bind_result($id, $role);

        if ($stmt->fetch()) {
            $_SESSION['user_id'] = $id;
            $_SESSION['role'] = $role;
        } else {
            // Invalid or expired token, clear the cookie
            setcookie('remember_me', '', time() - 3600, "/");
        }
    }
}
?>