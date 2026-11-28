<?php
require __DIR__ . '/config/database.php';

$idRaw = $_SERVER['REQUEST_METHOD'] === 'POST'
    ? ($_POST['id_kapal'] ?? '')
    : ($_GET['id'] ?? '');
$idKapal = is_string($idRaw) || is_int($idRaw)
    ? filter_var($idRaw, FILTER_VALIDATE_INT)
    : false;
$errors = [];
$kapal = null;

if ($idKapal === false || $idKapal === null || $idKapal < 1) {
    http_response_code(400);
    $errors[] = 'ID kapal tidak valid.';
} else {
    $stmtKapal = mysqli_prepare(
        $koneksi,
        'SELECT id_kapal, kode_kapal, nama_kapal FROM kapal WHERE id_kapal = ?'
    );
    if (!$stmtKapal) {
        $errors[] = 'Data kapal gagal dibaca: ' . mysqli_error($koneksi);
    } else {
        mysqli_stmt_bind_param($stmtKapal, 'i', $idKapal);
        if (!mysqli_stmt_execute($stmtKapal)) {
            $errors[] = 'Data kapal gagal dibaca: ' . mysqli_stmt_error($stmtKapal);
        } else {
            $hasilKapal = mysqli_stmt_get_result($stmtKapal);
            if ($hasilKapal) {
                $kapal = mysqli_fetch_assoc($hasilKapal);
            } else {
                $errors[] = 'Data kapal gagal dibaca: ' . mysqli_stmt_error($stmtKapal);
            }
        }
        mysqli_stmt_close($stmtKapal);
    }

    if (!$kapal && !$errors) {
        http_response_code(404);
        $errors[] = 'Kapal tidak ditemukan.';
    }
}

if ($_SERVER['REQUEST_METHOD'] === 'POST' && $kapal && !$errors) {
    $stmtCount = mysqli_prepare($koneksi, 'SELECT COUNT(*) AS total FROM jadwal WHERE id_kapal = ?');
    if (!$stmtCount) {
        $errors[] = 'Pemeriksaan jadwal gagal: ' . mysqli_error($koneksi);
    } else {
        mysqli_stmt_bind_param($stmtCount, 'i', $idKapal);
        if (!mysqli_stmt_execute($stmtCount)) {
            $errors[] = 'Pemeriksaan jadwal gagal: ' . mysqli_stmt_error($stmtCount);
        } else {
            $hasilCount = mysqli_stmt_get_result($stmtCount);
            $barisCount = $hasilCount ? mysqli_fetch_assoc($hasilCount) : false;
            if (!$barisCount) {
                $errors[] = 'Jumlah jadwal kapal gagal dibaca.';
            } elseif ((int) $barisCount['total'] > 0) {
                $errors[] = 'Kapal tidak dapat dihapus karena sudah digunakan pada jadwal.';
            }
        }
        mysqli_stmt_close($stmtCount);
    }

    if (!$errors) {
        $stmtHapus = mysqli_prepare($koneksi, 'DELETE FROM kapal WHERE id_kapal = ?');
        if (!$stmtHapus) {
            $errors[] = 'Penghapusan kapal gagal disiapkan: ' . mysqli_error($koneksi);
        } else {
            mysqli_stmt_bind_param($stmtHapus, 'i', $idKapal);
            if (!mysqli_stmt_execute($stmtHapus)) {
                $errors[] = 'Penghapusan kapal gagal: ' . mysqli_stmt_error($stmtHapus);
            } elseif (mysqli_stmt_affected_rows($stmtHapus) !== 1) {
                $errors[] = 'Kapal tidak ditemukan atau sudah dihapus.';
            } else {
                mysqli_stmt_close($stmtHapus);
                header('Location: kapal.php?status=hapus');
                exit;
            }
            mysqli_stmt_close($stmtHapus);
        }
    }
}

$judul = 'Hapus Kapal';
$halaman = 'kapal';
require __DIR__ . '/partials/header.php';
?>

<div class="mb-3">
  <h1 class="h3 mb-1">Hapus Kapal</h1>
  <p class="text-secondary mb-0">Penghapusan hanya dapat dilakukan jika kapal belum dipakai pada jadwal.</p>
</div>

<?php foreach ($errors as $error): ?>
  <div class="alert alert-danger"><?= htmlspecialchars($error, ENT_QUOTES, 'UTF-8') ?></div>
<?php endforeach; ?>

<?php if ($kapal): ?>
  <div class="card">
    <div class="card-body">
      <p>Yakin ingin menghapus kapal
        <strong><?= htmlspecialchars($kapal['kode_kapal'] . ' — ' . $kapal['nama_kapal'], ENT_QUOTES, 'UTF-8') ?></strong>?
      </p>
      <?php if ($_SERVER['REQUEST_METHOD'] !== 'POST' || $errors): ?>
        <form method="post" class="d-flex gap-2">
          <input type="hidden" name="id_kapal" value="<?= (int) $idKapal ?>">
          <button class="btn btn-danger" type="submit">Ya, Hapus Kapal</button>
          <a class="btn btn-outline-secondary" href="kapal.php">Batal</a>
        </form>
      <?php endif; ?>
    </div>
  </div>
<?php endif; ?>

<?php require __DIR__ . '/partials/footer.php'; ?>
