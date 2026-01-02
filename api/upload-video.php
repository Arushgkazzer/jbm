<?php
header('Content-Type: application/json');
header('Access-Control-Allow-Origin: *');
header('Access-Control-Allow-Methods: POST');
header('Access-Control-Allow-Headers: Content-Type');

// Enable error reporting for debugging
error_reporting(E_ALL);
ini_set('display_errors', 0);

// Create necessary directories if they don't exist
$uploadDir = '../uploads/videos/';
$dataDir = '../data/';

if (!file_exists($uploadDir)) {
    mkdir($uploadDir, 0755, true);
}

if (!file_exists($dataDir)) {
    mkdir($dataDir, 0755, true);
}

// Initialize JSON file if it doesn't exist
$dataFile = $dataDir . 'video_gallery.json';
if (!file_exists($dataFile)) {
    file_put_contents($dataFile, '[]');
}

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    http_response_code(405);
    echo json_encode(['error' => 'Method not allowed']);
    exit;
}

try {
    // Prepare data with default values for optional fields
    $videoData = [
        'id' => uniqid(),
        'title' => !empty($_POST['title']) ? htmlspecialchars($_POST['title']) : 'Untitled Video',
        'date' => !empty($_POST['date']) ? $_POST['date'] : date('Y-m-d'),
        'description' => !empty($_POST['description']) ? htmlspecialchars($_POST['description']) : '',
        'duration' => isset($_POST['duration']) ? htmlspecialchars($_POST['duration']) : '',
        'uploadDate' => date('Y-m-d H:i:s')
    ];

    // Handle YouTube URL
    if (!empty($_POST['youtube_url'])) {
        $videoData['youtubeUrl'] = $_POST['youtube_url'];
        $videoData['thumbnailUrl'] = generateYoutubeThumbnail($_POST['youtube_url']);
    }

    // Handle file upload (optional if YouTube URL is provided)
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

        // Generate unique filename
        $fileExtension = pathinfo($file['name'], PATHINFO_EXTENSION);
        $fileName = uniqid('video_') . '_' . time() . '.' . $fileExtension;
        $filePath = $uploadDir . $fileName;

        // Move uploaded file
        if (!move_uploaded_file($file['tmp_name'], $filePath)) {
            throw new Exception('Failed to save uploaded file');
        }

        $videoData['videoUrl'] = 'uploads/videos/' . $fileName;
        $videoData['fileName'] = $fileName;
        $videoData['fileSize'] = $file['size'];
    }

    // Ensure we have either YouTube URL or uploaded file
    if (empty($videoData['youtubeUrl']) && empty($videoData['videoUrl'])) {
        throw new Exception('Please provide either a YouTube URL or upload a video file');
    }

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
    $existingData[] = $videoData;

    // Save updated data
    $result = file_put_contents($dataFile, json_encode($existingData, JSON_PRETTY_PRINT));
    if ($result === false) {
        throw new Exception('Failed to save data - check file permissions');
    }

    // Return success response
    echo json_encode([
        'success' => true,
        'message' => 'Video uploaded successfully',
        'data' => $videoData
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