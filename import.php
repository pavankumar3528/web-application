<?php
session_start();
require_once 'config.php';

$success_message = $error_message = "";

if ($_SERVER["REQUEST_METHOD"] == "POST" && isset($_FILES["csv_file"])) {
    $file = $_FILES["csv_file"];
    $file_type = strtolower(pathinfo($file["name"], PATHINFO_EXTENSION));

    // Validate file
    if ($file_type != "csv") {
        $error_message = "Only CSV files are allowed.";
    } elseif ($file["size"] > 5000000) { // 5MB max
        $error_message = "File is too large. Maximum size is 5MB.";
    } else {
        // Open uploaded file
        if (($handle = fopen($file["tmp_name"], "r")) !== FALSE) {
            // Skip header row
            $header = fgetcsv($handle);
            
            $success_count = 0;
            $error_count = 0;
            
            // Prepare insert statement
            $sql = "INSERT INTO students (student_name, roll_number, email, phone, department, cgpa, company, package, placement_status) 
                    VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?)";
            $stmt = mysqli_prepare($conn, $sql);

            // Read data rows
            while (($data = fgetcsv($handle)) !== FALSE) {
                if (count($data) == 9) { // Make sure we have all required fields
                    mysqli_stmt_bind_param($stmt, "sssssdsds", 
                        $data[0], // student_name
                        $data[1], // roll_number
                        $data[2], // email
                        $data[3], // phone
                        $data[4], // department
                        $data[5], // cgpa
                        $data[6], // company
                        $data[7], // package
                        $data[8]  // placement_status
                    );

                    if (mysqli_stmt_execute($stmt)) {
                        $success_count++;
                    } else {
                        $error_count++;
                    }
                } else {
                    $error_count++;
                }
            }

            mysqli_stmt_close($stmt);
            fclose($handle);

            if ($success_count > 0) {
                $success_message = "$success_count records imported successfully.";
                if ($error_count > 0) {
                    $error_message = "$error_count records failed to import.";
                }
            } else {
                $error_message = "No records were imported successfully.";
            }
        } else {
            $error_message = "Error reading file.";
        }
    }
}

// Create a sample CSV file for download
if (isset($_POST['download_sample'])) {
    header('Content-Type: text/csv');
    header('Content-Disposition: attachment; filename="sample_students.csv"');
    
    $output = fopen('php://output', 'w');
    
    // Add UTF-8 BOM for proper Excel display
    fprintf($output, chr(0xEF).chr(0xBB).chr(0xBF));
    
    // Header row
    fputcsv($output, ['Student Name', 'Roll Number', 'Email', 'Phone', 'Department', 'CGPA', 'Company', 'Package', 'Placement Status']);
    
    // Sample data rows
    fputcsv($output, ['John Doe', 'CS001', 'john@example.com', '1234567890', 'Computer Science', '8.50', 'Tech Corp', '12.5', 'Placed']);
    fputcsv($output, ['Jane Smith', 'DS001', 'jane@example.com', '9876543210', 'Data Science', '9.20', 'AI Solutions', '15.5', 'Placed']);
    
    fclose($output);
    exit();
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Import Data - Placement Management System</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.1.3/dist/css/bootstrap.min.css" rel="stylesheet">
    <link href="style.css" rel="stylesheet">
</head>
<body>
    <nav class="navbar navbar-expand-lg navbar-dark bg-dark">
        <div class="container">
            <a class="navbar-brand" href="home.php">Student Placement Management</a>
            <button class="navbar-toggler" type="button" data-bs-toggle="collapse" data-bs-target="#navbarNav">
                <span class="navbar-toggler-icon"></span>
            </button>
            <div class="collapse navbar-collapse" id="navbarNav">
                <ul class="navbar-nav">
                    <li class="nav-item">
                        <a class="nav-link" href="home.php">Home</a>
                    </li>
                    <li class="nav-item">
                        <a class="nav-link" href="index.php">Add Student</a>
                    </li>
                    <li class="nav-item">
                        <a class="nav-link" href="view.php">View Records</a>
                    </li>
                    <li class="nav-item">
                        <a class="nav-link active" href="import.php">Import Data</a>
                    </li>
                </ul>
            </div>
        </div>
    </nav>

    <div class="container mt-4">
        <?php if($success_message): ?>
            <div class="alert alert-success"><?php echo $success_message; ?></div>
        <?php endif; ?>
        <?php if($error_message): ?>
            <div class="alert alert-danger"><?php echo $error_message; ?></div>
        <?php endif; ?>

        <div class="card">
            <div class="card-header">
                <h4>Import Student Data</h4>
            </div>
            <div class="card-body">
                <div class="row mb-4">
                    <div class="col-md-12">
                        <h5>Instructions:</h5>
                        <ol>
                            <li>Prepare your CSV file with the following columns in order:
                                <ul>
                                    <li>Student Name</li>
                                    <li>Roll Number</li>
                                    <li>Email</li>
                                    <li>Phone</li>
                                    <li>Department</li>
                                    <li>CGPA</li>
                                    <li>Company</li>
                                    <li>Package</li>
                                    <li>Placement Status</li>
                                </ul>
                            </li>
                            <li>Make sure your CSV file has a header row</li>
                            <li>File size should not exceed 5MB</li>
                            <li>For placement status, use "Placed" or "Not Placed"</li>
                        </ol>
                    </div>
                </div>

                <form method="POST" enctype="multipart/form-data" class="needs-validation" novalidate>
                    <div class="mb-3">
                        <label for="csv_file" class="form-label">Choose CSV File</label>
                        <input type="file" class="form-control" id="csv_file" name="csv_file" accept=".csv" required>
                        <div class="invalid-feedback">Please select a CSV file.</div>
                    </div>
                    <button type="submit" class="btn btn-primary">Import Data</button>
                    <a href="sample_import.csv" class="btn btn-secondary" download>Download Sample CSV</a>
                </form>
            </div>
        </div>
    </div>

    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.1.3/dist/js/bootstrap.bundle.min.js"></script>
    <script>
        // Form validation
        (function () {
            'use strict'
            var forms = document.querySelectorAll('.needs-validation')
            Array.prototype.slice.call(forms)
                .forEach(function (form) {
                    form.addEventListener('submit', function (event) {
                        if (!form.checkValidity()) {
                            event.preventDefault()
                            event.stopPropagation()
                        }
                        form.classList.add('was-validated')
                    }, false)
                })
        })()
    </script>
</body>
</html> 