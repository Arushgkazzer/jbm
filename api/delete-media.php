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
    
    // Get the media ID to delete
    $input = json_decode(file_get_contents('php://input'), true);
    $mediaId = $input['id'] ?? '';
    
    if (empty($mediaId)) {
        throw new Exception('Media ID is required');
    }

    // Find and remove the media item
    $mediaIndex = -1;
    $mediaItem = null;
    foreach ($existingData as $index => $item) {
        if ($item['id'] === $mediaId) {
            $mediaIndex = $index;
            $mediaItem = $item;
            break;
        }
    }

    if ($mediaIndex === -1) {
        throw new Exception('Media item not found');
    }

    // Delete the image file
    $imagePath = '../' . $mediaItem['imageUrl'];
    if (file_exists($imagePath)) {
        unlink($imagePath);
    }

    // Remove from array
    array_splice($existingData, $mediaIndex, 1);

    // Save updated data
    if (!file_put_contents($dataFile, json_encode($existingData, JSON_PRETTY_PRINT))) {
        throw new Exception('Failed to save data');
    }

    echo json_encode([
        'success' => true,
        'message' => 'Media deleted successfully'
    ]);

} catch (Exception $e) {
    http_response_code(400);
    echo json_encode([
        'success' => false,
        'error' => $e->getMessage()
    ]);
}
?>