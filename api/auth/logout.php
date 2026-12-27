<?php
declare(strict_types=1);

require_once __DIR__ . '/../common.php';

api(function (): void {
    require_method('POST');
    require_csrf();
    unset($_SESSION['user_id']);
    session_regenerate_id(true);
    respond(['message' => 'Signed out.', 'csrfToken' => rotate_csrf_token()]);
});
