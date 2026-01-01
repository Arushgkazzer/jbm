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
    $input = json_decode(file_get_contents('php://input'), true);
    
    if (!isset($input['membershipId']) || !isset($input['action'])) {
        throw new Exception('Missing required parameters');
    }

    $membershipId = $input['membershipId'];
    $action = $input['action']; // 'accept' or 'reject'
    
    if (!in_array($action, ['accept', 'reject'])) {
        throw new Exception('Invalid action');
    }

    // Load memberships
    $membershipsFile = '../data/memberships.json';
    if (!file_exists($membershipsFile)) {
        throw new Exception('No memberships found');
    }

    $memberships = json_decode(file_get_contents($membershipsFile), true) ?: [];
    
    // Find and update the membership
    $membershipFound = false;
    $membershipData = null;
    
    for ($i = 0; $i < count($memberships); $i++) {
        if ($memberships[$i]['id'] === $membershipId) {
            $memberships[$i]['status'] = $action === 'accept' ? 'accepted' : 'rejected';
            $memberships[$i]['processedAt'] = date('Y-m-d H:i:s');
            $memberships[$i]['processedBy'] = 'admin'; // In real app, use actual admin ID
            $membershipData = $memberships[$i];
            $membershipFound = true;
            break;
        }
    }

    if (!$membershipFound) {
        throw new Exception('Membership not found');
    }

    // Save updated memberships
    if (!file_put_contents($membershipsFile, json_encode($memberships, JSON_PRETTY_PRINT))) {
        throw new Exception('Failed to update membership status');
    }

    // Return membership data for email generation
    echo json_encode([
        'success' => true,
        'message' => 'Membership ' . $action . 'ed successfully',
        'membershipData' => $membershipData
    ]);

} catch (Exception $e) {
    http_response_code(500);
    echo json_encode([
        'success' => false,
        'error' => $e->getMessage()
    ]);
}
?>