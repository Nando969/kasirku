<!doctype html>
<html lang="id">
<head>
  <meta charset="utf-8">
  <meta name="viewport" content="width=device-width,initial-scale=1">
  <title>Login - KasirKu</title>
  <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
  <style>
    body {
      background: linear-gradient(135deg, #0b1220, #1f2937);
      color: #e5e7eb;
      height: 100vh;
      display: flex;
      align-items: center;
      justify-content: center;
      font-family: 'Poppins', sans-serif;
    }
    .card {
      background: #111827;
      color: #e5e7eb;
      border: 1px solid #2d3748;
      border-radius: 1rem;
      box-shadow: 0 0 25px rgba(0,0,0,0.4);
      transition: all 0.3s ease;
    }
    .card:hover {
      transform: scale(1.02);
      box-shadow: 0 0 35px rgba(124,58,237,0.4);
    }
    .btn-purple {
      background: #7C3AED;
      color: #fff;
      border: none;
      font-weight: 500;
    }
    .btn-purple:hover {
      background: #6D28D9;
    }
    .logo {
      font-size: 3rem;
      color: #7C3AED;
      margin-bottom: 10px;
    }
    .footer-text {
      color: #9ca3af;
      font-size: 0.9rem;
    }
  </style>
</head>
<body>

  <div class="container text-center">
    <div class="row justify-content-center">
      <div class="col-md-4">
        <div class="card p-4">
          <div class="card-body">
            <div class="logo">🛒</div>
            <h3 class="fw-bold mb-3">Selamat Datang di <span style="color:#7C3AED;">KasirKu</span></h3>
            <p class="text-secondary mb-4">Masuk ke dashboard untuk mengelola transaksi</p>

            <form method="post">
              <button type="submit" name="masuk" class="btn btn-purple w-100 py-2">Masuk</button>
            </form>

            <?php
            if (isset($_POST['masuk'])) {
              // Logika login sederhana pakai if else
              $masuk = true; // ganti ke false untuk simulasi gagal

              if ($masuk) {
                echo "<div class='alert alert-success mt-3'>Login berhasil! Mengalihkan ke dashboard...</div>";
                echo "<script>
                        setTimeout(function(){
                          window.location='dashboard.php';
                        }, 1200);
                      </script>";
              } else {
                echo "<div class='alert alert-danger mt-3'>Login gagal! Coba lagi.</div>";
              }
            }
            ?>
          </div>
        </div>
        <p class="footer-text mt-3">© 2025 KasirKu | UTS Basis Data</p>
      </div>
    </div>
  </div>

</body>
</html>
