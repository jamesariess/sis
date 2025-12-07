<?php

include 'db.php';

// Only Admin (role_id = 2) can access


// Create Announcement
if ($_SERVER["REQUEST_METHOD"] == "POST" && isset($_POST['submit_post'])) {
    $title = mysqli_real_escape_string($conn, $_POST['title']);
    $content = mysqli_real_escape_string($conn, $_POST['content']);
    mysqli_query($conn, "INSERT INTO announcements (title, content) VALUES ('$title', '$content')");
}

// Delete Announcement
if (isset($_GET['delete'])) {
    $id = intval($_GET['delete']);
    mysqli_query($conn, "DELETE FROM announcements WHERE id = $id");
    header("Location: admin_dashboard.php");
    exit();
}

// Update Announcement
if (isset($_POST['update_post'])) {
    $id = intval($_POST['id']);
    $title = mysqli_real_escape_string($conn, $_POST['title']);
    $content = mysqli_real_escape_string($conn, $_POST['content']);
    mysqli_query($conn, "UPDATE announcements SET title='$title', content='$content' WHERE id=$id");
    header("Location: admin_dashboard.php");
    exit();
}

// Fetch All Announcements
$announcements = mysqli_query($conn, "SELECT * FROM announcements ORDER BY created_at DESC");
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <title>Dashboard</title>
    <style>
        * { margin: 0; padding: 0; box-sizing: border-box; }
        body {
            font-family: 'Segoe UI', Tahoma, Geneva, Verdana, sans-serif;
            background-color: #f5f7fa;
            display: flex;
            height: 100vh;
            overflow: hidden;
        }
        .sidebar {
            width: 250px;
            background:rgb(255, 255, 255);
            color: black;
            display: flex;
            flex-direction: column;
            align-items: center;
            padding: 20px 0;
            position: fixed;
            height: 100vh;
            overflow-y: auto;
        }
        .sidebar img {
            width: 100px;
            height: 100px;
            border-radius: 50%;
            object-fit: cover;
            border: 3px solid #4a4a6a;
            margin-bottom: 15px;
        }
        .sidebar .nav-links {
            width: 100%;
            margin-top: 20px;
            display: flex;
            flex-direction: column;
            align-items: center;
        }
        .sidebar .nav-links a {
            color: black;
            text-decoration: none;
            width: 80%;
            padding: 12px;
            text-align: center;
            border-radius: 8px;
            margin-bottom: 10px;
            transition: background 0.3s;
        }
        .sidebar .nav-links a:hover {
            background: #16bbe5;
        }
        .sidebar .username {
            margin-top: auto;
            margin-bottom: 20px;
            font-weight: bold;
            font-size: 16px;
            text-align: center;
            color: #ccc;
        }
        .content {
            margin-left: 250px;
            padding: 30px;
            width: calc(100% - 250px);
            height: 100vh;
            overflow-y: auto;
        }
        .header {
            background: #fff;
            padding: 20px;
            border-radius: 10px;
            margin-bottom: 30px;
            box-shadow: 0 2px 8px rgba(0,0,0,0.1);
            display: flex;
            justify-content: space-between;
            align-items: center;
        }
        .header a {
            text-decoration: none;
            color: #ff6b6b;
            font-weight: bold;
        }
        h2, h3 {
            color: #333;
        }
        form {
            background: #fff;
            padding: 20px;
            border-radius: 10px;
            box-shadow: 0 2px 8px rgba(0,0,0,0.1);
            margin-bottom: 30px;
        }
        input[type="text"], textarea {
            width: 100%;
            padding: 12px;
            margin: 8px 0 16px;
            border: 1px solid #ccc;
            border-radius: 8px;
            resize: vertical;
        }
        .button {
            background: #4CAF50;
            color: white;
            padding: 10px 20px;
            border: none;
            border-radius: 8px;
            cursor: pointer;
            font-size: 16px;
            margin-top: 10px;
        }
        .button:hover {
            background: #45a049;
        }
        .announcement {
            background: #fff;
            padding: 20px;
            margin-top: 15px;
            border-left: 5px solid #4CAF50;
            border-radius: 8px;
            box-shadow: 0 2px 6px rgba(0,0,0,0.08);
            position: relative;
        }
        .announcement strong {
            font-size: 20px;
            color: #333;
        }
        .announcement small {
            color: #777;
            font-style: italic;
        }
        .actions {
            position: absolute;
            top: 20px;
            right: 20px;
        }
        .actions a {
            text-decoration: none;
            margin-left: 10px;
            padding: 6px 12px;
            background: #007bff;
            color: white;
            border-radius: 5px;
            font-size: 14px;
        }
        .actions a.delete {
            background: #dc3545;
        }
        .actions a:hover {
            opacity: 0.8;
        }
    </style>
</head>

<body>


<div class="sidebar">
    <img src="../img/Logo2.png" alt="Profile Picture">
    👤<?= htmlspecialchars($_SESSION['username'])    ?>
    <div class="nav-links">
        <a href="../registar/admin_dashboard.php">Home</a>
        <a href="../registar/admissionForm.php">Admission Form</a> 
        <a href="../registar/AdmissionTable.php">Admission</a> 
        <a href="../registar/studentTable.php">Student </a>
        <a href="../registar/agreemen.php">School Agreement</a>
        <a href="../registar/studentagreement.php">Student Agreement</a>
        <a href="../registar/enrollment.php">Employee</a>
        <a href="../registar/student_account.php">Student Accounts</a>

        <a href="../logout.php">Logout</a>
    </div>
</div>



</body>
</html>