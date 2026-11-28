<?php
require __DIR__ . '/config/database.php';

$idRaw = $_GET['id'] ?? '';
$idJadwal = is_string($idRaw) ? filter_var($idRaw, FILTER_VALIDATE_INT) : false;
$jadwal = null;
$errorJadwal = '';

if ($idJadwal === false || $idJadwal === null || $idJadwal < 1) {
    http_response_code(400);
    $errorJadwal = 'ID jadwal tidak valid.';
} else {
    $stmt = mysqli_prepare(
        $koneksi,
        'SELECT j.id_jadwal, j.tanggal, j.asal, j.tujuan, j.jam_berangkat,
                j.jam_tiba, j.harga, j.status, k.kode_kapal, k.nama_kapal
         FROM jadwal AS j
         INNER JOIN kapal AS k ON k.id_kapal = j.id_kapal
         WHERE j.id_jadwal = ?'
    );
    if (!$stmt) {
        $errorJadwal = mysqli_error($koneksi);
    } else {
        mysqli_stmt_bind_param($stmt, 'i', $idJadwal);
        if (!mysqli_stmt_execute($stmt)) {
            $errorJadwal = mysqli_stmt_error($stmt);
        } else {
            $hasil = mysqli_stmt_get_result($stmt);
            if ($hasil) {
                $jadwal = mysqli_fetch_assoc($hasil);
            } else {
                $errorJadwal = mysqli_stmt_error($stmt);
            }
        }
        mysqli_stmt_close($stmt);
    }

    if (!$jadwal && $errorJadwal === '') {
        http_response_code(404);
        $errorJadwal = 'Jadwal tidak ditemukan.';
    }
}

$judul = 'Detail Jadwal';
$halaman = 'jadwal';
require __DIR__ . '/partials/header.php';
?>

<div class="d-flex justify-content-between align-items-center gap-2 mb-3">
  <h1 class="h3 mb-0">Detail Jadwal</h1>
  <a class="btn btn-outline-secondary" href="jadwal.php">Kembali ke Jadwal</a>
</div>

<?php if ($errorJadwal !== ''): ?>
  <div class="alert alert-danger"><?= htmlspecialchars($errorJadwal, ENT_QUOTES, 'UTF-8') ?></div>
<?php elseif ($jadwal): ?>
    <div class="card">
        <div class="card-body"></div>
            <table class="table table-bordered mb-0">
                <tbody>
                    <tr>
                        <th scope="row">ID Jadwal</th>
                        <td><?= htmlspecialchars($jadwal['id_jadwal'], ENT_QUOTES, 'UTF-8') ?></td>
                    </tr>
                    <tr>
                        <th scope="row">Kapal</th>
                        <td><?= htmlspecialchars($jadwal['kode_kapal'] . ' - ' . $jadwal['nama_kapal'], ENT_QUOTES, 'UTF-8') ?></td>
                    </tr>
                    <tr>
                        <th scope="row">Tanggal</th>
                        <td><?= htmlspecialchars($jadwal['tanggal'], ENT_QUOTES, 'UTF-8') ?></td>
                    </tr>
                    <tr>
                        <th scope="row">Asal</th>
                        <td><?= htmlspecialchars($jadwal['asal'], ENT_QUOTES, 'UTF-8') ?></td>
                    </tr>
                    <tr>
                        <th scope="row">Tujuan</th>
                        <td><?= htmlspecialchars($jadwal['tujuan'], ENT_QUOTES, 'UTF-8') ?></td>
                    </tr>
                    <tr>
                        <th scope="row">Jam Berangkat</th>
                        <td><?= htmlspecialchars($jadwal['jam_berangkat'], ENT_QUOTES, 'UTF-8') ?></td>
                    </tr>
                    <tr>
                        <th scope="row">Jam Tiba</th>
                        <td><?= htmlspecialchars($jadwal['jam_tiba'], ENT_QUOTES, 'UTF-8') ?></td>
                    </tr>
                    <tr>
                        <th scope="row">Harga</th>
                        <td>Rp <?= number_format((float) $jadwal['harga'], 2, ',', '.') ?></td>
                    </tr>
                    <tr>
                        <th scope="row">Status</th>
                        <td><?= htmlspecialchars(ucfirst($jadwal['status']), ENT_QUOTES, 'UTF-8') ?></td>
                    </tr>
                </tbody>
            </table>
  </div>
<?php endif; ?>

<?php require __DIR__ . '/partials/footer.php'; ?>
