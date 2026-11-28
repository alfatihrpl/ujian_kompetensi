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
        'SELECT id_kapal, kode_kapal, nama_kapal, jenis, kapasitas, status
         FROM kapal WHERE id_kapal = ?'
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

$form = [
    'kode_kapal' => $kapal['kode_kapal'] ?? '',
    'nama_kapal' => $kapal['nama_kapal'] ?? '',
    'jenis' => $kapal['jenis'] ?? '',
    'kapasitas' => $kapal['kapasitas'] ?? '0',
    'status' => $kapal['status'] ?? 'aktif',
];

if ($_SERVER['REQUEST_METHOD'] === 'POST' && $kapal) {
    foreach (['kode_kapal', 'nama_kapal', 'jenis', 'status'] as $field) {
        $posted = $_POST[$field] ?? null;
        if (is_string($posted)) {
            $form[$field] = trim($posted);
        } elseif (array_key_exists($field, $_POST)) {
            $errors[] = 'Nilai untuk ' . str_replace('_', ' ', $field) . ' tidak valid.';
        }
    }
    $kapasitasRaw = $_POST['kapasitas'] ?? null;
    if (is_string($kapasitasRaw)) {
        $form['kapasitas'] = trim($kapasitasRaw);
    } elseif (array_key_exists('kapasitas', $_POST)) {
        $errors[] = 'Nilai kapasitas tidak valid.';
    }

    if ($form['kode_kapal'] === '' || strlen($form['kode_kapal']) > 10) {
        $errors[] = 'Kode kapal wajib diisi dan maksimal 10 karakter.';
    }
    if ($form['nama_kapal'] === '' || strlen($form['nama_kapal']) > 50) {
        $errors[] = 'Nama kapal wajib diisi dan maksimal 50 karakter.';
    }
    if (!in_array($form['jenis'], ['Ferry', 'Kargo', 'Speedboat'], true)) {
        $errors[] = 'Jenis kapal tidak valid.';
    }
    $kapasitas = filter_var($form['kapasitas'], FILTER_VALIDATE_INT);
    if ($kapasitas === false || $kapasitas < 0) {
        $errors[] = 'Kapasitas harus berupa bilangan bulat nol atau lebih.';
    }
    if (!in_array($form['status'], ['aktif', 'perbaikan', 'nonaktif'], true)) {
        $errors[] = 'Status kapal tidak valid.';
    }

    if (!$errors) {
        $stmtUpdate = mysqli_prepare(
            $koneksi,
            'UPDATE kapal
             SET kode_kapal = ?, nama_kapal = ?, jenis = ?, kapasitas = ?, status = ?
             WHERE id_kapal = ?'
        );
        if (!$stmtUpdate) {
            $errors[] = 'Perubahan kapal gagal disiapkan: ' . mysqli_error($koneksi);
        } else {
            mysqli_stmt_bind_param(
                $stmtUpdate,
                'sssisi',
                $form['kode_kapal'],
                $form['nama_kapal'],
                $form['jenis'],
                $kapasitas,
                $form['status'],
                $idKapal
            );
            if (mysqli_stmt_execute($stmtUpdate)) {
                mysqli_stmt_close($stmtUpdate);
                header('Location: kapal.php?status=ubah');
                exit;
            }
            $errors[] = 'Perubahan kapal gagal: ' . mysqli_stmt_error($stmtUpdate);
            mysqli_stmt_close($stmtUpdate);
        }
    }
}

$judul = 'Edit Kapal';
$halaman = 'kapal';
require __DIR__ . '/partials/header.php';
?>

<div class="mb-3">
  <h1 class="h3 mb-1">Edit Kapal</h1>
  <p class="text-secondary mb-0">Perbarui informasi kapal.</p>
</div>

<?php foreach ($errors as $error): ?>
  <div class="alert alert-danger"><?= htmlspecialchars($error, ENT_QUOTES, 'UTF-8') ?></div>
<?php endforeach; ?>

<?php if ($kapal): ?>
  <div class="card">
    <div class="card-body">
      <form method="post" class="row g-3">
        <input type="hidden" name="id_kapal" value="<?= (int) $idKapal ?>">
        <div class="col-md-3">
          <label class="form-label" for="kode_kapal">Kode Kapal</label>
          <input class="form-control" id="kode_kapal" name="kode_kapal" maxlength="10" required
                 value="<?= htmlspecialchars($form['kode_kapal'], ENT_QUOTES, 'UTF-8') ?>">
        </div>
        <div class="col-md-5">
          <label class="form-label" for="nama_kapal">Nama Kapal</label>
          <input class="form-control" id="nama_kapal" name="nama_kapal" maxlength="50" required
                 value="<?= htmlspecialchars($form['nama_kapal'], ENT_QUOTES, 'UTF-8') ?>">
        </div>
        <div class="col-md-4">
          <label class="form-label" for="jenis">Jenis</label>
          <select class="form-select" id="jenis" name="jenis" required>
            <?php foreach (['Ferry', 'Kargo', 'Speedboat'] as $jenis): ?>
              <option value="<?= $jenis ?>" <?= $form['jenis'] === $jenis ? 'selected' : '' ?>>
                <?= htmlspecialchars($jenis, ENT_QUOTES, 'UTF-8') ?>
              </option>
            <?php endforeach; ?>
          </select>
        </div>
        <div class="col-md-4">
          <label class="form-label" for="kapasitas">Kapasitas</label>
          <input class="form-control" id="kapasitas" name="kapasitas" type="number" min="0" required
                 value="<?= htmlspecialchars((string) $form['kapasitas'], ENT_QUOTES, 'UTF-8') ?>">
        </div>
        <div class="col-md-8">
          <label class="form-label" for="status">Status</label>
          <select class="form-select" id="status" name="status" required>
            <?php foreach (['aktif', 'perbaikan', 'nonaktif'] as $status): ?>
              <option value="<?= $status ?>" <?= $form['status'] === $status ? 'selected' : '' ?>>
                <?= htmlspecialchars(ucfirst($status), ENT_QUOTES, 'UTF-8') ?>
              </option>
            <?php endforeach; ?>
          </select>
        </div>
        <div class="col-12 d-flex gap-2">
          <button class="btn btn-primary" type="submit">Simpan Perubahan</button>
          <a class="btn btn-outline-secondary" href="kapal.php">Batal</a>
        </div>
      </form>
    </div>
  </div>
<?php endif; ?>

<?php require __DIR__ . '/partials/footer.php'; ?>
