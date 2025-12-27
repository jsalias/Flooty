<?php
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

function current_user(): ?array { 
    return $_SESSION['user'] ?? null; 
}

function is_admin(): bool { 
    return (current_user()['role'] ?? '') === 'admin'; 
}

function is_business(): bool { 
    return (current_user()['role'] ?? '') === 'business'; 
}

function is_logged(): bool { 
    return !empty($_SESSION['user']); 
}

function login(string $email, string $password): bool {
    $stmt = db()->prepare('SELECT * FROM users WHERE email = ? LIMIT 1');
    $stmt->execute([$email]);
    $u = $stmt->fetch();
    if ($u && password_verify($password, $u['password_hash'])) {
        $_SESSION['user'] = [
            'id' => (int)$u['id'],
            'name' => $u['name'],
            'email' => $u['email'],
            'role' => $u['role'] ?? 'user',
            'avatar' => $u['avatar']
        ];
        return true;
    }
    return false;
}

function register_user(array $data): array {
    $errors = [];
    if (!filter_var($data['email'], FILTER_VALIDATE_EMAIL)) $errors[] = 'Email inválido';
    if (strlen($data['password']) < 8) $errors[] = 'La contraseña debe tener 8+ caracteres';
    if ($errors) return ['ok'=>false,'errors'=>$errors];

    $hash = password_hash($data['password'], PASSWORD_DEFAULT);
    $stmt = db()->prepare('INSERT INTO users(name,email,password_hash,role,phone) VALUES (?,?,?,?,?)');
    $role = in_array($data['role'] ?? 'user', ['user','business']) ? $data['role'] : 'user';
    try {
        $stmt->execute([$data['name'],$data['email'],$hash,$role,$data['phone']??null]);
        return ['ok'=>true];
    } catch (PDOException $e) {
        if ($e->getCode()==='23000') return ['ok'=>false,'errors'=>['Email ya registrado']];
        throw $e;
    }
}

function require_login(): void {
    if (!is_logged()) {
        redirect(base_url('login.php'));
        exit;
    }
}

function require_admin(): void {
    if (!is_logged()) {
        redirect(base_url('login.php'));
        exit;
    }

    if (!is_admin()) {
        redirect(base_url('index.php'));
        exit;
    }
}


