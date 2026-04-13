<?php
// Set timezone to UTC+6 (Bangladesh/Dhaka)
date_default_timezone_set('Asia/Dhaka');

$servername = "localhost";
$username = "root";
$password = "";
$dbname = "school";

$conn = new mysqli($servername, $username, $password);
if ($conn->connect_error) {
    die("Connection Failed: ". $conn->connect_error);
}else{
    
    mysqli_select_db($conn, $dbname);
}
?>