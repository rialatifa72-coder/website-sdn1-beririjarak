<?php
session_start();
if (!isset($_SESSION["username"])) {
    header("Location: login.php");
    exit;
}
require_once __DIR__ . "/koneksi.php";

$namaAdmin = $_SESSION["username"];
$allowedPages = ["beranda", "profil", "guru", "siswa", "berita", "galeri", "ekstrakurikuler", "media", "fasilitas"];
$page = $_GET["page"] ?? "beranda";
if (!in_array($page, $allowedPages, true)) {
    $page = "beranda";
}

function h($value) { return htmlspecialchars((string) $value, ENT_QUOTES, "UTF-8"); }

$allowedPages[] = "fasilitas";
$page = $_GET["page"] ?? "beranda";
if (!in_array($page, $allowedPages, true)) { $page = "beranda"; }

if ($koneksi) {
    mysqli_query($koneksi, "CREATE TABLE IF NOT EXISTS tb_media_link (
        id INT AUTO_INCREMENT PRIMARY KEY,
        url_media VARCHAR(2048) NOT NULL,
        updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP
    ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4");
    mysqli_query($koneksi, "INSERT INTO tb_media_link (url_media) SELECT 'https://mediapberirijarak.site.je/?i=1' WHERE NOT EXISTS (SELECT 1 FROM tb_media_link)");
}

$pesanMedia = "";
if ($page === "media" && $koneksi && $_SERVER["REQUEST_METHOD"] === "POST") {
    $urlMedia = trim($_POST["url_media"] ?? "");
    if (filter_var($urlMedia, FILTER_VALIDATE_URL) && strtolower((string) parse_url($urlMedia, PHP_URL_SCHEME)) === "https") {
        $stmtMedia = mysqli_prepare($koneksi, "UPDATE tb_media_link SET url_media=? ORDER BY id ASC LIMIT 1");
        mysqli_stmt_bind_param($stmtMedia, "s", $urlMedia);
        if (mysqli_stmt_execute($stmtMedia) && mysqli_stmt_affected_rows($stmtMedia) >= 0) {
            $pesanMedia = "Link media pembelajaran berhasil disimpan.";
        } else {
            $pesanMedia = "Link gagal disimpan. Silakan periksa database.";
        }
    } else {
        $pesanMedia = "Masukkan link lengkap yang valid dan diawali https://.";
    }
}

if ($koneksi) {
    mysqli_query($koneksi, "CREATE TABLE IF NOT EXISTS tb_fasilitas (
        id INT AUTO_INCREMENT PRIMARY KEY,
        nama_fasilitas VARCHAR(150) NOT NULL,
        deskripsi TEXT NULL,
        foto VARCHAR(255) NULL,
        created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
    ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4");
}

$pesanFasilitas = "";
if ($page === "fasilitas" && $koneksi && $_SERVER["REQUEST_METHOD"] === "POST") {
    $aksi = $_POST["aksi"] ?? "";
    $nama = trim($_POST["nama_fasilitas"] ?? "");
    $deskripsi = trim($_POST["deskripsi"] ?? "");
    $id = (int) ($_POST["id"] ?? 0);
    $fotoPath = "";

    if ($aksi === "hapus" && $id > 0) {
        $stmt = mysqli_prepare($koneksi, "SELECT foto FROM tb_fasilitas WHERE id=?");
        mysqli_stmt_bind_param($stmt, "i", $id);
        mysqli_stmt_execute($stmt);
        $lama = mysqli_fetch_assoc(mysqli_stmt_get_result($stmt));
        if ($lama) {
            $stmtHapus = mysqli_prepare($koneksi, "DELETE FROM tb_fasilitas WHERE id=?");
            mysqli_stmt_bind_param($stmtHapus, "i", $id);
            mysqli_stmt_execute($stmtHapus);
            if (!empty($lama["foto"]) && is_file(__DIR__ . "/" . $lama["foto"])) { @unlink(__DIR__ . "/" . $lama["foto"]); }
            $pesanFasilitas = "Data fasilitas berhasil dihapus.";
        }
    } elseif (($aksi === "tambah" || $aksi === "ubah") && $nama !== "") {
        if (!empty($_FILES["foto"]["name"])) {
            $folder = __DIR__ . "/uploads/fasilitas/";
            if (!is_dir($folder)) { mkdir($folder, 0775, true); }
            $ekstensi = strtolower(pathinfo($_FILES["foto"]["name"], PATHINFO_EXTENSION));
            $izin = ["jpg", "jpeg", "png", "webp"];
            if (!in_array($ekstensi, $izin, true) || $_FILES["foto"]["error"] !== UPLOAD_ERR_OK || $_FILES["foto"]["size"] > 4 * 1024 * 1024 || !@getimagesize($_FILES["foto"]["tmp_name"])) {
                $pesanFasilitas = "Foto harus berupa JPG, PNG, atau WEBP dengan ukuran maksimal 4 MB.";
            } else {
                $namaFile = "fasilitas_" . bin2hex(random_bytes(8)) . "." . $ekstensi;
                if (move_uploaded_file($_FILES["foto"]["tmp_name"], $folder . $namaFile)) { $fotoPath = "uploads/fasilitas/" . $namaFile; }
                else { $pesanFasilitas = "Foto gagal diunggah. Periksa izin folder uploads."; }
            }
        }
        if ($pesanFasilitas === "") {
            if ($aksi === "tambah") {
                $stmt = mysqli_prepare($koneksi, "INSERT INTO tb_fasilitas (nama_fasilitas, deskripsi, foto) VALUES (?, ?, ?)");
                mysqli_stmt_bind_param($stmt, "sss", $nama, $deskripsi, $fotoPath);
                mysqli_stmt_execute($stmt);
                $pesanFasilitas = "Fasilitas berhasil ditambahkan.";
            } else {
                if ($fotoPath !== "") {
                    $stmtLama = mysqli_prepare($koneksi, "SELECT foto FROM tb_fasilitas WHERE id=?");
                    mysqli_stmt_bind_param($stmtLama, "i", $id);
                    mysqli_stmt_execute($stmtLama);
                    $lama = mysqli_fetch_assoc(mysqli_stmt_get_result($stmtLama));
                    $stmt = mysqli_prepare($koneksi, "UPDATE tb_fasilitas SET nama_fasilitas=?, deskripsi=?, foto=? WHERE id=?");
                    mysqli_stmt_bind_param($stmt, "sssi", $nama, $deskripsi, $fotoPath, $id);
                    mysqli_stmt_execute($stmt);
                    if (!empty($lama["foto"]) && is_file(__DIR__ . "/" . $lama["foto"])) { @unlink(__DIR__ . "/" . $lama["foto"]); }
                } else {
                    $stmt = mysqli_prepare($koneksi, "UPDATE tb_fasilitas SET nama_fasilitas=?, deskripsi=? WHERE id=?");
                    mysqli_stmt_bind_param($stmt, "ssi", $nama, $deskripsi, $id);
                    mysqli_stmt_execute($stmt);
                }
                $pesanFasilitas = "Data fasilitas berhasil diperbarui.";
            }
        }
    } else {
        $pesanFasilitas = "Nama fasilitas wajib diisi.";
    }
}

$editFasilitas = null;
if ($page === "fasilitas" && $koneksi && isset($_GET["edit"])) {
    $idEdit = (int) $_GET["edit"];
    $stmt = mysqli_prepare($koneksi, "SELECT * FROM tb_fasilitas WHERE id=?");
    mysqli_stmt_bind_param($stmt, "i", $idEdit);
    mysqli_stmt_execute($stmt);
    $editFasilitas = mysqli_fetch_assoc(mysqli_stmt_get_result($stmt));
}

function jumlahData($koneksi, $table) {
    if (!$koneksi) return null;
    $allowed = ["tb_users", "tb_guru", "tb_siswa", "tb_berita", "tb_galeri", "tb_media", "tb_ekstrakurikuler", "tb_fasilitas"];
    if (!in_array($table, $allowed, true)) return 0;
    $result = mysqli_query($koneksi, "SELECT COUNT(*) AS total FROM " . $table);
    if (!$result) return null;
    $row = mysqli_fetch_assoc($result);
    return (int) ($row["total"] ?? 0);
}
?>
<!DOCTYPE html>
<html lang="id">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">
<title>Dashboard Admin | SDN 1 Beririjarak</title>
<link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
<link href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.min.css" rel="stylesheet">
<style>
:root{--navy:#23496b;--blue:#4b83b2;--sidebar:#527da3;--bg:#f5f8fb}
*{box-sizing:border-box}
body{margin:0;font-family:'Segoe UI',Tahoma,sans-serif;background:var(--bg);color:#26364a}
.wrapper{display:flex;min-height:100vh}
#sidebar{width:250px;min-width:250px;background:linear-gradient(180deg,#172b40 0%,#101f30 100%);color:#fff;transition:.25s;box-shadow:4px 0 18px rgba(10,25,40,.18)}
#sidebar.collapsed{margin-left:-250px}
.sidebar-header{padding:18px 16px;background:linear-gradient(110deg,#203b55,#294d6c);font-size:15px;font-weight:700;border-bottom:1px solid rgba(255,255,255,.14)}
.sidebar-brand{display:flex;align-items:center;gap:12px;min-height:54px}
.sidebar-brand-logo{width:48px;height:48px;min-width:48px;object-fit:contain;background:#fff;border-radius:12px;padding:4px;box-shadow:0 3px 10px rgba(0,0,0,.16)}
.sidebar-brand-text{display:block;line-height:1.3;letter-spacing:.35px}
.sidebar-brand-text small{display:block;margin-top:4px;font-size:10px;font-weight:600;letter-spacing:1px;color:#d8c69a}
.sidebar-menu{list-style:none;padding:12px 0;margin:0}
.sidebar-menu a{display:flex;align-items:center;gap:12px;padding:13px 20px;color:#e7edf2;text-decoration:none;font-size:14px;transition:background .2s ease,color .2s ease,padding .2s ease}
.sidebar-menu a:hover,.sidebar-menu li.active a{background:rgba(216,198,154,.14);color:#fff}
.sidebar-menu li.active a{border-left:4px solid #d8c69a;padding-left:16px}
#content{flex:1;min-width:0}
.topbar{height:64px;background:linear-gradient(100deg,#183b5c,#244f73);color:#fff;display:flex;align-items:center;justify-content:space-between;padding:0 24px;border-bottom:1px solid #102d48;box-shadow:0 3px 12px rgba(20,42,62,.12)}
.toggle-btn{border:0;background:transparent;color:#fff;font-size:24px}
.main-container{padding:28px}
.breadcrumb-text{font-size:14px;color:#718096;margin-bottom:22px}
.breadcrumb-text a{color:var(--blue);text-decoration:none}
.card-custom{background:#fff;border:1px solid #e3ebf5;border-radius:14px;padding:24px;box-shadow:0 4px 16px rgba(8,43,89,.06);height:100%}
.card-title-custom{font-size:18px;font-weight:700;color:var(--navy);margin-bottom:14px}
.stat-card{position:relative;display:flex;align-items:center;gap:16px;min-height:116px;padding:20px 18px;border-left:4px solid var(--sidebar);overflow:hidden;transition:transform .2s ease,box-shadow .2s ease}
.stat-card:hover{transform:translateY(-3px);box-shadow:0 9px 22px rgba(8,43,89,.11)}
.stat-icon{width:54px;height:54px;min-width:54px;border-radius:14px;display:grid;place-items:center;background:#eaf2fb;color:var(--sidebar);font-size:24px}
.stat-number{font-size:29px;line-height:1.1;font-weight:750;color:var(--navy);font-variant-numeric:tabular-nums}
.stat-label{font-size:13px;font-weight:600;color:#65758b;margin-top:6px}
.dashboard-heading{display:flex;align-items:flex-start;gap:13px;margin-bottom:22px}
.dashboard-heading-icon{width:44px;height:44px;min-width:44px;border-radius:12px;display:grid;place-items:center;background:#e3edf8;color:var(--sidebar);font-size:21px}
.dashboard-heading h2{color:var(--navy)!important}
.info-card{padding:0;overflow:hidden;border-top:3px solid var(--sidebar)}
.info-card-heading{display:flex;align-items:center;gap:10px;padding:18px 22px 14px;border-bottom:1px solid #edf1f6}
.info-card-heading .bi{width:34px;height:34px;border-radius:10px;display:grid;place-items:center;background:#eaf2fb;color:var(--sidebar);font-size:17px}
.info-card-body{padding:18px 22px 22px;color:#65758b;line-height:1.7}
.stat-card::after{content:"";position:absolute;width:90px;height:90px;border-radius:50%;right:-35px;top:-42px;background:rgba(23,75,130,.045);pointer-events:none}
.table-custom th{font-size:13px;color:#526174;background:#f6f9fd}
.table-custom td{font-size:14px;vertical-align:middle}

/* Animasi khusus halaman Profil Sekolah */
@keyframes profileFadeUp{
    from{opacity:0;transform:translateY(22px)}
    to{opacity:1;transform:translateY(0)}
}
.profile-page > *{
    animation:profileFadeUp .65s ease both;
}
.profile-page > *:nth-child(1){animation-delay:.05s}
.profile-page > *:nth-child(2){animation-delay:.14s}
.profile-page > *:nth-child(3){animation-delay:.23s}
.profile-page > *:nth-child(4){animation-delay:.32s}
.profile-page > *:nth-child(5){animation-delay:.41s}
.profile-page > *:nth-child(6){animation-delay:.50s}
.profile-page > *:nth-child(7){animation-delay:.59s}
.profile-page .stat-card{
    transition:transform .3s ease,box-shadow .3s ease;
}
.profile-page .stat-card:hover{
    transform:translateY(-7px) scale(1.02);
    box-shadow:0 12px 26px rgba(8,43,89,.14);
}
.profile-page .info-card{
    transition:transform .3s ease,box-shadow .3s ease;
}
.profile-page .info-card:hover{
    transform:translateY(-4px);
    box-shadow:0 12px 26px rgba(8,43,89,.12);
}
.profile-page .info-card-heading .bi{
    transition:transform .35s ease;
}
.profile-page .info-card:hover .info-card-heading .bi{
    transform:rotate(-8deg) scale(1.1);
}
@media(prefers-reduced-motion:reduce){
    .profile-page > *{animation:none}
    .profile-page .stat-card,.profile-page .info-card,.profile-page .info-card-heading .bi{transition:none}
}
@media(max-width:768px){#sidebar{width:220px;min-width:220px}#sidebar.collapsed{margin-left:-220px}.main-container{padding:16px}.topbar{padding:0 15px}}

/* Animasi khusus halaman Profil Sekolah */
.profile-page .dashboard-heading{animation:profileFadeUp .65s ease both}
.profile-page .stat-card{opacity:0;animation:profileFadeUp .65s ease forwards}
.profile-page .stat-card:nth-child(1){animation-delay:.08s}
.profile-page .stat-card:nth-child(2){animation-delay:.18s}
.profile-page .stat-card:nth-child(3){animation-delay:.28s}
.profile-page .stat-card:nth-child(4){animation-delay:.38s}
.profile-page .info-card{opacity:0;animation:profileFadeUp .7s ease forwards}
.profile-page .row.g-3.mb-4 > [class*="col-"] .info-card{animation-delay:.18s}
.profile-page > .card-custom:nth-of-type(2){animation-delay:.28s}
.profile-page > .row:nth-of-type(3) .info-card{animation-delay:.36s}
.profile-page > .card-custom:nth-of-type(4){animation-delay:.44s}
.profile-page > .card-custom:nth-of-type(5){animation-delay:.52s}
.profile-page .info-card-heading .bi{transition:transform .3s ease}
.profile-page .info-card:hover .info-card-heading .bi{transform:rotate(-8deg) scale(1.08)}
.profile-page .border.rounded-3.p-3{transition:transform .25s ease,box-shadow .25s ease}
.profile-page .border.rounded-3.p-3:hover{transform:translateY(-5px);box-shadow:0 9px 20px rgba(8,43,89,.10)}
.profile-page .stat-icon{transition:transform .3s ease}
.profile-page .stat-card:hover .stat-icon{transform:scale(1.08) rotate(-4deg)}
@keyframes profileFadeUp{from{opacity:0;transform:translateY(18px)}to{opacity:1;transform:translateY(0)}}
@media(prefers-reduced-motion:reduce){.profile-page .dashboard-heading,.profile-page .stat-card,.profile-page .info-card{animation:none;opacity:1}.profile-page .info-card-heading .bi,.profile-page .border.rounded-3.p-3,.profile-page .stat-icon{transition:none}}
</style>
</head>
<body>
<div class="wrapper">
<nav id="sidebar">
    <div class="sidebar-header">
        <div class="sidebar-brand">
            <img src="logo.jpeg" alt="Logo SDN 1 Beririjarak" class="sidebar-brand-logo">
            <span class="sidebar-brand-text">SDN 1 BERIRIJARAK<small>PANEL ADMINISTRATOR</small></span>
        </div>
    </div>
    <ul class="sidebar-menu">
        <li class="<?= $page === "beranda" ? "active" : "" ?>"><a href="dashboard_admin.php?page=beranda"><i class="bi bi-speedometer2"></i>Dashboard</a></li>
        <li class="<?= $page === "profil" ? "active" : "" ?>"><a href="dashboard_admin.php?page=profil"><i class="bi bi-building"></i>Profil Sekolah</a></li>
        <li class="<?= $page === "guru" ? "active" : "" ?>"><a href="admin/data_guru.php"><i class="bi bi-person-workspace"></i>Data Guru</a></li>
        <li class="<?= $page === "siswa" ? "active" : "" ?>"><a href="admin/data_siswa.php"><i class="bi bi-people-fill"></i>Data Siswa</a></li>
        <li><a href="admin/data_berita.php"><i class="bi bi-award"></i>Prestasi Sekolah</a></li>
        <li class="<?= $page === "galeri" ? "active" : "" ?>"><a href="admin/data_galeri.php"><i class="bi bi-images"></i>Galeri Foto</a></li>
        <li><a href="admin/data_ekstrakurikuler.php"><i class="bi bi-trophy"></i>Ekstrakurikuler</a></li>
        <li class="<?= $page === "fasilitas" ? "active" : "" ?>"><a href="admin/data_fasilitas.php"><i class="bi bi-building"></i>Fasilitas Sekolah</a></li>
        <li><a href="admin/data_program_pendidikan.php"><i class="bi bi-mortarboard-fill"></i>Program Pendidikan</a></li>
        <li class="<?= $page === "media" ? "active" : "" ?>"><a href="dashboard_admin.php?page=media"><i class="bi bi-journal-bookmark-fill"></i>Media Pembelajaran</a></li>
        <li class="mt-3 pt-2 border-top border-light border-opacity-25"><a href="logout.php"><i class="bi bi-box-arrow-left"></i>Logout</a></li>
    </ul>
</nav>
<div id="content">
    <header class="topbar">
        <button class="toggle-btn" id="sidebarCollapse" type="button" aria-label="Buka/tutup menu"><i class="bi bi-list"></i></button>
        <div><i class="bi bi-person-circle me-2"></i>Halo, <strong><?= htmlspecialchars($namaAdmin, ENT_QUOTES, "UTF-8") ?></strong></div>
    </header>
    <main class="main-container">
        <?php if (!$koneksi): ?><div class="alert alert-warning"><strong>Database belum terhubung.</strong> Periksa MySQL dan pastikan database <code>db_sdn1beririjarak_baru</code> sudah dibuat dan diisi melalui database.sql.</div><?php endif; ?>
        <div class="breadcrumb-text"><a href="dashboard_admin.php?page=beranda">Dashboard</a> / <?= htmlspecialchars(ucfirst($page), ENT_QUOTES, "UTF-8") ?></div>
        <?php if ($page === "beranda"): ?>
            <div class="dashboard-heading">
                <div class="dashboard-heading-icon"><i class="bi bi-speedometer2"></i></div>
                <div><h2 class="h4 fw-bold mb-1">Ringkasan Pengelolaan Sekolah</h2><p class="text-muted mb-0">Pantau dan kelola informasi, data, serta konten website SDN Negeri 1 Beririjarak melalui halaman administrator.</p></div>
            </div>
            <div class="row row-cols-1 row-cols-sm-2 row-cols-lg-3 g-3">
                <?php foreach ([["bi-people","Data Guru","tb_guru"],["bi-mortarboard","Data Siswa","tb_siswa"],["bi-award","Prestasi Sekolah","tb_berita"],["bi-images","Galeri Foto","tb_galeri"],["bi-trophy","Ekstrakurikuler","tb_ekstrakurikuler"],["bi-building","Fasilitas Sekolah","tb_fasilitas"]] as $item): $total=jumlahData($koneksi,$item[2]); ?>
                <div class="col">
                    <div class="card-custom stat-card h-100">
                        <div class="stat-icon"><i class="bi <?= $item[0] ?>"></i></div>
                        <div>
                            <div class="stat-number"><?= $total === null ? "—" : $total ?></div>
                            <div class="stat-label"><?= $item[1] ?></div>
                        </div>
                    </div>
                </div>
                <?php endforeach; ?>
            </div>
            <div class="card-custom info-card mt-4">
                <div class="info-card-heading"><i class="bi bi-info-lg"></i><h5 class="card-title-custom mb-0">Informasi Sistem</h5></div>
                <div class="info-card-body">Gunakan menu di sebelah kiri untuk mengelola profil sekolah, data guru dan siswa, prestasi sekolah, galeri, ekstrakurikuler, serta media pembelajaran. Angka ringkasan akan muncul setelah tabel terkait tersedia di database.</div>
            </div>
        <?php elseif ($page === "profil"): ?>
            <div class="profile-page">
            <div class="profile-page">
            <div class="dashboard-heading">
                <div class="dashboard-heading-icon"><i class="bi bi-building"></i></div>
                <div>
                    <h2 class="h4 fw-bold mb-1">Profil SDN 1 Beririjarak</h2>
                    <p class="text-muted mb-0">Ringkasan identitas, kondisi, dan sarana pendukung sekolah berdasarkan data profil sekolah.</p>
                </div>
            </div>

            <div class="row g-3 mb-4">
                <div class="col-6 col-xl-3"><div class="card-custom stat-card"><div class="stat-icon"><i class="bi bi-people-fill"></i></div><div><div class="stat-number">211</div><div class="stat-label">Peserta Didik</div></div></div></div>
                <div class="col-6 col-xl-3"><div class="card-custom stat-card"><div class="stat-icon"><i class="bi bi-person-workspace"></i></div><div><div class="stat-number">15</div><div class="stat-label">Pendidik dan Tenaga Kependidikan</div></div></div></div>
                <div class="col-6 col-xl-3"><div class="card-custom stat-card"><div class="stat-icon"><i class="bi bi-door-open"></i></div><div><div class="stat-number">11</div><div class="stat-label">Rombongan Belajar</div></div></div></div>
                <div class="col-6 col-xl-3"><div class="card-custom stat-card"><div class="stat-icon"><i class="bi bi-calendar-check"></i></div><div><div class="stat-number">1968</div><div class="stat-label">Tahun Pendirian</div></div></div></div>
            </div>

            <div class="row g-3 mb-4">
                <div class="col-lg-7">
                    <div class="card-custom info-card">
                        <div class="info-card-heading"><i class="bi bi-card-list"></i><h5 class="card-title-custom mb-0">Identitas Sekolah</h5></div>
                        <div class="info-card-body">
                            <div class="row py-2 border-bottom"><div class="col-sm-5 fw-semibold text-dark">Nama Sekolah</div><div class="col-sm-7">SD NEGERI 1 BERIRIJARAK</div></div>
                            <div class="row py-2 border-bottom"><div class="col-sm-5 fw-semibold text-dark">NPSN</div><div class="col-sm-7">50203014</div></div>
                            <div class="row py-2 border-bottom"><div class="col-sm-5 fw-semibold text-dark">Jenjang Pendidikan</div><div class="col-sm-7">Sekolah Dasar (SD)</div></div>
                            <div class="row py-2 border-bottom"><div class="col-sm-5 fw-semibold text-dark">Status Sekolah</div><div class="col-sm-7">Negeri</div></div>
                            <div class="row py-2 border-bottom"><div class="col-sm-5 fw-semibold text-dark">Status Kepemilikan</div><div class="col-sm-7">Pemerintah Daerah</div></div>
                            <div class="row py-2 border-bottom"><div class="col-sm-5 fw-semibold text-dark">Tahun Pendirian</div><div class="col-sm-7">1968</div></div>
                            <div class="row py-2 border-bottom"><div class="col-sm-5 fw-semibold text-dark">Waktu Penyelenggaraan</div><div class="col-sm-7">Double Shift / 6 Hari</div></div>
                            <div class="row py-2"><div class="col-sm-5 fw-semibold text-dark">Kurikulum</div><div class="col-sm-7">Kurikulum SD Merdeka (sesuai data rombongan belajar)</div></div>
                        </div>
                    </div>
                </div>
                <div class="col-lg-5">
                    <div class="card-custom info-card h-100">
                        <div class="info-card-heading"><i class="bi bi-geo-alt"></i><h5 class="card-title-custom mb-0">Lokasi dan Kontak</h5></div>
                        <div class="info-card-body">
                            <p class="fw-semibold text-dark mb-1">Alamat Sekolah</p>
                            <p>Beririjarak, RT 01/RW 01, Kelurahan Beriri Jarak, Kecamatan Wanasaba, Kabupaten Lombok Timur, Nusa Tenggara Barat, 83658, Indonesia.</p>
                            <hr>
                            <p class="fw-semibold text-dark mb-1">Email Sekolah</p>
                            <p class="mb-0"><a href="mailto:sdn1beririjarak661@gmail.com">sdn1beririjarak661@gmail.com</a></p>
                            <hr>
                            <p class="small mb-0">Data telepon dan alamat website tidak tercantum pada dokumen profil yang diberikan.</p>
                        </div>
                    </div>
                </div>
            </div>

            <div class="card-custom info-card mb-4">
                <div class="info-card-heading"><i class="bi bi-people"></i><h5 class="card-title-custom mb-0">Data Peserta Didik</h5></div>
                <div class="info-card-body">
                    <div class="row g-3 text-center mb-3">
                        <div class="col-4"><div class="p-3 rounded-3 bg-light"><div class="fs-4 fw-bold text-primary">102</div><div class="small">Laki-laki</div></div></div>
                        <div class="col-4"><div class="p-3 rounded-3 bg-light"><div class="fs-4 fw-bold text-primary">109</div><div class="small">Perempuan</div></div></div>
                        <div class="col-4"><div class="p-3 rounded-3 bg-light"><div class="fs-4 fw-bold text-primary">211</div><div class="small">Total Siswa</div></div></div>
                    </div>
                    <p class="mb-2">Peserta didik tersebar dalam 11 rombongan belajar dari kelas 1 sampai kelas 6.</p>
                    <div class="p-3 rounded-3 bg-light">
                        <strong>Jenjang kelas:</strong> Kelas 1, 2A, 2B, 3A, 3B, 4A, 4B, 5A, 5B, 6A, dan 6B.
                        <div class="small text-muted mt-2">Jumlah peserta didik ditampilkan berdasarkan rekap resmi pada lembar Peserta Didik.</div>
                    </div>
                    <div class="alert alert-warning mt-3 mb-0 small">Catatan verifikasi: jumlah siswa pada lembar Rombongan Belajar jika dijumlahkan adalah 214, sedangkan rekap Peserta Didik mencatat 211 orang. Karena itu, angka utama yang ditampilkan adalah 211 sesuai rekap peserta didik; rincian jumlah per kelas tidak ditampilkan sampai data dikonfirmasi.</div>
                </div>
            </div>

            <div class="row g-3 mb-4">
                <div class="col-lg-6">
                    <div class="card-custom info-card h-100">
                        <div class="info-card-heading"><i class="bi bi-person-vcard"></i><h5 class="card-title-custom mb-0">Pendidik dan Tenaga Kependidikan</h5></div>
                        <div class="info-card-body">
                            <div class="display-6 fw-bold text-primary mb-2">15 Orang</div>
                            <p class="mb-0">Dokumen mencatat 15 pendidik dan tenaga kependidikan, termasuk guru kelas, guru agama, guru bahasa Inggris, tenaga administrasi, dan penjaga sekolah.</p>
                        </div>
                    </div>
                </div>
                <div class="col-lg-6">
                    <div class="card-custom info-card h-100">
                        <div class="info-card-heading"><i class="bi bi-lightning-charge"></i><h5 class="card-title-custom mb-0">Dukungan Operasional</h5></div>
                        <div class="info-card-body">
                            <p class="mb-2"><strong>Sumber listrik:</strong> PLN</p>
                            <p class="mb-2"><strong>Daya listrik:</strong> 900 watt</p>
                            <p class="mb-0"><strong>Akses internet:</strong> ALFAS (sesuai dokumen profil)</p>
                        </div>
                    </div>
                </div>
            </div>

            <div class="card-custom info-card mb-4">
                <div class="info-card-heading"><i class="bi bi-building"></i><h5 class="card-title-custom mb-0">Sarana dan Prasarana</h5></div>
                <div class="info-card-body">
                    <p>Sarana dan prasarana utama yang tercatat dalam dokumen sekolah meliputi:</p>
                    <div class="row g-3">
                        <div class="col-md-4"><div class="border rounded-3 p-3 h-100"><div class="stat-icon mb-3"><i class="bi bi-door-open"></i></div><strong>6 Ruang Kelas</strong><p class="small text-muted mb-0 mt-2">Ruang kelas untuk tingkat I sampai VI.</p></div></div>
                        <div class="col-md-4"><div class="border rounded-3 p-3 h-100"><div class="stat-icon mb-3"><i class="bi bi-person-workspace"></i></div><strong>Ruang Guru</strong><p class="small text-muted mb-0 mt-2">Ruang kerja pendidik dan tenaga kependidikan.</p></div></div>
                        <div class="col-md-4"><div class="border rounded-3 p-3 h-100"><div class="stat-icon mb-3"><i class="bi bi-person-badge"></i></div><strong>Ruang Kepala Sekolah</strong><p class="small text-muted mb-0 mt-2">Ruang untuk kegiatan administrasi dan pengelolaan sekolah.</p></div></div>
                        <div class="col-md-4"><div class="border rounded-3 p-3 h-100"><div class="stat-icon mb-3"><i class="bi bi-book"></i></div><strong>Perpustakaan</strong><p class="small text-muted mb-0 mt-2">Sarana pendukung literasi dan kegiatan membaca.</p></div></div>
                        
                    </div>
                    <p class="small text-muted mt-3 mb-0">Dokumen juga mencatat sarana pembelajaran seperti meja, kursi, papan tulis, lemari, rak buku, alat peraga, dan laptop.</p>
                </div>
            </div>

            <div class="card-custom info-card">
                <div class="info-card-heading"><i class="bi bi-journal-check"></i><h5 class="card-title-custom mb-0">Informasi Tambahan</h5></div>
                <div class="info-card-body">
                    <p class="mb-2"><strong>Sumber data:</strong> Dokumen Profil SD NEGERI 1 BERIRIJARAK yang diunduh pada 23 Oktober 2026.</p>
                    <p class="mb-0">Informasi rekening, NPWP, NIK, dan data pribadi peserta didik maupun tenaga kependidikan tidak ditampilkan pada halaman profil publik demi menjaga keamanan dan privasi.</p>
                </div>
            </div>
            </div>
            </div>
        <?php elseif ($page === "media"): ?>
            <?php
            $dataMedia = $koneksi ? mysqli_query($koneksi, "SELECT url_media FROM tb_media_link ORDER BY id ASC LIMIT 1") : false;
            $mediaSaatIni = ($dataMedia && mysqli_num_rows($dataMedia) > 0) ? mysqli_fetch_assoc($dataMedia)["url_media"] : "https://mediapberirijarak.site.je/?i=1";
            ?>
            <div class="dashboard-heading">
                <div class="dashboard-heading-icon"><i class="bi bi-journal-bookmark-fill"></i></div>
                <div><h2 class="h4 fw-bold mb-1">Media Pembelajaran</h2><p class="text-muted mb-0">Atur tautan media pembelajaran yang ditampilkan pada halaman utama website.</p></div>
            </div>
            <?php if ($pesanMedia !== ""): ?><div class="alert alert-info"><?= h($pesanMedia) ?></div><?php endif; ?>
            <div class="card-custom">
                <h5 class="card-title-custom">Pengaturan Link Media Pembelajaran</h5>
                <form method="POST" action="dashboard_admin.php?page=media">
                    <label for="url_media" class="form-label fw-semibold">Link Media Pembelajaran</label>
                    <input type="url" class="form-control mb-2" id="url_media" name="url_media" value="<?= h($mediaSaatIni) ?>" placeholder="https://contoh.com" required>
                    <small class="text-muted d-block mb-3">Gunakan alamat lengkap yang diawali https://.</small>
                    <button type="submit" class="btn btn-primary"><i class="bi bi-save me-1"></i>Simpan Link</button>
                    <a class="btn btn-outline-secondary ms-1" href="<?= h($mediaSaatIni) ?>" target="_blank" rel="noopener noreferrer"><i class="bi bi-box-arrow-up-right me-1"></i>Uji Link</a>
                </form>
            </div>
        <?php elseif ($page === "fasilitas"): ?>
            <div class="d-flex flex-wrap justify-content-between align-items-center gap-2 mb-3">
                <div><h2 class="h4 fw-bold mb-1">Fasilitas Sekolah</h2><p class="text-muted mb-0">Tambahkan foto dan keterangan fasilitas sekolah.</p></div>
                <a class="btn btn-primary" href="dashboard_admin.php?page=fasilitas"><i class="bi bi-plus-lg me-1"></i>Tambah Fasilitas</a>
            </div>
            <?php if ($pesanFasilitas !== ""): ?><div class="alert alert-info"><?= h($pesanFasilitas) ?></div><?php endif; ?>
            <div class="card-custom mb-4">
                <h5 class="card-title-custom"><?= $editFasilitas ? "Ubah Fasilitas" : "Tambah Fasilitas Baru" ?></h5>
                <form method="POST" enctype="multipart/form-data" action="dashboard_admin.php?page=fasilitas<?= $editFasilitas ? "&edit=" . (int)$editFasilitas["id"] : "" ?>">
                    <input type="hidden" name="aksi" value="<?= $editFasilitas ? "ubah" : "tambah" ?>">
                    <?php if ($editFasilitas): ?><input type="hidden" name="id" value="<?= (int)$editFasilitas["id"] ?>"><?php endif; ?>
                    <div class="row g-3">
                        <div class="col-md-6"><label class="form-label fw-semibold">Nama Fasilitas</label><input type="text" name="nama_fasilitas" class="form-control" required maxlength="150" value="<?= h($editFasilitas["nama_fasilitas"] ?? "") ?>" placeholder="Contoh: Ruang Kelas"></div>
                        <div class="col-md-6"><label class="form-label fw-semibold">Foto Fasilitas</label><input type="file" name="foto" class="form-control" accept="image/jpeg,image/png,image/webp"><small class="text-muted">JPG, PNG, WEBP, maksimal 4 MB. Foto boleh dikosongkan saat mengubah data.</small></div>
                        <div class="col-12"><label class="form-label fw-semibold">Deskripsi</label><textarea name="deskripsi" class="form-control" rows="3" placeholder="Tuliskan keterangan fasilitas..."><?= h($editFasilitas["deskripsi"] ?? "") ?></textarea></div>
                        <?php if (!empty($editFasilitas["foto"])): ?><div class="col-12"><img src="<?= h($editFasilitas["foto"]) ?>" alt="Foto fasilitas" style="width:150px;height:100px;object-fit:cover;border-radius:10px"></div><?php endif; ?>
                        <div class="col-12"><button class="btn btn-primary" type="submit"><i class="bi bi-save me-1"></i><?= $editFasilitas ? "Simpan Perubahan" : "Simpan Fasilitas" ?></button><?php if ($editFasilitas): ?> <a href="dashboard_admin.php?page=fasilitas" class="btn btn-outline-secondary">Batal</a><?php endif; ?></div>
                    </div>
                </form>
            </div>
            <div class="row g-3">
                <?php $daftarFasilitas = $koneksi ? mysqli_query($koneksi, "SELECT * FROM tb_fasilitas ORDER BY id DESC") : false; ?>
                <?php if ($daftarFasilitas && mysqli_num_rows($daftarFasilitas) > 0): while ($fasilitas = mysqli_fetch_assoc($daftarFasilitas)): ?>
                    <div class="col-md-6 col-xl-4"><div class="card-custom h-100">
                        <?php if (!empty($fasilitas["foto"])): ?><img src="<?= h($fasilitas["foto"]) ?>" alt="<?= h($fasilitas["nama_fasilitas"]) ?>" style="width:100%;height:190px;object-fit:cover;border-radius:10px;margin-bottom:14px"><?php else: ?><div class="bg-light rounded d-flex align-items-center justify-content-center mb-3" style="height:150px"><i class="bi bi-image text-secondary fs-1"></i></div><?php endif; ?>
                        <h5 class="fw-bold"><?= h($fasilitas["nama_fasilitas"]) ?></h5><p class="text-muted"><?= nl2br(h($fasilitas["deskripsi"])) ?></p>
                        <div class="d-flex gap-2 mt-auto"><a class="btn btn-sm btn-outline-primary" href="dashboard_admin.php?page=fasilitas&edit=<?= (int)$fasilitas["id"] ?>"><i class="bi bi-pencil"></i> Ubah</a><form method="POST" onsubmit="return confirm('Yakin ingin menghapus fasilitas ini?')"><input type="hidden" name="aksi" value="hapus"><input type="hidden" name="id" value="<?= (int)$fasilitas["id"] ?>"><button class="btn btn-sm btn-outline-danger" type="submit"><i class="bi bi-trash"></i> Hapus</button></form></div>
                    </div></div>
                <?php endwhile; else: ?><div class="col-12"><div class="alert alert-secondary">Belum ada fasilitas. Silakan tambahkan fasilitas beserta fotonya melalui formulir di atas.</div></div><?php endif; ?>
            </div>
        <?php else: ?>
            <?php $titles = ["guru"=>"Data Guru","siswa"=>"Data Siswa","berita"=>"Prestasi Sekolah","galeri"=>"Galeri Foto","ekstrakurikuler"=>"Ekstrakurikuler","media"=>"Media Pembelajaran"]; $descriptions = ["guru"=>"Kelola informasi guru dan tenaga kependidikan.","siswa"=>"Kelola data peserta didik SDN 1 Beririjarak.","berita"=>"Kelola informasi prestasi dan pencapaian peserta didik.","galeri"=>"Kelola dokumentasi foto kegiatan sekolah.","ekstrakurikuler"=>"Kelola informasi kegiatan ekstrakurikuler SDN 1 Beririjarak.","media"=>"Kelola materi, video pembelajaran, dan latihan soal."]; ?>
            <div class="card-custom"><h5 class="card-title-custom"><?= $titles[$page] ?></h5><p class="text-muted mb-0"><?= $descriptions[$page] ?></p><div class="alert alert-info mt-4 mb-0"><i class="bi bi-info-circle me-2"></i>Halaman ini sudah terhubung dengan navigasi dashboard.</div></div>
        <?php endif; ?>
    </main>
</div>
</div>
<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js"></script>
<script>
document.getElementById("sidebarCollapse").addEventListener("click",function(){document.getElementById("sidebar").classList.toggle("collapsed");});
</script>
</body>
</html>