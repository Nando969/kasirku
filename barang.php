<?php
session_start();
include 'backend/config/koneksi.php';

// 🔹 Tambah Barang
// 🔹 Tambah Barang
if (isset($_POST['tambah'])) {
  $nama = strtoupper(trim($_POST['nama']));
  $harga = (int)$_POST['harga'];
  $stok  = (int)$_POST['stok'];

  // 🚫 Validasi stok & harga tidak boleh negatif
  if ($stok < 0 || $harga < 0) {
    $_SESSION['notif'] = ['error', 'Stok dan harga tidak boleh bernilai negatif!'];
    header("Location: barang.php");
    exit;
  }

  $qId = mysqli_query($koneksi, "SELECT MAX(id_barang) AS maxid FROM barang");
  $dId = mysqli_fetch_assoc($qId);
  $lastId = isset($dId['maxid']) ? $dId['maxid'] : 'BR000'; // ✅ aman untuk PHP lama
  $num = (int)substr($lastId, 2, 3);
  $num++;
  $newId = 'BR' . str_pad($num, 3, '0', STR_PAD_LEFT);

  $simpan = mysqli_query($koneksi, "INSERT INTO barang VALUES('$newId','$nama','$harga','$stok')");
  $_SESSION['notif'] = $simpan ? ['success', 'Barang berhasil ditambahkan!'] : ['error', 'Gagal menambah barang: ' . mysqli_error($koneksi)];
  header("Location: barang.php");
  exit;
}


// 🔹 Edit Barang
if (isset($_POST['edit'])) {
  $id = $_POST['id_barang'];
  $nama = strtoupper(trim($_POST['nama']));
  $harga = (int)$_POST['harga'];
  $stok  = (int)$_POST['stok'];

  // 🚫 Validasi stok & harga tidak boleh negatif
  if ($stok < 0 || $harga < 0) {
    $_SESSION['notif'] = ['error', 'Stok dan harga tidak boleh bernilai negatif!'];
    header("Location: barang.php");
    exit;
  }

  $edit = mysqli_query($koneksi, "UPDATE barang SET nama_barang='$nama', harga='$harga', stok='$stok' WHERE id_barang='$id'");
  $_SESSION['notif'] = $edit ? ['success', 'Barang berhasil diupdate!'] : ['error', 'Gagal update: ' . mysqli_error($koneksi)];
  header("Location: barang.php");
  exit;
}

// 🔹 Hapus Barang
if (isset($_GET['hapus'])) {
  $id = $_GET['hapus'];
  $hapus = mysqli_query($koneksi, "DELETE FROM barang WHERE id_barang='$id'");
  $_SESSION['notif'] = $hapus ? ['success', 'Barang berhasil dihapus!'] : ['error', 'Gagal menghapus barang: ' . mysqli_error($koneksi)];
  header("Location: barang.php");
  exit;
}

// 🔹 Pencarian Barang
$cari = isset($_GET['cari']) ? trim($_GET['cari']) : '';
if ($cari != '') {
  $data = mysqli_query($koneksi, "SELECT * FROM barang WHERE nama_barang LIKE '%$cari%' OR id_barang LIKE '%$cari%' ORDER BY id_barang DESC");
} else {
  $data = mysqli_query($koneksi, "SELECT * FROM barang ORDER BY id_barang DESC");
}
?>

?>
<!doctype html>
<html lang="id">
<head>
<meta charset="utf-8">
<meta name="viewport" content="width=device-width,initial-scale=1">
<title>Data Barang - KasirKu</title>
<link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
<script src="https://cdn.jsdelivr.net/npm/sweetalert2@11"></script>
<style>
body { background:#0b1220; color:#e5e7eb; }
.navbar { background:#111827 !important; }
.card { background:#1f2937; border:1px solid #2d3748; color:#e5e7eb; }
.btn-purple { background:#7C3AED; color:#fff; border:none; }
.btn-purple:hover { background:#6D28D9; }
.table-dark th { background:#111827 !important; }
.form-control, .form-select { background:#111827; border:1px solid #374151; color:#e5e7eb; }
.form-control:focus { background:#111827; color:#fff; border-color:#7C3AED; box-shadow:0 0 0 .25rem rgba(124,58,237,.25); }
/* 🔹 Placeholder putih */
::placeholder { color:#f9fafb !important; opacity:1; }
/* 🔹 Tombol warna */
.btn-edit { background:#3B82F6; color:#fff; border:none; }
.btn-edit:hover { background:#2563EB; color:#fff; }
.btn-delete { background:#EF4444; color:#fff; border:none; }
.btn-delete:hover { background:#DC2626; color:#fff; }
</style>
</head>
<body>

<nav class="navbar navbar-expand-lg navbar-dark shadow">
  <div class="container">
    <a class="navbar-brand fw-bold text-light" href="#">KasirKu</a>
    <ul class="navbar-nav ms-auto">
      <li class="nav-item"><a href="dashboard.php" class="nav-link">Dashboard</a></li>
      <li class="nav-item"><a href="barang.php" class="nav-link active text-light">Barang</a></li>
      <li class="nav-item"><a href="pembeli.php" class="nav-link">Pembeli</a></li>
      <li class="nav-item"><a href="transaksi.php" class="nav-link">Transaksi</a></li>
      <li class="nav-item"><a href="laporan.php" class="nav-link">Laporan</a></li>
    </ul>
  </div>
</nav>

<div class="container mt-4">
  <div class="d-flex justify-content-between align-items-center mb-3">
    <h3 class="fw-semibold">📦 Data Barang</h3>
    <button class="btn btn-purple btn-sm" data-bs-toggle="modal" data-bs-target="#modalTambah">+ Tambah Barang</button>
  </div>

  <!-- 🔍 Search -->
  <form method="GET" class="card p-3 mb-4">
    <div class="row g-3 align-items-end">
      <div class="col-md-9">
        <label class="form-label">Cari Barang</label>
        <input type="text" name="cari" class="form-control" placeholder="Ketik nama atau ID barang..." value="<?= htmlspecialchars($cari) ?>">
      </div>
      <div class="col-md-3 d-flex gap-2">
        <button type="submit" class="btn btn-purple flex-fill">Terapkan</button>
        <a href="barang.php" class="btn btn-secondary flex-fill">Reset</a>
      </div>
    </div>
  </form>

  <div class="card p-3 shadow-sm">
    <table class="table table-dark table-striped align-middle mb-0">
      <thead>
        <tr>
          <th>ID</th><th>Nama Barang</th><th>Harga</th><th>Stok</th><th>Aksi</th>
        </tr>
      </thead>
      <tbody>
        <?php if (mysqli_num_rows($data) > 0): ?>
          <?php while($r=mysqli_fetch_assoc($data)): ?>
          <tr>
            <td><?= $r['id_barang'] ?></td>
            <td><?= $r['nama_barang'] ?></td>
            <td>Rp <?= number_format($r['harga'],0,',','.') ?></td>
            <td><?= $r['stok'] ?></td>
            <td>
              <button class="btn btn-sm btn-edit me-1" 
                data-bs-toggle="modal" data-bs-target="#modalEdit"
                data-id="<?= $r['id_barang'] ?>"
                data-nama="<?= $r['nama_barang'] ?>"
                data-harga="<?= $r['harga'] ?>"
                data-stok="<?= $r['stok'] ?>">Edit</button>
              <a href="?hapus=<?= $r['id_barang'] ?>" class="btn btn-sm btn-delete" onclick="return confirm('Yakin ingin hapus barang ini?')">Hapus</a>
            </td>
          </tr>
          <?php endwhile; ?>
        <?php else: ?>
          <tr><td colspan="5" class="text-center text-secondary py-3">Tidak ada data barang ditemukan.</td></tr>
        <?php endif; ?>
      </tbody>
    </table>
  </div>
</div>

<!-- 🔹 Modal Tambah -->
<div class="modal fade" id="modalTambah" tabindex="-1">
  <div class="modal-dialog">
    <div class="modal-content bg-dark text-light border-secondary">
      <div class="modal-header border-secondary">
        <h5 class="modal-title">Tambah Barang</h5>
        <button class="btn-close btn-close-white" data-bs-dismiss="modal"></button>
      </div>
      <form method="POST">
        <div class="modal-body">
          <div class="mb-3"><label>Nama Barang</label><input type="text" name="nama" class="form-control" required></div>
          <div class="mb-3"><label>Harga</label><input type="number" name="harga" class="form-control" required></div>
          <div class="mb-3"><label>Stok</label><input type="number" name="stok" class="form-control" required></div>
        </div>
        <div class="modal-footer border-secondary">
          <button type="submit" name="tambah" class="btn btn-purple">Simpan</button>
        </div>
      </form>
    </div>
  </div>
</div>

<!-- 🔹 Modal Edit -->
<div class="modal fade" id="modalEdit" tabindex="-1">
  <div class="modal-dialog">
    <div class="modal-content bg-dark text-light border-secondary">
      <div class="modal-header border-secondary">
        <h5 class="modal-title">Edit Barang</h5>
        <button class="btn-close btn-close-white" data-bs-dismiss="modal"></button>
      </div>
      <form method="POST">
        <div class="modal-body">
          <input type="hidden" name="id_barang" id="edit-id">
          <div class="mb-3"><label>Nama Barang</label><input type="text" name="nama" id="edit-nama" class="form-control" required></div>
          <div class="mb-3"><label>Harga</label><input type="number" name="harga" id="edit-harga" class="form-control" required></div>
          <div class="mb-3"><label>Stok</label><input type="number" name="stok" id="edit-stok" class="form-control" required></div>
        </div>
        <div class="modal-footer border-secondary">
          <button type="submit" name="edit" class="btn btn-purple">Update</button>
        </div>
      </form>
    </div>
  </div>
</div>

<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js"></script>
<script>
const editModal = document.getElementById('modalEdit');
editModal.addEventListener('show.bs.modal', event => {
  const btn = event.relatedTarget;
  document.getElementById('edit-id').value = btn.getAttribute('data-id');
  document.getElementById('edit-nama').value = btn.getAttribute('data-nama');
  document.getElementById('edit-harga').value = btn.getAttribute('data-harga');
  document.getElementById('edit-stok').value = btn.getAttribute('data-stok');
});
</script>

<?php if (isset($_SESSION['notif'])): ?>
<script>
Swal.fire({ icon: '<?= $_SESSION['notif'][0] ?>', title: '<?= $_SESSION['notif'][1] ?>', timer: 1500, showConfirmButton: false });
</script>
<?php unset($_SESSION['notif']); endif; ?>
</body>
</html>
