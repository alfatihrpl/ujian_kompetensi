<?php
require __DIR__ . '/config/database.php';

$hasil = mysqli_query(
    $koneksi,
    'SELECT
    jadwal.id_jadwal, jadwal.tanggal,
    jadwal.asal,
    jadwal.tujuan,
    jadwal.jam_berangkat,
    jadwal.jam_tiba,
    jadwal.harga,
    jadwal.status,
    kapal.nama_kapal
FROM jadwal
INNER JOIN kapal
    ON kapal.id_kapal = jadwal.id_kapal
WHERE MONTH(jadwal.tanggal) = 11
ORDER BY
    jadwal.tanggal DESC,
    jadwal.jam_berangkat DESC,
    jadwal.id_jadwal DESC;'
);
$errorJadwal = $hasil ? '' : mysqli_error($koneksi);
$daftar = [];
if ($hasil) {
    while ($baris = mysqli_fetch_assoc($hasil)) {
        $daftar[] = $baris;
    }
}

$statusPesan = $_GET['status'] ?? '';
$judul = 'Daftar Jadwal';
$halaman = 'jadwal';
require __DIR__ . '/partials/header.php';
?>

<div class="d-flex flex-wrap justify-content-between align-items-center gap-2 mb-3">
  <div>
    <h1 class="h3 mb-1">Daftar Jadwal</h1>
    <p class="text-secondary mb-0">Jadwal keberangkatan kapal.</p>
  </div>
  <a class="btn btn-primary" href="jadwal_tambah.php">+ Tambah Jadwal</a>
</div>

<?php if ($statusPesan === 'simpan'): ?>
  <div class="alert alert-success">Jadwal berhasil disimpan.</div>
<?php endif; ?>

<?php if ($errorJadwal !== ''): ?>
  <div class="alert alert-danger">
    <strong>Daftar jadwal belum bisa ditampilkan.</strong>
    <div class="small mt-1"><?= htmlspecialchars($errorJadwal, ENT_QUOTES, 'UTF-8') ?></div>
  </div>
<?php else: ?>
  <div class="card">
    <div class="table-responsive">
      <table class="table table-hover mb-0">
        <thead class="table-light">
          <tr>
            <th>Kapal</th>
            <th>Tanggal</th>
            <th>Asal</th>
            <th>Tujuan</th>
            <th>Berangkat</th>
            <th>Tiba</th>
            <th class="text-end">Harga</th>
            <th>Status</th>
            <th>Aksi</th>
          </tr>
        </thead>
        <tbody>
          <?php if (!$daftar): ?>
            <tr><td colspan="9" class="text-center text-secondary py-4">Belum ada jadwal.</td></tr>
          <?php else: ?>
            <?php foreach ($daftar as $j): ?>
              <tr>
                <td><?= htmlspecialchars($j['nama_kapal'], ENT_QUOTES, 'UTF-8') ?></td>
                <td><?= htmlspecialchars(date('d/m/Y', strtotime($j['tanggal'])), ENT_QUOTES, 'UTF-8') ?></td>
                <td><?= htmlspecialchars($j['asal'], ENT_QUOTES, 'UTF-8') ?></td>
                <td><?= htmlspecialchars($j['tujuan'], ENT_QUOTES, 'UTF-8') ?></td>
                <td><?= htmlspecialchars(substr($j['jam_berangkat'], 0, 5), ENT_QUOTES, 'UTF-8') ?></td>
                <td><?= htmlspecialchars(substr($j['jam_tiba'], 0, 5), ENT_QUOTES, 'UTF-8') ?></td>
                <td class="text-end">Rp <?= number_format((float) $j['harga'], 0, ',', '.') ?></td>
                <td><?= htmlspecialchars(ucfirst($j['status']), ENT_QUOTES, 'UTF-8') ?></td>
                <td>
                  <a class="btn btn-sm btn-outline-primary"
                     href="jadwal_detail.php?id=<?= (int) $j['id_jadwal'] ?>">Detail</a>
                </td>
              </tr>
            <?php endforeach; ?>
          <?php endif; ?>
        </tbody>
      </table>
    </div>
  </div>
<?php endif; ?>

<?php require __DIR__ . '/partials/footer.php'; ?>
