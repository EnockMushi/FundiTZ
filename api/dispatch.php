<?php
// api/dispatch.php - Instant booking & dispatch (nearest technician)
require_once __DIR__ . '/../includes/config.php';
require_once __DIR__ . '/../includes/helpers.php';

header('Content-Type: application/json');

$method = $_SERVER['REQUEST_METHOD'];
$action = isset($_GET['action']) ? $_GET['action'] : '';

if ($method === 'POST') {
    $input = get_json_input();
    $action = $input['action'] ?? '';

    if ($action === 'find_nearest') {
        $latitude = (float)($input['latitude'] ?? 0);
        $longitude = (float)($input['longitude'] ?? 0);
        $category = $input['category'] ?? '';
        $max_radius = (int)($input['radius'] ?? 50);

        if (!$latitude || !$longitude) {
            send_json(['success' => false, 'message' => 'Latitude and longitude required'], 400);
        }

        try {
            $sql = "
                SELECT u.id, u.name, td.profession, td.location, td.rating, td.jobs_completed, td.photo,
                       td.latitude, td.longitude, td.is_available, td.service_radius,
                       (6371 * ACOS(COS(RADIANS(?)) * COS(RADIANS(td.latitude)) * COS(RADIANS(td.longitude) - RADIANS(?)) + SIN(RADIANS(?)) * SIN(RADIANS(td.latitude)))) AS distance
                FROM technician_details td
                JOIN users u ON td.user_id = u.id
                WHERE td.status = 'approved' AND td.is_available = 1
            ";
            $params = [$latitude, $longitude, $latitude];

            if (!empty($category)) {
                $sql .= " AND (td.profession LIKE ? OR td.category LIKE ?)";
                $params[] = "%$category%";
                $params[] = "%$category%";
            }

            $sql .= " HAVING distance <= ? OR distance IS NULL ORDER BY distance ASC LIMIT 10";
            $params[] = $max_radius;

            $stmt = $pdo->prepare($sql);
            $stmt->execute($params);
            $technicians = $stmt->fetchAll(PDO::FETCH_ASSOC);

            if (empty($technicians)) {
                $stmt = $pdo->query("
                    SELECT u.id, u.name, td.profession, td.location, td.rating, td.jobs_completed, td.photo, td.is_available
                    FROM technician_details td
                    JOIN users u ON td.user_id = u.id
                    WHERE td.status = 'approved'
                    ORDER BY td.rating DESC LIMIT 5
                ");
                $technicians = $stmt->fetchAll(PDO::FETCH_ASSOC);
                send_json(['success' => true, 'technicians' => $technicians, 'nearby' => false, 'message' => 'No technicians found nearby. Showing top-rated instead.']);
            } else {
                send_json(['success' => true, 'technicians' => $technicians, 'nearby' => true]);
            }
        } catch (PDOException $e) {
            error_log('Dispatch find_nearest error: ' . $e->getMessage());
            send_json(['success' => false, 'message' => 'Database error'], 500);
        }
    }

    elseif ($action === 'auto_assign') {
        require_auth();
        $request_id = (int)($input['request_id'] ?? 0);
        $latitude = (float)($input['latitude'] ?? 0);
        $longitude = (float)($input['longitude'] ?? 0);
        $category = $input['category'] ?? '';

        if (!$request_id || !$latitude || !$longitude) {
            send_json(['success' => false, 'message' => 'Request ID, latitude, and longitude required'], 400);
        }

        try {
            $stmt = $pdo->prepare("
                SELECT td.user_id,
                       (6371 * ACOS(COS(RADIANS(?)) * COS(RADIANS(td.latitude)) * COS(RADIANS(td.longitude) - RADIANS(?)) + SIN(RADIANS(?)) * SIN(RADIANS(td.latitude)))) AS distance
                FROM technician_details td
                WHERE td.status = 'approved' AND td.is_available = 1
                AND (td.profession LIKE ? OR td.category LIKE ?)
                HAVING distance <= td.service_radius
                ORDER BY distance ASC, td.rating DESC
                LIMIT 1
            ");
            $stmt->execute([$latitude, $longitude, $latitude, "%$category%", "%$category%"]);
            $nearest = $stmt->fetch();

            if ($nearest) {
                $pdo->prepare("UPDATE service_requests SET technician_id = ?, status = 'assigned' WHERE id = ?")
                    ->execute([$nearest['user_id'], $request_id]);
                $pdo->prepare("UPDATE technician_details SET is_available = 0 WHERE user_id = ?")
                    ->execute([$nearest['user_id']]);

                $dist = round($nearest['distance'], 1);
                create_notification($pdo, $nearest['user_id'], "Umepewa ombi la huduma jipya (ID: $request_id). Umbali: $dist km.", 'info');

                log_activity($pdo, $_SESSION['user_id'], 'dispatch_auto_assign', "Request $request_id auto-assigned to technician {$nearest['user_id']} ($dist km)");

                send_json(['success' => true, 'message' => "Technician assigned (distance: $dist km)", 'technician_id' => (int)$nearest['user_id'], 'distance' => $dist]);
            } else {
                send_json(['success' => false, 'message' => 'No available technicians found nearby. Your request has been opened for all technicians.', 'open' => true]);
            }
        } catch (PDOException $e) {
            error_log('Dispatch auto_assign error: ' . $e->getMessage());
            send_json(['success' => false, 'message' => 'Database error'], 500);
        }
    }

    elseif ($action === 'toggle_availability') {
        require_auth();
        if ($_SESSION['role'] !== 'technician') {
            send_json(['success' => false, 'message' => 'Only technicians can toggle availability'], 403);
        }

        $available = isset($input['available']) ? (int)$input['available'] : null;
        $latitude = isset($input['latitude']) ? (float)$input['latitude'] : null;
        $longitude = isset($input['longitude']) ? (float)$input['longitude'] : null;

        try {
            if ($available !== null) {
                $pdo->prepare("UPDATE technician_details SET is_available = ? WHERE user_id = ?")
                    ->execute([$available, $_SESSION['user_id']]);

                if ($latitude && $longitude) {
                    $pdo->prepare("UPDATE technician_details SET latitude = ?, longitude = ? WHERE user_id = ?")
                        ->execute([$latitude, $longitude, $_SESSION['user_id']]);
                }

                $statusText = $available ? 'available' : 'unavailable';
                send_json(['success' => true, 'message' => "You are now $statusText for new jobs"]);
            } else {
                $stmt = $pdo->prepare("SELECT is_available FROM technician_details WHERE user_id = ?");
                $stmt->execute([$_SESSION['user_id']]);
                $current = $stmt->fetch();
                send_json(['success' => true, 'is_available' => (int)($current['is_available'] ?? 0)]);
            }
        } catch (PDOException $e) {
            send_json(['success' => false, 'message' => 'Database error'], 500);
        }
    }

    else {
        send_json(['success' => false, 'message' => 'Invalid action'], 400);
    }
}

elseif ($method === 'GET') {
    require_auth();

    if ($action === 'available_techs') {
        $category = isset($_GET['category']) ? $_GET['category'] : '';
        try {
            $sql = "SELECT u.id, u.name, td.profession, td.location, td.rating, td.jobs_completed, td.photo, td.is_available
                    FROM technician_details td JOIN users u ON td.user_id = u.id
                    WHERE td.status = 'approved'";
            if (!empty($category)) {
                $sql .= " AND (td.profession LIKE ? OR td.category LIKE ?)";
                $params = ["%$category%", "%$category%"];
                $stmt = $pdo->prepare($sql);
                $stmt->execute($params);
            } else {
                $stmt = $pdo->query($sql);
            }
            send_json(['success' => true, 'technicians' => $stmt->fetchAll(PDO::FETCH_ASSOC)]);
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
