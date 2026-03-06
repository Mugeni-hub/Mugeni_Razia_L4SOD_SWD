<?php
// config/session.php
if (session_status() == PHP_SESSION_NONE) {
    session_start();
}

class SessionManager {
    public static function startSession() {
        if (session_status() == PHP_SESSION_NONE) {
            session_start();
        }
    }

    public static function setUser($userData) {
        $_SESSION['user_id'] = $userData['UserID'];
        $_SESSION['username'] = $userData['Username'];
        $_SESSION['fullname'] = $userData['FullName'];
        $_SESSION['user_role'] = $userData['UserRole'];
        $_SESSION['logged_in'] = true;
    }

    public static function isLoggedIn() {
        return isset($_SESSION['logged_in']) && $_SESSION['logged_in'] === true;
    }

    public static function logout() {
        $_SESSION = array();
        if (ini_get("session.use_cookies")) {
            $params = session_get_cookie_params();
            setcookie(session_name(), '', time() - 42000,
                $params["path"], $params["domain"],
                $params["secure"], $params["httponly"]
            );
        }
        session_destroy();
    }

    public static function getUserRole() {
        return $_SESSION['user_role'] ?? null;
    }

    public static function getUsername() {
        return $_SESSION['username'] ?? null;
    }

    public static function getFullName() {
        return $_SESSION['fullname'] ?? null;
    }
}
?>