<?php
header('Content-Type: application/json');
header('Access-Control-Allow-Origin: *');
header('Access-Control-Allow-Methods: GET');

try {
    $membershipsFile = '../data/memberships.json';
    
    if (!file_exists($membershipsFile)) {
        echo json_encode([]);
        exit;
    }

    $memberships = json_decode(file_get_contents($membershipsFile), true) ?: [];
    
    // Sort by submission date (newest first)
    usort($memberships, function($a, $b) {
        return strtotime($b['submittedAt']) - strtotime($a['submittedAt']);
    });

    echo json_encode($memberships);

} catch (Exception $e) {
    http_response_code(500);
    echo json_encode(['error' => 'Server error: ' . $e->getMessage()]);
}
?>