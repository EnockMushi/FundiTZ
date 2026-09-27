<?php
// api/tracking.php - Real-time GPS tracking for technicians
require_once __DIR__ . '/../includes/config.php';
require_once __DIR__ . '/../includes/helpers.php';

header('Content-Type: application/json');

$method = $_SERVER['REQUEST_METHOD'];
$action = isset($_GET['action']) ? $_GET['action'] : '';

if ($method === 'POST') {
    require_auth();
    $input = get_json_input();
    $action = $input['action'] ?? '';

    if ($action === 'update_location') {
        if ($_SESSION['role'] !== 'technician') {
            send_json(['success' => false, 'message' => 'Only technicians can update location'], 403);
        }

        $latitude = (float)($input['latitude'] ?? 0);
        $longitude = (float)($input['longitude'] ?? 0);
        $heading = (float)($input['heading'] ?? 0);
        $speed = (float)($input['speed'] ?? 0);
        $accuracy = (float)($input['accuracy'] ?? 0);

        if (!$latitude || !$longitude) {
            send_json(['success' => false, 'message' => 'Latitude and longitude required'], 400);
        }

        try {
            $stmt = $pdo->prepare("SELECT id FROM technician_locations WHERE technician_id = ?");
            $stmt->execute([$_SESSION['user_id']]);
            $existing = $stmt->fetch();

            if ($existing) {
                $stmt = $pdo->prepare("UPDATE technician_locations SET latitude = ?, longitude = ?, heading = ?, speed = ?, accuracy = ?, is_active = 1, updated_at = NOW() WHERE technician_id = ?");
                $stmt->execute([$latitude, $longitude, $heading, $speed, $accuracy, $_SESSION['user_id']]);
            } else {
                $stmt = $pdo->prepare("INSERT INTO technician_locations (technician_id, latitude, longitude, heading, speed, accuracy, is_active) VALUES (?, ?, ?, ?, ?, ?, 1)");
                $stmt->execute([$_SESSION['user_id'], $latitude, $longitude, $heading, $speed, $accuracy]);
            }

            send_json(['success' => true, 'message' => 'Location updated']);
        } catch (PDOException $e) {
            error_log('Tracking update error: ' . $e->getMessage());
            send_json(['success' => false, 'message' => 'Database error'], 500);
        }
    }

    elseif ($action === 'stop_tracking') {
        if ($_SESSION['role'] !== 'technician') {
            send_json(['success' => false, 'message' => 'Only technicians can stop tracking'], 403);
        }

        try {
            $pdo->prepare("UPDATE technician_locations SET is_active = 0 WHERE technician_id = ?")
                ->execute([$_SESSION['user_id']]);
            send_json(['success' => true, 'message' => 'Tracking stopped']);
        } catch (PDOException $e) {
            send_json(['success' => false, 'message' => 'Database error'], 500);
        }
    }

    else {
        send_json(['success' => false, 'message' => 'Invalid action'], 400);
    }
}

elseif ($method === 'GET') {
    $action = isset($_GET['action']) ? $_GET['action'] : '';

    if ($action === 'get_location') {
        $technician_id = isset($_GET['technician_id']) ? (int)$_GET['technician_id'] : 0;
        if ($technician_id <= 0) {
            send_json(['success' => false, 'message' => 'Technician ID required'], 400);
        }

        try {
            $stmt = $pdo->prepare("SELECT latitude, longitude, heading, speed, accuracy, is_active, updated_at FROM technician_locations WHERE technician_id = ? AND is_active = 1");
            $stmt->execute([$technician_id]);
            $location = $stmt->fetch();

            if ($location) {
                $stmt2 = $pdo->prepare("SELECT u.name, td.photo FROM users u LEFT JOIN technician_details td ON td.user_id = u.id WHERE u.id = ?");
                $stmt2->execute([$technician_id]);
                $tech = $stmt2->fetch();

                send_json(['success' => true, 'location' => $location, 'technician' => $tech]);
            } else {
                send_json(['success' => false, 'message' => 'Technician is not sharing location'], 404);
            }
        } catch (PDOException $e) {
            send_json(['success' => false, 'message' => 'Database error'], 500);
        }
    }

    elseif ($action === 'eta') {
        $technician_id = isset($_GET['technician_id']) ? (int)$_GET['technician_id'] : 0;
        $customer_lat = isset($_GET['customer_lat']) ? (float)$_GET['customer_lat'] : 0;
        $customer_lng = isset($_GET['customer_lng']) ? (float)$_GET['customer_lng'] : 0;

        if ($technician_id <= 0 || !$customer_lat || !$customer_lng) {
            send_json(['success' => false, 'message' => 'Technician ID and customer coordinates required'], 400);
        }

        try {
            $stmt = $pdo->prepare("SELECT latitude, longitude, speed FROM technician_locations WHERE technician_id = ? AND is_active = 1");
            $stmt->execute([$technician_id]);
            $loc = $stmt->fetch();

            if ($loc) {
                $lat1 = deg2rad($loc['latitude']);
                $lon1 = deg2rad($loc['longitude']);
                $lat2 = deg2rad($customer_lat);
                $lon2 = deg2rad($customer_lng);
                $dlat = $lat2 - $lat1;
                $dlon = $lon2 - $lon1;
                $a = sin($dlat/2)**2 + cos($lat1)*cos($lat2)*sin($dlon/2)**2;
                $c = 2 * atan2(sqrt($a), sqrt(1-$a));
                $distance = 6371 * $c;

                $speed = max($loc['speed'] ?? 30, 10);
                $eta_minutes = round(($distance / $speed) * 60);

                send_json(['success' => true, 'distance_km' => round($distance, 1), 'eta_minutes' => $eta_minutes, 'speed_kmh' => round($speed, 1)]);
            } else {
                send_json(['success' => false, 'message' => 'Location not available'], 404);
            }
        } catch (PDOException $e) {
            send_json(['success' => false, 'message' => 'Database error'], 500);
        }
    }

    elseif ($action === 'service_status') {
        $request_id = isset($_GET['request_id']) ? (int)$_GET['request_id'] : 0;
        if ($request_id <= 0) {
            send_json(['success' => false, 'message' => 'Request ID required'], 400);
        }

        try {
            $stmt = $pdo->prepare("
                SELECT sr.id, sr.status, sr.estimated_arrival, sr.actual_arrival, sr.technician_id,
                       u.name as technician_name, td.photo as technician_photo, td.phone as technician_phone
                FROM service_requests sr
                LEFT JOIN users u ON sr.technician_id = u.id
                LEFT JOIN technician_details td ON td.user_id = sr.technician_id
                WHERE sr.id = ?
            ");
            $stmt->execute([$request_id]);
            $request = $stmt->fetch();

            if ($request) {
                if ($request['technician_id']) {
                    $locStmt = $pdo->prepare("SELECT latitude, longitude, updated_at FROM technician_locations WHERE technician_id = ? AND is_active = 1");
                    $locStmt->execute([$request['technician_id']]);
                    $request['location'] = $locStmt->fetch();
                }
                send_json(['success' => true, 'request' => $request]);
            } else {
                send_json(['success' => false, 'message' => 'Request not found'], 404);
            }
        } catch (PDOException $e) {
            send_json(['success' => false, 'message' => 'Database error'], 500);
        }
    }

    else {
        send_json(['success' => false, 'message' => 'Invalid action'], 400);
    }
}

else {
    send_json(['success' => false, 'message' => 'Method not allowed'], 405);
}
