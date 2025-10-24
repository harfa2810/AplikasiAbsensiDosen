<?php
// Database configuration
$host = "localhost";
$username = "root";
$password = "";
$database = "absensi_dosen";

// Create connection without database selection
$conn = new mysqli($host, $username, $password);

// Check connection
if ($conn->connect_error) {
    die("Connection failed: " . $conn->connect_error);
}

// Create database if not exists
$sql = "CREATE DATABASE IF NOT EXISTS $database";
if ($conn->query($sql) === TRUE) {
    echo "Database created successfully or already exists<br>";
} else {
    die("Error creating database: " . $conn->error);
}

// Select the database
$conn->select_db($database);

// Create users table
$sql = "CREATE TABLE IF NOT EXISTS users (
    id INT(11) AUTO_INCREMENT PRIMARY KEY,
    nama VARCHAR(100) NOT NULL,
    username VARCHAR(50) NOT NULL UNIQUE,
    password VARCHAR(255) NOT NULL,
    role ENUM('admin', 'dosen') NOT NULL,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
)";

if ($conn->query($sql) === TRUE) {
    echo "Table 'users' created successfully or already exists<br>";
} else {
    die("Error creating table users: " . $conn->error);
}

// Create attendance table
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
 
 if ($conn->query($sql) === TRUE) {
     echo "Table 'attendance' created successfully or already exists<br>";
     // Add latitude and longitude columns to attendance table if they don't exist
     $check_lat_col = $conn->query("SHOW COLUMNS FROM attendance LIKE 'latitude'");
     if ($check_lat_col->num_rows == 0) {
         $add_lat_col = $conn->query("ALTER TABLE attendance ADD COLUMN latitude DECIMAL(10, 8) NULL");
         if ($add_lat_col === TRUE) {
             echo "Column 'latitude' added to table 'attendance' successfully<br>";
         } else {
             echo "Error adding column 'latitude': " . $conn->error . "<br>";
         }
     } else {
         echo "Column 'latitude' already exists in table 'attendance'<br>";
     }

     $check_lon_col = $conn->query("SHOW COLUMNS FROM attendance LIKE 'longitude'");
     if ($check_lon_col->num_rows == 0) {
         $add_lon_col = $conn->query("ALTER TABLE attendance ADD COLUMN longitude DECIMAL(11, 8) NULL");
         if ($add_lon_col === TRUE) {
             echo "Column 'longitude' added to table 'attendance' successfully<br>";
         } else {
             echo "Error adding column 'longitude': " . $conn->error . "<br>";
         }
     } else {
         echo "Column 'longitude' already exists in table 'attendance'<br>";
     }
 } else {
     die("Error creating table attendance: " . $conn->error);
 }

// Check if admin user exists
$check_admin = $conn->query("SELECT * FROM users WHERE username = 'admin'");
if ($check_admin->num_rows == 0) {
    // Insert default admin user
    $admin_password = password_hash('admin123', PASSWORD_DEFAULT);
    $sql = "INSERT INTO users (nama, username, password, role) 
            VALUES ('Administrator', 'admin', '$admin_password', 'admin')";
    
    if ($conn->query($sql) === TRUE) {
        echo "Admin user created successfully<br>";
    } else {
        echo "Error creating admin user: " . $conn->error . "<br>";
    }
} else {
    echo "Admin user already exists<br>";
}

echo "<br>Database setup completed successfully!";
echo "<br><a href='index.php'>Go to Login Page</a>";

$conn->close();
?>