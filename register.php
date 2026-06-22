<?php
require_once "config.php";

// Generate CSRF token
csrf_token();

$message = "";

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    csrf_check();

    $name     = trim($_POST['name']);
    $username = trim($_POST['username']);
    $password = trim($_POST['password']);
    $role_id  = trim($_POST['role_id']);

    if ($name === "" || $username === "" || $password === "" || $role_id === "") {
        $message = "<div class='alert alert-danger'>Semua field harus diisi.</div>";
    } else {

        // Cek apakah username sudah ada
        $check = $pdo->prepare("SELECT id FROM users WHERE username = ?");
        $check->execute([$username]);

        if ($check->rowCount() > 0) {
            $message = "<div class='alert alert-danger'>Username sudah digunakan.</div>";
        } else {
            // Insert dengan prepared statement
            $insert = $pdo->prepare("
                INSERT INTO users (name, username, password_hash, role_id)
                VALUES (?, ?, ?, ?)
            ");

            $hashed = password_hash($password, PASSWORD_BCRYPT);

            if ($insert->execute([$name, $username, $hashed, $role_id])) {
                $message = "<div class='alert alert-success'>Akun berhasil dibuat!</div>";
            } else {
                $message = "<div class='alert alert-danger'>Gagal membuat akun.</div>";
            }
        }
    }
}

// Ambil role (admin / karyawan)
$roles = $pdo->query("SELECT * FROM roles")->fetchAll();

?>
<!DOCTYPE html>
<html>
<head>
    <title>Buat Akun Baru - Sistem Notaris</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
</head>
<body class="bg-light">

<div class="container mt-5">

    <div class="row justify-content-center">
        <div class="col-md-6">

            <div class="card shadow">
                <div class="card-header bg-primary text-white">
                    <h4 class="text-center">Buat Akun Baru</h4>
                </div>

                <div class="card-body">

                    <?= $message ?>

                    <form method="POST">
                        <input type="hidden" name="csrf_token" value="<?= e($_SESSION['csrf_token']); ?>">

                        <div class="mb-3">
                            <label>Nama Lengkap</label>
                            <input type="text" name="name" class="form-control" required>
                        </div>

                        <div class="mb-3">
                            <label>Username</label>
                            <input type="text" name="username" class="form-control" required>
                        </div>

                        <div class="mb-3">
                            <label>Password</label>
                            <input type="password" name="password" class="form-control" required>
                        </div>

                        <div class="mb-3">
                            <label>Role Akses</label>
                            <select name="role_id" class="form-control" required>
                                <?php foreach($roles as $r): ?>
                                    <option value="<?= e($r['id']); ?>">
                                        <?= e($r['role_name']); ?>
                                    </option>
                                <?php endforeach; ?>
                            </select>
                        </div>

                        <button class="btn btn-success w-100">Buat Akun</button>

                    </form>

                </div>

                <div class="card-footer text-center">
                    <a href="/notaris/index.php">Kembali ke Login</a>
                </div>

            </div>

        </div>
    </div>

</div>

</body>
</html>
