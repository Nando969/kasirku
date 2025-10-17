<?php
include 'backend/config/koneksi.php';
date_default_timezone_set('Asia/Jakarta');

// ===================== FILTER =====================
$where = "1=1";
$filter_info = "Semua Data";

if (!empty($_GET['tanggal_awal']) && !empty($_GET['tanggal_akhir'])) {
    $awal = $_GET['tanggal_awal'] . " 00:00:00";
    $akhir = $_GET['tanggal_akhir'] . " 23:59:59";
    $where .= " AND tanggal BETWEEN '$awal' AND '$akhir'";
    $filter_info = "Periode " . $_GET['tanggal_awal'] . " s.d " . $_GET['tanggal_akhir'];
}

if (!empty($_GET['pembeli'])) {
    $pembeli = strtoupper(trim($_GET['pembeli']));
    $where .= " AND p.nama_pembeli LIKE '%$pembeli%'";
    $filter_info .= " | Pembeli: $pembeli";
}

// ===================== CETAK MODE =====================
if (isset($_GET['cetak'])) {

    // Query transaksi utama
    $q_transaksi = mysqli_query($koneksi, "
      SELECT t.*, p.nama_pembeli, b.nama_barang 
      FROM transaksi t
      JOIN pembeli p ON t.id_pembeli=p.id_pembeli
      JOIN barang b ON t.id_barang=b.id_barang
      WHERE $where
      ORDER BY t.tanggal DESC
    ");

    // Total
    $q_total = mysqli_fetch_assoc(mysqli_query($koneksi, "
      SELECT COUNT(*) AS total_transaksi, SUM(total_harga) AS total_pendapatan 
      FROM transaksi t 
      JOIN pembeli p ON t.id_pembeli=p.id_pembeli 
      WHERE $where
    "));

    // Barang terlaris 3 besar
    $q_terlaris = mysqli_query($koneksi, "
      SELECT b.nama_barang, SUM(t.jumlah) AS total_beli
      FROM transaksi t
      JOIN pembeli p ON t.id_pembeli=p.id_pembeli
      JOIN barang b ON t.id_barang=b.id_barang
      WHERE $where
      GROUP BY b.nama_barang
      ORDER BY total_beli DESC
      LIMIT 3
    ");
    $barang_terlaris = array();
    while ($r = mysqli_fetch_assoc($q_terlaris)) { $barang_terlaris[] = $r; }

    // Pembeli terbanyak 3 besar
    $q_pembeli = mysqli_query($koneksi, "
      SELECT p.nama_pembeli, SUM(t.jumlah) AS total_barang, COUNT(t.id_transaksi) AS total_transaksi
      FROM transaksi t
      JOIN pembeli p ON t.id_pembeli = p.id_pembeli
      WHERE $where
      GROUP BY p.nama_pembeli
      ORDER BY total_barang DESC, total_transaksi DESC
      LIMIT 3
    ");
    $pembeli_terbanyak = array();
    while ($r = mysqli_fetch_assoc($q_pembeli)) { $pembeli_terbanyak[] = $r; }
    ?>
    <!doctype html>
    <html lang="id">
    <head>
    <meta charset="utf-8">
    <title>Laporan Transaksi</title>
    <style>
      body { font-family: Arial; margin: 20px; }
      h2, h4 { text-align: center; }
      table { width: 100%; border-collapse: collapse; margin-top: 20px; }
      th, td { border: 1px solid #000; padding: 6px; font-size: 13px; }
      th { background: #eee; }
      .summary, .extra { margin-top: 30px; font-size: 14px; }
      ul { margin: 5px 0 10px 20px; }
    </style>
    </head>
    <body onload="window.print()">
      <h2>Laporan Transaksi KasirKu</h2>
      <h4><?php echo $filter_info; ?></h4>

      <table>
        <thead>
          <tr>
            <th>ID</th><th>Pembeli</th><th>Barang</th><th>Jumlah</th><th>Total Harga</th><th>Tanggal</th>
          </tr>
        </thead>
        <tbody>
        <?php
        if (mysqli_num_rows($q_transaksi) > 0) {
            while ($r = mysqli_fetch_assoc($q_transaksi)) {
                echo "<tr>";
                echo "<td>{$r['id_transaksi']}</td>";
                echo "<td>{$r['nama_pembeli']}</td>";
                echo "<td>{$r['nama_barang']}</td>";
                echo "<td>{$r['jumlah']}</td>";
                echo "<td>Rp " . number_format($r['total_harga'], 0, ',', '.') . "</td>";
                echo "<td>" . date('d/m/Y H:i', strtotime($r['tanggal'])) . "</td>";
                echo "</tr>";
            }
        } else {
            echo '<tr><td colspan="6" align="center">Tidak ada data transaksi</td></tr>';
        }
        ?>
        </tbody>
      </table>

      <div class="summary">
        <p><strong>Total Transaksi:</strong> <?php echo $q_total['total_transaksi']; ?></p>
        <p><strong>Total Pendapatan:</strong> Rp <?php echo number_format($q_total['total_pendapatan'], 0, ',', '.'); ?></p>
      </div>

      <div class="extra">
        <h4>3 Barang Terlaris</h4>
        <ul>
          <?php
          if (!empty($barang_terlaris)) {
              foreach ($barang_terlaris as $b) {
                  echo "<li>{$b['nama_barang']} ({$b['total_beli']}x)</li>";
              }
          } else echo "<li>Tidak ada data</li>";
          ?>
        </ul>

        <h4>3 Pembeli Terbanyak</h4>
        <ul>
          <?php
          if (!empty($pembeli_terbanyak)) {
              foreach ($pembeli_terbanyak as $p) {
                  echo "<li>{$p['nama_pembeli']} - {$p['total_barang']} barang ({$p['total_transaksi']} transaksi)</li>";
              }
          } else echo "<li>Tidak ada data</li>";
          ?>
        </ul>

        <p><strong>Dicetak pada:</strong> <?php echo date("d/m/Y H:i"); ?></p>
      </div>
    </body>
    </html>
    <?php
    exit;
}

// ===================== QUERY UNTUK HALAMAN LAPORAN =====================
$q_transaksi = mysqli_query($koneksi, "
  SELECT t.*, p.nama_pembeli, b.nama_barang 
  FROM transaksi t
  JOIN pembeli p ON t.id_pembeli=p.id_pembeli
  JOIN barang b ON t.id_barang=b.id_barang
  WHERE $where
  ORDER BY t.tanggal DESC
");

$q_total_transaksi = mysqli_query($koneksi, "
  SELECT COUNT(*) AS total 
  FROM transaksi t 
  JOIN pembeli p ON t.id_pembeli=p.id_pembeli 
  WHERE $where
");
$q_total_pendapatan = mysqli_query($koneksi, "
  SELECT SUM(t.total_harga) AS total 
  FROM transaksi t 
  JOIN pembeli p ON t.id_pembeli=p.id_pembeli 
  WHERE $where
");
$d_total_transaksi = mysqli_fetch_assoc($q_total_transaksi);
$d_total_pendapatan = mysqli_fetch_assoc($q_total_pendapatan);

// Barang terlaris
$q_terlaris = mysqli_query($koneksi, "
  SELECT b.nama_barang, SUM(t.jumlah) AS total_beli
  FROM transaksi t
  JOIN pembeli p ON t.id_pembeli=p.id_pembeli
  JOIN barang b ON t.id_barang=b.id_barang
  WHERE $where
  GROUP BY b.nama_barang
  ORDER BY total_beli DESC
  LIMIT 3
");
$barang_terlaris = array();
while ($r = mysqli_fetch_assoc($q_terlaris)) { $barang_terlaris[] = $r; }

// Pembeli terbanyak
$q_pembeli = mysqli_query($koneksi, "
  SELECT p.nama_pembeli, SUM(t.jumlah) AS total_barang, COUNT(t.id_transaksi) AS total_transaksi
  FROM transaksi t
  JOIN pembeli p ON t.id_pembeli = p.id_pembeli
  WHERE $where
  GROUP BY p.nama_pembeli
  ORDER BY total_barang DESC, total_transaksi DESC
  LIMIT 3
");
$pembeli_terbanyak = array();
while ($r = mysqli_fetch_assoc($q_pembeli)) { $pembeli_terbanyak[] = $r; }
?>
<!doctype html>
<html lang="id">
<head>
<meta charset="utf-8">
<meta name="viewport" content="width=device-width,initial-scale=1">
<title>Laporan - KasirKu</title>
<link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
<script src="https://cdn.jsdelivr.net/npm/sweetalert2@11"></script>
<style>
body { background:#0b1220; color:#e5e7eb; }
.navbar { background:#111827 !important; }
.card { background:#1f2937; border:1px solid #2d3748; color:#e5e7eb; }
.btn-purple { background:#7C3AED; color:#fff; }
.btn-purple:hover { background:#6D28D9; }
input { background:#111827 !important; color:#e5e7eb !important; border-color:#374151 !important; }
input::placeholder { color:#e5e7eb !important; opacity:1; }
.table-dark th { background:#111827 !important; }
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
      <li class="nav-item"><a href="transaksi.php" class="nav-link">Transaksi</a></li>
      <li class="nav-item"><a href="laporan.php" class="nav-link active text-light">Laporan</a></li>
    </ul>
  </div>
</nav>

<div class="container mt-4">
  <h3 class="fw-semibold mb-3">📊 Laporan Transaksi</h3>

  <!-- FILTER -->
  <form method="GET" class="card p-3 mb-4">
    <div class="row g-3 align-items-end">
      <div class="col-md-3">
        <label>Tanggal Awal</label>
        <input type="date" name="tanggal_awal" class="form-control" value="<?php echo isset($_GET['tanggal_awal']) ? $_GET['tanggal_awal'] : ''; ?>">
      </div>
      <div class="col-md-3">
        <label>Tanggal Akhir</label>
        <input type="date" name="tanggal_akhir" class="form-control" value="<?php echo isset($_GET['tanggal_akhir']) ? $_GET['tanggal_akhir'] : ''; ?>">
      </div>
      <div class="col-md-3">
        <label style="color:#fff;">Cari Pembeli</label>
        <input type="text" name="pembeli" class="form-control" placeholder="Nama pembeli..." value="<?php echo isset($_GET['pembeli']) ? htmlspecialchars($_GET['pembeli']) : ''; ?>">
      </div>
      <div class="col-md-3 d-flex gap-2">
        <button type="submit" class="btn btn-purple flex-fill">Terapkan</button>
        <a href="laporan.php" class="btn btn-secondary flex-fill">Reset</a>
      </div>
    </div>
  </form>

  <!-- STATISTIK -->
  <div class="row g-3 mb-4">
    <div class="col-md-3"><div class="card p-3 text-center"><h6>Total Transaksi</h6><h4><?php echo $d_total_transaksi['total']; ?></h4></div></div>
    <div class="col-md-3"><div class="card p-3 text-center"><h6>Total Pendapatan</h6><h4>Rp <?php echo number_format($d_total_pendapatan['total'],0,',','.'); ?></h4></div></div>
    <div class="col-md-3"><div class="card p-3 text-center"><h6>3 Barang Terlaris</h6><ul class="list-unstyled mb-0"><?php foreach($barang_terlaris as $b){echo "<li>{$b['nama_barang']} <small>({$b['total_beli']}x)</small></li>";} ?></ul></div></div>
    <div class="col-md-3"><div class="card p-3 text-center"><h6>3 Pembeli Terbanyak</h6><ul class="list-unstyled mb-0"><?php foreach($pembeli_terbanyak as $p){echo "<li>{$p['nama_pembeli']} <small>({$p['total_barang']} barang)</small></li>";} ?></ul></div></div>
  </div>

  <!-- TABEL -->
  <div class="card p-3">
    <div class="d-flex justify-content-between align-items-center mb-2">
      <h5 class="fw-semibold">Daftar Transaksi</h5>
      <button type="button" id="btnCetak" class="btn btn-outline-light btn-sm">🖨 Cetak Laporan</button>
    </div>
    <table class="table table-dark table-striped align-middle mb-0">
      <thead><tr><th>ID</th><th>Pembeli</th><th>Barang</th><th>Jumlah</th><th>Total</th><th>Tanggal</th></tr></thead>
      <tbody>
      <?php
      if (mysqli_num_rows($q_transaksi) > 0) {
          while ($r = mysqli_fetch_assoc($q_transaksi)) {
              echo "<tr><td>{$r['id_transaksi']}</td><td>{$r['nama_pembeli']}</td><td>{$r['nama_barang']}</td><td>{$r['jumlah']}</td><td>Rp ".number_format($r['total_harga'],0,',','.')."</td><td>".date('d/m/Y H:i', strtotime($r['tanggal']))."</td></tr>";
          }
      } else echo '<tr><td colspan="6" class="text-center text-secondary py-3">Tidak ada data transaksi</td></tr>';
      ?>
      </tbody>
    </table>
  </div>
</div>

<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js"></script>
<script src="https://cdn.jsdelivr.net/npm/sweetalert2@11"></script>
<script>
document.getElementById("btnCetak").addEventListener("click", function() {
  Swal.fire({
    title: 'Cetak Laporan?',
    text: 'Laporan akan dibuka dalam format siap cetak.',
    icon: 'info',
    showCancelButton: true,
    confirmButtonText: 'Cetak Sekarang',
    cancelButtonText: 'Batal',
    background: '#1f2937',
    color: '#fff'
  }).then(function(result) {
    if (result.isConfirmed) {
      let url = window.location.href;
      if (url.indexOf('?') === -1) url += '?cetak=1';
      else url += '&cetak=1';
      window.open(url, '_blank');
    }
  });
});
</script>
</body>
</html>
