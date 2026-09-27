<?php
// api/reviews.php - Ratings & Reviews API
require_once __DIR__ . '/../includes/config.php';
require_once __DIR__ . '/../includes/helpers.php';

header('Content-Type: application/json');

$method = $_SERVER['REQUEST_METHOD'];
$action = isset($_GET['action']) ? $_GET['action'] : '';

if ($method === 'POST') {
    $input = get_json_input();
    $action = $input['action'] ?? '';

    if ($action === 'create') {
        require_auth();
        if ($_SESSION['role'] !== 'customer') {
            send_json(['success' => false, 'message' => 'Only customers can leave reviews'], 403);
        }

        $technician_id = (int)($input['technician_id'] ?? 0);
        $service_request_id = (int)($input['service_request_id'] ?? 0);
        $rating = (int)($input['rating'] ?? 0);
        $comment = trim($input['comment'] ?? '');

        if ($technician_id <= 0 || $rating < 1 || $rating > 5) {
            send_json(['success' => false, 'message' => 'Valid technician ID and rating (1-5) required'], 400);
        }

        try {
            if ($service_request_id > 0) {
                $stmt = $pdo->prepare("SELECT id FROM service_requests WHERE id = ? AND customer_id = ? AND technician_id = ? AND status = 'completed'");
                $stmt->execute([$service_request_id, $_SESSION['user_id'], $technician_id]);
                if (!$stmt->fetch()) {
                    send_json(['success' => false, 'message' => 'You can only review completed services with this technician'], 400);
                }
            }

            $stmt = $pdo->prepare("SELECT id FROM reviews WHERE customer_id = ? AND technician_id = ? AND service_request_id = ?");
            $stmt->execute([$_SESSION['user_id'], $technician_id, $service_request_id]);
            if ($stmt->fetch()) {
                send_json(['success' => false, 'message' => 'You have already reviewed this service'], 400);
            }

            $stmt = $pdo->prepare("INSERT INTO reviews (customer_id, technician_id, service_request_id, rating, comment) VALUES (?, ?, ?, ?, ?)");
            $stmt->execute([$_SESSION['user_id'], $technician_id, $service_request_id ?: null, $rating, $comment]);

            $avgStmt = $pdo->prepare("SELECT AVG(rating) as avg_rating FROM reviews WHERE technician_id = ?");
            $avgStmt->execute([$technician_id]);
            $avg = $avgStmt->fetch();
            $updateStmt = $pdo->prepare("UPDATE technician_details SET rating = ? WHERE user_id = ?");
            $updateStmt->execute([round($avg['avg_rating'], 2), $technician_id]);

            create_notification($pdo, $technician_id, 'Umepokea tathmini mpya ya nyota ' . $rating . '!', 'success');
            log_activity($pdo, $_SESSION['user_id'], 'create_review', "Reviewed technician $technician_id with $rating stars");

            send_json(['success' => true, 'message' => 'Review submitted successfully']);
        } catch (PDOException $e) {
            error_log('Review create error: ' . $e->getMessage());
            send_json(['success' => false, 'message' => 'Database error'], 500);
        }
    }

    elseif ($action === 'delete') {
        require_auth();
        $review_id = (int)($input['review_id'] ?? 0);

        try {
            $stmt = $pdo->prepare("SELECT id, technician_id FROM reviews WHERE id = ? AND customer_id = ?");
            $stmt->execute([$review_id, $_SESSION['user_id']]);
            $review = $stmt->fetch();
            if (!$review) {
                send_json(['success' => false, 'message' => 'Review not found or not yours'], 404);
            }

            $pdo->prepare("DELETE FROM reviews WHERE id = ?")->execute([$review_id]);

            $avgStmt = $pdo->prepare("SELECT COALESCE(AVG(rating), 0) FROM reviews WHERE technician_id = ?");
            $avgStmt->execute([$review['technician_id']]);
            $updateStmt = $pdo->prepare("UPDATE technician_details SET rating = ? WHERE user_id = ?");
            $updateStmt->execute([round($avgStmt->fetchColumn(), 2), $review['technician_id']]);

            send_json(['success' => true, 'message' => 'Review deleted']);
        } catch (PDOException $e) {
            send_json(['success' => false, 'message' => 'Database error'], 500);
        }
    }

    else {
        send_json(['success' => false, 'message' => 'Invalid action'], 400);
    }
}

elseif ($method === 'GET') {
    $technician_id = isset($_GET['technician_id']) ? (int)$_GET['technician_id'] : 0;

    if ($action === 'list' && $technician_id > 0) {
        try {
            $stmt = $pdo->prepare("
                SELECT r.id, r.rating, r.comment, r.created_at, u.name as customer_name, u.avatar as customer_avatar
                FROM reviews r
                JOIN users u ON r.customer_id = u.id
                WHERE r.technician_id = ?
                ORDER BY r.created_at DESC
            ");
            $stmt->execute([$technician_id]);
            $reviews = $stmt->fetchAll(PDO::FETCH_ASSOC);

            $avgStmt = $pdo->prepare("SELECT AVG(rating) as avg_rating, COUNT(*) as total FROM reviews WHERE technician_id = ?");
            $avgStmt->execute([$technician_id]);
            $stats = $avgStmt->fetch();

            send_json(['success' => true, 'reviews' => $reviews, 'stats' => [
                'average' => round($stats['avg_rating'] ?? 0, 1),
                'total' => (int)($stats['total'] ?? 0)
            ]]);
        } catch (PDOException $e) {
            send_json(['success' => false, 'message' => 'Database error'], 500);
        }
    }

    elseif ($action === 'my_reviews') {
        require_auth();
        try {
            $stmt = $pdo->prepare("
                SELECT r.*, u.name as technician_name, t.photo as technician_photo
                FROM reviews r
                JOIN users u ON r.technician_id = u.id
                LEFT JOIN technician_details t ON t.user_id = r.technician_id
                WHERE r.customer_id = ?
                ORDER BY r.created_at DESC
            ");
            $stmt->execute([$_SESSION['user_id']]);
            send_json(['success' => true, 'reviews' => $stmt->fetchAll(PDO::FETCH_ASSOC)]);
        } catch (PDOException $e) {
            send_json(['success' => false, 'message' => 'Database error'], 500);
        }
    }

    elseif ($action === 'pending_review') {
        require_auth();
        try {
            $stmt = $pdo->prepare("
                SELECT sr.id as request_id, sr.category, sr.completed_at, u.id as technician_id, u.name as technician_name
                FROM service_requests sr
                JOIN users u ON sr.technician_id = u.id
                WHERE sr.customer_id = ? AND sr.status = 'completed'
                AND sr.technician_id IS NOT NULL
                AND sr.id NOT IN (SELECT service_request_id FROM reviews WHERE customer_id = ? AND service_request_id IS NOT NULL)
                ORDER BY sr.completed_at DESC
            ");
            $stmt->execute([$_SESSION['user_id'], $_SESSION['user_id']]);
            send_json(['success' => true, 'requests' => $stmt->fetchAll(PDO::FETCH_ASSOC)]);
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
