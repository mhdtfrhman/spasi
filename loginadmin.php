<?php
session_start();
require_once $_SERVER['DOCUMENT_ROOT'] . '/projectspasi/config.php';  // Pastikan koneksi ke DB benar

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $username = $_POST['username'];
    $password = $_POST['password'];

    // Pastikan username dan password diisi
    if ($username === '' || $password === '') {
        $error = "Username dan password wajib diisi!";
    } else {
        // Query untuk mengambil data admin berdasarkan username
        $stmt = $pdo->prepare("SELECT id_user, username, password, role FROM users WHERE username = ? AND status = 'aktif' LIMIT 1");
        $stmt->execute([$username]);
        $user = $stmt->fetch(PDO::FETCH_ASSOC);

        if ($user && $password === $user['password'] && $user['role'] === 'admin') {
            // Jika password cocok dan role adalah admin
            session_regenerate_id(true);  // Mengganti ID sesi untuk keamanan
            $_SESSION['id_user'] = (int)$user['id_user'];
            $_SESSION['role'] = $user['role'];

            // Redirect ke halaman admin
            header("Location: /projectspasi/admin/index.php");
            exit;
        } else {
            $error = "Username atau password salah!";
        }
    }
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <link rel="shortcut icon" href="assets/foto/Logo Spasi Final.png" type="image/x-icon">
    <title>Login Admin - Spasi </title>
    <link rel="stylesheet" href="src/output.css">
    <link rel='stylesheet' href='https://cdn-uicons.flaticon.com/3.0.0/uicons-solid-rounded/css/uicons-solid-rounded.css'>
</head>
<body class="w-screen h-full relative font-poppins bg-gray-200/40 ">
    <div class="justify-items-center grid place-items-center h-screen">
       <img class="h-[300px] absolute" src="assets/foto/Logo Spasi Bulat.png" alt="Logo Spasi">
        <div class="border justify-items-center border-gray-700 rounded-2xl h-[400px] w-sm text-center p-5 backdrop-blur-xs hover:border-4 hover:border-blue-500 hover:text-blue-500 hover:scale-105 duration-200 transition hover:delay-10 ">
            <h1 class="font-poppins font-bold text-5xl italic text-blue-500 absolute -mt-16 text-shadow-lg shadow-gray-800">Spasi</h1>
            <h1 class="font-bold text-2xl">Login Admin</h1>
            <div>
            <span class="flex flex-col mt-8 text-left font-semibold text-gray-800">Username</span>
                <form action="loginadmin.php" method="POST">
                    <i class="fi fi-sr-id-card-clip-alt text-3xl mt-3"></i>
                        <input 
                        type="text"
                        name="username"
                        required
                        placeholder="username" 
                        class="ml-4 mt-3 px-5 border h-9 font-normal text-[16px] text-white rounded-lg border-gray-700 w-[250px] focus:outline-none focus:ring-2 focus:ring-blue-500 focus:border-none">

                    <span class="flex flex-col mt-8 text-left font-semibold text-gray-800">Password</span>
                    <div class="flex">
                        <i class="fi fi-sr-lock text-3xl mt-3"></i>
                            <input 
                            type="password"
                            name="password"
                            required
                            placeholder="password" 
                            class="ml-4 mt-3 px-5 border h-9 font-normal text-[16px] text-white rounded-lg border-gray-700 w-[250px] focus:outline-none focus:ring-2 focus:ring-blue-500 focus:border-none">
                    </div>

                     <!-- Menampilkan error jika login gagal -->
                    <?php if (isset($error)) : ?>
                        <p class="text-red-500 mt-3"><?= $error ?></p>
                    <?php endif; ?>

                    <button type="submit" 
                    class="px-16 py-1.5 mt-10  rounded-full bg-blue-500 text-[18px] text-white font-semibold hover:bg-blue-700 hover:transition hover:duration-150 delay-10">
                        MASUK
                    </button>
                </form>
            </div>
        </div>
    </div>
</body>
</html>
