<?php
require_once "config.php";

csrf_token();

if ($_SERVER['REQUEST_METHOD'] === 'POST') {

    csrf_check();

    $username = trim($_POST['username']);
    $password = trim($_POST['password']);

    if (empty($username) || empty($password)) {
        $error = "Username dan password wajib diisi!";
    } else {

        $stmt = $pdo->prepare("SELECT * FROM users WHERE username = ?");
        $stmt->execute([$username]);
        $user = $stmt->fetch();

        if ($user && password_verify($password, $user['password_hash'])) {

            session_regenerate_id(true);

            $_SESSION['user_id'] = $user['id'];
            $_SESSION['name']    = $user['name'];

            // GET ROLE
            $role = $pdo->prepare("SELECT role_name FROM roles WHERE id = ?");
            $role->execute([$user['role_id']]);

            $_SESSION['role'] = $role->fetchColumn();

            // REDIRECT
            if ($_SESSION['role'] === "admin") {
                header("Location: /sistemnotaris/admin/dashboard.php");
            } else {
                header("Location: /sistemnotaris/user/dashboard.php");
            }

            exit;
        }

        $error = "Username atau password salah!";
    }
}
?>

<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Login Sistem Notaris</title>

    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">

    <link href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.css" rel="stylesheet">

    <style>

        body{
            min-height:100vh;
            display:flex;
            align-items:center;
            justify-content:center;
            background:
                linear-gradient(135deg,#4e73df 0%,#224abe 100%);
            font-family:'Segoe UI',sans-serif;
            overflow:hidden;
        }

        .login-wrapper{
            width:100%;
            padding:20px;
        }

        .login-card{
            border:none;
            border-radius:25px;
            backdrop-filter:blur(10px);
            background:rgba(255,255,255,0.95);
            box-shadow:0 10px 35px rgba(0,0,0,0.2);
            animation:fadeIn .5s ease;
        }

        @keyframes fadeIn{
            from{
                opacity:0;
                transform:translateY(20px);
            }
            to{
                opacity:1;
                transform:translateY(0);
            }
        }

        .logo-icon{
            width:80px;
            height:80px;
            background:#4e73df;
            color:white;
            border-radius:50%;
            display:flex;
            align-items:center;
            justify-content:center;
            margin:auto;
            font-size:35px;
            margin-bottom:15px;
            box-shadow:0 5px 15px rgba(78,115,223,.4);
        }

        .title{
            font-weight:700;
            color:#224abe;
        }

        .subtitle{
            color:#6c757d;
            font-size:14px;
        }

        .form-group{
            position:relative;
        }

        .form-control{
            height:50px;
            border-radius:12px;
            padding-left:45px;
            border:1px solid #dce1ec;
            transition:.3s;
        }

        .form-control:focus{
            border-color:#4e73df;
            box-shadow:0 0 0 0.15rem rgba(78,115,223,.25);
        }

        .input-icon{
            position:absolute;
            top:14px;
            left:15px;
            color:#6c757d;
            font-size:18px;
        }

        .password-toggle{
            position:absolute;
            top:14px;
            right:15px;
            cursor:pointer;
            color:#6c757d;
        }

        .btn-login{
            height:50px;
            border-radius:12px;
            font-weight:600;
            transition:.3s;
        }

        .btn-login:hover{
            transform:translateY(-2px);
        }

        .btn-scan{
            height:50px;
            border-radius:12px;
            font-weight:600;
        }

        .alert{
            border-radius:12px;
        }

        .footer-text{
            font-size:13px;
            color:#999;
        }

    </style>
</head>

<body>

<div class="login-wrapper">

    <div class="container">

        <div class="row justify-content-center">

            <div class="col-lg-4 col-md-6">

                <div class="card login-card p-4">

                    <div class="card-body">

                        <div class="text-center mb-4">

                            <div class="logo-icon">
                                <i class="bi bi-shield-lock"></i>
                            </div>

                            <h3 class="title mb-1">
                                Sistem Notaris
                            </h3>

                            <div class="subtitle">
                                Silakan login untuk melanjutkan
                            </div>

                        </div>

                        <?php if (!empty($error)): ?>
                            <div class="alert alert-danger text-center">
                                <i class="bi bi-exclamation-triangle"></i>
                                <?= e($error); ?>
                            </div>
                        <?php endif; ?>

                        <form method="POST" id="loginForm">

                            <input 
                                type="hidden" 
                                name="csrf_token" 
                                value="<?= e($_SESSION['csrf_token']); ?>"
                            >

                            <!-- USERNAME -->
                            <div class="mb-3 form-group">

                                <i class="bi bi-person input-icon"></i>

                                <input
                                    type="text"
                                    name="username"
                                    class="form-control"
                                    placeholder="Masukkan username"
                                    autocomplete="username"
                                    required
                                >

                            </div>

                            <!-- PASSWORD -->
                            <div class="mb-3 form-group">

                                <i class="bi bi-lock input-icon"></i>

                                <input
                                    type="password"
                                    name="password"
                                    id="passwordField"
                                    class="form-control"
                                    placeholder="Masukkan password"
                                    autocomplete="current-password"
                                    required
                                >

                                <i
                                    id="togglePassword"
                                    class="bi bi-eye password-toggle"
                                ></i>

                            </div>

                            <!-- REMEMBER -->
                            <div class="d-flex justify-content-between mb-3">

                                <div class="form-check">

                                    <input
                                        class="form-check-input"
                                        type="checkbox"
                                        id="remember"
                                    >

                                    <label class="form-check-label" for="remember">
                                        Ingat saya
                                    </label>

                                </div>

                                <a href="#" class="text-decoration-none">
                                    Lupa Password?
                                </a>

                            </div>

                            <!-- LOGIN BUTTON -->
                            <button
                                type="submit"
                                id="loginBtn"
                                class="btn btn-primary btn-login w-100 mb-3"
                            >
                                <span id="btnText">
                                    <i class="bi bi-box-arrow-in-right"></i>
                                    Login
                                </span>
                            </button>


                        </form>

                       <div class="text-center mt-4 footer-text">
                        © <?= date('Y'); ?> 
                        <a href="https://cvsatriateknologi.com" 
                           target="_blank" 
                           rel="noopener noreferrer"
                           style="color: inherit; text-decoration: none;">
                            CV Satria Teknologi
                        </a>
                    </div>
                    </div>

                </div>

            </div>

        </div>

    </div>

</div>

<script>

    // TOGGLE PASSWORD
    document.getElementById('togglePassword').onclick = function(){

        const passwordField =
            document.getElementById('passwordField');

        const icon = this;

        if(passwordField.type === "password"){

            passwordField.type = "text";

            icon.classList.remove("bi-eye");
            icon.classList.add("bi-eye-slash");

        }else{

            passwordField.type = "password";

            icon.classList.remove("bi-eye-slash");
            icon.classList.add("bi-eye");
        }
    };

    // BUTTON LOADING
    document.getElementById('loginForm')
        .addEventListener('submit', function(){

        const btn = document.getElementById('loginBtn');

        btn.disabled = true;

        btn.innerHTML = `
            <span class="spinner-border spinner-border-sm"></span>
            Memproses...
        `;
    });

</script>

</body>
</html>