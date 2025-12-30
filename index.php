<!DOCTYPE html>
<html lang="en" class="scroll-smooth">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Halaman Awal - Spasi</title>
    <link rel="icon" type="png" href="assets/foto/Logo Spasi Bulat.png">
    <link rel="stylesheet" href="https://unpkg.com/aos@next/dist/aos.css" />
    <script src="https://cdn.jsdelivr.net/npm/@tailwindcss/browser@4"></script>
    <link rel="stylesheet" href="src/output.css">

</head>

<body class="font-poppins">
    <!-- Navbar -->
    <nav class="bg-black/10 backdrop-blur-sm py-3 w-full fixed top-0 left-0 z-50">
        <div class=" flex px-28">
            <div class="flex items-center">
                <img class="h-9" src="assets/foto/Logo Spasi Bulat.png" alt="logo">
                <h1 class="font-bold text-white ml-5 items-center text-xl">
                    SPASI
                </h1>
            </div>

            <div class="flex backdrop-blur-md items-center ml-auto rounded-2xl ">
                <li class="list-none">
                    <a href="#beranda"><button class="px-6 rounded-2xl py-1.5 mr-4 hover:bg-kuning text-white font-medium hover:text-biru duration-500 hover:scale-110 transform">BERANDA
                        </button></a>
                </li>
                <li class="list-none">
                    <a href="#sekolah"><button class="px-6 rounded-2xl py-1.5 hover:bg-kuning text-white font-medium hover:text-biru duration-500 hover:scale-110 transform">
                            SEKOLAH
                        </button></a>
                </li>
                <li class="list-none">
                    <a href="#about">
                        <button class="px-6 rounded-2xl py-1.5 ml-4 hover:bg-kuning text-white font-medium hover:text-biru duration-500 hover:scale-110 transform"> ABOUT
                        </button></a>
                </li>
            </div>
        </div>
    </nav>

    <!-- Section 1 -->
    <section id="beranda" class="bg-linear-to-r from-biru from-53%  to-biru-gelap to-86% w-full">
        <div class="flex h-full">
            <div class="ml-28 mt-12">
                <h1 class="text-white font-bold text-4xl mt-28" data-aos="fade-right" data-aos-duration="1500">SISTEM PENDATAAN ABSENSI & <br> INFORMASI SISWA.</h1>
                <h2 class="text-white text-xl mt-16" data-aos="fade-right" data-aos-delay="300" data-aos-duration="1500"><b>SPASI</b> adalah website yang hadir untuk mempermudah & <br> mengurangi kecurangan dalam absensi siswa.</h2>
                <div class="w-full mt-16 flex">
                    <a href="login.php" target="_self">
                        <button class="ml-auto font-bold text-2xl text-abu bg-kuning py-2 px-10 rounded-xl hover:bg-yellow-400" data-aos="fade-right" data-aos-duration="1500" data-aos-delay="300">MASUK
                    </a>
                </div>
            </div>

            <div class="ml-auto" data-aos="fade-left" data-aos-duration="2000">
                <img class="mb-auto" src="assets/foto/Dua Siswa (1).png" alt="siswa">
            </div>
        </div>
    </section>

    <!-- Section 2 -->
    <section class="bg-linear-to-b from-biru  to-white z-50 h-full">
        <div id="sekolah" class="w-full">
            <h1 class="text-center pt-20 text-3xl font-bold text-abu " data-aos="fade-up" data-aos-anchor-placement="center-bottom" data-aos-duration="1000">Sekolah Yang Menggunakan Website Ini <br> Sebagai Absen Digital</h1>
        </div>

        <div class="flex mt-14">
            <div
                class="mx-auto"
                data-aos="fade-up"
                data-aos-anchor-placement="bottom-bottom"
                data-aos-duration="1000">
                <div class="flex bg-gray-300 p-2 rounded-2xl transition-transform ease-in-out duration-250 delay-45 will-change-transform transform-gpu hover:-translate-y-1 hover:scale-105">
                    <div class="bg-white p-3 rounded-xl mr-2 h-96">
                        <h1 class="font-bold text-biru text-l mt-7">SMK NEGERI 3 BENGKALIS</h1>
                        <img class="mx-auto mt-7" src="assets/foto/logo smk.png" alt="logo smk3">
                        <button class="justify-items-center ml-3 mt-9 py-2 px-5 rounded-xl bg-abu">
                            <a class="font-bold text-white text-xl" href="">WEB SEKOLAH</a>
                        </button>
                    </div>

                    <div>
                        <iframe
                            class="rounded-xl h-96 w-96"
                            src="https://www.google.com/maps/embed?pb=!1m18!1m12!1m3!1d997.1210168343424!2d102.09199517311806!3d1.481809138081924!2m3!1f0!2f0!3f0!3m2!1i1024!2i768!4f13.1!3m3!1m2!1s0x31d15fe7249072cb%3A0xbe16bd2df9721167!2sSMK%20Negeri%203%20Bengkalis!5e0!3m2!1sid!2sid!4v1763838997549!5m2!1sid!2sid"
                            width="600" height="450" style="border:0;" loading="lazy" referrerpolicy="no-referrer-when-downgrade"></iframe>
                    </div>
                </div>
            </div>
        </div>


        <!-- About -->
        <div id="about">
            <div class="text-abu mx-56 mt-32">
                <h1 class="text-3xl text-center font-bold " data-aos="fade-up" data-aos-anchor-placement="bottom-bottom" data-aos-duration="1000">Kenapa Harus SPASI?</h1>
                <p class="px-20 indent-14 mt-10" data-aos="fade-up" data-aos-anchor-placement="bottom-bottom" data-aos-duration="1000"><span class="text-biru">SPASI (Sistem Pencatatan Absensi dan Informasi Siswa)</span> adalah sebuah platform berbasis web yang dirancang untuk mempermudah proses pendataan kehadiran dan penyampaian informasi siswa di sekolah. Melalui SPASI, guru dapat mencatat absensi secara digital, mengelola data siswa dengan lebih efisien, serta menyampaikan informasi penting kepada pihak sekolah dan orang tua secara cepat dan akurat.</p>
            </div>

            <div class="w-full mt-24">
                <h1 class="justify-center text-center mx-auto font-bold text-3xl text-abu" data-aos="fade-up" data-aos-anchor-placement="bottom-bottom" data-aos-duration="1000">Keunggulan SPASI</h1>
                <img class="mt-4 items-center justify-items-center mx-auto" data-aos="fade-up" data-aos-anchor-placement="bottom-bottom" data-aos-duration="1000" src="assets/foto/Arrow 1.png" alt="">
            </div>

            <div class="w-full mt-8 mb-32">
                <div class="flex justify-center">
                    <div class=" mx-3" data-aos="fade-up" data-aos-anchor-placement="bottom-bottom" data-aos-duration="1000">
                        <img class="mx-auto" src="assets/foto/Clock_perspective_matte_s 1.png" alt="">
                        <h5 class="mt-3 text-center font-bold text-sm text-blue-400">Efesiensi Waktu</h5>
                        <div class="">
                            <div class=" bg-[#6FE7FF]/50 mt-4 rounded-xl py-1 px-3">
                                <p class="text-center font-medium text-[10px] ">Proses pencatatan <br>kehadiran dilakukan secara <br>digital, sehingga guru tidak <br>perlu lagi mengisi lembar <br>absensi secara manual.<br>Data langsung tersimpan <br>dan dapat diakses kapan <br>saja.</p>
                            </div>
                        </div>
                    </div>

                    <div class="mx-3" data-aos="fade-up" data-aos-anchor-placement="bottom-bottom" data-aos-duration="1000" data-aos-delay="300">
                        <img class="mx-auto" src="assets/foto/Chart_perspective_matte_s 1.png" alt="">
                        <h5 class="mt-3 text-center text-[#A22DB4] font-bold text-sm">Akurasi Data Tinggi</h5>
                        <div class="bg-[#EC6EFF]/50 mt-4 rounded-xl py-3 px-3 ">
                            <p class="text-center  font-medium text-[10px]">Sistem SPASI meminimalkan <br>kesalahan pencatatan, <br>seperti nama ganda atau <br>data hilang, karena semua <br>informasi tersimpan <br>otomatis dalam <br>database.</p>
                        </div>
                    </div>

                    <div class="mx-3" data-aos="fade-up" data-aos-anchor-placement="bottom-bottom" data-aos-duration="1000" data-aos-delay="300">
                        <img class="mx-auto" src="assets/foto/Browser_perspective_matte_s 1.png" alt="">
                        <h5 class="mt-3 text-center font-bold text-sm text-[#FBBC05] ">Kemudahan Informasi</h5>
                        <div class="bg-[#FFF970]/50 mt-4 rounded-xl py-3 px-3">
                            <p class="text-center font-medium text-[10px]">Guru dan Siswa dapat <br>mengakses informasi <br>kehadiran serta <br>pengumuman penting <br>secara real-time melalui <br>website tanpa harus <br>menunggu rekap manual.</p>
                        </div>
                    </div>

                    <div class="mx-3" data-aos="fade-up" data-aos-anchor-placement="bottom-bottom" data-aos-duration="1000" data-aos-delay="300">
                        <img class="mx-auto" src="assets/foto/PDF_perspective_matte_s 1.png" alt="">
                        <h5 class="mt-3 text-center font-bold text-sm text-[#00FF00]">Laporan Terintegrasi</h5>
                        <div class="bg-[#6DFF72]/50 mt-4 rounded-xl py-1 px-3">
                            <p class="text-center font-medium text-[10px]">SPASI dapat menghasilkan <br>laporan kehadiran siswa <br>secara otomatis dan <br>terintegrasi dengan data <br>akademik, sehingga <br>mempermudah proses <br>evaluasi dan pelaporan <br>sekolah.</p>
                        </div>
                    </div>
                </div>
            </div>

        </div>
    </section>

    <script src="https://unpkg.com/aos@next/dist/aos.js"></script>
    <script>
        AOS.init();
    </script>

    <!-- Footer -->
    <footer class="bg-sky-950 w-full py-6 px-28 flex item-center justify-center rounded-t-3xl">
        <div class="flex item center gap-3" >
            <div class="w-full">
                 <img class="flex mx-auto items-center justify-center my-5" src="assets/foto/Logo Spasi Bulat.png" alt="Logo Spasi">
                <h1 class="mt-2 text-xl text-white font-bold text-center">SPASI</h1>
                <p class=" text-gray-200 text-[14px] mt-3">© 2025 SPASI – All Rights Reserved</p>
            </div>
        </div>
    </footer>
</body>

</html>