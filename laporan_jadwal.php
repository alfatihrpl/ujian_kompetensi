<?php
require __DIR__ . '/config/database.php';

$errors = [];
$filterValue = $_GET['id_kapal'] ?? '';
$filterRaw = is_string($filterValue) ? trim($filterValue) : '';
$idKapal = null;

if (!is_string($filterValue)) {
    $errors[] = 'Filter kapal tidak valid.';
} elseif ($filterRaw !== '') {
    $nilaiFilter = filter_var($filterRaw, FILTER_VALIDATE_INT);
    if ($nilaiFilter === false || $nilaiFilter < 1) {
        $errors[] = 'Filter kapal tidak valid.';
    } else {
        $idKapal = $nilaiFilter;
    }
}

$hasilKapal = mysqli_query($koneksi, 'SELECT id_kapal, nama_kapal FROM kapal ORDER BY nama_kapal');
$daftarKapal = [];
if ($hasilKapal) {
    while ($kapal = mysqli_fetch_assoc($hasilKapal)) {
        $daftarKapal[] = $kapal;
    }
} else {
    $errors[] = 'Daftar kapal tidak dapat dibaca: ' . mysqli_error($koneksi);
}

$daftarJadwal = [];
$totalPendapatan = '0.00';
if (!$errors) {
    $sqlJadwal = 'SELECT j.id_jadwal, j.tanggal, j.asal, j.tujuan, j.jam_berangkat,
                         j.jam_tiba, j.harga, j.status, k.nama_kapal
                  FROM jadwal AS j
                  INNER JOIN kapal AS k ON k.id_kapal = j.id_kapal';
    $sqlTotal = 'SELECT COALESCE(SUM(harga), 0) AS total FROM jadwal';

    if ($idKapal !== null) {
        $sqlJadwal .= ' WHERE j.id_kapal = ? ORDER BY j.tanggal DESC, j.jam_berangkat DESC';
        $stmtJadwal = mysqli_prepare($koneksi, $sqlJadwal);
        $stmtTotal = mysqli_prepare($koneksi, $sqlTotal . ' WHERE id_kapal = ?');

        if (!$stmtJadwal || !$stmtTotal) {
            $errors[] = 'Query laporan gagal disiapkan: ' . mysqli_error($koneksi);
            if ($stmtJadwal) {
                mysqli_stmt_close($stmtJadwal);
            }
            if ($stmtTotal) {
                mysqli_stmt_close($stmtTotal);
            }
        } else {
            mysqli_stmt_bind_param($stmtJadwal, 'i', $idKapal);
            mysqli_stmt_bind_param($stmtTotal, 'i', $idKapal);

            if (!mysqli_stmt_execute($stmtJadwal)) {
                $errors[] = 'Daftar laporan gagal dibaca: ' . mysqli_stmt_error($stmtJadwal);
            } else {
                $hasilJadwal = mysqli_stmt_get_result($stmtJadwal);
                if ($hasilJadwal) {
                    while ($baris = mysqli_fetch_assoc($hasilJadwal)) {
                        $daftarJadwal[] = $baris;
                    }
                } else {
                    $errors[] = 'Daftar laporan gagal dibaca: ' . mysqli_stmt_error($stmtJadwal);
                }
            }

            if (!mysqli_stmt_execute($stmtTotal)) {
                $errors[] = 'Total pendapatan gagal dihitung: ' . mysqli_stmt_error($stmtTotal);
            } else {
                $hasilTotal = mysqli_stmt_get_result($stmtTotal);
                if ($hasilTotal) {
                    $barisTotal = mysqli_fetch_assoc($hasilTotal);
                    $totalPendapatan = $barisTotal['total'] ?? '0.00';
                } else {
                    $errors[] = 'Total pendapatan gagal dihitung: ' . mysqli_stmt_error($stmtTotal);
                }
            }

            mysqli_stmt_close($stmtJadwal);
            mysqli_stmt_close($stmtTotal);
        }
    } else {
        $hasilJadwal = mysqli_query(
            $koneksi,
            $sqlJadwal . ' ORDER BY j.tanggal DESC, j.jam_berangkat DESC'
        );
        if (!$hasilJadwal) {
            $errors[] = 'Daftar laporan gagal dibaca: ' . mysqli_error($koneksi);
        } else {
            while ($baris = mysqli_fetch_assoc($hasilJadwal)) {
                $daftarJadwal[] = $baris;
            }
        }

        $hasilTotal = mysqli_query($koneksi, $sqlTotal);
        if (!$hasilTotal) {
            $errors[] = 'Total pendapatan gagal dihitung: ' . mysqli_error($koneksi);
        } else {
            $barisTotal = mysqli_fetch_assoc($hasilTotal);
            $totalPendapatan = $barisTotal['total'] ?? '0.00';
        }
    }
}

$judul = 'Laporan Jadwal';
$halaman = 'laporan';
require __DIR__ . '/partials/header.php';
?>

<style>
@media print {
  nav, footer, .no-print { display: none !important; }
  main.container { width: 100%; max-width: none; padding: 0 !important; }
}
</style>

<div class="d-flex flex-wrap justify-content-between align-items-center gap-2 mb-3">
  <div>
    <h1 class="h3 mb-1">Laporan Jadwal</h1>
    <p class="text-secondary mb-0">Daftar jadwal dan total pendapatan.</p>
  </div>
  <button class="btn btn-outline-primary no-print" type="button" onclick="window.print()">Cetak</button>
</div>

<form method="get" class="card card-body mb-3 no-print">
  <div class="row g-2 align-items-end">
    <div class="col-md-8">
      <label class="form-label" for="id_kapal">Filter Kapal</label>
      <select class="form-select" id="id_kapal" name="id_kapal">
        <option value="">Semua kapal</option>
        <?php foreach ($daftarKapal as $kapal): ?>
          <option value="<?= (int) $kapal['id_kapal'] ?>"
            <?= $idKapal === (int) $kapal['id_kapal'] ? 'selected' : '' ?>>
            <?= htmlspecialchars($kapal['nama_kapal'], ENT_QUOTES, 'UTF-8') ?>
          </option>
        <?php endforeach; ?>
      </select>
    </div>
    <div class="col-md-4 d-flex gap-2">
      <button class="btn btn-primary" type="submit">Terapkan</button>
      <a class="btn btn-outline-secondary" href="laporan_jadwal.php">Reset</a>
    </div>
  </div>
</form>

<?php foreach ($errors as $error): ?>
  <div class="alert alert-danger"><?= htmlspecialchars($error, ENT_QUOTES, 'UTF-8') ?></div>
<?php endforeach; ?>

<?php if (!$errors): ?>
  <div class="alert alert-info">
    Total pendapatan jadwal terpilih:
    <strong>Rp <?= number_format((float) $totalPendapatan, 0, ',', '.') ?></strong>
  </div>

  <div class="card">
    <div class="table-responsive">
      <table class="table table-hover mb-0">
        <thead class="table-light">
          <tr>
            <th>Tanggal</th>
            <th>Kapal</th>
            <th>Asal</th>
            <th>Tujuan</th>
            <th>Berangkat</th>
            <th>Tiba</th>
            <th class="text-end">Harga</th>
            <th>Status</th>
          </tr>
        </thead>
        <tbody>
          <?php if (!$daftarJadwal): ?>
            <tr><td colspan="8" class="text-center text-secondary py-4">Tidak ada jadwal untuk filter ini.</td></tr>
          <?php else: ?>
            <?php foreach ($daftarJadwal as $j): ?>
              <tr>
                <td><?= htmlspecialchars(date('d/m/Y', strtotime($j['tanggal'])), ENT_QUOTES, 'UTF-8') ?></td>
                <td><?= htmlspecialchars($j['nama_kapal'], ENT_QUOTES, 'UTF-8') ?></td>
                <td><?= htmlspecialchars($j['asal'], ENT_QUOTES, 'UTF-8') ?></td>
                <td><?= htmlspecialchars($j['tujuan'], ENT_QUOTES, 'UTF-8') ?></td>
                <td><?= htmlspecialchars(substr($j['jam_berangkat'], 0, 5), ENT_QUOTES, 'UTF-8') ?></td>
                <td><?= htmlspecialchars(substr($j['jam_tiba'], 0, 5), ENT_QUOTES, 'UTF-8') ?></td>
                <td class="text-end">Rp <?= number_format((float) $j['harga'], 0, ',', '.') ?></td>
                <td><?= htmlspecialchars(ucfirst($j['status']), ENT_QUOTES, 'UTF-8') ?></td>
              </tr>
            <?php endforeach; ?>
          <?php endif; ?>
        </tbody>
      </table>
    </div>
  </div>
<?php endif; ?>

<?php require __DIR__ . '/partials/footer.php'; ?>
