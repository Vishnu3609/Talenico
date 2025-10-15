<?php
// Enable full error reporting for debugging
error_reporting(E_ALL);
ini_set('display_errors', 1);

// Database configuration
$DB_HOST = "localhost";
$DB_USER = "root";
$DB_PASS = "";
$DB_NAME = "talenic_db";

// Utility function to clean inputs
function clean($str) {
    return htmlspecialchars(strip_tags(trim($str)));
}

// Ensure POST method
if ($_SERVER['REQUEST_METHOD'] == 'POST') {
    // Validate required POST fields
    $fields = ['name', 'email', 'phone', 'father_name', 'qualification', 'status', 'gender'];
    foreach ($fields as $field) {
        if (empty($_POST[$field])) {
            echo json_encode(['success' => false, 'message' => "All fields are required. ($field)"]);
            exit;
        }
    }

    // Validate uploaded file
    if (!isset($_FILES['resume']) || $_FILES['resume']['error'] !== 0) {
        echo json_encode(['success' => false, 'message' => "Resume upload failed."]);
        exit;
    }

    // Get and sanitize inputs
    $name = clean($_POST['name']);
    $email = clean($_POST['email']);
    $phone = clean($_POST['phone']);
    $father_name = clean($_POST['father_name']);
    $qualification = clean($_POST['qualification']);
    $status = clean($_POST['status']);
    $gender = clean($_POST['gender']);

    // Validate email and phone
    if (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
        echo json_encode(['success' => false, 'message' => "Invalid email address."]);
        exit;
    }
    if (!preg_match('/^[6-9]\d{9}$/', $phone)) {
        echo json_encode(['success' => false, 'message' => "Invalid phone number."]);
        exit;
    }

    // Validate resume
    $resume = $_FILES['resume'];
    if ($resume['size'] > 2 * 1024 * 1024) {
        echo json_encode(['success' => false, 'message' => "Resume file size must be under 2MB."]);
        exit;
    }
    // Accept only PDF
    if (strtolower(pathinfo($resume['name'], PATHINFO_EXTENSION)) !== 'pdf'
        || $resume['type'] !== 'application/pdf') {
        echo json_encode(['success' => false, 'message' => "Only PDF files are allowed for resume."]);
        exit;
    }

    // Save resume to assets/resumes/
    $uploadDir = __DIR__ . "/assets/resumes/";
    if (!is_dir($uploadDir)) {
        if (!mkdir($uploadDir, 0777, true)) {
            echo json_encode(['success' => false, 'message' => "Failed to create resumes folder."]);
            exit;
        }
    }
    $newFileName = uniqid("resume_") . ".pdf";
    $targetFile = $uploadDir . $newFileName;

    if (!move_uploaded_file($resume['tmp_name'], $targetFile)) {
        echo json_encode(['success' => false, 'message' => "Error saving uploaded resume. Check folder permissions."]);
        exit;
    }

    // Connect to database
    $conn = new mysqli($DB_HOST, $DB_USER, $DB_PASS, $DB_NAME);
    if ($conn->connect_error) {
        echo json_encode(['success' => false, 'message' => "DB Error: " . $conn->connect_error]);
        exit;
    }

    // Prepare and execute insert query
    $stmt = $conn->prepare("INSERT INTO applicants (name, email, phone, father_name, qualification, status, gender, resume_filename) VALUES (?, ?, ?, ?, ?, ?, ?, ?)");
    if (!$stmt) {
        echo json_encode(['success' => false, 'message' => "DB Statement Error: " . $conn->error]);
        exit;
    }
    $stmt->bind_param("ssssssss", $name, $email, $phone, $father_name, $qualification, $status, $gender, $newFileName);
    if (!$stmt->execute()) {
        echo json_encode(['success' => false, 'message' => "DB Insert Failed: " . $stmt->error]);
        exit;
    }

    // Send email to company and applicant (simple notification, not with resume attached).
    $to_company = "talenicoservicemanagement@gmail.com";
    $to_applicant = $email;
    $subject = "New Applicant: $name";
    $body = "Applicant details:\n
Name: $name
Email: $email
Phone: $phone
Father's Name: $father_name
Qualification: $qualification
Status: $status
Gender: $gender
Resume file: $newFileName
(Check assets/resumes/ folder for the file.)";
    $headers = "From: noreply@talenic.com";

    @mail($to_company, $subject, $body, $headers);

    $reply = "Dear $name,\n\nThank you for applying to Talenic Service Management.\n\nWe have received your application and will contact you if shortlisted.\n\nBest regards,\nTalenic HR Team";
    @mail($to_applicant, "Application Received - Talenic Service Management", $reply, $headers);

    echo json_encode(['success' => true, 'message' => "Thank you! Your application has been received."]);
    exit;
} else {
    echo json_encode(['success' => false, 'message' => "Invalid request."]);
    exit;
}
?>
