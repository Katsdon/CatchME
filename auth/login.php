<?php
// auth/login.php — GET form, POST authenticate
declare(strict_types=1);

require_once __DIR__ . '/../config.php';
require_once __DIR__ . '/../functions.php';

function login(array $data): array
{
    $errors = [];
    $email = $data['email'] ?? '';
    $password = $data['password'] ?? '';

    if ($email === '') {
        $errors[] = 'Email wajib diisi.';
    }
    if ($password === '') {
        $errors[] = 'Password wajib diisi.';
    }
    if ($errors) {
        return ['ok' => false, 'errors' => $errors];
    }

    $stmt = pdo()->prepare('SELECT id, nama, email, password_hash FROM users WHERE email = ? LIMIT 1');
    $stmt->execute([$email]);
    $user = $stmt->fetch();

    if ($user === false || !password_verify($password, $user['password_hash'])) {
        return ['ok' => false, 'errors' => ['Email atau password salah.']];
    }

    $_SESSION['user_id'] = (int)$user['id'];
    $_SESSION['nama'] = $user['nama'];
    $_SESSION['email'] = $user['email'];

    return ['ok' => true];
}

// Handle direct request (self-posting page)
if (basename($_SERVER['SCRIPT_NAME'] ?? '') === 'login.php') {
    if ($_SERVER['REQUEST_METHOD'] === 'POST') {
        if (!csrfValid($_POST['csrf_token'] ?? '')) {
            http_response_code(403);
            die('Token CSRF tidak valid.');
        }
        $result = login($_POST);
        if ($result['ok']) {
            header('Location: ' . BASE_URL . '/dashboard/index.php');
            exit;
        }
        foreach ($result['errors'] as $err) {
            flashSet('error', $err);
        }
        header('Location: ' . BASE_URL . '/auth/login.php');
        exit;
    }
    // GET: show form
    include __DIR__ . '/../includes/header.php';
    ?>
    <div class="row justify-content-center">
        <div class="col-md-5 col-sm-10">
            <div class="card p-4">
                <?php include __DIR__ . '/../includes/flash.php'; ?>
                <h2 class="h5 fw-bold mb-3">01 / Masuk Terminal</h2>
                <form method="POST" action="">
                    <?php include __DIR__ . '/../includes/csrf-field.php'; ?>
                    <div class="mb-3">
                        <label class="form-label text-xs font-mono text-muted">EMAIL</label>
                        <input type="email" name="email" class="form-control" required>
                    </div>
                    <div class="mb-3">
                        <label class="form-label text-xs font-mono text-muted">PASSWORD</label>
                        <input type="password" name="password" class="form-control" required>
                    </div>
                    <button type="submit" class="btn btn-primary w-100 mb-3">Masuk</button>
                </form>
                <p class="text-center text-sm text-muted mb-0">Belum punya akun? <a href="register.php" class="text-stone-900 fw-semibold text-decoration-none">Daftar →</a></p>
            </div>
        </div>
    </div>
    <?php include __DIR__ . '/../includes/footer.php'; ?>
<?php return; }
