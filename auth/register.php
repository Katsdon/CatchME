<?php
// auth/register.php — GET form, POST register + seed default dompet & kategori
declare(strict_types=1);

require_once __DIR__ . '/../config.php';
require_once __DIR__ . '/../functions.php';

function register(array $data): array
{
    $errors = [];
    $nama = trim($data['nama'] ?? '');
    $email = trim($data['email'] ?? '');
    $password = $data['password'] ?? '';

    if ($nama === '') {
        $errors[] = 'Nama wajib diisi.';
    }
    if ($email === '') {
        $errors[] = 'Email wajib diisi.';
    } elseif (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
        $errors[] = 'Email tidak valid.';
    }
    if ($password === '') {
        $errors[] = 'Password wajib diisi.';
    } elseif (strlen($password) < 6) {
        $errors[] = 'Password minimal 6 karakter.';
    }

    if ($errors) {
        return ['ok' => false, 'errors' => $errors];
    }

    $stmt = pdo()->prepare('SELECT id FROM users WHERE email = ? LIMIT 1');
    $stmt->execute([$email]);
    $exists = $stmt->fetch();
    if ($exists) {
        return ['ok' => false, 'errors' => ['Email sudah terdaftar.']];
    }

    pdo()->beginTransaction();
    try {
        $stmt = pdo()->prepare('INSERT INTO users (nama, email, password_hash) VALUES (?, ?, ?)');
        $stmt->execute([$nama, $email, password_hash($password, PASSWORD_DEFAULT)]);
        $userId = (int)pdo()->lastInsertId();

        // Seed default dompet & kategori
        pdo()->prepare('INSERT INTO dompet (user_id, nama, saldo) VALUES (?, ?, 0)')
            ->execute([$userId, 'Tunai']);
        pdo()->prepare('INSERT INTO kategori (user_id, nama, tipe) VALUES (?, ?, ?)')
            ->execute([$userId, 'Gaji', 'pemasukan']);
        pdo()->prepare('INSERT INTO kategori (user_id, nama, tipe) VALUES (?, ?, ?)')
            ->execute([$userId, 'Makanan', 'pengeluaran']);
        pdo()->prepare('INSERT INTO kategori (user_id, nama, tipe) VALUES (?, ?, ?)')
            ->execute([$userId, 'Transportasi', 'pengeluaran']);

        pdo()->commit();
    } catch (Throwable $e) {
        pdo()->rollBack();
        return ['ok' => false, 'errors' => ['Gagal mendaftar. Coba lagi.']];
    }

    $_SESSION['user_id'] = $userId;
    $_SESSION['nama'] = $nama;
    $_SESSION['email'] = $email;

    return ['ok' => true];
}

// Handle direct request (self-posting page)
if (basename($_SERVER['SCRIPT_NAME'] ?? '') === 'register.php') {
    if ($_SERVER['REQUEST_METHOD'] === 'POST') {
        if (!csrfValid($_POST['csrf_token'] ?? '')) {
            http_response_code(403);
            die('Token CSRF tidak valid.');
        }
        $result = register($_POST);
        if ($result['ok']) {
            header('Location: ' . BASE_URL . '/dashboard/index.php');
            exit;
        }
        foreach ($result['errors'] as $err) {
            flashSet('error', $err);
        }
        header('Location: ' . BASE_URL . '/auth/register.php');
        exit;
    }
    include __DIR__ . '/../includes/header.php';
    include __DIR__ . '/../includes/sidebar.php';
    ?>
<main class="container py-4">
    <div class="row justify-content-center">
        <div class="col-md-6 col-sm-10">
            <div class="card">
                <div class="card-body">
                    <h2>Daftar</h2>
                    <?php include __DIR__ . '/../includes/flash.php'; ?>
                    <form method="POST" action="">
                        <?php include __DIR__ . '/../includes/csrf-field.php'; ?>
                        <div class="mb-3">
                            <label class="form-label">Nama</label>
                            <input type="text" name="nama" class="form-control" required>
                        </div>
                        <div class="mb-3">
                            <label class="form-label">Email</label>
                            <input type="email" name="email" class="form-control" required>
                        </div>
                        <div class="mb-3">
                            <label class="form-label">Password</label>
                            <input type="password" name="password" class="form-control" required>
                        </div>
                        <button type="submit" class="btn btn-primary w-100">Daftar</button>
                    </form>
                    <p class="mt-3 text-center">Sudah punya akun? <a href="login.php">Masuk</a></p>
                </div>
            </div>
        </div>
    </div>
</main>
    <?php include __DIR__ . '/../includes/footer.php'; ?>
<?php return; }
