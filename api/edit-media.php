<?php
header('Content-Type: application/json');
header('Access-Control-Allow-Origin: *');
header('Access-Control-Allow-Methods: POST');
header('Access-Control-Allow-Headers: Content-Type');

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    http_response_code(405);
    echo json_encode(['error' => 'Method not allowed']);
    exit;
}

try {
    $dataFile = '../data/media_gallery.json';
    
    if (!file_exists($dataFile)) {
        throw new Exception('No media data found');
    }

    $existingData = json_decode(file_get_contents($dataFile), true) ?: [];
    
    // Get the media ID to edit
    $mediaId = $_POST['id'] ?? '';
    if (empty($mediaId)) {
        throw new Exception('Media ID is required');
    }

    // Find the media item
    $mediaIndex = -1;
    foreach ($existingData as $index => $item) {
        if ($item['id'] === $mediaId) {
            $mediaIndex = $index;
            break;
        }
    }

    if ($mediaIndex === -1) {
        throw new Exception('Media item not found');
    }

    // Update the media data
    $existingData[$mediaIndex]['title'] = !empty($_POST['title']) ? htmlspecialchars($_POST['title']) : $existingData[$mediaIndex]['title'];
    $existingData[$mediaIndex]['date'] = !empty($_POST['date']) ? $_POST['date'] : $existingData[$mediaIndex]['date'];
    $existingData[$mediaIndex]['description'] = !empty($_POST['description']) ? htmlspecialchars($_POST['description']) : $existingData[$mediaIndex]['description'];
    $existingData[$mediaIndex]['location'] = isset($_POST['location']) ? htmlspecialchars($_POST['location']) : $existingData[$mediaIndex]['location'];
    $existingData[$mediaIndex]['updatedDate'] = date('Y-m-d H:i:s');

    // Handle new image upload if provided
    if (isset($_FILES['image']) && $_FILES['image']['error'] === UPLOAD_ERR_OK) {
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

        // Delete old image
        $oldImagePath = '../' . $existingData[$mediaIndex]['imageUrl'];
        if (file_exists($oldImagePath)) {
            unlink($oldImagePath);
        }

        // Upload new image
        $uploadDir = '../uploads/media/';
        $fileExtension = pathinfo($file['name'], PATHINFO_EXTENSION);
        $fileName = uniqid('media_') . '_' . time() . '.' . $fileExtension;
        $filePath = $uploadDir . $fileName;

        if (!move_uploaded_file($file['tmp_name'], $filePath)) {
            throw new Exception('Failed to save uploaded file');
        }

        $existingData[$mediaIndex]['imageUrl'] = 'uploads/media/' . $fileName;
        $existingData[$mediaIndex]['fileName'] = $fileName;
        $existingData[$mediaIndex]['fileSize'] = $file['size'];
    }

    // Save updated data
    if (!file_put_contents($dataFile, json_encode($existingData, JSON_PRETTY_PRINT))) {
        throw new Exception('Failed to save data');
    }

    echo json_encode([
        'success' => true,
        'message' => 'Media updated successfully',
        'data' => $existingData[$mediaIndex]
    ]);

} catch (Exception $e) {
    http_response_code(400);
    echo json_encode([
        'success' => false,
        'error' => $e->getMessage()
    ]);
}
?>