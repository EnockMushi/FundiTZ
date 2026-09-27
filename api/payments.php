<?php
// api/payments.php - M-Pesa payment management
require_once __DIR__ . '/../includes/config.php';
require_once __DIR__ . '/../includes/helpers.php';
require_once __DIR__ . '/../mpesa/mpesa_skeleton.php';

header('Content-Type: application/json');

$method = $_SERVER['REQUEST_METHOD'];
$action = isset($_GET['action']) ? $_GET['action'] : '';

if ($method === 'POST') {
    $input = get_json_input();
    $action = $input['action'] ?? '';

    if ($action === 'initiate') {
        require_auth();
        $phone = $input['phone'] ?? '';
        $amount = (float)($input['amount'] ?? 0);
        $service_request_id = isset($input['service_request_id']) ? (int)$input['service_request_id'] : null;
        $description = $input['description'] ?? 'Payment for service';

        if (empty($phone) || $amount <= 0) {
            send_json(['success' => false, 'message' => 'Phone number and valid amount required'], 400);
        }

        try {
            $reference = 'FUNDI-' . strtoupper(uniqid());

            $stmt = $pdo->prepare("INSERT INTO payments (user_id, service_request_id, phone, amount, reference, description, status) VALUES (?, ?, ?, ?, ?, ?, 'pending')");
            $stmt->execute([$_SESSION['user_id'], $service_request_id, $phone, $amount, $reference, $description]);
            $payment_id = $pdo->lastInsertId();

            $mpesa = mpesa_initiate_payment($phone, $amount, $reference);

            if ($mpesa['status'] === 'initiated') {
                $updateStmt = $pdo->prepare("UPDATE payments SET mpesa_merchant_request_id = ?, status = 'pending' WHERE id = ?");
                $updateStmt->execute([$mpesa['merchant_request_id'] ?? null, $payment_id]);
                log_activity($pdo, $_SESSION['user_id'], 'payment_initiated', "Payment $reference for TZS $amount");
                send_json(['success' => true, 'message' => $mpesa['message'], 'payment_id' => $payment_id, 'reference' => $reference]);
            } else {
                $pdo->prepare("UPDATE payments SET status = 'failed' WHERE id = ?")->execute([$payment_id]);
                send_json(['success' => false, 'message' => $mpesa['message']], 400);
            }
        } catch (PDOException $e) {
            error_log('Payment initiate error: ' . $e->getMessage());
            send_json(['success' => false, 'message' => 'Database error'], 500);
        }
    }

    elseif ($action === 'mpesa_callback') {
        $mpesaResponse = mpesa_handle_callback();
        $body = file_get_contents('php://input');
        $data = json_decode($body, true);

        if ($data && isset($data['Body']['stkCallback']['MerchantRequestID'])) {
            $cb = $data['Body']['stkCallback'];
            $merchantReqId = $cb['MerchantRequestID'];
            $resultCode = $cb['ResultCode'] ?? 1;

            try {
                $stmt = $pdo->prepare("SELECT id, reference FROM payments WHERE mpesa_merchant_request_id = ?");
                $stmt->execute([$merchantReqId]);
                $payment = $stmt->fetch();

                if ($payment) {
                    if ($resultCode == 0) {
                        $receipt = $cb['CallbackMetadata']['Item'][1]['Value'] ?? null;
                        $stmt = $pdo->prepare("UPDATE payments SET status = 'completed', mpesa_receipt = ?, mpesa_checkout_request_id = ? WHERE id = ?");
                        $stmt->execute([$receipt, $cb['CheckoutRequestID'] ?? null, $payment['id']]);

                        $stmt = $pdo->prepare("SELECT service_request_id FROM payments WHERE id = ?");
                        $stmt->execute([$payment['id']]);
                        $p = $stmt->fetch();
                        if ($p && $p['service_request_id']) {
                            $stmt = $pdo->prepare("UPDATE service_requests SET status = 'approved' WHERE id = ? AND status = 'pending'");
                            $stmt->execute([$p['service_request_id']]);
                        }

                        log_activity($pdo, 0, 'payment_completed', "Payment {$payment['reference']} completed. Receipt: $receipt");
                    } else {
                        $stmt = $pdo->prepare("UPDATE payments SET status = 'failed' WHERE id = ?");
                        $stmt->execute([$payment['id']]);
                    }
                }
            } catch (PDOException $e) {
                error_log('M-Pesa callback error: ' . $e->getMessage());
            }
        }

        http_response_code(200);
        echo json_encode(['ResultCode' => 0, 'ResultDesc' => 'Success']);
        exit;
    }

    elseif ($action === 'status') {
        require_auth();
        $payment_id = (int)($input['payment_id'] ?? 0);
        $reference = $input['reference'] ?? '';

        try {
            if ($payment_id) {
                $stmt = $pdo->prepare("SELECT * FROM payments WHERE id = ? AND user_id = ?");
                $stmt->execute([$payment_id, $_SESSION['user_id']]);
            } elseif ($reference) {
                $stmt = $pdo->prepare("SELECT * FROM payments WHERE reference = ? AND user_id = ?");
                $stmt->execute([$reference, $_SESSION['user_id']]);
            } else {
                send_json(['success' => false, 'message' => 'Payment ID or reference required'], 400);
            }
            $payment = $stmt->fetch();
            if ($payment) {
                send_json(['success' => true, 'payment' => $payment]);
            } else {
                send_json(['success' => false, 'message' => 'Payment not found'], 404);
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

    if ($action === 'history') {
        try {
            if ($_SESSION['role'] === 'admin') {
                $stmt = $pdo->query("SELECT p.*, u.name as user_name FROM payments p JOIN users u ON p.user_id = u.id ORDER BY p.created_at DESC LIMIT 100");
            } else {
                $stmt = $pdo->prepare("SELECT * FROM payments WHERE user_id = ? ORDER BY created_at DESC LIMIT 50");
                $stmt->execute([$_SESSION['user_id']]);
            }
            send_json(['success' => true, 'payments' => $stmt->fetchAll(PDO::FETCH_ASSOC)]);
        } catch (PDOException $e) {
            send_json(['success' => false, 'message' => 'Database error'], 500);
        }
    }

    elseif ($action === 'pending') {
        try {
            $stmt = $pdo->prepare("SELECT COUNT(*) FROM payments WHERE user_id = ? AND status = 'pending'");
            $stmt->execute([$_SESSION['user_id']]);
            send_json(['success' => true, 'count' => (int)$stmt->fetchColumn()]);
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
