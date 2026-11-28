<?php
require __DIR__ . '/config/database.php';

$errors = [];
$input = [
    'id_kapal' => '',
    'asal' => '',
    'tujuan' => '',
    'tanggal' => '',
    'jam_berangkat' => '',
    'jam_tiba' => '',
    'harga' => '',
    'status' => 'terjadwal',
];

$hasilKapal = mysqli_query(
    $koneksi,
    "SELECT id_kapal, nama_kapal FROM kapal WHERE status = 'aktif' ORDER BY nama_kapal"
);
$kapalAktif = [];
if ($hasilKapal) {
    while ($kapal = mysqli_fetch_assoc($hasilKapal)) {
        $kapalAktif[] = $kapal;
    }
} else {
    $errors[] = 'Daftar kapal tidak dapat dibaca: ' . mysqli_error($koneksi);
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    foreach ($input as $field => $default) {
        if ($field !== 'status') {
            $posted = $_POST[$field] ?? null;
            if (is_string($posted)) {
                $input[$field] = trim($posted);
            } else {
                $input[$field] = '';
                if (array_key_exists($field, $_POST)) {
                    $errors[] = 'Nilai untuk ' . str_replace('_', ' ', $field) . ' tidak valid.';
                }
            }
        }
    }
    $postedStatus = $_POST['status'] ?? null;
    $input['status'] = is_string($postedStatus) ? $postedStatus : '';
    if (array_key_exists('status', $_POST) && !is_string($postedStatus)) {
        $errors[] = 'Status jadwal tidak valid.';
    }

    $idKapal = filter_var($input['id_kapal'], FILTER_VALIDATE_INT);
    if ($idKapal === false || $idKapal < 1) {
        $errors[] = 'Pilih kapal yang valid.';
    }
    if ($input['asal'] === '' || $input['tujuan'] === '') {
        $errors[] = 'Asal dan tujuan wajib diisi.';
    }

    $tanggalValid = preg_match('/^\d{4}-\d{2}-\d{2}$/', $input['tanggal']) === 1
        && checkdate((int) substr($input['tanggal'], 5, 2), (int) substr($input['tanggal'], 8, 2), (int) substr($input['tanggal'], 0, 4));
    if (!$tanggalValid) {
        $errors[] = 'Tanggal tidak valid.';
    }

    $jamValid = static function ($jam) {
        return preg_match('/^(?:[01]\d|2[0-3]):[0-5]\d$/', $jam) === 1;
    };
    if (!$jamValid($input['jam_berangkat']) || !$jamValid($input['jam_tiba'])) {
        $errors[] = 'Jam berangkat dan jam tiba harus valid.';
    }

    if (!is_numeric($input['harga']) || (float) $input['harga'] < 0 || (float) $input['harga'] > 9999999999.99) {
        $errors[] = 'Harga harus berupa angka nol atau lebih.';
    }
    $statusValid = ['terjadwal', 'berangkat', 'selesai', 'batal'];
    if (!in_array($input['status'], $statusValid, true)) {
        $errors[] = 'Status jadwal tidak valid.';
    }

    if ($idKapal !== false && $idKapal > 0) {
        $stmtKapal = mysqli_prepare(
            $koneksi,
            "SELECT id_kapal FROM kapal WHERE id_kapal = ? AND status = 'aktif'"
        );
        if (!$stmtKapal) {
            $errors[] = 'Validasi kapal gagal: ' . mysqli_error($koneksi);
        } else {
            mysqli_stmt_bind_param($stmtKapal, 'i', $idKapal);
            if (!mysqli_stmt_execute($stmtKapal)) {
                $errors[] = 'Validasi kapal gagal: ' . mysqli_stmt_error($stmtKapal);
            } else {
                $hasilValidasiKapal = mysqli_stmt_get_result($stmtKapal);
                if (!$hasilValidasiKapal || mysqli_num_rows($hasilValidasiKapal) !== 1) {
                    $errors[] = 'Kapal tidak ditemukan atau tidak berstatus aktif.';
                }
            }
            mysqli_stmt_close($stmtKapal);
        }
    }

    if (!$errors) {
        $stmt = mysqli_prepare(
            $koneksi,
            'INSERT INTO jadwal (id_kapal, asal, tujuan, tanggal, jam_berangkat, jam_tiba, harga, status)
             VALUES (?, ?, ?, ?, ?, ?, ?, ?)'
        );
        if (!$stmt) {
            $errors[] = 'Penyimpanan jadwal gagal: ' . mysqli_error($koneksi);
        } else {
            $harga = (float) $input['harga'];
            mysqli_stmt_bind_param(
                $stmt,
                'isssssds',
                $idKapal,
                $input['asal'],
                $input['tujuan'],
                $input['tanggal'],
                $input['jam_berangkat'],
                $input['jam_tiba'],
                $harga,
                $input['status']
            );
            if (mysqli_stmt_execute($stmt)) {
                mysqli_stmt_close($stmt);
                header('Location: jadwal.php?status=simpan');
                exit;
            }
            $errors[] = 'Penyimpanan jadwal gagal: ' . mysqli_stmt_error($stmt);
            mysqli_stmt_close($stmt);
        }
    }
}

$judul = 'Tambah Jadwal';
$halaman = 'jadwal';
require __DIR__ . '/partials/header.php';
?>

<div class="mb-3">
  <h1 class="h3 mb-1">Tambah Jadwal</h1>
  <p class="text-secondary mb-0">Isi informasi keberangkatan kapal.</p>
</div>

<?php foreach ($errors as $error): ?>
  <div class="alert alert-danger"><?= htmlspecialchars($error, ENT_QUOTES, 'UTF-8') ?></div>
<?php endforeach; ?>

<?php if (!$kapalAktif): ?>
  <div class="alert alert-warning">
    Belum ada kapal aktif untuk dipilih. Aktifkan atau tambahkan kapal terlebih dahulu.
    <a class="alert-link" href="kapal.php">Buka data kapal</a>.
  </div>
<?php endif; ?>

<div class="card">
  <div class="card-body">
    <form method="post" class="row g-3">
      <div class="col-md-6">
        <label class="form-label" for="id_kapal">Kapal</label>
        <select class="form-select" id="id_kapal" name="id_kapal" required>
          <option value="">-- pilih kapal aktif --</option>
          <?php foreach ($kapalAktif as $kapal): ?>
            <option value="<?= (int) $kapal['id_kapal'] ?>"
              <?= (string) $input['id_kapal'] === (string) $kapal['id_kapal'] ? 'selected' : '' ?>>
              <?= htmlspecialchars($kapal['nama_kapal'], ENT_QUOTES, 'UTF-8') ?>
            </option>
          <?php endforeach; ?>
        </select>
      </div>
      <div class="col-md-3">
        <label class="form-label" for="tanggal">Tanggal</label>
        <input class="form-control" id="tanggal" name="tanggal" type="date"
               value="<?= htmlspecialchars($input['tanggal'], ENT_QUOTES, 'UTF-8') ?>" required>
      </div>
      <div class="col-md-3">
        <label class="form-label" for="status">Status</label>
        <select class="form-select" id="status" name="status" required>
          <?php foreach (['terjadwal', 'berangkat', 'selesai', 'batal'] as $status): ?>
            <option value="<?= $status ?>" <?= $input['status'] === $status ? 'selected' : '' ?>>
              <?= htmlspecialchars(ucfirst($status), ENT_QUOTES, 'UTF-8') ?>
            </option>
          <?php endforeach; ?>
        </select>
      </div>
      <div class="col-md-6">
        <label class="form-label" for="asal">Asal</label>
        <input class="form-control" id="asal" name="asal" maxlength="50"
               value="<?= htmlspecialchars($input['asal'], ENT_QUOTES, 'UTF-8') ?>" required>
      </div>
      <div class="col-md-6">
        <label class="form-label" for="tujuan">Tujuan</label>
        <input class="form-control" id="tujuan" name="tujuan" maxlength="50"
               value="<?= htmlspecialchars($input['tujuan'], ENT_QUOTES, 'UTF-8') ?>" required>
      </div>
      <div class="col-md-3">
        <label class="form-label" for="jam_berangkat">Jam Berangkat</label>
        <input class="form-control" id="jam_berangkat" name="jam_berangkat" type="time"
               value="<?= htmlspecialchars($input['jam_berangkat'], ENT_QUOTES, 'UTF-8') ?>" required>
      </div>
      <div class="col-md-3">
        <label class="form-label" for="jam_tiba">Jam Tiba</label>
        <input class="form-control" id="jam_tiba" name="jam_tiba" type="time"
               value="<?= htmlspecialchars($input['jam_tiba'], ENT_QUOTES, 'UTF-8') ?>" required>
      </div>
      <div class="col-md-3">
        <label class="form-label" for="harga">Harga (Rp)</label>
        <input class="form-control" id="harga" name="harga" type="number" min="0" step="0.01"
               value="<?= htmlspecialchars($input['harga'], ENT_QUOTES, 'UTF-8') ?>" required>
      </div>
      <div class="col-12 d-flex gap-2">
        <button class="btn btn-primary" type="submit" <?= !$kapalAktif ? 'disabled' : '' ?>>Simpan Jadwal</button>
        <a class="btn btn-outline-secondary" href="jadwal.php">Batal</a>
      </div>
    </form>
  </div>
</div>

<?php require __DIR__ . '/partials/footer.php'; ?>
