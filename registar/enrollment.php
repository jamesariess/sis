<?php
session_start();
include '../db.php';


$conn->query("
    CREATE TABLE IF NOT EXISTS Registrar (
        RegistrarID INT(11) AUTO_INCREMENT PRIMARY KEY,
        Name VARCHAR(255) NOT NULL,
        Position VARCHAR(100),
        Contact VARCHAR(50)
    )
");


$action = $_GET['action'] ?? '';
$id = $_GET['id'] ?? null;


if ($_SERVER['REQUEST_METHOD'] == 'POST' && $_POST['action'] == 'add') {
    $phonePattern = '/^\+639[0-9]{8,9}$/';
    $textPattern = '/^[a-zA-Z\s]+$/'; 

    $errors = [];
    if (!preg_match($phonePattern, $_POST['contact'])) {
        $errors[] = "Contact must be in the format +639 followed by 8 to 9 digits.";
    }
    if (!preg_match($textPattern, $_POST['name'])) {
        $errors[] = "Full Name must contain only letters and spaces.";
    }
    if (!empty($_POST['position']) && !preg_match($textPattern, $_POST['position'])) {
        $errors[] = "Position must contain only letters and spaces.";
    }

    if (empty($errors)) {
        $stmt = $conn->prepare("INSERT INTO Registrar (Name, Position, Contact) VALUES (?, ?, ?)");
        $stmt->bind_param("sss", $_POST['name'], $_POST['position'], $_POST['contact']);
        $stmt->execute();
        header("Location: enrollment.php");
        exit;
    }
}


if ($_SERVER['REQUEST_METHOD'] == 'POST' && $_POST['action'] == 'edit') {
    $phonePattern = '/^\+639[0-9]{8,9}$/';
    $textPattern = '/^[a-zA-Z\s]+$/'; 

    $errors = [];
    if (!preg_match($phonePattern, $_POST['contact'])) {
        $errors[] = "Contact must be in the format +639 followed by 8 to 9 digits.";
    }
    if (!preg_match($textPattern, $_POST['name'])) {
        $errors[] = "Full Name must contain only letters and spaces.";
    }
    if (!empty($_POST['position']) && !preg_match($textPattern, $_POST['position'])) {
        $errors[] = "Position must contain only letters and spaces.";
    }

    if (empty($errors)) {
        $stmt = $conn->prepare("UPDATE Registrar SET Name=?, Position=?, Contact=? WHERE RegistrarID=?");
        $stmt->bind_param("sssi", $_POST['name'], $_POST['position'], $_POST['contact'], $_POST['id']);
        $stmt->execute();
        header("Location: enrollment.php");
        exit;
    }
}


if ($action == 'delete' && $id) {
    $conn->query("DELETE FROM Registrar WHERE RegistrarID=$id");
    header("Location: enrollment.php");
    exit;
}


$editData = null;
if ($action == 'edit' && $id) {
    $res = $conn->query("SELECT * FROM Registrar WHERE RegistrarID=$id");
    $editData = $res->fetch_assoc();
}


$result = $conn->query("SELECT * FROM Registrar ORDER BY RegistrarID ASC");
?>

<!DOCTYPE html>
<html>
<head>
    <title>Registrar Management</title>
    <script src="https://kit.fontawesome.com/a076d05399.js" crossorigin="anonymous"></script>
    <script src="https://cdn.tailwindcss.com"></script>
    <script>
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

            const errorElement = document.getElementById('contact-error');
            const pattern = /^\+639[0-9]{8,9}$/;
            if (!pattern.test(value)) {
                input.classList.add('border-red-500');
                if (errorElement) errorElement.classList.remove('hidden');
            } else {
                input.classList.remove('border-red-500');
                if (errorElement) errorElement.classList.add('hidden');
            }
        }

        document.addEventListener('DOMContentLoaded', function() {
            const contactInput = document.getElementById('contact');
            contactInput.addEventListener('focus', function() {
                if (!this.value.startsWith('+639')) {
                    this.value = '+639';
                }
            });
            contactInput.addEventListener('blur', function() {
                if (this.value === '+639') {
                    this.value = '+639';
                }
            });

  
            document.querySelectorAll('.only-letters').forEach(input => {
                input.addEventListener('input', function() {
                    this.value = this.value.replace(/[^a-zA-Z\s]/g, '');
                    const errorElement = document.getElementById(this.id + '-error');
                    if (!this.value.trim()) {
                        this.classList.add('border-red-500');
                        if (errorElement) errorElement.classList.remove('hidden');
                    } else {
                        this.classList.remove('border-red-500');
                        if (errorElement) errorElement.classList.add('hidden');
                    }
                });
            });
        });

        function confirmDelete(id) {
            if (confirm("Are you sure you want to delete this record?")) {
                window.location.href = '?action=delete&id=' + id;
            }
        }
    </script>
    <style>
        label {
            font-size: 1rem;
            font-weight: 600;
            margin-bottom: 6px;
            display: block;
            color: #333;
        }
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
        #contact-error, #name-error, #position-error {
            color: red;
            font-size: 0.875rem;
            margin-top: 4px;
            display: none;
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

   
    <div class="max-w-4xl mx-auto bg-white shadow-md rounded-2xl p-8 mb-10">
        <h2 class="text-2xl font-bold text-center text-indigo-700 mb-6">
            <i class="fas fa-user-shield text-indigo-600 mr-2"></i>
            <?= $editData ? 'Edit' : 'Add' ?> Employee
        </h2>

        <?php if (!empty($errors)): ?>
            <div class="text-red-600 text-center mb-4">
                <?php foreach ($errors as $error): ?>
                    <p><?= $error ?></p>
                <?php endforeach; ?>
            </div>
        <?php endif; ?>

        <form method="POST" class="grid grid-cols-1 md:grid-cols-3 gap-4">
            <input type="hidden" name="action" value="<?= $editData ? 'edit' : 'add' ?>">
            <?php if ($editData): ?>
                <input type="hidden" name="id" value="<?= $editData['RegistrarID'] ?>">
            <?php endif; ?>

            <div>
                <label for="name">Full Name</label>
                <div class="input-wrapper">
                    <i class="fas fa-user"></i>
                    <input type="text" name="name" id="name" class="custom-input only-letters" required value="<?= $editData['Name'] ?? '' ?>">
                </div>
                <p id="name-error" class="text-red-600 text-sm mt-1">Full Name must contain only letters and spaces.</p>
            </div>

            <div>
                <label for="position">Position</label>
                <div class="input-wrapper">
                    <i class="fas fa-briefcase"></i>
                    <input type="text" name="position" id="position" class="custom-input only-letters" value="<?= $editData['Position'] ?? '' ?>">
                </div>
                <p id="position-error" class="text-red-600 text-sm mt-1">Position must contain only letters and spaces.</p>
            </div>

            <div>
                <label for="contact">Contact</label>
                <div class="input-wrapper">
                    <i class="fas fa-phone"></i>
                    <input type="text" name="contact" id="contact" class="custom-input" required oninput="validatePhone(this)" maxlength="12" value="<?= $editData['Contact'] ?? '+639' ?>">
                </div>
                <p id="contact-error" class="text-red-600 text-sm mt-1">Contact must be in the format +639 followed by 8 to 9 digits.</p>
            </div>

            <div class="md:col-span-3 flex justify-center gap-4 mt-4">
                <button type="submit" class="bg-indigo-600 text-white px-6 py-2 rounded-lg hover:bg-indigo-700 font-semibold transition">
                    <i class="fas fa-save mr-2"></i><?= $editData ? 'Update' : 'Add' ?>
                </button>
                <?php if ($editData): ?>
                    <a href="enrollment.php" class="bg-gray-400 text-white px-4 py-2 rounded-lg hover:bg-gray-500 transition">
                        Cancel
                    </a>
                <?php endif; ?>
            </div>
        </form>
    </div>

    
    <div class="max-w-6xl mx-auto bg-white shadow-md rounded-2xl p-6">
        <h2 class="text-xl font-bold text-gray-800 mb-4">Registrar List</h2>
        <div class="overflow-x-auto">
            <table class="min-w-full text-sm border border-gray-200 rounded-lg">
                <thead class="bg-indigo-100">
                    <tr>
                        <th class="p-2 text-left">ID</th>
                        <th class="p-2 text-left">Name</th>
                        <th class="p-2 text-left">Position</th>
                        <th class="p-2 text-left">Contact</th>
                        <th class="p-2 text-left">Actions</th>
                    </tr>
                </thead>
                <tbody>
                    <?php while ($row = $result->fetch_assoc()): ?>
                        <tr class="border-t">
                            <td class="p-2"><?= $row['RegistrarID'] ?></td>
                            <td class="p-2"><?= $row['Name'] ?></td>
                            <td class="p-2"><?= $row['Position'] ?></td>
                            <td class="p-2"><?= $row['Contact'] ?></td>
                            <td class="p-2 space-x-2">
                                <a href="?action=edit&id=<?= $row['RegistrarID'] ?>" class="text-blue-600 hover:underline">
                                    <i class="fas fa-edit"></i> Edit
                                </a>
                                <button onclick="confirmDelete(<?= $row['RegistrarID'] ?>)" class="text-red-600 hover:underline">
                                    <i class="fas fa-trash"></i> Delete
                                </button>
                            </td>
                        </tr>
                    <?php endwhile; ?>
                </tbody>
            </table>
        </div>
    </div>
</div>
</body>
</html>