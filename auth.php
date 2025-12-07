<?php
session_start();
include 'db.php';

if ($_SERVER["REQUEST_METHOD"] == "POST") {
    $student_id = intval($_POST['student_id']);
    $username = $_POST['username'];
    $password = $_POST['password'];
    $role_id = $_POST['role_id'];

    // Check if user with Student ID, Username and Role exists
    $query = "SELECT * FROM users WHERE student_id = $student_id AND username = '$username' AND role_id = $role_id";
    $result = mysqli_query($conn, $query);
    $user = mysqli_fetch_assoc($result);

    if (!$user) {
        // No such user exists — prompt to create account
        $_SESSION['message'] = "Account not Registered.";
        header("Location: login.php");
        exit();
    }

    if (password_verify($password, $user['password'])) {
        $_SESSION['user_id'] = $user['id'];
        $_SESSION['role_id'] = $user['role_id'];
        $_SESSION['student_id'] = $user['student_id'];
        $_SESSION['username'] = $user['username'];

        $role_query = mysqli_query($conn, "SELECT role_name FROM roles WHERE id = " . $user['role_id']);
        $role = mysqli_fetch_assoc($role_query)['role_name'];

        if ($role === 'Admin') {
            header("Location: loading.php");
        } elseif ($role === 'Student') {
            header("Location: student_dashboard.php");
        } else {
            $_SESSION['message'] = "Unknown user role.";
            header("Location: login.php");
        }
    } else {
        $_SESSION['message'] = "Incorrect password.";
        header("Location: login.php");
    }
}
?>