<?php
declare(strict_types=1);

require __DIR__ . '/config.php';

header('Content-Type: application/json; charset=utf-8');

$input = json_decode((string) file_get_contents('php://input'), true);
if (!is_array($input)) {
    $input = [];
}
$action = $_GET['action'] ?? ($input['action'] ?? '');

function respond(bool $success, string $message, array $extra = [], int $status = 200): void
{
    http_response_code($status);
    echo json_encode(array_merge(['success' => $success, 'message' => $message], $extra), JSON_UNESCAPED_UNICODE);
    exit;
}

function currentUser(PDO $pdo): ?array
{
    if (empty($_SESSION['user_id'])) {
        return null;
    }
    $statement = $pdo->prepare('SELECT id, username FROM users WHERE id = :id');
    $statement->execute(['id' => $_SESSION['user_id']]);
    $user = $statement->fetch();
    return $user ?: null;
}

switch ($action) {
    case 'register':
        $username = trim((string) ($input['username'] ?? ''));
        $password = (string) ($input['password'] ?? '');

        if ($username === '' || $password === '') {
            respond(false, 'Username dan password wajib diisi.', [], 422);
        }
        if (strlen($password) < 6) {
            respond(false, 'Password minimal 6 karakter.', [], 422);
        }

        $check = $pdo->prepare('SELECT id FROM users WHERE username = :username');
        $check->execute(['username' => $username]);
        if ($check->fetch()) {
            respond(false, 'Username sudah terdaftar.', [], 409);
        }

        $statement = $pdo->prepare('INSERT INTO users (username, password_hash) VALUES (:username, :password_hash)');
        $statement->execute([
            'username' => $username,
            'password_hash' => password_hash($password, PASSWORD_DEFAULT),
        ]);
        respond(true, 'Registrasi berhasil.');

    case 'login':
        $username = trim((string) ($input['username'] ?? ''));
        $password = (string) ($input['password'] ?? '');
        $statement = $pdo->prepare('SELECT * FROM users WHERE username = :username');
        $statement->execute(['username' => $username]);
        $user = $statement->fetch();

        if (!$user || !password_verify($password, $user['password_hash'])) {
            respond(false, 'Username atau password salah.', [], 401);
        }
        session_regenerate_id(true);
        $_SESSION['user_id'] = (int) $user['id'];
        respond(true, 'Login berhasil.', ['user' => currentUser($pdo)]);

    case 'session':
        $user = currentUser($pdo);
        respond(true, $user ? 'Sesi aktif.' : 'Belum login.', ['user' => $user]);

    case 'logout':
        $_SESSION = [];
        if (ini_get('session.use_cookies')) {
            $params = session_get_cookie_params();
            setcookie(session_name(), '', time() - 42000, $params['path'], $params['domain'], $params['secure'], $params['httponly']);
        }
        session_destroy();
        respond(true, 'Anda sudah logout.');

    case 'update':
        $user = currentUser($pdo);
        if (!$user) {
            respond(false, 'Silakan login kembali.', [], 401);
        }
        $username = trim((string) ($input['username'] ?? ''));
        $password = (string) ($input['password'] ?? '');
        if ($username === '' || $password === '') {
            respond(false, 'Username dan password wajib diisi.', [], 422);
        }
        if (strlen($password) < 6) {
            respond(false, 'Password minimal 6 karakter.', [], 422);
        }
        $check = $pdo->prepare('SELECT id FROM users WHERE username = :username AND id <> :id');
        $check->execute(['username' => $username, 'id' => $user['id']]);
        if ($check->fetch()) {
            respond(false, 'Username sudah digunakan akun lain.', [], 409);
        }
        $statement = $pdo->prepare('UPDATE users SET username = :username, password_hash = :password_hash WHERE id = :id');
        $statement->execute([
            'username' => $username,
            'password_hash' => password_hash($password, PASSWORD_DEFAULT),
            'id' => $user['id'],
        ]);
        respond(true, 'Data berhasil diperbarui.', ['user' => currentUser($pdo)]);

    default:
        respond(false, 'Aksi tidak dikenal.', [], 404);
}
