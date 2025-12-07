<?php
session_start();

include '../db.php';

$conn = mysqli_connect($host, $user, $password, $dbname);

if (!$conn) {
    die("Connection failed: " . mysqli_connect_error());
}

$totalStudentsQuery = "SELECT COUNT(*) as total FROM student";
$totalStudentsResult = mysqli_query($conn, $totalStudentsQuery);
$totalStudents = mysqli_fetch_assoc($totalStudentsResult)['total'] ?? 0;

$notEnrolledQuery = "SELECT COUNT(*) as count FROM student WHERE EnrollmentStatus = 'Not Enrolled'";
$notEnrolledResult = mysqli_query($conn, $notEnrolledQuery);
$notEnrolled = mysqli_fetch_assoc($notEnrolledResult)['count'] ?? 0;

$droppedQuery = "SELECT COUNT(*) as count FROM student WHERE EnrollmentStatus = 'Dropped'";
$droppedResult = mysqli_query($conn, $droppedQuery);
$dropped = mysqli_fetch_assoc($droppedResult)['count'] ?? 0;

$withdrawnQuery = "SELECT COUNT(*) as count FROM student WHERE EnrollmentStatus = 'Withdrawn'";
$withdrawnResult = mysqli_query($conn, $withdrawnQuery);
$withdrawn = mysqli_fetch_assoc($withdrawnResult)['count'] ?? 0;

$graduateQuery = "SELECT COUNT(*) as count FROM student WHERE EnrollmentStatus = 'Graduate'";
$graduateResult = mysqli_query($conn, $graduateQuery);
$graduate = mysqli_fetch_assoc($graduateResult)['count'] ?? 0;

$enrolledQuery = "SELECT COUNT(*) as count FROM student WHERE EnrollmentStatus = 'Enrolled'";
$enrolledResult = mysqli_query($conn, $enrolledQuery);
$enrolled = mysqli_fetch_assoc($enrolledResult)['count'] ?? 0;

$joinQuery = "SELECT 
    ad.AdmissionID, 
    ap.ApplicantID,
    d.ApplicantID, 
    ap.FullName,
    ap.Email,
    ap.Birthdate,
    ap.Address, 
    st.guardian_name,
    st.guardian_phone, 
    s.StudentID, 
    s.ProgramEnrolled, 
    s.EnrollmentStatus, 
    s.EnrollmentDate, 
    ad.AdmissionStatus, 
    ad.AdmissionDate,
    ad.Remarks,
    sd.IDNumber,
    sd.IssueDate,
    d.document_type,
    r.Name AS RegistrarName,
    r.Position AS RegistrarPosition,
    r.RegistrarID,
    d.file_path AS profile_photo
    FROM student s
    LEFT JOIN admission ad ON s.ApplicantID = ad.ApplicantID
    LEFT JOIN registrar r ON s.RegistrarID = r.RegistrarID 
    LEFT JOIN studentcard sd ON s.StudentID = sd.StudentID
    JOIN applicant ap ON ad.ApplicantID = ap.ApplicantID  
    LEFT JOIN documents d ON ap.ApplicantID = d.ApplicantID AND d.document_type = 'Picture'
    LEFT JOIN student_background st ON ap.ApplicantID = st.ApplicantID 
    GROUP BY s.StudentID";

$result = mysqli_query($conn, $joinQuery);

if (!$result) {
    die("Query failed: " . mysqli_error($conn));
}

if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['action']) && $_POST['action'] === 'update_background') {
    $admissionId = $_POST['admissionId'] ?? '';
    $fullName = $_POST['full_name'] ?? '';
    $email = $_POST['email'] ?? '';
    $birthdate = $_POST['birthdate'] ?? '';
    $address = $_POST['address'] ?? '';
    $guardianName = $_POST['guardian_name'] ?? '';
    $guardianPhone = $_POST['guardian_phone'] ?? '';

    if ($admissionId) {
        $applicantIdQuery = "SELECT ApplicantID FROM admission WHERE AdmissionID = ?";
        $stmt = mysqli_prepare($conn, $applicantIdQuery);
        mysqli_stmt_bind_param($stmt, "i", $admissionId);
        mysqli_stmt_execute($stmt);
        $result = mysqli_stmt_get_result($stmt);
        $applicantData = mysqli_fetch_assoc($result);
        $applicantId = $applicantData['ApplicantID'] ?? null;
        mysqli_stmt_close($stmt);

        if ($applicantId) {
            mysqli_begin_transaction($conn);

            try {
                if (!empty($fullName) || !empty($email) || !empty($birthdate) || !empty($address)) {
                    $updateApplicantQuery = "UPDATE applicant SET FullName = ?, Email = ?, Birthdate = ?, Address = ? WHERE ApplicantID = ?";
                    $stmt = mysqli_prepare($conn, $updateApplicantQuery);
                    mysqli_stmt_bind_param($stmt, "sssss", $fullName, $email, $birthdate, $address, $applicantId);
                    if (!mysqli_stmt_execute($stmt)) {
                        throw new Exception("Failed to update applicant details: " . mysqli_stmt_error($stmt));
                    }
                    mysqli_stmt_close($stmt);
                }

                $checkQuery = "SELECT COUNT(*) as count FROM student_background WHERE ApplicantID = ?";
                $stmt = mysqli_prepare($conn, $checkQuery);
                mysqli_stmt_bind_param($stmt, "i", $applicantId);
                mysqli_stmt_execute($stmt);
                $result = mysqli_stmt_get_result($stmt);
                $row = mysqli_fetch_assoc($result);
                $recordExists = $row['count'] > 0;
                mysqli_stmt_close($stmt);

                if ($recordExists) {
                    $updateBackgroundQuery = "UPDATE student_background 
                                            SET guardian_name = ?, guardian_phone = ? 
                                            WHERE ApplicantID = ?";
                    $stmt = mysqli_prepare($conn, $updateBackgroundQuery);
                    mysqli_stmt_bind_param($stmt, "ssi", $guardianName, $guardianPhone, $applicantId);
                    if (!mysqli_stmt_execute($stmt)) {
                        throw new Exception("Failed to update student background: " . mysqli_stmt_error($stmt));
                    }
                    mysqli_stmt_close($stmt);
                } else {
                    throw new Exception("No existing record found in student_background for ApplicantID: $applicantId");
                }

                mysqli_commit($conn);

                echo json_encode(['success' => true, 'message' => 'Student details updated successfully']);
            } catch (Exception $e) {
                mysqli_rollback($conn);
                echo json_encode(['success' => false, 'message' => 'Failed to update student details: ' . $e->getMessage()]);
            }
        } else {
            echo json_encode(['success' => false, 'message' => 'Applicant ID not found']);
        }
    } else {
        echo json_encode(['success' => false, 'message' => 'Invalid admission ID']);
    }
    exit;
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Registrar Management</title>
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.0/css/all.min.css" crossorigin="anonymous" referrerpolicy="no-referrer" />
    <script src="https://cdn.tailwindcss.com"></script>
    <script src="https://cdn.jsdelivr.net/npm/sweetalert2@11"></script>
    <script src="https://cdnjs.cloudflare.com/ajax/libs/html2canvas/1.4.1/html2canvas.min.js"></script>
    <style>
        .custom-input {
            padding-left: 2.5rem;
            padding-right: 1rem;
            width: 100%;
            height: 42px;
            border-radius: 8px;
            border: 1px solid #ccc;
            background-color: #f9f9f9;
            font-size: 1rem;
            font-weight: 500;
            color: #333;
            outline: none;
            transition: border-color 0.3s ease, box-shadow 0.3s ease;
            box-shadow: 0 2px 5px rgba(0,0,0,0.05);
        }
        .custom-input:focus {
            border-color: #4a90e2;
            box-shadow: 0 0 5px rgba(74, 144, 226, 0.3);
        }
        .input-wrapper {
            position: relative;
        }
        .input-wrapper i {
            position: absolute;
            top: 50%;
            left: 10px;
            transform: translateY(-50%);
            color: #777;
        }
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
        .dashboard-card {
            position: relative;
            background: linear-gradient(145deg, #ffffff, #f0f0f0);
            border-radius: 12px;
            box-shadow: 0 4px 15px rgba(0, 0, 0, 0.1);
            transition: transform 0.3s ease, box-shadow 0.3s ease;
            overflow: hidden;
            padding: 1.5rem;
            text-align: center;
            border: 1px solid rgba(0, 0, 0, 0.05);
        }
        .dashboard-card:hover {
            transform: translateY(-5px);
            box-shadow: 0 6px 20px rgba(0, 0, 0, 0.15);
        }
        .dashboard-card::before {
            content: '';
            position: absolute;
            top: 0;
            left: 0;
            width: 100%;
            height: 5px;
            background: linear-gradient(to right, #4a90e2, #9013fe);
            opacity: 0.7;
        }
        .dashboard-card i {
            font-size: 2rem;
            margin-bottom: 0.5rem;
            color: #666;
            transition: color 0.3s ease;
        }
        .dashboard-card:hover i {
            color: #4a90e2;
        }
        .dashboard-card h3 {
            font-size: 1.125rem;
            font-weight: 600;
            color: #333;
            margin-bottom: 0.5rem;
        }
        .dashboard-card p {
            font-size: 2rem;
            font-weight: 700;
            transition: color 0.3s ease;
        }
        .dashboard-card:hover p {
            color: #4a90e2;
        }
        .tooltip {
            position: relative;
            display: inline-block;
        }
        .tooltip .tooltiptext {
            visibility: hidden;
            width: 120px;
            background-color: #333;
            color: #fff;
            text-align: center;
            border-radius: 6px;
            padding: 5px;
            position: absolute;
            z-index: 1;
            bottom: 125%;
            left: 50%;
            transform: translateX(-50%);
            opacity: 0;
            transition: opacity 0.3s;
            font-size: 0.875rem;
        }
        .tooltip:hover .tooltiptext {
            visibility: visible;
            opacity: 1;
        }
        #studentModal, #editModal {
            transition: opacity 0.3s ease;
        }
        #studentModal:not(.hidden), #editModal:not(.hidden) {
            opacity: 1;
        }
        #studentModal.hidden, #editModal.hidden {
            opacity: 0;
            pointer-events: none;
        }
    </style>
</head>
<body class="bg-gray-100">
    <?php include '../sidebar.php'; ?>
    <div class="content">
        <div class="header flex justify-between items-center mb-8">
            <h2 class="text-2xl font-bold text-gray-800">Admin Dashboard</h2>
            <a href="../logout.php" class="text-indigo-600 hover:text-indigo-800 font-semibold">Logout</a>
        </div>

        <div class="max-w-4xl mx-auto bg-white shadow-md rounded-2xl p-2 mb-10">
            <h2 class="text-2xl font-bold text-center text-indigo-700 mb-6">
                <i class="fas fa-user-shield text-indigo-600 mr-2"></i>
                Student Management
            </h2>
        </div>

        <div class="max-w-4xl mx-auto mb-10">
            <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-4 gap-6">
                <div class="row-span-2 dashboard-card pt-6">
                    <div class="tooltip">
                        <i class="fas fa-users"></i>
                        <span class="tooltiptext">Total number of students</span>
                    </div>
                    <h3>Total Students</h3>
                    <p class="text-indigo-600"><?php echo $totalStudents; ?></p>
                </div>
                <div class="dashboard-card">
                    <div class="tooltip">
                        <i class="fas fa-user-times"></i>
                        <span class="tooltiptext">Students not yet enrolled</span>
                    </div>
                    <h3>Not Enrolled</h3>
                    <p class="text-red-600"><?php echo $notEnrolled; ?></p>
                </div>
                <div class="dashboard-card">
                    <div class="tooltip">
                        <i class="fas fa-user-slash"></i>
                        <span class="tooltiptext">Students who dropped out</span>
                    </div>
                    <h3>Dropped</h3>
                    <p class="text-red-600"><?php echo $dropped; ?></p>
                </div>
                <div class="dashboard-card">
                    <div class="tooltip">
                        <i class="fas fa-user-minus"></i>
                        <span class="tooltiptext">Students who withdrew</span>
                    </div>
                    <h3>Withdrawn</h3>
                    <p class="text-yellow-600"><?php echo $withdrawn; ?></p>
                </div>
                <div class="dashboard-card">
                    <div class="tooltip">
                        <i class="fas fa-graduation-cap"></i>
                        <span class="tooltiptext">Students who graduated</span>
                    </div>
                    <h3>Graduate</h3>
                    <p class="text-gray-600"><?php echo $graduate; ?></p>
                </div>
                <div class="dashboard-card">
                    <div class="tooltip">
                        <i class="fas fa-user-check"></i>
                        <span class="tooltiptext">Currently enrolled students</span>
                    </div>
                    <h3>Enrolled</h3>
                    <p class="text-green-600"><?php echo $enrolled; ?></p>
                </div>
            </div>
        </div>

        <div class="max-w-6xl mx-auto bg-white shadow-md rounded-2xl p-6">
            <h2 class="text-xl font-bold text-gray-800 mb-4">List Of Students</h2>
            <div class="overflow-x-auto">
                <table class="min-w-full text-sm border border-gray-200 rounded-lg">
                    <thead class="bg-indigo-100">
                        <tr>
                            <th class="p-3 text-left font-semibold text-gray-700">Student ID</th>
                            <th class="p-3 text-left font-semibold text-gray-700">Student Name</th>
                            <th class="p-3 text-left font-semibold text-gray-700">Register Name</th>
                            <th class="p-3 text-left font-semibold text-gray-700">Enrollment Date</th>
                            <th class="p-3 text-left font-semibold text-gray-700">Program</th>
                            <th class="p-3 text-left font-semibold text-gray-700">Enrollment Status</th>
                            <th class="p-3 text-left font-semibold text-gray-700">Action</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php while ($fetch = mysqli_fetch_assoc($result)) : ?>
                            <tr class="hover:bg-gray-50 transition">
                                <td class="p-3"><?php echo htmlspecialchars($fetch['StudentID'] ?? 'N/A'); ?></td>
                                <td class="p-3"><?php echo htmlspecialchars($fetch['FullName'] ?? 'N/A'); ?></td>
                                <td class="p-3"><?php echo htmlspecialchars($fetch['RegistrarName'] ?? 'No Data'); ?></td>
                                <td class="p-3"><?php echo htmlspecialchars($fetch['EnrollmentDate'] ?? 'N/A'); ?></td>
                                <td class="p-3"><?php echo htmlspecialchars($fetch['ProgramEnrolled'] ?? 'N/A'); ?></td>
                                <td class="p-3">
                                    <span class="px-2 py-1 rounded-full text-xs font-medium 
                                        <?php
                                        echo match($fetch['EnrollmentStatus'] ?? 'Unknown') {
                                            'Enrolled' => 'bg-green-100 text-green-700',
                                            'Not Enrolled' => 'bg-red-100 text-red-700',
                                            'Withdrawn' => 'bg-gray-100 text-gray-700',
                                            'Dropped' => 'bg-gray-100 text-gray-700',
                                            'Graduate' => 'bg-gray-100 text-gray-700',
                                            default => 'bg-gray-200 text-gray-800'
                                        };
                                        ?>">
                                        <?php echo htmlspecialchars($fetch['EnrollmentStatus'] ?? 'N/A'); ?>
                                    </span>
                                </td>
                                <td class="p-3">
                                    <a href="#" onclick="showStudentModal({
                                        admissionID: '<?php echo $fetch['AdmissionID']; ?>',
                                        studentID: '<?php echo htmlspecialchars($fetch['IDNumber'] ?? 'N/A'); ?>',
                                        fullName: '<?php echo htmlspecialchars($fetch['FullName'] ?? 'N/A'); ?>',
                                        email: '<?php echo htmlspecialchars($fetch['Email'] ?? 'N/A'); ?>',
                                        birthdate: '<?php echo htmlspecialchars($fetch['Birthdate'] ?? 'N/A'); ?>',
                                        address: '<?php echo htmlspecialchars($fetch['Address'] ?? 'N/A'); ?>',
                                        guardianName: '<?php echo htmlspecialchars($fetch['guardian_name'] ?? 'No Data'); ?>',
                                        guardianPhone: '<?php echo htmlspecialchars($fetch['guardian_phone'] ?? 'N/A'); ?>',
                                        enrollmentDate: '<?php echo htmlspecialchars($fetch['EnrollmentDate'] ?? 'N/A'); ?>',
                                        programEnrolled: '<?php echo htmlspecialchars($fetch['ProgramEnrolled'] ?? 'N/A'); ?>',
                                        enrollmentStatus: '<?php echo htmlspecialchars($fetch['EnrollmentStatus'] ?? 'N/A'); ?>',
                                        admissionDate: '<?php echo htmlspecialchars($fetch['AdmissionDate'] ?? 'N/A'); ?>',
                                        profilePhoto: '<?php echo htmlspecialchars($fetch['profile_photo'] ?? 'https://placehold.co/150x150?text=Photo'); ?>'
                                    })" class="text-indigo-600 hover:underline">View</a> |
                                    <a href="#" class="edit-link text-blue-600 hover:underline" data-id="<?php echo $fetch['AdmissionID']; ?>" data-fullname="<?php echo htmlspecialchars($fetch['FullName'] ?? 'N/A'); ?>" data-email="<?php echo htmlspecialchars($fetch['Email'] ?? 'N/A'); ?>" data-birthdate="<?php echo htmlspecialchars($fetch['Birthdate'] ?? 'N/A'); ?>" data-address="<?php echo htmlspecialchars($fetch['Address'] ?? 'N/A'); ?>" data-guardianname="<?php echo htmlspecialchars($fetch['guardian_name'] ?? 'No Data'); ?>" data-guardianphone="<?php echo htmlspecialchars($fetch['guardian_phone'] ?? 'N/A'); ?>">Edit</a> |
                                    <a href="#" onclick="confirmDelete(<?php echo $fetch['AdmissionID']; ?>)" class="text-red-600 hover:underline">Delete</a>
                                </td>
                            </tr>
                        <?php endwhile; ?>
                    </tbody>
                </table>
            </div>
        </div>
    </div>

    <div id="studentModal" class="fixed inset-0 bg-black bg-opacity-70 flex items-center justify-center hidden z-50">
        <div class="bg-white rounded-2xl shadow-2xl border border-gray-200 w-full max-w-2xl h-[300px] flex overflow-hidden font-sans relative">
            <div class="bg-indigo-900 w-1/3 flex flex-col items-center justify-center p-5 text-white relative">
                <img src="../img/Logo2.png" alt="Logo" class="h-12 mb-3 drop-shadow-md">
                <div class="w-24 h-24 rounded-full border-4 border-white overflow-hidden shadow-lg mb-2">
                    <img id="studentProfilePhoto" src="https://placehold.co/150x150?text=Photo" class="object-cover w-full h-full" />
                </div>
                <p class="text-sm font-bold text-yellow-300 mt-3 text-center px-2 leading-tight">
                    Starlight International Academy
                </p>
            </div>
            <div class="w-2/3 p-6 text-gray-700 relative">
                <button id="closeViewModal" class="absolute top-3 right-4 text-gray-500 hover:text-red-600 text-2xl font-bold">×</button>
                <div class="mb-4 border-b pb-2">
                    <h2 class="text-lg font-bold text-indigo-900 uppercase tracking-wider">
                        STUDENT ID CARD
                    </h2>
                    <p class="text-xs text-gray-500 italic">Academic Year 2024-2025</p>
                </div>
                <div class="space-y-2 text-sm max-w-md mx-auto p-2 bg-white rounded-lg shadow-md">
                    <p class="text-lg font-bold text-gray-900">
                        ID Number: 
                        <span id="modalStudentID" class="float-right text-2xl font-extrabold text-indigo-600 tracking-wide"></span>
                    </p>
                    <p class="flex justify-between text-gray-800">
                        <strong class="font-semibold">Full Name:</strong> 
                        <span id="modalFullName" class="ml-2 text-gray-700"></span>
                    </p>
                    <p class="flex justify-between text-gray-800">
                        <strong class="font-semibold">Program:</strong> 
                        <span id="modalProgramEnrolled" class="ml-2 text-gray-700"></span>
                    </p>
                    <p class="flex justify-between text-gray-800">
                        <strong class="font-semibold">Guardian:</strong> 
                        <span id="modalGuardianName" class="ml-2 text-gray-700"></span>
                    </p>
                    <p class="flex justify-between text-gray-800">
                        <strong class="font-semibold">Phone:</strong> 
                        <span id="modalGuardianPhone" class="ml-2 text-gray-700"></span>
                    </p>
                </div>
                <button id="downloadIDCard" class="absolute bottom-3 right-6 bg-blue-600 text-white py-1 px-3 rounded hover:bg-blue-700 text-sm">
                    <i class="fas fa-download mr-1"></i> Download ID
                </button>
                <div class="absolute bottom-3 left-6 text-[10px] text-indigo-700 italic">
                    "Excellence • Discipline • Leadership"
                </div>
            </div>
        </div>
    </div>

    <div id="editModal" class="fixed inset-0 bg-black bg-opacity-70 flex items-center justify-center hidden z-50">
        <div class="relative bg-white rounded-2xl shadow-2xl border border-gray-200 w-full max-w-4xl p-8">
            <button id="closeEditModal" class="absolute top-3 right-4 text-gray-500 hover:text-red-600 text-2xl font-bold">×</button>
            <h2 class="text-xl font-bold text-indigo-900 text-center mb-6">Edit Student Details</h2>
            <form id="editForm" class="grid grid-cols-1 md:grid-cols-2 gap-6">
                <div>
                    <h3 class="text-md font-semibold text-gray-700 mb-2">Student Details</h3>
                    <div class="mb-4">
                        <label class="block text-sm font-medium">Full Name</label>
                        <input type="text" id="editFullName" class="custom-input" placeholder="Full Name" required>
                    </div>
                    <div class="mb-4">
                        <label class="block text-sm font-medium">Email</label>
                        <input type="email" id="editEmail" class="custom-input" placeholder="Email" required>
                    </div>
                    <div class="mb-4">
                        <label class="block text-sm font-medium">Birthdate</label>
                        <input type="date" id="editBirthdate" class="custom-input" placeholder="Birthdate" required>
                    </div>
                    <div class="mb-4">
                        <label class="block text-sm font-medium">Address</label>
                        <input type="text" id="editAddress" class="custom-input" placeholder="Address" required>
                    </div>
                </div>
                <div>
                    <h3 class="text-md font-semibold text-gray-700 mb-2">Guardian Info</h3>
                    <div class="mb-4">
                        <label class="block text-sm font-medium">Guardian Name</label>
                        <input type="text" id="editGuardianName" class="custom-input" placeholder="Guardian Name" required>
                    </div>
                    <div class="mb-4">
                        <label class="block text-sm font-medium">Guardian Phone</label>
                        <input type="tel" id="editGuardianPhone" class="custom-input" placeholder="Guardian Phone" required>
                    </div>
                    <div class="mt-8">
                        <button type="submit" class="w-full bg-blue-600 text-white py-2 rounded hover:bg-blue-700">Save Changes</button>
                    </div>
                </div>
            </form>
        </div>
    </div>

    <script>
        function confirmDelete(id) {
            if (confirm("Are you sure you want to delete this record?")) {
                window.location.href = '?action=delete&id=' + id;
            }
        }

        function showStudentModal(data) {
            if (data.enrollmentStatus === 'Not Enrolled' || data.enrollmentStatus === 'Withdrawn') {
                Swal.fire({
                    icon: 'warning',
                    title: 'Access Denied',
                    text: 'This student is not enrolled.',
                    confirmButtonText: 'OK',
                    confirmButtonColor: '#3085d6'
                });
                return;
            }

            const formattedStudentID = data.studentID !== 'N/A'
                ? String(data.studentID).padStart(6, '0')
                : 'N/A';

            document.getElementById('modalStudentID').textContent = formattedStudentID;
            document.getElementById('modalFullName').textContent = data.fullName || 'N/A';
            document.getElementById('modalProgramEnrolled').textContent = data.programEnrolled || 'N/A';
            document.getElementById('modalGuardianName').textContent = data.guardianName || 'N/A';
            document.getElementById('modalGuardianPhone').textContent = data.guardianPhone || 'N/A';
            document.getElementById('studentProfilePhoto').src = data.profilePhoto || 'https://placehold.co/150x150?text=Photo';

            document.getElementById('studentModal').classList.remove('hidden');
        }

        function showEditModal(data) {
            document.getElementById('editFullName').value = data.fullName || '';
            document.getElementById('editEmail').value = data.email || '';
            document.getElementById('editBirthdate').value = data.birthdate || '';
            document.getElementById('editAddress').value = data.address || '';
            document.getElementById('editGuardianName').value = data.guardianName || '';
            document.getElementById('editGuardianPhone').value = data.guardianPhone || '';
            window.currentAdmissionId = data.admissionID;
            document.getElementById('editModal').classList.remove('hidden');
        }

        function closeModal(modalId) {
            document.getElementById(modalId).classList.add('hidden');
        }

        document.getElementById('downloadIDCard').addEventListener('click', function() {
            const modal = document.querySelector('#studentModal .bg-white');
            const studentID = document.getElementById('modalStudentID').textContent;
            const downloadButton = document.getElementById('downloadIDCard');

            downloadButton.style.display = 'none';

            html2canvas(modal, {
                scale: 2,
                useCORS: true,
                backgroundColor: null
            }).then(canvas => {
                const link = document.createElement('a');
                link.download = `Student_ID_${studentID}.png`;
                link.href = canvas.toDataURL('image/png');
                link.click();
                downloadButton.style.display = 'block';
            }).catch(error => {
                downloadButton.style.display = 'block';
                Swal.fire({
                    icon: 'error',
                    title: 'Error',
                    text: 'Failed to download ID card: ' + error.message,
                    confirmButtonText: 'OK',
                    confirmButtonColor: '#3085d6'
                });
            });
        });

        document.getElementById('editForm').addEventListener('submit', async function(e) {
            e.preventDefault();
            const admissionId = window.currentAdmissionId;
            const fullName = document.getElementById('editFullName').value;
            const email = document.getElementById('editEmail').value;
            const birthdate = document.getElementById('editBirthdate').value;
            const address = document.getElementById('editAddress').value;
            const guardianName = document.getElementById('editGuardianName').value;
            const guardianPhone = document.getElementById('editGuardianPhone').value;

            const response = await fetch('', {
                method: 'POST',
                headers: { 'Content-Type': 'application/x-www-form-urlencoded' },
                body: `action=update_background&admissionId=${admissionId}&full_name=${encodeURIComponent(fullName)}&email=${encodeURIComponent(email)}&birthdate=${encodeURIComponent(birthdate)}&address=${encodeURIComponent(address)}&guardian_name=${encodeURIComponent(guardianName)}&guardian_phone=${encodeURIComponent(guardianPhone)}`
            });

            const result = await response.json();
            if (result.success) {
                Swal.fire({
                    icon: 'success',
                    title: 'Success',
                    text: result.message,
                    confirmButtonText: 'OK',
                    confirmButtonColor: '#3085d6'
                }).then(() => {
                    closeModal('editModal');
                    location.reload();
                });
            } else {
                Swal.fire({
                    icon: 'error',
                    title: 'Error',
                    text: result.message,
                    confirmButtonText: 'OK',
                    confirmButtonColor: '#3085d6'
                });
            }
        });

        document.addEventListener('DOMContentLoaded', () => {
            const closeViewModalBtn = document.getElementById('closeViewModal');
            const closeEditModalBtn = document.getElementById('closeEditModal');
            const viewModal = document.getElementById('studentModal');
            const editModal = document.getElementById('editModal');

            if (closeViewModalBtn) closeViewModalBtn.addEventListener('click', () => closeModal('studentModal'));
            if (closeEditModalBtn) closeEditModalBtn.addEventListener('click', () => closeModal('editModal'));

            viewModal.addEventListener('click', function(e) {
                if (e.target === viewModal) closeModal('studentModal');
            });
            editModal.addEventListener('click', function(e) {
                if (e.target === editModal) closeModal('editModal');
            });

            document.querySelectorAll('.edit-link').forEach(link => {
                link.addEventListener('click', function(e) {
                    e.preventDefault();
                    const data = {
                        admissionID: this.getAttribute('data-id'),
                        fullName: this.getAttribute('data-fullname'),
                        email: this.getAttribute('data-email'),
                        birthdate: this.getAttribute('data-birthdate'),
                        address: this.getAttribute('data-address'),
                        guardianName: this.getAttribute('data-guardianname'),
                        guardianPhone: this.getAttribute('data-guardianphone')
                    };
                    showEditModal(data);
                });
            });
        });
    </script>

    <?php mysqli_close($conn); ?>
</body>
</html>