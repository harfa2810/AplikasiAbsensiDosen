<?php
// Database configuration
$host = "localhost";
$username = "root";
$password = "";
$database = "absensi_dosen";

// Create connection without database selection first
$conn = new mysqli($host, $username, $password);

// Check connection
if ($conn->connect_error) {
    die("Connection failed: " . $conn->connect_error);
}

// Create database if not exists
$sql = "CREATE DATABASE IF NOT EXISTS $database";

if ($conn->query($sql) !== TRUE) {
    die("Error creating database: " . $conn->error);
}

// Select the database
$conn->select_db($database);

// Create users table if not exists
$sql = "CREATE TABLE IF NOT EXISTS users (
    id INT(11) AUTO_INCREMENT PRIMARY KEY,
    nama VARCHAR(100) NOT NULL,
    username VARCHAR(50) NOT NULL UNIQUE,
    password VARCHAR(255) NOT NULL,
    role ENUM('admin', 'dosen') NOT NULL,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
)";

if ($conn->query($sql) !== TRUE) {
    die("Error creating table users: " . $conn->error);
}

// Create attendance table if not exists
$sql = "CREATE TABLE IF NOT EXISTS attendance (
    id INT(11) AUTO_INCREMENT PRIMARY KEY,
    user_id INT(11) NOT NULL,
    tanggal DATE NOT NULL,
    jam_masuk TIME,
    jam_keluar TIME,
    status ENUM('hadir', 'izin', 'sakit', 'cuti', 'alpha') NOT NULL,
    keterangan TEXT,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (user_id) REFERENCES users(id)
)";

if ($conn->query($sql) !== TRUE) {
    die("Error creating table attendance: " . $conn->error);
}

// Check if admin user exists, if not create it
$result = $conn->query("SELECT COUNT(*) as count FROM users WHERE role = 'admin'");
$row = $result->fetch_assoc();

if ($row['count'] == 0) {
    // Insert default admin user
    $admin_password = password_hash('admin123', PASSWORD_DEFAULT);
    $sql = "INSERT INTO users (nama, username, password, role) 
            VALUES ('Administrator', 'admin', '$admin_password', 'admin')";
    $conn->query($sql);

    // Insert lecturer users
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

    foreach ($lecturers as $lecturer) {
        $nama = $lecturer[0];
        $username = $lecturer[1];
        $password = password_hash($lecturer[2], PASSWORD_DEFAULT);

        // Check if lecturer already exists
        $check_lecturer = $conn->query("SELECT id FROM users WHERE username = '$username'");
        if ($check_lecturer->num_rows == 0) {
            $sql_lecturer = "INSERT INTO users (nama, username, password, role)
                             VALUES ('$nama', '$username', '$password', 'dosen')";
            $conn->query($sql_lecturer);
        }
    }
}

// Set character set
$conn->set_charset("utf8");
?>