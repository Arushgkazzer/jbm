<?php
header('Content-Type: application/json');
header('Access-Control-Allow-Origin: *');
header('Access-Control-Allow-Methods: POST');
header('Access-Control-Allow-Headers: Content-Type');

// Enable error reporting for debugging
error_reporting(E_ALL);
ini_set('display_errors', 0);

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    http_response_code(405);
    echo json_encode(['error' => 'Method not allowed']);
    exit;
}

try {
    // Check if file was uploaded
    if (!isset($_FILES['qrImage']) || $_FILES['qrImage']['error'] !== UPLOAD_ERR_OK) {
        $errorMsg = 'No file uploaded';
        if (isset($_FILES['qrImage'])) {
            $errorCodes = [
                UPLOAD_ERR_INI_SIZE => 'File exceeds upload_max_filesize',
                UPLOAD_ERR_FORM_SIZE => 'File exceeds MAX_FILE_SIZE',
                UPLOAD_ERR_PARTIAL => 'File was only partially uploaded',
                UPLOAD_ERR_NO_FILE => 'No file was uploaded',
                UPLOAD_ERR_NO_TMP_DIR => 'Missing temporary folder',
                UPLOAD_ERR_CANT_WRITE => 'Failed to write file to disk',
                UPLOAD_ERR_EXTENSION => 'Upload stopped by extension'
            ];
            $errorMsg = $errorCodes[$_FILES['qrImage']['error']] ?? 'Unknown upload error';
        }
        throw new Exception($errorMsg);
    }

    $file = $_FILES['qrImage'];
    
    // Validate file type
    $allowedTypes = ['image/jpeg', 'image/jpg', 'image/png', 'image/gif'];
    if (!in_array($file['type'], $allowedTypes)) {
        throw new Exception('Invalid file type. Only JPG, PNG, and GIF are allowed.');
    }

    // Validate file size (max 5MB)
    if ($file['size'] > 5 * 1024 * 1024) {
        throw new Exception('File too large. Maximum size is 5MB.');
    }

    // Create uploads directory if it doesn't exist
    $uploadDir = '../uploads/qr/';
    if (!file_exists($uploadDir)) {
        mkdir($uploadDir, 0755, true);
    }

    // Remove old QR code if exists
    $existingFiles = glob($uploadDir . 'payment-qr.*');
    foreach ($existingFiles as $existingFile) {
        unlink($existingFile);
    }

    // Generate new filename
    $extension = pathinfo($file['name'], PATHINFO_EXTENSION);
    $filename = 'payment-qr.' . $extension;
    $uploadPath = $uploadDir . $filename;

    // Move uploaded file
    if (!move_uploaded_file($file['tmp_name'], $uploadPath)) {
        throw new Exception('Failed to save uploaded file');
    }

    // Save QR info to data file
    $dataDir = '../data';
    if (!file_exists($dataDir)) {
        mkdir($dataDir, 0755, true);
    }

    $qrData = [
        'filename' => $filename,
        'path' => 'uploads/qr/' . $filename,
        'uploadedAt' => date('Y-m-d H:i:s'),
        'title' => $_POST['title'] ?? 'Payment QR Code',
        'description' => $_POST['description'] ?? 'Scan to make payment'
    ];

    $result = file_put_contents($dataDir . '/qr_code.json', json_encode($qrData, JSON_PRETTY_PRINT));
    if ($result === false) {
        throw new Exception('Failed to save QR data - check file permissions');
    }

    echo json_encode([
        'success' => true,
        'message' => 'QR code uploaded successfully',
        'data' => $qrData
    ]);

} catch (Exception $e) {
    http_response_code(500);
    echo json_encode([
        'success' => false,
        'error' => $e->getMessage()
    ]);
}
?>