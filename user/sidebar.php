<div class="sidebar">
<style>
    .sidebar{
    width:260px;
    height:100vh;
    position:fixed;
    left:0;
    top:0;
    background:#111827;
    color:white;

    display:flex;
    flex-direction:column;
    justify-content:space-between;

    overflow-y:auto;
    overflow-x:hidden;

    padding:20px;

    scrollbar-width:thin;
    scrollbar-color:#374151 transparent;
}

/* SCROLLBAR */
.sidebar::-webkit-scrollbar{
    width:6px;
}

.sidebar::-webkit-scrollbar-thumb{
    background:#374151;
    border-radius:10px;
}

.sidebar::-webkit-scrollbar-track{
    background:transparent;
}

/* BRAND */
.brand{
    font-size:22px;
    font-weight:bold;

    display:flex;
    align-items:center;
    gap:10px;

    margin-bottom:25px;
}

/* USER INFO */
.user-info{
    background:rgba(255,255,255,.08);

    border-radius:16px;

    padding:15px;

    display:flex;
    align-items:center;
    gap:12px;

    margin-bottom:25px;
}

.user-avatar{
    font-size:42px;
}

.user-name{
    font-weight:600;
    font-size:15px;
}

/* MENU */
.menu-section{
    display:flex;
    flex-direction:column;
}

.menu-item{
    display:flex;
    align-items:center;
    gap:12px;

    color:#d1d5db;
    text-decoration:none;

    padding:13px 15px;

    border-radius:14px;

    margin-bottom:8px;

    transition:.2s ease;
}

.menu-item:hover{
    background:#2563eb;
    color:white;

    transform:translateX(4px);
}

.menu-item.active{
    background:#2563eb;
    color:white;
}

.menu-item i{
    font-size:18px;
}

/* FOOTER */
.sidebar-footer{
    margin-top:30px;
    padding-top:20px;
    border-top:1px solid rgba(255,255,255,.1);
}

/* LOGOUT */
.logout-btn{
    width:100%;

    background:#dc3545;
    color:white;

    padding:13px 15px;

    border-radius:14px;

    display:flex;
    align-items:center;
    justify-content:center;
    gap:10px;

    text-decoration:none;

    transition:.2s;
}

.logout-btn:hover{
    background:#bb2d3b;
    color:white;

    transform:translateY(-2px);
}
</style>
    <div>

        <div class="brand">
            <i class="bi bi-shield-lock-fill"></i>
            <span>Sistem Notaris</span>
        </div>

        <!-- USER INFO -->
        <div class="user-info">

            <div class="user-avatar">
                <i class="bi bi-person-circle"></i>
            </div>

            <div class="user-detail">
                <div class="user-name">
                    <?= e($_SESSION['name']); ?>
                </div>

                <small class="text-light opacity-75">
                    User
                </small>
            </div>

        </div>

        <!-- MENU -->
        <div class="menu-section">

            <a href="dashboard.php" class="menu-item <?= basename($_SERVER['PHP_SELF']) == 'dashboard.php' ? 'active' : '' ?>">
                <i class="bi bi-grid"></i>
                <span>Dashboard</span>
            </a>

            <a href="berkas_masuk.php" class="menu-item <?= basename($_SERVER['PHP_SELF']) == 'berkas_masuk.php' ? 'active' : '' ?>">
                <i class="bi bi-folder-plus"></i>
                <span>Berkas Masuk</span>
            </a>

            <a href="verifikasi.php" class="menu-item <?= basename($_SERVER['PHP_SELF']) == 'verifikasi.php' ? 'active' : '' ?>">
                <i class="bi bi-check2-square"></i>
                <span>Verifikasi Berkas</span>
            </a>

            <a href="penyerahan_berkas.php" class="menu-item <?= basename($_SERVER['PHP_SELF']) == 'penyerahan_berkas.php' ? 'active' : '' ?>">
                <i class="bi bi-file-earmark-check"></i>
                <span>Penyerahan Berkas</span>
            </a>

            <a href="tahapan_proses.php" class="menu-item <?= basename($_SERVER['PHP_SELF']) == 'tahapan_proses.php' ? 'active' : '' ?>">
                <i class="bi bi-diagram-3"></i>
                <span>Tahapan Proses</span>
            </a>


            <a href="cetak_kwitansi.php" class="menu-item <?= basename($_SERVER['PHP_SELF']) == 'cetak_kwitansi.php' ? 'active' : '' ?>">
                <i class="bi bi-receipt"></i>
                <span>Cetak Kwitansi</span>
            </a>

            <a href="import.php" class="menu-item <?= basename($_SERVER['PHP_SELF']) == 'import.php' ? 'active' : '' ?>">
                <i class="bi bi-upload"></i>
                <span>Import Data</span>
            </a>

        </div>

    </div>

<!-- FOOTER SIDEBAR -->
<div class="sidebar-footer">

    <a href="logout.php" class="logout-btn">
        <i class="bi bi-box-arrow-right"></i>
        <span>Logout</span>
    </a>

    <div class="sidebar-copyright">
        &copy; 2026
        <a href="https://cvsatriateknologi.com" target="_blank" rel="noopener noreferrer">
            CV Satria Teknologi
        </a>
    </div>

</div>

</div>

<style>
/* STYLE UNTUK CONTENT */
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
/* copyright di sidebar */
.sidebar-copyright {
    margin-top: 20px;
    padding-top: 15px;
    border-top: 1px solid rgba(255,255,255,0.1);
    text-align: center;
    font-size: 12px;
    color: #9ca3af; /* warna teks biasa */
}

.sidebar-copyright a {
    color: #9ca3af; /* sama dengan teks biasa, tidak biru */
    text-decoration: none;
    transition: color 0.2s;
}

.sidebar-copyright a:hover {
    color: #ffffff; /* putih saat di-hover */
    text-decoration: underline;
}
</style>
