<?php
session_start();
include '../db.php';

$conn = mysqli_connect($host, $user, $password, $dbname);

$registrars = [];
$registrar_query = "SELECT RegistrarID, Name FROM registrar";
$result = $conn->query($registrar_query);
if ($result) {
    while ($row = $result->fetch_assoc()) {
        $registrars[] = $row;
    }
    $result->free();
}

if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['submit'])) {
    $conn->begin_transaction();

    try {
        $full_name = trim($_POST['last_name'] . ' ' . $_POST['first_name'] . ' ' . ($_POST['middle_name'] ?? ''));
        $full_name = preg_replace('/\s+/', ' ', $full_name);
        $birth_date = $_POST['birth_date'];
        $phone = $_POST['phone'];
        $email = $_POST['email'];
        $address = $_POST['address'];
        $program = $_POST['program'];
        $guardian_name = $_POST['guardian_name'];
        $guardian_phone = $_POST['guardian_phone'];
        $guardian_address = $_POST['guardian_address'];
        $old_school = $_POST['old_school'];
        $school_address = $_POST['school_address'];
        $graduation_date = $_POST['graduation_date'];
        $remarks = $_POST['remarks'];
        $registrar_id = $_POST['registrar_id']; 

        $phonePattern = '/^\+639[0-9]{8,9}$/';
        if (!preg_match($phonePattern, $phone)) {
            throw new Exception("Phone number must be in the format +639 followed by 8 to 9 digits.");
        }
        if (!preg_match($phonePattern, $guardian_phone)) {
            throw new Exception("Guardian phone number must be in the format +639 followed by 8 to 9 digits.");
        }

        if (empty($registrar_id) || !is_numeric($registrar_id)) {
            throw new Exception("Please select a valid registrar.");
        }

        $stmt = $conn->prepare("INSERT INTO applicant (FullName, BirthDate, Address, ContactNumber, Email) VALUES (?, ?, ?, ?, ?)");
        $stmt->bind_param('sssss', $full_name, $birth_date, $address, $phone, $email);
        $stmt->execute();
        $applicant_id = $conn->insert_id;
        $stmt->close();

        $stmt = $conn->prepare("INSERT INTO admission (ApplicantID, AdmissionStatus, AdmissionDate, Remarks) VALUES (?, 'Pending', NOW(), ?)");
        $stmt->bind_param('is', $applicant_id, $remarks);
        $stmt->execute();
        $stmt->close();

        $stmt = $conn->prepare("INSERT INTO student (ApplicantID, RegistrarID, EnrollmentDate, ProgramEnrolled, EnrollmentStatus) VALUES (?, ?, NOW(), ?, 'Not Enrolled')");
        $stmt->bind_param('iis', $applicant_id, $registrar_id, $program); 
        $stmt->execute();
        $latest_student_id = $conn->insert_id;
        $stmt->close();

        $pass = "#8080";
        $hashed_password = password_hash($pass, PASSWORD_DEFAULT); 
        $stmt = $conn->prepare("INSERT INTO users (student_id, username, Password, role_id ,Name) VALUES (?, ?, ?, 1, ?)");
        $stmt->bind_param('isss', $latest_student_id, $email, $hashed_password, $full_name);
        $stmt->execute();

        $stmt = $conn->prepare("INSERT INTO student_background (ApplicantID, guardian_name, guardian_address, guardian_phone, old_school, school_address, graduation_date) VALUES (?, ?, ?, ?, ?, ?, ?)");
        $stmt->bind_param('issssss', $applicant_id, $guardian_name, $guardian_address, $guardian_phone, $old_school, $school_address, $graduation_date);
        $stmt->execute();
        $stmt->close();

        $document_types = [
            'psa_document' => 'PSA',
            'report_card' => 'REPORT_CARD',
            'good_moral_document' => 'GOOD_MORAL',
            'tor_document' => 'TRANSCRIPT',
            'barangay_clearance_document' => 'BARANGAY_CLEARANCE',
            'pictureID' => 'Picture'
        ];

        $stmt = $conn->prepare("INSERT INTO documents (ApplicantID, document_type, file_path, upload_date, status) VALUES (?, ?, ?, NOW(), 'Pending')");

        foreach ($document_types as $field => $type) {
            if (isset($_FILES[$field]) && $_FILES[$field]['error'] === UPLOAD_ERR_OK) {
                $file = $_FILES[$field];
                $ext = pathinfo($file['name'], PATHINFO_EXTENSION);
                $filename = uniqid() . '.' . $ext;
                $upload_dir = 'Uploads/';
                $file_path = $upload_dir . $filename;

                if (!file_exists($upload_dir)) {
                    mkdir($upload_dir, 0777, true);
                }

                if (!in_array($file['type'], ['image/jpeg', 'image/png', 'application/pdf'])) {
                    throw new Exception("Invalid file type for $type.");
                }

                if ($file['size'] > 5 * 1024 * 1024) {
                    throw new Exception("File too large for $type.");
                }

                if (!move_uploaded_file($file['tmp_name'], $file_path)) {
                    throw new Exception("Failed to upload $type.");
                }

                $stmt->bind_param('iss', $applicant_id, $type, $file_path);
                $stmt->execute();
            }
        }
        $stmt->close();
        $conn->commit();

        echo <<<HTML
<!DOCTYPE html>
<html>
<head>
    <title>Success</title>
    <script src="https://cdn.jsdelivr.net/npm/sweetalert2@11"></script>
</head>
<body>
    <script>
        Swal.fire({
            icon: 'success',
            title: 'Application Submitted!',
            text: 'Your application was submitted successfully.'
        }).then(() => {
            window.location.href = 'AdmissionForm.php';
        });
    </script>
</body>
</html>
HTML;
    } catch (Exception $e) {
        $conn->rollback();
        $message = addslashes($e->getMessage());

        echo <<<HTML
<!DOCTYPE html>
<html>
<head>
    <title>Error</title>
    <script src="https://cdn.jsdelivr.net/npm/sweetalert2@11"></script>
</head>
<body>
    <script>
        Swal.fire({
            icon: 'error',
            title: 'Submission Failed',
            text: '{$message}'
        });
    </script>
</body>
</html>
HTML;
    }
}
$conn->close();
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8" />
    <meta name="viewport" content="width=device-width, initial-scale=1.0" />
    <title>Admission Form</title>
    <script src="https://cdn.tailwindcss.com"></script>
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.0/css/all.min.css" />
    <style>
        label {
            font-size: 1rem;
            font-weight: 600;
            margin-bottom: 6px;
            display: block;
            color: #333;
        }

        .custom-input, .custom-select {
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

        .custom-input:focus, .custom-select:focus {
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

        .hidden {
            display: none;
        }

        .image-preview img {
            max-width: 100%;
            max-height: 300px;
            object-fit: contain;
            border: 1px solid #ccc;
            border-radius: 8px;
        }
    </style>
</head>
<body>
    <?php include '../sidebar.php'; ?>
    <div class="content">
        <div class="header flex justify-between items-center mb-8">
            <h2 class="text-2xl font-bold text-gray-800">Admin Dashboard</h2>
            <a href="../logout.php" class="text-indigo-600 hover:text-indigo-800 font-semibold">Logout</a>
        </div>
        <div class="bg-gray-100 min-h-screen flex items-center justify-center px-4">
            <div class="w-full max-w-2xl bg-white shadow-md rounded-2xl p-8">
                <form method="post" enctype="multipart/form-data" class="space-y-6">
                    <div id="registrarSection">
                        <h2 class="text-2xl font-bold mb-6 text-center text-indigo-700">
                            <i class="fas fa-user-tie text-indigo-600 mr-2"></i>
                            Select Registrar
                        </h2>

                        <div>
                            <label for="registrar_id"><i class="fas fa-user"></i> Registrar Name</label>
                            <div class="input-wrapper">
                                <select name="registrar_id" id="registrar_id" class="custom-select" required>
                                    <option value="" disabled selected>Select a registrar</option>
                                    <?php foreach ($registrars as $registrar): ?>
                                        <option value="<?php echo htmlspecialchars($registrar['RegistrarID']); ?>">
                                            <?php echo htmlspecialchars($registrar['Name']); ?>
                                        </option>
                                    <?php endforeach; ?>
                                </select>
                            </div>
                        </div>

                        <div class="text-center mt-6 flex justify-center gap-4">
                            <button type="button" onclick="showAdmission()" class="bg-indigo-600 text-white px-6 py-2 rounded-lg hover:bg-indigo-700 font-semibold transition">
                                <i class="fas fa-paper-plane mr-2"></i>Next
                            </button>
                        </div>
                    </div>

                    <div id="admissionSection" class="hidden">
                        <h2 class="text-2xl font-bold mb-6 text-center text-indigo-700">
                            <i class="fas fa-user-graduate text-indigo-600 mr-2"></i>
                            Student Admission
                        </h2>

                        <div class="grid grid-cols-1 md:grid-cols-3 gap-4">
                            <div>
                                <label for="last_name"><i class="fas fa-user"></i> Last Name</label>
                                <div class="input-wrapper">
                                    <input type="text" name="last_name" id="last_name" class="custom-input only-letters" required />
                                </div>
                            </div>
                            <div>
                                <label for="first_name"><i class="fas fa-user"></i> First Name</label>
                                <div class="input-wrapper">
                                    <input type="text" name="first_name" id="first_name" class="custom-input only-letters" required />
                                </div>
                            </div>
                            <div>
                                <label for="middle_name"><i class="fas fa-user"></i> Middle Name</label>
                                <div class="input-wrapper">
                                    <input type="text" name="middle_name" id="middle_name" class="custom-input only-letters" />
                                </div>
                            </div>
                        </div>

                        <div>
                            <label for="birth_date"><i class="fas fa-calendar-alt"></i> Birth Date</label>
                            <div class="input-wrapper">
                                <input type="date" name="birth_date" id="birth_date" class="custom-input" required />
                            </div>
                            <p id="birthdate-error" class="text-red-600 text-sm mt-1 hidden">You must be at least 5 years old.</p>
                        </div>

                        <div>
                            <label class="mb-2 block text-gray-700 font-bold text-center">CONTACT INFORMATION</label>
                            <div class="grid grid-cols-1 md:grid-cols-2 gap-4">
                                <div>
                                    <label for="phone"><i class="fas fa-phone"></i> Phone Number</label>
                                    <div class="input-wrapper">
                                        <input type="text" name="phone" id="phone" class="custom-input" required oninput="validatePhone(this)" maxlength="12" value="+639" />
                                    </div>
                                    <p id="phone-error" class="text-red-600 text-sm mt-1 hidden">Phone number must be in the format +639 followed by 8 to 9 digits.</p>
                                </div>
                                <div>
                                    <label for="email"><i class="fas fa-envelope"></i> Email</label>
                                    <div class="input-wrapper">
                                        <input type="email" name="email" id="email" class="custom-input" required />
                                    </div>
                                </div>
                            </div>
                            <div>
                                <label for="address"><i class="fas fa-house"></i> Address</label>
                                <div class="input-wrapper">
                                    <input type="text" name="address" id="address" class="custom-input" required />
                                </div>
                            </div>
                        </div>

                        <div>
                            <label for="program"><i class="fas fa-graduation-cap"></i> Choose Program</label>
                            <div class="input-wrapper">
                                <select name="program" id="program" class="custom-select" required>
                                    <option value="" disabled selected>Select a program</option>
                                    <option value="BSCS">BS Computer Science</option>
                                    <option value="BSCOMENG">BS Computer Engineering</option>
                                    <option value="BSBA">BS Business Administration</option>
                                    <option value="BSN">BS Nursing</option>
                                    <option value="BSED">BS Education</option>
                                </select>
                            </div>
                        </div>

                        <div class="text-center mt-6 flex justify-center gap-4">
                            <button type="button" onclick="showRegistrar()" class="bg-gray-500 text-white px-6 py-2 rounded-lg hover:bg-gray-600 font-semibold transition">
                                <i class="fas fa-arrow-left mr-2"></i>Back
                            </button>
                            <button type="button" onclick="showBackground()" class="bg-indigo-600 text-white px-6 py-2 rounded-lg hover:bg-indigo-700 font-semibold transition">
                                <i class="fas fa-paper-plane mr-2"></i>Next
                            </button>
                        </div>
                    </div>

                    <div id="backgroundSection" class="hidden">
                        <h2 class="text-2xl font-bold mb-6 text-center text-indigo-700">
                            <i class="fas fa-user-graduate text-indigo-600 mr-2"></i>
                            Student Background
                        </h2>

                        <div>
                            <label for="guardian_name"><i class="fas fa-user"></i> Guardian Name</label>
                            <div class="input-wrapper">
                                <input type="text" name="guardian_name" id="guardian_name" class="custom-input only-letters" required />
                            </div>
                        </div>
                        <div>
                            <label for="guardian_address"><i class="fas fa-house"></i> Guardian Address</label>
                            <div class="input-wrapper">
                                <input type="text" name="guardian_address" id="guardian_address" class="custom-input" required />
                            </div>
                        </div>
                        <div>
                            <label for="guardian_phone"><i class="fas fa-phone"></i> Guardian Phone Number</label>
                            <div class="input-wrapper">
                                <input type="text" name="guardian_phone" id="guardian_phone" class="custom-input" required oninput="validatePhone(this)" maxlength="12" value="+639" />
                            </div>
                            <p id="guardian-phone-error" class="text-red-600 text-sm mt-1 hidden">Guardian phone number must be in the format +639 followed by 8 to 9 digits.</p>
                        </div>

                        <div>
                            <label for="old_school"><i class="fas fa-school"></i> Previous School</label>
                            <div class="input-wrapper">
                                <input type="text" name="old_school" id="old_school" class="custom-input" required />
                            </div>
                        </div>

                        <div class="grid grid-cols-1 md:grid-cols-2 gap-4">
                            <div>
                                <label for="school_address"><i class="fas fa-map-marker-alt"></i> School Address</label>
                            <div class="input-wrapper">
                                <input type="text" name="school_address" id="school_address" class="custom-input" required />
                            </div>
                        </div>
                        <div>
                            <label for="graduation_date"><i class="fas fa-calendar-alt"></i> Graduation Date</label>
                            <div class="input-wrapper">
                                <input type="date" name="graduation_date" id="graduation_date" class="custom-input" required />
                            </div>
                        </div>
                    </div>

                    <div class="text-center mt-6 flex justify-center gap-4">
                        <button type="button" onclick="showAdmission()" class="bg-gray-500 text-white px-6 py-2 rounded-lg hover:bg-gray-600 font-semibold transition">
                            <i class="fas fa-arrow-left mr-2"></i>Back
                        </button>
                        <button type="button" onclick="showPicture()" class="bg-indigo-600 text-white px-6 py-2 rounded-lg hover:bg-indigo-700 font-semibold transition">
                            <i class="fas fa-paper-plane mr-2"></i>Next
                        </button>
                    </div>
                </div>

                <div id="pictureID" class="hidden">
                    <h2 class="text-2xl font-bold mb-6 text-center text-indigo-700">
                        <i class="fas fa-file-upload text-indigo-600 mr-2"></i>
                        Upload Documents
                    </h2>

                    <div>
                        <label for="pictureID">Upload Formal 2x2 Picture</label>
                        <p class="text-sm text-gray-600 mt-2">
                            Ensure the document is clear, not blurry, and shows the full page. <br>
                            Requirements:
                            <ul class="list-disc list-inside">
                                <li>Formats: PDF, JPG, or PNG</li>
                                <li>Minimum resolution: 300 DPI</li>
                                <li>Minimum dimensions: 600x800 pixels (for images)</li>
                                <li>Maximum file size: 5MB</li>
                                <li>Entire document must be visible, no cut-off edges</li>
                            </ul>
                            <div class="bg-white rounded-lg p-6 max-w-3xl w-full">
                                <h3 class="text-lg font-bold mb-4">Example 2x2 Picture</h3>
                                <img src="https://i.pinimg.com/736x/1d/f9/d4/1df9d49191b554fd08b35bc0164dae98.jpg" alt="Sample 2x2 Picture" class="max-w-full h-auto" />
                            </div>
                            <p class="text-sm text-gray-600">Preview:</p>
                            <div class="image-preview hidden">
                                <img id="picPreviewImage" src="" alt="Uploaded Formal 2x2 Picture Preview" />
                            </div>
                        </p>
                        <div class="input-wrapper">
                            <i class="fas fa-file-upload"></i>
                            <input type="file" name="pictureID" id="pictureID" class="custom-input" accept=".pdf,.jpg,.png" required />
                        </div>
                    </div>

                    <div class="text-center mt-6 flex justify-center gap-4">
                        <button type="button" onclick="showBackground()" class="bg-gray-500 text-white px-6 py-2 rounded-lg hover:bg-gray-600 font-semibold transition">
                            <i class="fas fa-arrow-left mr-2"></i>Back
                        </button>
                        <button type="button" onclick="showPsa()" class="bg-indigo-600 text-white px-6 py-2 rounded-lg hover:bg-indigo-700 font-semibold transition">
                            <i class="fas fa-paper-plane mr-2"></i>Next
                        </button>
                    </div>
                </div>

                <div id="psaSection" class="hidden">
                    <h2 class="text-2xl font-bold mb-6 text-center text-indigo-700">
                        <i class="fas fa-file-upload text-indigo-600 mr-2"></i>
                        Upload Documents
                    </h2>

                    <div>
                        <label for="psa_document">Upload PSA Birth Certificate</label>
                        <p class="text-sm text-gray-600 mt-2">
                            Ensure the document is clear, not blurry, and shows the full page. <br>
                            Requirements:
                            <ul class="list-disc list-inside">
                                <li>Formats: PDF, JPG, or PNG</li>
                                <li>Minimum resolution: 300 DPI</li>
                                <li>Minimum dimensions: 600x800 pixels (for images)</li>
                                <li>Maximum file size: 5MB</li>
                                <li>Entire document must be visible, no cut-off edges</li>
                            </ul>
                            <div class="bg-white rounded-lg p-6 max-w-3xl w-full">
                                <h3 class="text-lg font-bold mb-4">Example PSA Birth Certificate</h3>
                                <img src="https://philippineembassy-dc.org/wp-content/uploads/2025/02/SAMPLE-PSA-1024x576.png" alt="Sample PSA Birth Certificate" class="max-w-full h-auto" />
                            </div>
                            <p class="text-sm text-gray-600">Preview:</p>
                            <div class="image-preview hidden">
                                <img id="psaPreviewImage" src="" alt="Uploaded PSA Document Preview" />
                            </div>
                        </p>
                        <div class="input-wrapper">
                            <i class="fas fa-file-upload"></i>
                            <input type="file" name="psa_document" id="psa_document" class="custom-input" accept=".pdf,.jpg,.png" required />
                        </div>
                    </div>

                    <div class="text-center mt-6 flex justify-center gap-4">
                        <button type="button" onclick="showPicture()" class="bg-gray-500 text-white px-6 py-2 rounded-lg hover:bg-gray-600 font-semibold transition">
                            <i class="fas fa-arrow-left mr-2"></i>Back
                        </button>
                        <button type="button" onclick="showReportCard()" class="bg-indigo-600 text-white px-6 py-2 rounded-lg hover:bg-indigo-700 font-semibold transition">
                            <i class="fas fa-paper-plane mr-2"></i>Next
                        </button>
                    </div>
                </div>

                <div id="reportCardSection" class="hidden">
                    <h2 class="text-2xl font-bold mb-6 text-center text-indigo-700">
                        <i class="fas fa-file-upload text-indigo-600 mr-2"></i>
                        Upload Documents
                    </h2>

                    <div>
                        <label for="report_card">Upload Report Card</label>
                        <p class="text-sm text-gray-600 mt-2">
                            Ensure the document is clear, not blurry, and shows the full page. <br>
                            Requirements:
                            <ul class="list-disc list-inside">
                                <li>Formats: PDF, JPG, or PNG</li>
                                <li>Minimum resolution: 300 DPI</li>
                                <li>Minimum dimensions: 600x800 pixels (for images)</li>
                                <li>Maximum file size: 5MB</li>
                                <li>Entire document must be visible, no cut-off edges</li>
                            </ul>
                            <div class="bg-white rounded-lg p-6 max-w-3xl w-full">
                                <h3 class="text-lg font-bold mb-4">Example Report Card</h3>
                                <img src="https://images.twinkl.co.uk/tw1n/image/private/t_630_eco/image_repo/dc/19/ph-esp-1686854072-philippine-report-card-sample_ver_1.jpg" alt="Sample Report Card" class="max-w-full h-auto" />
                            </div>
                            <p class="text-sm text-gray-600">Preview:</p>
                            <div class="image-preview hidden">
                                <img id="reportCardPreviewImage" src="" alt="Uploaded Report Card Preview" />
                            </div>
                        </p>
                        <div class="input-wrapper">
                            <i class="fas fa-file-upload"></i>
                            <input type="file" name="report_card" id="report_card" class="custom-input" accept=".pdf,.jpg,.png" required />
                        </div>
                    </div>

                    <div class="text-center mt-6 flex justify-center gap-4">
                        <button type="button" onclick="showPsa()" class="bg-gray-500 text-white px-6 py-2 rounded-lg hover:bg-gray-600 font-semibold transition">
                            <i class="fas fa-arrow-left mr-2"></i>Back
                        </button>
                        <button type="button" onclick="showTor()" class="bg-indigo-600 text-white px-6 py-2 rounded-lg hover:bg-indigo-700 font-semibold transition">
                            <i class="fas fa-paper-plane mr-2"></i>Next
                        </button>
                    </div>
                </div>

                <div id="torSection" class="hidden">
                    <h2 class="text-2xl font-bold mb-6 text-center text-indigo-700">
                        <i class="fas fa-file-upload text-indigo-600 mr-2"></i>
                        Upload Documents
                    </h2>

                    <div>
                        <label for="tor_document">Upload Transcript of Records</label>
                        <p class="text-sm text-gray-600 mt-2">
                            Ensure the document is clear, not blurry, and shows the full page. <br>
                            Requirements:
                            <ul class="list-disc list-inside">
                                <li>Formats: PDF, JPG, or PNG</li>
                                <li>Minimum resolution: 300 DPI</li>
                                <li>Minimum dimensions: 600x800 pixels (for images)</li>
                                <li>Maximum file size: 5MB</li>
                                <li>Entire document must be visible, no cut-off edges</li>
                            </ul>
                            <div class="bg-white rounded-lg p-6 max-w-3xl w-full">
                                <h3 class="text-lg font-bold mb-4">Example Transcript of Records</h3>
                                <img src="https://www.coursehero.com/thumb/21/bd/21bd8a6943b900df3147e3d07d417f85a04823e2_180.jpg" alt="Sample Transcript of Records" class="max-w-full h-auto" />
                            </div>
                            <p class="text-sm text-gray-600">Preview:</p>
                            <div class="image-preview hidden">
                                <img id="torPreviewImage" src="" alt="Uploaded Transcript of Records Preview" />
                            </div>
                        </p>
                        <div class="input-wrapper">
                            <i class="fas fa-file-upload"></i>
                            <input type="file" name="tor_document" id="tor_document" class="custom-input" accept=".pdf,.jpg,.png" required />
                        </div>
                    </div>

                    <div class="text-center mt-6 flex justify-center gap-4">
                        <button type="button" onclick="showReportCard()" class="bg-gray-500 text-white px-6 py-2 rounded-lg hover:bg-gray-600 font-semibold transition">
                            <i class="fas fa-arrow-left mr-2"></i>Back
                        </button>
                        <button type="button" onclick="showGoodMoral()" class="bg-indigo-600 text-white px-6 py-2 rounded-lg hover:bg-indigo-700 font-semibold transition">
                            <i class="fas fa-paper-plane mr-2"></i>Next
                        </button>
                    </div>
                </div>

                <div id="goodMoralSection" class="hidden">
                    <h2 class="text-2xl font-bold mb-6 text-center text-indigo-700">
                        <i class="fas fa-file-upload text-indigo-600 mr-2"></i>
                        Upload Documents
                    </h2>

                    <div>
                        <label for="good_moral_document">Upload Certificate of Good Moral Character</label>
                        <p class="text-sm text-gray-600 mt-2">
                            Ensure the document is clear, not blurry, and shows the full page. <br>
                            Requirements:
                            <ul class="list-disc list-inside">
                                <li>Formats: PDF, JPG, or PNG</li>
                                <li>Minimum resolution: 300 DPI</li>
                                <li>Minimum dimensions: 600x800 pixels (for images)</li>
                                <li>Maximum file size: 5MB</li>
                                <li>Entire document must be visible, no cut-off edges</li>
                            </ul>
                            <div class="bg-white rounded-lg p-6 max-w-3xl w-full">
                                <h3 class="text-lg font-bold mb-4">Example Certificate of Good Moral Character</h3>
                                <img src="https://cdn.slidesharecdn.com/ss_thumbnails/goodmoralgradevi-2016-2017-220529090335-8501ea7f-thumbnail.jpg?width=640&height=640&fit=bounds" alt="Sample Certificate of Good Moral Character" class="max-w-full h-auto" />
                            </div>
                            <p class="text-sm text-gray-600">Preview:</p>
                            <div class="image-preview hidden">
                                <img id="goodMoralPreviewImage" src="" alt="Uploaded Certificate of Good Moral Character Preview" />
                            </div>
                        </p>
                        <div class="input-wrapper">
                            <i class="fas fa-file-upload"></i>
                            <input type="file" name="good_moral_document" id="good_moral_document" class="custom-input" accept=".pdf,.jpg,.png" required />
                        </div>
                    </div>

                    <div class="text-center mt-6 flex justify-center gap-4">
                        <button type="button" onclick="showTor()" class="bg-gray-500 text-white px-6 py-2 rounded-lg hover:bg-gray-600 font-semibold transition">
                            <i class="fas fa-arrow-left mr-2"></i>Back
                        </button>
                        <button type="button" onclick="showBarangayClearance()" class="bg-indigo-600 text-white px-6 py-2 rounded-lg hover:bg-indigo-700 font-semibold transition">
                            <i class="fas fa-paper-plane mr-2"></i>Next
                        </button>
                    </div>
                </div>

                <div id="barangayClearanceSection" class="hidden">
                    <h2 class="text-2xl font-bold mb-6 text-center text-indigo-700">
                        <i class="fas fa-file-upload text-indigo-600 mr-2"></i>
                        Upload Documents
                    </h2>

                    <div>
                        <label for="barangay_clearance_document">Upload Barangay Clearance</label>
                        <p class="text-sm text-gray-600 mt-2">
                            Ensure the document is clear, not blurry, and shows the full page. <br>
                            Requirements:
                            <ul class="list-disc list-inside">
                                <li>Formats: PDF, JPG, or PNG</li>
                                <li>Minimum resolution: 300 DPI</li>
                                <li>Minimum dimensions: 600x800 pixels (for images)</li>
                                <li>Maximum file size: 5MB</li>
                                <li>Entire document must be visible, no cut-off edges</li>
                            </ul>
                            <div class="bg-white rounded-lg p-6 max-w-3xl w-full">
                                <h3 class="text-lg font-bold mb-4">Example Barangay Clearance</h3>
                                <img src="https://policeclearanceph.ph/wp-content/uploads/2024/06/barangay-clearance-certificate.webp" alt="Sample Barangay Clearance" class="max-w-full h-auto" />
                            </div>
                            <p class="text-sm text-gray-600">Preview:</p>
                            <div class="image-preview hidden">
                                <img id="barangayClearancePreviewImage" src="" alt="Uploaded Barangay Clearance Preview" />
                            </div>
                        </p>
                        <div class="input-wrapper">
                            <i class="fas fa-file-upload"></i>
                            <input type="file" name="barangay_clearance_document" id="barangay_clearance_document" class="custom-input" accept=".pdf,.jpg,.png" required />
                        </div>
                    </div>

                    <div class="mt-4">
                        <label for="remarks"><i class="fas fa-comment-dots"></i> Remarks</label>
                        <div class="input-wrapper">
                            <input type="text" name="remarks" id="remarks" class="custom-input" required />
                        </div>
                    </div>

                    <div class="text-center mt-6 flex justify-center gap-4">
                        <button type="button" onclick="showGoodMoral()" class="bg-gray-500 text-white px-6 py-2 rounded-lg hover:bg-gray-600 font-semibold transition">
                            <i class="fas fa-arrow-left mr-2"></i>Back
                        </button>
                        <button type="submit" name="submit" class="bg-indigo-600 text-white px-6 py-2 rounded-lg hover:bg-indigo-700 font-semibold transition">
                            <i class="fas fa-check mr-2"></i>Submit
                        </button>
                    </div>
                </div>
            </form>
        </div>
    </div>
</div>
<script src="https://cdn.jsdelivr.net/npm/sweetalert2@11"></script>
<script>
    function showRegistrar() {
        document.getElementById('registrarSection').classList.remove('hidden');
        document.getElementById('admissionSection').classList.add('hidden');
        document.getElementById('backgroundSection').classList.add('hidden');
        document.getElementById('psaSection').classList.add('hidden');
        document.getElementById('reportCardSection').classList.add('hidden');
        document.getElementById('torSection').classList.add('hidden');
        document.getElementById('goodMoralSection').classList.add('hidden');
        document.getElementById('barangayClearanceSection').classList.add('hidden');
        document.getElementById('pictureID').classList.add('hidden');
    }

    function showAdmission() {
        if (validateSection('registrarSection')) {
            document.getElementById('registrarSection').classList.add('hidden');
            document.getElementById('admissionSection').classList.remove('hidden');
            document.getElementById('backgroundSection').classList.add('hidden');
            document.getElementById('psaSection').classList.add('hidden');
            document.getElementById('reportCardSection').classList.add('hidden');
            document.getElementById('torSection').classList.add('hidden');
            document.getElementById('goodMoralSection').classList.add('hidden');
            document.getElementById('barangayClearanceSection').classList.add('hidden');
            document.getElementById('pictureID').classList.add('hidden');
        }
    }

    function showBackground() {
        if (validateSection('admissionSection')) {
            document.getElementById('registrarSection').classList.add('hidden');
            document.getElementById('admissionSection').classList.add('hidden');
            document.getElementById('backgroundSection').classList.remove('hidden');
            document.getElementById('psaSection').classList.add('hidden');
            document.getElementById('reportCardSection').classList.add('hidden');
            document.getElementById('torSection').classList.add('hidden');
            document.getElementById('goodMoralSection').classList.add('hidden');
            document.getElementById('barangayClearanceSection').classList.add('hidden');
            document.getElementById('pictureID').classList.add('hidden');
            clearPreview('pictureID', 'picPreviewImage');
        }
    }

    function showPicture() {
        if (validateSection('backgroundSection')) {
            document.getElementById('registrarSection').classList.add('hidden');
            document.getElementById('admissionSection').classList.add('hidden');
            document.getElementById('backgroundSection').classList.add('hidden');
            document.getElementById('psaSection').classList.add('hidden');
            document.getElementById('reportCardSection').classList.add('hidden');
            document.getElementById('torSection').classList.add('hidden');
            document.getElementById('goodMoralSection').classList.add('hidden');
            document.getElementById('barangayClearanceSection').classList.add('hidden');
            document.getElementById('pictureID').classList.remove('hidden');
        }
    }

    function showPsa() {
        if (validateSection('pictureID')) {
            document.getElementById('registrarSection').classList.add('hidden');
            document.getElementById('admissionSection').classList.add('hidden');
            document.getElementById('backgroundSection').classList.add('hidden');
            document.getElementById('psaSection').classList.remove('hidden');
            document.getElementById('reportCardSection').classList.add('hidden');
            document.getElementById('torSection').classList.add('hidden');
            document.getElementById('goodMoralSection').classList.add('hidden');
            document.getElementById('barangayClearanceSection').classList.add('hidden');
            document.getElementById('pictureID').classList.add('hidden');
        }
    }

    function showReportCard() {
        if (validateSection('psaSection')) {
            document.getElementById('registrarSection').classList.add('hidden');
            document.getElementById('admissionSection').classList.add('hidden');
            document.getElementById('backgroundSection').classList.add('hidden');
            document.getElementById('psaSection').classList.add('hidden');
            document.getElementById('reportCardSection').classList.remove('hidden');
            document.getElementById('torSection').classList.add('hidden');
            document.getElementById('goodMoralSection').classList.add('hidden');
            document.getElementById('barangayClearanceSection').classList.add('hidden');
            document.getElementById('pictureID').classList.add('hidden');
        }
    }

    function showTor() {
        if (validateSection('reportCardSection')) {
            document.getElementById('registrarSection').classList.add('hidden');
            document.getElementById('admissionSection').classList.add('hidden');
            document.getElementById('backgroundSection').classList.add('hidden');
            document.getElementById('psaSection').classList.add('hidden');
            document.getElementById('reportCardSection').classList.add('hidden');
            document.getElementById('torSection').classList.remove('hidden');
            document.getElementById('goodMoralSection').classList.add('hidden');
            document.getElementById('barangayClearanceSection').classList.add('hidden');
            document.getElementById('pictureID').classList.add('hidden');
        }
    }

    function showGoodMoral() {
        if (validateSection('torSection')) {
            document.getElementById('registrarSection').classList.add('hidden');
            document.getElementById('admissionSection').classList.add('hidden');
            document.getElementById('backgroundSection').classList.add('hidden');
            document.getElementById('psaSection').classList.add('hidden');
            document.getElementById('reportCardSection').classList.add('hidden');
            document.getElementById('torSection').classList.add('hidden');
            document.getElementById('goodMoralSection').classList.remove('hidden');
            document.getElementById('barangayClearanceSection').classList.add('hidden');
            document.getElementById('pictureID').classList.add('hidden');
        }
    }

    function showBarangayClearance() {
        if (validateSection('goodMoralSection')) {
            document.getElementById('registrarSection').classList.add('hidden');
            document.getElementById('admissionSection').classList.add('hidden');
            document.getElementById('backgroundSection').classList.add('hidden');
            document.getElementById('psaSection').classList.add('hidden');
            document.getElementById('reportCardSection').classList.add('hidden');
            document.getElementById('torSection').classList.add('hidden');
            document.getElementById('goodMoralSection').classList.add('hidden');
            document.getElementById('barangayClearanceSection').classList.remove('hidden');
            document.getElementById('pictureID').classList.add('hidden');
        }
    }

    const documentInputs = [
        { inputId: 'psa_document', previewId: 'psaPreviewImage', sectionId: 'psaSection' },
        { inputId: 'pictureID', previewId: 'picPreviewImage', sectionId: 'pictureID' },
        { inputId: 'report_card', previewId: 'reportCardPreviewImage', sectionId: 'reportCardSection' },
        { inputId: 'tor_document', previewId: 'torPreviewImage', sectionId: 'torSection' },
        { inputId: 'good_moral_document', previewId: 'goodMoralPreviewImage', sectionId: 'goodMoralSection' },
        { inputId: 'barangay_clearance_document', previewId: 'barangayClearancePreviewImage', sectionId: 'barangayClearanceSection' }
    ];

    documentInputs.forEach(({ inputId, previewId, sectionId }) => {
        const input = document.getElementById(inputId);
        const previewImage = document.getElementById(previewId);
        const previewContainer = previewImage.parentElement;

        input.addEventListener('change', function () {
            const file = this.files[0];
            if (file) {
                const validTypes = ['image/jpeg', 'image/png', 'application/pdf'];
                if (!validTypes.includes(file.type)) {
                    Swal.fire({
                        icon: 'error',
                        title: 'Invalid File Type',
                        text: 'Please upload a PDF, JPG, or PNG file.'
                    });
                    this.value = '';
                    previewContainer.classList.add('hidden');
                    return;
                }

                const maxSize = 5 * 1024 * 1024;
                if (file.size > maxSize) {
                    Swal.fire({
                        icon: 'error',
                        title: 'File Too Large',
                        text: 'File size must be less than 5MB.'
                    });
                    this.value = '';
                    previewContainer.classList.add('hidden');
                    return;
                }

                if (file.type !== 'application/pdf') {
                    const img = new Image();
                    img.onload = function () {
                        if (this.width < 100 || this.height < 100) {
                            Swal.fire({
                                icon: 'error',
                                title: 'Low Resolution',
                                text: 'Image dimensions must be at least 600x800 pixels.'
                            });
                            input.value = '';
                            previewContainer.classList.add('hidden');
                        } else {
                            previewImage.src = URL.createObjectURL(file);
                            previewContainer.classList.remove('hidden');
                        }
                    };
                    img.src = URL.createObjectURL(file);
                } else {
                    previewImage.src = '';
                    previewContainer.classList.add('hidden');
                    Swal.fire({
                        icon: 'info',
                        title: 'PDF Selected',
                        text: 'No preview available. Please ensure the document is clear and complete.'
                    });
                }
            }
        });
    });

    function clearPreview(inputId, previewId) {
        const input = document.getElementById(inputId);
        const previewImage = document.getElementById(previewId);
        const previewContainer = previewImage.parentElement;
        input.value = '';
        previewContainer.classList.add('hidden');
        previewImage.src = '';
    }

    function validatePhone(input) {
        const prefix = '+639';
        let value = input.value.replace(/[^0-9+]/g, '');
        
        if (!value.startsWith(prefix)) {
            value = prefix + value.replace(prefix, '').replace(/[^0-9]/g, '');
        }

        const digitsAfterPrefix = value.replace(prefix, '').replace(/[^0-9]/g, '');
        if (digitsAfterPrefix.length > 9) {
            value = prefix + digitsAfterPrefix.slice(0, 9);
        }

        input.value = value;

        const errorElement = document.getElementById(input.id + '-error');
        const pattern = /^\+639[0-9]{8,9}$/;
        if (!pattern.test(value)) {
            input.classList.add('border-red-500');
            if (errorElement) errorElement.classList.remove('hidden');
        } else {
            input.classList.remove('border-red-500');
            if (errorElement) errorElement.classList.add('hidden');
        }
    }

    document.querySelectorAll('#phone, #guardian_phone').forEach(input => {
        input.addEventListener('focus', function () {
            if (!this.value.startsWith('+639')) {
                this.value = '+639';
            }
        });
        input.addEventListener('blur', function () {
            if (this.value === '+639') {
                this.value = '+639';
            }
        });
    });

    function validateSection(sectionId) {
        const section = document.getElementById(sectionId);
        const inputs = section.querySelectorAll('input[required], select[required]');
        let valid = true;

        inputs.forEach(input => {
            if (input.type === 'file') {
                if (input.files.length === 0) {
                    valid = false;
                    input.classList.add('border-red-500');
                } else {
                    input.classList.remove('border-red-500');
                }
            } else {
                if (!input.value.trim()) {
                    valid = false;
                    input.classList.add('border-red-500');
                } else {
                    input.classList.remove('border-red-500');
                }
            }

            if (input.name === 'phone' || input.name === 'guardian_phone') {
                const value = input.value.trim();
                const pattern = /^\+639[0-9]{8,9}$/;
                const errorElement = document.getElementById(input.id + '-error');
                if (!pattern.test(value)) {
                    valid = false;
                    input.classList.add('border-red-500');
                    if (errorElement) errorElement.classList.remove('hidden');
                } else {
                    input.classList.remove('border-red-500');
                    if (errorElement) errorElement.classList.add('hidden');
                }
            }
        });

        if (sectionId === 'admissionSection') {
            const birthDate = document.getElementById('birth_date');
            const errorBirth = document.getElementById('birthdate-error');
            const birthDateValue = new Date(birthDate.value);
            const today = new Date();

            const age = today.getFullYear() - birthDateValue.getFullYear();
            const monthDiff = today.getMonth() - birthDateValue.getMonth();
            const dayDiff = today.getDate() - birthDateValue.getDate();
            const isUnder5 = age < 5 || (age === 5 && (monthDiff < 0 || (monthDiff === 0 && dayDiff < 0)));

            if (isUnder5) {
                valid = false;
                errorBirth.classList.remove('hidden');
                birthDate.classList.add('border-red-500', 'ring-red-400');
            } else {
                errorBirth.classList.add('hidden');
                birthDate.classList.remove('border-red-500', 'ring-red-400');
            }
        }

        if (!valid) {
            Swal.fire({
                icon: 'warning',
                title: 'Incomplete Section',
                text: 'Please fill all required fields correctly in this section.'
            });
        }

        return valid;
    }

    document.querySelectorAll('.only-letters').forEach(input => {
        input.addEventListener('input', function () {
            this.value = this.value.replace(/[^a-zA-Z\s]/g, '');
        });
    });
</script>
</body>
</html>