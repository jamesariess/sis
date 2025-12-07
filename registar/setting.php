<?php
session_start();

include '../db.php';

$user_id = $_SESSION['username'];


$query = "SELECT DISTINCT ap.FullName, ap.BirthDate, ap.Address, ap.ContactNumber, ap.Email,
                         ad.AdmissionDate, ad.Remarks, ad.AdmissionStatus,
                         st.guardian_name, st.guardian_address, st.guardian_phone, st.old_school, st.school_address, st.graduation_date,
                         sa.ProgramEnrolled,
                         u.username,
                         doc.document_type, doc.file_path
          FROM applicant ap
          LEFT JOIN admission ad ON ap.ApplicantID = ad.ApplicantID
          LEFT JOIN student_background st ON ap.ApplicantID = st.ApplicantID
          LEFT JOIN student sa ON ap.ApplicantID = sa.ApplicantID
          LEFT JOIN users u ON sa.StudentID = u.student_id
          LEFT JOIN documents doc ON ap.ApplicantID = doc.ApplicantID
          WHERE u.username = ?";
$stmt = $conn->prepare($query);
if (!$stmt) {
    error_log("Failed to prepare profile query: " . $conn->error);
    die("Failed to load profile data. Please try again later.");
}
$stmt->bind_param("s", $user_id); 
if (!$stmt->execute()) {
    error_log("Failed to execute profile query: " . $stmt->error);
    $stmt->close();
    die("Failed to load profile data. Please try again later.");
}
$result = $stmt->get_result();
$profileData = [];
while ($row = $result->fetch_assoc()) {
    $profileData[] = $row;
}
$stmt->close();
$conn->close();
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Profile Settings</title>
    <script src="https://kit.fontawesome.com/a076d05399.js" crossorigin="anonymous"></script>
    <script src="https://cdn.jsdelivr.net/npm/sweetalert2@11"></script>
    <script src="https://cdn.tailwindcss.com"></script>
    <style>
        .content {
            margin-left: 260px;
            padding: 2rem;
        }
        @media (max-width: 768px) {
            .content {
                margin-left: 0;
                padding: 1rem;
            }
        }
        .modal-section {
            background: #f9fafb;
            border-radius: 8px;
            padding: 1.5rem;
            box-shadow: 0 2px 10px rgba(0, 0, 0, 0.05);
            margin-bottom: 1rem;
        }
        .modal-section h4 {
            font-size: 1.25rem;
            font-weight: 700;
            color: #1f2937;
            margin-bottom: 1rem;
            border-bottom: 2px solid #e5e7eb;
            padding-bottom: 0.5rem;
        }
        .modal-section p {
            font-size: 1rem;
            color: #4b5563;
            margin-bottom: 0.5rem;
        }
        .modal-section strong {
            color: #1f2937;
            font-weight: 600;
        }
        .document-container {
            margin-top: 1rem;
            padding: 1rem;
            background: #ffffff;
            border: 1px solid #e5e7eb;
            border-radius: 8px;
            box-shadow: 0 2px 5px rgba(0, 0, 0, 0.05);
        }
        .document-container img, .document-container embed {
            width: 100%;
            max-height: 300px;
            object-fit: contain;
            border-radius: 4px;
        }
        .profile-frame {
            width: 150px;
            height: 150px;
            border: 1px solid #e5e7eb;
            border-radius: 8px;
            overflow: hidden;
            box-shadow: 0 2px 5px rgba(0, 0, 0, 0.1);
        }
        .profile-frame iframe, .profile-frame img {
            width: 100%;
            height: 100%;
            border: none;
            object-fit: cover;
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
            background: rgb(255, 255, 255);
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
        <a href="../registarSt/agreementstudent.php">Finance</a>
        <a href="../registar/setting.php">Settings</a>

        <a href="../logout.php">Logout</a>
    </div>
</div>

    <div class="content">
        <div class="header flex justify-between items-center mb-8">
            <h2 class="text-2xl font-bold text-gray-800">Profile Settings</h2>
            <a href="../logout.php" class="text-indigo-600 hover:text-indigo-800 font-semibold">Logout</a>
        </div>

        <div class="max-w-5xl mx-auto bg-white rounded-lg p-6 shadow-xl">
            <div class="flex justify-between items-start mb-6">
                <h3 class="text-3xl font-semibold text-gray-800">Your Profile</h3>
                <div class="profile-frame">
                    <iframe id="viewProfileDocument" frameborder="0" class="hidden"></iframe>
                    <img id="viewProfileImage" class="hidden" alt="Profile Picture" />
                </div>
            </div>

            <div class="space-y-6">
         
                <div class="modal-section">
                    <h4 class="text-xl font-bold text-gray-700 mb-4 border-b pb-2">Student Information</h4>
                    <div class="grid grid-cols-1 md:grid-cols-2 gap-4">
                        <p><strong>Full Name:</strong> <span id="viewFullName"></span></p>
                        <p><strong>Birth Date:</strong> <span id="viewBirthDate"></span></p>
                        <p><strong>Address:</strong> <span id="viewAddress"></span></p>
                        <p><strong>Contact Number:</strong> <span id="viewContactNumber"></span></p>
                        <p><strong>Email:</strong> <span id="viewEmail"></span></p>
                        <p><strong>Admission Date:</strong> <span id="viewAdmissionDate"></span></p>
                        <p><strong>Remarks:</strong> <span id="viewRemarks"></span></p>
                        <p><strong>Status:</strong> <span id="viewAdmissionStatus"></span></p>
                    </div>
                </div>

   
                <div class="modal-section">
                    <h4 class="text-xl font-bold text-gray-700 mb-4 border-b pb-2">Guardian Information</h4>
                    <div class="grid grid-cols-1 md:grid-cols-2 gap-4">
                        <p><strong>Guardian Name:</strong> <span id="viewGuardianName"></span></p>
                        <p><strong>Guardian Address:</strong> <span id="viewGuardianAddress"></span></p>
                        <p><strong>Guardian Phone:</strong> <span id="viewGuardianPhone"></span></p>
                    </div>
                </div>

                <!-- Academic Information -->
                <div class="modal-section">
                    <h4 class="text-xl font-bold text-gray-700 mb-4 border-b pb-2">Academic Information</h4>
                    <div class="grid grid-cols-1 md:grid-cols-2 gap-4">
                        <p><strong>Previous School:</strong> <span id="viewOldSchool"></span></p>
                        <p><strong>School Address:</strong> <span id="viewSchoolAddress"></span></p>
                        <p><strong>Graduation Date:</strong> <span id="viewGraduationDate"></span></p>
                        <p><strong>Program Enrolled:</strong> <span id="viewProgramEnrolled"></span></p>
                    </div>
                </div>

       
                <div class="modal-section">
                    <h4 class="text-xl font-bold text-gray-700 mb-4 border-b pb-2">Documents</h4>
                    <div id="viewDocuments" class="space-y-4"></div>
                </div>
            </div>
        </div>
    </div>

    <script>

        const profileData = <?php echo json_encode($profileData); ?>;
        const studentData = profileData[0] || {};


        document.getElementById('viewFullName').textContent = studentData.FullName || 'N/A';
        document.getElementById('viewBirthDate').textContent = studentData.BirthDate || 'N/A';
        document.getElementById('viewAddress').textContent = studentData.Address || 'N/A';
        document.getElementById('viewContactNumber').textContent = studentData.ContactNumber || 'N/A';
        document.getElementById('viewEmail').textContent = studentData.Email || 'N/A';
        document.getElementById('viewAdmissionDate').textContent = studentData.AdmissionDate || 'N/A';
        document.getElementById('viewRemarks').textContent = studentData.Remarks || 'N/A';
        document.getElementById('viewAdmissionStatus').textContent = studentData.AdmissionStatus || 'N/A';
        document.getElementById('viewGuardianName').textContent = studentData.guardian_name || 'N/A';
        document.getElementById('viewGuardianAddress').textContent = studentData.guardian_address || 'N/A';
        document.getElementById('viewGuardianPhone').textContent = studentData.guardian_phone || 'N/A';
        document.getElementById('viewOldSchool').textContent = studentData.old_school || 'N/A';
        document.getElementById('viewSchoolAddress').textContent = studentData.school_address || 'N/A';
        document.getElementById('viewGraduationDate').textContent = studentData.graduation_date || 'N/A';
        document.getElementById('viewProgramEnrolled').textContent = studentData.ProgramEnrolled || 'N/A';


        const profileDoc = profileData.find(doc => doc && doc.document_type && doc.document_type.includes('Picture'));
        const iframe = document.getElementById('viewProfileDocument');
        const profileImage = document.getElementById('viewProfileImage');

        if (profileDoc && profileDoc.file_path) {
            const fileExtension = profileDoc.file_path.split('.').pop();
            const isImage = ['jpg', 'jpeg', 'png', 'gif'].includes(fileExtension);

            if (isImage) {
                profileImage.src = profileDoc.file_path;
                profileImage.classList.remove('hidden');
                iframe.classList.add('hidden');
            } else {
                iframe.src = profileDoc.file_path;
                iframe.classList.remove('hidden');
                profileImage.classList.add('hidden');
            }
        } else {
            iframe.classList.add('hidden');
            profileImage.classList.add('hidden');
        }


        const documentsContainer = document.getElementById('viewDocuments');
        documentsContainer.innerHTML = '<p class="text-gray-600">No additional documents available.</p>';
    </script>
</body>
</html>