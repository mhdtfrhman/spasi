<?php
ob_start();
if (session_status() === PHP_SESSION_NONE) session_start();
require_once __DIR__ . '/../../config.php';

$baseUrl = 'index.php?page=dataguru';

function redirectSafe(string $url): void {
    if (!headers_sent()) {
        header("Location: $url");
        exit;
    }
    echo '<script>window.location.href=' . json_encode($url) . ';</script>';
    echo '<noscript><meta http-equiv="refresh" content="0;url=' . htmlspecialchars($url, ENT_QUOTES) . '"></noscript>';
    exit;
}

function post_str(string $key): string {
    return isset($_POST[$key]) ? trim((string)$_POST[$key]) : '';
}
function post_int(string $key): int {
    return isset($_POST[$key]) ? (int)$_POST[$key] : 0;
}

$flashSuccess = $_SESSION['success'] ?? '';
$flashError = $_SESSION['error'] ?? '';
$old        = $_SESSION['old'] ?? [];
$openAdd    = $_SESSION['open_add'] ?? false;

unset($_SESSION['error'], $_SESSION['success'], $_SESSION['old'], $_SESSION['open_add']);

// proses tambah dan update
if (isset($_POST['tambah']) || isset($_POST['update'])) {

    $id_guru       = post_int('id_guru');
    $nip           = post_str('nip');
    $nama_guru     = post_str('nama_guru');
    $jenis_kelamin = post_str('jenis_kelamin'); // L / P

    // akun manual
    $username      = post_str('username');
    $passwordPlain = post_str('password'); // wajib saat tambah, opsional saat edit

    // validasi wajib
    if ($nip === '' || $nama_guru === '' || $username === '' || $jenis_kelamin === '') {
        $_SESSION['error'] = 'Semua field wajib diisi (password boleh kosong saat edit).';
        $_SESSION['old']   = $_POST;

        if ($id_guru > 0) redirectSafe($baseUrl . '&edit=' . $id_guru);
        $_SESSION['open_add'] = true;
        redirectSafe($baseUrl . '&add=1');
    }

    if (!in_array($jenis_kelamin, ['L', 'P'], true)) {
        $_SESSION['error'] = 'Jenis kelamin harus L atau P.';
        $_SESSION['old']   = $_POST;

        if ($id_guru > 0) redirectSafe($baseUrl . '&edit=' . $id_guru);
        $_SESSION['open_add'] = true;
        redirectSafe($baseUrl . '&add=1');
    }

    // saat tambah, password wajib
    if ($id_guru <= 0 && $passwordPlain === '') {
        $_SESSION['error'] = 'Password wajib diisi untuk akun guru.';
        $_SESSION['old']   = $_POST;

        $_SESSION['open_add'] = true;
        redirectSafe($baseUrl . '&add=1');
    }

    try {
        // UPDATE
        if ($id_guru > 0) {
            $pdo->beginTransaction();

            // ambil id_user dari guru
            $stmt = $pdo->prepare("SELECT id_user FROM guru WHERE id_guru=? LIMIT 1");
            $stmt->execute([$id_guru]);
            $row = $stmt->fetch(PDO::FETCH_ASSOC);

            if (!$row || empty($row['id_user'])) {
                throw new Exception("Data guru tidak punya id_user.");
            }
            $id_user = (int)$row['id_user'];

            // cek username dipakai akun lain
            $stmt = $pdo->prepare("SELECT id_user FROM users WHERE username=? AND id_user<>? LIMIT 1");
            $stmt->execute([$username, $id_user]);
            if ($stmt->fetch()) {
                throw new Exception("Username sudah digunakan akun lain.");
            }

            // update users (password hanya jika diisi)
            if ($passwordPlain !== '') {
                $hash = password_hash($passwordPlain, PASSWORD_BCRYPT);
                $stmt = $pdo->prepare("UPDATE users SET username=?, password=? WHERE id_user=?");
                $stmt->execute([$username, $hash, $id_user]);
            } else {
                $stmt = $pdo->prepare("UPDATE users SET username=? WHERE id_user=?");
                $stmt->execute([$username, $id_user]);
            }

            // update guru
            $sql = "UPDATE guru SET nip=?, nama_guru=?, jenis_kelamin=? WHERE id_guru=?";
            $stmt = $pdo->prepare($sql);
            $stmt->execute([$nip, $nama_guru, $jenis_kelamin, $id_guru]);
            $_SESSION['success'] = 'Data berhasil disimpan.';
            $pdo->commit();
            redirectSafe($baseUrl);
        }

        // TAMBAH
        $pdo->beginTransaction();

        // cek username sudah ada
        $stmt = $pdo->prepare("SELECT id_user FROM users WHERE username=? LIMIT 1");
        $stmt->execute([$username]);
        if ($stmt->fetch()) {
            throw new Exception("Username sudah digunakan. Gunakan username lain.");
        }

        // buat user baru role guru
        $hash = password_hash($passwordPlain, PASSWORD_BCRYPT);
        $stmt = $pdo->prepare("INSERT INTO users (username, password, role, status) VALUES (?, ?, 'guru', 'aktif')");
        $stmt->execute([$username, $hash]);
        $id_user = (int)$pdo->lastInsertId();

        // insert guru (sesuai struktur tb_guru terbaru)
        $sql = "INSERT INTO guru (id_user, nip, nama_guru, jenis_kelamin) VALUES (?, ?, ?, ?)";
        $stmt = $pdo->prepare($sql);
        $stmt->execute([$id_user, $nip, $nama_guru, $jenis_kelamin]);
        $_SESSION['success'] = 'Data berhasil disimpan.';
        $pdo->commit();
        redirectSafe($baseUrl);

    } catch (Throwable $e) {
        if ($pdo->inTransaction()) $pdo->rollBack();

        $_SESSION['error'] = 'Data gagal disimpan: ' . $e->getMessage();
        $_SESSION['old']   = $_POST;

        if ($id_guru > 0) {
            redirectSafe($baseUrl . '&edit=' . $id_guru);
        } else {
            $_SESSION['open_add'] = true;
            redirectSafe($baseUrl . '&add=1');
        }
    }
}

// Hapus Data

if (isset($_GET['hapus'])) {
    $id = (int)($_GET['hapus'] ?? 0);

    if ($id > 0) {
        try {
            // Ambil id_user dulu (opsional kalau mau ikut hapus akun)
            $stmt = $pdo->prepare("SELECT id_user FROM guru WHERE id_guru=? LIMIT 1");
            $stmt->execute([$id]);
            $id_user = (int)$stmt->fetchColumn();

            // Hapus guru
            $stmt = $pdo->prepare("DELETE FROM guru WHERE id_guru=?");
            $stmt->execute([$id]);

            if ($id_user > 0) {
            $stmt = $pdo->prepare("DELETE FROM users WHERE id_user=?");
            $stmt->execute([$id_user]);
            }

        } catch (Throwable $e) {
            $_SESSION['error'] = 'Gagal hapus: ' . $e->getMessage();
        }
    }
    $_SESSION['success'] = 'Data berhasil disimpan.';
    redirectSafe($baseUrl);
}

// Data List
$data_guru = $pdo->query("
    SELECT g.*, u.username
    FROM guru g
    LEFT JOIN users u ON u.id_user = g.id_user
    ORDER BY g.nama_guru ASC
")->fetchAll(PDO::FETCH_ASSOC);

//Edit Data
$edit_data = null;
if (isset($_GET['edit'])) {
    $id = (int)$_GET['edit'];
    if ($id > 0) {
        $stmt = $pdo->prepare("
            SELECT g.*, u.username
            FROM guru g
            LEFT JOIN users u ON u.id_user = g.id_user
            WHERE g.id_guru=? LIMIT 1
        ");
        $stmt->execute([$id]);
        $edit_data = $stmt->fetch(PDO::FETCH_ASSOC);
    }
}

$openAdd = $openAdd || (isset($_GET['add']) && $_GET['add'] === '1');
$popupActive = ($edit_data !== null) || $openAdd;

function old_value(array $old, ?array $edit, string $key): string {
    if (array_key_exists($key, $old)) return (string)$old[$key];
    if ($edit && array_key_exists($key, $edit)) return (string)$edit[$key];
    return '';
}
function old_selected(array $old, ?array $edit, string $key, string $value): string {
    $current = '';
    if (array_key_exists($key, $old)) $current = (string)$old[$key];
    elseif ($edit && array_key_exists($key, $edit)) $current = (string)$edit[$key];
    return ($current === $value) ? 'selected' : '';
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <link rel="stylesheet" href="../../src/output.css">
    <link rel="icon" href="../../assets/foto/Logo Spasi Bulat.png">
    <title>Data Guru - Halaman Admin</title>
    <link rel='stylesheet' href='https://cdn-uicons.flaticon.com/3.0.0/uicons-solid-rounded/css/uicons-solid-rounded.css'>
</head>

<div class="font-poppins relative">

    <!-- POPUP ERROR -->
    <div id="popupError"
         class="<?= $flashError ? '' : 'hidden'; ?> fixed inset-0 bg-black/50 flex items-center justify-center z-60">
        <div class="bg-white p-6 rounded-xl w-96 text-center shadow-lg">
            <h2 class="text-xl font-bold text-red-600 mb-3">Peringatan</h2>
            <p class="text-gray-700 mb-5"><?= htmlspecialchars($flashError); ?></p>
            <button type="button" onclick="closeErrorPopup()"
                    class="bg-blue-600 hover:bg-blue-700 transition text-white px-6 py-2 rounded-lg">
                OK
            </button>
        </div>
    </div>

    <!-- popup berhasil -->
     <div id="popupSuccess"
        class="<?= $flashSuccess ? '' : 'hidden'; ?> fixed inset-0 bg-black/50 flex items-center justify-center z-60">
        <div class="bg-white p-6 rounded-xl w-96 text-center shadow-lg">
            <h2 class="text-xl font-bold text-blue-500 mb-3">Berhasil</h2>
            <p class="text-gray-700 mb-5"><?= htmlspecialchars($flashSuccess); ?></p>
            <button type="button" onclick="closeSuccessPopup()"
                    class="bg-blue-500 hover:bg-blue-700 transition text-white px-6 py-2 rounded-lg">
            OK
            </button>
        </div>
    </div>


    <!-- KONTEN (blur saat popup aktif) -->
    <div id="pageContent" class="<?= $popupActive ? 'blur-sm' : ''; ?> transition">
        <div class="bg-white rounded-lg shadow-lg p-6">

            <div class="flex justify-between items-center mb-6">
                <div class="flex">
                    <i class="fi fi-sr-chalkboard-user text-biru text-4xl"></i>
                    <h1 class="ml-5 text-3xl font-bold text-abu mb-8">Data Guru</h1>
                </div>
                <div class="text-sm text-gray-600">SMK NEGERI 3 BENGKALIS</div>
            </div>

            <div class="flex justify-end mb-6">
                <button type="button" onclick="openGuruPopup()"
                        class="bg-cyan-400 hover:bg-cyan-500 text-white px-6 py-2 rounded-lg font-semibold">
                    Tambah
                </button>
            </div>

            <div class="overflow-x-auto">
                <table class="w-full border-collapse">
                    <thead>
                    <tr class="bg-gray-700 text-white">
                        <th class="border border-gray-600 px-4 py-3 text-left">No</th>
                        <th class="border border-gray-600 px-4 py-3 text-left">NIP</th>
                        <th class="border border-gray-600 px-4 py-3 text-left">Nama Guru</th>
                        <th class="border border-gray-600 px-4 py-3 text-left">Jenis Kelamin</th>
                        <th class="border border-gray-600 px-4 py-3 text-left">Username</th>
                        <th class="border border-gray-600 px-4 py-3 text-center">Aksi</th>
                    </tr>
                    </thead>
                    <tbody>
                    <?php $no = 1; ?>
                    <?php if (!empty($data_guru)): ?>
                        <?php foreach ($data_guru as $guru): ?>
                            <tr class="hover:bg-gray-50">
                                <td class="border border-gray-300 px-4 py-3"><?= $no++; ?></td>
                                <td class="border border-gray-300 px-4 py-3"><?= htmlspecialchars($guru['nip']); ?></td>
                                <td class="border border-gray-300 px-4 py-3"><?= htmlspecialchars($guru['nama_guru']); ?></td>
                                <td class="border border-gray-300 px-4 py-3"><?= ($guru['jenis_kelamin'] ?? '') === 'L' ? 'Laki-laki' : 'Perempuan'; ?></td>
                                <td class="border border-gray-300 px-4 py-3"><?= htmlspecialchars($guru['username'] ?? '-'); ?></td>
                                <td class="border border-gray-300 px-4 py-3 text-center">
                                    <a href="<?= htmlspecialchars($baseUrl); ?>&edit=<?= (int)$guru['id_guru']; ?>"
                                       class="bg-yellow-400 hover:bg-yellow-500 text-white px-3 py-1 rounded text-sm inline-block mr-1">
                                        Edit
                                    </a>

                                    <a href="<?= htmlspecialchars($baseUrl); ?>&hapus=<?= (int)$guru['id_guru']; ?>"
                                       onclick="return confirm('Yakin ingin menghapus data ini?')"
                                       class="bg-red-500 hover:bg-red-600 text-white px-3 py-1 rounded text-sm inline-block">
                                        Hapus
                                    </a>
                                </td>
                            </tr>
                        <?php endforeach; ?>
                    <?php else: ?>
                        <tr>
                            <td colspan="6" class="border border-gray-300 px-4 py-8 text-center text-gray-500">
                                Tidak ada data guru
                            </td>
                        </tr>
                    <?php endif; ?>
                    </tbody>
                </table>
            </div>

        </div>
    </div>

    <!-- POPUP FORM (Tambah/Edit) -->
    <div id="guruPopup"
         class="fixed inset-0 bg-black/50 items-center justify-center z-50 <?= $popupActive ? 'flex' : 'hidden'; ?>">

        <div class="bg-white rounded-lg p-8 max-w-md w-full mx-4 shadow-lg">
            <h2 class="text-2xl font-bold mb-6 text-gray-800">
                <?= $edit_data ? 'Edit Data Guru' : 'Tambah Data Guru'; ?>
            </h2>

            <form method="POST" action="">
                <?php if ($edit_data): ?>
                    <input type="hidden" name="id_guru" value="<?= (int)$edit_data['id_guru']; ?>">
                <?php endif; ?>

                <div class="mb-4">
                    <label class="block text-gray-700 font-semibold mb-2">NIP</label>
                    <input type="text" name="nip"
                           value="<?= htmlspecialchars(old_value($old, $edit_data, 'nip')); ?>"
                           class="w-full border border-gray-300 rounded-lg px-4 py-2 focus:outline-none focus:ring-2 focus:ring-blue-500">
                </div>

                <div class="mb-4">
                    <label class="block text-gray-700 font-semibold mb-2">Nama Guru</label>
                    <input type="text" name="nama_guru"
                           value="<?= htmlspecialchars(old_value($old, $edit_data, 'nama_guru')); ?>"
                           class="w-full border border-gray-300 rounded-lg px-4 py-2 focus:outline-none focus:ring-2 focus:ring-blue-500">
                </div>

                <div class="mb-4">
                    <label class="block text-gray-700 font-semibold mb-2">Jenis Kelamin</label>
                    <select name="jenis_kelamin"
                            class="w-full border border-gray-300 rounded-lg px-4 py-2 focus:outline-none focus:ring-2 focus:ring-blue-500">
                        <option value="">Pilih Jenis Kelamin</option>
                        <option value="L" <?= old_selected($old, $edit_data, 'jenis_kelamin', 'L'); ?>>Laki-laki</option>
                        <option value="P" <?= old_selected($old, $edit_data, 'jenis_kelamin', 'P'); ?>>Perempuan</option>
                    </select>
                </div>

                <div class="mb-4">
                    <label class="block text-gray-700 font-semibold mb-2">Username</label>
                    <input type="text" name="username"
                           value="<?= htmlspecialchars(old_value($old, $edit_data, 'username')); ?>"
                           class="w-full border border-gray-300 rounded-lg px-4 py-2 focus:outline-none focus:ring-2 focus:ring-blue-500">
                </div>

                <div class="mb-6">
                    <label class="block text-gray-700 font-semibold mb-2">Password</label>
                    <input type="password" name="password"
                           class="w-full border border-gray-300 rounded-lg px-4 py-2 focus:outline-none focus:ring-2 focus:ring-blue-500"
                           placeholder="<?= $edit_data ? 'Kosongkan jika tidak ganti password' : 'Masukkan password' ?>">
                    <?php if ($edit_data): ?>
                        <p class="text-xs text-gray-500 mt-2">Kosongkan jika tidak ingin mengganti password.</p>
                    <?php endif; ?>
                </div>

                <div class="flex space-x-3">
                    <button type="submit" name="<?= $edit_data ? 'update' : 'tambah'; ?>"
                            class="flex-1 bg-blue-600 hover:bg-blue-700 text-white px-6 py-2 rounded-lg font-semibold">
                        <?= $edit_data ? 'Update' : 'Simpan'; ?>
                    </button>

                    <button type="button" onclick="closeGuruPopup()"
                            class="flex-1 bg-gray-400 hover:bg-gray-500 text-white px-6 py-2 rounded-lg font-semibold">
                        Batal
                    </button>
                </div>
            </form>
        </div>
    </div>

</div>

<script>
    function openGuruPopup() {
        const popup = document.getElementById('guruPopup');
        const content = document.getElementById('pageContent');

        popup.classList.remove('hidden');
        popup.classList.add('flex');
        content.classList.add('blur-sm');
    }
    function closeSuccessPopup() {
        document.getElementById('popupSuccess').classList.add('hidden');
    }


    function closeGuruPopup() {
        // tutup popup dan bersihkan parameter add/edit
        window.location.href = <?= json_encode($baseUrl); ?>;
    }

    function closeErrorPopup() {
        document.getElementById('popupError').classList.add('hidden');
    }

    document.addEventListener('DOMContentLoaded', function () {
        // kalau URL sudah bersih (tidak ada add/edit), pastikan overlay hilang total
        const url = new URL(window.location.href);
        const hasAdd = url.searchParams.get('add');
        const hasEdit = url.searchParams.get('edit');

        if (!hasAdd && !hasEdit) {
            const popup = document.getElementById('jadwalPopup');
            const content = document.getElementById('pageContent');

            if (popup) {
                popup.classList.add('hidden');
                popup.classList.remove('flex');
            }
            if (content) content.classList.remove('blur-sm');
        }
    });
</script>

<?php ob_end_flush(); ?>

</html>