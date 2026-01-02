<?php
header('Content-Type: application/json');
header('Access-Control-Allow-Origin: *');
header('Access-Control-Allow-Methods: POST');
header('Access-Control-Allow-Headers: Content-Type');

// Create necessary directories if they don't exist
$uploadDir = '../uploads/media/';
$dataDir = '../data/';

if (!file_exists($uploadDir)) {
    mkdir($uploadDir, 0755, true);
}

if (!file_exists($dataDir)) {
    mkdir($dataDir, 0755, true);
}

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    http_response_code(405);
    echo json_encode(['error' => 'Method not allowed']);
    exit;
}

try {
    // Handle file upload - this is the only required field
    if (!isset($_FILES['image']) || $_FILES['image']['error'] !== UPLOAD_ERR_OK) {
        throw new Exception('No file uploaded or upload error');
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
    $dataFile = $dataDir . 'media_gallery.json';
    $existingData = [];
    if (file_exists($dataFile)) {
        $existingData = json_decode(file_get_contents($dataFile), true) ?: [];
    }

    // Add new data
    $existingData[] = $mediaData;

    // Save updated data
    if (!file_put_contents($dataFile, json_encode($existingData, JSON_PRETTY_PRINT))) {
        throw new Exception('Failed to save data');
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