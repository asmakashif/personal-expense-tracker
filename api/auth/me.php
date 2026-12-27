<?php
declare(strict_types=1);

require_once __DIR__ . '/../common.php';

api(function (): void {
    require_method('GET');
    $user = null;
    if (isset($_SESSION['user_id']) && is_int($_SESSION['user_id'])) {
        $statement = database()->prepare('SELECT id, name, email FROM users WHERE id = :id');
        $statement->execute(['id' => $_SESSION['user_id']]);
        $user = $statement->fetch() ?: null;
        if ($user === null) {
            unset($_SESSION['user_id']);
        }
    }
    respond(['user' => $user, 'csrfToken' => $_SESSION['csrf_token']]);
});
