<?php
session_start();
include '../db.php';

$conn = mysqli_connect($host, $user, $password, $dbname);

if (!$conn) {
    die("Connection failed: " . mysqli_connect_error());
}


$studentsQuery = "SELECT s.StudentID, a.FullName 
    FROM student s 
    JOIN applicant a ON s.ApplicantID = a.ApplicantID 
    LEFT JOIN agreement ag ON s.StudentID = ag.StudentID
    WHERE s.EnrollmentStatus = 'Enrolled' 
    AND ag.StudentID IS NULL";
$studentsResult = mysqli_query($conn, $studentsQuery);
if (!$studentsResult) {
    die("Error fetching students: " . mysqli_error($conn));
}


$allStudentsQuery = "SELECT s.StudentID, a.FullName 
    FROM student s 
    JOIN applicant a ON s.ApplicantID = a.ApplicantID 
    WHERE s.EnrollmentStatus = 'Enrolled'";
$allStudentsResult = mysqli_query($conn, $allStudentsQuery);
if (!$allStudentsResult) {
    die("Error fetching all students: " . mysqli_error($conn));
}

$agreementsQuery = "SELECT AgreementID, AgreementType, Items, Cost FROM agreementschool";
$agreementsResult = mysqli_query($conn, $agreementsQuery);
if (!$agreementsResult) {
    die("Error fetching agreements: " . mysqli_error($conn));
}

$studentAgreementsQuery = "SELECT 
    ag.AgreementID, 
    ag.StudentID, 
    a.FullName, 
    ag.AgreementType, 
    ag.Items, 
    ag.TotalCost, 
    ag.AgreementDate
    FROM agreement ag
    JOIN student s ON ag.StudentID = s.StudentID 
    JOIN applicant a ON s.ApplicantID = a.ApplicantID";
$studentAgreementsResult = mysqli_query($conn, $studentAgreementsQuery);
if (!$studentAgreementsResult) {
    die("Error fetching student agreements: " . mysqli_error($conn));
}

if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['action']) && $_POST['action'] === 'create_agreement') {
    $studentId = $_POST['student_id'] ?? '';
    $agreementIds = $_POST['agreements'] ?? [];
    $agreementDate = $_POST['agreement_date'] ?? date('Y-m-d');

    if ($studentId && !empty($agreementIds)) {
        mysqli_begin_transaction($conn);
        try {
            $totalCost = 0;
            $totalItems = 0;
            $agreementTypes = [];

            foreach ($agreementIds as $agreementId) {
                $query = "SELECT AgreementType, Items, Cost FROM agreementschool WHERE AgreementID = ?";
                $stmt = mysqli_prepare($conn, $query);
                mysqli_stmt_bind_param($stmt, "i", $agreementId);
                mysqli_stmt_execute($stmt);
                $result = mysqli_stmt_get_result($stmt);
                $agreement = mysqli_fetch_assoc($result);
                mysqli_stmt_close($stmt);

                if ($agreement) {
                    $totalCost += $agreement['Cost'];
                    $totalItems += $agreement['Items'];
                    $agreementTypes[] = $agreement['AgreementType'];
                }
            }

            $agreementTypeStr = implode(", ", $agreementTypes);
            $insertAgreementQuery = "INSERT INTO agreement (StudentID, AgreementType, Items, TotalCost, AgreementDate) VALUES (?, ?, ?, ?, ?)";
            $stmt = mysqli_prepare($conn, $insertAgreementQuery);
            mysqli_stmt_bind_param($stmt, "isids", $studentId, $agreementTypeStr, $totalItems, $totalCost, $agreementDate);
            if (!mysqli_stmt_execute($stmt)) {
                throw new Exception("Failed to insert into agreement: " . mysqli_stmt_error($stmt));
            }
            mysqli_stmt_close($stmt);

            mysqli_commit($conn);
            echo json_encode(['success' => true, 'message' => 'Agreement created successfully']);
        } catch (Exception $e) {
            mysqli_rollback($conn);
            echo json_encode(['success' => false, 'message' => 'Failed to create agreement: ' . $e->getMessage()]);
        }
    } else {
        echo json_encode(['success' => false, 'message' => 'Please select a student and at least one agreement']);
    }
    exit;
}

if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['action']) && $_POST['action'] === 'update_agreement') {
    $agreementId = $_POST['agreement_id'] ?? '';
    $studentId = $_POST['student_id'] ?? '';
    $agreementIds = $_POST['agreements'] ?? [];
    $agreementDate = $_POST['agreement_date'] ?? '';

    if ($agreementId && $studentId && !empty($agreementIds)) {
        mysqli_begin_transaction($conn);
        try {
            $totalCost = 0;
            $totalItems = 0;
            $agreementTypes = [];

            foreach ($agreementIds as $agreementIdSelected) {
                $query = "SELECT AgreementType, Items, Cost FROM agreementschool WHERE AgreementID = ?";
                $stmt = mysqli_prepare($conn, $query);
                mysqli_stmt_bind_param($stmt, "i", $agreementIdSelected);
                mysqli_stmt_execute($stmt);
                $result = mysqli_stmt_get_result($stmt);
                $agreement = mysqli_fetch_assoc($result);
                mysqli_stmt_close($stmt);

                if ($agreement) {
                    $totalCost += $agreement['Cost'];
                    $totalItems += $agreement['Items'];
                    $agreementTypes[] = $agreement['AgreementType'];
                }
            }

            $agreementTypeStr = implode(", ", $agreementTypes);

            $updateAgreementQuery = "UPDATE agreement SET StudentID = ?, AgreementType = ?, Items = ?, TotalCost = ?, AgreementDate = ? WHERE AgreementID = ?";
            $stmt = mysqli_prepare($conn, $updateAgreementQuery);
            mysqli_stmt_bind_param($stmt, "isidsi", $studentId, $agreementTypeStr, $totalItems, $totalCost, $agreementDate, $agreementId);
            if (!mysqli_stmt_execute($stmt)) {
                throw new Exception("Failed to update agreement: " . mysqli_stmt_error($stmt));
            }
            mysqli_stmt_close($stmt);

            mysqli_commit($conn);
            echo json_encode(['success' => true, 'message' => 'Agreement updated successfully']);
        } catch (Exception $e) {
            mysqli_rollback($conn);
            echo json_encode(['success' => false, 'message' => 'Failed to update agreement: ' . $e->getMessage()]);
        }
    } else {
        echo json_encode(['success' => false, 'message' => 'Invalid data provided']);
    }
    exit;
}

if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['action']) && $_POST['action'] === 'delete_agreement') {
    $agreementId = $_POST['agreement_id'] ?? '';

    if ($agreementId) {
        mysqli_begin_transaction($conn);
        try {
            $deleteAgreementQuery = "DELETE FROM agreement WHERE AgreementID = ?";
            $stmt = mysqli_prepare($conn, $deleteAgreementQuery);
            mysqli_stmt_bind_param($stmt, "i", $agreementId);
            if (!mysqli_stmt_execute($stmt)) {
                throw new Exception("Failed to delete from agreement: " . mysqli_stmt_error($stmt));
            }
            mysqli_stmt_close($stmt);

            mysqli_commit($conn);
            echo json_encode(['success' => true, 'message' => 'Agreement deleted successfully']);
        } catch (Exception $e) {
            mysqli_rollback($conn);
            echo json_encode(['success' => false, 'message' => 'Failed to delete agreement: ' . $e->getMessage()]);
        }
    } else {
        echo json_encode(['success' => false, 'message' => 'Invalid agreement ID']);
    }
    exit;
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Manage Student Agreements</title>
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.0/css/all.min.css" crossorigin="anonymous" referrerpolicy="no-referrer" />
    <script src="https://cdn.tailwindcss.com"></script>
    <script src="https://cdn.jsdelivr.net/npm/sweetalert2@11"></script>
    <style>
        .custom-input, .custom-select {
            padding-left: 0.5rem;
            padding-right: 0.5rem;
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
        .custom-input:focus, .custom-select:focus {
            border-color: #4a90e2;
            box-shadow: 0 0 5px rgba(74, 144, 226, 0.3);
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
        .modal {
            transition: opacity 0.3s ease;
        }
        .modal:not(.hidden) {
            opacity: 1;
        }
        .modal.hidden {
            opacity: 0;
            pointer-events: none;
        }
    </style>
</head>
<body class="bg-gray-100">
    <?php include '../sidebar.php'; ?>
    <div class="content">
        <div class="header flex justify-between items-center mb-8">
            <h2 class="text-2xl font-bold text-gray-800">Manage Student Agreements</h2>
            <a href="../logout.php" class="text-indigo-600 hover:text-indigo-800 font-semibold">Logout</a>
        </div>

        <div class="max-w-4xl mx-auto bg-white shadow-md rounded-2xl p-6 mb-10">
            <h2 class="text-2xl font-bold text-center text-indigo-700 mb-6">
                <i class="fas fa-handshake text-indigo-600 mr-2"></i>
                Assign Agreements to Student
            </h2>
            <form id="agreementForm" class="space-y-4">
                <div>
                    <label class="block text-gray-700 font-semibold mb-1">Select Student</label>
                    <p class="text-sm text-gray-500 mb-2">Only students without existing agreements are listed.</p>
                    <select id="studentId" name="student_id" class="custom-select" required>
                        <option value="">-- Select Student --</option>
                        <?php while ($student = mysqli_fetch_assoc($studentsResult)) : ?>
                            <option value="<?php echo $student['StudentID']; ?>">
                                <?php echo htmlspecialchars($student['StudentID'] . ' - ' . $student['FullName']); ?>
                            </option>
                        <?php endwhile; ?>
                    </select>
                </div>
                <div>
                    <label class="block text-gray-700 font-semibold mb-1">Select Agreements</label>
                    <div id="agreementsContainer" class="space-y-2">
                        <?php 
                        mysqli_data_seek($agreementsResult, 0);
                        if (mysqli_num_rows($agreementsResult) > 0) {
                            while ($agreement = mysqli_fetch_assoc($agreementsResult)) : ?>
                                <div class="flex items-center">
                                    <input type="checkbox" 
                                           name="agreements[]" 
                                           value="<?php echo $agreement['AgreementID']; ?>" 
                                           class="mr-2 agreement-checkbox"
                                           data-cost="<?php echo $agreement['Cost']; ?>"
                                           data-items="<?php echo $agreement['Items']; ?>">
                                    <label><?php echo htmlspecialchars($agreement['AgreementType'] . ' (' . $agreement['Items'] . ' items, Cost: ' . $agreement['Cost'] . ')'); ?></label>
                                </div>
                            <?php endwhile;
                        } else {
                            echo "<p class='text-red-500'>No agreements available. Please add agreements to the database.</p>";
                        }
                        ?>
                    </div>
                </div>
                <div>
                    <label class="block text-gray-700 font-semibold mb-1">Agreement Date</label>
                    <input type="date" id="agreementDate" name="agreement_date" class="custom-input" value="<?php echo date('Y-m-d'); ?>" required>
                </div>
                <div class="flex justify-between">
                    <div>
                        <p class="text-gray-700 font-semibold">Total Items: <span id="totalItems">0</span></p>
                        <p class="text-gray-700 font-semibold">Total Cost: <span id="totalCost">0</span></p>
                    </div>
                    <button type="submit" class="bg-blue-600 text-white py-2 px-4 rounded hover:bg-blue-700">Assign Agreements</button>
                </div>
            </form>
        </div>

        <div class="max-w-6xl mx-auto bg-white shadow-md rounded-2xl p-6">
            <h2 class="text-xl font-bold text-gray-800 mb-4">Student Agreements</h2>
            <div class="overflow-x-auto">
                <table class="min-w-full text-sm border border-gray-200 rounded-lg">
                    <thead class="bg-indigo-100">
                        <tr>
                            <th class="p-3 text-left font-semibold text-gray-700">Agreement ID</th>
                            <th class="p-3 text-left font-semibold text-gray-700">Student</th>
                            <th class="p-3 text-left font-semibold text-gray-700">Agreement Type</th>
                            <th class="p-3 text-left font-semibold text-gray-700">Items</th>
                            <th class="p-3 text-left font-semibold text-gray-700">Total Cost</th>
                            <th class="p-3 text-left font-semibold text-gray-700">Agreement Date</th>
                            <th class="p-3 text-left font-semibold text-gray-700">Action</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php while ($agreement = mysqli_fetch_assoc($studentAgreementsResult)) : ?>
                            <tr class="hover:bg-gray-50 transition">
                                <td class="p-3"><?php echo htmlspecialchars($agreement['AgreementID']); ?></td>
                                <td class="p-3"><?php echo htmlspecialchars($agreement['StudentID'] . ' - ' . $agreement['FullName']); ?></td>
                                <td class="p-3"><?php echo htmlspecialchars($agreement['AgreementType']); ?></td>
                                <td class="p-3"><?php echo htmlspecialchars($agreement['Items']); ?></td>
                                <td class="p-3"><?php echo htmlspecialchars($agreement['TotalCost']); ?></td>
                                <td class="p-3"><?php echo htmlspecialchars($agreement['AgreementDate']); ?></td>
                                <td class="p-3">
                                    <a href="#" onclick="showViewModal({
                                        agreementId: '<?php echo $agreement['AgreementID']; ?>',
                                        student: '<?php echo htmlspecialchars($agreement['StudentID'] . ' - ' . $agreement['FullName']); ?>',
                                        agreementType: '<?php echo htmlspecialchars($agreement['AgreementType']); ?>',
                                        items: '<?php echo htmlspecialchars($agreement['Items']); ?>',
                                        totalCost: '<?php echo htmlspecialchars($agreement['TotalCost']); ?>',
                                        agreementDate: '<?php echo htmlspecialchars($agreement['AgreementDate']); ?>'
                                    })" class="text-indigo-600 hover:underline">View</a> |
                                    <a href="#" class="edit-link text-blue-600 hover:underline" 
                                       data-id="<?php echo $agreement['AgreementID']; ?>" 
                                       data-student-id="<?php echo $agreement['StudentID']; ?>"
                                       data-agreement-type="<?php echo htmlspecialchars($agreement['AgreementType']); ?>"
                                       data-agreement-date="<?php echo htmlspecialchars($agreement['AgreementDate']); ?>">Edit</a> |
                                    <a href="#" onclick="deleteAgreement(<?php echo $agreement['AgreementID']; ?>)" class="text-red-600 hover:underline">Delete</a>
                                </td>
                            </tr>
                        <?php endwhile; ?>
                    </tbody>
                </table>
            </div>
        </div>
    </div>

    <div id="viewModal" class="fixed inset-0 bg-black bg-opacity-70 flex items-center justify-center hidden z-50 modal">
        <div class="bg-white rounded-2xl shadow-2xl border border-gray-200 w-full max-w-md p-6">
            <button id="closeViewModal" class="absolute top-3 right-4 text-gray-500 hover:text-red-600 text-2xl font-bold">×</button>
            <h2 class="text-lg font-bold text-indigo-900 text-center mb-4">Agreement Details</h2>
            <div class="space-y-2 text-sm">
                <p><strong>Agreement ID:</strong> <span id="modalAgreementId"></span></p>
                <p><strong>Student:</strong> <span id="modalStudent"></span></p>
                <p><strong>Agreement Type:</strong> <span id="modalAgreementType"></span></p>
                <p><strong>Items:</strong> <span id="modalItems"></span></p>
                <p><strong>Total Cost:</strong> <span id="modalTotalCost"></span></p>
                <p><strong>Agreement Date:</strong> <span id="modalAgreementDate"></span></p>
            </div>
        </div>
    </div>

    <div id="editModal" class="fixed inset-0 bg-black bg-opacity-70 flex items-center justify-center hidden z-50 modal">
        <div class="relative bg-white rounded-2xl shadow-2xl border border-gray-200 w-full max-w-md p-6">
            <button id="closeEditModal" class="absolute top-3 right-4 text-gray-500 hover:text-red-600 text-2xl font-bold">×</button>
            <h2 class="text-lg font-bold text-indigo-900 text-center mb-4">Edit Agreement</h2>
            <form id="editForm" class="space-y-4">
                <div>
                    <label class="block text-gray-700 font-semibold mb-1">Select Student</label>
                    <select id="editStudentId" name="student_id" class="custom-select" required>
                        <option value="">-- Select Student --</option>
                        <?php 
                        mysqli_data_seek($allStudentsResult, 0); 
                        while ($student = mysqli_fetch_assoc($allStudentsResult)) : ?>
                            <option value="<?php echo $student['StudentID']; ?>">
                                <?php echo htmlspecialchars($student['StudentID'] . ' - ' . $student['FullName']); ?>
                            </option>
                        <?php endwhile; ?>
                    </select>
                </div>
                <div>
                    <label class="block text-gray-700 font-semibold mb-1">Select Agreements</label>
                    <div id="editAgreementsContainer" class="space-y-2">
                        <?php 
                        mysqli_data_seek($agreementsResult, 0); 
                        if (mysqli_num_rows($agreementsResult) > 0) {
                            while ($agreement = mysqli_fetch_assoc($agreementsResult)) : ?>
                                <div class="flex items-center">
                                    <input type="checkbox" 
                                           name="agreements[]" 
                                           value="<?php echo $agreement['AgreementID']; ?>" 
                                           class="mr-2 edit-agreement-checkbox"
                                           data-cost="<?php echo $agreement['Cost']; ?>"
                                           data-items="<?php echo $agreement['Items']; ?>">
                                    <label><?php echo htmlspecialchars($agreement['AgreementType'] . ' (' . $agreement['Items'] . ' items, Cost: ' . $agreement['Cost'] . ')'); ?></label>
                                </div>
                            <?php endwhile;
                        } else {
                            echo "<p class='text-red-500'>No agreements available. Please add agreements to the database.</p>";
                        }
                        ?>
                    </div>
                </div>
                <div>
                    <label class="block text-gray-700 font-semibold mb-1">Agreement Date</label>
                    <input type="date" id="editAgreementDate" name="agreement_date" class="custom-input" required>
                </div>
                <div class="flex justify-between">
                    <div>
                        <p class="text-gray-700 font-semibold">Total Items: <span id="editTotalItems">0</span></p>
                        <p class="text-gray-700 font-semibold">Total Cost: <span id="editTotalCost">0</span></p>
                    </div>
                    <button type="submit" class="bg-blue-600 text-white py-2 px-4 rounded hover:bg-blue-700">Save Changes</button>
                </div>
            </form>
        </div>
    </div>

    <script>
        document.querySelectorAll('.agreement-checkbox').forEach(checkbox => {
            checkbox.addEventListener('change', updateTotals);
        });

        function updateTotals() {
            let totalItems = 0;
            let totalCost = 0;
            document.querySelectorAll('.agreement-checkbox:checked').forEach(checkbox => {
                totalItems += parseInt(checkbox.dataset.items) || 0;
                totalCost += parseFloat(checkbox.dataset.cost) || 0;
            });
            document.getElementById('totalItems').textContent = totalItems;
            document.getElementById('totalCost').textContent = totalCost.toFixed(2);
        }

        document.querySelectorAll('.edit-agreement-checkbox').forEach(checkbox => {
            checkbox.addEventListener('change', updateEditTotals);
        });

        function updateEditTotals() {
            let totalItems = 0;
            let totalCost = 0;
            document.querySelectorAll('.edit-agreement-checkbox:checked').forEach(checkbox => {
                totalItems += parseInt(checkbox.dataset.items) || 0;
                totalCost += parseFloat(checkbox.dataset.cost) || 0;
            });
            document.getElementById('editTotalItems').textContent = totalItems;
            document.getElementById('editTotalCost').textContent = totalCost.toFixed(2);
        }

        document.getElementById('agreementForm').addEventListener('submit', async function(e) {
            e.preventDefault();
            const studentId = document.getElementById('studentId').value;
            const agreementDate = document.getElementById('agreementDate').value;
            const agreements = Array.from(document.querySelectorAll('.agreement-checkbox:checked')).map(cb => cb.value);

            const response = await fetch('', {
                method: 'POST',
                headers: { 'Content-Type': 'application/x-www-form-urlencoded' },
                body: `action=create_agreement&student_id=${studentId}&agreement_date=${agreementDate}&${agreements.map((id, index) => `agreements[${index}]=${id}`).join('&')}`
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

        function showViewModal(data) {
            document.getElementById('modalAgreementId').textContent = data.agreementId;
            document.getElementById('modalStudent').textContent = data.student;
            document.getElementById('modalAgreementType').textContent = data.agreementType;
            document.getElementById('modalItems').textContent = data.items;
            document.getElementById('modalTotalCost').textContent = data.totalCost;
            document.getElementById('modalAgreementDate').textContent = data.agreementDate;
            document.getElementById('viewModal').classList.remove('hidden');
        }

        function showEditModal(data) {
            document.getElementById('editStudentId').value = data.studentId;
            document.getElementById('editAgreementDate').value = data.agreementDate;

            document.querySelectorAll('.edit-agreement-checkbox').forEach(checkbox => {
                checkbox.checked = false;
            });

            const agreementTypes = data.agreementType.split(', ').map(type => type.trim());
            document.querySelectorAll('.edit-agreement-checkbox').forEach(checkbox => {
                const label = checkbox.nextElementSibling.textContent.split(' (')[0];
                if (agreementTypes.includes(label)) {
                    checkbox.checked = true;
                }
            });

            updateEditTotals();
            window.currentAgreementId = data.id;
            document.getElementById('editModal').classList.remove('hidden');
        }

        document.getElementById('editForm').addEventListener('submit', async function(e) {
            e.preventDefault();
            const agreementId = window.currentAgreementId;
            const studentId = document.getElementById('editStudentId').value;
            const agreementDate = document.getElementById('editAgreementDate').value;
            const agreements = Array.from(document.querySelectorAll('.edit-agreement-checkbox:checked')).map(cb => cb.value);

            const response = await fetch('', {
                method: 'POST',
                headers: { 'Content-Type': 'application/x-www-form-urlencoded' },
                body: `action=update_agreement&agreement_id=${agreementId}&student_id=${studentId}&agreement_date=${agreementDate}&${agreements.map((id, index) => `agreements[${index}]=${id}`).join('&')}`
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

        async function deleteAgreement(agreementId) {
            if (confirm("Are you sure you want to delete this agreement?")) {
                const response = await fetch('', {
                    method: 'POST',
                    headers: { 'Content-Type': 'application/x-www-form-urlencoded' },
                    body: `action=delete_agreement&agreement_id=${agreementId}`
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
            }
        }

        function closeModal(modalId) {
            document.getElementById(modalId).classList.add('hidden');
        }

        document.addEventListener('DOMContentLoaded', () => {
            const closeViewModalBtn = document.getElementById('closeViewModal');
            const closeEditModalBtn = document.getElementById('closeEditModal');
            const viewModal = document.getElementById('viewModal');
            const editModal = document.getElementById('editModal');

            if (closeViewModalBtn) closeViewModalBtn.addEventListener('click', () => closeModal('viewModal'));
            if (closeEditModalBtn) closeEditModalBtn.addEventListener('click', () => closeModal('editModal'));

            viewModal.addEventListener('click', function(e) {
                if (e.target === viewModal) closeModal('viewModal');
            });
            editModal.addEventListener('click', function(e) {
                if (e.target === editModal) closeModal('editModal');
            });

            document.querySelectorAll('.edit-link').forEach(link => {
                link.addEventListener('click', function(e) {
                    e.preventDefault();
                    const data = {
                        id: this.getAttribute('data-id'),
                        studentId: this.getAttribute('data-student-id'),
                        agreementType: this.getAttribute('data-agreement-type'),
                        agreementDate: this.getAttribute('data-agreement-date')
                    };
                    showEditModal(data);
                });
            });
        });
    </script>

    <?php mysqli_close($conn); ?>
</body>
</html>