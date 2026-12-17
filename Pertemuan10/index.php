<?php
require_once 'session.php';
if (!isset($_SESSION['user_id'])) {
    redirect('login.php');
}
require_once 'koneksi.php';

function redirectWith(string $type, string $message): void
{
    $param = $type === 'err' ? 'err' : 'msg';
    header('Location: index.php?' . $param . '=' . urlencode($message));
    exit;
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    checkCsrf();
    $action = $_POST['action'] ?? '';

    if ($action === 'create') {
        $judul = trim($_POST['judul'] ?? '');
        $penulis = trim($_POST['penulis'] ?? '');
        $edisi = trim($_POST['edisi'] ?? '');
        $stok = filter_input(INPUT_POST, 'stok', FILTER_VALIDATE_INT);
        $kategori = trim($_POST['kategori'] ?? 'Umum');
        $tahun = filter_input(INPUT_POST, 'tahun_terbit', FILTER_VALIDATE_INT);

        if ($judul === '' || $penulis === '' || $edisi === '') {
            redirectWith('err', 'Judul, penulis, dan edisi wajib diisi.');
        }
        if ($stok === false || $stok < 0) {
            redirectWith('err', 'Stok awal harus berupa angka 0 atau lebih.');
        }
        if ($tahun === false || $tahun < 1900 || $tahun > 2100) {
            redirectWith('err', 'Tahun terbit tidak valid.');
        }

        $stmt = mysqli_prepare(
            $conn,
            'INSERT INTO buku (judul, penulis, edisi, stok, kategori, tahun_terbit) VALUES (?, ?, ?, ?, ?, ?)'
        );
        mysqli_stmt_bind_param($stmt, 'sssisi', $judul, $penulis, $edisi, $stok, $kategori, $tahun);

        if (mysqli_stmt_execute($stmt)) {
            mysqli_stmt_close($stmt);
            redirectWith('msg', "Buku \"$judul\" berhasil ditambahkan.");
        }
        mysqli_stmt_close($stmt);
        redirectWith('err', 'Gagal menambahkan buku.');
    }

    if ($action === 'update') {
        $id = filter_input(INPUT_POST, 'id', FILTER_VALIDATE_INT);
        $edisi = trim($_POST['edisi'] ?? '');
        $stok = filter_input(INPUT_POST, 'stok', FILTER_VALIDATE_INT);

        if (!$id || $edisi === '' || $stok === false || $stok < 0) {
            redirectWith('err', 'Data pembaruan tidak valid.');
        }

        $stmt = mysqli_prepare($conn, 'UPDATE buku SET edisi = ?, stok = ? WHERE id = ?');
        mysqli_stmt_bind_param($stmt, 'sii', $edisi, $stok, $id);

        if (mysqli_stmt_execute($stmt)) {
            mysqli_stmt_close($stmt);
            redirectWith('msg', 'Stok dan edisi buku berhasil diperbarui.');
        }
        mysqli_stmt_close($stmt);
        redirectWith('err', 'Gagal memperbarui data buku.');
    }

    if ($action === 'adjust_stock') {
        $id = filter_input(INPUT_POST, 'id', FILTER_VALIDATE_INT);
        $delta = filter_input(INPUT_POST, 'delta', FILTER_VALIDATE_INT);

        if ($id && ($delta === 1 || $delta === -1)) {
            $stmt = mysqli_prepare($conn, 'UPDATE buku SET stok = GREATEST(0, stok + ?) WHERE id = ?');
            mysqli_stmt_bind_param($stmt, 'ii', $delta, $id);
            mysqli_stmt_execute($stmt);
            mysqli_stmt_close($stmt);
            redirectWith('msg', 'Stok buku diperbarui.');
        }
        redirectWith('err', 'Gagal mengubah stok.');
    }

    if ($action === 'delete') {
        $id = filter_input(INPUT_POST, 'id', FILTER_VALIDATE_INT);
        if ($id) {
            $stmt = mysqli_prepare($conn, 'DELETE FROM buku WHERE id = ?');
            mysqli_stmt_bind_param($stmt, 'i', $id);
            mysqli_stmt_execute($stmt);
            mysqli_stmt_close($stmt);
            redirectWith('msg', 'Buku berhasil dihapus.');
        }
        redirectWith('err', 'Gagal menghapus buku.');
    }
}

$editBook = null;
$editId = filter_input(INPUT_GET, 'edit', FILTER_VALIDATE_INT);
if ($editId) {
    $stmt = mysqli_prepare($conn, 'SELECT * FROM buku WHERE id = ?');
    mysqli_stmt_bind_param($stmt, 'i', $editId);
    mysqli_stmt_execute($stmt);
    $res = mysqli_stmt_get_result($stmt);
    $editBook = mysqli_fetch_assoc($res) ?: null;
    mysqli_stmt_close($stmt);
}

$search = trim($_GET['q'] ?? '');
$filterKategori = trim($_GET['kategori'] ?? 'ALL');

$sql = 'SELECT * FROM buku WHERE 1=1';
$types = '';
$params = [];

if ($search !== '') {
    $sql .= ' AND (judul LIKE ? OR penulis LIKE ? OR edisi LIKE ?)';
    $like = '%' . $search . '%';
    $types .= 'sss';
    $params[] = $like;
    $params[] = $like;
    $params[] = $like;
}

if ($filterKategori !== '' && $filterKategori !== 'ALL') {
    $sql .= ' AND kategori = ?';
    $types .= 's';
    $params[] = $filterKategori;
}

$sql .= ' ORDER BY id DESC';

$stmt = mysqli_prepare($conn, $sql);
if ($types !== '') {
    mysqli_stmt_bind_param($stmt, $types, ...$params);
}
mysqli_stmt_execute($stmt);
$result = mysqli_stmt_get_result($stmt);
$books = mysqli_fetch_all($result, MYSQLI_ASSOC);
mysqli_stmt_close($stmt);

$summaryRes = mysqli_query(
    $conn,
    'SELECT COUNT(*) AS total_judul, COALESCE(SUM(stok), 0) AS total_stok, COALESCE(SUM(CASE WHEN stok = 0 THEN 1 ELSE 0 END), 0) AS stok_habis FROM buku'
);
$summary = mysqli_fetch_assoc($summaryRes) ?: ['total_judul' => 0, 'total_stok' => 0, 'stok_habis' => 0];

$msg = $_GET['msg'] ?? '';
$err = $_GET['err'] ?? '';
$categories = ['Fiksi', 'Teknologi', 'Sains', 'Sejarah', 'Referensi', 'Umum'];
?>
<!DOCTYPE html>
<html lang="id">
<head>
  <meta charset="UTF-8" />
  <meta name="viewport" content="width=device-width, initial-scale=1.0" />
  <title>Perpustakaan — CRUD Buku</title>
  <link rel="stylesheet" href="style.css" />
</head>
<body>
  <div class="container">
    <header class="header">
      <div>
        <h1>Perpustakaan</h1>
        <form class="account subtitle" method="post" action="logout.php">
          <?php csrfField(); ?>
          <span>Masuk sebagai <strong><?= htmlspecialchars($_SESSION['username']) ?></strong></span>
          <button class="btn btn-secondary btn-sm">Keluar</button>
        </form>
      </div>
      <div class="stats">
        <div class="stat-box">
          <span class="stat-label">Total Judul</span>
          <strong class="stat-value"><?= (int) $summary['total_judul'] ?></strong>
        </div>
        <div class="stat-box">
          <span class="stat-label">Total Stok</span>
          <strong class="stat-value"><?= (int) $summary['total_stok'] ?></strong>
        </div>
        <div class="stat-box">
          <span class="stat-label">Stok Habis</span>
          <strong class="stat-value"><?= (int) $summary['stok_habis'] ?></strong>
        </div>
      </div>
    </header>

    <?php if ($msg !== ''): ?>
      <div class="alert alert-success"><?= htmlspecialchars($msg) ?></div>
    <?php endif; ?>
    <?php if ($err !== ''): ?>
      <div class="alert alert-error"><?= htmlspecialchars($err) ?></div>
    <?php endif; ?>

    <main class="layout">
      <!-- PANEL KIRI: CREATE atau UPDATE -->
      <aside class="panel">
        <?php if ($editBook): ?>
          <div class="panel-head">
            <h2>Perbarui Buku</h2>
            <span class="tag">Update</span>
          </div>

          <div class="edit-info">
            <strong><?= htmlspecialchars($editBook['judul']) ?></strong>
            <span><?= htmlspecialchars($editBook['penulis']) ?> &middot; <?= htmlspecialchars($editBook['kategori']) ?> (<?= (int) $editBook['tahun_terbit'] ?>)</span>
          </div>

          <form method="POST" action="index.php" class="form">
            <?php csrfField(); ?>
            <input type="hidden" name="action" value="update" />
            <input type="hidden" name="id" value="<?= (int) $editBook['id'] ?>" />

            <div class="field">
              <label for="edit-edisi">Edisi Buku</label>
              <input
                type="text"
                id="edit-edisi"
                name="edisi"
                value="<?= htmlspecialchars($editBook['edisi']) ?>"
                required
              />
            </div>

            <div class="field">
              <label for="edit-stok">Jumlah Stok</label>
              <input
                type="number"
                id="edit-stok"
                name="stok"
                min="0"
                value="<?= (int) $editBook['stok'] ?>"
                required
              />
            </div>

            <div class="form-actions">
              <button type="submit" class="btn btn-primary">Simpan Perubahan</button>
              <a href="index.php" class="btn btn-secondary">Batal</a>
            </div>
          </form>
        <?php else: ?>
          <div class="panel-head">
            <h2>Tambah Buku Baru</h2>
            <span class="tag">Create</span>
          </div>

          <form method="POST" action="index.php" class="form">
            <?php csrfField(); ?>
            <input type="hidden" name="action" value="create" />

            <div class="field">
              <label for="judul">Judul Buku</label>
              <input type="text" id="judul" name="judul" placeholder="Contoh: Bumi Manusia" required />
            </div>

            <div class="field">
              <label for="penulis">Penulis</label>
              <input type="text" id="penulis" name="penulis" placeholder="Contoh: Pramoedya Ananta Toer" required />
            </div>

            <div class="row-2">
              <div class="field">
                <label for="edisi">Edisi</label>
                <input type="text" id="edisi" name="edisi" placeholder="Edisi ke-1" required />
              </div>
              <div class="field">
                <label for="stok">Stok Awal</label>
                <input type="number" id="stok" name="stok" min="0" value="1" required />
              </div>
            </div>

            <div class="row-2">
              <div class="field">
                <label for="kategori">Kategori</label>
                <select id="kategori" name="kategori">
                  <?php foreach ($categories as $kat): ?>
                    <option value="<?= htmlspecialchars($kat) ?>"><?= htmlspecialchars($kat) ?></option>
                  <?php endforeach; ?>
                </select>
              </div>
              <div class="field">
                <label for="tahun_terbit">Tahun Terbit</label>
                <input type="number" id="tahun_terbit" name="tahun_terbit" min="1900" max="2100" value="2024" required />
              </div>
            </div>

            <button type="submit" class="btn btn-primary btn-full">Tambah Buku</button>
          </form>
        <?php endif; ?>
      </aside>

      <!-- PANEL KANAN: READ, QUICK UPDATE STOK, DELETE -->
      <section class="panel">
        <div class="toolbar">
          <div>
            <h2>Daftar Buku</h2>
            <p class="muted">Menampilkan <?= count($books) ?> buku</p>
          </div>

          <form method="GET" action="index.php" class="filter-form">
            <input
              type="search"
              name="q"
              value="<?= htmlspecialchars($search) ?>"
              placeholder="Cari judul, penulis, edisi..."
            />
            <select name="kategori" onchange="this.form.submit()">
              <option value="ALL">Semua Kategori</option>
              <?php foreach ($categories as $kat): ?>
                <option value="<?= htmlspecialchars($kat) ?>" <?= $filterKategori === $kat ? 'selected' : '' ?>>
                  <?= htmlspecialchars($kat) ?>
                </option>
              <?php endforeach; ?>
            </select>
            <button type="submit" class="btn btn-secondary">Cari</button>
          </form>
        </div>

        <div class="table-wrap">
          <table>
            <thead>
              <tr>
                <th>Judul &amp; Penulis</th>
                <th>Kategori</th>
                <th>Edisi</th>
                <th>Stok</th>
                <th class="text-right">Aksi</th>
              </tr>
            </thead>
            <tbody>
              <?php if (empty($books)): ?>
                <tr>
                  <td colspan="5" class="empty-cell">Belum ada data buku yang ditemukan.</td>
                </tr>
              <?php else: ?>
                <?php foreach ($books as $book): ?>
                  <tr>
                    <td>
                      <div class="book-title"><?= htmlspecialchars($book['judul']) ?></div>
                      <div class="book-author"><?= htmlspecialchars($book['penulis']) ?> &middot; <?= (int) $book['tahun_terbit'] ?></div>
                    </td>
                    <td>
                      <span class="pill"><?= htmlspecialchars($book['kategori']) ?></span>
                    </td>
                    <td><?= htmlspecialchars($book['edisi']) ?></td>
                    <td>
                      <div class="stock-wrap">
                        <form method="POST" action="index.php" class="inline-form">
                          <?php csrfField(); ?>
                          <input type="hidden" name="action" value="adjust_stock" />
                          <input type="hidden" name="id" value="<?= (int) $book['id'] ?>" />
                          <input type="hidden" name="delta" value="-1" />
                          <button type="submit" class="btn-step" title="Kurangi stok" <?= (int) $book['stok'] <= 0 ? 'disabled' : '' ?>>&minus;</button>
                        </form>

                        <span class="stock-num <?= (int) $book['stok'] === 0 ? 'stock-zero' : '' ?>">
                          <?= (int) $book['stok'] ?>
                        </span>

                        <form method="POST" action="index.php" class="inline-form">
                          <?php csrfField(); ?>
                          <input type="hidden" name="action" value="adjust_stock" />
                          <input type="hidden" name="id" value="<?= (int) $book['id'] ?>" />
                          <input type="hidden" name="delta" value="1" />
                          <button type="submit" class="btn-step" title="Tambah stok">+</button>
                        </form>
                      </div>
                    </td>
                    <td class="text-right">
                      <div class="actions">
                        <a href="index.php?edit=<?= (int) $book['id'] ?>" class="btn btn-secondary btn-sm">Ubah</a>
                        <form
                          method="POST"
                          action="index.php"
                          class="inline-form"
                          onsubmit="return confirm('Hapus buku ini?');"
                        >
                          <?php csrfField(); ?>
                          <input type="hidden" name="action" value="delete" />
                          <input type="hidden" name="id" value="<?= (int) $book['id'] ?>" />
                          <button type="submit" class="btn btn-danger btn-sm">Hapus</button>
                        </form>
                      </div>
                    </td>
                  </tr>
                <?php endforeach; ?>
              <?php endif; ?>
            </tbody>
          </table>
        </div>
      </section>
    </main>
  </div>
</body>
</html>
