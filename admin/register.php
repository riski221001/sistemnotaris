<?php
require_once "../config.php";
require_login();
require_admin(); // hanya admin yang boleh CRUD user + reset password

csrf_token();

// Ambil semua role
$roles = $pdo->query("SELECT * FROM roles ORDER BY id")->fetchAll();

// ===========================
// INSERT USER BARU
// ===========================
$message = "";

if (isset($_POST['add_user'])) {
    csrf_check();

    $name     = trim($_POST['name']);
    $username = trim($_POST['username']);
    $password = trim($_POST['password']);
    $role_id  = intval($_POST['role_id']);

    // Validasi
    if ($name === "" || $username === "" || $password === "") {
        $message = "<div class='alert alert-danger'>Semua field wajib diisi.</div>";
    } else {
        // Cek username
        $check = $pdo->prepare("SELECT id FROM users WHERE username=?");
        $check->execute([$username]);

        if ($check->fetch()) {
            $message = "<div class='alert alert-danger'>Username sudah digunakan.</div>";
        } else {
            $insert = $pdo->prepare("
                INSERT INTO users (name, username, password_hash, role_id)
                VALUES (?, ?, ?, ?)
            ");
            $hashed = password_hash($password, PASSWORD_BCRYPT);
            $insert->execute([$name, $username, $hashed, $role_id]);

            $message = "<div class='alert alert-success'>User berhasil dibuat.</div>";
        }
    }
}

// ===========================
// UPDATE USER
// ===========================
if (isset($_POST['edit_user'])) {
    csrf_check();

    $id       = intval($_POST['id']);
    $name     = trim($_POST['name']);
    $username = trim($_POST['username']);
    $role_id  = intval($_POST['role_id']);

    $stmt = $pdo->prepare("
        UPDATE users
        SET name=?, username=?, role_id=?
        WHERE id=?
    ");

    $stmt->execute([$name, $username, $role_id, $id]);
    $message = "<div class='alert alert-success'>User berhasil diperbarui.</div>";
}

// ===========================
// RESET PASSWORD USER
// ===========================
if (isset($_POST['reset_password'])) {
    csrf_check();

    $id       = intval($_POST['id']);
    $password = trim($_POST['new_password']);

    if ($password !== "") {
        $hashed = password_hash($password, PASSWORD_BCRYPT);

        $stmt = $pdo->prepare("UPDATE users SET password_hash=? WHERE id=?");
        $stmt->execute([$hashed, $id]);

        $message = "<div class='alert alert-success'>Password berhasil direset.</div>";
    }
}

// ===========================
// DELETE USER
// ===========================
if (isset($_GET['delete'])) {
    $id = intval($_GET['delete']);

    // Admin tidak boleh hapus dirinya sendiri
    if ($id != $_SESSION['user_id']) {
        $del = $pdo->prepare("DELETE FROM users WHERE id=? LIMIT 1");
        $del->execute([$id]);
        $message = "<div class='alert alert-success'>User berhasil dihapus.</div>";
    }
}

// ===========================
// GET USER LIST & PAGINATION
// ===========================
$limit  = 10;
$page   = isset($_GET['page']) ? max(1, intval($_GET['page'])) : 1;
$offset = ($page - 1) * $limit;

$total_data  = $pdo->query("SELECT COUNT(*) FROM users")->fetchColumn();
$total_pages = ceil($total_data / $limit);

$users = $pdo->query("
    SELECT u.*, r.role_name
    FROM users u
    LEFT JOIN roles r ON r.id = u.role_id
    ORDER BY u.id DESC
    LIMIT $limit OFFSET $offset
")->fetchAll();
?>
<!DOCTYPE html>
<html lang="id">
<head>

    <meta charset="UTF-8">

    <meta name="viewport"
          content="width=device-width, initial-scale=1.0">

    <title>Kelola User - Sistem Notaris</title>

    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css"
          rel="stylesheet">

    <link href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.css"
          rel="stylesheet">

    <style>

        body{
            background:#f4f7fb;
            font-family:'Segoe UI',sans-serif;
        }

        .content{
            margin-left:260px;
            padding:30px;
        }

        .topbar{
            background:white;
            padding:20px;
            border-radius:20px;
            margin-bottom:25px;
            box-shadow:0 4px 15px rgba(0,0,0,.05);
        }

        .page-title{
            font-weight:700;
            margin:0;
        }

        .card-custom{
            border:none;
            border-radius:20px;
            box-shadow:0 4px 15px rgba(0,0,0,.05);
        }

        .table{
            vertical-align:middle;
        }

        .table thead{
            background:#111827;
            color:white;
        }

        .btn{
            border-radius:10px;
        }

        .form-control{
            border-radius:10px;
            height:45px;
        }

        .modal-content{
            border-radius:20px;
            border:none;
        }

        @media(max-width:768px){

            .content{
                margin-left:0;
                padding:15px;
            }
        }

    </style>

</head>

<body>

<!-- SIDEBAR -->
<?php include "sidebar.php"; ?>

<!-- CONTENT -->
<div class="content">

    <!-- TOPBAR -->
    <div class="topbar d-flex justify-content-between align-items-center">

        <div>

            <h3 class="page-title">
                Kelola User
            </h3>

            <small class="text-muted">
                Kelola data user sistem
            </small>

        </div>

        <a href="dashboard.php"
           class="btn btn-dark">

            <i class="bi bi-arrow-left"></i>
            Dashboard

        </a>

    </div>

    <?= $message ?>

    <!-- BUTTON TAMBAH USER -->
    <div class="mb-4">
        <button class="btn btn-primary" data-bs-toggle="modal" data-bs-target="#addUserModal">
            <i class="bi bi-person-plus"></i> Kelola User
        </button>
    </div>

    <!-- TABEL USER -->
    <div class="card card-custom">
        <div class="card-header bg-dark text-white py-3">
            <i class="bi bi-people"></i> Data User
        </div>
        <div class="card-body">
            <div class="table-responsive">
                <table class="table table-hover align-middle">
                    <thead>
                        <tr>
                            <th width="50">No</th>
                            <th>Nama</th>
                            <th>Username</th>
                            <th>Role</th>
                            <th width="280">Aksi</th>
                        </tr>
                    </thead>

        <tbody>
            <?php $no = $offset + 1; ?>
            <?php foreach ($users as $u): ?>
            <tr>
                <td><?= $no++; ?></td>
                <td><?= e($u['name']); ?></td>
                <td><?= e($u['username']); ?></td>
                <td><?= e($u['role_name']); ?></td>

                <td>
                    <button class="btn btn-warning btn-sm"
                            data-bs-toggle="modal"
                            data-bs-target="#editUser<?= $u['id']; ?>">
                        <i class="bi bi-pencil-square"></i> Edit
                    </button>

                    <button class="btn btn-info btn-sm text-white"
                            data-bs-toggle="modal"
                            data-bs-target="#resetPass<?= $u['id']; ?>">
                        <i class="bi bi-key"></i> Reset Password
                    </button>

                    <?php if ($u['id'] != $_SESSION['user_id']): ?>
                        <button class="btn btn-danger btn-sm"
                                data-bs-toggle="modal"
                                data-bs-target="#deleteUser<?= $u['id']; ?>">
                            <i class="bi bi-trash"></i> Hapus
                        </button>
                    <?php endif; ?>
                </td>
            </tr>
            <?php endforeach; ?>
        </tbody>
                </table>
            </div>

            <!-- PAGINATION -->
            <nav class="mt-4">
                <ul class="pagination justify-content-center">
                    <?php for($i = 1; $i <= $total_pages; $i++): ?>
                        <li class="page-item <?= ($i == $page ? 'active' : '') ?>">
                            <a class="page-link" href="?page=<?= $i; ?>">
                                <?= $i; ?>
                            </a>
                        </li>
                    <?php endfor; ?>
                </ul>
            </nav>

        </div>
    </div>

</div>


<!-- ============= MODAL TAMBAH USER ============= -->
<div class="modal fade" id="addUserModal">
    <div class="modal-dialog">
        <form method="POST" class="modal-content">

            <div class="modal-header">
                <h5 class="modal-title">Tambah User Baru</h5>
                <button class="btn-close" data-bs-dismiss="modal"></button>
            </div>

            <div class="modal-body">
                <input type="hidden" name="csrf_token" value="<?= e($_SESSION['csrf_token']); ?>">
                <input type="hidden" name="add_user" value="1">

                <div class="mb-3">
                    <label>Nama</label>
                    <input name="name" class="form-control" required>
                </div>

                <div class="mb-3">
                    <label>Username</label>
                    <input name="username" class="form-control" required>
                </div>

                <div class="mb-3">
                    <label>Password</label>
                    <input name="password" type="password" class="form-control" required>
                </div>

                <div class="mb-3">
                    <label>Role</label>
                    <select name="role_id" class="form-control">
                        <?php foreach($roles as $r): ?>
                            <option value="<?= $r['id']; ?>"><?= e($r['role_name']); ?></option>
                        <?php endforeach; ?>
                    </select>
                </div>

            </div>

            <div class="modal-footer">
                <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Tutup</button>
                <button class="btn btn-primary"><i class="bi bi-save"></i> Simpan</button>
            </div>

        </form>
    </div>
</div>


<!-- ============= MODAL EDIT USER + RESET PASSWORD ============= -->
<?php foreach ($users as $u): ?>

<!-- EDIT USER -->
<div class="modal fade" id="editUser<?= $u['id']; ?>">
    <div class="modal-dialog">
        <form method="POST" class="modal-content">

            <div class="modal-header">
                <h5>Edit User</h5>
                <button class="btn-close" data-bs-dismiss="modal"></button>
            </div>

            <div class="modal-body">

                <input type="hidden" name="csrf_token" value="<?= $_SESSION['csrf_token'] ?>">
                <input type="hidden" name="edit_user" value="1">
                <input type="hidden" name="id" value="<?= $u['id']; ?>">

                <div class="mb-3">
                    <label>Nama</label>
                    <input name="name" class="form-control" value="<?= e($u['name']); ?>" required>
                </div>

                <div class="mb-3">
                    <label>Username</label>
                    <input name="username" class="form-control" value="<?= e($u['username']); ?>" required>
                </div>

                <div class="mb-3">
                    <label>Role</label>
                    <select name="role_id" class="form-control">
                        <?php foreach ($roles as $r): ?>
                            <option value="<?= $r['id']; ?>" <?= ($r['id']==$u['role_id'])?"selected":"" ?>>
                                <?= e($r['role_name']); ?>
                            </option>
                        <?php endforeach; ?>
                    </select>
                </div>

            </div>

            <div class="modal-footer">
                <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Tutup</button>
                <button class="btn btn-success"><i class="bi bi-check-circle"></i> Update</button>
            </div>

        </form>
    </div>
</div>


<!-- RESET PASSWORD -->
<div class="modal fade" id="resetPass<?= $u['id']; ?>">
    <div class="modal-dialog">
        <form method="POST" class="modal-content">

            <div class="modal-header">
                <h5>Reset Password</h5>
                <button class="btn-close" data-bs-dismiss="modal"></button>
            </div>

            <div class="modal-body">
                <input type="hidden" name="csrf_token" value="<?= $_SESSION['csrf_token']; ?>">
                <input type="hidden" name="reset_password" value="1">
                <input type="hidden" name="id" value="<?= $u['id']; ?>">

                <label>Password Baru</label>
                <input name="new_password" type="password" class="form-control" required>
            </div>

            <div class="modal-footer">
                <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Tutup</button>
                <button class="btn btn-warning text-white"><i class="bi bi-key"></i> Reset</button>
            </div>

        </form>
    </div>
</div>

<!-- MODAL DELETE USER -->
<?php if ($u['id'] != $_SESSION['user_id']): ?>
<div class="modal fade" id="deleteUser<?= $u['id']; ?>" tabindex="-1">
    <div class="modal-dialog">
        <form method="GET" class="modal-content">
            <div class="modal-header">
                <h5 class="modal-title">Hapus User</h5>
                <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
            </div>
            <div class="modal-body">
                <input type="hidden" name="delete" value="<?= $u['id']; ?>">
                <p>Yakin ingin menghapus user <b><?= e($u['name']); ?></b>?</p>
            </div>
            <div class="modal-footer">
                <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Batal</button>
                <button type="submit" class="btn btn-danger"><i class="bi bi-trash"></i> Hapus</button>
            </div>
        </form>
    </div>
</div>
<?php endif; ?>

<?php endforeach; ?>


<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js"></script>
</body>
</html>
