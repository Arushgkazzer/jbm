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
    $dataFile = '../data/video_gallery.json';
    
    if (!file_exists($dataFile)) {
        throw new Exception('No video data found');
    }

    $existingData = json_decode(file_get_contents($dataFile), true) ?: [];
    
    // Get the video ID to delete
    $input = json_decode(file_get_contents('php://input'), true);
    $videoId = $input['id'] ?? '';
    
    if (empty($videoId)) {
        throw new Exception('Video ID is required');
    }

    // Find and remove the video item
    $videoIndex = -1;
    $videoItem = null;
    foreach ($existingData as $index => $item) {
        if ($item['id'] === $videoId) {
            $videoIndex = $index;
            $videoItem = $item;
            break;
        }
    }

    if ($videoIndex === -1) {
        throw new Exception('Video item not found');
    }

    // Delete the video file if it exists
    if (isset($videoItem['videoUrl'])) {
        $videoPath = '../' . $videoItem['videoUrl'];
        if (file_exists($videoPath)) {
            unlink($videoPath);
        }
    }

    // Remove from array
    array_splice($existingData, $videoIndex, 1);

    // Save updated data
    if (!file_put_contents($dataFile, json_encode($existingData, JSON_PRETTY_PRINT))) {
        throw new Exception('Failed to save data');
    }

    echo json_encode([
        'success' => true,
        'message' => 'Video deleted successfully'
    ]);

} catch (Exception $e) {
    http_response_code(400);
    echo json_encode([
        'success' => false,
        'error' => $e->getMessage()
    ]);
}
?>