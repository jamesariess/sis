<?php
session_start();
include 'db.php';

if ($_SERVER["REQUEST_METHOD"] == "POST") {
    $student_id = intval($_POST['student_id']);
    $username = $_POST['username'];
    $password = password_hash($_POST['password'], PASSWORD_DEFAULT);
    $role_id = $_POST['role_id'];

    // Check if Admin already exists
    $adminCheck = mysqli_query($conn, "SELECT * FROM users WHERE role_id = 2");
    $adminExists = mysqli_num_rows($adminCheck) > 0;

    // If an admin already exists, only allow registration as a student
    if ($role_id == 2 && $adminExists) {
        $_SESSION['message'] = "Admin already exists.";
        header("Location: login.php");
        exit();
    }

    // Check if Student ID already exists
    $check_student = mysqli_query($conn, "SELECT * FROM users WHERE student_id = $student_id");
    if (mysqli_num_rows($check_student) > 0) {
        $_SESSION['message'] = "Student ID already exists.";
        header("Location: login.php");
        exit();
    }

    // Optional: Check if username exists
    $check_user = mysqli_query($conn, "SELECT * FROM users WHERE username = '$username'");
    if (mysqli_num_rows($check_user) > 0) {
        $_SESSION['message'] = "Username already exists.";
        header("Location: login.php");
        exit();
    }

    // Insert new user
    $query = "INSERT INTO users (student_id, username, password, role_id)
              VALUES ($student_id, '$username', '$password', $role_id)";
    
    if (mysqli_query($conn, $query)) {
        $_SESSION['message'] = "Registration successful.";
        header("Location: login.php");
        exit();
    } else {
        $_SESSION['message'] = "Database error: " . mysqli_error($conn);
        header("Location: login.php");
    }
}
?>