<?php
ini_set('display_errors', '0');
ini_set('log_errors', '1');

require_once __DIR__ . '/config/session.php';
header('Content-Type: application/json; charset=utf-8');
header('X-Content-Type-Options: nosniff');
require_once __DIR__ . '/config/db.php';

function jsonOut(array $payload, int $statusCode = 200): void {
    http_response_code($statusCode);
    echo json_encode($payload);
    exit;
}

function readJsonInput(): array {
    $raw = file_get_contents('php://input');
    if ($raw === false || trim($raw) === '') {
        return [];
    }
    $decoded = json_decode($raw, true);
    return is_array($decoded) ? $decoded : [];
}

function isAdminAuthenticated(): bool {
    return isset($_SESSION['admin_id']) && !empty($_SESSION['admin_id']);
}

function requireAdmin(): void {
    if (!isAdminAuthenticated()) {
        jsonOut([
            'status' => 'error',
            'message' => 'Unauthorized. Please log in.'
        ], 401);
    }
}

function requirePost(): void {
    if (($_SERVER['REQUEST_METHOD'] ?? 'GET') !== 'POST') {
        jsonOut([
            'status' => 'error',
            'message' => 'Invalid request method. POST is required.'
        ], 405);
    }
}

function requireCsrf(?array $jsonBody = null): void {
    if (!verifyCsrfToken($jsonBody)) {
        jsonOut([
            'status' => 'error',
            'message' => 'Security token expired or invalid. Please refresh the page and try again.'
        ], 403);
    }
}

function currentAdminActor(): string {
    return !empty($_SESSION['admin_username']) ? (string)$_SESSION['admin_username'] : 'ADMIN';
}

function logAction(PDO $pdo, string $actor, string $action, string $entity, string $details): void {
    try {
        $timestamp = date('Y-m-d H:i:s');
        $stmt = $pdo->prepare(
            "INSERT INTO activity_logs (timestamp, created_at, actor, action, entity, details)
             VALUES (?, ?, ?, ?, ?, ?)"
        );
        $stmt->execute([$timestamp, $timestamp, $actor, $action, $entity, $details]);
    } catch (Throwable $e) {
        error_log('AMEXO logAction error: ' . $e->getMessage());
    }
}

function strLenUtf8(string $value): int {
    return function_exists('mb_strlen') ? mb_strlen($value, 'UTF-8') : strlen($value);
}

function getActiveLottery(PDO $pdo): ?array {
    $stmt = $pdo->query(
        "SELECT lottery_id, lottery_code, title_en, title_am, ticket_price, total_tickets, status
         FROM lotteries
         WHERE status = 'active'
         ORDER BY lottery_id DESC
         LIMIT 1"
    );
    $row = $stmt->fetch(PDO::FETCH_ASSOC);
    return $row ?: null;
}

function parseTicketNumbers(string $raw): array {
    $matches = [];
    if (strpos($raw, '#') !== false) {
        preg_match_all('/#\s*(\d+)/', $raw, $matches);
    } else {
        preg_match_all('/\b(\d+)\b/', $raw, $matches);
    }
    $result = [];
    foreach ($matches[1] ?? [] as $num) {
        $n = (int)$num;
        if ($n >= 1 && $n <= 3000) {
            $result[$n] = $n;
        }
    }
    return array_values($result);
}

function findTicketOwner(PDO $pdo, int $lotteryId, int $winnerNum): ?array {
    $stmt = $pdo->prepare(
        "SELECT customer_name, phone_number, bank_provider, transaction_id, tickets
         FROM booking_requests
         WHERE lottery_id = ? AND LOWER(status) = 'approved'
         ORDER BY booking_id DESC"
    );
    $stmt->execute([$lotteryId]);
    while ($row = $stmt->fetch(PDO::FETCH_ASSOC)) {
        if (in_array($winnerNum, parseTicketNumbers((string)($row['tickets'] ?? '')), true)) {
            return $row;
        }
    }
    return null;
}

function getApprovedBookedTickets(PDO $pdo, int $lotteryId): array {
    $approved = [];
    $stmt = $pdo->prepare("SELECT tickets FROM booking_requests WHERE lottery_id = ? AND LOWER(status) = 'approved'");
    $stmt->execute([$lotteryId]);
    while ($row = $stmt->fetch(PDO::FETCH_ASSOC)) {
        foreach (parseTicketNumbers((string)($row['tickets'] ?? '')) as $n) {
            $approved[$n] = true;
        }
    }
    $stmtT = $pdo->prepare("SELECT ticket_number FROM tickets WHERE lottery_id = ? AND LOWER(status) IN ('booked', 'sold', 'winner')");
    $stmtT->execute([$lotteryId]);
    foreach ($stmtT->fetchAll(PDO::FETCH_COLUMN) as $num) {
        $n = (int)$num;
        if ($n >= 1 && $n <= 3000) {
            $approved[$n] = true;
        }
    }
    return array_keys($approved);
}

function getProofDirectory(): string {
    return dirname(dirname(__DIR__)) . DIRECTORY_SEPARATOR . 'private' . DIRECTORY_SEPARATOR . 'amexo-payment-proofs';
}

function ensureProofDirectory(): ?string {
    $dir = getProofDirectory();
    if (!is_dir($dir) && !mkdir($dir, 0700, true) && !is_dir($dir)) {
        return null;
    }
    $htaccess = $dir . DIRECTORY_SEPARATOR . '.htaccess';
    if (!is_file($htaccess)) {
        @file_put_contents($htaccess, "Require all denied\n");
    }
    return $dir;
}

$action = (string)($_GET['action'] ?? ($_POST['action'] ?? ''));

try {
    switch ($action) {
        case 'login':
            requirePost();
            $now = time();
            if (!empty($_SESSION['login_lock_until']) && $now < (int)$_SESSION['login_lock_until']) {
                $wait = (int)$_SESSION['login_lock_until'] - $now;
                jsonOut([
                    'status' => 'error',
                    'message' => "Too many failed attempts. Try again in {$wait} seconds."
                ], 429);
            }

            $data = readJsonInput();
            $user = trim((string)($data['username'] ?? ''));
            $pass = (string)($data['password'] ?? '');

            if ($user === '' || $pass === '') {
                jsonOut(['status' => 'error', 'message' => 'Username and password are required.'], 400);
            }

            $stmt = $pdo->prepare("SELECT admin_id, username, full_name, role, password, password_hash FROM admins WHERE username = ? LIMIT 1");
            $stmt->execute([$user]);
            $admin = $stmt->fetch();

            $storedHash = '';
            if ($admin) {
                $storedHash = !empty($admin['password']) ? (string)$admin['password'] : (string)($admin['password_hash'] ?? '');
            }

            if ($admin && $storedHash !== '' && password_verify($pass, $storedHash)) {
                session_regenerate_id(true);
                $_SESSION['admin_id'] = (int)$admin['admin_id'];
                $_SESSION['admin_username'] = (string)$admin['username'];
                $_SESSION['admin_role'] = (string)($admin['role'] ?? 'admin');
                unset($_SESSION['login_attempts'], $_SESSION['login_lock_until']);
                $csrf = getCsrfToken();
                logAction($pdo, (string)$admin['username'], 'ADMIN_LOGIN', 'ADMIN', 'Admin logged into control panel');
                jsonOut([
                    'status' => 'success',
                    'message' => 'Login successful',
                    'username' => $admin['username'],
                    'csrf_token' => $csrf
                ]);
            } else {
                $attempts = (int)($_SESSION['login_attempts'] ?? 0) + 1;
                $_SESSION['login_attempts'] = $attempts;
                if ($attempts >= 5) {
                    $_SESSION['login_lock_until'] = $now + 300;
                    $_SESSION['login_attempts'] = 0;
                }
                jsonOut(['status' => 'error', 'message' => 'Invalid credentials.'], 401);
            }
            break;

        case 'logout':
            if (isAdminAuthenticated()) {
                logAction($pdo, currentAdminActor(), 'ADMIN_LOGOUT', 'ADMIN', 'Admin logged out');
            }
            $_SESSION = [];
            if (ini_get('session.use_cookies')) {
                $params = session_get_cookie_params();
                setcookie(
                    session_name(),
                    '',
                    time() - 42000,
                    $params['path'],
                    $params['domain'],
                    $params['secure'],
                    $params['httponly']
                );
            }
            session_destroy();

            $accept = strtolower((string)($_SERVER['HTTP_ACCEPT'] ?? ''));
            if (strpos($accept, 'application/json') !== false) {
                jsonOut(['status' => 'success', 'message' => 'Logged out successfully.']);
            }
            header('Location: admin.html');
            exit;

        case 'get_state':
            $isAdmin = isAdminAuthenticated();
            $activeLottery = getActiveLottery($pdo);
            $lotteryId = $activeLottery ? (int)$activeLottery['lottery_id'] : 1;

            $stmtT = $pdo->prepare(
                "SELECT ticket_number, status
                 FROM tickets
                 WHERE lottery_id = ?
                 ORDER BY ticket_number ASC"
            );
            $stmtT->execute([$lotteryId]);
            $tickets = $stmtT->fetchAll(PDO::FETCH_ASSOC);

            $bookings = [];
            $logs = [];
            $lotteries = [];
            $adminsList = [];
            $customerCount = 0;

            if ($isAdmin) {
                $bookings = $pdo->query(
                    "SELECT booking_id, ref_code, customer_name, phone_number, address, tickets,
                            customer_id, lottery_id, total_amount, bank_provider, transaction_id, status, created_at
                     FROM booking_requests
                     ORDER BY booking_id DESC"
                )->fetchAll(PDO::FETCH_ASSOC);

                $logs = $pdo->query(
                    "SELECT log_id, created_at, actor, action, entity, details
                     FROM activity_logs
                     ORDER BY log_id DESC
                     LIMIT 200"
                )->fetchAll(PDO::FETCH_ASSOC);

                $lotteries = $pdo->query(
                    "SELECT lottery_id, lottery_code, title_en, title_am, ticket_price, total_tickets, status, created_at
                     FROM lotteries
                     ORDER BY lottery_id DESC"
                )->fetchAll(PDO::FETCH_ASSOC);

                $adminsList = $pdo->query(
                    "SELECT admin_id, username, full_name, role, created_at
                     FROM admins
                     ORDER BY admin_id ASC"
                )->fetchAll(PDO::FETCH_ASSOC);

                $customerCount = (int)$pdo->query("SELECT COUNT(*) FROM customers")->fetchColumn();
            }

            $prizes = $pdo->query("SELECT prize_id, prize_name, prize_description, created_at FROM campaign_prizes ORDER BY prize_id ASC")->fetchAll(PDO::FETCH_ASSOC);
            $rankedTypes = $pdo->query("SELECT id, rank_title, prize_item, winner_ticket, winner_name, updated_at FROM ranked_prize_types ORDER BY id ASC")->fetchAll(PDO::FETCH_ASSOC);

            if ($isAdmin) {
                $winners = $pdo->query(
                    "SELECT winner_id, prize_name, rank_position, ticket_number, winner_name, phone_number, drawn_at
                     FROM ranked_winners
                     ORDER BY winner_id DESC"
                )->fetchAll(PDO::FETCH_ASSOC);
            } else {
                $winners = $pdo->query(
                    "SELECT winner_id, prize_name, rank_position, ticket_number, winner_name, drawn_at
                     FROM ranked_winners
                     ORDER BY winner_id DESC"
                )->fetchAll(PDO::FETCH_ASSOC);
            }

            $approvedSet = array_flip(getApprovedBookedTickets($pdo, $lotteryId));
            foreach ($tickets as &$t) {
                $num = (int)$t['ticket_number'];
                $st = strtolower((string)$t['status']);
                if ($st === 'available' && isset($approvedSet[$num])) {
                    $t['status'] = 'booked';
                }
            }
            unset($t);

            $total = count($tickets);
            $available = 0;
            $reserved = 0;
            $booked = 0;
            $sold = 0;
            $winnerCount = 0;
            foreach ($tickets as $t) {
                $st = strtolower((string)$t['status']);
                if ($st === 'available') $available++;
                elseif ($st === 'reserved') $reserved++;
                elseif ($st === 'booked') $booked++;
                elseif ($st === 'sold') { $sold++; $booked++; }
                elseif ($st === 'winner') $winnerCount++;
            }

            $pendingReview = 0;
            $approvedBooked = 0;
            foreach ($bookings as $b) {
                $bs = strtolower((string)$b['status']);
                if ($bs === 'pending') $pendingReview++;
                elseif ($bs === 'approved') $approvedBooked++;
            }

            $response = [
                'status' => 'success',
                'campaign' => $activeLottery,
                'tickets' => $tickets,
                'bookings' => $bookings,
                'prizes' => $prizes,
                'winners' => $winners,
                'rankedTypes' => $rankedTypes,
                'logs' => $logs,
                'stats' => [
                    'total' => $total,
                    'available' => $available,
                    'reserved' => $reserved,
                    'booked' => $booked,
                    'sold' => $sold,
                    'winners' => $winnerCount,
                    'pending' => $pendingReview,
                    'approved' => $approvedBooked,
                    'customers' => $customerCount
                ]
            ];

            if ($isAdmin) {
                $response['lotteries'] = $lotteries;
                $response['admins'] = $adminsList;
                $response['csrf_token'] = getCsrfToken();
                $response['admin_username'] = currentAdminActor();
            }

            jsonOut($response);
            break;

        case 'get_prices':
            $result = $pdo->query("SELECT price_id, lottery_type, amount FROM lottery_prices ORDER BY price_id ASC");
            $prices = [];
            $rawRows = [];
            while ($row = $result->fetch()) {
                $prices[$row['lottery_type']] = (float)$row['amount'];
                $rawRows[] = [
                    'price_id' => (int)$row['price_id'],
                    'lottery_type' => $row['lottery_type'],
                    'amount' => (float)$row['amount']
                ];
            }
            jsonOut(['success' => true, 'prices' => $prices, 'raw_rows' => $rawRows]);
            break;

        case 'save_price':
            requireAdmin();
            requirePost();
            $data = readJsonInput();
            requireCsrf($data);

            $lotteryType = trim((string)($data['lottery_type'] ?? ''));
            $amount = filter_var($data['amount'] ?? null, FILTER_VALIDATE_FLOAT);

            if ($lotteryType === '' || strLenUtf8($lotteryType) > 100 || $amount === false || !is_finite((float)$amount) || $amount <= 0) {
                jsonOut(['status' => 'error', 'success' => false, 'message' => 'Please provide a valid lottery type and positive amount.'], 400);
            }

            $amountRounded = round((float)$amount, 2);
            $stmt = $pdo->prepare(
                "INSERT INTO lottery_prices (lottery_type, amount) VALUES (?, ?)
                 ON DUPLICATE KEY UPDATE amount = VALUES(amount)"
            );
            $stmt->execute([$lotteryType, $amountRounded]);
            logAction($pdo, currentAdminActor(), 'SET_PRICE', 'PRICE', "Set price for $lotteryType to $amountRounded ETB");
            jsonOut(['status' => 'success', 'success' => true, 'message' => 'Price saved successfully!']);
            break;

        case 'delete_price':
            requireAdmin();
            requirePost();
            $data = readJsonInput();
            requireCsrf($data);

            $priceId = (int)($data['price_id'] ?? 0);
            $lotteryType = trim((string)($data['lottery_type'] ?? ''));

            if ($priceId > 0) {
                $stmtGet = $pdo->prepare("SELECT lottery_type FROM lottery_prices WHERE price_id = ?");
                $stmtGet->execute([$priceId]);
                $lotteryType = (string)($stmtGet->fetchColumn() ?: "#$priceId");
                $stmt = $pdo->prepare("DELETE FROM lottery_prices WHERE price_id = ?");
                $stmt->execute([$priceId]);
            } elseif ($lotteryType !== '') {
                $stmt = $pdo->prepare("DELETE FROM lottery_prices WHERE lottery_type = ?");
                $stmt->execute([$lotteryType]);
            } else {
                jsonOut(['status' => 'error', 'success' => false, 'message' => 'Invalid price reference.'], 400);
            }

            logAction($pdo, currentAdminActor(), 'DELETE_PRICE', 'PRICE', "Removed price rule for: $lotteryType");
            jsonOut(['status' => 'success', 'success' => true, 'message' => 'Lottery price rule removed successfully!']);
            break;

        case 'save_ranked_prize_type':
            requireAdmin();
            requirePost();
            $data = readJsonInput();
            requireCsrf($data);

            $id = (int)($data['id'] ?? 0);
            $rankTitle = trim((string)($data['rank_title'] ?? ''));
            $prizeItem = trim((string)($data['prize_item'] ?? ''));

            if ($rankTitle === '' || $prizeItem === '' || strLenUtf8($rankTitle) > 150 || strLenUtf8($prizeItem) > 200) {
                jsonOut(['status' => 'error', 'message' => 'Valid ranked prize type and prize item are required.'], 400);
            }

            if ($id > 0) {
                $stmt = $pdo->prepare("UPDATE ranked_prize_types SET rank_title = ?, prize_item = ? WHERE id = ?");
                $stmt->execute([$rankTitle, $prizeItem, $id]);
                logAction($pdo, currentAdminActor(), 'EDIT_RANK_TYPE', 'RANK_PRIZE', "Updated ranked prize type #$id to '$rankTitle' ($prizeItem)");
                jsonOut(['status' => 'success', 'message' => 'Ranked prize type updated on customer board!']);
            } else {
                $stmt = $pdo->prepare("INSERT INTO ranked_prize_types (rank_title, prize_item) VALUES (?, ?)");
                $stmt->execute([$rankTitle, $prizeItem]);
                logAction($pdo, currentAdminActor(), 'ADD_RANK_TYPE', 'RANK_PRIZE', "Added ranked prize type '$rankTitle' ($prizeItem)");
                jsonOut(['status' => 'success', 'message' => 'Ranked prize type added and visible on customer board!']);
            }
            break;

        case 'delete_ranked_prize_type':
            requireAdmin();
            requirePost();
            $data = readJsonInput();
            requireCsrf($data);

            $id = (int)($data['id'] ?? 0);
            if ($id <= 0) {
                jsonOut(['status' => 'error', 'message' => 'Invalid ranked prize type ID.'], 400);
            }

            $stmtGet = $pdo->prepare("SELECT * FROM ranked_prize_types WHERE id = ?");
            $stmtGet->execute([$id]);
            $row = $stmtGet->fetch(PDO::FETCH_ASSOC);

            $pdo->beginTransaction();
            $pdo->prepare("DELETE FROM ranked_prize_types WHERE id = ?")->execute([$id]);
            if ($row && !empty($row['rank_title'])) {
                $pdo->prepare("DELETE FROM ranked_winners WHERE rank_position = ?")->execute([$row['rank_title']]);
            }
            $pdo->commit();

            $title = $row['rank_title'] ?? "#$id";
            logAction($pdo, currentAdminActor(), 'DELETE_RANK_TYPE', 'RANK_PRIZE', "Removed ranked prize type '$title'");
            jsonOut(['status' => 'success', 'message' => "Removed '$title' from customer board!"]);
            break;

        case 'delete_winner':
            requireAdmin();
            requirePost();
            $data = readJsonInput();
            requireCsrf($data);

            $winnerId = (int)($data['winner_id'] ?? 0);
            if ($winnerId <= 0) {
                jsonOut(['status' => 'error', 'message' => 'Invalid winner ID.'], 400);
            }

            $activeLottery = getActiveLottery($pdo);
            $lotteryId = $activeLottery ? (int)$activeLottery['lottery_id'] : 1;

            $stmtGet = $pdo->prepare("SELECT * FROM ranked_winners WHERE winner_id = ?");
            $stmtGet->execute([$winnerId]);
            $winRow = $stmtGet->fetch(PDO::FETCH_ASSOC);

            $pdo->beginTransaction();
            $pdo->prepare("DELETE FROM ranked_winners WHERE winner_id = ?")->execute([$winnerId]);
            if ($winRow) {
                $pdo->prepare("UPDATE ranked_prize_types SET winner_ticket = NULL, winner_name = NULL WHERE rank_title = ? AND winner_ticket = ?")
                    ->execute([$winRow['rank_position'], (string)$winRow['ticket_number']]);
                $pdo->prepare("UPDATE tickets SET status = 'booked' WHERE lottery_id = ? AND ticket_number = ? AND status = 'winner'")
                    ->execute([$lotteryId, (int)$winRow['ticket_number']]);
            }
            $pdo->commit();

            logAction($pdo, currentAdminActor(), 'DELETE_WINNER', 'WINNER', "Removed winner entry #$winnerId");
            jsonOut(['status' => 'success', 'message' => 'Winner removed.']);
            break;

        case 'generate_tickets':
            requireAdmin();
            requirePost();
            $data = readJsonInput();
            requireCsrf($data);

            $start = (int)($data['start'] ?? 1);
            $end = (int)($data['end'] ?? 3000);

            if ($start < 1 || $end > 3000 || $start > $end) {
                jsonOut(['status' => 'error', 'message' => 'Invalid range. Tickets must be between 1 and 3000.'], 400);
            }

            $activeLottery = getActiveLottery($pdo);
            if (!$activeLottery) {
                jsonOut(['status' => 'error', 'message' => 'No active lottery campaign found.'], 400);
            }
            $lotteryId = (int)$activeLottery['lottery_id'];

            $pdo->beginTransaction();
            $stmtIns = $pdo->prepare("INSERT IGNORE INTO tickets (lottery_id, ticket_number, status) VALUES (?, ?, 'available')");
            $inserted = 0;
            for ($i = $start; $i <= $end; $i++) {
                $stmtIns->execute([$lotteryId, $i]);
                $inserted += $stmtIns->rowCount();
            }
            $pdo->commit();

            logAction($pdo, currentAdminActor(), 'GENERATE_TICKETS', 'TICKET', "Ensured ticket range #$start-#$end on campaign #{$lotteryId} ($inserted new)");
            jsonOut([
                'status' => 'success',
                'message' => "Processed range #{$start}–#{$end} ({$inserted} new tickets created; existing tickets preserved)."
            ]);
            break;

        case 'manage_ticket_status':
            requireAdmin();
            requirePost();
            $data = readJsonInput();
            requireCsrf($data);

            $ticketNum = (int)($data['ticket_number'] ?? 0);
            $newStatus = strtolower(trim((string)($data['status'] ?? '')));
            if ($ticketNum < 1 || $ticketNum > 3000 || !in_array($newStatus, ['available', 'reserved', 'booked', 'sold', 'winner'], true)) {
                jsonOut(['status' => 'error', 'message' => 'Provide a valid ticket number (1-3000) and status.'], 400);
            }

            $activeLottery = getActiveLottery($pdo);
            if (!$activeLottery) {
                jsonOut(['status' => 'error', 'message' => 'No active lottery campaign found.'], 400);
            }
            $lotteryId = (int)$activeLottery['lottery_id'];

            $stmtCheck = $pdo->prepare("SELECT status FROM tickets WHERE lottery_id = ? AND ticket_number = ? LIMIT 1");
            $stmtCheck->execute([$lotteryId, $ticketNum]);
            $oldStatus = $stmtCheck->fetchColumn();
            if ($oldStatus === false) {
                jsonOut(['status' => 'error', 'message' => "Ticket #$ticketNum does not exist in active campaign."], 404);
            }

            $stmtUpd = $pdo->prepare("UPDATE tickets SET status = ? WHERE lottery_id = ? AND ticket_number = ?");
            $stmtUpd->execute([$newStatus, $lotteryId, $ticketNum]);

            logAction($pdo, currentAdminActor(), 'UPDATE_TICKET_STATUS', 'TICKET', "Ticket #$ticketNum changed from '$oldStatus' to '$newStatus'");
            jsonOut(['status' => 'success', 'message' => "Ticket #$ticketNum updated to " . strtoupper($newStatus) . '.']);
            break;

        case 'save_prize':
            requireAdmin();
            requirePost();
            $data = readJsonInput();
            requireCsrf($data);

            $prizeId = (int)($data['prize_id'] ?? ($data['id'] ?? 0));
            $name = trim((string)($data['prize_name'] ?? ($data['name'] ?? '')));
            $desc = trim((string)($data['prize_description'] ?? ($data['description'] ?? '')));

            if ($name === '' || strLenUtf8($name) > 100 || strLenUtf8($desc) > 1000) {
                jsonOut(['status' => 'error', 'message' => 'Valid prize name (max 100 chars) is required.'], 400);
            }

            if ($prizeId > 0) {
                $stmt = $pdo->prepare("UPDATE campaign_prizes SET prize_name = ?, prize_description = ? WHERE prize_id = ?");
                $stmt->execute([$name, $desc, $prizeId]);
                logAction($pdo, currentAdminActor(), 'EDIT_PRIZE', 'PRIZE', "Updated published prize #$prizeId: $name");
                jsonOut(['status' => 'success', 'message' => 'Published prize updated on customer board!']);
            } else {
                $stmt = $pdo->prepare("INSERT INTO campaign_prizes (prize_name, prize_description) VALUES (?, ?)");
                $stmt->execute([$name, $desc]);
                logAction($pdo, currentAdminActor(), 'ADD_PRIZE', 'PRIZE', "Published new prize: $name");
                jsonOut(['status' => 'success', 'message' => 'Prize published successfully!']);
            }
            break;

        case 'delete_prize':
            requireAdmin();
            requirePost();
            $data = readJsonInput();
            requireCsrf($data);

            $prizeId = (int)($data['prize_id'] ?? 0);
            if ($prizeId <= 0) {
                jsonOut(['status' => 'error', 'message' => 'Invalid prize ID.'], 400);
            }

            $stmtGet = $pdo->prepare("SELECT prize_name FROM campaign_prizes WHERE prize_id = ?");
            $stmtGet->execute([$prizeId]);
            $pName = (string)($stmtGet->fetchColumn() ?: "#$prizeId");

            $stmtDel = $pdo->prepare("DELETE FROM campaign_prizes WHERE prize_id = ?");
            $stmtDel->execute([$prizeId]);

            logAction($pdo, currentAdminActor(), 'DELETE_PRIZE', 'PRIZE', "Removed published prize '$pName'");
            jsonOut(['status' => 'success', 'message' => "Removed '$pName' from customer board!"]);
            break;

        case 'save_lottery':
            requireAdmin();
            requirePost();
            $data = readJsonInput();
            requireCsrf($data);

            $lotteryId = (int)($data['lottery_id'] ?? 0);
            $code = trim((string)($data['lottery_code'] ?? ''));
            $titleEn = trim((string)($data['title_en'] ?? ''));
            $titleAm = trim((string)($data['title_am'] ?? $titleEn));
            $price = filter_var($data['ticket_price'] ?? null, FILTER_VALIDATE_FLOAT);
            $status = strtolower(trim((string)($data['status'] ?? 'active')));

            if ($titleEn === '' || strLenUtf8($titleEn) > 150 || $price === false || $price <= 0 || !in_array($status, ['draft', 'active', 'closed', 'drawn'], true)) {
                jsonOut(['status' => 'error', 'message' => 'Provide valid campaign title, price, and status.'], 400);
            }

            if ($lotteryId > 0) {
                $stmt = $pdo->prepare(
                    "UPDATE lotteries SET title_en = ?, title_am = ?, ticket_price = ?, status = ?
                     WHERE lottery_id = ?"
                );
                $stmt->execute([$titleEn, $titleAm, round((float)$price, 2), $status, $lotteryId]);
                logAction($pdo, currentAdminActor(), 'UPDATE_CAMPAIGN', 'LOTTERY', "Updated campaign #$lotteryId ($titleEn, status: $status)");
                jsonOut(['status' => 'success', 'message' => 'Campaign updated successfully.']);
            } else {
                if ($code === '' || strLenUtf8($code) > 50) {
                    jsonOut(['status' => 'error', 'message' => 'Campaign code is required for new campaigns.'], 400);
                }
                $stmt = $pdo->prepare(
                    "INSERT INTO lotteries (lottery_code, title_en, title_am, ticket_price, total_tickets, status)
                     VALUES (?, ?, ?, ?, 3000, ?)"
                );
                $stmt->execute([$code, $titleEn, $titleAm, round((float)$price, 2), $status]);
                $newId = (int)$pdo->lastInsertId();
                logAction($pdo, currentAdminActor(), 'CREATE_CAMPAIGN', 'LOTTERY', "Created campaign #$newId ($code - $titleEn)");
                jsonOut(['status' => 'success', 'message' => 'New campaign created successfully.']);
            }
            break;

        case 'admin_assign_tickets':
            requireAdmin();
            requirePost();
            $data = readJsonInput();
            requireCsrf($data);

            $name = trim((string)($data['name'] ?? '')) ?: 'Valued Customer (Direct Assigned)';
            $phone = trim((string)($data['phone'] ?? ''));
            $address = trim((string)($data['address'] ?? 'Direct Admin Assignment'));
            $rawTickets = $data['tickets'] ?? [];

            $phoneDigits = preg_replace('/\D/', '', $phone);
            if (!is_array($rawTickets) || empty($rawTickets) || strlen($phoneDigits) < 7 || strlen($phoneDigits) > 15 || strLenUtf8($name) > 100) {
                jsonOut(['status' => 'error', 'message' => 'Valid phone number, name, and ticket list (1-3000) are required.'], 400);
            }

            $tickets = [];
            foreach ($rawTickets as $ticket) {
                if (!(is_int($ticket) || (is_string($ticket) && preg_match('/^\d+$/D', trim($ticket))))) {
                    jsonOut(['status' => 'error', 'message' => 'Invalid ticket number format.'], 400);
                }
                $number = (int)$ticket;
                if ($number < 1 || $number > 3000) {
                    jsonOut(['status' => 'error', 'message' => 'Ticket number must be between 1 and 3000.'], 400);
                }
                $tickets[] = $number;
            }
            $tickets = array_values(array_unique($tickets));
            sort($tickets);

            $activeLottery = getActiveLottery($pdo);
            if (!$activeLottery) {
                jsonOut(['status' => 'error', 'message' => 'No active lottery campaign found.'], 400);
            }
            $lotteryId = (int)$activeLottery['lottery_id'];
            $unitPrice = (float)$activeLottery['ticket_price'];
            $lotteryType = trim((string)($data['lottery_type'] ?? ''));
            if ($lotteryType !== '') {
                $stmtP = $pdo->prepare("SELECT amount FROM lottery_prices WHERE lottery_type = ? LIMIT 1");
                $stmtP->execute([$lotteryType]);
                $rulePrice = $stmtP->fetchColumn();
                if ($rulePrice !== false) {
                    $unitPrice = (float)$rulePrice;
                }
            }
            $totalAmount = round($unitPrice * count($tickets), 2);

            $pdo->beginTransaction();
            $placeholders = implode(',', array_fill(0, count($tickets), '?'));
            $stmtLock = $pdo->prepare(
                "SELECT ticket_number FROM tickets
                 WHERE lottery_id = ? AND ticket_number IN ($placeholders)
                 AND status = 'available' FOR UPDATE"
            );
            $stmtLock->execute(array_merge([$lotteryId], $tickets));
            $availableLocked = $stmtLock->fetchAll(PDO::FETCH_COLUMN);

            if (count($availableLocked) !== count($tickets)) {
                $pdo->rollBack();
                jsonOut(['status' => 'error', 'message' => 'One or more selected tickets are already reserved, booked, sold, or do not exist.'], 409);
            }

            $customerStmt = $pdo->prepare(
                "INSERT INTO customers (full_name, phone, address)
                 VALUES (?, ?, ?)
                 ON DUPLICATE KEY UPDATE full_name = VALUES(full_name), address = VALUES(address)"
            );
            $customerStmt->execute([$name, $phoneDigits, $address ?: null]);
            $customerIdStmt = $pdo->prepare("SELECT customer_id FROM customers WHERE phone = ?");
            $customerIdStmt->execute([$phoneDigits]);
            $customerId = (int)$customerIdStmt->fetchColumn();

            $refCode = 'ADM-' . strtoupper(bin2hex(random_bytes(4)));
            $ticketStr = implode(', ', array_map(fn($t) => "#$t", $tickets));
            $txnCode = 'ADMIN-TXN-' . strtoupper(bin2hex(random_bytes(4)));

            $stmtBook = $pdo->prepare(
                "INSERT INTO booking_requests
                 (ref_code, customer_name, phone_number, address, tickets, customer_id, lottery_id, total_amount, bank_provider, transaction_id, status)
                 VALUES (?, ?, ?, ?, ?, ?, ?, ?, 'ADMIN_DIRECT', ?, 'approved')"
            );
            $stmtBook->execute([$refCode, $name, $phoneDigits, $address, $ticketStr, $customerId, $lotteryId, $totalAmount, $txnCode]);

            $stmtUpd = $pdo->prepare(
                "UPDATE tickets SET status = 'booked'
                 WHERE lottery_id = ? AND ticket_number IN ($placeholders) AND status = 'available'"
            );
            $stmtUpd->execute(array_merge([$lotteryId], $tickets));
            $pdo->commit();

            logAction($pdo, currentAdminActor(), 'DIRECT_ASSIGN', 'BOOKING', "Booking $refCode: directly assigned $ticketStr to $name ($phoneDigits)");
            jsonOut(['status' => 'success', 'message' => "Assigned " . count($tickets) . " ticket(s) and marked BOOKED.", 'ref_code' => $refCode]);
            break;

        case 'submit_booking':
            requirePost();
            $name = trim((string)($_POST['name'] ?? ''));
            $phone = trim((string)($_POST['phone'] ?? ''));
            $address = trim((string)($_POST['address'] ?? ''));
            $bank = trim((string)($_POST['bank_provider'] ?? ''));
            $txnId = trim((string)($_POST['transaction_id'] ?? ''));
            $lotteryType = trim((string)($_POST['lottery_type'] ?? ''));
            $amount = filter_var($_POST['amount'] ?? null, FILTER_VALIDATE_FLOAT);
            $rawTickets = json_decode((string)($_POST['tickets'] ?? '[]'), true);

            if (!is_array($rawTickets) || !$rawTickets) {
                jsonOut(['status' => 'error', 'message' => 'Select valid tickets.'], 400);
            }

            $tickets = [];
            foreach ($rawTickets as $ticket) {
                if (!is_int($ticket) && !(is_string($ticket) && preg_match('/^\d+$/D', $ticket))) {
                    jsonOut(['status' => 'error', 'message' => 'Invalid ticket number.'], 400);
                }
                $number = (int)$ticket;
                if ($number < 1 || $number > 3000) {
                    jsonOut(['status' => 'error', 'message' => 'Ticket number must be between 1 and 3000.'], 400);
                }
                $tickets[] = $number;
            }
            $tickets = array_values(array_unique($tickets));
            sort($tickets);

            $phoneDigits = preg_replace('/\D/', '', $phone);
            if (
                $name === '' || strLenUtf8($name) > 100 ||
                strlen($phoneDigits) < 7 || strlen($phoneDigits) > 15 ||
                strLenUtf8($address) > 1000 ||
                !in_array($bank, ['CBE', 'Telebirr', 'Dashen'], true) ||
                strLenUtf8($txnId) > 100 ||
                $amount === false || !is_finite((float)$amount) || $amount <= 0
            ) {
                jsonOut(['status' => 'error', 'message' => 'Please enter valid booking details.'], 400);
            }

            if (
                !isset($_FILES['payment_screenshot']) ||
                $_FILES['payment_screenshot']['error'] !== UPLOAD_ERR_OK ||
                $_FILES['payment_screenshot']['size'] <= 0 ||
                $_FILES['payment_screenshot']['size'] > 5 * 1024 * 1024 ||
                !is_uploaded_file($_FILES['payment_screenshot']['tmp_name'])
            ) {
                jsonOut(['status' => 'error', 'message' => 'A payment screenshot is required (maximum 5 MB).'], 400);
            }

            $upload = $_FILES['payment_screenshot'];
            $finfo = new finfo(FILEINFO_MIME_TYPE);
            $mime = $finfo->file($upload['tmp_name']);
            $allowed = [
                'image/jpeg' => 'jpg',
                'image/png' => 'png',
                'image/webp' => 'webp'
            ];

            if (!isset($allowed[$mime]) || @getimagesize($upload['tmp_name']) === false) {
                jsonOut(['status' => 'error', 'message' => 'Upload a valid JPG, PNG, or WEBP screenshot.'], 400);
            }

            $priceStmt = $pdo->prepare("SELECT amount FROM lottery_prices WHERE lottery_type = ? LIMIT 1");
            $priceStmt->execute([$lotteryType]);
            $price = $priceStmt->fetchColumn();

            if ($price === false) {
                jsonOut(['status' => 'error', 'message' => 'Invalid lottery category.'], 400);
            }

            $requiredAmount = round((float)$price * count($tickets), 2);
            if (abs((float)$amount - $requiredAmount) > 0.009) {
                jsonOut(['status' => 'error', 'message' => 'The required payment is exactly ' . number_format($requiredAmount, 2) . ' ETB.'], 400);
            }

            $activeLottery = getActiveLottery($pdo);
            if (!$activeLottery) {
                jsonOut(['status' => 'error', 'message' => 'There is no active lottery.'], 400);
            }
            $lotteryId = (int)$activeLottery['lottery_id'];

            $proofDir = ensureProofDirectory();
            if ($proofDir === null) {
                jsonOut(['status' => 'error', 'message' => 'Secure payment storage is unavailable.'], 500);
            }

            $proofName = bin2hex(random_bytes(16)) . '.' . $allowed[$mime];
            $proofPath = $proofDir . DIRECTORY_SEPARATOR . $proofName;

            if (!move_uploaded_file($upload['tmp_name'], $proofPath)) {
                jsonOut(['status' => 'error', 'message' => 'Could not securely save the payment screenshot.'], 500);
            }

            try {
                $pdo->beginTransaction();

                $placeholders = implode(',', array_fill(0, count($tickets), '?'));
                $lock = $pdo->prepare(
                    "SELECT ticket_number FROM tickets
                     WHERE lottery_id = ? AND ticket_number IN ($placeholders)
                     AND status = 'available' FOR UPDATE"
                );
                $lock->execute(array_merge([$lotteryId], $tickets));

                if (count($lock->fetchAll(PDO::FETCH_COLUMN)) !== count($tickets)) {
                    throw new RuntimeException('One or more selected tickets are no longer available.');
                }

                $customerStmt = $pdo->prepare(
                    "INSERT INTO customers (full_name, phone, address)
                     VALUES (?, ?, ?)
                     ON DUPLICATE KEY UPDATE full_name = VALUES(full_name), address = VALUES(address)"
                );
                $customerStmt->execute([$name, $phoneDigits, $address ?: null]);

                $customerIdStmt = $pdo->prepare("SELECT customer_id FROM customers WHERE phone = ?");
                $customerIdStmt->execute([$phoneDigits]);
                $customerId = (int)$customerIdStmt->fetchColumn();

                $refCode = 'AMX-' . strtoupper(bin2hex(random_bytes(4)));
                $ticketStr = implode(', ', array_map(fn($t) => "#$t", $tickets));
                $txnValue = $txnId !== '' ? $txnId : null;

                if ($txnValue !== null) {
                    $duplicate = $pdo->prepare(
                        "SELECT booking_id FROM booking_requests WHERE transaction_id = ?
                         UNION SELECT booking_id FROM payments WHERE txn_reference = ? LIMIT 1"
                    );
                    $duplicate->execute([$txnValue, $txnValue]);
                    if ($duplicate->fetch()) {
                        throw new RuntimeException('This transaction reference has already been submitted.');
                    }
                }

                $bookingStmt = $pdo->prepare(
                    "INSERT INTO booking_requests
                     (ref_code, customer_name, phone_number, address, tickets, customer_id,
                      lottery_id, total_amount, bank_provider, transaction_id, status)
                     VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, 'pending')"
                );
                $bookingStmt->execute([
                    $refCode, $name, $phoneDigits, $address, $ticketStr,
                    $customerId, $lotteryId, $requiredAmount, $bank, $txnValue
                ]);

                $bookingId = (int)$pdo->lastInsertId();

                $paymentStmt = $pdo->prepare(
                    "INSERT INTO payments
                     (booking_id, amount, payment_method, txn_reference, proof_path, status)
                     VALUES (?, ?, ?, ?, ?, 'pending')"
                );
                $paymentStmt->execute([
                    $bookingId, $requiredAmount, $bank, $txnValue, $proofName
                ]);

                $update = $pdo->prepare(
                    "UPDATE tickets SET status = 'reserved'
                     WHERE lottery_id = ? AND ticket_number IN ($placeholders) AND status = 'available'"
                );
                $update->execute(array_merge([$lotteryId], $tickets));

                if ($update->rowCount() !== count($tickets)) {
                    throw new RuntimeException('Ticket reservation failed. Please try again.');
                }

                $pdo->commit();

                logAction(
                    $pdo,
                    'PUBLIC',
                    'BOOKING_SUBMITTED',
                    'BOOKING',
                    "Booking $refCode submitted by $name through $bank (" . number_format($requiredAmount, 2) . ' ETB).'
                );

                jsonOut([
                    'status' => 'success',
                    'message' => 'Booking and payment evidence submitted. Awaiting admin verification.',
                    'ref_code' => $refCode
                ]);
            } catch (Throwable $e) {
                if ($pdo->inTransaction()) {
                    $pdo->rollBack();
                }
                if (is_file($proofPath)) {
                    @unlink($proofPath);
                }
                error_log('AMEXO payment submission error: ' . $e->getMessage());
                $msg = $e instanceof RuntimeException ? $e->getMessage() : 'Booking failed safely. Please try again.';
                jsonOut(['status' => 'error', 'message' => $msg], 400);
            }
            break;

        case 'update_booking':
            requireAdmin();
            requirePost();
            $data = readJsonInput();
            requireCsrf($data);

            $id = (int)($data['booking_id'] ?? 0);
            $newStatus = strtolower(trim((string)($data['status'] ?? '')));

            if ($id <= 0 || !in_array($newStatus, ['approved', 'rejected'], true)) {
                jsonOut(['status' => 'error', 'message' => 'Invalid booking ID or status.'], 400);
            }

            try {
                $pdo->beginTransaction();

                $stmt = $pdo->prepare("SELECT * FROM booking_requests WHERE booking_id = ? FOR UPDATE");
                $stmt->execute([$id]);
                $booking = $stmt->fetch(PDO::FETCH_ASSOC);

                if (!$booking) {
                    $pdo->rollBack();
                    jsonOut(['status' => 'error', 'message' => 'Booking not found.'], 404);
                }

                if (strtolower((string)$booking['status']) !== 'pending') {
                    $pdo->rollBack();
                    jsonOut(['status' => 'error', 'message' => 'This booking has already been processed.'], 409);
                }

                $tNums = parseTicketNumbers((string)$booking['tickets']);
                if (empty($tNums)) {
                    throw new RuntimeException('No valid ticket numbers found on booking.');
                }

                $lotteryId = (int)$booking['lottery_id'];
                $placeholders = implode(',', array_fill(0, count($tNums), '?'));
                $targetStatus = ($newStatus === 'approved') ? 'booked' : 'available';

                $stmtTick = $pdo->prepare(
                    "UPDATE tickets SET status = ?
                     WHERE lottery_id = ? AND ticket_number IN ($placeholders) AND status = 'reserved'"
                );
                $stmtTick->execute(array_merge([$targetStatus, $lotteryId], $tNums));

                if ($stmtTick->rowCount() !== count($tNums)) {
                    throw new RuntimeException('Ticket status conflict. No booking changes were saved.');
                }

                $pdo->prepare("UPDATE booking_requests SET status = ? WHERE booking_id = ? AND status = 'pending'")
                    ->execute([$newStatus, $id]);

                $paymentStatus = ($newStatus === 'approved') ? 'verified' : 'declined';
                $pdo->prepare("UPDATE payments SET status = ?, verified_by = ? WHERE booking_id = ? AND status = 'pending'")
                    ->execute([$paymentStatus, (int)$_SESSION['admin_id'], $id]);

                $txnLabel = !empty($booking['transaction_id']) ? $booking['transaction_id'] : 'Not provided';
                logAction(
                    $pdo,
                    currentAdminActor(),
                    strtoupper('BOOKING_' . $newStatus),
                    'BOOKING',
                    "Booking {$booking['ref_code']} (Txn {$txnLabel}) for {$booking['customer_name']} was {$newStatus}."
                );

                $pdo->commit();
                jsonOut([
                    'status' => 'success',
                    'message' => "Booking {$newStatus} successfully. Tickets and payment records synchronized."
                ]);
            } catch (Throwable $e) {
                if ($pdo->inTransaction()) {
                    $pdo->rollBack();
                }
                error_log('AMEXO booking update error: ' . $e->getMessage());
                $msg = $e instanceof RuntimeException ? $e->getMessage() : 'Booking update failed safely. Please try again.';
                jsonOut(['status' => 'error', 'message' => $msg], 400);
            }
            break;

        case 'run_ranked_draw':
            requireAdmin();
            requirePost();
            $data = readJsonInput();
            requireCsrf($data);

            $prizeName = trim((string)($data['prize_name'] ?? ''));
            $rankPosition = trim((string)($data['rank_position'] ?? '1st Prize'));
            $rankedTypeId = (int)($data['ranked_type_id'] ?? 0);

            if ($prizeName === '') {
                jsonOut(['status' => 'error', 'message' => 'No prize selected.'], 400);
            }

            $activeLottery = getActiveLottery($pdo);
            if (!$activeLottery) {
                jsonOut(['status' => 'error', 'message' => 'No active lottery campaign found.'], 400);
            }
            $lotteryId = (int)$activeLottery['lottery_id'];

            $pdo->beginTransaction();
            $stmt = $pdo->prepare(
                "SELECT ticket_number FROM tickets
                 WHERE lottery_id = ? AND LOWER(status) IN ('booked', 'sold')
                 FOR UPDATE"
            );
            $stmt->execute([$lotteryId]);
            $eligibleTickets = $stmt->fetchAll(PDO::FETCH_COLUMN);

            if (empty($eligibleTickets)) {
                $pdo->rollBack();
                jsonOut(['status' => 'error', 'message' => 'No eligible booked/sold tickets available for draw.'], 400);
            }

            $winnerNum = (int)$eligibleTickets[random_int(0, count($eligibleTickets) - 1)];
            $owner = findTicketOwner($pdo, $lotteryId, $winnerNum);
            $winnerName = $owner ? (string)$owner['customer_name'] : 'Direct Assignment / Unknown';
            $winnerPhone = $owner ? (string)$owner['phone_number'] : 'N/A';

            $pdo->prepare("UPDATE tickets SET status = 'winner' WHERE lottery_id = ? AND ticket_number = ?")
                ->execute([$lotteryId, $winnerNum]);

            $stmtWin = $pdo->prepare(
                "INSERT INTO ranked_winners (prize_name, rank_position, ticket_number, winner_name, phone_number)
                 VALUES (?, ?, ?, ?, ?)"
            );
            $stmtWin->execute([$prizeName, $rankPosition, $winnerNum, $winnerName, $winnerPhone]);

            if ($rankedTypeId > 0) {
                $pdo->prepare("UPDATE ranked_prize_types SET winner_ticket = ?, winner_name = ? WHERE id = ?")
                    ->execute([(string)$winnerNum, $winnerName, $rankedTypeId]);
            } else {
                $pdo->prepare("UPDATE ranked_prize_types SET winner_ticket = ?, winner_name = ? WHERE rank_title = ?")
                    ->execute([(string)$winnerNum, $winnerName, $rankPosition]);
            }
            $pdo->commit();

            logAction($pdo, currentAdminActor(), 'RANKED_DRAW', 'TICKET', "Draw for $prizeName ($rankPosition): Winner Ticket #$winnerNum ($winnerName)");
            jsonOut([
                'status' => 'success',
                'message' => 'Winner selected successfully.',
                'winner' => $winnerNum,
                'name' => $winnerName,
                'prize' => $prizeName,
                'rank' => $rankPosition
            ]);
            break;

        case 'draw_winner':
            requireAdmin();
            requirePost();
            $data = readJsonInput();
            requireCsrf($data);

            $activeLottery = getActiveLottery($pdo);
            if (!$activeLottery) {
                jsonOut(['status' => 'error', 'message' => 'No active lottery campaign found.'], 400);
            }
            $lotteryId = (int)$activeLottery['lottery_id'];

            $pdo->beginTransaction();
            $stmt = $pdo->prepare(
                "SELECT ticket_number FROM tickets
                 WHERE lottery_id = ? AND LOWER(status) IN ('booked', 'sold')
                 FOR UPDATE"
            );
            $stmt->execute([$lotteryId]);
            $eligibleTickets = $stmt->fetchAll(PDO::FETCH_COLUMN);

            if (empty($eligibleTickets)) {
                $pdo->rollBack();
                jsonOut(['status' => 'error', 'message' => 'No eligible booked/sold tickets available for a lucky draw.'], 400);
            }

            $winnerNum = (int)$eligibleTickets[random_int(0, count($eligibleTickets) - 1)];
            $owner = findTicketOwner($pdo, $lotteryId, $winnerNum);
            $winnerName = $owner ? (string)$owner['customer_name'] : 'Direct Assignment / Unknown';
            $winnerPhone = $owner ? (string)$owner['phone_number'] : 'N/A';
            $bankProvider = $owner ? (string)$owner['bank_provider'] : 'N/A';
            $txnRef = ($owner && !empty($owner['transaction_id'])) ? (string)$owner['transaction_id'] : 'Not provided';

            $pdo->prepare("UPDATE tickets SET status = 'winner' WHERE lottery_id = ? AND ticket_number = ?")
                ->execute([$lotteryId, $winnerNum]);

            $pdo->prepare(
                "INSERT INTO ranked_winners (prize_name, rank_position, ticket_number, winner_name, phone_number)
                 VALUES (?, ?, ?, ?, ?)"
            )->execute(['Quick Lucky Draw', 'Lucky Winner', $winnerNum, $winnerName, $winnerPhone]);
            $pdo->commit();

            logAction($pdo, currentAdminActor(), 'QUICK_DRAW', 'TICKET', "Lucky draw winner: Ticket #$winnerNum ($winnerName)");
            jsonOut([
                'status' => 'success',
                'message' => 'Winning ticket selected!',
                'winner' => [
                    'ticket_number' => $winnerNum,
                    'customer_name' => $winnerName,
                    'bank_provider' => $bankProvider,
                    'transaction_id' => $txnRef
                ]
            ]);
            break;

        case 'change_password':
            requireAdmin();
            requirePost();
            $data = readJsonInput();
            requireCsrf($data);

            $oldPass = (string)($data['old_password'] ?? '');
            $newPass = (string)($data['new_password'] ?? '');

            if ($oldPass === '' || strlen($newPass) < 8) {
                jsonOut(['status' => 'error', 'message' => 'Enter your current password and a new password (at least 8 characters).'], 400);
            }

            $stmt = $pdo->prepare("SELECT password, password_hash FROM admins WHERE admin_id = ? LIMIT 1");
            $stmt->execute([(int)$_SESSION['admin_id']]);
            $admin = $stmt->fetch(PDO::FETCH_ASSOC);

            $storedHash = $admin ? (!empty($admin['password']) ? (string)$admin['password'] : (string)($admin['password_hash'] ?? '')) : '';
            if (!$admin || $storedHash === '' || !password_verify($oldPass, $storedHash)) {
                jsonOut(['status' => 'error', 'message' => 'Current password is incorrect.'], 400);
            }

            $newHash = password_hash($newPass, PASSWORD_DEFAULT);
            $pdo->prepare("UPDATE admins SET password = ? WHERE admin_id = ?")
                ->execute([$newHash, (int)$_SESSION['admin_id']]);

            session_regenerate_id(true);
            logAction($pdo, currentAdminActor(), 'CHANGE_PASSWORD', 'ADMIN', 'Admin updated account password');
            jsonOut(['status' => 'success', 'message' => 'Password updated successfully.']);
            break;

        case 'create_admin':
            requireAdmin();
            requirePost();
            $data = readJsonInput();
            requireCsrf($data);

            $username = trim((string)($data['username'] ?? ''));
            $fullName = trim((string)($data['full_name'] ?? ''));
            $role = trim((string)($data['role'] ?? 'admin'));
            $password = (string)($data['password'] ?? '');

            if (!preg_match('/^[a-zA-Z0-9_.-]{3,50}$/', $username)) {
                jsonOut(['status' => 'error', 'message' => 'Username must be 3-50 characters (letters, numbers, _, ., -).'], 400);
            }
            if ($fullName === '' || strLenUtf8($fullName) > 100 || strlen($password) < 8) {
                jsonOut(['status' => 'error', 'message' => 'Full name and password (at least 8 characters) are required.'], 400);
            }
            if (!in_array($role, ['admin', 'superadmin', 'moderator'], true)) {
                $role = 'admin';
            }

            $exists = $pdo->prepare("SELECT COUNT(*) FROM admins WHERE username = ?");
            $exists->execute([$username]);
            if ((int)$exists->fetchColumn() > 0) {
                jsonOut(['status' => 'error', 'message' => 'Username already exists.'], 409);
            }

            $hash = password_hash($password, PASSWORD_DEFAULT);
            $stmt = $pdo->prepare("INSERT INTO admins (username, password_hash, password, full_name, role) VALUES (?, ?, ?, ?, ?)");
            $stmt->execute([$username, $hash, $hash, $fullName, $role]);

            logAction($pdo, currentAdminActor(), 'CREATE_ADMIN', 'ADMIN', "Created admin account '$username' ($role)");
            jsonOut(['status' => 'success', 'message' => "Admin account '$username' created successfully."]);
            break;

        case 'get_stats':
            requireAdmin();
            $activeLottery = getActiveLottery($pdo);
            $lotteryId = $activeLottery ? (int)$activeLottery['lottery_id'] : 1;

            $stmtS = $pdo->prepare(
                "SELECT COUNT(*) AS total,
                        COALESCE(SUM(status IN ('booked', 'sold', 'winner')), 0) AS sold,
                        COALESCE(SUM(status = 'reserved'), 0) AS reserved,
                        COALESCE(SUM(status = 'available'), 0) AS available,
                        COALESCE(SUM(status = 'winner'), 0) AS winners
                 FROM tickets
                 WHERE lottery_id = ?"
            );
            $stmtS->execute([$lotteryId]);
            $stats = array_map('intval', $stmtS->fetch(PDO::FETCH_ASSOC) ?: []);
            $stats['payments'] = (int)$pdo->query("SELECT COUNT(*) FROM payments WHERE status = 'verified'")->fetchColumn();
            $stats['pending_payments'] = (int)$pdo->query("SELECT COUNT(*) FROM payments WHERE status = 'pending'")->fetchColumn();
            $stats['pending_bookings'] = (int)$pdo->query("SELECT COUNT(*) FROM booking_requests WHERE status = 'pending'")->fetchColumn();
            jsonOut(['status' => 'success', 'stats' => $stats]);
            break;

        case 'get_payments':
            requireAdmin();
            $stmt = $pdo->query(
                "SELECT p.payment_id, p.booking_id, p.amount, p.status, p.created_at,
                        b.ref_code, b.customer_name, b.phone_number, b.tickets AS ticket_number,
                        b.bank_provider, b.status AS booking_status,
                        COALESCE(NULLIF(p.txn_reference, ''), NULLIF(b.transaction_id, ''), '') AS transaction_id,
                        CASE WHEN p.proof_path IS NOT NULL AND p.proof_path <> '' THEN 1 ELSE 0 END AS proof_available
                 FROM payments p
                 JOIN booking_requests b ON b.booking_id = p.booking_id
                 ORDER BY p.payment_id DESC"
            );
            jsonOut(['status' => 'success', 'data' => $stmt->fetchAll(PDO::FETCH_ASSOC)]);
            break;

        case 'get_logs':
            requireAdmin();
            $stmt = $pdo->query(
                "SELECT actor AS admin_username, action AS action_type, entity, details, created_at
                 FROM activity_logs
                 ORDER BY log_id DESC
                 LIMIT 200"
            );
            jsonOut(['status' => 'success', 'data' => $stmt->fetchAll(PDO::FETCH_ASSOC)]);
            break;

        case 'get_payment_proof':
            requireAdmin();
            $paymentId = filter_input(INPUT_GET, 'payment_id', FILTER_VALIDATE_INT);
            if (!$paymentId || $paymentId <= 0) {
                http_response_code(404);
                exit('Payment proof not found.');
            }
            $stmt = $pdo->prepare("SELECT proof_path FROM payments WHERE payment_id = ?");
            $stmt->execute([$paymentId]);
            $name = $stmt->fetchColumn();
            if (!$name || !preg_match('/^[a-f0-9]{32}\.(jpg|png|webp)$/i', (string)$name, $extMatch)) {
                http_response_code(404);
                exit('Payment proof not found.');
            }
            $file = getProofDirectory() . DIRECTORY_SEPARATOR . $name;
            if (!is_file($file) || !is_readable($file)) {
                http_response_code(404);
                exit('Payment proof unavailable.');
            }
            $mime = (new finfo(FILEINFO_MIME_TYPE))->file($file);
            if (!in_array($mime, ['image/jpeg', 'image/png', 'image/webp'], true)) {
                http_response_code(415);
                exit('Invalid proof file.');
            }
            header_remove('Content-Type');
            header('Content-Type: ' . $mime);
            header('Content-Length: ' . filesize($file));
            header('Content-Disposition: inline; filename="payment-proof-' . $paymentId . '.' . strtolower($extMatch[1]) . '"');
            header('X-Content-Type-Options: nosniff');
            header('Cache-Control: private, no-store');
            readfile($file);
            exit;

        default:
            jsonOut(['status' => 'error', 'message' => 'Invalid action.'], 400);
    }
} catch (Throwable $e) {
    if ($pdo->inTransaction()) {
        $pdo->rollBack();
    }
    error_log('AMEXO API error [' . $action . ']: ' . $e->getMessage());
    jsonOut(['status' => 'error', 'message' => 'An internal error occurred. Please try again.'], 500);
}
