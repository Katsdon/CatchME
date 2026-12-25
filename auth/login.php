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
    // GET: show form (minimal inline HTML; shared layout comes in Task 3)
    include __DIR__ . '/../includes/header.php';
    include __DIR__ . '/../includes/sidebar.php';
    ?>
<main class="container py-4">
    <div class="row justify-content-center">
        <div class="col-md-6 col-sm-10">
            <div class="card">
                <div class="card-body">
                    <h2>Masuk</h2>
                    <?php include __DIR__ . '/../includes/flash.php'; ?>
                    <form method="POST" action="">
                        <?php include __DIR__ . '/../includes/csrf-field.php'; ?>
                        <div class="mb-3">
                            <label class="form-label">Email</label>
                            <input type="email" name="email" class="form-control" required>
                        </div>
                        <div class="mb-3">
                            <label class="form-label">Password</label>
                            <input type="password" name="password" class="form-control" required>
                        </div>
                        <button type="submit" class="btn btn-primary w-100">Masuk</button>
                    </form>
                    <p class="mt-3 text-center">Belum punya akun? <a href="register.php">Daftar</a></p>
                </div>
            </div>
        </div>
    </div>
</main>
    <?php include __DIR__ . '/../includes/footer.php'; ?>
<?php return; }
