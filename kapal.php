<?php
// ============================================================
// ujian_kompetensi/kapal.php
// Daftar dan pengelolaan master kapal.
// ============================================================

require __DIR__ . '/config/database.php';

$cariRaw = $_GET['cari'] ?? '';
$cari = is_string($cariRaw) ? trim($cariRaw) : '';
$errorTabel = '';

if ($cari !== '') {
    $stmt = mysqli_prepare(
        $koneksi,
        'SELECT id_kapal, kode_kapal, nama_kapal, jenis, kapasitas, status
         FROM kapal
         WHERE kode_kapal LIKE ? OR nama_kapal LIKE ?
         ORDER BY kode_kapal'
    );

    if (!$stmt) {
        $errorTabel = mysqli_error($koneksi);
        $hasil = false;
    } else {
        $kataKunci = '%' . $cari . '%';
        mysqli_stmt_bind_param($stmt, 'ss', $kataKunci, $kataKunci);
        if (!mysqli_stmt_execute($stmt)) {
            $errorTabel = mysqli_stmt_error($stmt);
            $hasil = false;
        } else {
            $hasil = mysqli_stmt_get_result($stmt);
            if (!$hasil) {
                $errorTabel = mysqli_stmt_error($stmt);
            }
        }
        mysqli_stmt_close($stmt);
    }
} else {
    $hasil = mysqli_query(
        $koneksi,
        'SELECT id_kapal, kode_kapal, nama_kapal, jenis, kapasitas, status
         FROM kapal
         ORDER BY kode_kapal'
    );

    if (!$hasil) {
        $errorTabel = mysqli_error($koneksi);
    }
}

$daftar = [];
if ($hasil) {
    while ($baris = mysqli_fetch_assoc($hasil)) {
        $daftar[] = $baris;
    }
}

$status = $_GET['status'] ?? '';

$judul   = 'Daftar Kapal';
$halaman = 'kapal';
require __DIR__ . '/partials/header.php';
?>

<div class="d-flex flex-wrap justify-content-between align-items-center gap-2 mb-3">
  <div>
    <span class="badge text-bg-success mb-2">Disediakan lengkap</span>
    <h1 class="h3 mb-1">Daftar Kapal</h1>
    <p class="text-secondary mb-0">Tabel master &middot; database <code>penjadwalan_kapal</code></p>
  </div>
  <div class="d-flex gap-2">
    <a class="btn btn-outline-primary" href="jadwal.php">Ke Jadwal</a>
    <a class="btn btn-primary" href="kapal_tambah.php">+ Tambah Kapal</a>
  </div>
</div>

<?php if ($errorTabel !== ''): ?>
  <div class="alert alert-danger">
    <strong>Tabel kapal belum bisa dibaca.</strong>
    <div class="small mt-1">Pesan MySQL: <?= htmlspecialchars($errorTabel, ENT_QUOTES, 'UTF-8') ?></div>
  </div>
<?php endif; ?>

<?php if (in_array($status, ['simpan', 'ubah', 'hapus'], true)): ?>
  <div class="alert alert-success">
    <?php if ($status === 'simpan'): ?>
      Data kapal berhasil ditambahkan.
    <?php elseif ($status === 'ubah'): ?>
      Data kapal berhasil diperbarui.
    <?php else: ?>
      Data kapal berhasil dihapus
    <?php endif; ?>
  </div>
<?php endif; ?>

<div class="card mb-4">
  <div class="card-body">
    <form method="get" action="kapal.php" class="row g-2">
      <div class="col-md-8">
        <input class="form-control" type="text" name="cari"
               value="<?= htmlspecialchars($cari) ?>"
               placeholder="Cari kode atau nama kapal...">
      </div>
      <div class="col-md-4 d-flex gap-2">
        <button class="btn btn-primary" type="submit">Cari</button>
        <?php if ($cari !== ''): ?>
          <a class="btn btn-outline-secondary" href="kapal.php">Reset</a>
        <?php endif; ?>
      </div>
    </form>
  </div>
</div>

<div class="card">
  <div class="table-responsive">
    <table class="table table-hover mb-0">
      <thead class="table-light">
        <tr>
          <th>Kode</th>
          <th>Nama Kapal</th>
          <th>Jenis</th>
          <th class="text-end">Kapasitas</th>
          <th>Status</th>
          <th class="text-end">Aksi</th>
        </tr>
      </thead>
      <tbody>
        <?php if (count($daftar) === 0): ?>
          <tr>
            <td colspan="6" class="text-center text-secondary py-4">
              <?= $cari !== '' ? 'Tidak ada kapal yang cocok.' : 'Belum ada kapal.' ?>
            </td>
          </tr>
        <?php else: ?>
          <?php foreach ($daftar as $k): ?>
            <tr>
              <td><code><?= htmlspecialchars($k['kode_kapal'], ENT_QUOTES, 'UTF-8') ?></code></td>
              <td><?= htmlspecialchars($k['nama_kapal'], ENT_QUOTES, 'UTF-8') ?></td>
              <td><?= htmlspecialchars($k['jenis'], ENT_QUOTES, 'UTF-8') ?></td>
              <td class="text-end"><?= number_format((int) $k['kapasitas'], 0, ',', '.') ?></td>
              <td>
                <?php if ($k['status'] === 'aktif'): ?>
                  <span class="badge text-bg-success">Aktif</span>
                <?php elseif ($k['status'] === 'perbaikan'): ?>
                  <span class="badge text-bg-warning text-dark">Perbaikan</span>
                <?php else: ?>
                  <span class="badge text-bg-secondary">Nonaktif</span>
                <?php endif; ?>
              </td>
              <td class="text-end">
                <a class="btn btn-sm btn-outline-primary"
                   href="kapal_edit.php?id=<?= (int) $k['id_kapal'] ?>">Edit</a>
                <a class="btn btn-sm btn-outline-danger"
                   href="kapal_hapus.php?id=<?= (int) $k['id_kapal'] ?>">Hapus</a>
              </td>
            </tr>
          <?php endforeach; ?>
        <?php endif; ?>
      </tbody>
    </table>
  </div>
</div>

<?php require __DIR__ . '/partials/footer.php'; ?>
