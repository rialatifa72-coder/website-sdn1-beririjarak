<?php
require_once __DIR__ . "/koneksi.php";

$urlMediaPembelajaran = "https://mediapberirijarak.site.je/?i=1";
if (isset($koneksi) && $koneksi) {
    mysqli_query($koneksi, "CREATE TABLE IF NOT EXISTS tb_media_link (
        id INT AUTO_INCREMENT PRIMARY KEY,
        url_media VARCHAR(2048) NOT NULL,
        updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP
    ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4");
    mysqli_query($koneksi, "INSERT INTO tb_media_link (url_media) SELECT 'https://mediapberirijarak.site.je/?i=1' WHERE NOT EXISTS (SELECT 1 FROM tb_media_link)");
    $hasilUrlMedia = mysqli_query($koneksi, "SELECT url_media FROM tb_media_link ORDER BY id ASC LIMIT 1");
    if ($hasilUrlMedia && ($barisUrlMedia = mysqli_fetch_assoc($hasilUrlMedia)) && filter_var($barisUrlMedia["url_media"], FILTER_VALIDATE_URL)) {
        $urlMediaPembelajaran = $barisUrlMedia["url_media"];
    }
}

$daftarGuru = false;
if (isset($koneksi) && $koneksi) {
    // Pastikan kolom gelar tersedia meskipun halaman admin belum pernah dibuka.
    $cekKolomGelarGuru = mysqli_query($koneksi, "SHOW COLUMNS FROM tb_guru LIKE 'gelar'");
    if ($cekKolomGelarGuru && mysqli_num_rows($cekKolomGelarGuru) === 0) {
        mysqli_query($koneksi, "ALTER TABLE tb_guru ADD COLUMN gelar VARCHAR(100) NULL AFTER nama_guru");
    }
    $queryGuru = mysqli_query(
        $koneksi,
        "SELECT nama_guru, gelar, jabatan, foto
         FROM tb_guru
         ORDER BY id ASC"
    );
    if ($queryGuru) {
        $daftarGuru = $queryGuru;
    }
}

$daftarProgramPendidikan = [];
if (isset($koneksi) && $koneksi) {
    $cekTabelProgram = mysqli_query($koneksi, "SHOW TABLES LIKE 'tb_program_pendidikan'");
    if ($cekTabelProgram && mysqli_num_rows($cekTabelProgram) > 0) {
        $queryProgram = mysqli_query($koneksi, "SELECT id, judul, deskripsi, foto, urutan FROM tb_program_pendidikan ORDER BY urutan ASC, id ASC");
        if ($queryProgram) {
            $kelompokProgram = [];
            while ($barisProgram = mysqli_fetch_assoc($queryProgram)) {
                $kunciProgram = function_exists("mb_strtolower") ? mb_strtolower(trim($barisProgram["judul"]), "UTF-8") : strtolower(trim($barisProgram["judul"]));
                if (!isset($kelompokProgram[$kunciProgram])) {
                    $kelompokProgram[$kunciProgram] = $barisProgram;
                    $kelompokProgram[$kunciProgram]["foto"] = [];
                }
                if (!empty($barisProgram["foto"])) $kelompokProgram[$kunciProgram]["foto"][] = $barisProgram["foto"];
                if (empty($kelompokProgram[$kunciProgram]["deskripsi"]) && !empty($barisProgram["deskripsi"])) $kelompokProgram[$kunciProgram]["deskripsi"] = $barisProgram["deskripsi"];
            }
            $daftarProgramPendidikan = array_values($kelompokProgram);
        }
    }
}

$daftarFasilitas = [];
if (isset($koneksi) && $koneksi) {
    $cekTabelFasilitas = mysqli_query($koneksi, "SHOW TABLES LIKE 'tb_fasilitas'");
    if ($cekTabelFasilitas && mysqli_num_rows($cekTabelFasilitas) > 0) {
        $queryFasilitas = mysqli_query($koneksi, "SELECT nama_fasilitas, deskripsi, foto FROM tb_fasilitas ORDER BY nama_fasilitas ASC, id ASC");
        if ($queryFasilitas) {
            while ($barisFasilitas = mysqli_fetch_assoc($queryFasilitas)) {
                $kunciFasilitas = function_exists("mb_strtolower") ? mb_strtolower(trim($barisFasilitas["nama_fasilitas"]), "UTF-8") : strtolower(trim($barisFasilitas["nama_fasilitas"]));
                if (!isset($daftarFasilitas[$kunciFasilitas])) {
                    $daftarFasilitas[$kunciFasilitas] = ["nama_fasilitas" => $barisFasilitas["nama_fasilitas"], "deskripsi" => $barisFasilitas["deskripsi"], "foto" => []];
                }
                $daftarFasilitas[$kunciFasilitas]["foto"][] = $barisFasilitas["foto"];
                if (empty($daftarFasilitas[$kunciFasilitas]["deskripsi"]) && !empty($barisFasilitas["deskripsi"])) $daftarFasilitas[$kunciFasilitas]["deskripsi"] = $barisFasilitas["deskripsi"];
            }
        }
    }
}

$daftarGaleri = false;
if (isset($koneksi) && $koneksi) {
    $queryGaleri = mysqli_query(
        $koneksi,
        "SELECT judul, deskripsi, nama_file, tanggal_kegiatan
         FROM tb_galeri
         ORDER BY tanggal_kegiatan DESC, id DESC
         LIMIT 12"
    );
    if ($queryGaleri) {
        $daftarGaleri = $queryGaleri;
    }
}

$daftarEkstrakurikuler = [];
if (isset($koneksi) && $koneksi) {
    // Kelompokkan beberapa foto berdasarkan nama kegiatan agar satu ekskul menjadi satu kartu.
    $queryEkstrakurikuler = mysqli_query(
        $koneksi,
        "SELECT nama_kegiatan, deskripsi, foto
         FROM tb_ekstrakurikuler
         ORDER BY nama_kegiatan ASC, id ASC"
    );
    if ($queryEkstrakurikuler) {
        while ($barisEkskul = mysqli_fetch_assoc($queryEkstrakurikuler)) {
            $kunciEkskul = function_exists("mb_strtolower")
                ? mb_strtolower(trim($barisEkskul["nama_kegiatan"]), "UTF-8")
                : strtolower(trim($barisEkskul["nama_kegiatan"]));
            if (!isset($daftarEkstrakurikuler[$kunciEkskul])) {
                $daftarEkstrakurikuler[$kunciEkskul] = [
                    "nama_kegiatan" => $barisEkskul["nama_kegiatan"],
                    "deskripsi" => $barisEkskul["deskripsi"],
                    "foto" => []
                ];
            }
            $daftarEkstrakurikuler[$kunciEkskul]["foto"][] = $barisEkskul["foto"];
            if (empty($daftarEkstrakurikuler[$kunciEkskul]["deskripsi"]) && !empty($barisEkskul["deskripsi"])) {
                $daftarEkstrakurikuler[$kunciEkskul]["deskripsi"] = $barisEkskul["deskripsi"];
            }
        }
    }
}

// Kartu Pencak Silat tetap tampil meskipun dokumentasi belum diunggah.
$kunciPencakSilat = function_exists("mb_strtolower")
    ? mb_strtolower("Pencak Silat", "UTF-8")
    : strtolower("Pencak Silat");
if (!isset($daftarEkstrakurikuler[$kunciPencakSilat])) {
    $daftarEkstrakurikuler[$kunciPencakSilat] = [
        "nama_kegiatan" => "Pencak Silat",
        "deskripsi" => "Melatih kedisiplinan, keberanian, ketangkasan, serta membentuk karakter dan sikap sportif peserta didik.",
        "foto" => []
    ];
}

function aman($nilai) {
    return htmlspecialchars((string)($nilai ?? ""), ENT_QUOTES, "UTF-8");
}
?>
<!DOCTYPE html>
<html lang="id">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1">
<title>SDN 1 Beririjarak | Website Resmi Sekolah</title>

<link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
<link href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.min.css" rel="stylesheet">

<style>
:root {
    --biru: #232cac;
    --gelap: #1c2c7c;
    --muda: #e8f5e9;
    --teks: #26364a;
}

* {
    scroll-behavior: smooth;
    scroll-margin-top: 85px;
}

body {
    font-family: "Segoe UI", Tahoma, Geneva, Verdana, sans-serif;
    color: var(--teks);
    margin: 0;
    background:
        radial-gradient(ellipse at 8% 12%, rgba(117, 166, 205, .13), transparent 30%),
        radial-gradient(ellipse at 92% 38%, rgba(160, 190, 215, .14), transparent 32%),
        linear-gradient(135deg, #f8fbff 0%, #eef4f9 48%, #f9fbfd 100%);
    background-attachment: fixed;
}

/* NAVBAR DIBERI Z-INDEX TINGGI AGAR TIDAK TERTUTUP ELEMEN LAIN */
.navbar {
    background: var(--gelap);
    color: white;
    padding: 14px 0;
    position: sticky;
    top: 0;
    z-index: 1050; 
}

.footer {
    background: var(--gelap);
    color: white;
}

.navbar-brand {
    color: white !important;
    font-weight: 700;
    font-size: 14px;
    display: flex;
    align-items: center;
    gap: 8px;
    margin-left: -8px;
    text-decoration: none;
}

.logo-sekolah {
    width: 46px;
    height: 46px;
    object-fit: contain;
    background: white;
    border: 2px solid rgba(255,255,255,.85);
    border-radius: 50%;
    padding: 3px;
    flex-shrink: 0;
}

.brand-text {
    display: flex;
    flex-direction: column;
    line-height: 1.2;
}

.brand-text strong {
    font-size: 14px;
    font-weight: 700;
}

.brand-text small {
    display: block;
    font-size: 9px;
    font-weight: 400;
}

.footer-logo {
    width: 42px;
    height: 42px;
    object-fit: contain;
    background: white;
    border-radius: 50%;
    padding: 3px;
    vertical-align: middle;
}

.navbar .nav-link {
    color: white !important;
    font-size: 14px;
}

.navbar .nav-link:hover {
    color: #292baf !important;
}

.dropdown-menu {
    border: 0;
    box-shadow: 0 8px 25px rgba(0,0,0,.12);
}

.hero {
    min-height: 600px;
    display: flex;
    align-items: center;
    color: #fff;
    position: relative;
    isolation: isolate;
    overflow: hidden;
    background:
        linear-gradient(90deg, rgba(24, 29, 30, .48) 0%, rgba(28, 32, 32, .20) 48%, rgba(28, 32, 32, .05) 100%),
        linear-gradient(0deg, rgba(20, 24, 22, .10), rgba(20, 24, 22, .02)),
        url("guru.jpeg")
        center 42%/cover no-repeat;
}
.hero::before {
    content: "";
    position: absolute;
    z-index: -1;
    width: 440px;
    height: 440px;
    right: -130px;
    bottom: -210px;
    border: 1px solid rgba(255,255,255,.22);
    border-radius: 50%;
    box-shadow: 0 0 0 45px rgba(255,255,255,.045), 0 0 0 90px rgba(255,255,255,.035);
    pointer-events: none;
}

.hero-content {
    padding: 100px 0;
}

.hero-label {
    display: inline-block;
    border: 1px solid rgba(255,255,255,.4);
    border-radius: 30px;
    padding: 8px 16px;
    margin-bottom: 20px;
}

.hero h1 {
    font-size: clamp(26px, 3.2vw, 40px);
    font-weight: 800;
    line-height: 1.2;
    max-width: 620px;
}

/* ANIMASI JUDUL MUNCUL KATA DEMI KATA */
.hero-title-animate {
    color: #ffffff;
    -webkit-text-fill-color: #ffffff;
}
.hero-title-animate .hero-word {
    display: inline-block;
    color: #ffffff;
    -webkit-text-fill-color: #ffffff;
    opacity: 0;
    margin-right: .22em;
    animation: heroWordReveal .8s ease-out forwards;
    animation-delay: var(--word-delay);
}
@keyframes heroWordReveal {
    from { opacity: 0; transform: translateY(12px); }
    to { opacity: 1; transform: translateY(0); }
}

@media (prefers-reduced-motion: reduce) {
    .hero-title-animate .hero-word {
        opacity: 1;
        animation: none;
        transform: none;
    }
}

.hero p {
    max-width: 650px;
    line-height: 1.8;
    color: #e5edfa;
}

.btn-utama {
    background: var(--biru);
    color: white;
    padding: 12px 24px;
    border-radius: 8px;
    font-weight: 600;
    text-decoration: none;
    display: inline-block;
    border: 0;
}

.btn-utama:hover {
    background: #1b4297;
    color: white;
}

.btn-outline-light-custom {
    border: 1px solid white;
    color: white;
    padding: 11px 24px;
    border-radius: 8px;
    text-decoration: none;
    display: inline-block;
}

.btn-outline-light-custom:hover {
    background: white;
    color: var(--gelap);
}

.stats {
    margin-top: -38px;
    position: relative;
    z-index: 2;
}

.stat-card {
    height: 100%;
    text-align: center;
    padding: 25px 15px;
    background: white;
    border-radius: 12px;
    box-shadow: 0 8px 28px rgba(20,83,45,.10);
}

.stat-card i {
    color: var(--biru);
    font-size: 30px;
}

.stat-card h3 {
    font-size: 27px;
    font-weight: 800;
    color: var(--gelap);
    margin-top: 10px;
}

.stat-card p {
    font-size: 13px;
    color: #6c757d;
    margin-bottom: 0;
}

/* Kombinasi warna lembut untuk setiap kartu statistik */
.stats .row > div:nth-child(1) .stat-card { background: linear-gradient(135deg, #e3f2fd, #bbdefb); }
.stats .row > div:nth-child(2) .stat-card { background: linear-gradient(135deg, #e0f2f1, #b2dfdb); }
.stats .row > div:nth-child(3) .stat-card { background: linear-gradient(135deg, #ede7f6, #d1c4e9); }
.stats .row > div:nth-child(4) .stat-card { background: linear-gradient(135deg, #e1f5fe, #b3e5fc); }
.stats .row > div:nth-child(5) .stat-card { background: linear-gradient(135deg, #e8f5e9, #c8e6c9); }
.stats .row > div:nth-child(6) .stat-card { background: linear-gradient(135deg, #fff3e0, #ffe0b2); }
.stats .row > div:nth-child(7) .stat-card { background: linear-gradient(135deg, #fce4ec, #f8bbd0); }
.stats .stat-card i { color: #174a7e; }
.stats .stat-card h3 { color: #173b63; }
.stats .stat-card p { color: #40566b; }

/* KELAS ANIMASI KLIK STATISTIK */
.interactive-card {
    cursor: pointer;
    transition: transform 0.2s ease, box-shadow 0.2s ease, background-color 0.2s ease;
}
.interactive-card:active, .interactive-card.clicked {
    transform: scale(0.92) translateY(5px);
    background-color: #f0f7f4;
    box-shadow: 0 4px 15px rgba(25, 135, 84, 0.2);
}

/* TAMBAHAN TRANSISI SLOW-MOTION MUNCUL SAAT DI-SCROLL */
.stat-card-animate {
    opacity: 0;
    transform: translateY(50px);
    transition: opacity 1.5s cubic-bezier(0.16, 1, 0.3, 1), 
                transform 1.5s cubic-bezier(0.16, 1, 0.3, 1);
}

.stat-card-animate.muncul {
    opacity: 1;
    transform: translateY(0);
}

.stat-card-animate:nth-child(1) { transition-delay: 0.15s; }
.stat-card-animate:nth-child(2) { transition-delay: 0.3s; }
.stat-card-animate:nth-child(3) { transition-delay: 0.45s; }
.stat-card-animate:nth-child(4) { transition-delay: 0.6s; }
.stat-card-animate:nth-child(5) { transition-delay: 0.75s; }
.stat-card-animate:nth-child(6) { transition-delay: 0.9s; }

.section {
    padding: 85px 0;
}

.section-light {
    background:
        radial-gradient(circle at 10% 20%, rgba(112, 157, 193, .10), transparent 25%),
        linear-gradient(135deg, #edf4fa 0%, #f7fafd 55%, #eaf1f7 100%);
}

.section-title {
    color: var(--gelap);
    font-weight: 800;
    margin-bottom: 15px;
}

.section-subtitle {
    max-width: 700px;
    margin: 0 auto 40px;
    color: #6c757d;
    line-height: 1.8;
}

.section-label {
    text-transform: uppercase;
    color: var(--biru);
    font-weight: 700;
    letter-spacing: 2px;
    font-size: 12px;
}

.profile-visual {
    position: relative;
    padding: 0 18px 22px 0;
}
.profile-visual::before {
    content: "";
    position: absolute;
    left: -12px;
    top: -12px;
    width: 46%;
    height: 42%;
    border-top: 5px solid #0d6efd;
    border-left: 5px solid #0d6efd;
    border-radius: 18px 0 0 0;
    opacity: .65;
}
.profile-image {
    position: relative;
    z-index: 1;
    display: block;
    width: 100%;
    height: 410px;
    object-fit: cover;
    border-radius: 22px;
    box-shadow: 0 18px 42px rgba(8,43,89,.16);
}
.profile-photo-caption {
    position: absolute;
    z-index: 2;
    left: 34px;
    bottom: 42px;
    max-width: calc(100% - 68px);
    padding: 14px 18px;
    border-radius: 14px;
    color: #fff;
    background: rgba(8,43,89,.88);
    backdrop-filter: blur(8px);
    box-shadow: 0 8px 24px rgba(0,0,0,.16);
}
.profile-photo-caption strong { display:block; font-size:15px; }
.profile-photo-caption span { font-size:12px; color:#dceaff; }
.profile-intro {
    color:#5e6d80;
    line-height:1.9;
    font-size:15px;
}
.profile-points {
    display:grid;
    grid-template-columns:repeat(2,minmax(0,1fr));
    gap:12px;
    margin:22px 0 26px;
}
.profile-point {
    display:flex;
    align-items:center;
    gap:10px;
    padding:12px;
    border:1px solid #e5edf8;
    border-radius:13px;
    background:#f8fbff;
    color:#193b65;
    font-size:13px;
    font-weight:700;
}
.profile-point i {
    display:flex;
    align-items:center;
    justify-content:center;
    width:34px;
    height:34px;
    min-width:34px;
    border-radius:10px;
    background:#e5f0ff;
    color:#0d6efd;
    font-size:17px;
}
@media (max-width:575px) {
    .profile-image { height:280px; }
    .profile-points { grid-template-columns:1fr; }
    .profile-photo-caption { left:24px; bottom:34px; }
}

.info-card, .learning-card {
    background: white;
    border: 1px solid #e7edf6;
    padding: 28px;
    border-radius: 14px;
    height: 100%;
    transition: .25s;
}

.info-card:hover, .learning-card:hover {
    transform: translateY(-5px);
    box-shadow: 0 12px 30px rgba(20,83,45,.10);
}

.info-card h5 {
    color: var(--gelap);
    font-weight: 700;
}

.info-card p, .learning-card p {
    color: #6c757d;
    line-height: 1.8;
}

.feature-icon {
    width: 55px;
    height: 55px;
    min-width: 55px;
    border-radius: 12px;
    display: flex;
    justify-content: center;
    align-items: center;
    background: var(--muda);
    color: var(--biru);
    font-size: 25px;
    margin-bottom: 18px;
}

.visi-card {
    background: linear-gradient(135deg, #14532d, #198754);
    color: white;
    padding: 45px 30px;
    border-radius: 18px;
}

.visi-card h3 {
    font-weight: 800;
}

.misi-number {
    width: 42px;
    height: 42px;
    min-width: 42px;
    border-radius: 50%;
    display: flex;
    align-items: center;
    justify-content: center;
    background: var(--muda);
    color: var(--biru);
    font-weight: 800;
}

/* DESAIN BARU VISI DAN MISI */
.vm-vision {
    position: relative;
    overflow: hidden;
    padding: 42px;
    border-radius: 26px;
    color: #fff;
    background: linear-gradient(120deg, #082b59 0%, #0d6efd 62%, #3b91f5 100%);
    box-shadow: 0 18px 45px rgba(8, 43, 89, .18);
}
.vm-vision::after {
    content: "CIKAL";
    position: absolute;
    right: 22px;
    bottom: -32px;
    font-size: clamp(70px, 12vw, 150px);
    line-height: 1;
    font-weight: 900;
    color: rgba(255,255,255,.08);
    pointer-events: none;
}
.vm-vision-content { position: relative; z-index: 1; max-width: 850px; }
.vm-eyebrow {
    display: inline-flex;
    align-items: center;
    gap: 8px;
    padding: 7px 14px;
    border-radius: 30px;
    background: rgba(255,255,255,.15);
    border: 1px solid rgba(255,255,255,.25);
    font-size: 12px;
    font-weight: 700;
    letter-spacing: 1.3px;
    text-transform: uppercase;
}
.vm-vision h3 { font-size: 30px; font-weight: 800; margin: 18px 0 12px; }
.vm-vision p { max-width: 760px; font-size: 18px; line-height: 1.8; color: #edf5ff; margin: 0; }
.vm-values { display: flex; flex-wrap: wrap; gap: 10px; margin-top: 24px; }
.vm-value {
    display: inline-flex;
    align-items: center;
    gap: 8px;
    padding: 9px 14px;
    border-radius: 30px;
    color: #fff;
    background: rgba(255,255,255,.14);
    border: 1px solid rgba(255,255,255,.24);
    font-size: 13px;
    font-weight: 600;
}
.vm-mission-heading { display:flex; align-items:center; justify-content:center; gap:12px; margin: 46px 0 24px; }
.vm-mission-heading .line { width: 42px; height: 2px; background: #0d6efd; opacity: .35; }
.vm-mission-heading h3 { margin:0; font-weight:800; color:#082b59; }
.vm-mission-card {
    display:flex;
    gap:18px;
    height:100%;
    padding:24px;
    border:1px solid #e5edf8;
    border-radius:20px;
    background:#fff;
    box-shadow:0 8px 25px rgba(8,43,89,.055);
    transition:transform .25s ease, box-shadow .25s ease, border-color .25s ease;
}
.vm-mission-card:hover { transform:translateY(-6px); border-color:#b9d5ff; box-shadow:0 16px 32px rgba(8,43,89,.11); }
.vm-mission-icon {
    width:52px; height:52px; min-width:52px;
    display:flex; align-items:center; justify-content:center;
    border-radius:16px;
    color:#0d6efd; background:#eaf3ff; font-size:23px;
}
.vm-mission-card h5 { color:#082b59; font-weight:800; font-size:17px; margin:2px 0 9px; }
.vm-mission-card p { color:#68788d; line-height:1.75; margin:0; font-size:14px; }

/* TAMPILAN VISI MISI + ANIMASI MUNCUL BERURUTAN */
.vm-vision {
    background:
        radial-gradient(circle at 88% 18%, rgba(255,255,255,.18), transparent 26%),
        linear-gradient(130deg, #071f46 0%, #0b56ad 58%, #1684dc 100%);
    border: 1px solid rgba(255,255,255,.2);
}
.vm-vision-content { max-width: 100%; }
.vm-vision h3 { font-size: clamp(27px, 4vw, 38px); letter-spacing: -.6px; }
.vm-vision p { max-width: 850px; }
.vm-values { gap: 12px; }
.vm-value {
    padding: 11px 16px;
    background: rgba(255,255,255,.13);
    backdrop-filter: blur(5px);
    transition: background .25s ease, transform .25s ease;
}
.vm-value:hover { background: rgba(255,255,255,.25); transform: translateY(-4px); }
.vm-value-button {
    border: 1px solid rgba(255,255,255,.24);
    font: inherit;
    cursor: pointer;
}
.vm-value-button:focus-visible {
    outline: 3px solid #fff;
    outline-offset: 4px;
}
.vm-value-button.active {
    color: #082b59;
    background: #fff;
    border-color: #fff;
    box-shadow: 0 7px 20px rgba(0,0,0,.16);
}
.vm-value-detail {
    display: flex;
    align-items: flex-start;
    gap: 16px;
    max-width: 850px;
    margin-top: 22px;
    padding: 20px 22px;
    color: #17365e;
    background: rgba(255,255,255,.96);
    border: 1px solid rgba(255,255,255,.7);
    border-radius: 18px;
    box-shadow: 0 12px 30px rgba(0,0,0,.13);
    animation: vmDetailIn .35s ease both;
}
.vm-value-detail[hidden] { display: none !important; }
.vm-value-detail-icon {
    display: grid;
    place-items: center;
    width: 46px;
    height: 46px;
    min-width: 46px;
    color: #0d6efd;
    background: #eaf3ff;
    border-radius: 14px;
    font-size: 21px;
}
.vm-value-detail h4 { margin: 1px 0 6px; font-size: 18px; font-weight: 800; color: #082b59; }
.vm-value-detail p { margin: 0; color: #53677f; font-size: 14px; line-height: 1.75; }
@keyframes vmDetailIn {
    from { opacity: 0; transform: translateY(12px); }
    to { opacity: 1; transform: translateY(0); }
}
.vm-mission-heading { margin-top: 54px; }
.vm-mission-heading .line { width: clamp(35px, 8vw, 90px); background: linear-gradient(90deg, transparent, #0d6efd); }
.vm-mission-heading .line:last-child { transform: scaleX(-1); }
.vm-mission-card {
    position: relative;
    overflow: hidden;
    border: 1px solid #e2ebf8;
    box-shadow: 0 12px 30px rgba(8,43,89,.07);
}
.vm-mission-card::before {
    content: "";
    position: absolute;
    inset: 0 auto 0 0;
    width: 5px;
    background: linear-gradient(180deg, #0d6efd, #59b5ff);
}
.vm-mission-icon {
    border-radius: 17px;
    background: linear-gradient(145deg, #eaf3ff, #d5e8ff);
    box-shadow: inset 0 0 0 1px rgba(13,110,253,.06);
}
.vm-mission-card h5 { line-height: 1.45; }
.vm-reveal {
    opacity: 0;
    transform: translateY(32px) scale(.98);
    filter: blur(4px);
    transition: opacity .75s ease, transform .75s cubic-bezier(.2,.75,.25,1), filter .75s ease;
}
.vm-reveal.muncul {
    opacity: 1;
    transform: translateY(0) scale(1);
    filter: blur(0);
}
.vm-values .vm-reveal:nth-child(2), .row .vm-reveal:nth-child(2) { transition-delay: .12s; }
.vm-values .vm-reveal:nth-child(3), .row .vm-reveal:nth-child(3) { transition-delay: .24s; }
.vm-values .vm-reveal:nth-child(4), .row .vm-reveal:nth-child(4) { transition-delay: .36s; }
.vm-values .vm-reveal:nth-child(5), .row .vm-reveal:nth-child(5) { transition-delay: .48s; }
.vm-values .vm-reveal:nth-child(6) { transition-delay: .60s; }
@media (prefers-reduced-motion: reduce) {
    .vm-reveal { opacity: 1; transform: none; filter: none; transition: none; }
}
@media (max-width:575px) {
    .vm-vision { padding:30px 22px; border-radius:20px; }
    .vm-vision h3 { font-size:25px; }
    .vm-vision p { font-size:16px; }
    .vm-mission-card { padding:20px; }
}
 
/* SLIDER GURU */
.guru-slider {
    position: relative;
    padding: 0 48px;
}

.guru-track-wrapper {
    width: 100%;
    overflow: hidden;
}

.guru-track {
    display: flex;
    gap: 22px;
    transition: transform .45s ease;
    will-change: transform;
}

.guru-item {
    flex: 0 0 calc((100% - 44px) / 3);
    min-width: 0;
    padding: 20px;
    text-align: center;
    background: white;
    border: 1px solid #e7edf6;
    border-radius: 18px;
    box-shadow: 0 8px 25px rgba(20,83,45,.10);
    transition: transform 0.3s ease, box-shadow 0.3s ease;
}

.guru-item:hover {
    transform: translateY(-5px);
    box-shadow: 0 12px 30px rgba(20,83,45,.15);
}

.guru-foto-placeholder {
    width: 100%;
    height: 290px;
    display: flex;
    align-items: center;
    justify-content: center;
    border-radius: 14px;
    border: 3px solid #ffc107;
    background: var(--muda);
    color: #1c2c7c;
    font-size: 5rem;
    box-shadow: 0 4px 12px rgba(0,0,0,.08);
}

.guru-item img {
    display: block;
    width: 100%;
    height: 290px;
    object-fit: cover;
    object-position: center top;
    border-radius: 14px;
    border: 3px solid #ffc107;
    background: var(--muda);
    box-shadow: 0 4px 12px rgba(0,0,0,.08);
}

.guru-item h5 {
    color: #1c2c7c;
    font-size: 16px;
    font-weight: 700;
    margin: 16px 0 4px;
}

.guru-item .jabatan-guru {
    color: #f59e0b;
    font-size: 13px;
    font-weight: 600;
    margin-bottom: 8px;
}

.guru-item .quote-guru {
    color: #6c757d;
    font-size: 12px;
    font-style: italic;
    line-height: 1.5;
    margin-bottom: 0;
}

.guru-arrow {
    position: absolute;
    z-index: 5;
    top: 42%;
    transform: translateY(-50%);
    width: 44px;
    height: 44px;
    border: 0;
    border-radius: 50%;
    background: var(--biru);
    color: white;
    font-size: 21px;
    display: flex;
    align-items: center;
    justify-content: center;
    cursor: pointer;
}

.guru-arrow:hover {
    background: var(--gelap);
}

.guru-arrow:disabled {
    opacity: .35;
    cursor: not-allowed;
}

.guru-prev {
    left: 0;
}

.guru-next {
    right: 0;
}

/* DESAIN SAMPUL KARTU EKSTRAKURIKULER */
.ekskul-card {
    display:block; overflow:hidden; border-radius:20px; background:#fff;
    color:var(--teks); cursor:pointer; font:inherit;
    box-shadow:0 8px 25px rgba(16,42,85,.09);
    transition:transform .3s ease, box-shadow .3s ease;
}
.ekskul-card:hover, .ekskul-card:focus-visible {
    transform:translateY(-8px); box-shadow:0 18px 38px rgba(16,42,85,.18);
    outline:3px solid rgba(35,44,172,.18); outline-offset:3px;
}
.ekskul-cover { height:235px; position:relative; overflow:hidden; background:linear-gradient(135deg,#1c2c7c,#2674d9 58%,#5bc0eb); }
.ekskul-cover img { width:100%; height:100%; display:block; object-fit:cover; transition:transform .6s ease; }
.ekskul-card:hover .ekskul-cover img { transform:scale(1.09); }
.ekskul-cover-placeholder { width:100%; height:100%; display:flex; align-items:center; justify-content:center; color:rgba(255,255,255,.9); }
.ekskul-cover-placeholder i { font-size:76px; filter:drop-shadow(0 5px 10px rgba(0,0,0,.18)); }
.ekskul-cover-shade { position:absolute; inset:0; background:linear-gradient(180deg,rgba(5,20,55,.08) 15%,rgba(5,20,55,.82) 100%); }
.ekskul-photo-count { position:absolute; top:15px; right:15px; padding:7px 12px; border-radius:30px; color:#fff; background:rgba(8,25,65,.65); border:1px solid rgba(255,255,255,.35); font-size:12px; font-weight:700; backdrop-filter:blur(8px); }
.ekskul-cover-title { position:absolute; left:22px; right:18px; bottom:19px; color:#fff; }
.ekskul-kicker { display:inline-block; font-size:10px; letter-spacing:2px; font-weight:800; color:#d7edff; margin-bottom:7px; }
.ekskul-cover-title h3 { font-size:25px; font-weight:800; margin:0; text-shadow:0 2px 8px rgba(0,0,0,.25); }
.ekskul-card-body { padding:20px 22px 22px; }
.ekskul-card-body p { color:#667085; font-size:14px; line-height:1.7; min-height:48px; margin:0 0 15px; }
.ekskul-open-link { display:flex; align-items:center; justify-content:space-between; color:#232cac; font-size:13px; font-weight:800; }
.ekskul-open-link i { font-size:19px; transition:transform .25s ease; }
.ekskul-card:hover .ekskul-open-link i { transform:translateX(5px); }

/* GALERI */
.gallery-image {
    width: 100%;
    height: 230px;
    object-fit: cover;
    border-radius: 12px;
    transition: .25s;
}

.gallery-image:hover {
    transform: scale(1.02);
}

/* BERITA */
.news-card img {
    height: 210px;
    width: 100%;
    object-fit: cover;
    border-radius: 12px 12px 0 0;
}

.news-card .card-body {
    padding: 23px;
}

/* MEDIA PEMBELAJARAN */
.learning-card > i {
    font-size: 35px;
    color: var(--biru);
}

/* LOKASI */
.location-box {
    background: var(--muda);
    padding: 35px;
    border-radius: 16px;
    height: 100%;
}

/* FOOTER */
.footer {
    padding: 50px 0 20px;
}

.footer a {
    color: #d1fae5;
    text-decoration: none;
}

.footer a:hover {
    color: white;
}

.footer-bottom {
    border-top: 1px solid rgba(255,255,255,.15);
    margin-top: 30px;
    padding-top: 20px;
    color: #d1fae5;
    font-size: 13px;
}

/* RESPONSIVE */
@media (max-width: 991px) {
    .guru-item {
        flex-basis: calc((100% - 22px) / 2);
    }
    .guru-item img {
        height: 250px;
    }
}

@media (max-width: 768px) {
    .hero {
        min-height: 500px;
    }
    .hero-content {
        padding: 75px 0;
    }
    .section {
        padding: 60px 0;
    }
    .stats {
        margin-top: 20px;
    }
    .profile-image {
        height: 280px;
    }
}

@media (max-width: 575px) {
    .guru-slider {
        padding: 0 35px;
    }
    .guru-track {
        gap: 14px;
    }
    .guru-item {
        flex-basis: 100%;
    }
    .guru-item img {
        height: 300px;
    }
    .guru-arrow {
        width: 35px;
        height: 35px;
        font-size: 17px;
    }
    .location-box {
        padding: 25px;
    }
}

/* WARNA BOOTSTRAP DISESUAIKAN MENJADI HIJAU */
.text-primary { color: #198754 !important; }
.btn-primary { background-color: #198754 !important; border-color: #198754 !important; }
.btn-primary:hover { background-color: #146c43 !important; border-color: #146c43 !important; }
/* Tombol Login navbar tetap biru, bukan hijau */
.navbar .btn-primary {
    background-color: #1769d2 !important;
    border-color: #1769d2 !important;
    color: #fff !important;
}
.navbar .btn-primary:hover,
.navbar .btn-primary:focus {
    background-color: #124fa3 !important;
    border-color: #124fa3 !important;
}
.btn-outline-primary { color: #198754 !important; border-color: #198754 !important; }
.btn-outline-primary:hover { background-color: #198754 !important; border-color: #198754 !important; color: #fff !important; }

/* Kartu data ringkas pada profil sekolah */
.profil-data-grid { margin-top: 22px; }
.profil-data-item {
    height: 100%; min-height: 92px; padding: 16px 18px;
    display: flex; flex-direction: column; justify-content: center;
    background: linear-gradient(145deg, #ffffff 0%, #f4f8fd 100%);
    border: 1px solid #e2eaf4; border-left: 4px solid #1769d2;
    border-radius: 14px; box-shadow: 0 7px 20px rgba(20, 55, 90, .07);
    transition: transform .25s ease, box-shadow .25s ease;
}
.profil-data-item:hover {
    transform: translateY(-4px);
    box-shadow: 0 12px 24px rgba(20, 55, 90, .12);
}
.profil-data-item strong {
    display: block; color: #1769d2; font-size: 25px;
    line-height: 1.2; font-weight: 800;
}
.profil-data-item span {
    display: block; margin-top: 7px; color: #52647a;
    font-size: 12px; line-height: 1.4; font-weight: 600;
}
@media (max-width: 575px) {
    .profil-data-item { min-height: 82px; padding: 12px; }
    .profil-data-item strong { font-size: 21px; }
    .profil-data-item span { font-size: 11px; }
}

/* ===== PROFIL SEKOLAH MODERN ===== */
.profil-modern{position:relative;padding:95px 0;background:linear-gradient(135deg,#f3f7ff 0%,#fff 68%);overflow:hidden}
.profil-modern:before{content:"";position:absolute;width:420px;height:420px;right:-170px;top:-210px;border-radius:50%;background:rgba(13,110,253,.055)}
.profil-modern>.container{position:relative;z-index:1}
.profil-visual{position:relative;padding:14px 18px 24px 0}
.profil-decoration{position:absolute;left:-12px;top:-10px;width:48%;height:45%;border-top:5px solid #438cff;border-left:5px solid #438cff;border-radius:22px 0 0;opacity:.8}
.profil-main-image{position:relative;z-index:1;display:block;width:100%;height:610px;object-fit:cover;object-position:center;border-radius:25px;box-shadow:0 24px 55px rgba(15,47,90,.18)}
.profil-photo-overlay{position:absolute;z-index:2;left:22px;right:42px;bottom:42px;display:flex;align-items:center;gap:14px;padding:18px;color:#fff;background:rgba(7,43,91,.93);border-radius:16px;box-shadow:0 12px 30px rgba(0,0,0,.16)}
.profil-overlay-icon{width:48px;height:48px;flex-shrink:0;display:flex;align-items:center;justify-content:center;background:rgba(255,255,255,.15);border-radius:13px;font-size:22px}
.profil-photo-overlay h4{margin:0 0 5px;font-size:18px;font-weight:800}
.profil-photo-overlay p{margin:0;color:#dceaff;font-size:12px}
.profil-floating{position:absolute;z-index:3;top:30px;right:-3px;display:flex;align-items:center;gap:9px;padding:12px 16px;background:#fff;color:#123d76;border-radius:12px;box-shadow:0 10px 30px rgba(0,0,0,.1);font-size:11px;font-weight:800}
.profil-floating i{color:#f3a623;font-size:18px}
.profil-information{padding:10px 0 10px 15px}
.profil-eyebrow{display:inline-flex;align-items:center;gap:10px;margin-bottom:18px;padding:10px 18px;color:#174b73;background:#eaf2ff;border:1px solid #d8e7ff;border-radius:999px;font-family:"Trebuchet MS","Segoe UI",sans-serif;font-size:17px;font-weight:900;letter-spacing:3px;text-shadow:0 2px 8px rgba(23,75,115,.10)}
.profil-eyebrow-animate strong{display:inline-flex;align-items:center;white-space:pre}
.profil-eyebrow-animate strong span{display:inline-block;opacity:0;transform:translateY(9px);animation:profilLetterReveal .65s ease forwards}
.profil-eyebrow-animate strong span:nth-child(1){animation-delay:.15s}
.profil-eyebrow-animate strong span:nth-child(2){animation-delay:.32s}
.profil-eyebrow-animate strong span:nth-child(3){animation-delay:.49s}
.profil-eyebrow-animate strong span:nth-child(4){animation-delay:.66s}
.profil-eyebrow-animate strong span:nth-child(5){animation-delay:.83s}
.profil-eyebrow-animate strong span:nth-child(6){animation-delay:1s}
.profil-eyebrow-animate strong span:nth-child(7){width:9px}
.profil-eyebrow-animate strong span:nth-child(8){animation-delay:1.34s}
.profil-eyebrow-animate strong span:nth-child(9){animation-delay:1.51s}
.profil-eyebrow-animate strong span:nth-child(10){animation-delay:1.68s}
.profil-eyebrow-animate strong span:nth-child(11){animation-delay:1.85s}
.profil-eyebrow-animate strong span:nth-child(12){animation-delay:2.02s}
.profil-eyebrow-animate strong span:nth-child(13){animation-delay:2.19s}
.profil-eyebrow-animate strong span:nth-child(14){animation-delay:2.36s}
@keyframes profilLetterReveal{to{opacity:1;transform:translateY(0)}}
@media(max-width:575px){.profil-eyebrow{font-size:14px;letter-spacing:1.5px;padding:9px 15px}}
@media(prefers-reduced-motion:reduce){.profil-eyebrow-animate strong span{opacity:1;transform:none;animation:none}}
.profil-eyebrow span{width:22px;height:3px;background:#1265d8;border-radius:10px}
.profil-information h2.profil-school-heading{display:flex;flex-direction:column;align-items:flex-start;gap:3px;margin:0 0 22px;color:#102d50;font-family:"Plus Jakarta Sans",sans-serif;font-size:clamp(34px,3.8vw,49px);line-height:1.13;font-weight:800;letter-spacing:-1.8px}
.profil-information h2 .profil-heading-main{display:block;color:#183653;font-weight:700}
.profil-information h2 .profil-heading-accent{display:block;color:#1265d8;font-weight:800;letter-spacing:-2px;text-shadow:0 3px 14px rgba(18,101,216,.10)}
.profil-information h2.profil-school-heading .profil-heading-main,
.profil-information h2.profil-school-heading .profil-heading-accent{
    animation:profilTitleFloat 3.8s ease-in-out infinite;
}
.profil-information h2.profil-school-heading .profil-heading-accent{
    animation-delay:.18s;
}
@keyframes profilTitleFloat{
    0%,100%{transform:translateY(0);opacity:1}
    50%{transform:translateY(-6px);opacity:.92}
}
@media(prefers-reduced-motion:reduce){
    .profil-information h2.profil-school-heading .profil-heading-main,
    .profil-information h2.profil-school-heading .profil-heading-accent{animation:none}
}
@media(max-width:575px){.profil-information h2.profil-school-heading{font-size:32px;letter-spacing:-.7px}}
.profil-intro{color:#455b75;font-family:"Plus Jakarta Sans",sans-serif;font-size:15px;line-height:1.9;font-weight:500;margin-bottom:14px}
.profil-detail{color:#718096;font-size:14px;line-height:1.9;margin-bottom:24px}
.profil-button{display:inline-flex;align-items:center;gap:13px;padding:13px 21px;color:#fff;background:#1265d8;border-radius:11px;text-decoration:none;font-size:13px;font-weight:800;box-shadow:0 8px 20px rgba(18,101,216,.2);transition:.3s}
.profil-button:hover{color:#fff;background:#082b59;transform:translateY(-3px)}
.profil-commitment{margin-top:85px}
.commitment-heading{text-align:center;margin-bottom:32px}
.commitment-heading span{color:#1265d8;font-size:11px;letter-spacing:2px;font-weight:800}
.commitment-heading h3{color:#102d50;font-size:clamp(23px,3vw,31px);font-weight:850;margin:10px 0}
.commitment-heading p{color:#718096;font-size:14px;margin:0}
.commitment-card{height:100%;min-height:205px;padding:25px 22px;background:#fff;border:1px solid #e5edf8;border-radius:18px;box-shadow:0 8px 25px rgba(16,45,80,.045);transition:all .3s}
.commitment-card:hover{transform:translateY(-8px);border-color:#8bbaff;box-shadow:0 18px 35px rgba(16,45,80,.11)}
.commitment-icon{width:50px;height:50px;display:flex;align-items:center;justify-content:center;border-radius:14px;font-size:22px;margin-bottom:17px}
.commitment-icon.blue{color:#1265d8;background:#e7f0ff}.commitment-icon.orange{color:#e99a20;background:#fff3df}.commitment-icon.red{color:#e44c65;background:#ffe9ed}.commitment-icon.green{color:#239b67;background:#e3f8ed}
.commitment-card h4{color:#102d50;font-size:15px;font-weight:800;margin-bottom:10px}
.commitment-card p{color:#718096;font-size:13px;line-height:1.75;margin:0}
@media(max-width:991px){.profil-modern{padding:70px 0}.profil-main-image{height:480px}.profil-information{padding:10px 0}.profil-commitment{margin-top:60px}}
@media(max-width:575px){.profil-modern{padding:55px 0}.profil-visual{padding:12px 8px 15px 0}.profil-main-image{height:340px;border-radius:18px}.profil-photo-overlay{left:10px;right:15px;bottom:28px;padding:13px}.profil-photo-overlay h4{font-size:16px}.profil-floating{top:18px;right:0;font-size:9px}.profil-information h2{font-size:30px}.profil-commitment{margin-top:48px}.commitment-card{min-height:0}}


/* ANIMASI JUDUL SAMBUTAN KEPALA SEKOLAH */
.sambutan-label-animate{
    display:inline-block;
    animation:sambutanLabelMasuk .9s ease both;
}
.sambutan-title-animate span{
    display:inline-block;
    opacity:0;
    transform:translateY(24px);
    animation:sambutanKataMasuk .85s cubic-bezier(.2,.75,.25,1) forwards;
}
.sambutan-title-animate span:nth-child(1){animation-delay:.25s}
.sambutan-title-animate span:nth-child(2){animation-delay:.75s}
.sambutan-title-animate span:nth-child(3){animation-delay:1.25s}
@keyframes sambutanLabelMasuk{
    from{opacity:0;transform:translateY(-14px)}
    to{opacity:1;transform:translateY(0)}
}
@keyframes sambutanKataMasuk{
    to{opacity:1;transform:translateY(0)}
}
@media(prefers-reduced-motion:reduce){
    .sambutan-label-animate,.sambutan-title-animate span{
        animation:none;opacity:1;transform:none
    }
}

/* KATA PENGANTAR KEPALA SEKOLAH */
.sambutan-section{position:relative;overflow:hidden;background:linear-gradient(145deg,#f3f7ff,#fff 70%)}
.sambutan-section .section-subtitle{max-width:650px;margin:12px auto 0;color:#718096;line-height:1.8}
.sambutan-card{position:relative;display:grid;grid-template-columns:280px minmax(0,1fr);align-items:start;gap:32px;padding:34px;background:#fff;border:1px solid #e4edf9;border-radius:22px;box-shadow:0 18px 50px rgba(16,45,80,.08)}
.sambutan-photo-column{text-align:center}
.sambutan-photo{cursor:zoom-in;transition:box-shadow .3s ease,border-color .3s ease}
.sambutan-photo:hover{box-shadow:0 16px 38px rgba(16,45,80,.24);border-color:#9bc4ff}
.foto-kepsek-modal .modal-content{background:transparent;border:0}
.foto-kepsek-modal .modal-body{padding:0;text-align:center}
.foto-kepsek-modal img{max-height:85vh;max-width:100%;object-fit:contain;border-radius:14px;box-shadow:0 18px 55px rgba(0,0,0,.35)}
.foto-kepsek-modal .btn-close{position:absolute;right:0;top:-42px;filter:invert(1);opacity:1}
.sambutan-photo{display:block;width:100%;height:350px;object-fit:cover;object-position:center 18%;border-radius:17px;border:4px solid #e8f1ff;box-shadow:0 10px 28px rgba(16,45,80,.12)}
.sambutan-photo-animate{opacity:0;transform:translateY(45px) scale(.94);filter:blur(3px);transition:opacity .9s ease,transform .9s cubic-bezier(.2,.75,.25,1),filter .9s ease;will-change:opacity,transform}
.sambutan-photo-animate.muncul{opacity:1;transform:translateY(0) scale(1);filter:blur(0);}
@media(prefers-reduced-motion:reduce){.sambutan-photo-animate,.sambutan-photo-animate.muncul{transition:none;transform:none;filter:none;opacity:1}}
.sambutan-photo-caption{margin-top:15px;color:#718096;font-size:13px;line-height:1.5}
.sambutan-photo-caption strong{display:block;color:#123d76;font-size:16px}
.sambutan-content{min-width:0}
.sambutan-mark{width:48px;height:48px;display:flex;align-items:center;justify-content:center;margin-bottom:15px;border-radius:14px;background:#e8f1ff;color:#1265d8;font-size:31px}
.sambutan-body{color:#5c6e83;font-size:15px;line-height:1.95}
.sambutan-body p{margin-bottom:17px;text-align:justify}
.sambutan-body .sambutan-greeting{color:#123d76;font-weight:800}
.sambutan-signature{display:flex;flex-direction:column;gap:4px;margin-top:24px;padding-top:18px;border-top:1px solid #e8eef7;color:#718096;font-size:14px}
.sambutan-signature strong{color:#123d76;font-size:15px}
@media(max-width:767px){.sambutan-card{grid-template-columns:1fr;padding:24px 20px;gap:22px}.sambutan-photo-column{max-width:280px;margin:0 auto}.sambutan-photo{height:330px}.sambutan-body{font-size:14px}}


/* ===== LATAR HALAMAN ELEGANT NATURAL ===== */
body {
    background-color: #faf9f4;
}
.section {
    background-color: #f7f8f5;
}
.section-light {
    background: linear-gradient(135deg, #fffdf8 0%, #f5f6f1 55%, #edf2ed 100%);
}
.profil-modern {
    background: linear-gradient(120deg, #faf9f4 0%, #f1f4ed 58%, #edf2f1 100%);
}
.sambutan-section {
    background: linear-gradient(120deg, #fffdf8 0%, #f4f5ef 55%, #eef2ef 100%);
}
/* Tampilan bagian kontak */
.contact-info-card,.contact-form-card{height:100%;padding:30px;background:#fff;border:1px solid #e6ebf2;border-radius:18px;box-shadow:0 8px 28px rgba(24,57,94,.08)}
.contact-info-card h4{margin-bottom:14px;color:#172b45;font-size:22px;font-weight:750}
.contact-intro{margin-bottom:24px;color:#718096;line-height:1.7}
.contact-info-item{display:flex;gap:16px;padding:17px 0;border-bottom:1px solid #e8edf4}
.contact-info-item:last-child{border-bottom:0}
.contact-info-item>i{flex:0 0 28px;color:#1769d2;font-size:23px;text-align:center}
.contact-info-item div{display:flex;flex-direction:column;gap:4px;min-width:0}
.contact-info-item strong{color:#334155;font-size:15px}
.contact-info-item span,.contact-info-item a{color:#718096;font-size:14px;line-height:1.6;overflow-wrap:anywhere;text-decoration:none}
.contact-info-item a:hover{color:#1769d2}
.contact-form-card .form-control,.contact-form-card .form-select{min-height:48px;padding:11px 14px;border:1px solid #d8e0e9;border-radius:8px}
.contact-form-card textarea.form-control{min-height:120px;resize:vertical}
.contact-form-card .form-control:focus,.contact-form-card .form-select:focus{border-color:#1769d2;box-shadow:0 0 0 .2rem rgba(23,105,210,.12)}
.contact-submit{padding:10px 25px;border-radius:8px;background:#1769d2;border-color:#1769d2;font-weight:600}
.contact-submit:hover{background:#124fa3;border-color:#124fa3}
.contact-note{color:#8793a3;font-size:12px}
@media(max-width:575px){.contact-info-card,.contact-form-card{padding:23px 19px}}

/* Gaya baru judul Profil Sekolah */
.profil-eyebrow{
    display:inline-flex;
    align-items:center;
    margin:0 0 20px;
    padding:0 0 9px;
    color:#173b63;
    background:transparent;
    border:0;
    border-radius:0;
    box-shadow:none;
    font-family:"Plus Jakarta Sans",sans-serif;
    font-size:clamp(20px,2.2vw,25px);
    font-weight:800;
    letter-spacing:.6px;
    line-height:1.25;
    position:relative;
}
.profil-eyebrow::after{
    content:"";
    position:absolute;
    left:0;
    bottom:0;
    width:58px;
    height:4px;
    border-radius:5px;
    background:linear-gradient(90deg,#1265d8,#70b5ff);
}
.profil-eyebrow-animate strong{display:inline-flex;align-items:center;white-space:pre}
.profil-eyebrow-animate strong span{
    display:inline-block;
    width:auto;
    height:auto;
    background:transparent;
    border-radius:0;
    color:inherit;
    font-size:inherit;
    line-height:inherit;
}
.profil-eyebrow-animate strong span.letter-space{width:10px}
@media(max-width:575px){
    .profil-eyebrow{font-size:19px;letter-spacing:.3px;padding-bottom:8px}
    .profil-eyebrow::after{width:48px;height:3px}
}

.program-pendidikan-photo{display:block;width:100%;height:190px;object-fit:cover;border-radius:14px;margin-bottom:18px}

.program-pendidikan-gallery{display:grid;grid-template-columns:repeat(2,minmax(0,1fr));gap:8px;margin-bottom:18px}.program-pendidikan-gallery .program-pendidikan-photo{height:145px;margin:0}.program-pendidikan-gallery .program-pendidikan-photo:only-child{grid-column:1/-1;height:190px}


/* Animasi card Program Pendidikan */
#akademik .program-card{
    position:relative;
    overflow:hidden;
    border:1px solid rgba(35,91,145,.10);
    border-radius:20px;
    background:#fff;
    box-shadow:0 8px 24px rgba(25,65,105,.08);
    opacity:0;
    animation:programCardMasuk .75s ease forwards;
    transition:transform .35s ease,box-shadow .35s ease,border-color .35s ease;
}
#akademik .program-card:nth-child(2){animation-delay:.15s}
#akademik .program-card:nth-child(3){animation-delay:.30s}
#akademik .program-card:hover{
    transform:translateY(-10px);
    border-color:rgba(39,115,190,.35);
    box-shadow:0 20px 38px rgba(25,75,125,.16);
}
#akademik .program-card h5{transition:color .3s ease}
#akademik .program-card:hover h5{color:#1769aa}
#akademik .program-card .program-pendidikan-photo{transition:transform .55s ease}
#akademik .program-card:hover .program-pendidikan-photo{transform:scale(1.045)}
#akademik .program-card .feature-icon{transition:transform .35s ease,background .35s ease}
#akademik .program-card:hover .feature-icon{transform:translateY(-4px) scale(1.06)}
@keyframes programCardMasuk{
    from{opacity:0;transform:translateY(28px)}
    to{opacity:1;transform:translateY(0)}
}
@media(prefers-reduced-motion:reduce){
    #akademik .program-card{opacity:1;animation:none;transition:none}
    #akademik .program-card:hover{transform:none}
    #akademik .program-card .program-pendidikan-photo{transition:none}
}
</style>
<style>
.media-belajar-section {
    padding-top: 85px;
    padding-bottom: 85px;
}
.media-belajar-panel {
    position: relative;
    max-width: 850px;
    margin: 0 auto;
    padding: 48px 28px;
    overflow: hidden;
    background: linear-gradient(135deg, #ffffff 0%, #edf5ff 100%);
    border: 1px solid #dce9f8;
    border-radius: 24px;
    box-shadow: 0 16px 40px rgba(20, 65, 115, .10);
}
.media-belajar-icon {
    width: 76px;
    height: 76px;
    display: flex;
    align-items: center;
    justify-content: center;
    margin: 0 auto 20px;
    color: #ffffff;
    background: linear-gradient(135deg, #1769d2, #3b91ef);
    border-radius: 22px;
    box-shadow: 0 9px 22px rgba(23, 105, 210, .24);
    font-size: 34px;
}
.media-belajar-label {
    display: inline-block;
    margin-bottom: 10px;
    color: #1769d2;
    font-size: 12px;
    font-weight: 800;
    letter-spacing: 2px;
}
.media-belajar-title {
    margin-bottom: 12px;
    color: #17365d;
    font-size: clamp(27px, 4vw, 36px);
    font-weight: 800;
}
.media-belajar-description {
    max-width: 570px;
    margin: 0 auto 25px;
    color: #61738a;
    font-size: 16px;
    line-height: 1.8;
}
.media-belajar-button {
    display: inline-flex;
    align-items: center;
    justify-content: center;
    padding: 13px 25px;
    color: #ffffff;
    background: #1769d2;
    border: 1px solid #1769d2;
    border-radius: 12px;
    font-weight: 700;
    text-decoration: none;
    transition: .25s ease;
}
.media-belajar-button:hover {
    color: #ffffff;
    background: #124fa3;
    border-color: #124fa3;
    transform: translateY(-3px);
    box-shadow: 0 9px 20px rgba(23, 105, 210, .22);
}
@media (max-width: 575px) {
    .media-belajar-section { padding-top: 55px; padding-bottom: 55px; }
    .media-belajar-panel { padding: 35px 20px; border-radius: 18px; }
    .media-belajar-description { font-size: 14px; }
}
</style>


<style>
/* Informasi sekolah bergaya daftar detail */
.school-detail-card{margin-top:24px;padding:14px 22px;background:linear-gradient(145deg,#f0f6ff 0%,#fff 100%);border:1px solid #dce6f1;border-radius:22px;box-shadow:0 8px 28px rgba(24,57,94,.06)}
.school-detail-item{display:flex;align-items:center;gap:18px;padding:14px 8px;border-bottom:1px solid #e6edf5;min-width:0}
.school-detail-item:last-child{border-bottom:0}
.school-detail-icon{width:58px;height:58px;flex:0 0 58px;display:flex;align-items:center;justify-content:center;border:1px solid #dce8f7;border-radius:50%;background:#edf5ff;color:#1769d2;font-size:25px}
.school-detail-item>div{min-width:0;display:flex;flex-direction:column;gap:3px}
.school-detail-label{color:#718096;font-size:15px;line-height:1.4}
.school-detail-item strong,.school-detail-item a{color:#172b45;font-size:17px;font-weight:600;line-height:1.5;overflow-wrap:anywhere;text-decoration:none}
.school-detail-item a{color:#1769d2}
.school-stats-section{padding:42px 0 70px;background:#fff}
.school-stats-title{margin:0 0 22px;color:#172b45;font-size:clamp(25px,3vw,32px);font-weight:700}
@media(max-width:575px){.school-detail-card{padding:10px 14px;border-radius:19px}.school-detail-item{gap:14px;padding:13px 4px}.school-detail-icon{width:52px;height:52px;flex-basis:52px;font-size:23px}.school-detail-label{font-size:14px}.school-detail-item strong,.school-detail-item a{font-size:16px}.school-stats-section{padding-top:34px}}

/* Penyegaran tampilan bagian visi dan misi */
#visi-misi{position:relative;background:linear-gradient(180deg,#f4f8fc 0%,#ffffff 72%);overflow:hidden}
#visi-misi .section-label{display:inline-block;padding:7px 16px;border-radius:30px;background:#e5eef7;color:#244b6c;font-weight:800;letter-spacing:1.2px}
#visi-misi .section-title{color:#173b5b;font-weight:850;letter-spacing:-.7px}
#visi-misi .section-subtitle{max-width:680px;margin:12px auto 0;color:#687b8e;line-height:1.8}
#visi-misi .vm-vision{padding:clamp(28px,5vw,54px);border-radius:30px;background:radial-gradient(circle at 88% 12%,rgba(255,255,255,.22),transparent 24%),linear-gradient(130deg,#102d49 0%,#1d527c 58%,#397ca7 100%);box-shadow:0 22px 48px rgba(18,55,85,.2)}
#visi-misi .vm-eyebrow{background:rgba(255,255,255,.12);border-color:rgba(255,255,255,.28);letter-spacing:1.6px}
#visi-misi .vm-vision h3{font-size:clamp(30px,4.5vw,43px);line-height:1.2}
#visi-misi .vm-vision p{font-size:clamp(16px,2vw,19px);line-height:1.9}
#visi-misi .vm-value{border-radius:14px;padding:12px 16px}
#visi-misi .vm-value-button.active{color:#173b5b;background:#fff;box-shadow:0 8px 22px rgba(0,0,0,.2)}
#visi-misi .vm-value-detail{box-shadow:0 12px 30px rgba(0,0,0,.12)}
#visi-misi .vm-mission-heading{margin-top:54px;margin-bottom:28px}
#visi-misi .vm-mission-heading .line{height:3px;width:54px;border-radius:4px;background:#8aa9c2;opacity:.7}
#visi-misi .vm-mission-heading h3{font-size:clamp(23px,3vw,30px);color:#173b5b}
#visi-misi .vm-mission-card{position:relative;gap:20px;padding:26px;border:1px solid #e2ebf3;border-radius:22px;background:linear-gradient(145deg,#fff 0%,#f8fbfe 100%);box-shadow:0 10px 28px rgba(25,60,90,.07);overflow:hidden}
#visi-misi .vm-mission-card::before{content:"";position:absolute;left:0;top:18px;bottom:18px;width:4px;border-radius:0 5px 5px 0;background:linear-gradient(180deg,#477fa8,#9abbd3)}
#visi-misi .vm-mission-card:hover{transform:translateY(-7px);border-color:#b9d0e2;box-shadow:0 18px 36px rgba(25,60,90,.13)}
#visi-misi .vm-mission-icon{width:58px;height:58px;min-width:58px;border-radius:18px;color:#fff;background:linear-gradient(145deg,#315f83,#6f9bb9);box-shadow:0 8px 18px rgba(49,95,131,.2)}
#visi-misi .vm-mission-card h5{font-size:17px;line-height:1.45;color:#1d4565}
#visi-misi .vm-mission-card p{font-size:14px;line-height:1.8;color:#687b8e}
@media(max-width:576px){#visi-misi .vm-mission-card{padding:21px;gap:14px}#visi-misi .vm-mission-icon{width:48px;height:48px;min-width:48px;border-radius:15px;font-size:20px}}


/* Visi dan misi bergaya editorial seperti referensi SMA Negeri 1 Selong */
#visi-misi{background:#fff}
#visi-misi .section-label{color:#55758f;letter-spacing:2px}
#visi-misi .section-title{color:#173b5b;font-weight:800}
#visi-misi .section-subtitle{max-width:720px;margin-left:auto;margin-right:auto;color:#718293}
#visi-misi .vm-vision{
    position:relative;display:block;overflow:visible;
    padding:10px 0 38px;text-align:left;color:#263f56;
    background:transparent;border:0;border-radius:0;box-shadow:none;
}
#visi-misi .vm-vision::before{
    content:"A. VISI";display:block;margin:0 0 18px;
    color:#315f83;font-size:14px;font-weight:800;letter-spacing:2px;
}
#visi-misi .vm-vision::after{content:none}
#visi-misi .vm-vision-content{position:relative;z-index:1;max-width:100%;margin:0}
#visi-misi .vm-eyebrow{display:none}
#visi-misi .vm-vision h3{
    max-width:850px;margin:0 0 15px;color:#173b5b;
    font-size:clamp(27px,4vw,40px);font-weight:800;line-height:1.3;
}
#visi-misi .vm-vision p{max-width:900px;color:#5f7181;font-size:16px;line-height:1.9}
#visi-misi .vm-values{display:grid;grid-template-columns:repeat(5,minmax(0,1fr));gap:0;margin:28px 0 0;border-top:1px solid #e4ebf1;border-bottom:1px solid #e4ebf1}
#visi-misi .vm-value{
    display:flex;align-items:center;justify-content:center;gap:8px;
    min-height:58px;padding:12px 10px;color:#315f83;background:transparent;
    border:0;border-right:1px solid #e4ebf1;border-radius:0;
    font-size:13px;font-weight:700;transition:color .2s ease,background .2s ease;
}
#visi-misi .vm-value:last-child{border-right:0}
#visi-misi .vm-value:hover,#visi-misi .vm-value-button.active{color:#173b5b;background:#f4f8fb;transform:none}
#visi-misi .vm-value-detail{
    display:flex;align-items:flex-start;gap:15px;max-width:850px;
    margin:20px 0 0;padding:16px 0;text-align:left;color:#29465f;
    background:transparent;border:0;border-top:1px solid #e4ebf1;
    border-bottom:1px solid #e4ebf1;border-radius:0;box-shadow:none;
}
#visi-misi .vm-value-detail-icon{
    display:grid;place-items:center;flex:0 0 42px;width:42px;height:42px;
    color:#315f83;background:#edf4f9;border-radius:50%;
}
#visi-misi .vm-value-detail h4{margin:0 0 4px;color:#173b5b;font-size:16px;font-weight:800}
#visi-misi .vm-value-detail p{margin:0;font-size:14px;line-height:1.8}
#visi-misi .vm-mission-heading{display:flex;align-items:center;justify-content:flex-start;gap:14px;margin:22px 0 18px}
#visi-misi .vm-mission-heading .line{display:none}
#visi-misi .vm-mission-heading h3{
    margin:0;padding:0;color:#315f83;background:transparent;box-shadow:none;
    font-size:14px;font-weight:800;letter-spacing:2px;white-space:nowrap;
}
#visi-misi .vm-mission-heading h3 i{display:none}
#visi-misi .vm-mission-heading h3::before{content:"B. MISI"}
#visi-misi .vm-mission-heading h3{font-size:0}
#visi-misi .vm-mission-heading h3::before{font-size:14px}
#visi-misi .vm-mission-heading + p{max-width:900px;text-align:left!important;color:#647789!important;margin:0 0 20px!important}
#visi-misi .row.g-4:has(> .col-md-6 > .vm-mission-card){row-gap:0!important}
#visi-misi .row.g-4:has(> .col-md-6 > .vm-mission-card) > div{width:100%;max-width:100%;flex:0 0 100%}
#visi-misi .vm-mission-card{
    position:relative;display:grid;grid-template-columns:46px minmax(0,1fr);
    align-items:start;gap:15px;min-height:0;height:auto;
    padding:19px 4px;background:transparent;border:0;
    border-bottom:1px solid #e7edf2;border-radius:0;box-shadow:none;
    transition:background .2s ease,padding-left .2s ease;
}
#visi-misi .vm-mission-card::before{display:none}
#visi-misi .vm-mission-card:hover{transform:none;padding-left:12px;background:#fafcfd;box-shadow:none}
#visi-misi .vm-mission-icon{
    display:grid;place-items:center;width:42px;height:42px;min-width:42px;
    margin:0;color:#315f83;background:#edf4f9;border-radius:50%;
    box-shadow:none;transform:none;font-size:18px;
}
#visi-misi .vm-mission-icon i{transform:none}
#visi-misi .vm-mission-card h5{margin:2px 0 7px;color:#1c4565;font-size:16px;font-weight:800;line-height:1.5}
#visi-misi .vm-mission-card p{margin:0;color:#687b8b;font-size:14px;line-height:1.85}
@media(max-width:767px){
    #visi-misi .vm-vision{padding:5px 0 28px}
    #visi-misi .vm-vision h3{font-size:29px}
    #visi-misi .vm-values{grid-template-columns:repeat(2,minmax(0,1fr))}
    #visi-misi .vm-value{justify-content:flex-start;border-bottom:1px solid #e4ebf1}
    #visi-misi .vm-value:nth-child(2n){border-right:0}
    #visi-misi .vm-value:last-child{grid-column:1/-1;border-bottom:0}
    #visi-misi .vm-mission-card{padding:17px 2px;grid-template-columns:40px minmax(0,1fr);gap:12px}
    #visi-misi .vm-mission-icon{width:38px;height:38px;min-width:38px}
}


/* Percantik visi-misi: dekoratif, berwarna, tanpa panel besar */
#visi-misi .section-label{display:inline-flex;align-items:center;gap:10px;padding:8px 15px;color:#315f83;background:#edf4f9;border-radius:30px;font-weight:800;letter-spacing:1.5px}
#visi-misi .section-label::before,#visi-misi .section-label::after{content:"";width:18px;height:2px;background:#86a9c3;border-radius:3px}
#visi-misi .section-title{position:relative;display:inline-block;margin:14px 0 12px}
#visi-misi .section-title::after{content:"";display:block;width:76px;height:4px;margin:13px auto 0;background:linear-gradient(90deg,#173b5b,#83a9c5);border-radius:5px}
#visi-misi .vm-vision::before{width:auto;height:auto;margin-bottom:15px;padding-left:15px;border-left:4px solid #4e7899;background:transparent;color:#315f83;font-size:13px;letter-spacing:2px}
#visi-misi .vm-vision h3{position:relative;padding-bottom:16px;background:linear-gradient(90deg,#173b5b,#47799e);background-clip:text;-webkit-background-clip:text;color:transparent}
#visi-misi .vm-vision h3::after{content:"";position:absolute;left:0;bottom:0;width:94px;height:4px;border-radius:5px;background:linear-gradient(90deg,#173b5b,#8eb1ca)}
#visi-misi .vm-vision p strong{color:#315f83}
#visi-misi .vm-values{border:0;display:flex;flex-wrap:wrap;gap:11px;margin-top:25px}
#visi-misi .vm-value{justify-content:flex-start;min-height:44px;padding:10px 16px;border:1px solid #dce7ef;border-radius:30px;background:linear-gradient(135deg,#fff,#f3f7fa);box-shadow:0 4px 12px rgba(23,59,91,.045)}
#visi-misi .vm-value i{color:#6b91ad}
#visi-misi .vm-value:hover,#visi-misi .vm-value-button.active{color:#fff;background:linear-gradient(110deg,#173b5b,#47799e);border-color:#315f83;box-shadow:0 7px 17px rgba(23,59,91,.17)}
#visi-misi .vm-value:hover i,#visi-misi .vm-value-button.active i{color:#fff}
#visi-misi .vm-value-detail{margin-top:20px;padding:17px 20px 17px 0;border-top:1px solid #dce7ef;border-bottom:1px solid #dce7ef}
#visi-misi .vm-mission-heading{margin:45px 0 18px}
#visi-misi .vm-mission-heading h3{display:flex;align-items:center;gap:12px;color:#173b5b}
#visi-misi .vm-mission-heading h3::before{content:"";display:inline-block;width:32px;height:32px;border-radius:10px;background:#eaf2f8;box-shadow:inset 0 0 0 1px #d7e4ee}
#visi-misi .vm-mission-heading h3::after{content:"";height:2px;width:55px;margin-left:4px;background:linear-gradient(90deg,#7e9fb8,transparent)}
#visi-misi .vm-mission-card{position:relative;grid-template-columns:52px minmax(0,1fr);gap:17px;padding:22px 10px 22px 4px;border-bottom:1px solid #e4ebf1}
#visi-misi .vm-mission-card::after{content:"";position:absolute;left:25px;top:70px;bottom:-1px;width:1px;background:linear-gradient(#d6e3ec,transparent)}
#visi-misi .vm-mission-icon{position:relative;z-index:1;width:48px;height:48px;min-width:48px;color:#fff;background:linear-gradient(145deg,#214d70,#6e97b4);border:3px solid #fff;border-radius:15px 15px 15px 5px;box-shadow:0 5px 13px rgba(33,77,112,.18)}
#visi-misi .vm-mission-card:hover .vm-mission-icon{transform:translateY(-3px);box-shadow:0 9px 18px rgba(33,77,112,.22)}
@media(max-width:767px){#visi-misi .vm-values{gap:8px}#visi-misi .vm-value{min-height:40px;padding:9px 13px}#visi-misi .vm-mission-card{grid-template-columns:44px minmax(0,1fr);gap:13px}#visi-misi .vm-mission-icon{width:42px;height:42px;min-width:42px}#visi-misi .vm-mission-card::after{left:21px;top:62px}}


/* Desain baru visi-misi: editorial elegan dan lebih estetik */
#visi-misi{
 position:relative;isolation:isolate;overflow:hidden;
 padding-top:88px;padding-bottom:94px;
 background:
  radial-gradient(ellipse at 4% 8%,rgba(185,207,222,.24),transparent 30%),
  radial-gradient(ellipse at 96% 82%,rgba(222,210,190,.20),transparent 28%),
  linear-gradient(145deg,#fbfcfd 0%,#f4f7f9 52%,#fff 100%);
}
#visi-misi::before{
 content:"CIKAL";position:absolute;z-index:-1;right:-.04em;top:145px;
 color:rgba(38,76,105,.035);font-size:clamp(100px,19vw,250px);
 font-weight:900;letter-spacing:-.09em;line-height:1;
}
#visi-misi::after{
 content:"";position:absolute;z-index:-1;left:-105px;bottom:100px;
 width:240px;height:240px;border:1px solid rgba(92,128,153,.16);
 border-radius:50%;box-shadow:0 0 0 22px rgba(92,128,153,.035),0 0 0 46px rgba(92,128,153,.025);
}
#visi-misi .section-label{
 padding:0;background:transparent;border-radius:0;color:#315f83;
 font-size:11px;letter-spacing:3px;font-weight:800;
}
#visi-misi .section-label::before,#visi-misi .section-label::after{width:25px;background:#86a9c3}
#visi-misi .section-title{
 margin:15px 0 10px;color:#193b55;font-family:Georgia,"Times New Roman",serif;
 font-size:clamp(32px,4.5vw,48px);font-weight:500;letter-spacing:-1.2px;
}
#visi-misi .section-title::after{width:52px;height:2px;margin-top:17px;background:#6f96b3}
#visi-misi .section-subtitle{max-width:590px;color:#788794;font-size:14px;line-height:1.9}
#visi-misi .vm-vision{
 display:grid;grid-template-columns:minmax(115px, .32fr) minmax(0,1fr);
 gap:clamp(22px,5vw,65px);padding:42px 0 48px;margin:0 0 20px!important;
 border-top:1px solid #dce4e9;border-bottom:1px solid #dce4e9;
}
#visi-misi .vm-vision::before{
 grid-column:1;grid-row:1;align-self:start;margin:6px 0 0;padding:0;
 border:0;color:#315f83;font-size:11px;letter-spacing:3px;
}
#visi-misi .vm-vision-content{grid-column:2;grid-row:1}
#visi-misi .vm-vision h3{
 max-width:650px;margin:0 0 18px;padding:0;color:#1b405c;
 background:none;-webkit-text-fill-color:initial;
 font-family:Georgia,"Times New Roman",serif;
 font-size:clamp(31px,4vw,46px);font-weight:500;line-height:1.16;letter-spacing:-1px;
}
#visi-misi .vm-vision h3::after{display:none}
#visi-misi .vm-vision p{max-width:690px;color:#667986;font-size:15px;line-height:2}
#visi-misi .vm-vision p strong{color:#315f83}
#visi-misi .vm-values{
 display:grid;grid-template-columns:repeat(5,minmax(0,1fr));gap:0;
 margin-top:28px;border-top:1px solid #e1e7eb;border-bottom:1px solid #e1e7eb;
}
#visi-misi .vm-value{
 position:relative;display:flex;flex-direction:column;align-items:flex-start;justify-content:center;
 gap:10px;min-height:112px;padding:17px 14px;border:0;border-right:1px solid #e1e7eb;
 border-radius:0;background:transparent;box-shadow:none;color:#244760;
 font-size:13px;font-weight:700;transition:background .25s ease,color .25s ease;
}
#visi-misi .vm-value:last-child{border-right:0}
#visi-misi .vm-value i{font-size:19px;color:#6b91ad}
#visi-misi .vm-value::after{content:"";position:absolute;left:14px;right:14px;bottom:0;height:2px;background:#6b91ad;transform:scaleX(0);transform-origin:left;transition:transform .25s ease}
#visi-misi .vm-value:hover,#visi-misi .vm-value-button.active{color:#173b55;background:rgba(224,233,239,.38);box-shadow:none}
#visi-misi .vm-value:hover::after,#visi-misi .vm-value-button.active::after{transform:scaleX(1)}
#visi-misi .vm-value:hover i,#visi-misi .vm-value-button.active i{color:#315f83}
#visi-misi .vm-value-detail{
 max-width:760px;margin:18px 0 0;padding:15px 0;border:0;
 border-top:1px solid #e1e7eb;border-bottom:1px solid #e1e7eb;
}
#visi-misi .vm-value-detail-icon{color:#315f83;background:#edf4f9}
#visi-misi .vm-value-detail h4{color:#244760;font-family:Georgia,serif;font-size:19px;font-weight:600}
#visi-misi .vm-value-detail p{font-size:13px}
#visi-misi .vm-mission-heading{margin:64px 0 12px}
#visi-misi .vm-mission-heading h3{gap:13px;color:#193b55;font-size:11px;letter-spacing:3px}
#visi-misi .vm-mission-heading h3::before{width:28px;height:28px;border-radius:50%;background:#e9eef1;box-shadow:none}
#visi-misi .vm-mission-heading h3::after{width:90px;background:linear-gradient(90deg,#6f96b3,transparent)}
#visi-misi .vm-mission-heading + p{max-width:650px!important;color:#788794!important;font-size:14px;line-height:1.9}
#visi-misi .row.g-4:has(> .col-md-6 > .vm-mission-card){row-gap:0!important}
#visi-misi .row.g-4:has(> .col-md-6 > .vm-mission-card)>div{
 width:50%;max-width:50%;flex:0 0 50%;padding-left:22px;padding-right:22px;
}
#visi-misi .vm-mission-card{
 position:relative;grid-template-columns:42px minmax(0,1fr);gap:16px;
 min-height:145px;padding:25px 4px 24px;background:transparent;
 border:0;border-bottom:1px solid #e1e7eb;border-radius:0;box-shadow:none;
 transition:transform .25s ease,background .25s ease;
}
#visi-misi .vm-mission-card::after{display:none}
#visi-misi .vm-mission-card:hover{padding-left:10px;background:rgba(255,255,255,.55);transform:translateY(-3px);box-shadow:none}
#visi-misi .vm-mission-icon{
 width:38px;height:38px;min-width:38px;border:1px solid #dce7ef;
 border-radius:50%;background:#edf4f9;color:#315f83;box-shadow:none;font-size:16px;
}
#visi-misi .vm-mission-card:hover .vm-mission-icon{transform:rotate(-7deg);box-shadow:none}
#visi-misi .vm-mission-card h5{margin:1px 0 8px;color:#244760;font-family:Georgia,"Times New Roman",serif;font-size:17px;font-weight:600;line-height:1.45}
#visi-misi .vm-mission-card p{color:#788794;font-size:13px;line-height:1.85}
@media(max-width:767px){
 #visi-misi{padding-top:65px;padding-bottom:65px}
 #visi-misi .vm-vision{grid-template-columns:1fr;gap:14px;padding:28px 0 32px}
 #visi-misi .vm-vision::before{grid-column:1;grid-row:1}
 #visi-misi .vm-vision-content{grid-column:1;grid-row:2}
 #visi-misi .vm-values{grid-template-columns:repeat(2,minmax(0,1fr))}
 #visi-misi .vm-value{min-height:86px;padding:13px 12px;border-bottom:1px solid #e1e7eb}
 #visi-misi .vm-value:nth-child(2n){border-right:0}
 #visi-misi .vm-value:last-child{grid-column:1/-1;border-bottom:0}
 #visi-misi .row.g-4:has(> .col-md-6 > .vm-mission-card)>div{width:100%;max-width:100%;flex:0 0 100%;padding-left:12px;padding-right:12px}
 #visi-misi .vm-mission-card{min-height:0;padding:20px 3px;grid-template-columns:40px minmax(0,1fr);gap:13px}
}
@media(prefers-reduced-motion:reduce){
 #visi-misi .vm-value,#visi-misi .vm-value::after,#visi-misi .vm-mission-card{transition:none}
}


/* BERANDA MODERN - penyesuaian mengikuti referensi */
.navbar{position:absolute;top:0;left:4.4%;width:91.2%;margin:0 auto;padding:12px 24px;background:linear-gradient(105deg,#102d63 0%,#173d79 55%,#123466 100%);border-radius:0 0 28px 28px;box-shadow:0 10px 28px rgba(5,28,69,.22)}
.navbar>.container{max-width:100%;padding-left:12px;padding-right:12px}
.navbar-brand{margin-left:0}
.navbar .nav-link{font-size:13px;font-weight:600;padding:10px 13px!important;border-radius:24px;white-space:nowrap}
.navbar .nav-link:hover,.navbar .nav-link:focus{color:#173b63!important;background:rgba(255,255,255,.18)}
.navbar .nav-item:first-child .nav-link{background:#a9d9ff;color:#12345e!important;padding-left:18px!important;padding-right:18px!important}
.navbar .btn-primary{background:#2674e8;border:0;border-radius:25px;padding:9px 22px!important;font-weight:700}
.hero{min-height:535px;padding-top:55px;background:
linear-gradient(90deg,rgba(7,31,74,.66) 0%,rgba(8,39,83,.42) 38%,rgba(8,39,83,.06) 78%,rgba(8,39,83,.01) 100%),
linear-gradient(0deg,rgba(8,37,79,.12),rgba(8,37,79,.01)),
url("guru.jpeg") center 43%/cover no-repeat}
.hero-content{padding:105px 0 78px}
.hero-school-badge{display:inline-flex;align-items:center;gap:8px;padding:7px 13px;margin-bottom:12px;border:1px solid rgba(255,255,255,.35);border-radius:22px;background:rgba(10,43,91,.55);font-size:12px;font-weight:700}
.hero-school-badge i{color:#ffd34f}
.hero h1{max-width:610px;font-size:clamp(27px,3.1vw,39px);line-height:1.16;letter-spacing:-.6px}
.hero-title-animate .hero-word:nth-of-type(3){color:#ffc64a;-webkit-text-fill-color:#ffc64a}
.hero-tagline{font-size:15px;font-style:italic;font-weight:500;line-height:1.65;color:#f0f5ff!important;margin-top:14px!important;margin-bottom:18px!important}
.btn-utama{background:#2674e8;border-radius:18px;padding:12px 22px}
.btn-outline-light-custom{border-radius:18px;padding:11px 21px;font-weight:600}
.school-stats-section{margin-top:-34px;padding:0 0 16px}
.school-stats-title{display:none}
.school-stats-strip{display:grid;grid-template-columns:repeat(6,minmax(0,1fr));align-items:center;background:#fff;border:1px solid #e8eff8;border-radius:20px;box-shadow:0 12px 32px rgba(17,55,104,.12);padding:15px 12px}
.school-stat-item{min-width:0;display:flex;align-items:center;justify-content:center;gap:13px;padding:4px 12px;border-right:1px solid #dce5f0}
.school-stat-item:last-child{border-right:0}
.school-stat-item>i{font-size:32px;color:#2876d8;flex-shrink:0}
.school-stat-item div{display:flex;flex-direction:column;min-width:0}
.school-stat-item strong{font-size:20px;line-height:1.2;color:#173b63;font-weight:800}
.school-stat-item span{font-size:11px;line-height:1.4;color:#425873}
.quick-menu-section{padding:12px 0 28px;background:linear-gradient(180deg,#fff 0%,#f8fbff 100%)}
.quick-menu-heading{display:flex;align-items:center;justify-content:center;gap:14px;color:#173b63}
.quick-menu-heading span{width:65px;height:2px;background:linear-gradient(90deg,transparent,#2876d8)}
.quick-menu-heading span:last-child{background:linear-gradient(90deg,#2876d8,transparent)}
.quick-menu-heading h2{font-size:24px;font-weight:800;margin:0}
.quick-menu-subtitle{text-align:center;color:#60738b;font-size:12px;margin:4px 0 18px}
.quick-menu-grid{display:grid;grid-template-columns:repeat(6,minmax(0,1fr));gap:16px;max-width:1120px;margin:0 auto}
.quick-menu-card{min-height:100px;display:flex;flex-direction:column;align-items:center;justify-content:center;gap:7px;text-align:center;text-decoration:none;color:#173b63;background:linear-gradient(145deg,#f4f8ff,#eaf1fc);border:1px solid #e2eaf6;border-radius:17px;box-shadow:0 5px 15px rgba(23,59,99,.05);transition:transform .25s ease,box-shadow .25s ease,background .25s ease}
.quick-menu-card:hover{transform:translateY(-5px);background:#fff;box-shadow:0 12px 24px rgba(23,59,99,.13);color:#1769d2}
.quick-menu-icon{height:43px;display:flex;align-items:center;justify-content:center;color:#2876d8;font-size:34px}
.quick-menu-card strong{font-size:13px;font-weight:800}
.profil-modern{padding-top:16px;padding-bottom:70px;background:#f8fbff}
.profil-modern .profil-main-image{border-radius:22px}
@media(max-width:991px){
.navbar{position:absolute;left:3%;width:94%;padding:10px 16px;border-radius:0 0 22px 22px}
.navbar-collapse{background:#14366b;padding:12px 15px;margin-top:10px;border-radius:15px}
.navbar .nav-link{padding:9px 12px!important}
.hero{min-height:560px;padding-top:70px;background-position:58% center}
.hero-content{padding:100px 0 70px}
.quick-menu-grid{grid-template-columns:repeat(3,minmax(0,1fr))}
.school-stat-item{gap:8px;padding:5px}
.school-stat-item>i{font-size:26px}
.school-stat-item strong{font-size:17px}
}
@media(max-width:575px){
.navbar{left:2%;width:96%;padding:8px 10px}
.hero{min-height:590px;background-position:60% center}
.hero-content{padding:105px 0 75px}
.hero h1{font-size:29px;max-width:100%}
.hero-tagline{font-size:13px}
.school-stats-section{margin-top:-24px;padding-left:12px;padding-right:12px}
.school-stats-strip{grid-template-columns:repeat(2,minmax(0,1fr));padding:10px 5px}
.school-stat-item{justify-content:flex-start;border-right:0;border-bottom:1px solid #e5edf6;padding:9px 8px}
.school-stat-item:nth-child(odd){border-right:1px solid #e5edf6}
.school-stat-item:last-child{border-bottom:1px solid #e5edf6}
.school-stat-item>i{font-size:23px}
.school-stat-item strong{font-size:16px}
.school-stat-item span{font-size:10px}
.quick-menu-section{padding:15px 0 22px}
.quick-menu-grid{grid-template-columns:repeat(2,minmax(0,1fr));gap:10px}
.quick-menu-card{min-height:92px}
.quick-menu-heading h2{font-size:21px}
.quick-menu-heading span{width:35px}
}


/* DESAIN SAMBUTAN KEPALA SEKOLAH - elegan dan hangat */
.sambutan-section{position:relative;overflow:hidden;padding:88px 0;background:linear-gradient(135deg,#f5f8fc 0%,#ffffff 52%,#edf3f8 100%)}
.sambutan-section:before{content:"";position:absolute;width:360px;height:360px;left:-190px;top:80px;border:1px solid rgba(39,105,164,.13);border-radius:50%;box-shadow:0 0 0 35px rgba(39,105,164,.035),0 0 0 70px rgba(39,105,164,.025);pointer-events:none}
.sambutan-section>.container{position:relative;z-index:1}
.sambutan-section .section-label{display:inline-flex;align-items:center;gap:8px;padding:7px 15px;border-radius:30px;background:#e7f0f8;color:#28577f;letter-spacing:1.5px}
.sambutan-section .section-title{font-size:clamp(27px,3vw,36px);color:#173b63;letter-spacing:-.7px;margin-top:12px}
.sambutan-section .section-subtitle{color:#718096;margin-bottom:34px}
.sambutan-card{grid-template-columns:minmax(240px,310px) minmax(0,1fr);gap:38px;align-items:center;padding:34px 38px;background:rgba(255,255,255,.94);border:1px solid #e4ebf3;border-radius:26px;box-shadow:0 20px 55px rgba(25,59,91,.10);position:relative;overflow:hidden}
.sambutan-card:after{content:"";position:absolute;right:-75px;top:-90px;width:220px;height:220px;border-radius:50%;background:linear-gradient(135deg,rgba(84,143,190,.10),rgba(84,143,190,0));pointer-events:none}
.sambutan-photo-column{position:relative;z-index:1;padding:10px}
.sambutan-photo{height:370px;object-position:center 16%;border:6px solid #fff;border-radius:20px;box-shadow:0 15px 35px rgba(18,54,87,.18)}
.sambutan-photo-caption{margin-top:17px;padding:14px 10px 4px;border-top:2px solid #dce8f2;color:#728196}
.sambutan-photo-caption strong{font-size:17px;color:#173b63;line-height:1.5}
.sambutan-photo-caption span:last-child{color:#52718d!important;font-size:13px!important}
.sambutan-content{position:relative;z-index:1;padding:8px 4px}
.sambutan-mark{width:56px;height:56px;margin-bottom:18px;border-radius:18px;background:linear-gradient(135deg,#e7f1fa,#f2f7fb);color:#3977a8;font-size:36px}
.sambutan-body{font-size:15px;line-height:2;color:#53677c}
.sambutan-body p{text-align:left;margin-bottom:18px}
.sambutan-body .sambutan-greeting{margin-top:22px;padding-top:17px;border-top:1px solid #e5edf4;color:#24557e;font-weight:750}
@media(max-width:767px){
.sambutan-section{padding:65px 0}
.sambutan-card{grid-template-columns:1fr;gap:22px;padding:22px 18px;border-radius:20px}
.sambutan-photo-column{max-width:300px;width:100%;margin:0 auto}
.sambutan-photo{height:340px}
.sambutan-content{padding:0 3px}
.sambutan-body{font-size:14px;line-height:1.85}
.sambutan-section .section-subtitle{margin-bottom:25px}
}


/* SAMBUTAN KEPALA SEKOLAH - desain editorial inspirasi biru */
.sambutan-section{position:relative;overflow:hidden;padding:82px 0 92px;background:radial-gradient(ellipse at 12% 8%,rgba(112,176,226,.22),transparent 34%),linear-gradient(135deg,#edf5ff 0%,#fff 54%,#eaf3fb 100%)}
.sambutan-section:before{content:"";position:absolute;inset:0;background:radial-gradient(circle at 95% 40%,rgba(111,163,204,.13),transparent 30%);pointer-events:none}
.sambutan-section>.container{position:relative;z-index:1}
.sambutan-section .section-label{display:inline-flex;padding:9px 25px;border-radius:28px;background:#2469bd;color:white;font-size:17px;font-weight:800}
.sambutan-section .section-title{font-size:clamp(32px,4vw,46px);font-weight:850;color:#12396d;margin:13px 0 10px}
.sambutan-section .section-title:after{content:"";display:block;width:190px;height:5px;margin:13px auto 0;border-radius:10px;background:#f3bd38}
.sambutan-section .section-subtitle{color:#526d8a;font-size:15px;margin-bottom:32px}
.sambutan-card{position:relative;display:grid;grid-template-columns:minmax(250px,390px) minmax(0,1fr);gap:35px;align-items:center;padding:32px;background:rgba(255,255,255,.70);border:1px solid rgba(206,224,242,.9);border-radius:28px;box-shadow:0 20px 55px rgba(24,67,112,.10);overflow:hidden}
.sambutan-card:after{content:"";position:absolute;right:-70px;top:0;width:340px;height:100%;background:linear-gradient(90deg,transparent,rgba(112,168,211,.09));pointer-events:none}
.sambutan-photo-column{position:relative;z-index:1;text-align:center;padding:0 0 20px}
.sambutan-photo{height:440px;object-fit:cover;object-position:center 15%;border:8px solid #fff;border-radius:32px 32px 24px 24px;box-shadow:0 15px 35px rgba(16,55,98,.20)}
.sambutan-photo-caption{position:relative;margin:-28px -12px 0;padding:20px 17px 18px;border:0;border-radius:28px;background:linear-gradient(115deg,#123a78,#0757ad);color:#fff;box-shadow:0 13px 28px rgba(12,52,108,.22);text-align:left}
.sambutan-photo-caption span{color:#e4efff}
.sambutan-photo-caption strong{display:block;color:#fff;font-size:18px;line-height:1.45}
.sambutan-photo-caption span:last-child{color:#e4efff!important;font-size:14px!important}
.sambutan-content{position:relative;z-index:1;padding:5px 10px}
.sambutan-mark{display:none}
.sambutan-body{color:#173b68;font-size:16px;line-height:1.8}
.sambutan-body p{text-align:left;margin-bottom:18px}
.sambutan-body .sambutan-opening{font-family:Georgia,serif;font-style:italic;font-weight:700;font-size:29px;color:#12396d;margin-bottom:22px}
.sambutan-body .sambutan-greeting{padding-top:15px;border-top:1px solid #d9e6f3;color:#174b83;font-weight:750}
.sambutan-thanks{display:flex;align-items:center;gap:20px;margin-top:28px;padding:18px 25px;border-radius:28px;background:linear-gradient(100deg,#d9eaff,#c5e0ff);color:#12396d}
.sambutan-thanks>i{font-size:45px}
.sambutan-thanks div{display:flex;flex-direction:column}
.sambutan-thanks strong{font-family:Georgia,serif;font-style:italic;font-size:31px;line-height:1.2}
.sambutan-thanks span{font-size:14px;font-weight:700;margin-top:3px}
@media(max-width:767px){
.sambutan-section{padding:62px 0}
.sambutan-card{grid-template-columns:1fr;gap:24px;padding:18px;border-radius:22px}
.sambutan-photo-column{max-width:330px;width:100%;margin:0 auto}
.sambutan-photo{height:370px;border-radius:25px}
.sambutan-photo-caption{margin:-25px -5px 0;padding:17px 14px}
.sambutan-photo-caption strong{font-size:16px}
.sambutan-content{padding:5px 3px}
.sambutan-body{font-size:14px;line-height:1.8}
.sambutan-body .sambutan-opening{font-size:24px}
.sambutan-thanks{padding:15px 18px}
.sambutan-thanks strong{font-size:26px}
}


/* FASILITAS SEKOLAH - kartu foto modern */
#fasilitas{position:relative;overflow:hidden;padding:86px 0 94px;background:radial-gradient(ellipse at 8% 12%,rgba(120,174,215,.18),transparent 32%),linear-gradient(135deg,#edf5fc 0%,#fff 52%,#eef4fa 100%)}
#fasilitas:before{content:"";position:absolute;right:-130px;top:90px;width:330px;height:330px;border:1px solid rgba(47,104,153,.13);border-radius:50%;box-shadow:0 0 0 35px rgba(47,104,153,.035),0 0 0 70px rgba(47,104,153,.025);pointer-events:none}
#fasilitas>.container{position:relative;z-index:1}
#fasilitas .section-label{display:inline-flex;padding:8px 20px;border-radius:25px;background:#e0edf8;color:#285b85;font-weight:800;letter-spacing:.7px}
#fasilitas .section-title{font-size:clamp(29px,3.5vw,40px);font-weight:850;color:#173b63;margin:14px 0 10px}
#fasilitas .section-subtitle{max-width:600px;margin:0 auto 34px;color:#687d92;font-size:15px;line-height:1.7}
#fasilitas .row.g-4{row-gap:26px!important}
#fasilitas .ekskul-card{height:100%;display:flex;flex-direction:column;background:#fff;border-radius:22px!important;overflow:hidden;box-shadow:0 12px 32px rgba(22,58,94,.09);border:1px solid #e2ebf3!important;transition:transform .3s ease,box-shadow .3s ease}
#fasilitas .ekskul-card:hover{transform:translateY(-7px);box-shadow:0 20px 40px rgba(22,58,94,.16)}
#fasilitas .ekskul-cover{height:235px;position:relative;overflow:hidden;background:linear-gradient(135deg,#dceaf6,#b9d0e5)}
#fasilitas .ekskul-cover img{width:100%;height:100%;object-fit:cover;transition:transform .55s ease}
#fasilitas .ekskul-card:hover .ekskul-cover img{transform:scale(1.07)}
#fasilitas .ekskul-cover-shade{background:linear-gradient(180deg,rgba(9,33,59,.02) 15%,rgba(9,33,59,.72) 100%)}
#fasilitas .ekskul-photo-count{top:15px;right:15px;left:auto;padding:7px 12px;border-radius:20px;background:rgba(255,255,255,.94);color:#24557e;font-size:11px;font-weight:800;box-shadow:0 4px 12px rgba(0,0,0,.08)}
#fasilitas .ekskul-cover-title{left:20px;right:18px;bottom:18px}
#fasilitas .ekskul-kicker{font-size:10px;letter-spacing:1.7px;color:#d7eaff;font-weight:800}
#fasilitas .ekskul-cover-title h3{font-size:23px;line-height:1.2;color:#fff;font-weight:850;margin:5px 0 0;text-shadow:0 2px 8px rgba(0,0,0,.25)}
#fasilitas .ekskul-card-body{flex:1;padding:18px 20px 20px;background:#fff}
#fasilitas .ekskul-card-body p{font-size:13px;line-height:1.7;color:#687b8e;margin-bottom:15px}
#fasilitas .ekskul-open-link{display:inline-flex;align-items:center;gap:8px;color:#2469ad;font-size:13px;font-weight:800}
#fasilitas .ekskul-open-link i{font-size:17px}
#fasilitas .ekskul-cover-placeholder{height:100%;display:flex;align-items:center;justify-content:center;color:#5b8db8;font-size:65px;background:linear-gradient(135deg,#e8f2fa,#cbddec)}
#fasilitas .modal-content{border:0;border-radius:20px;overflow:hidden}
#fasilitas .modal-header{background:#173b63;color:#fff}
#fasilitas .modal-title{font-weight:800}
@media(max-width:767px){
#fasilitas{padding:64px 0}
#fasilitas .ekskul-cover{height:210px}
#fasilitas .ekskul-cover-title h3{font-size:20px}
#fasilitas .section-subtitle{font-size:13px;padding:0 10px}
}




/* UKURAN FOTO PROFIL SEKOLAH DIPERKECIL */
.profil-modern .profil-main-image{height:450px;max-height:450px;object-fit:cover}
@media(max-width:991px){.profil-modern .profil-main-image{height:380px;max-height:380px}}
@media(max-width:575px){.profil-modern .profil-main-image{height:270px;max-height:270px}}

/* PENYESUAIAN UKURAN FOTO SELURUH BAGIAN SAMBUTAN HINGGA PRESTASI */
.sambutan-photo{height:360px}
#fasilitas .ekskul-cover,#ekstrakurikuler .ekskul-cover{height:185px}
#fasilitas .ekskul-card-body img,#ekstrakurikuler .ekskul-card-body img{max-height:165px;object-fit:cover}
#fasilitas .modal-body img,#ekstrakurikuler .modal-body img{height:165px!important;object-fit:cover}
#akademik .program-pendidikan-photo{height:145px;max-height:145px;object-fit:cover}
#galeri .gallery-image{height:155px}
#prestasi .news-card img{width:100%;height:170px;object-fit:cover}
@media(max-width:767px){
 .sambutan-photo{height:300px}
 #fasilitas .ekskul-cover,#ekstrakurikuler .ekskul-cover{height:165px}
 #fasilitas .modal-body img,#ekstrakurikuler .modal-body img{height:145px!important}
 #akademik .program-pendidikan-photo{height:125px;max-height:125px}
 #galeri .gallery-image{height:140px}
 #prestasi .news-card img{height:150px}
}

/* KONSISTENSI DESAIN SELURUH BAGIAN BERANDA SAMPAI PRESTASI */
#visi-misi,#akademik,#ekstrakurikuler,#guru,#galeri,#prestasi{position:relative;overflow:hidden;padding:82px 0 88px}
#visi-misi,#guru,#prestasi{background:linear-gradient(135deg,#f3f7fb 0%,#fff 55%,#edf4fa 100%)}
#akademik,#ekstrakurikuler,#galeri{background:radial-gradient(ellipse at 8% 10%,rgba(120,174,215,.13),transparent 32%),linear-gradient(135deg,#fff 0%,#f1f6fb 100%)}
#visi-misi .container,#akademik .container,#ekstrakurikuler .container,#guru .container,#galeri .container,#prestasi .container{position:relative;z-index:1}
#visi-misi .section-label,#akademik .section-label,#ekstrakurikuler .section-label,#guru .section-label,#galeri .section-label,#prestasi .section-label{display:inline-flex;align-items:center;padding:8px 19px;border-radius:24px;background:#e4eef7;color:#285b85;font-size:12px;font-weight:800;letter-spacing:1px}
#visi-misi .section-title,#akademik .section-title,#ekstrakurikuler .section-title,#guru .section-title,#galeri .section-title,#prestasi .section-title{font-size:clamp(28px,3.4vw,39px);font-weight:850;letter-spacing:-.6px;color:#173b63;margin:14px 0 10px}
#visi-misi .section-subtitle,#akademik .section-subtitle,#ekstrakurikuler .section-subtitle,#guru .section-subtitle,#galeri .section-subtitle,#prestasi .section-subtitle{max-width:650px;margin:0 auto;color:#687d92;font-size:14px;line-height:1.8}
#akademik .info-card,#galeri .info-card,#prestasi .news-card{height:100%;overflow:hidden;border:1px solid #e2eaf2!important;border-radius:22px!important;background:#fff;box-shadow:0 10px 30px rgba(22,58,94,.07)!important;transition:transform .28s ease,box-shadow .28s ease}
#akademik .info-card:hover,#galeri .info-card:hover,#prestasi .news-card:hover{transform:translateY(-6px);box-shadow:0 18px 38px rgba(22,58,94,.13)!important}
#akademik .info-card{padding:27px 24px;border-top:3px solid #7da9ce!important}
#akademik .info-card h5,#galeri .info-card h5,#prestasi .news-card h5{color:#173b63;font-weight:800}
#akademik .info-card p,#galeri .info-card p,#prestasi .news-card p{color:#687b8e;line-height:1.75;font-size:13px}
#akademik .feature-icon{width:62px;height:62px;display:flex;align-items:center;justify-content:center;border-radius:19px;background:linear-gradient(135deg,#e2effa,#f2f7fc);color:#3476ad;font-size:29px;margin-bottom:18px}
#akademik .program-pendidikan-gallery{margin:-27px -24px 20px}
#akademik .program-pendidikan-photo{border-radius:0!important}
#ekstrakurikuler .ekskul-card{border-radius:22px!important;box-shadow:0 10px 30px rgba(22,58,94,.08);border:1px solid #e2eaf2!important}
#ekstrakurikuler .ekskul-card:hover{transform:translateY(-6px);box-shadow:0 18px 38px rgba(22,58,94,.14)}
#guru .guru-item{padding:14px 14px 20px;border:1px solid #e2eaf2;border-radius:21px;background:#fff;box-shadow:0 9px 25px rgba(22,58,94,.07);transition:transform .25s ease,box-shadow .25s ease}
#guru .guru-item:hover{transform:translateY(-6px);box-shadow:0 17px 32px rgba(22,58,94,.13)}
#guru .guru-item img,#guru .guru-foto-placeholder{border-radius:16px}
#guru .guru-item h5{color:#173b63;font-size:15px;font-weight:800;margin-top:15px}
#guru .jabatan-guru{color:#6c8298;font-size:12px}
#guru .guru-arrow{background:#245f91;color:#fff;border:0;box-shadow:0 6px 16px rgba(36,95,145,.2)}
#galeri .gallery-image{width:100%;height:165px;object-fit:cover;border-radius:15px;transition:transform .4s ease}
#galeri .info-card:hover .gallery-image{transform:scale(1.025)}
#galeri .info-card{padding:14px!important}
#prestasi .news-card img{height:220px;object-fit:cover;transition:transform .45s ease}
#prestasi .news-card:hover img{transform:scale(1.035)}
#prestasi .news-card .card-body{padding:21px}
#prestasi .news-card small{display:inline-block;padding:5px 10px;border-radius:15px;background:#eaf2f9;color:#38698f!important;font-weight:700}
#prestasi .news-card h5{font-size:17px;line-height:1.45}
#prestasi .news-card p{font-size:13px;line-height:1.75}
#visi-misi .vm-vision{border-color:#dce7f0}
@media(max-width:767px){
#visi-misi,#akademik,#ekstrakurikuler,#guru,#galeri,#prestasi{padding:62px 0}
#visi-misi .section-title,#akademik .section-title,#ekstrakurikuler .section-title,#guru .section-title,#galeri .section-title,#prestasi .section-title{font-size:27px}
#galeri .gallery-image{height:150px}
#prestasi .news-card img{height:205px}
}




/* KURANGI PUTIH PADA FOTO HERO AGAR FOTO GURU JELAS */
.hero{
    background-image:
      linear-gradient(90deg,
        rgba(17,42,76,.42) 0%,
        rgba(17,42,76,.30) 27%,
        rgba(17,42,76,.14) 48%,
        rgba(17,42,76,0) 70%),
      url("guru.jpeg")!important;
}
@media(max-width:575px){
    .hero:before{
        background:linear-gradient(90deg,
          rgba(17,42,76,.38) 0%,
          rgba(17,42,76,.24) 55%,
          rgba(17,42,76,.08) 100%)!important;
    }
}

/* FOTO HERO DITAMPILKAN UTUH */
.hero{
    min-height:500px!important;
    background-size:auto,100% 100%!important;
    background-position:center,center center!important;
    background-repeat:no-repeat!important;
}
@media(max-width:991px){
    .hero{min-height:520px!important;background-size:auto,100% 100%!important;background-position:center,center center!important}
}
@media(max-width:575px){
    .hero{min-height:540px!important;background-size:auto,100% 100%!important;background-position:center,center center!important}
}

/* BERANDA - PENYESUAIAN SESUAI REFERENSI GAMBAR */
.school-topbar{background:linear-gradient(100deg,#0d3268,#174d91);color:#fff;font-size:13px;padding:10px 0}
.school-topbar .container{display:flex;align-items:center;gap:32px}
.school-topbar span{display:inline-flex;align-items:center;gap:9px}
.school-topbar i{font-size:16px}
.navbar{position:relative!important;top:auto!important;left:auto!important;width:100%!important;margin:0!important;padding:12px 0!important;border-radius:0!important;background:#fff!important;box-shadow:0 5px 20px rgba(19,54,95,.09)!important}
.navbar-brand{color:#12345e!important;gap:13px}
.logo-sekolah{width:68px;height:68px;border:0;padding:0;background:transparent}
.brand-text strong{font-size:21px;color:#12345e;letter-spacing:-.4px}
.brand-text small{font-size:14px;color:#435c78}
.navbar .nav-link{color:#142c4d!important;font-size:14px;font-weight:700;padding:11px 13px!important}
.navbar .nav-link:hover,.navbar .nav-link:focus{color:#176bd1!important;background:#edf5ff}
.navbar .nav-item:first-child .nav-link{background:linear-gradient(120deg,#176bd1,#0751ae);color:#fff!important;border-radius:28px;padding-left:20px!important;padding-right:20px!important}
.navbar .btn-primary{background:#edf4ff!important;color:#173b63!important;border:1px solid #d8e7fa!important;border-radius:50%;width:42px;height:42px;padding:8px!important}
.hero{min-height:455px!important;padding:0!important;align-items:center;background:
linear-gradient(90deg,rgba(237,246,255,.88) 0%,rgba(237,246,255,.74) 23%,rgba(237,246,255,.24) 39%,rgba(237,246,255,0) 56%),
url("guru.jpeg") center 43%/cover no-repeat!important;color:#12345e!important}
.hero-content{padding:58px 0 75px!important;max-width:670px}
.hero-school-badge{display:none!important}
.hero h1{max-width:650px!important;color:#12345e!important;font-size:clamp(30px,3.2vw,46px)!important;line-height:1.18!important;font-weight:900!important;letter-spacing:-1px}
.hero-title-animate,.hero-title-animate .hero-word{-webkit-text-fill-color:#12345e!important;color:#12345e!important}
.hero-title-animate .hero-word:nth-of-type(n+3){-webkit-text-fill-color:#176bd1!important;color:#176bd1!important}
.hero-tagline{max-width:480px!important;color:#173b63!important;font-size:17px!important;font-weight:700!important;line-height:1.45!important;margin-top:18px!important;font-style:italic}
.school-stats-section{margin-top:-42px!important;position:relative;z-index:5;padding-bottom:12px!important}
.school-stats-strip{background:rgba(255,255,255,.98)!important;border:1px solid #e3edf9!important;border-radius:24px!important;box-shadow:0 12px 32px rgba(20,59,104,.13)!important;padding:16px 12px!important}
.school-stat-item>i{color:#176bd1!important}
.school-stat-item:nth-child(2)>i{color:#efa51c!important}
.school-stat-item strong{color:#173b63!important}
.quick-menu-section{padding:15px 0 62px!important;background:
radial-gradient(ellipse at 8% 95%,rgba(91,158,228,.16),transparent 30%),
radial-gradient(ellipse at 95% 5%,rgba(91,158,228,.12),transparent 28%),
linear-gradient(180deg,#f8fbff,#eaf3ff)!important}
.quick-menu-heading{gap:18px!important;color:#12345e!important}
.quick-menu-heading span{width:100px!important;height:2px!important;background:linear-gradient(90deg,transparent,#2876d8)!important}
.quick-menu-heading span:last-child{background:linear-gradient(90deg,#2876d8,transparent)!important}
.quick-menu-heading h2{font-size:32px!important;font-weight:900!important}
.quick-menu-subtitle{font-size:15px!important;color:#405b7b!important;margin:5px 0 25px!important}
.quick-menu-grid{grid-template-columns:repeat(6,minmax(0,1fr))!important;gap:13px!important;max-width:100%!important;align-items:stretch}
.quick-menu-card{min-height:175px!important;padding:14px 12px!important;justify-content:center!important;gap:8px!important;border-radius:22px!important;background:rgba(255,255,255,.94)!important;border:1px solid #e2ecfa!important;box-shadow:0 8px 22px rgba(28,75,132,.10)!important}
.quick-menu-card:hover{transform:translateY(-7px)!important;box-shadow:0 15px 28px rgba(28,75,132,.16)!important}
.quick-menu-icon{width:58px;height:58px!important;border-radius:50%;background:#eaf2ff;color:#176bd1!important;font-size:32px!important}
.quick-menu-icon.icon-gold{background:#fff4e3;color:#efa51c!important}
.quick-menu-icon.icon-teal{background:#e5f8fb;color:#12a7ba!important}
.quick-menu-card strong{font-size:15px!important;color:#142f56!important;line-height:1.25}
.quick-menu-card small{font-size:12px;color:#506782;line-height:1.45}
.quick-menu-more{align-self:center;justify-self:center;display:inline-flex;align-items:center;gap:10px;padding:13px 22px;border-radius:28px;background:linear-gradient(120deg,#176bd1,#0c4c9d);color:#fff;text-decoration:none;font-size:13px;font-weight:800;white-space:nowrap;box-shadow:0 8px 20px rgba(20,78,151,.18);transition:.25s}
.quick-menu-more:hover{color:#fff;transform:translateY(-3px);box-shadow:0 12px 24px rgba(20,78,151,.25)}
@media(max-width:1100px){.quick-menu-grid{grid-template-columns:repeat(3,minmax(0,1fr))!important}.quick-menu-more{min-height:100px}}
@media(max-width:991px){
 .school-topbar .container{gap:16px;flex-wrap:wrap}
 .navbar{padding:10px 0!important}
 .navbar-collapse{background:#fff!important;border:1px solid #e5edf7;box-shadow:0 10px 25px rgba(15,45,85,.08);padding:12px 15px;margin-top:10px;border-radius:15px}
 .hero{min-height:490px!important;background-position:60% center!important}
 .hero-content{padding:65px 0 75px!important}
 .quick-menu-grid{grid-template-columns:repeat(3,minmax(0,1fr))!important}
}
@media(max-width:575px){
 .school-topbar{font-size:10px;padding:8px 0}
 .school-topbar .container{gap:6px;flex-direction:column;align-items:flex-start}
 .logo-sekolah{width:48px;height:48px}
 .brand-text strong{font-size:15px}
 .brand-text small{font-size:11px}
 .hero{min-height:520px!important;background-position:65% center!important}
 .hero:before{content:"";position:absolute;inset:0;background:linear-gradient(90deg,rgba(237,246,255,.82) 0%,rgba(237,246,255,.56) 48%,rgba(237,246,255,.08) 100%)}
 .hero-content{position:relative;padding:58px 0 78px!important}
 .hero h1{font-size:29px!important;max-width:100%!important}
 .hero-tagline{font-size:14px!important}
 .school-stats-section{margin-top:-28px!important;padding-left:12px;padding-right:12px}
 .school-stats-strip{grid-template-columns:repeat(2,minmax(0,1fr))!important;padding:10px 6px!important}
 .school-stat-item{justify-content:flex-start;border-right:0;border-bottom:1px solid #e5edf6;padding:9px 8px}
 .school-stat-item:nth-child(odd){border-right:1px solid #e5edf6}
 .school-stat-item:last-child{border-bottom:0}
 .school-stat-item>i{font-size:22px}
 .school-stat-item strong{font-size:15px}
 .school-stat-item span{font-size:10px}
 .quick-menu-section{padding:24px 0 42px!important}
 .quick-menu-heading h2{font-size:24px!important}
 .quick-menu-heading span{width:34px!important}
 .quick-menu-subtitle{font-size:12px!important}
 .quick-menu-grid{grid-template-columns:repeat(2,minmax(0,1fr))!important;gap:10px!important}
 .quick-menu-card{min-height:155px!important;padding:12px 8px!important}
 .quick-menu-card strong{font-size:13px!important}
 .quick-menu-card small{font-size:11px}
 .quick-menu-more{grid-column:1/-1;min-height:auto;padding:12px 22px}
}


/* DESAIN BARU FASILITAS SEKOLAH */
#fasilitas{
 position:relative;overflow:hidden;padding:82px 0 96px!important;
 background:
  radial-gradient(circle at 8% 8%,rgba(91,157,224,.18),transparent 28%),
  radial-gradient(circle at 92% 12%,rgba(117,183,235,.15),transparent 30%),
  linear-gradient(145deg,#f5faff 0%,#eaf4ff 52%,#f9fcff 100%)!important;
}
#fasilitas:after{
 content:"";position:absolute;left:-90px;bottom:-190px;width:420px;height:270px;
 border-radius:50%;background:linear-gradient(145deg,rgba(35,105,183,.10),rgba(35,105,183,0));
 pointer-events:none;
}
#fasilitas>.container{position:relative;z-index:1}
#fasilitas .text-center.mb-5{margin-bottom:42px!important}
#fasilitas .section-label{
 display:inline-flex;align-items:center;gap:8px;padding:9px 22px!important;
 border:1px solid #d4e6fa;background:#e3f0ff!important;color:#245c91!important;
 border-radius:30px;font-size:11px;letter-spacing:1.2px;font-weight:850;
}
#fasilitas .section-label:before{content:"\f1ad";font-family:"bootstrap-icons";font-size:14px}
#fasilitas .section-title{
 color:#143b68!important;font-size:clamp(30px,4vw,43px)!important;
 font-weight:900!important;letter-spacing:-1px;margin:16px 0 10px!important;
}
#fasilitas .section-subtitle{max-width:650px;margin:0 auto!important;color:#60758c!important;font-size:15px!important}
#fasilitas .row.g-4{justify-content:center;row-gap:26px!important}
#fasilitas .row.g-4>[class*="col-"]{display:flex}
#fasilitas .ekskul-card{
 width:100%;height:100%;display:flex;flex-direction:column;overflow:hidden;
 border:1px solid #dce9f7!important;border-radius:23px!important;
 background:#fff!important;box-shadow:0 10px 28px rgba(24,67,112,.10)!important;
 transition:transform .3s ease,box-shadow .3s ease;
}
#fasilitas .ekskul-card:hover{transform:translateY(-7px);box-shadow:0 18px 36px rgba(24,67,112,.17)!important}
#fasilitas .ekskul-cover{height:205px!important;flex-shrink:0;background:#dceafa}
#fasilitas .ekskul-cover img{width:100%;height:100%;object-fit:cover;transition:transform .6s ease}
#fasilitas .ekskul-card:hover .ekskul-cover img{transform:scale(1.055)}
#fasilitas .ekskul-cover-shade{background:linear-gradient(180deg,rgba(7,35,70,.02) 28%,rgba(7,35,70,.70) 100%)!important}
#fasilitas .ekskul-photo-count{top:14px;right:14px;left:auto;padding:8px 13px!important;border:1px solid #e7f0fa;background:rgba(255,255,255,.96)!important;color:#174b80!important;border-radius:24px;font-size:11px;font-weight:850}
#fasilitas .ekskul-cover-title{left:20px;right:16px;bottom:17px}
#fasilitas .ekskul-kicker{font-size:10px;letter-spacing:1.5px;color:#d7eaff!important;font-weight:850}
#fasilitas .ekskul-cover-title h3{font-size:22px!important;color:#fff!important;font-weight:900!important;text-shadow:0 2px 10px rgba(0,0,0,.3);margin:5px 0 0}
#fasilitas .ekskul-card-body{flex:1;padding:19px 20px 20px!important;background:#fff}
#fasilitas .ekskul-card-body p{font-size:13px;line-height:1.7;color:#657b92;margin-bottom:14px}
#fasilitas .ekskul-open-link{display:flex;align-items:center;justify-content:space-between;color:#205f9e;font-size:13px;font-weight:850}
#fasilitas .ekskul-open-link i{font-size:21px;color:#fff;background:#174e8c;border-radius:50%;padding:4px;transition:transform .25s ease}
#fasilitas .ekskul-card:hover .ekskul-open-link i{transform:translateX(4px)}
#fasilitas .ekskul-cover-placeholder{height:100%;background:linear-gradient(135deg,#e5f1fc,#c9def2);color:#4d82b5}
#fasilitas .modal-content{border:1px solid #e1ebf6!important;border-radius:22px!important;box-shadow:0 20px 55px rgba(13,44,78,.2)}
#fasilitas .modal-header{background:linear-gradient(110deg,#143b68,#2165a5)!important}
@media(max-width:767px){
 #fasilitas{padding:58px 0 68px!important}
 #fasilitas .section-title{font-size:29px!important}
 #fasilitas .section-subtitle{font-size:13px!important;padding:0 12px}
 #fasilitas .ekskul-cover{height:185px!important}
 #fasilitas .ekskul-cover-title h3{font-size:19px!important}
}


/* FASILITAS SEKOLAH - KARTU RINGKAS SEPERTI REFERENSI */
#fasilitas{
 position:relative;isolation:isolate;overflow:hidden;padding:48px 0 62px!important;
 background:
  radial-gradient(circle at 8% 10%,rgba(255,255,255,.96),transparent 30%),
  radial-gradient(circle at 90% 12%,rgba(180,218,245,.58),transparent 32%),
  linear-gradient(145deg,#eaf5ff 0%,#f8fbff 48%,#e5f1fc 100%)!important;
}
#fasilitas:before{
 content:"";position:absolute;z-index:-1;inset:auto -5% -95px;height:175px;
 background:linear-gradient(165deg,#174d87,#0e3568 70%,#0b2b56);
 border-radius:50% 50% 0 0/28% 28% 0 0;
}
#fasilitas:after{
 content:"";position:absolute;z-index:-1;right:4%;top:42px;width:100px;height:100px;
 background-image:radial-gradient(#8bb9e5 1.5px,transparent 1.5px);background-size:12px 12px;opacity:.55;
}
#fasilitas>.container{position:relative;z-index:1;max-width:1120px}
#fasilitas .text-center.mb-5{margin-bottom:24px!important}
#fasilitas .section-label{
 display:inline-flex;align-items:center;padding:6px 15px!important;border:1px solid #cfe2f5;
 background:#e5f1ff!important;color:#245b91!important;border-radius:30px;
 font-size:10px;letter-spacing:.7px;font-weight:850;
}
#fasilitas .section-label:before{content:"\f1ad";font-family:"bootstrap-icons";font-size:12px;margin-right:6px}
#fasilitas .section-title{color:#143b68!important;font-size:clamp(25px,3vw,34px)!important;font-weight:900!important;letter-spacing:-.7px;margin:9px 0 5px!important}
#fasilitas .section-subtitle{max-width:590px;margin:0 auto!important;color:#61778e!important;font-size:12px!important}
#fasilitas .row.g-4{display:grid!important;grid-template-columns:repeat(3,minmax(0,1fr));gap:13px!important;margin:0!important}
#fasilitas .row.g-4>[class*="col-"]{width:auto!important;max-width:none!important;padding:0!important;display:flex}
#fasilitas .ekskul-card{
 width:100%;height:100%;display:grid!important;grid-template-columns:1fr;grid-template-rows:180px auto;
 overflow:hidden;border:1px solid #d8e6f4!important;border-radius:14px!important;
 background:#fff!important;box-shadow:0 5px 15px rgba(25,66,108,.10)!important;
 transition:transform .25s ease,box-shadow .25s ease;
}
#fasilitas .ekskul-card:hover{transform:translateY(-4px);box-shadow:0 12px 22px rgba(25,66,108,.16)!important}
 #fasilitas .ekskul-cover{height:180px!important;min-height:180px;position:relative;overflow:hidden;background:#dceafa}
#fasilitas .ekskul-cover img{width:100%;height:100%;object-fit:cover;transition:transform .4s ease}
#fasilitas .ekskul-card:hover .ekskul-cover img{transform:scale(1.045)}
#fasilitas .ekskul-cover-placeholder{height:100%;display:grid;place-items:center;background:linear-gradient(135deg,#e6f1fc,#c7def4);color:#3974ad;font-size:26px}
#fasilitas .ekskul-photo-count{position:absolute;top:7px;right:7px;left:auto;padding:4px 8px!important;border:1px solid #e7f0fa;background:rgba(255,255,255,.96)!important;color:#174b80!important;border-radius:20px;font-size:9px;font-weight:850}
#fasilitas .ekskul-card-body{display:flex;align-items:center;gap:8px;min-height:58px;padding:8px 9px!important;background:#fff}
#fasilitas .facility-info-icon{flex:0 0 27px;width:27px;height:27px;border-radius:9px;display:grid;place-items:center;background:#e8f2ff;color:#205b98;font-size:14px}
#fasilitas .facility-info-text{flex:1;min-width:0;text-align:left}
#fasilitas .facility-info-text h3{font-size:11px!important;line-height:1.2;font-weight:900;color:#183e68;margin:0 0 3px!important}
#fasilitas .facility-info-text p{font-size:8px;line-height:1.3;color:#74869a;margin:0!important;display:-webkit-box;-webkit-line-clamp:2;-webkit-box-orient:vertical;overflow:hidden}
#fasilitas .ekskul-open-link{flex:0 0 19px;display:flex;align-items:center;justify-content:center;color:#1c5792;font-size:16px}
#fasilitas .ekskul-open-link i{font-size:15px;color:#fff;background:#174e8c;border-radius:50%;padding:2px}
#fasilitas .modal-content{border:1px solid #e1ebf6!important;border-radius:18px!important;box-shadow:0 20px 55px rgba(13,44,78,.2)}
#fasilitas .modal-header{background:linear-gradient(110deg,#143b68,#2165a5)!important}
@media(max-width:767px){
 #fasilitas{padding:42px 0 58px!important}
 #fasilitas .section-title{font-size:25px!important}
 #fasilitas .section-subtitle{font-size:11px!important}
 #fasilitas .row.g-4{grid-template-columns:repeat(2,minmax(0,1fr));gap:10px!important}
 #fasilitas .ekskul-card{grid-template-rows:150px auto}
 #fasilitas .ekskul-cover{height:150px!important;min-height:150px}
 #fasilitas .facility-info-text h3{font-size:10px!important}
 #fasilitas .facility-info-text p{font-size:7px}
}
@media(max-width:380px){
 #fasilitas .row.g-4{grid-template-columns:1fr}
}



/* PERBESAR FOTO GALERI SEKOLAH */
#galeri .gallery-image{
 width:100%!important;
 height:235px!important;
 object-fit:cover!important;
 border-radius:15px!important;
 display:block;
}
#galeri .info-card{overflow:hidden}
@media(max-width:767px){
 #galeri .gallery-image{height:190px!important}
}


/* GALERI DAN PRESTASI MENGIKUTI GAYA KARTU FASILITAS */
#galeri,#prestasi{
 position:relative;overflow:hidden;
 background:
  radial-gradient(circle at 9% 10%,rgba(255,255,255,.96),transparent 30%),
  radial-gradient(circle at 92% 12%,rgba(180,218,245,.48),transparent 32%),
  linear-gradient(145deg,#edf6ff 0%,#f9fcff 52%,#e8f3fd 100%)!important;
}
#galeri .container,#prestasi .container{position:relative;z-index:1}
#galeri .text-center.mb-5,#prestasi .text-center.mb-5{margin-bottom:28px!important}
#galeri .section-label,#prestasi .section-label{
 display:inline-flex;align-items:center;padding:7px 16px!important;
 border:1px solid #d2e4f6;background:#e5f1ff!important;color:#245b91!important;
 border-radius:24px;font-size:10px;letter-spacing:.8px;font-weight:850;
}
#galeri .section-title,#prestasi .section-title{
 color:#143b68!important;font-size:clamp(27px,3vw,36px)!important;
 font-weight:900!important;letter-spacing:-.7px;margin:11px 0 7px!important;
}
#galeri .section-subtitle,#prestasi .section-subtitle{
 max-width:650px;margin:0 auto!important;color:#647b92!important;font-size:13px!important;
}
#galeri .row.g-4,#prestasi .row.g-4{
 display:grid!important;grid-template-columns:repeat(3,minmax(0,1fr));
 gap:17px!important;margin:0!important;
}
#galeri .row.g-4>[class*="col-"],#prestasi .row.g-4>[class*="col-"]{
 width:auto!important;max-width:none!important;padding:0!important;display:flex;
}
#galeri .info-card,#prestasi .news-card{
 width:100%;height:100%;overflow:hidden;display:flex;flex-direction:column;
 border:1px solid #d8e6f4!important;border-radius:16px!important;
 background:#fff!important;box-shadow:0 6px 18px rgba(25,66,108,.10)!important;
 transition:transform .25s ease,box-shadow .25s ease;
}
#galeri .info-card:hover,#prestasi .news-card:hover{
 transform:translateY(-5px);box-shadow:0 13px 25px rgba(25,66,108,.16)!important;
}
#galeri .gallery-image{
 width:100%!important;height:190px!important;object-fit:cover!important;
 display:block;border-radius:0!important;transition:transform .45s ease;
}
#galeri .info-card:hover .gallery-image{transform:scale(1.045)}
#galeri .info-card h5{
 color:#183e68!important;font-size:13px!important;line-height:1.4;
 font-weight:850!important;margin:11px 12px 4px!important;
}
#galeri .info-card small{margin:0 12px;color:#39836f!important;font-size:10px}
#galeri .info-card p{margin:7px 12px 13px!important;color:#718296!important;font-size:10px;line-height:1.5}
#prestasi .news-card>img,#prestasi .news-card>.d-flex{
 width:100%!important;height:190px!important;min-height:190px;object-fit:cover!important;
 border-radius:0!important;flex-shrink:0;
}
#prestasi .news-card .card-body{
 display:grid;grid-template-columns:30px minmax(0,1fr);column-gap:9px;
 align-content:start;padding:12px!important;flex:1;
}
#prestasi .news-card .card-body:before{
 content:"\f091";font-family:"bootstrap-icons";width:28px;height:28px;
 border-radius:9px;background:#e8f2ff;color:#205b98;
 display:grid;place-items:center;font-size:14px;grid-row:1 / span 3;
}
#prestasi .news-card small{grid-column:2;display:inline-block;width:max-content;
 padding:3px 8px;border-radius:14px;background:#eaf3fc;color:#39836f!important;
 font-size:9px;font-weight:750;margin-bottom:4px}
#prestasi .news-card h5{grid-column:2;color:#183e68!important;font-size:13px!important;
 line-height:1.4;font-weight:850!important;margin:0 0 5px!important}
#prestasi .news-card p{grid-column:2;color:#718296!important;font-size:10px!important;
 line-height:1.5;margin:0!important}
#galeri .info-card:after,#prestasi .news-card:after{content:"";height:3px;width:100%;
 background:linear-gradient(90deg,#1d5b98,#8ec4ed);margin-top:auto}
@media(max-width:767px){
 #galeri,#prestasi{padding-top:48px!important;padding-bottom:55px!important}
 #galeri .row.g-4,#prestasi .row.g-4{grid-template-columns:repeat(2,minmax(0,1fr));gap:11px!important}
 #galeri .gallery-image,#prestasi .news-card>img,#prestasi .news-card>.d-flex{height:155px!important;min-height:155px}
 #galeri .info-card h5,#prestasi .news-card h5{font-size:11px!important}
}
@media(max-width:390px){
 #galeri .row.g-4,#prestasi .row.g-4{grid-template-columns:1fr}
}


/* AKSEN BIRU HANYA DI POJOK BAWAH, TANPA GARIS */
#galeri .info-card:after,#prestasi .news-card:after{display:none!important;content:none!important}
#galeri,#prestasi{isolation:isolate}
#galeri:after,#prestasi:after{
 content:"";position:absolute;left:0;bottom:0;width:230px;height:58px;
 background:linear-gradient(115deg,#174d87,#0e3568);
 border-radius:0 58px 0 0;z-index:0;pointer-events:none;
}
#galeri .container,#prestasi .container{position:relative;z-index:1}
@media(max-width:767px){
 #galeri:after,#prestasi:after{width:145px;height:38px;border-radius:0 38px 0 0}
}


/* AKSEN BIRU POJOK BAWAH EKSTRAKURIKULER */
#ekstrakurikuler{isolation:isolate}
#ekstrakurikuler:after{
 content:"";position:absolute;left:0;bottom:0;width:230px;height:58px;
 background:linear-gradient(115deg,#174d87,#0e3568);
 border-radius:0 58px 0 0;z-index:0;pointer-events:none;
}
#ekstrakurikuler .container{position:relative;z-index:1}
@media(max-width:767px){
 #ekstrakurikuler:after{width:145px;height:38px;border-radius:0 38px 0 0}
}


/* AKSEN BIRU POJOK BAWAH PROGRAM PENDIDIKAN */
#akademik{isolation:isolate}
#akademik:after{
 content:"";position:absolute;left:0;bottom:0;width:230px;height:58px;
 background:linear-gradient(115deg,#174d87,#0e3568);
 border-radius:0 58px 0 0;z-index:0;pointer-events:none;
}
#akademik .container{position:relative;z-index:1}
@media(max-width:767px){
 #akademik:after{width:145px;height:38px;border-radius:0 38px 0 0}
}


/* AKSEN BIRU POJOK BAWAH BAGIAN GURU */
#guru{isolation:isolate}
#guru:after{
 content:"";position:absolute;left:0;bottom:0;width:230px;height:58px;
 background:linear-gradient(115deg,#174d87,#0e3568);
 border-radius:0 58px 0 0;z-index:0;pointer-events:none;
}
#guru .container{position:relative;z-index:1}
@media(max-width:767px){
 #guru:after{width:145px;height:38px;border-radius:0 38px 0 0}
}


/* PENYEGARAN KARTU FOTO GURU: BENTUK LEBIH MODERN, TANPA AKSEN KUNING */
#guru .guru-item{
 border:1px solid #dce9f6!important;
 border-radius:22px!important;
 background:linear-gradient(145deg,#fff 0%,#f7fbff 100%)!important;
 box-shadow:0 8px 22px rgba(25,65,105,.08)!important;
}
#guru .guru-item img,#guru .guru-foto-placeholder{
 border:2px solid #c6dcef!important;
 border-radius:22px 22px 22px 7px!important;
 background:#edf5fc!important;
 box-shadow:0 5px 15px rgba(35,88,135,.10)!important;
}
#guru .guru-item:hover img{
 border-color:#82afd6!important;
}
#guru .guru-item h5{color:#173b63!important}
#guru .guru-item .jabatan-guru{color:#66829d!important}


/* FOTO MODAL FASILITAS LEBIH BESAR DAN TOMBOL TUTUP MUDAH DIKLIK */
#fasilitas .modal{z-index:1090}
#fasilitas .modal-backdrop{z-index:1080}
#fasilitas .modal-dialog{max-width:1120px}
#fasilitas .modal-content{overflow:visible!important}
#fasilitas .modal-header{position:relative;z-index:3;min-height:76px}
#fasilitas .modal-header .btn-close{
 width:38px;height:38px;padding:10px;margin-left:18px;
 border-radius:50%;background-color:rgba(255,255,255,.2);
 opacity:1;filter:invert(1);position:relative;z-index:5;
 cursor:pointer;pointer-events:auto;
}
#fasilitas .modal-header .btn-close:hover{background-color:rgba(255,255,255,.35)}
#fasilitas .modal-body{padding:24px!important}
#fasilitas .modal-body .foto-fasilitas-modal{
 width:100%;height:320px!important;max-height:none;object-fit:contain!important;
 background:#edf3f9;border-radius:14px!important;display:block;
}
@media(max-width:767px){
 #fasilitas .modal-dialog{margin:12px}
 #fasilitas .modal-body{padding:14px!important}
 #fasilitas .modal-body .foto-fasilitas-modal{height:230px!important}
}


/* Modal fasilitas dirender di luar section, jadi atur secara global */
.modal{z-index:1090}
.modal-backdrop{z-index:1080}
#fasilitas ~ .modal .modal-header .btn-close{
 position:relative;z-index:20;pointer-events:auto;cursor:pointer;
 width:42px;height:42px;padding:12px;border-radius:50%;
 background-color:rgba(255,255,255,.22);opacity:1;
}


/* PERBESAR FOTO GURU */
#guru .guru-item img,
#guru .guru-item .guru-foto-placeholder{
 width:100%!important;
 height:350px!important;
 min-height:350px;
 object-fit:cover!important;
 object-position:center top;
}
@media(max-width:991px){
 #guru .guru-item img,
 #guru .guru-item .guru-foto-placeholder{height:320px!important;min-height:320px}
}
@media(max-width:575px){
 #guru .guru-item img,
 #guru .guru-item .guru-foto-placeholder{height:340px!important;min-height:340px}
}


/* PERBESAR KARTU PROGRAM PENDIDIKAN DI BERANDA */
.quick-menu-section{padding-top:24px!important;padding-bottom:72px!important}
.quick-menu-section .container{max-width:1380px!important}
.quick-menu-heading h2{font-size:36px!important}
.quick-menu-subtitle{font-size:16px!important;margin:8px 0 30px!important}
.quick-menu-grid{
 grid-template-columns:repeat(6,minmax(0,1fr))!important;
 gap:18px!important;max-width:100%!important
}
.quick-menu-card{
 min-height:210px!important;padding:20px 15px!important;
 gap:12px!important;border-radius:24px!important
}
.quick-menu-icon{
 width:72px!important;height:72px!important;
 font-size:40px!important;flex:0 0 72px
}
.quick-menu-card strong{font-size:17px!important;line-height:1.3!important}
.quick-menu-card small{font-size:14px!important;line-height:1.55!important}
.quick-menu-more{font-size:15px!important;padding:16px 24px!important}
@media(max-width:1100px){
 .quick-menu-grid{grid-template-columns:repeat(3,minmax(0,1fr))!important}
 .quick-menu-card{min-height:195px!important}
}
@media(max-width:575px){
 .quick-menu-section{padding:22px 0 46px!important}
 .quick-menu-heading h2{font-size:25px!important}
 .quick-menu-subtitle{font-size:13px!important;margin-bottom:20px!important}
 .quick-menu-grid{grid-template-columns:repeat(2,minmax(0,1fr))!important;gap:12px!important}
 .quick-menu-card{min-height:170px!important;padding:15px 10px!important}
 .quick-menu-icon{width:58px!important;height:58px!important;flex-basis:58px;font-size:32px!important}
 .quick-menu-card strong{font-size:14px!important}
 .quick-menu-card small{font-size:12px!important}
}


/* LIMA KARTU MENU UTAMA TANPA TOMBOL LIHAT SEMUA */
.quick-menu-grid{grid-template-columns:repeat(6,minmax(0,1fr))!important}
@media(max-width:1100px){.quick-menu-grid{grid-template-columns:repeat(3,minmax(0,1fr))!important}}
@media(max-width:575px){.quick-menu-grid{grid-template-columns:repeat(2,minmax(0,1fr))!important}}


/* TOMBOL LOGIN NAVBAR: MODEL PILL HORIZONTAL */
.navbar .nav-item a[href="login.php"].btn{
 display:inline-flex!important;
 flex-direction:row!important;
 align-items:center!important;
 justify-content:center!important;
 gap:9px!important;
 min-width:112px;
 min-height:44px;
 padding:10px 21px!important;
 margin-top:0!important;
 border:0!important;
 border-radius:999px!important;
 background:linear-gradient(135deg,#1769d2 0%,#0d4388 100%)!important;
 color:#fff!important;
 font-size:14px!important;
 font-weight:700!important;
 line-height:1!important;
 box-shadow:0 5px 14px rgba(23,85,157,.20);
 transition:transform .2s ease,box-shadow .2s ease,background .2s ease;
}
.navbar .nav-item a[href="login.php"].btn i{
 font-size:16px!important;
 margin:0!important;
 line-height:1!important;
}
.navbar .nav-item a[href="login.php"].btn:hover{
 transform:translateY(-2px);
 box-shadow:0 8px 18px rgba(23,85,157,.28);
 background:linear-gradient(135deg,#0d58b5 0%,#092f65 100%)!important;
}
@media(max-width:991px){
 .navbar .nav-item a[href="login.php"].btn{margin:10px 0 4px!important;width:auto}
}

</style>
<link rel="preconnect" href="https://fonts.googleapis.com">
<link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
<link href="https://fonts.googleapis.com/css2?family=Plus+Jakarta+Sans:wght@400;500;600;700;800&display=swap" rel="stylesheet">
</head>

<body>

<!-- BAR INFORMASI ATAS -->
<div class="school-topbar">
  <div class="container">
    <span><i class="bi bi-envelope-fill"></i> sdn1beririjarak661@gmail.com</span>
    <span><i class="bi bi-geo-alt-fill"></i> Beririjarak, Wanasaba, Lombok Timur</span>
  </div>
</div>

<!-- NAVBAR -->
<nav class="navbar navbar-expand-lg navbar-light">
<div class="container">

<a class="navbar-brand" href="#beranda">
    <img src="logo.jpeg" alt="" class="logo-sekolah">
    <span class="brand-text">
        <strong>SDN 1 BERIRIJARAK</strong>
        <small>Kab. Lombok Timur, NTB</small>
    </span>
</a>

<button class="navbar-toggler" type="button" data-bs-toggle="collapse" data-bs-target="#menuUtama" aria-controls="menuUtama" aria-expanded="false" aria-label="Toggle navigation">
    <span class="navbar-toggler-icon"></span>
</button>

<div class="collapse navbar-collapse" id="menuUtama">
<ul class="navbar-nav ms-auto align-items-lg-center">

<li class="nav-item">
    <a class="nav-link" href="#beranda">Beranda</a>
</li>

<li class="nav-item dropdown">
    <a class="nav-link dropdown-toggle" href="#profil" data-bs-toggle="dropdown">Profil Sekolah</a>
    <ul class="dropdown-menu">
        <li><a class="dropdown-item" href="#profil">Tentang Kami</a></li>
        <li><a class="dropdown-item" href="#sambutan">Sambutan Kepala Sekolah</a></li>
        <li><a class="dropdown-item" href="#visi-misi">Visi dan Misi</a></li>
        <li><a class="dropdown-item" href="#fasilitas">Fasilitas</a></li>
    </ul>
</li>

<li class="nav-item dropdown">
    <a class="nav-link dropdown-toggle" href="#akademik" data-bs-toggle="dropdown">Akademik</a>
    <ul class="dropdown-menu">
        <li><a class="dropdown-item" href="#akademik">Program Pendidikan</a></li>
        <li><a class="dropdown-item" href="#ekstrakurikuler">Ekstrakurikuler</a></li>
    </ul>
</li>

<li class="nav-item"><a class="nav-link" href="#guru">Guru</a></li>
<li class="nav-item"><a class="nav-link" href="#galeri">Galeri</a></li>
<li class="nav-item"><a class="nav-link" href="#prestasi">Prestasi</a></li>
<li class="nav-item"><a class="nav-link" href="#media-pembelajaran">Media Pembelajaran</a></li>
<li class="nav-item"><a class="nav-link" href="#lokasi">Lokasi</a></li>

<li class="nav-item ms-lg-2">
    <a class="btn btn-primary btn-sm px-3 mt-2 mt-lg-0" href="login.php">
        <i class="bi bi-box-arrow-in-right me-1"></i>Login
    </a>
</li>

</ul>
</div>
</div>
</nav>

<!-- BERANDA -->
<header class="hero" id="beranda">
<div class="container">
<div class="hero-content">



<div class="hero-school-badge"><i class="bi bi-star-fill"></i> SDN 1 Beririjarak</div>
<h1 class="hero-title-animate"><span class="hero-word" style="--word-delay: 0.00s">MENCETAK</span> <span class="hero-word" style="--word-delay: 0.55s">GENERASI</span> <span class="hero-word" style="--word-delay: 1.10s">CIKAL,</span> <span class="hero-word" style="--word-delay: 1.65s">CERDAS,</span> <span class="hero-word" style="--word-delay: 2.20s">BERIMAN,</span> <span class="hero-word" style="--word-delay: 2.75s">KREATIF,</span> <span class="hero-word" style="--word-delay: 3.30s">AMANAH,</span> <span class="hero-word" style="--word-delay: 3.85s">DAN</span> <span class="hero-word" style="--word-delay: 4.40s">PEDULI</span> <span class="hero-word" style="--word-delay: 4.95s">LINGKUNGAN</span></h1>


<p class="mt-4 mb-4 hero-tagline">“Pendidikan Berkualitas untuk<br>Masa Depan yang Lebih Baik”</p>





</div>
</div>
</header>

<!-- PROFIL SEKOLAH -->
<!-- STATISTIK SEKOLAH -->
<section class="stats school-stats-section">
<div class="container">
<h2 class="school-stats-title">Statistik Sekolah</h2>
<div class="school-stats-strip">
    <div class="school-stat-item"><i class="bi bi-mortarboard-fill"></i><div><strong>50203014</strong><span>NPSN</span></div></div>
    <div class="school-stat-item"><i class="bi bi-award-fill"></i><div><strong>B</strong><span>Akreditasi</span></div></div>
    <div class="school-stat-item"><i class="bi bi-calendar3"></i><div><strong>1968</strong><span>Tahun Berdiri</span></div></div>
    <div class="school-stat-item"><i class="bi bi-people-fill"></i><div><strong>15</strong><span>Guru &amp; Tenaga Kependidikan</span></div></div>
    <div class="school-stat-item"><i class="bi bi-people-fill"></i><div><strong>211</strong><span>Peserta Didik</span></div></div>
    <div class="school-stat-item"><i class="bi bi-journal-bookmark-fill"></i><div><strong>11</strong><span>Rombongan Belajar</span></div></div>
</div>
</div>
</section>


<!-- MENU UTAMA -->
<section class="quick-menu-section">
<div class="container">
    <div class="quick-menu-heading"><span></span><h2>Program Pendidikan</h2><span></span></div>
    <p class="quick-menu-subtitle">Kami berkomitmen memberikan pendidikan terbaik melalui berbagai program unggulan</p>
    <div class="quick-menu-grid">
        <a class="quick-menu-card" href="#akademik"><span class="quick-menu-icon"><i class="bi bi-mortarboard-fill"></i></span><strong>Pembelajaran<br>di Kelas</strong><small>Pembelajaran aktif dan menyenangkan</small></a>
        <a class="quick-menu-card" href="#ekstrakurikuler"><span class="quick-menu-icon icon-gold"><i class="bi bi-palette-fill"></i></span><strong>Ekstrakurikuler</strong><small>Mengembangkan bakat dan minat siswa</small></a>
        <a class="quick-menu-card" href="#prestasi"><span class="quick-menu-icon icon-gold"><i class="bi bi-trophy-fill"></i></span><strong>Prestasi Sekolah</strong><small>Meraih prestasi di berbagai bidang</small></a>
        <a class="quick-menu-card" href="#galeri"><span class="quick-menu-icon"><i class="bi bi-images"></i></span><strong>Galeri Sekolah</strong><small>Dokumentasi kegiatan dan aktivitas sekolah</small></a>
        <a class="quick-menu-card" href="#media-pembelajaran"><span class="quick-menu-icon icon-teal"><i class="bi bi-book-half"></i></span><strong>Media Pembelajaran</strong><small>Akses belajar digital yang interaktif</small></a>
        <a class="quick-menu-card" href="#fasilitas"><span class="quick-menu-icon icon-gold"><i class="bi bi-building-fill"></i></span><strong>Fasilitas Sekolah</strong><small>Sarana lengkap untuk mendukung belajar</small></a>
    </div>
</div>
</section>

<section class="profil-modern" id="profil">
<div class="container">
    <div class="row align-items-center g-5">
        <div class="col-lg-6">
            <div class="profil-visual">
                <div class="profil-decoration"></div>
                <img class="profil-main-image"
                     src="sekolah.jpeg"
                     alt="Foto lingkungan SDN 1 Beririjarak">
            </div>
        </div>

        <div class="col-lg-6">
            <div class="profil-information">
                <div class="profil-eyebrow profil-eyebrow-animate" aria-label="PROFIL SEKOLAH"><strong><span>P</span><span>R</span><span>O</span><span>F</span><span>I</span><span>L</span><span class="letter-space"> </span><span>S</span><span>E</span><span>K</span><span>O</span><span>L</span><span>A</span><span>H</span></strong></div>
                
                <p class="profil-intro">
                    Informasi resmi SD Negeri 1 Beririjarak, sekolah dasar negeri di Kecamatan Wanasaba, Kabupaten Lombok Timur, Nusa Tenggara Barat.
                </p>
                <div class="school-detail-card">
                    <div class="school-detail-item">
                        <span class="school-detail-icon"><i class="bi bi-star-fill"></i></span>
                        <div><span class="school-detail-label">Akreditasi</span><strong>B</strong></div>
                    </div>
                    <div class="school-detail-item">
                        <span class="school-detail-icon"><i class="bi bi-patch-check"></i></span>
                        <div><span class="school-detail-label">Status Sekolah</span><strong>Negeri</strong></div>
                    </div>
                    <div class="school-detail-item">
                        <span class="school-detail-icon"><i class="bi bi-hash"></i></span>
                        <div><span class="school-detail-label">NPSN</span><strong>50203014</strong></div>
                    </div>
                    <div class="school-detail-item">
                        <span class="school-detail-icon"><i class="bi bi-flag"></i></span>
                        <div><span class="school-detail-label">Bentuk Pendidikan</span><strong>Sekolah Dasar (SD)</strong></div>
                    </div>
                    <div class="school-detail-item">
                        <span class="school-detail-icon"><i class="bi bi-calendar-check"></i></span>
                        <div><span class="school-detail-label">Tahun Berdiri</span><strong>1968</strong></div>
                    </div>
                    <div class="school-detail-item">
                        <span class="school-detail-icon"><i class="bi bi-envelope"></i></span>
                        <div><span class="school-detail-label">Email</span><a href="mailto:sdn1beririjarak661@gmail.com">sdn1beririjarak661@gmail.com</a></div>
                    </div>
                    <div class="school-detail-item">
                        <span class="school-detail-icon"><i class="bi bi-globe"></i></span>
                        <div><span class="school-detail-label">Website Sekolah</span><a href="index.php">Lihat Laman <i class="bi bi-arrow-up-right"></i></a></div>
                    </div>
                    <div class="school-detail-item">
                        <span class="school-detail-icon"><i class="bi bi-bank"></i></span>
                        <div><span class="school-detail-label">Kepemilikan</span><strong>Pemerintah Daerah</strong></div>
                    </div>
                </div>
            </div>
        </div>
    </div>

</div>
</section>

<!-- SAMBUTAN KEPALA SEKOLAH -->
<section class="section section-light sambutan-section" id="sambutan">
<div class="container">
    <div class="text-center mb-5">
        <span class="section-label sambutan-label-animate">Sambutan</span>
        <h2 class="section-title sambutan-title-animate"><span>Sambutan</span> <span>Kepala</span> <span>Sekolah</span></h2>
        <p class="section-subtitle">Pesan dan harapan Kepala Sekolah untuk seluruh warga sekolah.</p>
    </div>

    <div class="row justify-content-center">
        <div class="col-lg-10">
            <div class="sambutan-card">
                <div class="sambutan-photo-column">
                    <img src="kepsek.jpeg" alt="Foto Kepala SD Negeri 1 Beririjarak" class="sambutan-photo sambutan-photo-animate" role="button" tabindex="0" data-bs-toggle="modal" data-bs-target="#fotoKepsekModal" aria-label="Perbesar foto Kepala Sekolah" title="Klik untuk memperbesar foto">
                    <div class="sambutan-photo-caption">
                        <span>Hormat kami,</span>
                        <strong>PAUZANUDDIN, A.Ma.Pd, S.Pd</strong>
                        <span class="d-block mt-1 fw-semibold" style="color:#123d76;font-size:15px;">Kepala SD NEGERI 1 BERIRIJARAK</span>
                    </div>
                </div>
                <div class="sambutan-content">
                    <div class="sambutan-mark"><i class="bi bi-quote"></i></div>
                    <div class="sambutan-body"><p class="sambutan-opening">Assalamu’alaikum Wr. Wb.</p><p>Dengan penuh rasa syukur, website resmi SD NEGERI 1 BERIRIJARAK dapat hadir sebagai jendela informasi dan komunikasi bagi seluruh warga sekolah dan masyarakat luas. Di era digital ini, keberadaan website sekolah bukan lagi sekadar pelengkap, melainkan sebuah kebutuhan. Website ini kami hadirkan sebagai sarana untuk menyampaikan informasi secara transparan, cepat dan akurat mengenai profil sekolah, program pendidikan, prestasi siswa, karya guru, serta berbagai kegiatan sekolah. Kami menyadari bahwa pendidikan adalah tanggung jawab bersama antara sekolah, orang tua, dan masyarakat. Oleh karena itu, melalui website ini kami berharap terjalin komunikasi yang lebih baik, sehingga dapat mendukung terciptanya lingkungan belajar yang kondusif, kreatif, dan berprestasi. Terima kasih kepada seluruh tim yang telah berkontribusi dalam pembuatan website ini. Semoga website ini memberikan manfaat dan menjadi media inspirasi bagi kita semua dalam memajukan dunia pendidikan.</p>


                    <div class="sambutan-thanks"><i class="bi bi-book-half"></i><div><strong>Terima Kasih</strong></div></div>

                    </div>
                </div>
            </div>
        </div>
    </div>
</div>
</section>

<!-- VISI DAN MISI -->
<section class="section" id="visi-misi">
<div class="container">

<div class="text-center mb-5">
    <span class="section-label">Arah dan Tujuan</span>
    <h2 class="section-title">Visi dan Misi Sekolah</h2>
    <p class="section-subtitle">
        Menjadi pedoman bersama dalam menyelenggarakan pendidikan
        dan mengembangkan potensi peserta didik.
    </p>
</div>

<div class="vm-vision mb-4">
    <div class="vm-vision-content">
        <span class="vm-eyebrow vm-reveal"><i class="bi bi-eye-fill"></i> Visi Sekolah</span>
        <h3 class="vm-reveal">Mewujudkan Generasi CIKAL</h3>
        <p class="vm-reveal">Menjadi sekolah yang menghasilkan lulusan <strong>CIKAL</strong>:
        Cerdas, Iman dan Taqwa, Kreatif, Amanah, dan peduli Lingkungan.</p>
        <div class="vm-values" aria-label="Pilih nilai CIKAL untuk melihat penjelasan">
            <button type="button" class="vm-value vm-reveal vm-value-button" data-title="Cerdas" data-icon="bi-lightbulb-fill" data-description="Mengembangkan kemampuan berpikir, menambah pengetahuan, serta membiasakan siswa untuk belajar aktif, kritis, dan mampu memecahkan masalah."><i class="bi bi-lightbulb-fill"></i> Cerdas</button>
            <button type="button" class="vm-value vm-reveal vm-value-button" data-title="Iman dan Taqwa" data-icon="bi-heart-fill" data-description="Menanamkan keimanan dan ketakwaan kepada Tuhan Yang Maha Esa melalui pembiasaan beribadah, berakhlak mulia, serta menghormati sesama."><i class="bi bi-heart-fill"></i> Iman dan Taqwa</button>
            <button type="button" class="vm-value vm-reveal vm-value-button" data-title="Kreatif" data-icon="bi-palette-fill" data-description="Mendorong siswa untuk mengembangkan bakat, imajinasi, dan ide-ide baru serta berani menghasilkan karya yang positif dan bermanfaat."><i class="bi bi-palette-fill"></i> Kreatif</button>
            <button type="button" class="vm-value vm-reveal vm-value-button" data-title="Amanah" data-icon="bi-shield-check" data-description="Membentuk pribadi yang jujur, disiplin, bertanggung jawab, dapat dipercaya, dan konsisten melaksanakan tugas serta kewajibannya."><i class="bi bi-shield-check"></i> Amanah</button>
            <button type="button" class="vm-value vm-reveal vm-value-button" data-title="Peduli Lingkungan" data-icon="bi-tree-fill" data-description="Membiasakan siswa menjaga kebersihan, merawat lingkungan sekolah, menghemat sumber daya, dan ikut menciptakan lingkungan yang sehat dan nyaman."><i class="bi bi-tree-fill"></i> Peduli Lingkungan</button>
        </div>
        <div class="vm-value-detail" id="vmValueDetail" aria-live="polite" hidden>
            <div class="vm-value-detail-icon"><i class="bi bi-stars" id="vmValueDetailIcon"></i></div>
            <div>
                <h4 id="vmValueDetailTitle"></h4>
                <p id="vmValueDetailText"></p>
            </div>
        </div>
    </div>
</div>

<div class="vm-mission-heading">
    <span class="line"></span>
    <h3 class="vm-reveal"><i class="bi bi-bullseye me-2 text-primary"></i>B. Misi</h3>
    <span class="line"></span>
</div>

<p class="text-center text-secondary mb-4 vm-reveal" style="line-height:1.8">
    Dalam upaya mengimplementasikan visi sekolah, SDN 1 Beririjarak menjabarkan misi sekolah sebagai berikut:
</p>

<div class="row g-4">
    <div class="col-md-6">
        <div class="vm-mission-card vm-reveal">
            <div class="vm-mission-icon"><i class="bi bi-moon-stars-fill"></i></div>
            <div><h5>01. Membina Imtaq dan Akhlak Mulia</h5>
            <p>Membina warga sekolah dalam kegiatan-kegiatan peningkatan Imtaq dan berakhlak mulia.</p></div>
        </div>
    </div>
    <div class="col-md-6">
        <div class="vm-mission-card vm-reveal">
            <div class="vm-mission-icon"><i class="bi bi-trophy-fill"></i></div>
            <div><h5>02. Memfasilitasi Peningkatan Prestasi</h5>
            <p>Memfasilitasi peningkatan prestasi siswa sesuai bakat dan minat pada bidang akademik dan nonakademik.</p></div>
        </div>
    </div>
    <div class="col-md-6">
        <div class="vm-mission-card vm-reveal">
            <div class="vm-mission-icon"><i class="bi bi-lightbulb-fill"></i></div>
            <div><h5>03. Mendorong Siswa Kreatif Berkarya</h5>
            <p>Merancang dan melaksanakan pembelajaran yang mendorong siswa kreatif berkarya.</p></div>
        </div>
    </div>
    <div class="col-md-6">
        <div class="vm-mission-card vm-reveal">
            <div class="vm-mission-icon"><i class="bi bi-people-fill"></i></div>
            <div><h5>04. Menumbuhkan Perilaku Positif</h5>
            <p>Menumbuhkan perilaku disiplin, santun dan saling menghargai dalam berbagai situasi baik di sekolah maupun di rumah.</p></div>
        </div>
    </div>
    <div class="col-md-6 mx-auto">
        <div class="vm-mission-card vm-reveal">
            <div class="vm-mission-icon"><i class="bi bi-tree-fill"></i></div>
            <div><h5>05. Melatih Kepedulian Lingkungan</h5>
            <p>Melatih siswa peduli lingkungan.</p></div>
        </div>
    </div>
</div>

</div>
</section>

<!-- FASILITAS -->
<section class="section section-light" id="fasilitas">
<div class="container">
    <div class="text-center mb-5">
        <span class="section-label">Fasilitas Sekolah</span>
        <h2 class="section-title">Fasilitas Pendukung Pembelajaran</h2>
        <p class="section-subtitle">Lihat berbagai fasilitas sekolah beserta dokumentasi fotonya.</p>
    </div>
    <div class="row g-4">
        <?php if (!empty($daftarFasilitas)): ?>
            <?php $nomorFasilitas = 0; foreach ($daftarFasilitas as $fasilitas): $nomorFasilitas++; $modalFasilitasId = "modalFasilitas" . $nomorFasilitas; ?>
            <div class="col-md-6 col-lg-4">
                <button type="button" class="ekskul-card w-100 p-0 border-0 text-start" data-bs-toggle="modal" data-bs-target="#<?= aman($modalFasilitasId) ?>" aria-label="Lihat foto <?= aman($fasilitas["nama_fasilitas"]) ?>">
                    <div class="ekskul-cover">
                        <?php $fotoSampulFasilitas = !empty($fasilitas["foto"][0]) ? $fasilitas["foto"][0] : ""; ?>
                        <?php if ($fotoSampulFasilitas && is_file(__DIR__ . "/" . $fotoSampulFasilitas)): ?>
                            <img src="<?= aman($fotoSampulFasilitas) ?>" alt="<?= aman($fasilitas["nama_fasilitas"]) ?>" loading="lazy">
                        <?php else: ?><div class="ekskul-cover-placeholder"><i class="bi bi-building"></i></div><?php endif; ?>
                        <span class="ekskul-photo-count"><i class="bi bi-images me-1"></i><?= count($fasilitas["foto"]) ?> Foto</span>
                    </div>
                    <div class="ekskul-card-body">
                        <div class="facility-info-icon"><i class="bi bi-building"></i></div>
                        <div class="facility-info-text">
                            <h3><?= aman($fasilitas["nama_fasilitas"]) ?></h3>
                            <p><?= !empty($fasilitas["deskripsi"]) ? nl2br(aman($fasilitas["deskripsi"])) : "Dokumentasi " . aman($fasilitas["nama_fasilitas"]) . "." ?></p>
                        </div>
                        <span class="ekskul-open-link" aria-hidden="true"><i class="bi bi-plus-circle-fill"></i></span>
                    </div>
                </button>
            </div>
            <div class="modal fade" id="<?= aman($modalFasilitasId) ?>" tabindex="-1" aria-labelledby="<?= aman($modalFasilitasId) ?>Label" aria-hidden="true">
                <div class="modal-dialog modal-dialog-centered modal-xl modal-dialog-scrollable"><div class="modal-content border-0 rounded-4">
                    <div class="modal-header text-white" style="background:var(--gelap)">
                        <div><h5 class="modal-title fw-bold" id="<?= aman($modalFasilitasId) ?>Label"><?= aman($fasilitas["nama_fasilitas"]) ?></h5><small class="text-white-50">Dokumentasi fasilitas sekolah</small></div>
                        <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal" aria-label="Tutup"></button>
                    </div>
                    <div class="modal-body p-4">
                        <?php if (!empty($fasilitas["deskripsi"])): ?><p class="text-secondary mb-4"><?= nl2br(aman($fasilitas["deskripsi"])) ?></p><?php endif; ?>
                        <div class="row g-3">
                            <?php $jumlahFotoFasilitasValid = 0; foreach ($fasilitas["foto"] as $fotoFasilitas): ?>
                                <?php if (!empty($fotoFasilitas) && is_file(__DIR__ . "/" . $fotoFasilitas)): $jumlahFotoFasilitasValid++; ?>
                                <div class="col-sm-6 col-lg-6"><img src="<?= aman($fotoFasilitas) ?>" alt="Foto <?= aman($fasilitas["nama_fasilitas"]) ?>" class="w-100 rounded-3 shadow-sm foto-fasilitas-modal" loading="lazy"></div>
                                <?php endif; ?>
                            <?php endforeach; ?>
                            <?php if ($jumlahFotoFasilitasValid === 0): ?><div class="col-12 text-center py-4"><i class="bi bi-camera text-primary" style="font-size:2.5rem"></i><p class="text-secondary mt-2 mb-0">Foto fasilitas belum tersedia.</p></div><?php endif; ?>
                        </div>
                    </div>
                </div></div>
            </div>
            <?php endforeach; ?>
        <?php else: ?>
            <div class="col-12"><div class="text-center text-muted py-4"><i class="bi bi-building fs-1 d-block mb-2"></i>Dokumentasi fasilitas sekolah akan ditampilkan setelah admin mengunggah foto.</div></div>
        <?php endif; ?>
    </div>
</div>
</section>

<!-- AKADEMIK -->
<section class="section" id="akademik">
<div class="container">

<div class="text-center mb-5">
    <span class="section-label">Akademik</span>
    <h2 class="section-title">Program Pendidikan</h2>
    <p class="section-subtitle">
        Kegiatan pendidikan yang mendukung pengetahuan,
        keterampilan, dan karakter siswa.
    </p>
</div>

<div class="row g-4">
<?php
$programDefault = [
 ["judul"=>"Pembelajaran di Kelas","deskripsi"=>"Kegiatan pembelajaran sesuai kurikulum yang diterapkan sekolah.","ikon"=>"bi-journal-text"],
 ["judul"=>"Pengembangan Potensi","deskripsi"=>"Mengembangkan kemampuan, kreativitas, dan kemandirian siswa.","ikon"=>"bi-lightbulb-fill"],
 ["judul"=>"Pendidikan Karakter","deskripsi"=>"Membiasakan sikap disiplin, tanggung jawab, santun, dan peduli.","ikon"=>"bi-heart-fill"]
];
$programTampil = !empty($daftarProgramPendidikan) ? $daftarProgramPendidikan : $programDefault;
foreach ($programTampil as $program):
 $fotoProgram = $program["foto"] ?? "";
?>
<div class="col-md-4">
 <div class="info-card program-card h-100">
  <?php if (!empty($program["foto"]) && is_array($program["foto"])): ?>
   <div class="program-pendidikan-gallery">
    <?php foreach ($program["foto"] as $fotoProgram): if ($fotoProgram && is_file(__DIR__ . "/" . $fotoProgram)): ?>
     <img src="<?= aman($fotoProgram) ?>" alt="<?= aman($program["judul"]) ?>" class="program-pendidikan-photo" loading="lazy">
    <?php endif; endforeach; ?>
   </div>
  <?php else: ?>
   <div class="feature-icon"><i class="bi <?= aman($program["ikon"] ?? "bi-mortarboard-fill") ?>"></i></div>
  <?php endif; ?>
  <h5><?= aman($program["judul"]) ?></h5>
  <p><?= aman($program["deskripsi"]) ?></p>
 </div>
</div>
<?php endforeach; ?>
</div>
</div>
</section>

<!-- EKSTRAKURIKULER -->
<section class="section section-light" id="ekstrakurikuler">
<div class="container">

<div class="text-center mb-5">
    <span class="section-label">Pengembangan Diri</span>
    <h2 class="section-title">Kegiatan Ekstrakurikuler</h2>
    <p class="section-subtitle">
        Sesuaikan dengan kegiatan ekstrakurikuler yang tersedia di sekolah.
    </p>
</div>

<div class="row g-4">

<?php if (!empty($daftarEkstrakurikuler)): ?>
    <?php $nomorEkskul = 0; foreach ($daftarEkstrakurikuler as $ekskul): $nomorEkskul++; $modalEkskulId = "modalEkskul" . $nomorEkskul; ?>
    <div class="col-md-6 col-lg-4">
        <button type="button" class="ekskul-card w-100 p-0 border-0 text-start"
            data-bs-toggle="modal" data-bs-target="#<?= aman($modalEkskulId) ?>"
            aria-label="Lihat foto kegiatan <?= aman($ekskul["nama_kegiatan"]) ?>">
            <div class="ekskul-cover">
                <?php $fotoSampulEkskul = !empty($ekskul["foto"][0]) ? $ekskul["foto"][0] : ""; ?>
                <?php if ($fotoSampulEkskul && is_file(__DIR__ . "/" . $fotoSampulEkskul)): ?>
                    <img src="<?= aman($fotoSampulEkskul) ?>" alt="Sampul <?= aman($ekskul["nama_kegiatan"]) ?>" loading="lazy">
                <?php else: ?>
                    <div class="ekskul-cover-placeholder"><i class="bi bi-trophy-fill"></i></div>
                <?php endif; ?>
                <div class="ekskul-cover-shade"></div>
                <span class="ekskul-photo-count"><i class="bi bi-images me-1"></i><?= count($ekskul["foto"]) ?> Foto</span>
                <div class="ekskul-cover-title">
                    <span class="ekskul-kicker">EKSTRAKURIKULER</span>
                    <h3><?= aman($ekskul["nama_kegiatan"]) ?></h3>
                </div>
            </div>
            <div class="ekskul-card-body">
                <p><?= !empty($ekskul["deskripsi"]) ? nl2br(aman($ekskul["deskripsi"])) : "Dokumentasi kegiatan " . aman($ekskul["nama_kegiatan"]) . "." ?></p>
                <span class="ekskul-open-link">Jelajahi kegiatan <i class="bi bi-arrow-right-circle-fill"></i></span>
            </div>
        </button>
    </div>

    <div class="modal fade" id="<?= aman($modalEkskulId) ?>" tabindex="-1" aria-labelledby="<?= aman($modalEkskulId) ?>Label" aria-hidden="true">
        <div class="modal-dialog modal-dialog-centered modal-xl modal-dialog-scrollable">
            <div class="modal-content border-0 rounded-4">
                <div class="modal-header text-white" style="background:var(--gelap)">
                    <div><h5 class="modal-title fw-bold" id="<?= aman($modalEkskulId) ?>Label"><?= aman($ekskul["nama_kegiatan"]) ?></h5>
                    <small class="text-white-50">Dokumentasi kegiatan ekstrakurikuler</small></div>
                    <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal" aria-label="Tutup"></button>
                </div>
                <div class="modal-body p-4">
                    <?php if (!empty($ekskul["deskripsi"])): ?><p class="text-secondary mb-4"><?= nl2br(aman($ekskul["deskripsi"])) ?></p><?php endif; ?>
                    <div class="row g-3">
                        <?php $jumlahFotoValid = 0; ?>
                        <?php foreach ($ekskul["foto"] as $fotoEkskul): ?>
                            <?php if (!empty($fotoEkskul) && is_file(__DIR__ . "/" . $fotoEkskul)): ?>
                            <?php $jumlahFotoValid++; ?>
                            <div class="col-sm-6 col-lg-4">
                                <img src="<?= aman($fotoEkskul) ?>" alt="Dokumentasi <?= aman($ekskul["nama_kegiatan"]) ?>"
                                    class="w-100 rounded-3 shadow-sm" style="height:230px;object-fit:cover" loading="lazy">
                            </div>
                            <?php endif; ?>
                        <?php endforeach; ?>
                        <?php if ($jumlahFotoValid === 0): ?>
                            <div class="col-12 text-center py-4">
                                <i class="bi bi-camera text-primary" style="font-size:2.5rem"></i>
                                <p class="text-secondary mt-2 mb-0">Foto kegiatan akan ditampilkan di sini setelah admin mengunggah dokumentasinya.</p>
                            </div>
                        <?php endif; ?>
                    </div>
                </div>
            </div>
        </div>
    </div>
    <?php endforeach; ?>
<?php else: ?>
    <div class="col-12"><div class="text-center py-5 px-3 rounded-4 bg-white border">
        <i class="bi bi-images text-primary" style="font-size:2.5rem"></i>
        <h5 class="fw-bold mt-3">Belum ada kegiatan ekstrakurikuler</h5>
        <p class="text-secondary mb-0">Informasi dan foto kegiatan akan ditampilkan setelah admin menambahkannya.</p>
    </div></div>
<?php endif; ?>

</div>
</div>
</section>

<!-- GURU -->
<section class="section" id="guru">
<div class="container">

<div class="text-center mb-5">
    <span class="section-label">Tenaga Pendidik</span>
    <h2 class="section-title">Guru dan Tenaga Kependidikan</h2>
    <p class="section-subtitle">
        Kenali guru dan tenaga pendidik SDN 1 Beririjarak.
    </p>
</div>

<?php if ($daftarGuru && mysqli_num_rows($daftarGuru) > 0): ?>
<div class="guru-slider">

<button type="button" class="guru-arrow guru-prev" id="guruPrev" onclick="geserGuru(-1)" aria-label="Guru sebelumnya">
    <i class="bi bi-chevron-left"></i>
</button>

<div class="guru-track-wrapper">
<div class="guru-track" id="guruTrack">
    <?php while ($guru = mysqli_fetch_assoc($daftarGuru)): ?>
    <article class="guru-item">
        <?php if (!empty($guru["foto"]) && is_file(__DIR__ . "/" . $guru["foto"])): ?>
            <img src="<?= aman($guru["foto"]) ?>" alt="Foto <?= aman($guru["nama_guru"]) ?>" loading="lazy">
        <?php else: ?>
            <div class="guru-foto-placeholder" role="img" aria-label="Foto belum tersedia">
                <i class="bi bi-person-fill"></i>
            </div>
        <?php endif; ?>
        <h5><?= aman($guru["nama_guru"]) ?><?php if (!empty($guru["gelar"])): ?>, <?= aman($guru["gelar"]) ?><?php endif; ?></h5>
        <?php if (!empty($guru["jabatan"])): ?>
            <div class="jabatan-guru"><?= aman($guru["jabatan"]) ?></div>
        <?php endif; ?>
    </article>
    <?php endwhile; ?>
</div>
</div>

<button type="button" class="guru-arrow guru-next" id="guruNext" onclick="geserGuru(1)" aria-label="Guru berikutnya">
    <i class="bi bi-chevron-right"></i>
</button>

</div>
<div class="text-center mt-4">
    <span class="text-secondary small" id="guruCounter"></span>
</div>
<?php else: ?>
<div class="text-center py-5 px-3 rounded-4 bg-light">
    <i class="bi bi-people text-primary" style="font-size:3rem"></i>
    <h5 class="mt-3 fw-bold">Data guru belum tersedia</h5>
    <p class="text-secondary mb-0">Informasi guru dan tenaga kependidikan akan ditampilkan setelah admin menambahkan data melalui dashboard.</p>
</div>
<?php endif; ?>

</div>
</section>

<!-- GALERI -->
<section class="section section-light" id="galeri">
<div class="container">
<div class="text-center mb-5">
    <span class="section-label">Dokumentasi</span>
    <h2 class="section-title">Galeri Sekolah</h2>
    <p class="section-subtitle">Dokumentasi kegiatan belajar dan aktivitas sekolah.</p>
</div>
<div class="row g-4">
<?php if ($daftarGaleri && mysqli_num_rows($daftarGaleri) > 0): ?>
    <?php while ($galeri = mysqli_fetch_assoc($daftarGaleri)): ?>
    <div class="col-md-4">
        <article class="info-card h-100 p-3">
            <img class="gallery-image" src="<?= aman($galeri["nama_file"]) ?>" alt="<?= aman($galeri["judul"]) ?>" loading="lazy">
            <h5 class="fw-bold mt-3 mb-1"><?= aman($galeri["judul"]) ?></h5>
            <?php if (!empty($galeri["tanggal_kegiatan"])): ?>
                <small class="text-primary"><?= aman(date("d F Y", strtotime($galeri["tanggal_kegiatan"]))) ?></small>
            <?php endif; ?>
            <?php if (!empty($galeri["deskripsi"])): ?>
                <p class="text-secondary mt-2 mb-0"><?= aman($galeri["deskripsi"]) ?></p>
            <?php endif; ?>
        </article>
    </div>
    <?php endwhile; ?>
<?php else: ?>
    <div class="col-12">
        <div class="text-center py-5 px-3 rounded-4 bg-white">
            <i class="bi bi-images text-primary" style="font-size:3rem"></i>
            <h5 class="mt-3 fw-bold">Belum ada foto galeri</h5>
            <p class="text-secondary mb-0">Dokumentasi kegiatan sekolah akan ditampilkan di sini setelah admin menambahkan foto.</p>
        </div>
    </div>
<?php endif; ?>
</div>
</div>
</section>

<?php
$daftarBerita = false;
if (isset($koneksi) && $koneksi) {
    $queryBerita = mysqli_query($koneksi, "SELECT judul, isi, gambar, tanggal_publikasi FROM tb_berita WHERE status='Terbit' AND tanggal_publikasi <= NOW() ORDER BY tanggal_publikasi DESC, id DESC LIMIT 6");
    if ($queryBerita) $daftarBerita = $queryBerita;
}
?>
<!-- PRESTASI SEKOLAH -->
<section class="section" id="prestasi">
<div class="container">
<div class="text-center mb-5">
    <span class="section-label">Pencapaian Sekolah</span>
    <h2 class="section-title">Prestasi Sekolah</h2>
    <p class="section-subtitle">Informasi pencapaian dan penghargaan yang diraih oleh peserta didik serta sekolah.</p>
</div>
<div class="row g-4">
<?php if ($daftarBerita && mysqli_num_rows($daftarBerita) > 0): ?>
    <?php while ($berita = mysqli_fetch_assoc($daftarBerita)): ?>
    <div class="col-md-4">
        <article class="card news-card h-100 border-0 shadow-sm">
            <?php if (!empty($berita["gambar"]) && is_file(__DIR__ . "/" . $berita["gambar"])): ?>
                <img src="<?= aman($berita["gambar"]) ?>" alt="<?= aman($berita["judul"]) ?>" style="width:100%;height:220px;object-fit:cover">
            <?php else: ?>
                <div class="d-flex align-items-center justify-content-center bg-light text-primary" style="height:220px"><i class="bi bi-newspaper" style="font-size:3rem"></i></div>
            <?php endif; ?>
            <div class="card-body">
                <small class="text-primary"><?= aman(date("d F Y", strtotime($berita["tanggal_publikasi"]))) ?></small>
                <h5 class="fw-bold mt-2"><?= aman($berita["judul"]) ?></h5>
                <p class="text-secondary mb-0" style="white-space:pre-line"><?= aman(mb_strimwidth($berita["isi"], 0, 180, "...", "UTF-8")) ?></p>
            </div>
        </article>
    </div>
    <?php endwhile; ?>
<?php else: ?>
    <div class="col-12"><div class="text-center py-5 px-3 rounded-4 bg-light">
        <i class="bi bi-trophy-fill text-primary" style="font-size:3rem"></i>
        <h5 class="mt-3 fw-bold">Belum ada prestasi yang ditampilkan</h5>
        <p class="text-secondary mb-0">Prestasi sekolah akan ditampilkan di sini setelah admin menambahkannya.</p>
    </div></div>
<?php endif; ?>
</div>
</div>
</section>

<!-- MEDIA PEMBELAJARAN -->
<section class="section section-light media-belajar-section" id="media-pembelajaran">
<div class="container">
    <div class="media-belajar-panel text-center">
        <div class="media-belajar-icon">
            <i class="bi bi-laptop"></i>
        </div>
        <span class="media-belajar-label">BELAJAR DIGITAL</span>
        <h2 class="media-belajar-title">Media Pembelajaran</h2>
        <p class="media-belajar-description">
            Sarana digital untuk membantu siswa memahami materi pelajaran.
        </p>
        <a href="<?= htmlspecialchars($urlMediaPembelajaran, ENT_QUOTES, "UTF-8") ?>" target="_blank" rel="noopener noreferrer"
           class="media-belajar-button">
            <i class="bi bi-box-arrow-up-right me-2"></i>Buka Media Pembelajaran
        </a>
    </div>
</div>
</section>

<!-- LOKASI -->
<section class="section" id="lokasi">
<div class="container">

<div class="text-center mb-5">
    <span class="section-label">Temukan Kami</span>
    <h2 class="section-title">Lokasi Sekolah</h2>
    <p class="section-subtitle">Informasi alamat dan lokasi SDN 1 Beririjarak.</p>
</div>

<div class="row g-4">

<div class="col-lg-5">
<div class="location-box">
    <h4 class="fw-bold mb-4">SDN 1 Beririjarak</h4>

    <p>
        <i class="bi bi-geo-alt-fill text-primary me-2"></i>
        <strong>Alamat:</strong><br>
        Desa Karang Baru, Kec. Wanasaba, Kabupaten Lombok Timur, Nusa Tenggara Barat.
    </p>

    <p>
        <i class="bi bi-building text-primary me-2"></i>
        <strong>Nama Sekolah:</strong><br>
        SDN 1 Beririjarak
    </p>

    <p class="mb-0">
        Sesuaikan alamat dengan alamat resmi sekolah.
    </p>
</div>
</div>

<div class="col-lg-7">
<div class="rounded-4 overflow-hidden h-100" style="min-height:320px">
   <iframe 
    src="https://maps.google.com/maps?q=SDN+1+BERIRIJARAK,+Desa+Beririjarak&z=17&output=embed" 
    width="100%" 
    height="400" 
    style="border:0;" 
    allowfullscreen="" 
    loading="lazy">
</iframe>
</div>
</div>

</div>
</div>
</section>

<!-- KONTAK KAMI -->
<section class="section section-light" id="kontak">
<div class="container">
    <div class="text-center mb-5">
        <span class="section-label">Hubungi Kami</span>
        <h2 class="section-title">Kontak Kami</h2>
        <p class="section-subtitle">Sampaikan pesan, kritik, atau saran kepada SDN 1 Beririjarak.</p>
    </div>
    <div class="row g-4 align-items-stretch">
        <div class="col-lg-4">
            <div class="contact-info-card h-100">
                <h4>Kontak Kami</h4>
                <p class="contact-intro">Jika memiliki pesan, kritik atau saran silakan ajukan melalui formulir pesan di samping atau hubungi sekolah melalui alamat dan email berikut.</p>
                <div class="contact-info-item">
                    <i class="bi bi-geo-alt"></i>
                    <div><strong>Alamat:</strong><span>Beririjarak RT 01/RW 01, Kecamatan Wanasaba, Kabupaten Lombok Timur, Nusa Tenggara Barat 83658</span></div>
                </div>
                <div class="contact-info-item">
                    <i class="bi bi-envelope"></i>
                    <div><strong>Email:</strong><a href="mailto:sdn1beririjarak661@gmail.com">sdn1beririjarak661@gmail.com</a></div>
                </div>
                <div class="contact-info-item">
                    <i class="bi bi-globe"></i>
                    <div><strong>Website:</strong><a href="index.php">SDN 1 Beririjarak</a></div>
                </div>
            </div>
        </div>
        <div class="col-lg-8">
            <form class="contact-form-card" id="formKontakSekolah">
                <div class="row g-3">
                    <div class="col-md-6"><input class="form-control" type="text" name="nama" placeholder="Nama Lengkap" aria-label="Nama Lengkap" required></div>
                    <div class="col-md-6"><input class="form-control" type="email" name="email" placeholder="Email" aria-label="Email" required></div>
                    <div class="col-12"><input class="form-control" type="text" name="judul" placeholder="Judul" aria-label="Judul" required></div>
                    <div class="col-md-6">
                        <select class="form-select" name="peran" aria-label="Saya adalah" required>
                            <option value="" selected disabled>Saya adalah</option>
                            <option>Siswa</option><option>Orang Tua/Wali</option><option>Guru</option><option>Alumni</option><option>Masyarakat</option><option>Lainnya</option>
                        </select>
                    </div>
                    <div class="col-md-6"><input class="form-control" type="tel" name="telepon" placeholder="No. HP (opsional)" aria-label="No. HP"></div>
                    <div class="col-12"><textarea class="form-control" name="pesan" rows="4" placeholder="Pesan" aria-label="Pesan" required></textarea></div>
                    <div class="col-12 text-center">
                        <button class="btn btn-primary contact-submit" type="submit">Kirim</button>
                        <p class="contact-note mt-2 mb-0">Tombol Kirim akan membuka aplikasi email pada perangkat Anda.</p>
                    </div>
                </div>
            </form>
        </div>
    </div>
</div>
</section>

<!-- FOOTER -->
<footer class="footer">
<div class="container">

<div class="row g-4">

<div class="col-lg-5">
    <h5 class="fw-bold d-flex align-items-center gap-2">
        <img src="logo.jpeg" alt="Logo Sekolah" class="footer-logo">
        <span>SDN 1 BERIRIJARAK</span>
    </h5>

    <p class="mt-3" style="color:#d1fae5;line-height:1.8">
        Website resmi sebagai sarana informasi sekolah,
        kegiatan pendidikan, dan media pembelajaran.
    </p>
</div>

<div class="col-6 col-lg-3">
    <h6 class="fw-bold mb-3">Menu Utama</h6>
    <p><a href="#beranda">Beranda</a></p>
    <p><a href="#profil">Profil Sekolah</a></p>
    <p><a href="#visi-misi">Visi dan Misi</a></p>
    <p><a href="#akademik">Akademik</a></p>
</div>

<div class="col-6 col-lg-4">
    <h6 class="fw-bold mb-3">Informasi</h6>
    <p><a href="#berita">Berita Sekolah</a></p>
    <p><a href="#media-pembelajaran">Media Pembelajaran</a></p>
    <p><a href="#lokasi">Lokasi Sekolah</a></p>
    <p><a href="login.php">Login</a></p>
    <p><i class="bi bi-envelope me-2"></i><a href="mailto:sdn1beririjarak661@gmail.com">sdn1beririjarak661@gmail.com</a></p>
</div>

</div>

<div class="footer-bottom text-center">
    &copy; 2026 KKN Desa Beririjarak 28 Universitas Hamzanwadi. Semua hak dilindungi.
</div>

</div>
</footer>

<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js"></script>

<script>

// Form kontak menyiapkan pesan melalui aplikasi email perangkat.
const formKontakSekolah = document.getElementById("formKontakSekolah");
if (formKontakSekolah) {
    formKontakSekolah.addEventListener("submit", function (event) {
        event.preventDefault();
        const data = new FormData(formKontakSekolah);
        const subject = encodeURIComponent("[Website SDN 1 Beririjarak] " + data.get("judul"));
        const body = encodeURIComponent(
            "Nama: " + data.get("nama") + "\n" +
            "Email: " + data.get("email") + "\n" +
            "Saya adalah: " + data.get("peran") + "\n" +
            "No. HP: " + (data.get("telepon") || "-") + "\n\n" +
            "Pesan:\n" + data.get("pesan")
        );
        window.location.href = "mailto:sdn1beririjarak661@gmail.com?subject=" + subject + "&body=" + body;
    });
}

// SLIDER GURU
const guruTrack = document.getElementById("guruTrack");
const guruCounter = document.getElementById("guruCounter");
const guruPrev = document.getElementById("guruPrev");
const guruNext = document.getElementById("guruNext");

let posisiGuru = 0;

function jumlahGuruTerlihat() {
    if (window.innerWidth <= 575) return 1;
    if (window.innerWidth <= 991) return 2;
    return 3;
}

function geserGuru(arah) {
    if (!guruTrack || !guruCounter || !guruPrev || !guruNext) return;

    const semuaGuru = guruTrack.querySelectorAll(".guru-item");
    const terlihat = jumlahGuruTerlihat();

    if (semuaGuru.length === 0) return;

    const maksimal = Math.max(0, semuaGuru.length - terlihat);
    posisiGuru += arah;
    posisiGuru = Math.max(0, Math.min(posisiGuru, maksimal));

    const lebarItem = semuaGuru[0].getBoundingClientRect().width;
    const gayaTrack = window.getComputedStyle(guruTrack);
    const jarak = parseFloat(gayaTrack.columnGap) || 0;

    guruTrack.style.transform = `translateX(-${posisiGuru * (lebarItem + jarak)}px)`;
    guruCounter.textContent =
        `${posisiGuru + 1}–${Math.min(posisiGuru + terlihat, semuaGuru.length)} dari ${semuaGuru.length} guru`;

    guruPrev.disabled = posisiGuru === 0;
    guruNext.disabled = posisiGuru === maksimal;
}

window.addEventListener("resize", function () {
    posisiGuru = 0;
    geserGuru(0);
});

// TUTUP NAVBAR HP SETELAH MEMILIH MENU
document.querySelectorAll("#menuUtama .nav-link:not(.dropdown-toggle)")
.forEach(function (link) {
    link.addEventListener("click", function () {
        const menu = document.getElementById("menuUtama");

        if (window.innerWidth < 992 && menu.classList.contains("show")) {
            bootstrap.Collapse.getOrCreateInstance(menu).hide();
        }
    });
});

// FUNGSI ANIMASI KLIK PADA KOTAK STATISTIK
function cardClick(element) {
    element.classList.add('clicked');
    setTimeout(() => {
        element.classList.remove('clicked');
    }, 250);
}

// FUNGSI SLOW-MOTION IN KETIKA DI-SCROLL
const observerOptions = {
    root: null,
    rootMargin: '0px',
    threshold: 0.15
};

const observer = new IntersectionObserver((entries, observer) => {
    entries.forEach(entry => {
        if (entry.isIntersecting) {
            entry.target.classList.add('muncul');
            observer.unobserve(entry.target);
        }
    });
}, observerOptions);

document.querySelectorAll('.stat-card-animate').forEach(card => {
    observer.observe(card);
});

document.querySelectorAll('.sambutan-photo-animate').forEach(photo => {
    observer.observe(photo);
});

// Animasi visi dan misi: setiap bagian muncul satu per satu saat digulir.
document.querySelectorAll('#visi-misi .vm-reveal').forEach(item => {
    observer.observe(item);
});

// Klik setiap nilai CIKAL untuk menampilkan penjelasannya.
const vmValueButtons = document.querySelectorAll('.vm-value-button');
const vmValueDetail = document.getElementById('vmValueDetail');
const vmValueDetailTitle = document.getElementById('vmValueDetailTitle');
const vmValueDetailText = document.getElementById('vmValueDetailText');
const vmValueDetailIcon = document.getElementById('vmValueDetailIcon');

vmValueButtons.forEach(button => {
    button.addEventListener('click', () => {
        vmValueButtons.forEach(item => {
            item.classList.remove('active');
            item.setAttribute('aria-pressed', 'false');
        });

        button.classList.add('active');
        button.setAttribute('aria-pressed', 'true');
        vmValueDetailTitle.textContent = button.dataset.title;
        vmValueDetailText.textContent = button.dataset.description;
        vmValueDetailIcon.className = 'bi ' + button.dataset.icon;

        // Ulangi animasi panel setiap nilai dipilih.
        vmValueDetail.hidden = true;
        void vmValueDetail.offsetWidth;
        vmValueDetail.hidden = false;
    });
});

geserGuru(0);

/* Perbaikan tombol tutup modal fasilitas: event global agar selalu tertangkap */
document.addEventListener("click", function (event) {
    const tombolTutup = event.target.closest(".modal .btn-close[data-bs-dismiss='modal']");
    if (!tombolTutup) return;
    const modalElement = tombolTutup.closest(".modal");
    if (!modalElement) return;
    event.preventDefault();
    event.stopPropagation();
    if (window.bootstrap && bootstrap.Modal) {
        bootstrap.Modal.getOrCreateInstance(modalElement).hide();
    } else {
        modalElement.classList.remove("show");
        modalElement.style.display = "none";
        modalElement.setAttribute("aria-hidden", "true");
        document.body.classList.remove("modal-open");
        document.querySelectorAll(".modal-backdrop").forEach(backdrop => backdrop.remove());
    }
}, true);

</script>

<!-- MODAL PERBESAR FOTO KEPALA SEKOLAH -->
<div class="modal fade foto-kepsek-modal" id="fotoKepsekModal" tabindex="-1" aria-labelledby="fotoKepsekModalLabel" aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered modal-xl">
        <div class="modal-content">
            <div class="modal-body position-relative">
                <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Tutup"></button>
                <img src="kepsek.jpeg" alt="Foto Kepala SD Negeri 1 Beririjarak ukuran besar">
            </div>
        </div>
    </div>
</div>

</body>
</html>