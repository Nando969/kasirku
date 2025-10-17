<?php
include 'backend/config/koneksi.php';
date_default_timezone_set('Asia/Jakarta');
session_start();

// 🔹 Generate ID Transaksi Otomatis
function generateId($koneksi) {
  $q = mysqli_query($koneksi, "SELECT id_transaksi FROM transaksi ORDER BY id_transaksi DESC LIMIT 1");
  $last = mysqli_fetch_assoc($q);
  $num = $last ? intval(substr($last['id_transaksi'], 1)) + 1 : 1;
  return 'T' . str_pad($num, 3, '0', STR_PAD_LEFT);
}

// 🔹 Tambah Transaksi
if (isset($_POST['tambah'])) {
  $id_transaksi = generateId($koneksi);
  $id_pembeli   = $_POST['id_pembeli'];
  $id_barang    = $_POST['id_barang'];
  $jumlah       = intval($_POST['jumlah']);
  $tanggal      = date('Y-m-d H:i:s');

  $barang = mysqli_fetch_assoc(mysqli_query($koneksi, "SELECT harga, stok FROM barang WHERE id_barang='$id_barang'"));
  if (!$barang) {
    $_SESSION['notif'] = ['error', 'Barang tidak ditemukan!'];
    header("Location: transaksi.php"); exit;
  }

  if ($barang['stok'] < $jumlah) {
    $_SESSION['notif'] = ['error', 'Stok tidak mencukupi!'];
    header("Location: transaksi.php"); exit;
  }

  $total_harga = $barang['harga'] * $jumlah;

  mysqli_autocommit($koneksi, false);
  $ok1 = mysqli_query($koneksi, "INSERT INTO transaksi VALUES('$id_transaksi','$id_pembeli','$id_barang','$jumlah','$total_harga','$tanggal')");
  $ok2 = mysqli_query($koneksi, "UPDATE barang SET stok = stok - $jumlah WHERE id_barang='$id_barang'");

  if ($ok1 && $ok2) {
    mysqli_commit($koneksi);
    $_SESSION['notif'] = ['success', 'Transaksi berhasil ditambahkan!'];
  } else {
    mysqli_rollback($koneksi);
    $_SESSION['notif'] = ['error', 'Gagal menambah transaksi!'];
  }
  mysqli_autocommit($koneksi, true);
  header("Location: transaksi.php"); exit;
}

// 🔹 Hapus Transaksi
if (isset($_GET['hapus'])) {
  $id_transaksi = $_GET['hapus'];
  $data = mysqli_fetch_assoc(mysqli_query($koneksi, "SELECT id_barang, jumlah FROM transaksi WHERE id_transaksi='$id_transaksi'"));
  if ($data) {
    mysqli_autocommit($koneksi, false);
    $ok1 = mysqli_query($koneksi, "UPDATE barang SET stok = stok + {$data['jumlah']} WHERE id_barang='{$data['id_barang']}'");
    $ok2 = mysqli_query($koneksi, "DELETE FROM transaksi WHERE id_transaksi='$id_transaksi'");
    if ($ok1 && $ok2) {
      mysqli_commit($koneksi);
      $_SESSION['notif'] = ['info', 'Transaksi dihapus & stok dikembalikan!'];
    } else {
      mysqli_rollback($koneksi);
      $_SESSION['notif'] = ['error', 'Gagal menghapus transaksi!'];
    }
    mysqli_autocommit($koneksi, true);
  }
  header("Location: transaksi.php"); exit;
}

// 🔹 Tampilkan Data
$where = "1=1";
$filter_info = "Semua Transaksi";
if (!empty($_GET['pembeli'])) {
  $pembeli = mysqli_real_escape_string($koneksi, strtoupper(trim($_GET['pembeli'])));
  $where .= " AND p.nama_pembeli LIKE '%$pembeli%'";
  $filter_info = "Pencarian pembeli: $pembeli";
}

$q_transaksi = mysqli_query($koneksi, "
  SELECT t.*, p.nama_pembeli, b.nama_barang 
  FROM transaksi t
  JOIN pembeli p ON t.id_pembeli = p.id_pembeli
  JOIN barang b ON t.id_barang = b.id_barang
  WHERE $where
  ORDER BY t.tanggal DESC
");

$q_pembeli = mysqli_query($koneksi, "SELECT * FROM pembeli ORDER BY nama_pembeli ASC");
$q_barang  = mysqli_query($koneksi, "SELECT * FROM barang ORDER BY nama_barang ASC");
?>
<!doctype html>
<html lang="id">
<head>
<meta charset="utf-8">
<meta name="viewport" content="width=device-width,initial-scale=1">
<title>Transaksi - KasirKu</title>
<link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
<link href="https://cdn.jsdelivr.net/npm/select2@4.1.0-rc.0/dist/css/select2.min.css" rel="stylesheet" />
<script src="https://cdn.jsdelivr.net/npm/sweetalert2@11"></script>
<style>
body { background:#0b1220; color:#e5e7eb; }
.navbar { background:#111827 !important; }
.card { background:#1f2937; border:1px solid #2d3748; color:#e5e7eb; }
.btn-purple { background:#7C3AED; color:#fff; border:none; }
.btn-purple:hover { background:#6D28D9; }
input, select { background:#111827 !important; color:#e5e7eb !important; border-color:#374151 !important; }
::placeholder { color:#fff !important; opacity:0.8; }
.table-dark th { background:#111827 !important; }

/* Select2 Dark */
.select2-container .select2-selection--single {
  background-color: #111827 !important;
  border: 1px solid #374151 !important;
  color: #e5e7eb !important;
  height: 38px;
}
.select2-container--default .select2-selection__rendered {
  color: #e5e7eb !important;
  line-height: 36px;
}
.select2-dropdown {
  background-color: #1f2937 !important;
  color: #e5e7eb !important;
  border: 1px solid #374151 !important;
}
.select2-results__option--highlighted {
  background-color: #7C3AED !important;
  color: white !important;
}
</style>
</head>
<body>
<nav class="navbar navbar-expand-lg navbar-dark">
  <div class="container">
    <a class="navbar-brand fw-bold text-light" href="#">KasirKu</a>
    <ul class="navbar-nav ms-auto">
      <li class="nav-item"><a href="dashboard.php" class="nav-link">Dashboard</a></li>
      <li class="nav-item"><a href="barang.php" class="nav-link">Barang</a></li>
      <li class="nav-item"><a href="pembeli.php" class="nav-link">Pembeli</a></li>
      <li class="nav-item"><a href="transaksi.php" class="nav-link active text-light">Transaksi</a></li>
      <li class="nav-item"><a href="laporan.php" class="nav-link">Laporan</a></li>
    </ul>
  </div>
</nav>

<div class="container mt-4">
  <div class="d-flex justify-content-between align-items-center mb-3">
    <h3 class="fw-semibold">🧾 Data Transaksi</h3>
    <button class="btn btn-purple btn-sm" data-bs-toggle="modal" data-bs-target="#modalTambah">+ Tambah</button>
  </div>

  <!-- 🔍 Search -->
  <form method="GET" class="card p-3 mb-4">
    <div class="row g-3 align-items-end">
      <div class="col-md-9">
        <label class="form-label">Cari Nama Pembeli</label>
        <input type="text" name="pembeli" class="form-control" placeholder="Ketik nama pembeli..." value="<?php echo isset($_GET['pembeli']) ? $_GET['pembeli'] : ''; ?>">
      </div>
      <div class="col-md-3 d-flex gap-2">
        <button type="submit" class="btn btn-purple flex-fill">Terapkan</button>
        <a href="transaksi.php" class="btn btn-secondary flex-fill">Reset</a>
      </div>
    </div>
  </form>

  <div class="alert alert-dark border-secondary py-2 mb-3">
    <strong>Filter aktif:</strong> <?php echo $filter_info; ?>
  </div>

  <div class="card p-3">
    <table class="table table-dark table-striped align-middle mb-0">
      <thead><tr>
        <th>ID</th><th>Pembeli</th><th>Barang</th><th>Jumlah</th><th>Total</th><th>Tanggal</th><th>Aksi</th>
      </tr></thead>
      <tbody>
        <?php if (mysqli_num_rows($q_transaksi) > 0): while($r=mysqli_fetch_assoc($q_transaksi)): ?>
        <tr>
          <td><?php echo $r['id_transaksi']; ?></td>
          <td><?php echo $r['nama_pembeli']; ?></td>
          <td><?php echo $r['nama_barang']; ?></td>
          <td><?php echo $r['jumlah']; ?></td>
          <td>Rp <?php echo number_format($r['total_harga'],0,',','.'); ?></td>
          <td><?php echo date('d/m/Y H:i', strtotime($r['tanggal'])); ?></td>
          <td><a href="?hapus=<?php echo $r['id_transaksi']; ?>" class="btn btn-danger btn-sm" onclick="return confirm('Yakin hapus transaksi ini?')">Hapus</a></td>
        </tr>
        <?php endwhile; else: ?>
        <tr><td colspan="7" class="text-center text-secondary py-3">Tidak ada data transaksi</td></tr>
        <?php endif; ?>
      </tbody>
    </table>
  </div>
</div>

<!-- Modal Tambah -->
<div class="modal fade" id="modalTambah" tabindex="-1">
  <div class="modal-dialog">
    <form method="POST" class="modal-content bg-dark text-light border-secondary">
      <div class="modal-header border-secondary">
        <h5 class="modal-title">Tambah Transaksi</h5>
        <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal"></button>
      </div>
      <div class="modal-body">
        <label>Pembeli</label>
        <select name="id_pembeli" id="selectPembeli" class="form-control mb-2" required>
          <option value="">-- Pilih Pembeli --</option>
          <?php mysqli_data_seek($q_pembeli, 0); while($p=mysqli_fetch_assoc($q_pembeli)): ?>
            <option value="<?php echo $p['id_pembeli']; ?>"><?php echo $p['nama_pembeli']; ?></option>
          <?php endwhile; ?>
        </select>
        <label>Barang</label>
        <select name="id_barang" id="selectBarang" class="form-control mb-2" required>
          <option value="">-- Pilih Barang --</option>
          <?php mysqli_data_seek($q_barang, 0); while($b=mysqli_fetch_assoc($q_barang)): ?>
            <option value="<?php echo $b['id_barang']; ?>"><?php echo $b['nama_barang']; ?> (Stok: <?php echo $b['stok']; ?>)</option>
          <?php endwhile; ?>
        </select>
        <label>Jumlah</label>
        <input name="jumlah" type="number" min="1" class="form-control" required>
      </div>
      <div class="modal-footer border-secondary">
        <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Batal</button>
        <button type="submit" name="tambah" class="btn btn-purple">Simpan</button>
      </div>
    </form>
  </div>
</div>

<!-- Scripts -->
<script src="https://code.jquery.com/jquery-3.6.0.min.js"></script>
<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js"></script>
<script src="https://cdn.jsdelivr.net/npm/select2@4.1.0-rc.0/dist/js/select2.min.js"></script>

<script>
$(document).ready(function(){
  $('#selectPembeli').select2({
    theme: 'default',
    width: '100%',
    placeholder: 'Pilih Pembeli',
    dropdownParent: $('#modalTambah') // penting agar dropdown tampil di atas modal
  });
  $('#selectBarang').select2({
    theme: 'default',
    width: '100%',
    placeholder: 'Pilih Barang',
    dropdownParent: $('#modalTambah')
  });
});


<?php if(isset($_SESSION['notif'])): ?>
Swal.fire({
  icon: '<?php echo $_SESSION['notif'][0]; ?>',
  title: '<?php echo ucfirst($_SESSION['notif'][0]); ?>',
  text: '<?php echo $_SESSION['notif'][1]; ?>',
  timer: 1500,
  showConfirmButton: false
});
<?php unset($_SESSION['notif']); endif; ?>
</script>
</body>
</html>
