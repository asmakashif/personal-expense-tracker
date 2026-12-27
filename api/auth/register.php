<?php
declare(strict_types=1);

require_once __DIR__ . '/../common.php';

api(function (): void {
    require_method('POST');
    require_csrf();
    $data = request_data();
    $name = validated_text($data['name'] ?? null, 'Name', 120);
    $emailInput = $data['email'] ?? null;
    $email = is_string($emailInput) ? strtolower(trim($emailInput)) : '';
    $password = $data['password'] ?? null;

    if (!filter_var($email, FILTER_VALIDATE_EMAIL) || strlen($email) > 254) {
        throw new ApiException(422, 'Enter a valid email address.');
    }
    if (!is_string($password) || strlen($password) < 10 || strlen($password) > 72) {
        throw new ApiException(422, 'Password must be between 10 and 72 bytes.');
    }

    $pdo = database();
    $check = $pdo->prepare('SELECT id FROM users WHERE email = :email');
    $check->execute(['email' => $email]);
    if ($check->fetch()) {
        throw new ApiException(409, 'An account with that email already exists.');
    }

    try {
        $insert = $pdo->prepare('INSERT INTO users (name, email, password_hash) VALUES (:name, :email, :password_hash)');
        $insert->execute([
            'name' => $name,
            'email' => $email,
            'password_hash' => password_hash($password, PASSWORD_DEFAULT),
        ]);
    } catch (PDOException $error) {
        if ($error->getCode() === '23000') {
            throw new ApiException(409, 'An account with that email already exists.');
        }
        throw $error;
    }
    session_regenerate_id(true);
    $_SESSION['user_id'] = (int)$pdo->lastInsertId();
    respond([
        'user' => ['id' => $_SESSION['user_id'], 'name' => $name, 'email' => $email],
        'csrfToken' => rotate_csrf_token(),
    ], 201);
});
