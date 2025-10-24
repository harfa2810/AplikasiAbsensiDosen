<?php
session_start();
require_once 'config.php';

// Check if user is logged in and is admin
if (!isset($_SESSION['username']) || $_SESSION['role'] != 'admin') {
    header("Location: index.php");
    exit;
}

// Get filter parameters
$month = isset($_GET['month']) ? $_GET['month'] : date('m');
$year = isset($_GET['year']) ? $_GET['year'] : date('Y');
$user_id = isset($_GET['user_id']) ? $_GET['user_id'] : '';

// Prepare date for filtering
$filter_date = $year . '-' . $month . '-%';

// Set headers for Excel download
header('Content-Type: application/vnd.ms-excel');
header('Content-Disposition: attachment;filename="Laporan_Absensi_' . $month . '_' . $year . '.xls"');
header('Cache-Control: max-age=0');

// Build query based on filters
$query = "SELECT a.*, u.nama 
          FROM attendance a 
          JOIN users u ON a.user_id = u.id 
          WHERE tanggal LIKE ? ";

if (!empty($user_id)) {
    $query .= "AND user_id = ? ";
}

$query .= "ORDER BY tanggal DESC, u.nama ASC";

$stmt = $conn->prepare($query);

if (!empty($user_id)) {
    $stmt->bind_param("si", $filter_date, $user_id);
} else {
    $stmt->bind_param("s", $filter_date);
}

$stmt->execute();
$result = $stmt->get_result();

// Output Excel content
echo '<!DOCTYPE html>';
echo '<html>';
echo '<head>';
echo '<meta charset="UTF-8">';
echo '<title>Laporan Absensi</title>';
echo '</head>';
echo '<body>';

echo '<h2>REKAPITULASI ABSENSI INSTITUT KESEHATAN DAN TEKNOLOGI</h2>';
echo '<h3>Periode: ' . date('F Y', strtotime($year . '-' . $month . '-01')) . '</h3>';

echo '<table border="1">';
echo '<thead>';
echo '<tr>';
echo '<th>No</th>';
echo '<th>Nama Dosen</th>';
echo '<th>Tanggal</th>';
echo '<th>Jam Masuk</th>';
echo '<th>Jam Keluar</th>';
echo '<th>Status</th>';
echo '<th>Keterangan</th>';
echo '</tr>';
echo '</thead>';
echo '<tbody>';

if ($result->num_rows > 0) {
    $no = 1;
    while ($row = $result->fetch_assoc()) {
        echo '<tr>';
        echo '<td>' . $no++ . '</td>';
        echo '<td>' . $row['nama'] . '</td>';
        echo '<td>' . date('d-m-Y', strtotime($row['tanggal'])) . '</td>';
        echo '<td>' . ($row['jam_masuk'] ? date('H:i:s', strtotime($row['jam_masuk'])) : '-') . '</td>';
        echo '<td>' . ($row['jam_keluar'] ? date('H:i:s', strtotime($row['jam_keluar'])) : '-') . '</td>';
        echo '<td>' . ucfirst($row['status']) . '</td>';
        echo '<td>' . $row['keterangan'] . '</td>';
        echo '</tr>';
    }
} else {
    echo '<tr><td colspan="7" align="center">Tidak ada data absensi</td></tr>';
}

echo '</tbody>';
echo '</table>';

// Add summary table
echo '<br><br>';
echo '<h3>Ringkasan Absensi</h3>';

// Get summary data
$summary_query = "SELECT 
    u.nama,
    COUNT(CASE WHEN a.status = 'hadir' THEN 1 END) as hadir,
    COUNT(CASE WHEN a.status = 'izin' THEN 1 END) as izin,
    COUNT(CASE WHEN a.status = 'sakit' THEN 1 END) as sakit,
    COUNT(CASE WHEN a.status = 'cuti' THEN 1 END) as cuti,
    COUNT(CASE WHEN a.status = 'alpha' THEN 1 END) as alpha
FROM users u
LEFT JOIN attendance a ON u.id = a.user_id AND a.tanggal LIKE ?
WHERE u.role = 'dosen' ";

if (!empty($user_id)) {
    $summary_query .= "AND u.id = ? ";
}

$summary_query .= "GROUP BY u.id, u.nama ORDER BY u.nama";

$stmt = $conn->prepare($summary_query);

if (!empty($user_id)) {
    $stmt->bind_param("si", $filter_date, $user_id);
} else {
    $stmt->bind_param("s", $filter_date);
}

$stmt->execute();
$summary_result = $stmt->get_result();

echo '<table border="1">';
echo '<thead>';
echo '<tr>';
echo '<th>Nama Dosen</th>';
echo '<th>Hadir</th>';
echo '<th>Izin</th>';
echo '<th>Sakit</th>';
echo '<th>Cuti</th>';
echo '<th>Alpha</th>';
echo '</tr>';
echo '</thead>';
echo '<tbody>';

if ($summary_result->num_rows > 0) {
    while ($row = $summary_result->fetch_assoc()) {
        echo '<tr>';
        echo '<td>' . $row['nama'] . '</td>';
        echo '<td>' . $row['hadir'] . '</td>';
        echo '<td>' . $row['izin'] . '</td>';
        echo '<td>' . $row['sakit'] . '</td>';
        echo '<td>' . $row['cuti'] . '</td>';
        echo '<td>' . $row['alpha'] . '</td>';
        echo '</tr>';
    }
} else {
    echo '<tr><td colspan="6" align="center">Tidak ada data ringkasan</td></tr>';
}

echo '</tbody>';
echo '</table>';

echo '</body>';
echo '</html>';
?>