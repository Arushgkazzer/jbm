<?php
header('Content-Type: application/json');
header('Access-Control-Allow-Origin: *');
header('Access-Control-Allow-Methods: POST');
header('Access-Control-Allow-Headers: Content-Type');

// Enable error reporting for debugging
error_reporting(E_ALL);
ini_set('display_errors', 0);

// Create necessary directories if they don't exist
$uploadDir = '../uploads/media/';
$dataDir = '../data/';

if (!file_exists($uploadDir)) {
    mkdir($uploadDir, 0755, true);
}

if (!file_exists($dataDir)) {
    mkdir($dataDir, 0755, true);
}

// Initialize JSON file if it doesn't exist
$dataFile = $dataDir . 'media_gallery.json';
if (!file_exists($dataFile)) {
    file_put_contents($dataFile, '[]');
}

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    http_response_code(405);
    echo json_encode(['error' => 'Method not allowed']);
    exit;
}

try {
    // Handle file upload - this is the only required field
    if (!isset($_FILES['image']) || $_FILES['image']['error'] !== UPLOAD_ERR_OK) {
        $errorMsg = 'No file uploaded';
        if (isset($_FILES['image'])) {
            $errorCodes = [
                UPLOAD_ERR_INI_SIZE => 'File exceeds upload_max_filesize',
                UPLOAD_ERR_FORM_SIZE => 'File exceeds MAX_FILE_SIZE',
                UPLOAD_ERR_PARTIAL => 'File was only partially uploaded',
                UPLOAD_ERR_NO_FILE => 'No file was uploaded',
                UPLOAD_ERR_NO_TMP_DIR => 'Missing temporary folder',
                UPLOAD_ERR_CANT_WRITE => 'Failed to write file to disk',
                UPLOAD_ERR_EXTENSION => 'Upload stopped by extension'
            ];
            $errorMsg = $errorCodes[$_FILES['image']['error']] ?? 'Unknown upload error';
        }
        throw new Exception($errorMsg);
    }

    $file = $_FILES['image'];
    
    // Validate file type
    $allowedTypes = ['image/jpeg', 'image/jpg', 'image/png', 'image/gif'];
    if (!in_array($file['type'], $allowedTypes)) {
        throw new Exception('Invalid file type. Only JPG, PNG, and GIF are allowed.');
    }

    // Validate file size (10MB max)
    $maxSize = 10 * 1024 * 1024; // 10MB
    if ($file['size'] > $maxSize) {
        throw new Exception('File too large. Maximum size is 10MB.');
    }

    // Generate unique filename
    $fileExtension = pathinfo($file['name'], PATHINFO_EXTENSION);
    $fileName = uniqid('media_') . '_' . time() . '.' . $fileExtension;
    $filePath = $uploadDir . $fileName;

    // Move uploaded file
    if (!move_uploaded_file($file['tmp_name'], $filePath)) {
        throw new Exception('Failed to save uploaded file');
    }

    // Prepare data with default values for optional fields
    $mediaData = [
        'id' => uniqid(),
        'title' => !empty($_POST['title']) ? htmlspecialchars($_POST['title']) : 'Untitled',
        'date' => !empty($_POST['date']) ? $_POST['date'] : date('Y-m-d'),
        'description' => !empty($_POST['description']) ? htmlspecialchars($_POST['description']) : '',
        'location' => isset($_POST['location']) ? htmlspecialchars($_POST['location']) : '',
        'imageUrl' => 'uploads/media/' . $fileName,
        'fileName' => $fileName,
        'fileSize' => $file['size'],
        'uploadDate' => date('Y-m-d H:i:s')
    ];

    // Load existing data
    $existingData = [];
    if (file_exists($dataFile)) {
        $content = file_get_contents($dataFile);
        if ($content !== false && $content !== '') {
            $existingData = json_decode($content, true);
            if ($existingData === null) {
                $existingData = [];
            }
        }
    }

    // Add new data
    $existingData[] = $mediaData;

    // Save updated data
    $result = file_put_contents($dataFile, json_encode($existingData, JSON_PRETTY_PRINT));
    if ($result === false) {
        throw new Exception('Failed to save data - check file permissions');
    }

    // Return success response
    echo json_encode([
        'success' => true,
        'message' => 'Photo uploaded successfully',
        'data' => $mediaData
    ]);

} catch (Exception $e) {
    http_response_code(400);
    echo json_encode([
        'success' => false,
        'error' => $e->getMessage()
    ]);
}
?>