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
$users = [];
$error = '';
$success = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['change_password'])) {
    $studentId = $_POST['student_id'];
    $currentPassword = $_POST['current_password'];
    $newPassword = $_POST['new_password'];
    $confirmPassword = $_POST['confirm_password'];

    if (empty($currentPassword) || empty($newPassword) || empty($confirmPassword)) {
        $error = "All fields are required.";
    } elseif (strlen($newPassword) < 8) {
        $error = "New password must be at least 8 characters long.";
    } elseif ($newPassword !== $confirmPassword) {
        $error = "New password and confirmation do not match.";
    } else {
        $selectStmt = $conn->prepare("SELECT password FROM users WHERE student_id = ?");
        if ($selectStmt) {
            $selectStmt->bind_param('i', $studentId);
            $selectStmt->execute();
            $result = $selectStmt->get_result();
            if ($result->num_rows > 0) {
                $userData = $result->fetch_assoc();
                $hashedPassword = $userData['password'];

                if (password_verify($currentPassword, $hashedPassword)) {
                    $newHashedPassword = password_hash($newPassword, PASSWORD_DEFAULT);
                    $updateStmt = $conn->prepare("UPDATE users SET password = ? WHERE student_id = ?");
                    if ($updateStmt) {
                        $updateStmt->bind_param('si', $newHashedPassword, $studentId);
                        if ($updateStmt->execute()) {
                            $success = "Password changed successfully for user ID $studentId!";
                        } else {
                            $error = "Failed to update password.";
                        }
                        $updateStmt->close();
                    }
                } else {
                    $error = "Current password is incorrect.";
                }
            }
            $selectStmt->close();
        }
    }
}

$query = "SELECT student_id, username, role_id, Name FROM users";
$stmt = $conn->prepare($query);
if ($stmt) {
    $stmt->execute();
    $result = $stmt->get_result();
    while ($row = $result->fetch_assoc()) {
        $users[] = $row;
    }
    $stmt->close();
}

$conn->close();

function getRoleName($roleId) {
    return $roleId == 1 ? 'Student' : ($roleId == 2 ? 'Admin' : 'Unknown');
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8" />
    <meta name="viewport" content="width=device-width, initial-scale=1.0" />
    <title>Account Management</title>
    <script src="https://cdn.tailwindcss.com"></script>
    <style>
        .input-wrapper {
            position: relative;
            margin-bottom: 1rem;
        }
        .input-wrapper input {
            padding-left: 2.5rem;
            width: 100%;
            height: 40px;
            border: 1px solid #ccc;
            border-radius: 6px;
            font-size: 1rem;
        }
        .input-wrapper i {
            position: absolute;
            top: 50%;
            left: 10px;
            transform: translateY(-50%);
            color: #777;
        }
        .error {
            color: #dc3545;
            margin-bottom: 1rem;
        }
        .success {
            color: #28a745;
            margin-bottom: 1rem;
        }
        .modal {
            display: none;
            position: fixed;
            top: 0;
            left: 0;
            width: 100%;
            height: 100%;
            background-color: rgba(0, 0, 0, 0.5);
            z-index: 1000;
        }
        .modal-content {
            background-color: white;
            margin: 15% auto;
            padding: 20px;
            border-radius: 8px;
            width: 90%;
            max-width: 500px;
            position: relative;
        }
        .close {
            position: absolute;
            top: 10px;
            right: 15px;
            font-size: 24px;
            cursor: pointer;
        }
    </style>
</head>
<body class="bg-gray-100">
    <?php include '../sidebar.php'; ?>
    <div class="content ml-64 p-6">
        <div class="header flex justify-between items-center mb-8">
            <h2 class="text-2xl font-bold text-gray-800">Account Management</h2>
            <a href="../logout.php" class="text-indigo-600 hover:text-indigo-800 font-semibold">Logout</a>
        </div>
        <div class="bg-white p-6 rounded-lg shadow-md">
            <?php if ($error): ?>
                <p class="error"><?php echo htmlspecialchars($error); ?></p>
            <?php endif; ?>
            <?php if ($success): ?>
                <p class="success"><?php echo htmlspecialchars($success); ?></p>
            <?php endif; ?>
            <div class="overflow-x-auto">
                <table class="min-w-full bg-white border border-gray-200">
                    <thead>
                        <tr class="bg-gray-100 text-left">
                            <th class="py-2 px-4 border-b">Student ID</th>
                            <th class="py-2 px-4 border-b">Username</th>
                            <th class="py-2 px-4 border-b">Role</th>
                            <th class="py-2 px-4 border-b">Name</th>
                            <th class="py-2 px-4 border-b">Actions</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php foreach ($users as $user): ?>
                            <tr class="hover:bg-gray-50">
                                <td class="py-2 px-4 border-b"><?php echo htmlspecialchars($user['student_id']); ?></td>
                                <td class="py-2 px-4 border-b"><?php echo htmlspecialchars($user['username']); ?></td>
                                <td class="py-2 px-4 border-b"><?php echo htmlspecialchars(getRoleName($user['role_id'])); ?></td>
                                <td class="py-2 px-4 border-b"><?php echo htmlspecialchars($user['Name']); ?></td>
                                <td class="py-2 px-4 border-b">
                               
                                    <button onclick="showChangePasswordForm(<?php echo $user['student_id']; ?>)" class="bg-green-500 text-white py-1 px-2 rounded hover:bg-green-600 ml-2">Change Password</button>
                                </td>
                            </tr>
                        <?php endforeach; ?>
                    </tbody>
                </table>
            </div>

         
            <div id="changePasswordModal" class="modal">
                <div class="modal-content">
                    <span class="close" onclick="closeModal()">×</span>
                    <h3 class="text-xl font-semibold text-gray-700 mb-4">Change Password</h3>
                    <?php if ($error): ?>
                        <p class="error"><?php echo htmlspecialchars($error); ?></p>
                    <?php endif; ?>
                    <?php if ($success): ?>
                        <p class="success"><?php echo htmlspecialchars($success); ?></p>
                    <?php endif; ?>
                    <form method="post">
                        <input type="hidden" name="student_id" id="modal_student_id">
                        <div class="input-wrapper">
                            <i class="fas fa-lock"></i>
                            <input type="password" name="current_password" placeholder="Current Password" required>
                        </div>
                        <div class="input-wrapper">
                            <i class="fas fa-lock"></i>
                            <input type="password" name="new_password" placeholder="New Password" required>
                        </div>
                        <div class="input-wrapper">
                            <i class="fas fa-lock"></i>
                            <input type="password" name="confirm_password" placeholder="Confirm New Password" required>
                        </div>
                        <button type="submit" name="change_password" class="w-full bg-indigo-600 text-white py-2 rounded-lg hover:bg-indigo-700 transition mt-4">Change Password</button>
                    </form>
                </div>
            </div>

            
            <div id="viewModal" class="modal">
                <div class="modal-content">
                    <span class="close" onclick="closeModal()">×</span>
                    <h3 class="text-xl font-semibold text-gray-700 mb-4">User Details</h3>
                    <div id="viewContent">
                        <p>No user details available.</p>
                    </div>
                </div>
            </div>
        </div>
    </div>
    <script src="https://kit.fontawesome.com/a076d05399.js" crossorigin="anonymous"></script>
    <script>
        function showChangePasswordForm(studentId) {
            document.getElementById('modal_student_id').value = studentId;
            document.getElementById('changePasswordModal').style.display = 'block';
        }

        function showViewModal(userData) {
            const content = document.getElementById('viewContent');
            content.innerHTML = `
                <p><strong>Student ID:</strong> ${userData.student_id}</p>
                <p><strong>Username:</strong> ${userData.username}</p>
                <p><strong>Role:</strong> ${userData.role_id == 1 ? 'Student' : userData.role_id == 2 ? 'Admin' : 'Unknown'}</p>
                <p><strong>Name:</strong> ${userData.Name}</p>
                <p><strong>Last Updated:</strong> ${new Date('2025-05-22T10:37:00-07:00').toLocaleString('en-US', { hour: 'numeric', minute: '2-digit', timeZoneName: 'short', month: 'long', day: 'numeric', year: 'numeric' })}</p>
            `;
            document.getElementById('viewModal').style.display = 'block';
        }

        function closeModal() {
            document.getElementById('changePasswordModal').style.display = 'none';
            document.getElementById('viewModal').style.display = 'none';
            <?php $error = ''; $success = ''; ?>
        }

        window.onclick = function(event) {
            const modals = document.getElementsByClassName('modal');
            for (let modal of modals) {
                if (event.target === modal) {
                    modal.style.display = 'none';
                    <?php $error = ''; $success = ''; ?>
                }
            }
        }
    </script>
</body>
</html>