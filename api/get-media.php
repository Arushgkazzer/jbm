<?php
header('Content-Type: application/json');
header('Access-Control-Allow-Origin: *');
header('Access-Control-Allow-Methods: GET');

$dataFile = '../data/media_gallery.json';

try {
    if (!file_exists($dataFile)) {
        echo json_encode([]);
        exit;
    }

    $data = file_get_contents($dataFile);
    $mediaData = json_decode($data, true);

    if ($mediaData === null) {
        throw new Exception('Invalid data format');
    }

    // Sort by date (newest first)
    usort($mediaData, function($a, $b) {
        return strtotime($b['date']) - strtotime($a['date']);
    });

    echo json_encode($mediaData);

} catch (Exception $e) {
    http_response_code(500);
    echo json_encode([
        'error' => 'Failed to load media data: ' . $e->getMessage()
    ]);
}
?>