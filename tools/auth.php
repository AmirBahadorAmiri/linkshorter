<?php

require_once __DIR__ . '/bootstrap.php';

const ADMIN_DUMMY_HASH = '$2y$12$.vr6OBfSAZn96qOqwdw0GeGyXWyMNKbfjRFj//tSFySlp/fLbY2N6';

function admin_logged_in(): bool {
    return isset($_SESSION['admin_id']);
}

function require_admin(): void {
    if (!admin_logged_in()) {
        header('Location: login.php');
        exit;
    }
}

function attempt_admin_login(string $username, string $password): ?string {
    require_once __DIR__ . '/SQLHelper.php';
    $sqlManager = new SQLHelper();
    $result = $sqlManager->queryPrepared(
        "SELECT admin_id, password_hash, failed_attempts, (locked_until IS NOT NULL AND locked_until > NOW()) AS is_locked FROM `amirbaha_admin_tb` WHERE username = ? LIMIT 1",
        "s",
        [$username]
    );
    $row = $result ? $result->fetch_assoc() : null;

    if (!$row) {
        password_verify($password, ADMIN_DUMMY_HASH);
        return 'Wrong username or password.';
    }

    if ((int) $row['is_locked'] === 1) {
        password_verify($password, ADMIN_DUMMY_HASH);
        return 'Too many attempts. Try again later.';
    }

    if (!password_verify($password, $row['password_hash'])) {
        $failed = (int) $row['failed_attempts'] + 1;
        if ($failed >= 5) {
            $sqlManager->queryPrepared(
                "UPDATE `amirbaha_admin_tb` SET failed_attempts = 0, locked_until = NOW() + INTERVAL 15 MINUTE WHERE admin_id = ?",
                "i",
                [(int) $row['admin_id']]
            );
            return 'Too many attempts. Try again later.';
        }
        $sqlManager->queryPrepared(
            "UPDATE `amirbaha_admin_tb` SET failed_attempts = ? WHERE admin_id = ?",
            "ii",
            [$failed, (int) $row['admin_id']]
        );
        return 'Wrong username or password.';
    }

    $sqlManager->queryPrepared(
        "UPDATE `amirbaha_admin_tb` SET failed_attempts = 0, locked_until = NULL WHERE admin_id = ?",
        "i",
        [(int) $row['admin_id']]
    );
    session_regenerate_id(true);
    $_SESSION['admin_id'] = (int) $row['admin_id'];
    return null;
}

function admin_logout(): void {
    unset($_SESSION['admin_id']);
    session_regenerate_id(true);
}
