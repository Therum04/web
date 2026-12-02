<?php
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

function usuarioActual(): ?array {
    return $_SESSION['usuario'] ?? null;
}

function estaLogueado(): bool {
    return isset($_SESSION['usuario']);
}

function esAdmin(): bool {
    $u = usuarioActual();
    return $u && ($u['rol'] ?? '') === 'admin';
}

function requiereLogin(): void {
    if (!estaLogueado()) {
        header('Location: login.php');
        exit;
    }
}

function csrfToken(): string {
    if (empty($_SESSION['csrf'])) {
        $_SESSION['csrf'] = bin2hex(random_bytes(32));
    }
    return $_SESSION['csrf'];
}

function csrfValido(?string $token): bool {
    return !empty($_SESSION['csrf']) && is_string($token) && hash_equals($_SESSION['csrf'], $token);
}
