<?php
/**
 * Septix Technologies - AJAX Contact & Quote Form Handler
 * Dispatches SMTP notification to maulik@septixtechnologies.com from sales@septixtechnologies.com
 * and stores the inquiry in the database.
 */

header('Content-Type: application/json');

require_once __DIR__ . '/includes/config.php';
require_once __DIR__ . '/includes/db.php';
require_once __DIR__ . '/includes/mail_helper.php';

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    echo json_encode([
        'success' => false,
        'message' => 'Invalid request method.'
    ]);
    exit;
}

// Retrieve and sanitize input fields
$name    = isset($_POST['name']) ? trim(filter_var($_POST['name'], FILTER_SANITIZE_SPECIAL_CHARS)) : '';
$email   = isset($_POST['email']) ? trim(filter_var($_POST['email'], FILTER_SANITIZE_EMAIL)) : '';
$phone   = isset($_POST['phone']) ? trim(filter_var($_POST['phone'], FILTER_SANITIZE_SPECIAL_CHARS)) : '';
$company = isset($_POST['company']) ? trim(filter_var($_POST['company'], FILTER_SANITIZE_SPECIAL_CHARS)) : 'Individual / Private Client';
$service = isset($_POST['service']) ? trim(filter_var($_POST['service'], FILTER_SANITIZE_SPECIAL_CHARS)) : '';
$message = isset($_POST['message']) ? trim(filter_var($_POST['message'], FILTER_SANITIZE_SPECIAL_CHARS)) : '';

// Validation
if (empty($name) || empty($email) || empty($service) || empty($message)) {
    echo json_encode([
        'success' => false,
        'message' => 'Please fill in all required fields (Name, Email, Service, and Message).'
    ]);
    exit;
}

if (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
    echo json_encode([
        'success' => false,
        'message' => 'Please enter a valid email address.'
    ]);
    exit;
}

// Map service slug to friendly display name
$service_map = [
    'website-development'     => 'Website Development',
    'mobile-app-development'  => 'Mobile Application Development',
    'custom-erp-software'     => 'Custom ERP Software',
    'digital-marketing'       => 'Digital Marketing',
    'ai-ml-solutions'         => 'AI & ML Solutions',
    'it-networking-solutions' => 'IT Networking & Cloud Solutions'
];
$service_display = isset($service_map[$service]) ? $service_map[$service] : ucfirst(str_replace('-', ' ', $service));

// 1. Store lead in database (MySQL / SQLite)
try {
    $pdo = get_db_connection();
    $stmt = $pdo->prepare("INSERT INTO inquiries (name, email, phone, company, service, message, status, created_at) VALUES (?, ?, ?, ?, ?, ?, 'new', ?)");
    $stmt->execute([
        $name,
        $email,
        $phone,
        $company,
        $service_display,
        $message,
        date('Y-m-d H:i:s')
    ]);
} catch (Exception $e) {
    log_mail_event("DB Save Exception: " . $e->getMessage());
}

// 2. Dispatch SMTP Email Notification to Maulik (from sales@septixtechnologies.com)
$sentNotification = notify_sales_team_of_inquiry($name, $email, $phone, $company, $service_display, $message);

// 3. Dispatch polite auto-acknowledgement email to the client
send_inquiry_client_confirmation($name, $email, $service_display);

// Return clean success response
echo json_encode([
    'success' => true,
    'message' => "Thank you, {$name}! Your project inquiry has been received. Our team has been notified at " . SALES_NOTIFY_EMAIL . " and will contact you shortly."
]);
exit;
