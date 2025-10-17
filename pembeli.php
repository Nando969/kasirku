<?php
session_start();
include 'backend/config/koneksi.php';

// 🔹 Tambah Pembeli
if (isset($_POST['tambah'])) {
  $nama = trim($_POST['nama']);
  $alamat = trim($_POST['alamat']);

  $qId = mysqli_query($koneksi, "SELECT MAX(id_pembeli) AS maxid FROM pembeli");
  $dId = mysqli_fetch_assoc($qId);
  $lastId = $dId['maxid'];
  $num = (int)substr($lastId, 1, 3);
  $num++;
  $newId = 'P' . str_pad($num, 3, '0', STR_PAD_LEFT);

  $simpan = mysqli_query($koneksi, "INSERT INTO pembeli VALUES('$newId','$nama','$alamat')");
  $_SESSION['notif'] = $simpan ? ['success', 'Pembeli berhasil ditambahkan!'] : ['error', 'Gagal menambah pembeli: ' . mysqli_error($koneksi)];
  header("Location: pembeli.php");
  exit;
}

// 🔹 Edit Pembeli
if (isset($_POST['edit'])) {
  $id = $_POST['id_pembeli'];
  $nama = trim($_POST['nama']);
  $alamat = trim($_POST['alamat']);

  $edit = mysqli_query($koneksi, "UPDATE pembeli SET nama_pembeli='$nama', alamat='$alamat' WHERE id_pembeli='$id'");
  $_SESSION['notif'] = $edit ? ['success', 'Data pembeli berhasil diupdate!'] : ['error', 'Gagal update: ' . mysqli_error($koneksi)];
  header("Location: pembeli.php");
  exit;
}

// 🔹 Hapus Pembeli
if (isset($_GET['hapus'])) {
  $id = $_GET['hapus'];
  $hapus = mysqli_query($koneksi, "DELETE FROM pembeli WHERE id_pembeli='$id'");
  $_SESSION['notif'] = $hapus ? ['success', 'Data pembeli berhasil dihapus!'] : ['error', 'Gagal menghapus pembeli: ' . mysqli_error($koneksi)];
  header("Location: pembeli.php");
  exit;
}

// 🔹 Pencarian Pembeli
$cari = isset($_GET['cari']) ? trim($_GET['cari']) : '';
if ($cari != '') {
  $data = mysqli_query($koneksi, "SELECT * FROM pembeli WHERE nama_pembeli LIKE '%$cari%' OR id_pembeli LIKE '%$cari%' ORDER BY id_pembeli DESC");
} else {
  $data = mysqli_query($koneksi, "SELECT * FROM pembeli ORDER BY id_pembeli DESC");
}
?>
<!doctype html>
<html lang="id">
<head>
<meta charset="utf-8">
<meta name="viewport" content="width=device-width,initial-scale=1">
<title>Data Pembeli - KasirKu</title>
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
      <li class="nav-item"><a href="barang.php" class="nav-link">Barang</a></li>
      <li class="nav-item"><a href="pembeli.php" class="nav-link active text-light">Pembeli</a></li>
      <li class="nav-item"><a href="transaksi.php" class="nav-link">Transaksi</a></li>
      <li class="nav-item"><a href="laporan.php" class="nav-link">Laporan</a></li>
    </ul>
  </div>
</nav>

<div class="container mt-4">
  <div class="d-flex justify-content-between align-items-center mb-3">
    <h3 class="fw-semibold">🧍 Data Pembeli</h3>
    <button class="btn btn-purple btn-sm" data-bs-toggle="modal" data-bs-target="#modalTambah">+ Tambah Pembeli</button>
  </div>

  <!-- 🔍 Search Bar -->
  <form method="GET" class="card p-3 mb-4">
    <div class="row g-3 align-items-end">
      <div class="col-md-9">
        <label class="form-label">Cari Pembeli</label>
        <input type="text" name="cari" class="form-control" placeholder="Ketik nama atau ID pembeli..." value="<?= htmlspecialchars($cari) ?>">
      </div>
      <div class="col-md-3 d-flex gap-2">
        <button type="submit" class="btn btn-purple flex-fill">Terapkan</button>
        <a href="pembeli.php" class="btn btn-secondary flex-fill">Reset</a>
      </div>
    </div>
  </form>

  <div class="card p-3 shadow-sm">
    <table class="table table-dark table-striped align-middle mb-0">
      <thead>
        <tr>
          <th>ID</th><th>Nama</th><th>Alamat</th><th>Aksi</th>
        </tr>
      </thead>
      <tbody>
        <?php if (mysqli_num_rows($data) > 0): ?>
          <?php while($r=mysqli_fetch_assoc($data)): ?>
          <tr>
            <td><?= $r['id_pembeli'] ?></td>
            <td><?= htmlspecialchars($r['nama_pembeli']) ?></td>
            <td><?= htmlspecialchars($r['alamat']) ?></td>
            <td>
              <button class="btn btn-sm btn-edit me-1"
                data-bs-toggle="modal" data-bs-target="#modalEdit"
                data-id="<?= $r['id_pembeli'] ?>"
                data-nama="<?= htmlspecialchars($r['nama_pembeli']) ?>"
                data-alamat="<?= htmlspecialchars($r['alamat']) ?>">Edit</button>
              <a href="?hapus=<?= $r['id_pembeli'] ?>" class="btn btn-sm btn-delete" onclick="return confirm('Yakin hapus data ini?')">Hapus</a>
            </td>
          </tr>
          <?php endwhile; ?>
        <?php else: ?>
          <tr><td colspan="4" class="text-center text-secondary py-3">Tidak ada data pembeli ditemukan.</td></tr>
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
        <h5 class="modal-title">Tambah Pembeli</h5>
        <button class="btn-close btn-close-white" data-bs-dismiss="modal"></button>
      </div>
      <form method="POST">
        <div class="modal-body">
          <div class="mb-3"><label>Nama Pembeli</label><input type="text" name="nama" class="form-control" required></div>
          <div class="mb-3"><label>Alamat</label><textarea name="alamat" class="form-control" required></textarea></div>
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
        <h5 class="modal-title">Edit Pembeli</h5>
        <button class="btn-close btn-close-white" data-bs-dismiss="modal"></button>
      </div>
      <form method="POST">
        <div class="modal-body">
          <input type="hidden" name="id_pembeli" id="edit-id">
          <div class="mb-3"><label>Nama Pembeli</label><input type="text" name="nama" id="edit-nama" class="form-control" required></div>
          <div class="mb-3"><label>Alamat</label><textarea name="alamat" id="edit-alamat" class="form-control" required></textarea></div>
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
editModal.addEventListener('show.bs.modal', e => {
  const btn = e.relatedTarget;
  document.getElementById('edit-id').value = btn.getAttribute('data-id');
  document.getElementById('edit-nama').value = btn.getAttribute('data-nama');
  document.getElementById('edit-alamat').value = btn.getAttribute('data-alamat');
});
</script>

<?php if (isset($_SESSION['notif'])): ?>
<script>
Swal.fire({ icon: '<?= $_SESSION['notif'][0] ?>', title: '<?= $_SESSION['notif'][1] ?>', timer: 1500, showConfirmButton: false });
</script>
<?php unset($_SESSION['notif']); endif; ?>
</body>
</html>
