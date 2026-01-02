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
    
    // Get the video ID to edit
    $videoId = $_POST['id'] ?? '';
    if (empty($videoId)) {
        throw new Exception('Video ID is required');
    }

    // Find the video item
    $videoIndex = -1;
    foreach ($existingData as $index => $item) {
        if ($item['id'] === $videoId) {
            $videoIndex = $index;
            break;
        }
    }

    if ($videoIndex === -1) {
        throw new Exception('Video item not found');
    }

    // Update the video data
    $existingData[$videoIndex]['title'] = !empty($_POST['title']) ? htmlspecialchars($_POST['title']) : $existingData[$videoIndex]['title'];
    $existingData[$videoIndex]['date'] = !empty($_POST['date']) ? $_POST['date'] : $existingData[$videoIndex]['date'];
    $existingData[$videoIndex]['description'] = !empty($_POST['description']) ? htmlspecialchars($_POST['description']) : $existingData[$videoIndex]['description'];
    $existingData[$videoIndex]['duration'] = isset($_POST['duration']) ? htmlspecialchars($_POST['duration']) : $existingData[$videoIndex]['duration'];
    $existingData[$videoIndex]['updatedDate'] = date('Y-m-d H:i:s');

    // Handle YouTube URL update
    if (isset($_POST['youtube_url'])) {
        $existingData[$videoIndex]['youtubeUrl'] = $_POST['youtube_url'];
        if (!empty($_POST['youtube_url'])) {
            $existingData[$videoIndex]['thumbnailUrl'] = generateYoutubeThumbnail($_POST['youtube_url']);
        }
    }

    // Handle new video file upload if provided
    if (isset($_FILES['video']) && $_FILES['video']['error'] === UPLOAD_ERR_OK) {
        $file = $_FILES['video'];
        
        // Validate file type
        $allowedTypes = ['video/mp4', 'video/avi', 'video/mov', 'video/wmv', 'video/webm'];
        if (!in_array($file['type'], $allowedTypes)) {
            throw new Exception('Invalid file type. Only MP4, AVI, MOV, WMV, and WebM are allowed.');
        }

        // Validate file size (100MB max)
        $maxSize = 100 * 1024 * 1024; // 100MB
        if ($file['size'] > $maxSize) {
            throw new Exception('File too large. Maximum size is 100MB.');
        }

        // Delete old video file if exists
        if (isset($existingData[$videoIndex]['videoUrl'])) {
            $oldVideoPath = '../' . $existingData[$videoIndex]['videoUrl'];
            if (file_exists($oldVideoPath)) {
                unlink($oldVideoPath);
            }
        }

        // Upload new video
        $uploadDir = '../uploads/videos/';
        $fileExtension = pathinfo($file['name'], PATHINFO_EXTENSION);
        $fileName = uniqid('video_') . '_' . time() . '.' . $fileExtension;
        $filePath = $uploadDir . $fileName;

        if (!move_uploaded_file($file['tmp_name'], $filePath)) {
            throw new Exception('Failed to save uploaded file');
        }

        $existingData[$videoIndex]['videoUrl'] = 'uploads/videos/' . $fileName;
        $existingData[$videoIndex]['fileName'] = $fileName;
        $existingData[$videoIndex]['fileSize'] = $file['size'];
    }

    // Save updated data
    if (!file_put_contents($dataFile, json_encode($existingData, JSON_PRETTY_PRINT))) {
        throw new Exception('Failed to save data');
    }

    echo json_encode([
        'success' => true,
        'message' => 'Video updated successfully',
        'data' => $existingData[$videoIndex]
    ]);

} catch (Exception $e) {
    http_response_code(400);
    echo json_encode([
        'success' => false,
        'error' => $e->getMessage()
    ]);
}

function generateYoutubeThumbnail($youtubeUrl) {
    // Extract video ID from YouTube URL
    preg_match('/(?:youtube\.com\/watch\?v=|youtu\.be\/)([^&\n?#]+)/', $youtubeUrl, $matches);
    if (isset($matches[1])) {
        return "https://img.youtube.com/vi/{$matches[1]}/maxresdefault.jpg";
    }
    return null;
}
?>