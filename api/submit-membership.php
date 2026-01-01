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
    // Create data directory if it doesn't exist
    $dataDir = '../data';
    if (!file_exists($dataDir)) {
        mkdir($dataDir, 0755, true);
    }

    // Handle file upload
    $paymentProofPath = null;
    if (isset($_FILES['paymentProof']) && $_FILES['paymentProof']['error'] === UPLOAD_ERR_OK) {
        $uploadDir = '../uploads/membership/';
        if (!file_exists($uploadDir)) {
            mkdir($uploadDir, 0755, true);
        }

        $fileExtension = pathinfo($_FILES['paymentProof']['name'], PATHINFO_EXTENSION);
        $fileName = 'payment_' . time() . '_' . uniqid() . '.' . $fileExtension;
        $uploadPath = $uploadDir . $fileName;

        if (move_uploaded_file($_FILES['paymentProof']['tmp_name'], $uploadPath)) {
            $paymentProofPath = 'uploads/membership/' . $fileName;
        }
    }

    // Prepare membership data
    $membershipData = [
        'id' => uniqid(),
        'aadhar' => $_POST['aadhar'] ?? '',
        'name' => $_POST['name'] ?? '',
        'phone' => $_POST['phone'] ?? '',
        'email' => $_POST['email'] ?? '',
        'paymentProof' => $paymentProofPath,
        'status' => 'pending',
        'submittedAt' => date('Y-m-d H:i:s'),
        'processedAt' => null,
        'processedBy' => null
    ];

    // Load existing memberships
    $membershipsFile = $dataDir . '/memberships.json';
    $memberships = [];
    if (file_exists($membershipsFile)) {
        $memberships = json_decode(file_get_contents($membershipsFile), true) ?: [];
    }

    // Add new membership
    $memberships[] = $membershipData;

    // Save to file
    if (file_put_contents($membershipsFile, json_encode($memberships, JSON_PRETTY_PRINT))) {
        echo json_encode([
            'success' => true,
            'message' => 'Membership application submitted successfully',
            'membershipId' => $membershipData['id']
        ]);
    } else {
        throw new Exception('Failed to save membership data');
    }

} catch (Exception $e) {
    http_response_code(500);
    echo json_encode([
        'success' => false,
        'error' => 'Server error: ' . $e->getMessage()
    ]);
}
?>