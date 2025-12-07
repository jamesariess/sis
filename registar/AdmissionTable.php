<?php
session_start();

include '../db.php';




$conn = mysqli_connect($host, $user, $password, $dbname);
if (!$conn) {
    error_log("Database connection failed: " . mysqli_connect_error());
    if ($_SERVER['REQUEST_METHOD'] === 'POST') {
        header('Content-Type: application/json');
        echo json_encode(['success' => false, 'message' => 'Database connection failed']);
        exit;
    }
    die("Database connection failed. Please try again later.");
}


function generateSecureIDNumber($studentID, $year) {
    $paddedStudentID = str_pad($studentID, 5, '0', STR_PAD_LEFT);
    $baseID = "ST{$paddedStudentID}{$year}";
    $characters = 'ABCDEFGHIJKLMNOPQRSTUVWXYZ';
    $suffix = $characters[rand(0, 25)] . $characters[rand(0, 25)];
    $secureIDNumber = $baseID . $suffix;
    return $secureIDNumber;
}


if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    header('Content-Type: application/json');
    $data = json_decode(file_get_contents('php://input'), true);
    $action = $data['action'] ?? '';


    if ($action === 'update_status') {
        $admissionId = (int)($data['id'] ?? 0);
        $newStatus = $data['status'] ?? '';

        if ($admissionId === 0 || !in_array($newStatus, ['Accepted', 'Cancelled', 'Rejected', 'Pending'])) {
            echo json_encode(['success' => false, 'message' => 'Invalid input']);
            exit;
        }

        $stmt = $conn->prepare("UPDATE admission SET AdmissionStatus = ? WHERE AdmissionID = ?");
        if (!$stmt) {
            error_log("Failed to prepare update admission query: " . $conn->error);
            echo json_encode(['success' => false, 'message' => 'Query preparation failed']);
            exit;
        }
        $stmt->bind_param("si", $newStatus, $admissionId);
        if (!$stmt->execute()) {
            error_log("Failed to execute update admission query: " . $stmt->error);
            $stmt->close();
            echo json_encode(['success' => false, 'message' => 'Failed to update status']);
            exit;
        }

        if ($stmt->affected_rows >= 0) {
            $stmt = $conn->prepare("
                SELECT st.StudentID 
                FROM admission ad 
                JOIN applicant ap ON ad.ApplicantID = ap.ApplicantID
                JOIN student st ON ap.ApplicantID = st.ApplicantID
                WHERE ad.AdmissionID = ?
            ");
            if (!$stmt) {
                error_log("Failed to prepare query for StudentID: " . $conn->error);
                echo json_encode(['success' => false, 'message' => 'Failed to fetch StudentID']);
                exit;
            }
            $stmt->bind_param("i", $admissionId);
            if (!$stmt->execute()) {
                error_log("Failed to execute query for StudentID: " . $stmt->error);
                $stmt->close();
                echo json_encode(['success' => false, 'message' => 'Failed to fetch StudentID']);
                exit;
            }
            $result = $stmt->get_result();
            $row = $result->fetch_assoc();
            $studentID_DB = $row['StudentID'] ?? null;
            $stmt->close();

            if ($studentID_DB) {
                if ($newStatus === 'Accepted') {
                    $statusto = "Enrolled";
                } elseif ($newStatus === 'Cancelled') {
                    $statusto = "Withdrawn";
                } else {
                    $statusto = null;
                }

                if ($statusto) {
                    $stmt = $conn->prepare("UPDATE student SET EnrollmentStatus = ? WHERE StudentID = ?");
                    if (!$stmt) {
                        error_log("Failed to prepare update student query: " . $conn->error);
                        echo json_encode(['success' => false, 'message' => 'Failed to prepare student update']);
                        exit;
                    }
                    $stmt->bind_param("si", $statusto, $studentID_DB);
                    if (!$stmt->execute()) {
                        error_log("Failed to execute update student query: " . $stmt->error);
                        $stmt->close();
                        echo json_encode(['success' => false, 'message' => 'Failed to update enrollment status']);
                        exit;
                    }
                    $stmt->close();
                }

                if ($newStatus === 'Accepted') {
                    $year = date("Y");
                    $newIDNumber = generateSecureIDNumber($studentID_DB, $year);

                    $checkStmt = $conn->prepare("SELECT COUNT(*) as count FROM studentcard WHERE IDNumber = ?");
                    if (!$checkStmt) {
                        error_log("Failed to prepare duplicate check query: " . $conn->error);
                        echo json_encode(['success' => false, 'message' => 'Failed to check for duplicate IDNumber']);
                        exit;
                    }
                    $checkStmt->bind_param("s", $newIDNumber);
                    $checkStmt->execute();
                    $checkResult = $checkStmt->get_result();
                    $count = $checkResult->fetch_assoc()['count'];
                    $checkStmt->close();

                    if ($count > 0) {
                        $newIDNumber = generateSecureIDNumber($studentID_DB, $year);
                    }

                    $stmt = $conn->prepare("INSERT INTO studentcard (IDNumber, StudentID, IssueDate) VALUES (?, ?, NOW())");
                    if (!$stmt) {
                        error_log("Failed to prepare insert studentcard query: " . $conn->error);
                        echo json_encode(['success' => false, 'message' => 'Failed to prepare student card insertion']);
                        exit;
                    }
                    $stmt->bind_param("si", $newIDNumber, $studentID_DB);
                    if (!$stmt->execute()) {
                        error_log("Failed to insert into studentcard: " . $stmt->error);
                        $stmt->close();
                        echo json_encode(['success' => false, 'message' => 'Failed to insert student card']);
                        exit;
                    }
                    $stmt->close();
                }
            } else {
                error_log("No StudentID found for AdmissionID: $admissionId");
                echo json_encode(['success' => true, 'message' => 'Admission status updated, but no student record found']);
                exit;
            }

            echo json_encode(['success' => true, 'message' => 'Status updated successfully']);
        } else {
            echo json_encode(['success' => false, 'message' => 'No rows affected in admission update']);
        }
        exit;
    }

    
    elseif ($action === 'update_remarks') {
        $admissionId = (int)($data['id'] ?? 0);
        $newRemarks = $data['remarks'] ?? '';

        if ($admissionId === 0) {
            echo json_encode(['success' => false, 'message' => 'Invalid admission ID']);
            exit;
        }

        $stmt = $conn->prepare("UPDATE admission SET Remarks = ? WHERE AdmissionID = ?");
        if (!$stmt) {
            error_log("Failed to prepare update remarks query: " . $conn->error);
            echo json_encode(['success' => false, 'message' => 'Query preparation failed']);
            exit;
        }
        $stmt->bind_param("si", $newRemarks, $admissionId);
        if (!$stmt->execute()) {
            error_log("Failed to execute update remarks query: " . $stmt->error);
            $stmt->close();
            echo json_encode(['success' => false, 'message' => 'Failed to update remarks']);
            exit;
        }

        if ($stmt->affected_rows > 0) {
            echo json_encode(['success' => true, 'message' => 'Remarks updated successfully']);
        } else {
            echo json_encode(['success' => false, 'message' => 'No rows affected in remarks update']);
        }
        $stmt->close();
        exit;
    }


    elseif ($action === 'get_counts') {
        $queries = [
            'total'     => "SELECT COUNT(DISTINCT ad.ApplicantID) as total FROM admission ad",
            'approved'  => "SELECT COUNT(DISTINCT ad.ApplicantID) as approved FROM admission ad WHERE ad.AdmissionStatus = 'Accepted'",
            'rejected'  => "SELECT COUNT(DISTINCT ad.ApplicantID) as rejected FROM admission ad WHERE ad.AdmissionStatus = 'Rejected'",
            'pending'   => "SELECT COUNT(DISTINCT ad.ApplicantID) as pending FROM admission ad WHERE ad.AdmissionStatus = 'Pending'",
            'cancelled' => "SELECT COUNT(DISTINCT ad.ApplicantID) as cancelled FROM admission ad WHERE ad.AdmissionStatus = 'Cancelled'"
        ];

        $results = [];
        foreach ($queries as $key => $sql) {
            $res = mysqli_query($conn, $sql);
            if (!$res) {
                error_log("Failed to execute query for counts ($key): " . $conn->error);
                echo json_encode(['success' => false, 'message' => "Failed to fetch $key count"]);
                exit;
            }
            $results[$key] = mysqli_fetch_assoc($res)[$key] ?? 0;
        }

        echo json_encode($results);
        exit;
    }


    elseif ($action === 'get_student_details') {
        $admissionId = (int)($data['id'] ?? 0);
        if ($admissionId === 0) {
            echo json_encode(['success' => false, 'message' => 'Invalid admission ID']);
            exit;
        }

        $query = "SELECT DISTINCT ad.AdmissionID, ap.FullName, ap.BirthDate, ap.Address, ap.ContactNumber, ap.Email,
                                 ad.AdmissionDate, ad.Remarks, ad.AdmissionStatus,
                                 st.guardian_name, st.guardian_address, st.guardian_phone, st.old_school, st.school_address, st.graduation_date,
                                 sa.ProgramEnrolled,
                                 doc.document_type, doc.file_path
                  FROM admission ad
                  JOIN applicant ap ON ad.ApplicantID = ap.ApplicantID 
                  JOIN student_background st ON ap.ApplicantID = st.ApplicantID 
                  JOIN student sa ON ap.ApplicantID = sa.ApplicantID
                  LEFT JOIN documents doc ON ap.ApplicantID = doc.ApplicantID
                  WHERE ad.AdmissionID = ?";
        $stmt = $conn->prepare($query);
        if (!$stmt) {
            error_log("Failed to prepare get_student_details query: " . $conn->error);
            echo json_encode(['success' => false, 'message' => 'Query preparation failed']);
            exit;
        }

        $stmt->bind_param("i", $admissionId);
        if (!$stmt->execute()) {
            error_log("Failed to execute get_student_details query: " . $stmt->error);
            $stmt->close();
            echo json_encode(['success' => false, 'message' => 'Query execution failed']);
            exit;
        }

        $result = $stmt->get_result();
        $studentDetails = [];
        while ($row = $result->fetch_assoc()) {
            $studentDetails[] = $row;
        }

        $stmt->close();
        echo json_encode(['success' => true, 'data' => $studentDetails]);
        exit;
    }


    echo json_encode(['success' => false, 'message' => 'Invalid action']);
    exit;
}


$joinQuery = "SELECT ad.AdmissionID, ap.FullName, ap.BirthDate, ap.Address, ap.ContactNumber, ap.Email,
                     ad.AdmissionDate, ad.Remarks, ad.AdmissionStatus,
                     st.guardian_name, st.guardian_address, st.guardian_phone, st.old_school, st.school_address, st.graduation_date,
                     sa.ProgramEnrolled,
                     GROUP_CONCAT(DISTINCT doc.document_type SEPARATOR ', ') AS document_types,
                     GROUP_CONCAT(DISTINCT doc.file_path SEPARATOR ', ') AS document_paths
              FROM admission ad
              JOIN applicant ap ON ad.ApplicantID = ap.ApplicantID 
              JOIN student_background st ON ap.ApplicantID = st.ApplicantID 
              JOIN student sa ON ap.ApplicantID = sa.ApplicantID
              LEFT JOIN documents doc ON ap.ApplicantID = doc.ApplicantID
              GROUP BY ad.AdmissionID";

$result = mysqli_query($conn, $joinQuery);
if (!$result) {
    error_log("Failed to execute joinQuery: " . $conn->error);
    die("Failed to load applicant data. Please try again later.");
}


$totalApplicantsQuery = "SELECT COUNT(DISTINCT ad.ApplicantID) as total FROM admission ad";
$approvedQuery = "SELECT COUNT(DISTINCT ad.ApplicantID) as approved FROM admission ad WHERE ad.AdmissionStatus = 'Accepted'";
$rejectedQuery = "SELECT COUNT(DISTINCT ad.ApplicantID) as rejected FROM admission ad WHERE ad.AdmissionStatus = 'Rejected'";
$pendingQuery = "SELECT COUNT(DISTINCT ad.ApplicantID) as pending FROM admission ad WHERE ad.AdmissionStatus = 'Pending'";
$cancelledQuery = "SELECT COUNT(DISTINCT ad.ApplicantID) as cancelled FROM admission ad WHERE ad.AdmissionStatus = 'Cancelled'";

$totalApplicants = mysqli_fetch_assoc(mysqli_query($conn, $totalApplicantsQuery))['total'] ?? 0;
$approvedCount = mysqli_fetch_assoc(mysqli_query($conn, $approvedQuery))['approved'] ?? 0;
$rejectedCount = mysqli_fetch_assoc(mysqli_query($conn, $rejectedQuery))['rejected'] ?? 0;
$pendingCount = mysqli_fetch_assoc(mysqli_query($conn, $pendingQuery))['pending'] ?? 0;
$cancelledCount = mysqli_fetch_assoc(mysqli_query($conn, $cancelledQuery))['cancelled'] ?? 0;
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Registrar Management</title>
    <script src="https://kit.fontawesome.com/a076d05399.js" crossorigin="anonymous"></script>
    <script src="https://cdn.jsdelivr.net/npm/sweetalert2@11"></script>
    <script src="https://cdn.tailwindcss.com"></script>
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
            width: 100px;
            height: 550px;
            border: 1px solid #e5e7eb;
            border-radius: 8px;
            overflow: hidden;
            box-shadow: 0 2px 5px rgba(0, 0, 0, 0.1);
        }
        .profile-frame iframe {
            width: 100%;
            height: 100%;
            border: none;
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
                Applicant Management
            </h2>
        </div>


        <div class="max-w-4xl mx-auto mb-10">
            <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-3 gap-6">
                <div class="row-span-2 dashboard-card">
                    <div class="tooltip">
                        <i class="fas fa-users"></i>
                        <span class="tooltiptext">Total number of applicants</span>
                    </div>
                    <h3>Total Applicants</h3>
                    <p class="text-indigo-600 total-applicants"><?php echo $totalApplicants; ?></p>
                </div>
                <div class="dashboard-card">
                    <div class="tooltip">
                        <i class="fas fa-check-circle"></i>
                        <span class="tooltiptext">Applicants with approved status</span>
                    </div>
                    <h3>Approved</h3>
                    <p class="text-green-600 approved-count"><?php echo $approvedCount; ?></p>
                </div>
                <div class="dashboard-card">
                    <div class="tooltip">
                        <i class="fas fa-times-circle"></i>
                        <span class="tooltiptext">Applicants with rejected status</span>
                    </div>
                    <h3>Rejected</h3>
                    <p class="text-red-600 rejected-count"><?php echo $rejectedCount; ?></p>
                </div>
                <div class="dashboard-card">
                    <div class="tooltip">
                        <i class="fas fa-clock"></i>
                        <span class="tooltiptext">Applicants with pending status</span>
                    </div>
                    <h3>Pending</h3>
                    <p class="text-yellow-600 pending-count"><?php echo $pendingCount; ?></p>
                </div>
                <div class="dashboard-card">
                    <div class="tooltip">
                        <i class="fas fa-ban"></i>
                        <span class="tooltiptext">Applicants with cancelled status</span>
                    </div>
                    <h3>Cancelled</h3>
                    <p class="text-gray-600 cancelled-count"><?php echo $cancelledCount; ?></p>
                </div>
            </div>
        </div>

   
        <div class="max-w-6xl mx-auto bg-white shadow-md rounded-2xl p-6">
            <h2 class="text-xl font-bold text-gray-800 mb-4">Applicant List</h2>
            <div class="overflow-x-auto">
                <table class="min-w-full text-sm border border-gray-200 rounded-lg">
                    <thead class="bg-indigo-100">
                        <tr>
                            <th class="p-3 text-left font-semibold text-gray-700">Admission ID</th>
                            <th class="p-3 text-left font-semibold text-gray-700">Student Name</th>
                            <th class="p-3 text-left font-semibold text-gray-700">Program</th>
                            <th class="p-3 text-left font-semibold text-gray-700">Admission Date</th>
                            <th class="p-3 text-left font-semibold text-gray-700">Remarks</th>
                            <th class="p-3 text-left font-semibold text-gray-700">Status</th>
                            <th class="p-3 text-left font-semibold text-gray-700">Action</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php while ($fetch = mysqli_fetch_assoc($result)) : ?>
                            <tr class="hover:bg-gray-50 transition" id="row-<?php echo $fetch['AdmissionID']; ?>">
                                <td class="p-3"><?php echo $fetch['AdmissionID']; ?></td>
                                <td class="p-3"><?php echo htmlspecialchars($fetch['FullName']); ?></td>
                                <td class="p-3"><?php echo htmlspecialchars($fetch['ProgramEnrolled'] ?? 'N/A'); ?></td>
                                <td class="p-3"><?php echo htmlspecialchars($fetch['AdmissionDate']); ?></td>
                                <td class="p-3"><?php echo htmlspecialchars($fetch['Remarks']); ?></td>
                                <td class="p-3">
                                    <span id="status-<?php echo $fetch['AdmissionID']; ?>" class="px-2 py-1 rounded-full text-xs font-medium 
                                    <?php
                                        echo match($fetch['AdmissionStatus']) {
                                            'Accepted' => 'bg-green-100 text-green-700',
                                            'Rejected' => 'bg-red-100 text-red-700',
                                            'Pending' => 'bg-yellow-100 text-yellow-700',
                                            'Cancelled' => 'bg-gray-100 text-gray-700',
                                            default => 'bg-gray-200 text-gray-800'
                                        };
                                    ?>">
                                        <?php echo htmlspecialchars($fetch['AdmissionStatus']); ?>
                                    </span>
                                </td>
                                <td class="p-3">
                                    <a href="#" class="text-indigo-600 hover:underline approval-link" data-id="<?php echo $fetch['AdmissionID']; ?>" data-status="<?php echo $fetch['AdmissionStatus']; ?>">Approval</a> |
                                    <a href="#" class="text-indigo-600 hover:underline view-link" data-id="<?php echo $fetch['AdmissionID']; ?>">View</a> |
                                    <a href="#" class="text-blue-600 hover:underline edit-link" data-id="<?php echo $fetch['AdmissionID']; ?>" data-remarks="<?php echo htmlspecialchars($fetch['Remarks'] ?? ''); ?>">Edit</a> |
                                    <a href="#" onclick="confirmDelete(<?php echo $fetch['AdmissionID']; ?>)" class="text-red-600 hover:underline">Delete</a>
                                </td>
                            </tr>
                        <?php endwhile; ?>
                    </tbody>
                </table>
            </div>

    
            <div id="approvalModal" class="fixed inset-0 bg-gray-600 bg-opacity-50 hidden flex justify-center items-center z-50">
                <div class="bg-white rounded-lg p-6 w-96 shadow-lg">
                    <h3 class="text-lg font-bold text-gray-800 text-center mb-4">Update Status</h3>
                    <div class="space-y-4 text-center">
                        <button class="w-full bg-green-500 text-white py-2 rounded hover:bg-green-600" onclick="updateStatus('Accepted', this)">Approve</button>
                        <button class="w-full bg-yellow-500 text-white py-2 rounded hover:bg-yellow-600" onclick="updateStatus('Cancelled', this)">Cancel</button>
                        <button class="w-full bg-red-500 text-white py-2 rounded hover:bg-red-600" onclick="updateStatus('Rejected', this)">Reject</button>
                        <button class="w-full bg-gray-500 text-white py-2 rounded hover:bg-gray-600 mt-4" onclick="closeModal('approvalModal')">Close</button>
                    </div>
                </div>
            </div>

     
          <div id="viewModal" class="fixed inset-0 bg-gray-600 bg-opacity-50 hidden flex justify-center items-center z-50">
    <div class="bg-white rounded-lg p-6 w-full max-w-5xl shadow-xl max-h-[90vh] overflow-y-auto relative">

 <div class="flex justify-between items-start mb-6">
    <h3 class="text-3xl font-semibold text-gray-800">Student Details</h3>
    <div class="w-36 h-36 border border-gray-300 overflow-hidden rounded shadow-md">
        <iframe id="viewProfileDocument" frameborder="0" class="w-full h-full"></iframe>
        <img id="viewProfileImage" class="w-full h-full object-cover hidden" alt="Profile Picture" />
    </div>
</div>

        <div class="space-y-6">
          
            <div class="border rounded-lg p-4 shadow-sm bg-gray-50">
                <h4 class="text-xl font-bold text-gray-700 mb-4 border-b pb-2">Student Information</h4>
                <div class="grid grid-cols-1 md:grid-cols-2 gap-4">
                    <p><strong>Full Name:</strong> <span id="viewFullName" class="text-gray-600"></span></p>
                    <p><strong>Birth Date:</strong> <span id="viewBirthDate" class="text-gray-600"></span></p>
                    <p><strong>Address:</strong> <span id="viewAddress" class="text-gray-600"></span></p>
                    <p><strong>Contact Number:</strong> <span id="viewContactNumber" class="text-gray-600"></span></p>
                    <p><strong>Email:</strong> <span id="viewEmail" class="text-gray-600"></span></p>
                    <p><strong>Admission Date:</strong> <span id="viewAdmissionDate" class="text-gray-600"></span></p>
                    <p><strong>Remarks:</strong> <span id="viewRemarks" class="text-gray-600"></span></p>
                    <p><strong>Status:</strong> <span id="viewAdmissionStatus" class="text-gray-600"></span></p>
                </div>
            </div>

      
            <div class="border rounded-lg p-4 shadow-sm bg-gray-50">
                <h4 class="text-xl font-bold text-gray-700 mb-4 border-b pb-2">Guardian Information</h4>
                <div class="grid grid-cols-1 md:grid-cols-2 gap-4">
                    <p><strong>Guardian Name:</strong> <span id="viewGuardianName" class="text-gray-600"></span></p>
                    <p><strong>Guardian Address:</strong> <span id="viewGuardianAddress" class="text-gray-600"></span></p>
                    <p><strong>Guardian Phone:</strong> <span id="viewGuardianPhone" class="text-gray-600"></span></p>
                </div>
            </div>


            <div class="border rounded-lg p-4 shadow-sm bg-gray-50">
                <h4 class="text-xl font-bold text-gray-700 mb-4 border-b pb-2">Academic Information</h4>
                <div class="grid grid-cols-1 md:grid-cols-2 gap-4">
                    <p><strong>Previous School:</strong> <span id="viewOldSchool" class="text-gray-600"></span></p>
                    <p><strong>School Address:</strong> <span id="viewSchoolAddress" class="text-gray-600"></span></p>
                    <p><strong>Graduation Date:</strong> <span id="viewGraduationDate" class="text-gray-600"></span></p>
                    <p><strong>Program Enrolled:</strong> <span id="viewProgramEnrolled" class="text-gray-600"></span></p>
                </div>
            </div>

   
            <div class="border rounded-lg p-4 shadow-sm bg-gray-50">
                <h4 class="text-xl font-bold text-gray-700 mb-4 border-b pb-2">Documents</h4>
                <div id="viewDocuments" class="space-y-4"></div>
            </div>
        </div>


        <button class="w-full bg-indigo-600 text-white py-2 rounded hover:bg-indigo-700 mt-6 transition" onclick="closeModal('viewModal')">
            Close
        </button>
    </div>
</div>
<div id="editModal" class="fixed inset-0 bg-gray-600 bg-opacity-50 hidden flex justify-center items-center z-50">
                <div class="bg-white rounded-lg p-6 w-96 shadow-lg">
                    <h3 class="text-lg font-bold text-gray-800 text-center mb-4">Edit Remarks</h3>
                    <div class="space-y-4 text-center">
                        <input type="text" id="editRemarks" class="custom-input w-full p-2 border rounded" placeholder="Enter new remarks">
                        <button class="w-full bg-blue-500 text-white py-2 rounded hover:bg-blue-600" onclick="saveRemarks()">Save</button>
                        <button class="w-full bg-gray-500 text-white py-2 rounded hover:bg-gray-600 mt-2" onclick="closeModal('editModal')">Close</button>
                    </div>
                </div>  
        </div>
    </div>

    <script>
   
        async function handleFetch(url, options) {
            try {
                const response = await fetch(url, options);
                const contentType = response.headers.get('content-type');
                if (!contentType || !contentType.includes('application/json')) {
                    throw new Error('Response is not JSON');
                }
                const data = await response.json();
                return data;
            } catch (error) {
                console.error('Fetch error:', error);
                throw error;
            }
        }


        document.querySelectorAll('.approval-link').forEach(link => {
            link.addEventListener('click', function(e) {
                e.preventDefault();
                const admissionId = this.getAttribute('data-id');
                const status = this.getAttribute('data-status');

                if (status === 'Cancelled') {
                    Swal.fire({
                        icon: 'warning',
                        title: 'Admission Withdrawn',
                        text: 'This admission has already been withdrawn by the student.',
                        confirmButtonText: 'OK',
                        confirmButtonColor: '#3085d6'
                    });
                    return;
                } else if (status === 'Accepted') {
                    Swal.fire({
                        icon: 'warning',
                        title: 'Admission Approved',
                        text: 'This admission has already been approved.',
                        confirmButtonText: 'OK',
                        confirmButtonColor: '#3085d6'
                    });
                    return;
                }

                document.getElementById('approvalModal').classList.remove('hidden');
                window.currentAdmissionId = admissionId;
            });
        });


document.querySelectorAll('.view-link').forEach(link => {
    link.addEventListener('click', async function(e) {
        e.preventDefault();
        const admissionId = this.getAttribute('data-id');

        try {
            const data = await handleFetch('', {
                method: 'POST',
                headers: { 'Content-Type': 'application/json' },
                body: JSON.stringify({ action: 'get_student_details', id: admissionId })
            });

            if (data.success) {
                const studentData = data.data[0] || {};
                const documents = data.data || [];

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


                const profileDoc = documents.find(doc => doc.document_type && doc.document_type.includes('Picture'));
                const iframe = document.getElementById('viewProfileDocument');
                const profileImage = document.getElementById('viewProfileImage');

                if (profileDoc && profileDoc.file_path) {
                    const fileExtension = profileDoc.file_path.split('.').pop().toLowerCase();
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
                    iframe.src = '';
                    iframe.classList.add('hidden');
                    profileImage.classList.add('hidden');
                }

     
                const nonProfileDocs = documents.filter(doc => !(doc.document_type && doc.document_type.includes('Picture')));

                const documentsContainer = document.getElementById('viewDocuments');
                documentsContainer.innerHTML = '';
                if (nonProfileDocs.length > 0) {
                    nonProfileDocs.forEach(doc => {
                        const docContainer = document.createElement('div');
                        docContainer.className = 'document-container';

                        const docType = (doc.document_type || '').toLowerCase();
                        const filePath = doc.file_path || '';
                        const fileExtension = filePath.split('.').pop().toLowerCase();
                        const isImage = ['jpg', 'jpeg', 'png', 'gif'].includes(fileExtension) || docType.includes('image');
                        const isPDF = fileExtension === 'pdf' || docType.includes('pdf');

                        let docElement;
                        if (isImage) {
                            docElement = document.createElement('img');
                            docElement.src = filePath;
                            docElement.alt = doc.document_type || 'Document';
                        } else if (isPDF) {
                            docElement = document.createElement('embed');
                            docElement.src = filePath;
                            docElement.type = 'application/pdf';
                        } else {
                            docElement = document.createElement('p');
                            docElement.textContent = `Unsupported document type: ${doc.document_type || 'Unknown'}`;
                            docElement.className = 'text-red-600';
                        }

                        const label = document.createElement('p');
                        label.className = 'text-sm font-semibold text-gray-700 mb-2';
                        label.textContent = doc.document_type || 'Document';
                        docContainer.appendChild(label);
                        docContainer.appendChild(docElement);
                        documentsContainer.appendChild(docContainer);
                    });
                } else {
                    documentsContainer.innerHTML = '<p class="text-gray-600">No documents available.</p>';
                }

                document.getElementById('viewModal').classList.remove('hidden');
            } else {
                Swal.fire({
                    icon: 'error',
                    title: 'Error',
                    text: data.message || 'Failed to load student details.',
                    confirmButtonText: 'OK',
                    confirmButtonColor: '#3085d6'
                });
            }
        } catch (error) {
            console.error('Error:', error);
            Swal.fire({
                icon: 'error',
                title: 'Error',
                text: 'An error occurred while fetching student details.',
                confirmButtonText: 'OK',
                confirmButtonColor: '#3085d6'
            });
        }
    });
})

 
        document.querySelectorAll('.edit-link').forEach(link => {
            link.addEventListener('click', function(e) {
                e.preventDefault();
                const admissionId = this.getAttribute('data-id');
                const remarks = this.getAttribute('data-remarks');
                window.currentAdmissionId = admissionId;
                document.getElementById('editRemarks').value = remarks;
                document.getElementById('editModal').classList.remove('hidden');
            });
        });

 
        async function saveRemarks() {
            const admissionId = window.currentAdmissionId;
            const newRemarks = document.getElementById('editRemarks').value;

            try {
                const data = await handleFetch('', {
                    method: 'POST',
                    headers: { 'Content-Type': 'application/json' },
                    body: JSON.stringify({ action: 'update_remarks', id: admissionId, remarks: newRemarks })
                });

                if (data.success) {
                    const remarksCell = document.querySelector(`#row-${admissionId} td:nth-child(5)`);
                    if (remarksCell) {
                        remarksCell.textContent = newRemarks;
                    }
                    Swal.fire({
                        icon: 'success',
                        title: 'Success',
                        text: 'Remarks updated successfully',
                        confirmButtonText: 'OK',
                        confirmButtonColor: '#3085d6'
                    });
                    closeModal('editModal');
                } else {
                    Swal.fire({
                        icon: 'error',
                        title: 'Error',
                        text: data.message || 'Failed to update remarks.',
                        confirmButtonText: 'OK',
                        confirmButtonColor: '#3085d6'
                    });
                }
            } catch (error) {
                console.error('Error:', error);
                Swal.fire({
                    icon: 'error',
                    title: 'Error',
                    text: 'An error occurred while updating remarks.',
                    confirmButtonText: 'OK',
                    confirmButtonColor: '#3085d6'
                });
            }
        }


        async function updateStatus(status, button) {
            const admissionId = window.currentAdmissionId;
            try {
                const data = await handleFetch('', {
                    method: 'POST',
                    headers: { 'Content-Type': 'application/json' },
                    body: JSON.stringify({ action: 'update_status', id: admissionId, status: status })
                });

                if (data.success) {
                    const statusSpan = document.getElementById(`status-${admissionId}`);
                    if (statusSpan) {
                        statusSpan.textContent = status;
                        statusSpan.className = 'px-2 py-1 rounded-full text-xs font-medium ' + 
                            (status === 'Accepted' ? 'bg-green-100 text-green-700' :
                             status === 'Rejected' ? 'bg-red-100 text-red-700' :
                             status === 'Pending' ? 'bg-yellow-100 text-yellow-700' :
                             status === 'Cancelled' ? 'bg-gray-100 text-gray-700' :
                             'bg-gray-200 text-gray-800');
                    }
                    await updateDashboardCounts();
                    Swal.fire({
                        icon: 'success',
                        title: 'Success',
                        text: `Status updated to ${status} for Admission ID ${admissionId}`,
                        confirmButtonText: 'OK',
                        confirmButtonColor: '#3085d6'
                    });
                    closeModal('approvalModal');
                } else {
                    Swal.fire({
                        icon: 'error',
                        title: 'Error',
                        text: data.message || 'Failed to update status.',
                        confirmButtonText: 'OK',
                        confirmButtonColor: '#3085d6'
                    });
                }
            } catch (error) {
                console.error('Error:', error);
                Swal.fire({
                    icon: 'error',
                    title: 'Error',
                    text: 'An error occurred while updating the status.',
                    confirmButtonText: 'OK',
                    confirmButtonColor: '#3085d6'
                });
            }
        }

    
        async function updateDashboardCounts() {
            try {
                const data = await handleFetch('', {
                    method: 'POST',
                    headers: { 'Content-Type': 'application/json' },
                    body: JSON.stringify({ action: 'get_counts' })
                });

                document.querySelector('.total-applicants').textContent = data.total || 0;
                document.querySelector('.approved-count').textContent = data.approved || 0;
                document.querySelector('.rejected-count').textContent = data.rejected || 0;
                document.querySelector('.pending-count').textContent = data.pending || 0;
                document.querySelector('.cancelled-count').textContent = data.cancelled || 0;
            } catch (error) {
                console.error('Error updating counts:', error);
            }
        }


        function confirmDelete(admissionId) {
            Swal.fire({
                title: 'Are you sure?',
                text: "You won't be able to revert this!",
                icon: 'warning',
                showCancelButton: true,
                confirmButtonColor: '#3085d6',
                cancelButtonColor: '#d33',
                confirmButtonText: 'Yes, delete it!'
            }).then((result) => {
                if (result.isConfirmed) {
       
                    Swal.fire(
                        'Deleted!',
                        'The admission record has been deleted.',
                        'success'
                    );
                }
            });
        }


        function closeModal(modalId) {
            document.getElementById(modalId).classList.add('hidden');
        }


        ['approvalModal', 'viewModal', 'editModal'].forEach(modalId => {
            document.getElementById(modalId).addEventListener('click', function(e) {
                if (e.target === this) {
                    closeModal(modalId);
                }
            });
        });
    </script>
</body>
</html>

<?php
$conn->close();
?>