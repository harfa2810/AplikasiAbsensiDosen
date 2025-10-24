<?php
// Script untuk menambahkan data dosen ke database
require_once 'config.php';

echo "<h2>Proses Penambahan Data Dosen</h2>";

// Daftar dosen yang akan ditambahkan
$lecturers = [
    ['Ade Kurniawan, Am.d. A.B', 'ade.kurniawan', 'ade123'],
    ['Alexander Sanjaya, S.Hut, M.Ling', 'alexander.sanjaya', 'alex123'],
    ['Andriati Reni Harwati, S.Kep, M.KM', 'andriati.reni', 'andri123'],
    ['Arival Ardiansyah, A.Md', 'arival.ardiansyah', 'arival123'],
    ['Arniati Purnami, S.Pd', 'arniati.purnami', 'arni123'],
    ['Arva Salsa Ramadhanty, S.IP', 'arva.salsa', 'arva123'],
    ['Dita Miladina, S.Hum', 'dita.miladina', 'dita123'],
    ['Dwi Agustina, S.Kep, M.Kep, Sp. Kep.MB', 'dwi.agustina', 'dwi123'],
    ['Elia Yuswita, S.TP., M.Si', 'elia.yuswita', 'elia123'],
    ['Endang Kuswandi', 'endang.kuswandi', 'endang123'],
    ['Faisal M.Jasin, ST, M.Si', 'faisal.jasin', 'faisal123'],
    ['Fany Angraini, S.Kep, MAN', 'fany.angraini', 'fany123'],
    ['Haerul Anwar, S.Si, M.Sc', 'haerul.anwar', 'haerul123'],
    ['Hari Muhamad', 'hari.muhamad', 'hari123'],
    ['Iis Sapitri, S.Kom', 'iis.sapitri', 'iis123'],
    ['Indah Kurniawati, S.Kep, M.KM', 'indah.kurniawati', 'indah123'],
    ['Lia Fitriyani, S.K.M, M.K.M', 'lia.fitriyani', 'lia123'],
    ['Lia Rosita Sari, A.M.Kep', 'lia.rosita', 'liarosita123'],
    ['Lusianah, S.Kp, M.Kep', 'lusianah', 'lusi123'],
    ['Muhammad Novianto Bayu Saputro, S.Si., M.Si', 'muhammad.novianto', 'novi123'],
    ['Moch Arief Rufyan Hawadi, SE., MA', 'moch.arief', 'arief123'],
    ['Murtiningsih, S.Kp, M.Kep, Sp.Mat', 'murtiningsih', 'murti123'],
    ['Nadirahilah, S.Si, M.K.M', 'nadirahilah', 'nadi123'],
    ['Nedra Wati Zaly, S.Kep, M.Kep', 'nedra.wati', 'nedra123'],
    ['Pratiwi Soni Redha', 'pratiwi.soni', 'prati123'],
    ['Ratna Sari Dewi,S.Kep,M.Kep', 'ratna.sari', 'ratna123'],
    ['Reza Rahmat, A.Md', 'reza.rahmat', 'reza123'],
    ['Rizqiyani Khoiriyah, S.K.M, M.K.M', 'rizqiyani.khoiriyah', 'rizqi123'],
    ['Teti Rahmawati, S.Kp, M.Kep', 'teti.rahmawati', 'teti123'],
    ['Ulfa Alfianti, S.Si, M.Si', 'ulfa.alfianti', 'ulfa123'],
    ['Umar Ruswandi, M.SI', 'umar.ruswandi', 'umar123'],
    ['Wahyu Widayat, SE', 'wahyu.widayat', 'wahyu123'],
    ['Warendi, S.K.M, M.Kes', 'warendi', 'warendi123']
];

$success_count = 0;
$already_exists = 0;
$error_count = 0;

// Tambahkan setiap dosen ke database
foreach ($lecturers as $lecturer) {
    $nama = $lecturer[0];
    $username = $lecturer[1];
    $password = password_hash($lecturer[2], PASSWORD_DEFAULT);
    
    // Periksa apakah dosen sudah ada
    $check_stmt = $conn->prepare("SELECT id FROM users WHERE username = ?");
    $check_stmt->bind_param("s", $username);
    $check_stmt->execute();
    $result = $check_stmt->get_result();
    
    if ($result->num_rows > 0) {
        echo "<p>Dosen dengan username <strong>$username</strong> sudah ada dalam database.</p>";
        $already_exists++;
    } else {
        // Tambahkan dosen baru
        $stmt = $conn->prepare("INSERT INTO users (nama, username, password, role) VALUES (?, ?, ?, 'dosen')");
        $stmt->bind_param("sss", $nama, $username, $password);
        
        if ($stmt->execute()) {
            echo "<p>Berhasil menambahkan dosen: <strong>$nama</strong> dengan username <strong>$username</strong></p>";
            $success_count++;
        } else {
            echo "<p>Gagal menambahkan dosen: <strong>$nama</strong>. Error: " . $conn->error . "</p>";
            $error_count++;
        }
    }
}

echo "<h3>Ringkasan:</h3>";
echo "<p>Total dosen yang berhasil ditambahkan: $success_count</p>";
echo "<p>Total dosen yang sudah ada: $already_exists</p>";
echo "<p>Total dosen yang gagal ditambahkan: $error_count</p>";
echo "<p><a href='manage_users.php'>Kembali ke Kelola Pengguna</a></p>";
?>