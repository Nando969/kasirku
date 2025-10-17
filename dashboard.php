<?php
include 'backend/config/koneksi.php';

// Total transaksi
$qTransaksi = mysqli_query($koneksi, "SELECT COUNT(*) AS total FROM transaksi");
$rowTrans = mysqli_fetch_assoc($qTransaksi);
$totalTransaksi = isset($rowTrans['total']) ? $rowTrans['total'] : 0;

// Total pendapatan
$qPendapatan = mysqli_query($koneksi, "SELECT SUM(total_harga) AS pendapatan FROM transaksi");
$rowPend = mysqli_fetch_assoc($qPendapatan);
$totalPendapatan = isset($rowPend['pendapatan']) ? $rowPend['pendapatan'] : 0;

// Jumlah barang
$qBarang = mysqli_query($koneksi, "SELECT COUNT(*) AS jml FROM barang");
$rowBarang = mysqli_fetch_assoc($qBarang);
$jumlahBarang = isset($rowBarang['jml']) ? $rowBarang['jml'] : 0;

// Barang terlaris
$q_terlaris = mysqli_query($koneksi, "
  SELECT b.nama_barang, SUM(t.jumlah) AS total_jual
  FROM transaksi t
  JOIN barang b ON t.id_barang=b.id_barang
  GROUP BY t.id_barang
  HAVING total_jual = (
    SELECT MAX(total_jual)
    FROM (
      SELECT SUM(jumlah) AS total_jual
      FROM transaksi
      GROUP BY id_barang
    ) AS sub
  )
  ORDER BY b.nama_barang ASC
");

$barang_terlaris = [];
while ($row = mysqli_fetch_assoc($q_terlaris)) {
  $barang_terlaris[] = $row['nama_barang'];
}
$barang_terlaris_text = !empty($barang_terlaris) ? implode(', ', $barang_terlaris) : '-';

// Transaksi terbaru
$transaksiTerbaru = mysqli_query($koneksi, "
  SELECT t.*, p.nama_pembeli, b.nama_barang 
  FROM transaksi t
  JOIN pembeli p ON t.id_pembeli = p.id_pembeli
  JOIN barang b ON t.id_barang = b.id_barang
  ORDER BY t.tanggal DESC
  LIMIT 5
");
?>
<!doctype html>
<html lang="id">
<head>
  <meta charset="utf-8">
  <meta name="viewport" content="width=device-width,initial-scale=1">
  <title>Dashboard - 🛒KasirKu</title>
  <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
  <script src="https://cdn.jsdelivr.net/npm/chart.js@4.4.0/dist/chart.umd.min.js"></script>
  <style>
    body { background-color: #0b1220; color: #e5e7eb; }
    .navbar { background-color: #111827 !important; }
    .card { background-color: #1f2937; border: 1px solid #2d3748; color: #e5e7eb; }
    .card-title { font-weight: 600; }
    .btn-purple { background-color: #7C3AED; color: white; }
    .btn-purple:hover { background-color: #6D28D9; }
    .text-purple { color: #A78BFA; }
    .chart-container { height: 260px; }
  </style>
</head>
<body>

<nav class="navbar navbar-expand-lg navbar-dark shadow">
  <div class="container">
    <a class="navbar-brand fw-bold text-light" href="#">KasirKu</a>
    <ul class="navbar-nav ms-auto">
      <li class="nav-item"><a href="dashboard.php" class="nav-link active text-purple">Dashboard</a></li>
      <li class="nav-item"><a href="barang.php" class="nav-link">Barang</a></li>
      <li class="nav-item"><a href="pembeli.php" class="nav-link">Pembeli</a></li>
      <li class="nav-item"><a href="transaksi.php" class="nav-link">Transaksi</a></li>
      <li class="nav-item"><a href="laporan.php" class="nav-link">Laporan</a></li>
    </ul>
  </div>
</nav>

<div class="container mt-5">

  <h3 class="fw-semibold mb-4">Dashboard KasirKu</h3>

  <!-- Statistik -->
  <div class="row g-4 mb-4">
    <div class="col-md-3">
      <div class="card p-3 shadow-sm">
        <div class="card-title text-sm">Total Transaksi</div>
        <h2 class="fw-bold"><?= $totalTransaksi ?></h2>
      </div>
    </div>
    <div class="col-md-3">
      <div class="card p-3 shadow-sm">
        <div class="card-title text-sm">Total Pendapatan</div>
        <h2 class="fw-bold">Rp <?= number_format($totalPendapatan, 0, ',', '.') ?></h2>
      </div>
    </div>
    <div class="col-md-3">
      <div class="card p-3 shadow-sm">
        <div class="card-title text-sm">Jumlah Barang</div>
        <h2 class="fw-bold"><?= $jumlahBarang ?></h2>
      </div>
    </div>
    <div class="col-md-3">
      <div class="card p-3 shadow-sm">
        <div class="card-title text-sm">Barang Terlaris</div>
        <h2 class="fw-bold"><?= $barang_terlaris_text ?></h2>
      </div>
    </div>
  </div>

  <!-- Grafik dan Transaksi -->
  <div class="row g-4">
    <div class="col-lg-8">
      <div class="card p-4">
        <h5 class="mb-3">Grafik Pendapatan Harian (7 Hari Terakhir)</h5>
        <div class="chart-container">
          <canvas id="chartPendapatan"></canvas>
        </div>
      </div>
    </div>

    <div class="col-lg-4">
      <div class="card p-3">
        <h5 class="mb-3">Transaksi Terbaru</h5>
        <ul class="list-group list-group-flush">
          <?php if (mysqli_num_rows($transaksiTerbaru)): ?>
            <?php while ($t = mysqli_fetch_assoc($transaksiTerbaru)): ?>
              <li class="list-group-item bg-transparent text-light border-secondary">
                <div class="d-flex justify-content-between">
                  <div>
                    <strong><?= $t['nama_pembeli'] ?></strong><br>
                    <small><?= $t['nama_barang'] ?> (<?= $t['jumlah'] ?>x)</small>
                  </div>
                  <span class="text-purple">Rp <?= number_format($t['total_harga'], 0, ',', '.') ?></span>
                </div>
              </li>
            <?php endwhile; ?>
          <?php else: ?>
            <li class="list-group-item bg-transparent text-secondary">Belum ada transaksi</li>
          <?php endif; ?>
        </ul>
      </div>
    </div>
  </div>

</div>

<!-- Grafik Pendapatan Harian -->
<script>
const ctx = document.getElementById('chartPendapatan');

<?php
// 🔹 Ambil total pendapatan per hari (7 hari terakhir)
$grafik = mysqli_query($koneksi, "
  SELECT DATE(tanggal) AS tgl, SUM(total_harga) AS total
  FROM transaksi
  GROUP BY DATE(tanggal)
  ORDER BY DATE(tanggal) DESC
  LIMIT 7
");

$labels = [];
$values = [];

while ($row = mysqli_fetch_assoc($grafik)) {
  $labels[] = date('d M', strtotime($row['tgl']));
  $values[] = (float)$row['total'];
}

// Balik urutan biar urut dari hari lama ke baru
$labels = array_reverse($labels);
$values = array_reverse($values);

$jsLabels = json_encode($labels);
$jsValues = json_encode($values);
?>

const data = {
  labels: <?= $jsLabels ?>,
  datasets: [{
    label: 'Pendapatan Harian',
    data: <?= $jsValues ?>,
    borderColor: '#7C3AED',
    backgroundColor: 'rgba(124,58,237,0.25)',
    fill: true,
    tension: 0.4
  }]
};

new Chart(ctx, {
  type: 'line',
  data: data,
  options: {
    scales: {
      y: { ticks: { color: '#ddd' }, grid: { color: '#2d3748' } },
      x: { ticks: { color: '#ccc' }, grid: { color: '#2d3748' } }
    },
    plugins: { legend: { labels: { color: '#ccc' } } }
  }
});
</script>

<!-- Pengingat Stok Menipis -->
<div class="card p-3 mt-4">
  <h5 class="fw-semibold text-warning mb-3">⚠️ Barang Stok Menipis</h5>
  <?php
  $q_stok_tipis = mysqli_query($koneksi, "SELECT * FROM barang WHERE stok <= 5 ORDER BY stok ASC");
  if (mysqli_num_rows($q_stok_tipis) > 0) {
      echo '<table class="table table-dark table-striped mb-0">';
      echo '<thead><tr><th>ID</th><th>Nama Barang</th><th>Harga</th><th>Stok</th></tr></thead><tbody>';
      while ($b = mysqli_fetch_assoc($q_stok_tipis)) {
          echo '<tr>';
          echo '<td>'.$b['id_barang'].'</td>';
          echo '<td>'.$b['nama_barang'].'</td>';
          echo '<td>Rp '.number_format($b['harga'],0,',','.').'</td>';
          echo '<td><span class="badge bg-danger">'.$b['stok'].'</span></td>';
          echo '</tr>';
      }
      echo '</tbody></table>';
  } else {
      echo '<p class="text-success mb-0">✅ Semua stok aman.</p>';
  }
  ?>
</div>

<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js"></script>
</body>
</html>
