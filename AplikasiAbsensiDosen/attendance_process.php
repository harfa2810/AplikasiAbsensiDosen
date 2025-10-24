<?php
session_start();
require_once 'config.php';

// Check if user is logged in
if (!isset($_SESSION['username'])) {
    header("Location: index.php");
    exit;
}

// Get user data
$user_id = $_SESSION['user_id'];
$today = date('Y-m-d');
$current_time = date('H:i:s');

if ($_SERVER["REQUEST_METHOD"] == "POST") {
    $action = $_POST['action'];
    $latitude = isset($_POST['latitude']) ? $_POST['latitude'] : null;
    $longitude = isset($_POST['longitude']) ? $_POST['longitude'] : null;
    
    // Check if attendance record exists for today
    $check_stmt = $conn->prepare("SELECT * FROM attendance WHERE user_id = ? AND tanggal = ?");
    $check_stmt->bind_param("is", $user_id, $today);
    $check_stmt->execute();
    $result = $check_stmt->get_result();
    
    if ($action == 'checkin') {
        if ($result->num_rows == 0) {
            // Create new attendance record
            $activity = isset($_POST['activity']) ? $_POST['activity'] : null;
            $stmt = $conn->prepare("INSERT INTO attendance (user_id, tanggal, jam_masuk, status, keterangan, latitude, longitude) VALUES (?, ?, ?, 'hadir', ?, ?, ?)");
            $stmt->bind_param("isssdd", $user_id, $today, $current_time, $activity, $latitude, $longitude);
            
            if ($stmt->execute()) {
                header("Location: dashboard.php?status=success&message=Absen masuk berhasil dicatat");
            } else {
                header("Location: dashboard.php?status=error&message=Gagal mencatat absen masuk");
            }
        } else {
            header("Location: dashboard.php?error=Anda sudah melakukan absen masuk hari ini");
        }
    } elseif ($action == 'checkout') {
        if ($result->num_rows > 0) {
            $row = $result->fetch_assoc();
            
            if (empty($row['jam_keluar'])) {
                // Update existing record with checkout time and location
                $stmt = $conn->prepare("UPDATE attendance SET jam_keluar = ?, latitude = ?, longitude = ? WHERE user_id = ? AND tanggal = ?");
                $stmt->bind_param("sddis", $current_time, $latitude, $longitude, $user_id, $today);
                
                if ($stmt->execute()) {
                    header("Location: dashboard.php?status=success&message=Absen pulang berhasil dicatat");
                } else {
                    header("Location: dashboard.php?status=error&message=Gagal mencatat absen pulang");
                }
            } else {
                header("Location: dashboard.php?error=Anda sudah melakukan absen pulang hari ini");
            }
        } else {
            header("Location: dashboard.php?error=Anda belum melakukan absen masuk hari ini");
        }
    } elseif ($action == 'absence') {
        $absence_type = $_POST['absence_type'];
        $absence_date = $_POST['absence_date'];
        $absence_reason = $_POST['absence_reason'];
        $latitude = isset($_POST['latitude']) ? $_POST['latitude'] : null;
        $longitude = isset($_POST['longitude']) ? $_POST['longitude'] : null;
        
        // Check if attendance record exists for the selected date
        $check_date_stmt = $conn->prepare("SELECT * FROM attendance WHERE user_id = ? AND tanggal = ?");
        $check_date_stmt->bind_param("is", $user_id, $absence_date);
        $check_date_stmt->execute();
        $date_result = $check_date_stmt->get_result();
        
        if ($date_result->num_rows == 0) {
            // Create new absence record
            $stmt = $conn->prepare("INSERT INTO attendance (user_id, tanggal, status, keterangan, latitude, longitude) VALUES (?, ?, ?, ?, ?, ?)");
            $stmt->bind_param("isssdd", $user_id, $absence_date, $absence_type, $absence_reason, $latitude, $longitude);
            
            if ($stmt->execute()) {
                header("Location: dashboard.php?status=success&message=Ketidakhadiran berhasil dicatat");
            } else {
                header("Location: dashboard.php?status=error&message=Gagal mencatat ketidakhadiran: " . $conn->error);
            }
        } else {
            header("Location: dashboard.php?error=Anda sudah memiliki catatan kehadiran pada tanggal tersebut");
        }
    } else {
        header("Location: dashboard.php?error=Aksi tidak valid");
    }
} else {
    header("Location: dashboard.php");
}
?>