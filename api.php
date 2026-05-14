<?php
require_once 'functions.php';
header('Content-Type: application/json');

// CSRF 保护验证函数（用于 POST 请求）
function validateCsrf() {
    $headers = getallheaders();
    $csrfToken = null;
    
    // 尝试从 header 获取
    if (isset($headers['X-CSRF-Token'])) {
        $csrfToken = $headers['X-CSRF-Token'];
    } elseif (isset($headers['x-csrf-token'])) {
        $csrfToken = $headers['x-csrf-token'];
    }
    
    // 如果 header 没有，尝试从 POST 数据获取
    if (!$csrfToken && $_SERVER['REQUEST_METHOD'] === 'POST') {
        $data = json_decode(file_get_contents('php://input'), true);
        if ($data && isset($data['csrf_token'])) {
            $csrfToken = $data['csrf_token'];
        }
    }
    
    // 验证 token
    if (!$csrfToken || !verifyCsrfToken($csrfToken)) {
        echo json_encode(['success' => false, 'error' => 'Invalid CSRF token']);
        exit;
    }
}

$action = $_GET['action'] ?? '';

// 安全的 GET 请求（获取数据不需要 CSRF）
if ($action === 'get_game' && isset($_GET['game_id'])) {
    $game = getGame($_GET['game_id']);
    if ($game && $game['is_deleted'] == 1) {
        echo json_encode(['success' => true, 'game' => null, 'deleted' => true]);
    } else {
        echo json_encode(['success' => true, 'game' => $game]);
    }
    exit;
}

// 安全的 GET 请求
if ($action === 'poll_games' && isset($_GET['game_type'])) {
    $userId = $_SESSION['user_id'] ?? null;
    $games = getAllGames($_GET['game_type'], $userId);
    echo json_encode(['success' => true, 'games' => $games]);
    exit;
}

// 安全的 GET 请求
if ($action === 'get_messages' && isset($_GET['game_id'])) {
    $gameId = $_GET['game_id'];
    $lastId = isset($_GET['last_id']) ? intval($_GET['last_id']) : 0;
    $messages = getGameMessages($gameId, $lastId);
    echo json_encode(['success' => true, 'messages' => $messages]);
    exit;
}

// 以下是需要登录和 CSRF 验证的 POST 请求
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    requireLogin();
    validateCsrf();
}

if ($action === 'delete_game' && $_SERVER['REQUEST_METHOD'] === 'POST') {
    if (isAdmin($_SESSION['user_id'])) {
        $data = json_decode(file_get_contents('php://input'), true);
        $gameId = $data['game_id'];
        $result = deleteGame($gameId);
        echo json_encode(['success' => $result]);
    } else {
        echo json_encode(['success' => false, 'error' => 'No permission']);
    }
    exit;
}

if ($action === 'delete_room' && $_SERVER['REQUEST_METHOD'] === 'POST') {
    $data = json_decode(file_get_contents('php://input'), true);
    $gameId = $data['game_id'];
    
    $game = getGame($gameId);
    if (!$game) {
        echo json_encode(['success' => false, 'error' => 'Game not found']);
        exit;
    }
    
    // 只有房主可以删除房间
    if ($game['player1_id'] != $_SESSION['user_id']) {
        echo json_encode(['success' => false, 'error' => 'Only host can delete room']);
        exit;
    }
    
    deleteGame($gameId);
    echo json_encode(['success' => true]);
    exit;
}

if ($action === 'save_game' && $_SERVER['REQUEST_METHOD'] === 'POST') {
    $data = json_decode(file_get_contents('php://input'), true);
    $gameId = $data['game_id'];
    $gameData = $data['game_data'] ?? null;
    $currentTurn = $data['current_turn'] ?? 'black';
    $status = $data['status'] ?? 'playing';
    $winnerId = $data['winner_id'] ?? null;
    
    $result = updateGameData($gameId, $gameData, $currentTurn, $status, $winnerId);
    echo json_encode(['success' => $result]);
    exit;
}

if ($action === 'join_game' && $_SERVER['REQUEST_METHOD'] === 'POST') {
    $data = json_decode(file_get_contents('php://input'), true);
    $gameId = $data['game_id'];
    $result = joinGame($gameId, $_SESSION['user_id']);
    echo json_encode(['success' => $result]);
    exit;
}

if ($action === 'send_message' && $_SERVER['REQUEST_METHOD'] === 'POST') {
    $data = json_decode(file_get_contents('php://input'), true);
    $gameId = $data['game_id'];
    $message = trim($data['message'] ?? '');
    
    if ($message) {
        $result = addGameMessage($gameId, $_SESSION['user_id'], $message);
        echo json_encode(['success' => $result]);
    } else {
        echo json_encode(['success' => false]);
    }
    exit;
}

echo json_encode(['success' => false, 'error' => 'Invalid action']);
