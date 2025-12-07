<?php
session_start();
include '../db.php';


$editData = null;
$message = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $action = $_POST['action'] ?? 'add';
    $agreementId = $_POST['AgreementID'] ?? null;
    $agreementType = $_POST['AgreementType'] ?? '';
    $items = $_POST['items'] ?? '';
    $cost = $_POST['cost'] ?? '';

    $textPattern = '/^[a-zA-Z\s]+$/'; 

    if ($action === 'add') {
        $errors = [];
        if (!preg_match($textPattern, $agreementType)) {
            $errors[] = "Agreement Type must contain only letters and spaces.";
        }
        if (!empty($items) && !preg_match($textPattern, $items)) {
            $errors[] = "Items must contain only letters and spaces.";
        }

        if (empty($errors)) {
            $sql = "INSERT INTO agreementschool (AgreementType, Items, Cost, CreateDate) VALUES (?, ?, ?, NOW())";
            $stmt = $conn->prepare($sql);
            $stmt->bind_param("ssd", $agreementType, $items, $cost);
            if ($stmt->execute()) {
                $message = "Agreement added successfully!";
            } else {
                $message = "Error adding agreement: " . $conn->error;
            }
            $stmt->close();
        } else {
            $message = implode("<br>", $errors);
        }
    } elseif ($action === 'edit' && $agreementId) {
        $errors = [];
        if (!preg_match($textPattern, $agreementType)) {
            $errors[] = "Agreement Type must contain only letters and spaces.";
        }
        if (!empty($items) && !preg_match($textPattern, $items)) {
            $errors[] = "Items must contain only letters and spaces.";
        }

        if (empty($errors)) {
            $sql = "UPDATE agreementschool SET AgreementType = ?, Items = ?, Cost = ? WHERE AgreementID = ?";
            $stmt = $conn->prepare($sql);
            $stmt->bind_param("ssdi", $agreementType, $items, $cost, $agreementId);
            if ($stmt->execute()) {
                $message = "Agreement updated successfully!";
            } else {
                $message = "Error updating agreement: " . $conn->error;
            }
            $stmt->close();
        } else {
            $message = implode("<br>", $errors);
        }
    } elseif ($action === 'delete' && $agreementId) {
        $sql = "DELETE FROM agreementschool WHERE AgreementID = ?";
        $stmt = $conn->prepare($sql);
        $stmt->bind_param("i", $agreementId);
        if ($stmt->execute()) {
            $message = "Agreement deleted successfully!";
        } else {
            $message = "Error deleting agreement: " . $conn->error;
        }
        $stmt->close();
    }
}


$sql = "SELECT * FROM agreementschool";
$result = $conn->query($sql);
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Registrar Management</title>
    <script src="https://kit.fontawesome.com/a076d05399.js" crossorigin="anonymous"></script>
    <script src="https://cdn.tailwindcss.com"></script>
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
            display: none;
            position: fixed;
            z-index: 50;
            left: 0;
            top: 0;
            width: 100%;
            height: 100%;
            overflow: auto;
            background-color: rgba(0,0,0,0.4);
            justify-content: center;
            align-items: center;
        }
        .modal-content {
            background-color: #fff;
            padding: 20px;
            border-radius: 8px;
            width: 90%;
            max-width: 500px;
            box-shadow: 0 4px 6px rgba(0,0,0,0.1);
        }
        #agreementType-error, #items-error, #editAgreementType-error, #editItems-error {
            color: red;
            font-size: 0.875rem;
            margin-top: 4px;
            display: none;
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

   
        <?php if ($message): ?>
            <div class="max-w-4xl mx-auto mb-4 p-4 bg-green-100 text-green-700 rounded-lg text-center">
                <?php echo $message; ?>
            </div>
        <?php endif; ?>

  
        <div class="max-w-4xl mx-auto bg-white shadow-md rounded-2xl p-8 mb-10">
            <h2 class="text-2xl font-bold text-center text-indigo-700 mb-6">
                <i class="fas fa-file-signature text-indigo-600 mr-2"></i>
                Create Agreement
            </h2>

            <form method="POST" class="grid grid-cols-1 md:grid-cols-2 gap-4">
                <input type="hidden" name="action" value="add">
                <div>
                    <label for="agreementType">Agreement Type</label>
                    <div class="input-wrapper">
                        <i class="fas fa-file-alt"></i>
                        <input type="text" name="AgreementType" id="agreementType" class="custom-input only-letters" placeholder="e.g., Books, Uniform, Supplies" required>
                    </div>
                    <p id="agreementType-error" class="text-red-600 text-sm mt-1">Agreement Type must contain only letters and spaces.</p>
                </div>

                <div>
                    <label for="items">Items</label>
                    <div class="input-wrapper">
                        <i class="fas fa-box"></i>
                        <input type="text" name="items" id="items" class="custom-input only-letters" placeholder="e.g., Textbooks, Notebooks">
                    </div>
                    <p id="items-error" class="text-red-600 text-sm mt-1">Items must contain only letters and spaces.</p>
                </div>

                <div>
                    <label for="cost">Cost</label>
                    <div class="input-wrapper">
                        <i class="fas fa-dollar-sign"></i>
                        <input type="number" step="0.01" name="cost" id="cost" class="custom-input" placeholder="e.g., 150.00">
                    </div>
                </div>

                <div class="md:col-span-2 flex justify-center gap-4 mt-4">
                    <button type="submit" class="bg-indigo-600 text-white px-6 py-2 rounded-lg hover:bg-indigo-700 font-semibold transition">
                        <i class="fas fa-save mr-2"></i> Add
                    </button>
                </div>
            </form>
        </div>

      
        <div class="max-w-6xl mx-auto bg-white shadow-md rounded-2xl p-6">
            <h2 class="text-xl font-bold text-gray-800 mb-4">List Of Items</h2>
            <div class="overflow-x-auto">
                <table class="min-w-full text-sm border border-gray-200 rounded-lg">
                    <thead class="bg-indigo-100">
                        <tr>
                            <th class="p-2 text-left font-semibold">AgreementID</th>
                            <th class="p-2 text-left font-semibold">Agreement Type</th>
                            <th class="p-2 text-left font-semibold">Items</th>
                            <th class="p-2 text-left font-semibold">Cost</th>
                            <th class="p-2 text-left font-semibold">Create Date</th>
                            <th class="p-2 text-left font-semibold">Action</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php
                        if ($result->num_rows > 0) {
                            while ($row = $result->fetch_assoc()) {
                                echo "<tr class='hover:bg-gray-50 transition'>";
                                echo "<td class='p-2'>" . htmlspecialchars($row['AgreementID']) . "</td>";
                                echo "<td class='p-2'>" . htmlspecialchars($row['AgreementType']) . "</td>";
                                echo "<td class='p-2'>" . htmlspecialchars($row['Items'] ?? 'N/A') . "</td>";
                                echo "<td class='p-2'>"."₱"." " . htmlspecialchars($row['Cost'] ?? 'N/A') . "</td>";
                                echo "<td class='p-2'>" . htmlspecialchars($row['CreateDate']) . "</td>";
                                echo "<td class='p-2'>
                                    <button onclick='openEditModal(" . json_encode($row) . ")' class='text-blue-600 hover:underline mr-2'>Edit</button> 
                                    <button onclick='openDeleteModal(" . $row['AgreementID'] . ")' class='text-red-600 hover:underline'>Delete</button>
                                </td>";
                                echo "</tr>";
                            }
                        } else {
                            echo "<tr><td colspan='6' class='p-2 text-center'>No agreements found</td></tr>";
                        }
                        ?>
                    </tbody>
                </table>
            </div>
        </div>
    </div>

 
    <div id="editModal" class="modal" style="display: none;">
        <div class="modal-content">
            <h2 class="text-xl font-bold text-indigo-700 mb-4">Edit Agreement</h2>
            <form method="POST">
                <input type="hidden" name="action" value="edit">
                <input type="hidden" name="AgreementID" id="editAgreementID">
                <div class="mb-4">
                    <label for="editAgreementType" class="block text-gray-700">Agreement Type</label>
                    <div class="input-wrapper">
                        <i class="fas fa-file-alt"></i>
                        <input type="text" name="AgreementType" id="editAgreementType" class="custom-input only-letters" required>
                    </div>
                    <p id="editAgreementType-error" class="text-red-600 text-sm mt-1">Agreement Type must contain only letters and spaces.</p>
                </div>
                <div class="mb-4">
                    <label for="editItems" class="block text-gray-700">Items</label>
                    <div class="input-wrapper">
                        <i class="fas fa-box"></i>
                        <input type="text" name="items" id="editItems" class="custom-input only-letters">
                    </div>
                    <p id="editItems-error" class="text-red-600 text-sm mt-1">Items must contain only letters and spaces.</p>
                </div>
                <div class="mb-4">
                    <label for="editCost" class="block text-gray-700">Cost</label>
                    <div class="input-wrapper">
                        <i class="fas fa-dollar-sign"></i>
                        <input type="number" step="0.01" name="cost" id="editCost" class="custom-input">
                    </div>
                </div>
                <div class="flex justify-end gap-2">
                    <button type="button" onclick="closeEditModal()" class="bg-gray-500 text-white px-4 py-2 rounded-lg hover:bg-gray-600">Cancel</button>
                    <button type="submit" class="bg-indigo-600 text-white px-4 py-2 rounded-lg hover:bg-indigo-700">Update</button>
                </div>
            </form>
        </div>
    </div>


    <div id="deleteModal" class="modal" style="display: none;">
        <div class="modal-content">
            <h2 class="text-xl font-bold text-red-700 mb-4">Confirm Deletion</h2>
            <p class="mb-4">Are you sure you want to delete this agreement?</p>
            <form method="POST">
                <input type="hidden" name="action" value="delete">
                <input type="hidden" name="AgreementID" id="deleteAgreementID">
                <div class="flex justify-end gap-2">
                    <button type="button" onclick="closeDeleteModal()" class="bg-gray-500 text-white px-4 py-2 rounded-lg hover:bg-gray-600">Cancel</button>
                    <button type="submit" class="bg-red-600 text-white px-4 py-2 rounded-lg hover:bg-red-700">Delete</button>
                </div>
            </form>
        </div>
    </div>

    <script>

        function openEditModal(data) {
            document.getElementById('editAgreementID').value = data.AgreementID;
            document.getElementById('editAgreementType').value = data.AgreementType;
            document.getElementById('editItems').value = data.Items || '';
            document.getElementById('editCost').value = data.Cost || '';
            document.getElementById('editModal').style.display = 'flex';
        }

        function closeEditModal() {
            document.getElementById('editModal').style.display = 'none';
        }


        function openDeleteModal(id) {
            document.getElementById('deleteAgreementID').value = id;
            document.getElementById('deleteModal').style.display = 'flex';
        }

        function closeDeleteModal() {
            document.getElementById('deleteModal').style.display = 'none';
        }

        
        window.onclick = function(event) {
            if (event.target.classList.contains('modal')) {
                closeEditModal();
                closeDeleteModal();
            }
        }


        document.addEventListener('DOMContentLoaded', function() {
            document.querySelectorAll('.only-letters').forEach(input => {
                input.addEventListener('input', function() {
                    this.value = this.value.replace(/[^a-zA-Z\s]/g, '');
                    const errorElement = document.getElementById(this.id + '-error');
                    if (!this.value.trim() && this.hasAttribute('required')) {
                        this.classList.add('border-red-500');
                        if (errorElement) errorElement.classList.remove('hidden');
                    } else {
                        this.classList.remove('border-red-500');
                        if (errorElement) errorElement.classList.add('hidden');
                    }
                });
            });
        });
    </script>
    <?php $conn->close(); ?>
</body>
</html>