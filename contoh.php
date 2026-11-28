<?php


mysqli_report(MYSQLI_REPORT_OFF);

// ------------------------------------------------------------
// 1) KONEKSI + BUAT DATABASE CONTOH (di ujian: pindah ke config)
// ------------------------------------------------------------
$koneksi = mysqli_connect('localhost', 'root', '');
if (!$koneksi) {
    die('MySQL tidak menyala. Nyalakan XAMPP/Laragon dulu.');
}
mysqli_query($koneksi, "CREATE DATABASE IF NOT EXISTS db_contoh CHARACTER SET utf8mb4");
mysqli_select_db($koneksi, 'db_contoh');

// master: produk
mysqli_query($koneksi, "
    CREATE TABLE IF NOT EXISTS produk (
        id    INT AUTO_INCREMENT PRIMARY KEY,
        nama  VARCHAR(50) NOT NULL,
        harga INT NOT NULL DEFAULT 0
    )
");
// transaksi: pembelian (id_produk -> produk)
mysqli_query($koneksi, "
    CREATE TABLE IF NOT EXISTS pembelian (
        id        INT AUTO_INCREMENT PRIMARY KEY,
        id_produk INT NOT NULL,
        tanggal   DATE NOT NULL,
        jam       TIME NOT NULL,
        jumlah    INT NOT NULL DEFAULT 1,
        metode    ENUM('tunai','transfer') DEFAULT 'tunai',
        FOREIGN KEY (id_produk) REFERENCES produk (id)
    )
");
mysqli_set_charset($koneksi, 'utf8mb4');

$cek = mysqli_query($koneksi, "SELECT COUNT(*) AS jml FROM produk");
$baris = mysqli_fetch_assoc($cek);
if ((int) $baris['jml'] === 0) {
    mysqli_query($koneksi, "INSERT INTO produk (nama, harga) VALUES
        ('Indomie Goreng', 4200),
        ('Teh Botol 350ml', 5000),
        ('Beras 5 kg', 62000)");
}

// ------------------------------------------------------------
// 2) PROSES POST (delete / update / insert) — semua prepared statement
// ------------------------------------------------------------
if ($_SERVER['REQUEST_METHOD'] === 'POST') {

    // ---- DELETE ----
    if (isset($_POST['hapus_id'])) {
        $id   = (int) $_POST['hapus_id'];
        $stmt = mysqli_prepare($koneksi, "DELETE FROM pembelian WHERE id = ?");
        mysqli_stmt_bind_param($stmt, 'i', $id);
        mysqli_stmt_execute($stmt);
        mysqli_stmt_close($stmt);
    }

    // ---- UPDATE ----
    elseif (isset($_POST['edit_id'])) {
        $id        = (int) $_POST['edit_id'];
        $id_produk = (int) ($_POST['id_produk'] ?? 0);
        $tanggal   = $_POST['tanggal'] ?? '';
        $jam       = $_POST['jam'] ?? '';
        $jumlah    = (int) ($_POST['jumlah'] ?? 1);
        $metode    = $_POST['metode'] ?? 'tunai';

        if ($id_produk > 0 && $tanggal !== '' && $jam !== '') {
            $stmt = mysqli_prepare($koneksi,
                "UPDATE pembelian SET id_produk = ?, tanggal = ?, jam = ?, jumlah = ?, metode = ?
                 WHERE id = ?");
            mysqli_stmt_bind_param($stmt, 'issisi', $id_produk, $tanggal, $jam, $jumlah, $metode, $id);
            mysqli_stmt_execute($stmt);
            mysqli_stmt_close($stmt);
        }
    }

    // ---- INSERT ----
    elseif (isset($_POST['id_produk'])) {
        $id_produk = (int) ($_POST['id_produk'] ?? 0);   // SELECT (dropdown)
        $tanggal   = $_POST['tanggal'] ?? '';             // DATE
        $jam       = $_POST['jam'] ?? '';                 // TIME
        $jumlah    = (int) ($_POST['jumlah'] ?? 1);       // NUMBER
        $metode    = $_POST['metode'] ?? 'tunai';         // RADIO

        if ($id_produk > 0 && $tanggal !== '' && $jam !== '') {
            $stmt = mysqli_prepare($koneksi,
                "INSERT INTO pembelian (id_produk, tanggal, jam, jumlah, metode)
                 VALUES (?, ?, ?, ?, ?)");
            mysqli_stmt_bind_param($stmt, 'issis', $id_produk, $tanggal, $jam, $jumlah, $metode);
            mysqli_stmt_execute($stmt);
            mysqli_stmt_close($stmt);
        }
    }
}

// ------------------------------------------------------------
// 3) DATA UNTUK DROPDOWN (SELECT master produk)
// ------------------------------------------------------------
$produk = [];
$hasil = mysqli_query($koneksi, "SELECT id, nama, harga FROM produk ORDER BY nama");
if ($hasil) {
    while ($b = mysqli_fetch_assoc($hasil)) {
        $produk[] = $b;
    }
}

// ------------------------------------------------------------
// 4) DETAIL (SELECT satu pembelian + JOIN produk)
// ------------------------------------------------------------
$detail = null;
if (isset($_GET['id'])) {
    $id = (int) $_GET['id'];
    $stmt = mysqli_prepare($koneksi,
        "SELECT p.*, pr.nama AS nama_produk, pr.harga
         FROM pembelian p
         JOIN produk pr ON p.id_produk = pr.id
         WHERE p.id = ?");
    mysqli_stmt_bind_param($stmt, 'i', $id);
    mysqli_stmt_execute($stmt);
    $res = mysqli_stmt_get_result($stmt);
    $detail = mysqli_fetch_assoc($res);
    mysqli_stmt_close($stmt);
}

// ------------------------------------------------------------
// 5) DATA EDIT (SELECT satu pembelian untuk di-edit)
// ------------------------------------------------------------
$editData = null;
if (isset($_GET['edit_id'])) {
    $id = (int) $_GET['edit_id'];
    $stmt = mysqli_prepare($koneksi, "SELECT * FROM pembelian WHERE id = ?");
    mysqli_stmt_bind_param($stmt, 'i', $id);
    mysqli_stmt_execute($stmt);
    $res = mysqli_stmt_get_result($stmt);
    $editData = mysqli_fetch_assoc($res);
    mysqli_stmt_close($stmt);
}

// ------------------------------------------------------------
// 6) DAFTAR (SELECT pembelian + JOIN produk)
// ------------------------------------------------------------
$daftar = [];
$hasil = mysqli_query($koneksi,
    "SELECT p.*, pr.nama AS nama_produk, pr.harga
     FROM pembelian p
     JOIN produk pr ON p.id_produk = pr.id
     ORDER BY p.id DESC");
if ($hasil) {
    while ($b = mysqli_fetch_assoc($hasil)) {
        $daftar[] = $b;
    }
}

// Nilai awal form (mode tambah / edit)
$isEdit    = $editData !== null;
$fIdProduk = $isEdit ? (int) $editData['id_produk'] : 0;
$fTanggal  = $isEdit ? $editData['tanggal'] : '';
$fJam      = $isEdit ? $editData['jam'] : '';
$fJumlah   = $isEdit ? (int) $editData['jumlah'] : 1;
$fMetode   = $isEdit ? $editData['metode'] : 'tunai';

$judul   = 'Contoh CRUD Transaksi (Penjualan)';
$halaman = 'contoh';
require __DIR__ . '/partials/header.php';
?>

<?php if ($detail): ?>
  <!-- ============ DETAIL ============ -->
  <div class="d-flex align-items-center gap-2 mb-3">
    <h1 class="h3 mb-0">Detail Pembelian #<?= (int) $detail['id'] ?></h1>
  </div>
  <div class="card">
    <div class="card-body">
      <table class="table mb-0">
        <tr><th class="w-25">Produk</th><td><?= htmlspecialchars($detail['nama_produk']) ?></td></tr>
        <tr><th>Tanggal</th><td><?= date('d-m-Y', strtotime($detail['tanggal'])) ?></td></tr>
        <tr><th>Jam</th><td><?= htmlspecialchars($detail['jam']) ?></td></tr>
        <tr><th>Jumlah</th><td><?= (int) $detail['jumlah'] ?></td></tr>
        <tr><th>Metode</th><td><?= htmlspecialchars($detail['metode']) ?></td></tr>
        <tr><th>Subtotal</th><td>Rp <?= number_format((int) $detail['harga'] * (int) $detail['jumlah'], 0, ',', '.') ?></td></tr>
      </table>
    </div>
  </div>
  <a class="btn btn-outline-secondary mt-3" href="contoh.php">&laquo; Kembali ke daftar</a>

<?php else: ?>

  <div class="d-flex justify-content-between align-items-center mb-3">
    <div>
      <span class="badge text-bg-warning mb-2">Contoh CRUD lengkap — topik berbeda dari ujian</span>
      <h1 class="h3 mb-0"><?= $isEdit ? 'Edit Pembelian #' . (int) $editData['id'] : 'Pembelian (Penjualan)' ?></h1>
    </div>
    <?php if ($isEdit): ?>
      <a class="btn btn-outline-secondary" href="contoh.php">Batal</a>
    <?php endif; ?>
  </div>

  <!-- ============ FORM TAMBAH / EDIT ============ -->
  <div class="card mb-4">
    <div class="card-body">
      <h2 class="h6"><?= $isEdit ? 'Edit Data' : 'Tambah Pembelian' ?></h2>
      <form method="post" class="row g-3">
        <?php if ($isEdit): ?>
          <input type="hidden" name="edit_id" value="<?= (int) $editData['id'] ?>">
        <?php endif; ?>

        <!-- SELECT dropdown dari tabel master (padanan ujian = pilih kapal) -->
        <div class="col-md-6">
          <label class="form-label" for="id_produk">Produk</label>
          <select class="form-select" id="id_produk" name="id_produk" required>
            <option value="">-- pilih produk --</option>
            <?php foreach ($produk as $pr): ?>
              <option value="<?= (int) $pr['id'] ?>" <?= $fIdProduk === (int) $pr['id'] ? 'selected' : '' ?>>
                <?= htmlspecialchars($pr['nama']) ?> — Rp <?= number_format((int) $pr['harga'], 0, ',', '.') ?>
              </option>
            <?php endforeach; ?>
          </select>
        </div>

        <div class="col-md-3">
          <label class="form-label" for="tanggal">Tanggal</label>
          <input class="form-control" id="tanggal" type="date" name="tanggal"
                 value="<?= htmlspecialchars($fTanggal) ?>" required>
        </div>

       
        <div class="col-md-3">
          <label class="form-label" for="jam">Jam</label>
          <input class="form-control" id="jam" type="time" name="jam"
                 value="<?= htmlspecialchars($fJam) ?>" required>
        </div>

        <div class="col-md-6">
          <label class="form-label d-block">Metode Bayar</label>
          <div class="form-check form-check-inline">
            <input class="form-check-input" type="radio" name="metode" id="m_tunai" value="tunai"
                   <?= $fMetode === 'tunai' ? 'checked' : '' ?>>
            <label class="form-check-label" for="m_tunai">Tunai</label>
          </div>
          <div class="form-check form-check-inline">
            <input class="form-check-input" type="radio" name="metode" id="m_transfer" value="transfer"
                   <?= $fMetode === 'transfer' ? 'checked' : '' ?>>
            <label class="form-check-label" for="m_transfer">Transfer</label>
          </div>
        </div>

        <!-- NUMBER -->
        <div class="col-md-3">
          <label class="form-label" for="jumlah">Jumlah</label>
          <input class="form-control" id="jumlah" type="number" name="jumlah" min="1"
                 value="<?= (int) $fJumlah ?>" required>
        </div>

        <div class="col-12">
          <button class="btn btn-primary" type="submit"><?= $isEdit ? 'Simpan Perubahan' : 'Simpan' ?></button>
        </div>
      </form>
    </div>
  </div>

  <!-- ============ DAFTAR (JOIN) ============ -->
  <div class="card">
    <div class="table-responsive">
      <table class="table table-hover mb-0">
        <thead class="table-light">
          <tr>
            <th>#</th>
            <th>Produk</th>
            <th>Tanggal</th>
            <th>Jam</th>
            <th class="text-end">Jumlah</th>
            <th>Metode</th>
            <th class="text-end">Subtotal</th>
            <th class="text-end">Aksi</th>
          </tr>
        </thead>
        <tbody>
          <?php if (count($daftar) === 0): ?>
            <tr><td colspan="8" class="text-center text-secondary py-4">Belum ada pembelian.</td></tr>
          <?php else: ?>
            <?php foreach ($daftar as $b): ?>
              <tr>
                <td><?= (int) $b['id'] ?></td>
                <td><?= htmlspecialchars($b['nama_produk']) ?></td>
                <td><?= date('d-m-Y', strtotime($b['tanggal'])) ?></td>
                <td><?= htmlspecialchars($b['jam']) ?></td>
                <td class="text-end"><?= (int) $b['jumlah'] ?></td>
                <td><?= htmlspecialchars($b['metode']) ?></td>
                <td class="text-end">Rp <?= number_format((int) $b['harga'] * (int) $b['jumlah'], 0, ',', '.') ?></td>
                <td class="text-end">
                  <a class="btn btn-sm btn-outline-primary"
                     href="contoh.php?id=<?= (int) $b['id'] ?>">Detail</a>
                  <a class="btn btn-sm btn-outline-warning"
                     href="contoh.php?edit_id=<?= (int) $b['id'] ?>">Edit</a>
                  <form method="post" onsubmit="return confirm('Hapus pembelian ini?')" class="d-inline">
                    <input type="hidden" name="hapus_id" value="<?= (int) $b['id'] ?>">
                    <button class="btn btn-sm btn-outline-danger" type="submit">Hapus</button>
                  </form>
                </td>
              </tr>
            <?php endforeach; ?>
          <?php endif; ?>
        </tbody>
      </table>
    </div>
  </div>

  <div class="alert alert-info mt-4 mb-0 small">
    <strong>Perhatikan pola:</strong> koneksi &rarr; proses POST (prepared statement
    untuk insert / update / delete) &rarr; dropdown dari tabel master &rarr;
    daftar dengan JOIN &rarr; detail &rarr; edit (form terisi). Untuk ujian,
    terapkan pola ini ke <strong>penjadwalan kapal</strong>
    (master <code>kapal</code> + transaksi <code>jadwal</code>).
  </div>
<?php endif; ?>

<?php require __DIR__ . '/partials/footer.php'; ?>
