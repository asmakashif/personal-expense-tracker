<?php
declare(strict_types=1);

require_once __DIR__ . '/../common.php';

api(function (): void {
    require_method('POST');
    require_csrf();
    $data = request_data();
    $emailInput = $data['email'] ?? null;
    $email = is_string($emailInput) ? strtolower(trim($emailInput)) : '';
    $password = $data['password'] ?? null;
    if (!filter_var($email, FILTER_VALIDATE_EMAIL) || !is_string($password) || strlen($password) > 72) {
        throw new ApiException(422, 'Enter a valid email and password.');
    }

    $statement = database()->prepare('SELECT id, name, email, password_hash FROM users WHERE email = :email');
    $statement->execute(['email' => $email]);
    $user = $statement->fetch();
    if (!$user || !password_verify($password, $user['password_hash'])) {
        throw new ApiException(401, 'Email or password is incorrect.');
    }

    session_regenerate_id(true);
    $_SESSION['user_id'] = (int)$user['id'];
    respond([
        'user' => ['id' => (int)$user['id'], 'name' => $user['name'], 'email' => $user['email']],
        'csrfToken' => rotate_csrf_token(),
    ]);
});
