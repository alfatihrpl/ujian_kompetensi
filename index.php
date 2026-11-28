<?php
require __DIR__ . '/config/database.php';

$hasilRingkasan = mysqli_query(
    $koneksi,
    "SELECT
        (SELECT COUNT(*) FROM kapal WHERE status = 'aktif') AS kapal_aktif,
        (SELECT COUNT(*) FROM jadwal
         WHERE tanggal >= DATE_FORMAT(CURDATE(), '%Y-%m-01')
           AND tanggal < DATE_FORMAT(DATE_ADD(CURDATE(), INTERVAL 1 MONTH), '%Y-%m-01')
        ) AS jadwal_bulan_ini"
);

$ringkasan = null;
$errorRingkasan = '';
if ($hasilRingkasan) {
    $ringkasan = mysqli_fetch_assoc($hasilRingkasan);
    if (!$ringkasan) {
        $errorRingkasan = 'Data ringkasan tidak dapat dibaca.';
    }
} else {
    $errorRingkasan = mysqli_error($koneksi);
}

$judul = 'Dashboard';
$halaman = 'dashboard';
require __DIR__ . '/partials/header.php';
?>

<div style="
    background: linear-gradient(135deg, #0b1f3a, #162f50);
    color: white;
    padding: 25px 30px;
    border-radius: 12px;
    margin-bottom: 25px;
    box-shadow: 0 4px 12px rgba(0, 0, 0, 0.15);
">

    <h2 style="
        font-size: 28px;
        font-weight: bold;
        margin-bottom: 8px;
    ">
        Dashboard
    </h2>

    <p style="
        font-size: 15px;
        color: #cbd5e1;
        margin-bottom: 0;
    ">
        Selamat datang di aplikasi manajemen jadwal kapal skanpat.
    </p>

</div>


<?php if ($errorRingkasan !== ''): ?>
  <div class="alert alert-danger">
    <strong>Ringkasan belum bisa ditampilkan.</strong>
    <div class="small mt-1"><?= htmlspecialchars($errorRingkasan, ENT_QUOTES, 'UTF-8') ?></div>
  </div>
<?php else: ?>
  <div class="row g-3">
    <div class="col-md-6">
      <div class="card text-bg-primary h-100">
        <div class="card-body">
          <div class="text-uppercase small opacity-75">Kapal Aktif</div>
          <div class="display-6 fw-bold"><?= number_format((int) $ringkasan['kapal_aktif'], 0, ',', '.') ?></div>
          <div class="small opacity-75">Jumlah kapal dengan status aktif</div>
        </div>
      </div>
    </div>
    <div class="col-md-6">
      <div class="card text-bg-warning h-100">
        <div class="card-body">
          <div class="text-uppercase small">Jadwal Bulan Ini</div>
          <div class="display-6 fw-bold"><?= number_format((int) $ringkasan['jadwal_bulan_ini'], 0, ',', '.') ?></div>
          <div class="small">Jumlah jadwal di bulan november</div>
        </div>
      </div>
    </div>
  </div>
<?php endif; ?>

<div class="d-flex flex-wrap gap-2 mt-4">
  <a class="btn btn-primary" href="jadwal.php">Kelola Jadwal</a>
  <a class="btn btn-outline-primary" href="kapal.php">Kelola Kapal</a>
  <a class="btn btn-outline-secondary" href="laporan_jadwal.php">Lihat Laporan</a>
</div>

<?php require __DIR__ . '/partials/footer.php'; ?>
