<?php
header('Content-Type: application/json');
header('Access-Control-Allow-Origin: *');
header('Access-Control-Allow-Methods: GET');

try {
    $qrFile = '../data/qr_code.json';
    
    if (!file_exists($qrFile)) {
        echo json_encode([
            'success' => false,
            'message' => 'No QR code uploaded yet'
        ]);
        exit;
    }

    $qrData = json_decode(file_get_contents($qrFile), true);
    
    if (!$qrData) {
        throw new Exception('Invalid QR data');
    }

    // Check if QR image file still exists
    $imagePath = '../' . $qrData['path'];
    if (!file_exists($imagePath)) {
        throw new Exception('QR image file not found');
    }

    echo json_encode([
        'success' => true,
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