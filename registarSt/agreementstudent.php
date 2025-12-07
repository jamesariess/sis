<?php
session_start();
include '../db.php';

$conn = mysqli_connect($host, $user, $password, $dbname);

if (!$conn) {
    die("Connection failed: " . mysqli_connect_error());
}

if (!isset($_SESSION['username'])) {
    header('Location: ../login.php');
    exit;
}

$username = $_SESSION['username'];
$studentData = [];
$agreementData = [];
$totalCost = 0;

$query = "SELECT s.StudentID, a.FullName, s.ProgramEnrolled 
          FROM student s 
          LEFT JOIN applicant a ON s.ApplicantID = a.ApplicantID
          JOIN users u ON s.StudentID = u.student_id 
          WHERE u.username = ?";
$stmt = $conn->prepare($query);
$stmt->bind_param('s', $username);
$stmt->execute();
$result = $stmt->get_result();
if ($result->num_rows > 0) {
    $studentData = $result->fetch_assoc();
}
$stmt->close();

if (!empty($studentData)) {
    $studentId = $studentData['StudentID'];
    $program = $studentData['ProgramEnrolled'];

    $agreementQuery = "SELECT AgreementType, AgreementDate, TotalCost 
                       FROM agreement 
                       WHERE StudentID = ?";
    $stmt = $conn->prepare($agreementQuery);
    $stmt->bind_param('i', $studentId);
    $stmt->execute();
    $agreementResult = $stmt->get_result();
    if ($agreementResult->num_rows > 0) {
        $agreementData = $agreementResult->fetch_assoc();
        $totalCost = $agreementData['TotalCost'] ?? 0;
    }
    $stmt->close();
}

$conn->close();
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8" />
    <meta name="viewport" content="width=device-width, initial-scale=1.0" />
    <title>Agreement Details</title>
    <script src="https://cdn.tailwindcss.com"></script>
    <style>
        .agreement-box {
            background-color: #f9fafb;
            border: 1px solid #e5e7eb;
            border-radius: 8px;
            padding: 1.5rem;
            margin-top: 1rem;
            max-height: 300px;
            overflow-y: auto;
        }
        .cost-card {
            background-color: #e0f2fe;
            border: 1px solid #bae6fd;
            border-radius: 8px;
            padding: 1rem;
            margin-top: 1rem;
        }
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
        button {
            background: #4CAF50;
            color: white;
            padding: 10px 20px;
            border: none;
            border-radius: 8px;
            cursor: pointer;
            font-size: 16px;
            margin-top: 10px;
        }
        button:hover {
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
<body class="bg-gray-100">
  <div class="sidebar">
    <img src="../img/Logo2.png" alt="Profile Picture">
    👤<?= htmlspecialchars($_SESSION['username']) ?>
    <div class="nav-links">
        <a href="../student_dashboard.php">Home</a>
        <a href="registarSt/agreementstudent.php">Finance</a>
        <a href="../registar/setting.php">Settings</a>

        <a href="../logout.php">Logout</a>
    </div>
</div>
    <div class="content ml-64 p-6">
        <div class="header flex justify-between items-center mb-8">
            <h2 class="text-2xl font-bold text-gray-800">Agreement Details</h2>
            <a href="../logout.php" class="text-indigo-600 hover:text-indigo-800 font-semibold">Logout</a>
        </div>
        <div class="max-w-3xl mx-auto bg-white p-6 rounded-lg shadow-md">
            <h3 class="text-xl font-semibold text-gray-700 mb-4">Your Agreement</h3>
            <?php if (!empty($studentData)): ?>
                <div class="mb-4">
                    <p class="text-gray-600"><strong>Student Name:</strong> <?php echo htmlspecialchars($studentData['FullName']); ?></p>
                    <p class="text-gray-600"><strong>Program Enrolled:</strong> <?php echo htmlspecialchars($studentData['ProgramEnrolled']); ?></p>
                </div>
                <?php if (!empty($agreementData)): ?>
                    <div class="agreement-box">
                        <p class="text-gray-600"><?php echo nl2br(htmlspecialchars($agreementData['AgreementType'])); ?></p>
                    </div>
                    <p class="text-sm text-gray-500 mt-2"><strong>Agreed on:</strong> <?php echo htmlspecialchars($agreementData['AgreementDate']); ?></p>
                <?php else: ?>
                    <p class="text-gray-600">No agreement found for this student.</p>
                <?php endif; ?>
                <div class="cost-card">
                    <h4 class="text-lg font-semibold text-gray-700 mb-2">Total Cost to be Paid</h4>
                    <p class="text-gray-600"><strong>Total Amount:</strong> ₱<?php echo number_format($totalCost, 2); ?></p>
                    <p class="text-sm text-gray-500">Includes total cost as of <?php echo date('F d, Y', strtotime('02:15 AM PST')); ?>.</p>
                </div>
            <?php else: ?>
                <p class="text-gray-600">No student data found for this user.</p>
            <?php endif; ?>
        </div>
    </div>
</body>
</html>