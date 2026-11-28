<?php
require __DIR__ . '/config/database.php';

$errors = [];
$form = [
    'kode_kapal' => '',
    'nama_kapal' => '',
    'jenis' => '',
    'kapasitas' => '0',
    'status' => 'aktif',
];

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    foreach (['kode_kapal', 'nama_kapal', 'jenis', 'status', 'kapasitas'] as $field) {
        $posted = $_POST[$field] ?? null;
        if (is_string($posted)) {
            $form[$field] = trim($posted);
        } elseif (array_key_exists($field, $_POST)) {
            $errors[] = 'Nilai untuk ' . str_replace('_', ' ', $field) . ' tidak valid.';
        } else {
            $form[$field] = '';
        }
    }

    if ($form['kode_kapal'] === '' || strlen($form['kode_kapal']) > 10) {
        $errors[] = 'Kode kapal wajib diisi dan maksimal 10 karakter.';
    }
    if ($form['nama_kapal'] === '' || strlen($form['nama_kapal']) > 50) {
        $errors[] = 'Nama kapal wajib diisi dan maksimal 50 karakter.';
    }
    if (!in_array($form['jenis'], ['Ferry', 'Kargo', 'Speedboat'], true)) {
        $errors[] = 'Pilih jenis kapal yang valid.';
    }
    $kapasitas = filter_var($form['kapasitas'], FILTER_VALIDATE_INT);
    if ($kapasitas === false || $kapasitas < 0 || $kapasitas > 2147483647) {
        $errors[] = 'Kapasitas harus berupa bilangan bulat nol atau lebih.';
    }
    if (!in_array($form['status'], ['aktif', 'perbaikan', 'nonaktif'], true)) {
        $errors[] = 'Pilih status kapal yang valid.';
    }

    if (!$errors) {
        $stmt = mysqli_prepare(
            $koneksi,
            'INSERT INTO kapal (kode_kapal, nama_kapal, jenis, kapasitas, status)
             VALUES (?, ?, ?, ?, ?)'
        );
        if (!$stmt) {
            $errors[] = 'Penyimpanan kapal gagal disiapkan: ' . mysqli_error($koneksi);
        } else {
            mysqli_stmt_bind_param($stmt, 'sssis', $form['kode_kapal'], $form['nama_kapal'], $form['jenis'], $kapasitas, $form['status']);
            if (mysqli_stmt_execute($stmt)) {
                mysqli_stmt_close($stmt);
                header('Location: kapal.php?status=simpan');
                exit;
            }
            $errors[] = 'Penyimpanan kapal gagal: ' . mysqli_stmt_error($stmt);
            mysqli_stmt_close($stmt);
        }
    }
}

$judul = 'Tambah Kapal';
$halaman = 'kapal';
require __DIR__ . '/partials/header.php';
?>

<div class="mb-3">
  <h1 class="h3 mb-1">Tambah Kapal</h1>
  <p class="text-secondary mb-0">Masukkan data kapal baru.</p>
</div>

<?php foreach ($errors as $error): ?>
  <div class="alert alert-danger"><?= htmlspecialchars($error, ENT_QUOTES, 'UTF-8') ?></div>
<?php endforeach; ?>

<div class="card">
  <div class="card-body">
    <form method="post" class="row g-3">
      <div class="col-md-3">
        <label class="form-label" for="kode_kapal">Kode Kapal</label>
        <input class="form-control" id="kode_kapal" type="text" name="kode_kapal" maxlength="10"
               value="<?= htmlspecialchars($form['kode_kapal'], ENT_QUOTES, 'UTF-8') ?>"
               placeholder="Contoh: KP-031" required>
      </div>
      <div class="col-md-5">
        <label class="form-label" for="nama_kapal">Nama Kapal</label>
        <input class="form-control" id="nama_kapal" type="text" name="nama_kapal" maxlength="50"
               value="<?= htmlspecialchars($form['nama_kapal'], ENT_QUOTES, 'UTF-8') ?>"
               placeholder="Contoh: KM Kelud" required>
      </div>
      <div class="col-md-4">
        <label class="form-label" for="jenis">Jenis</label>
        <select class="form-select" id="jenis" name="jenis" required>
          <option value="">-- pilih --</option>
          <?php foreach (['Ferry', 'Kargo', 'Speedboat'] as $jenis): ?>
            <option value="<?= $jenis ?>" <?= $form['jenis'] === $jenis ? 'selected' : '' ?>>
              <?= htmlspecialchars($jenis, ENT_QUOTES, 'UTF-8') ?>
            </option>
          <?php endforeach; ?>
        </select>
      </div>
      <div class="col-md-4">
        <label class="form-label" for="kapasitas">Kapasitas (penumpang)</label>
        <input class="form-control" id="kapasitas" type="number" name="kapasitas"
               min="0" value="<?= htmlspecialchars($form['kapasitas'], ENT_QUOTES, 'UTF-8') ?>" required>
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
        <button class="btn btn-primary" type="submit">Simpan</button>
        <a class="btn btn-outline-secondary" href="kapal.php">Batal</a>
      </div>
    </form>
  </div>
</div>

<?php require __DIR__ . '/partials/footer.php'; ?>
