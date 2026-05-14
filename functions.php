<?php
require_once 'db.php';

// CSRF 保护函数
function generateCsrfToken() {
    if (empty($_SESSION['csrf_token'])) {
        $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
    }
    return $_SESSION['csrf_token'];
}

function verifyCsrfToken($token) {
    return isset($_SESSION['csrf_token']) && hash_equals($_SESSION['csrf_token'], $token);
}

function csrfInput() {
    return '<input type="hidden" name="csrf_token" value="' . htmlspecialchars(generateCsrfToken()) . '">';
}

function isLoggedIn() {
    return isset($_SESSION['user_id']);
}

function requireLogin() {
    if (!isLoggedIn()) {
        header('Location: login.php');
        exit;
    }
}

function getUser($userId) {
    global $pdo;
    $stmt = $pdo->prepare("SELECT * FROM users WHERE id = ?");
    $stmt->execute([$userId]);
    return $stmt->fetch(PDO::FETCH_ASSOC);
}

function createGame($gameType, $player1Id, $isAI = false, $isHidden = 0) {
    global $pdo;
    $isHidden = intval($isHidden);
    
    // 生成随机字符串ID
    function generateGameId() {
        $chars = '0123456789abcdefghijklmnopqrstuvwxyzABCDEFGHIJKLMNOPQRSTUVWXYZ';
        $id = '';
        for ($i = 0; $i < 8; $i++) {
            $id .= $chars[rand(0, strlen($chars) - 1)];
        }
        return $id;
    }
    
    // 生成唯一的ID
    $gameId = generateGameId();
    $maxAttempts = 10;
    $attempt = 0;
    
    // 检查ID是否已存在，如果存在则重新生成
    while ($attempt < $maxAttempts) {
        $stmt = $pdo->prepare("SELECT id FROM games WHERE id = ?");
        $stmt->execute([$gameId]);
        if (!$stmt->fetch()) {
            break;
        }
        $gameId = generateGameId();
        $attempt++;
    }
    
    // 插入游戏
    if ($isAI) {
        $stmt = $pdo->prepare("INSERT INTO games (id, game_type, player1_id, status, is_hidden, updated_at) VALUES (?, ?, ?, 'playing', ?, NOW())");
        $stmt->execute([$gameId, $gameType, $player1Id, $isHidden]);
    } else {
        $stmt = $pdo->prepare("INSERT INTO games (id, game_type, player1_id, status, is_hidden, updated_at) VALUES (?, ?, ?, 'waiting', ?, NOW())");
        $stmt->execute([$gameId, $gameType, $player1Id, $isHidden]);
    }
    return $gameId;
}

function joinGame($gameId, $player2Id) {
    global $pdo;
    $stmt = $pdo->prepare("UPDATE games SET player2_id = ?, status = 'playing', updated_at = NOW() WHERE id = ? AND status = 'waiting'");
    return $stmt->execute([$player2Id, $gameId]);
}

function getWaitingGames($gameType) {
    global $pdo;
    cleanupExpiredGames();
    $stmt = $pdo->prepare("SELECT g.*, u.username as player1_name FROM games g LEFT JOIN users u ON g.player1_id = u.id WHERE g.game_type = ? AND g.status = 'waiting' AND g.is_deleted = 0");
    $stmt->execute([$gameType]);
    return $stmt->fetchAll(PDO::FETCH_ASSOC);
}

function getAllGames($gameType, $currentUserId = null) {
    global $pdo;
    cleanupExpiredGames();
    if ($currentUserId) {
        $stmt = $pdo->prepare("SELECT g.*, u.username as player1_name, u2.username as player2_name FROM games g LEFT JOIN users u ON g.player1_id = u.id LEFT JOIN users u2 ON g.player2_id = u2.id WHERE g.game_type = ? AND g.status IN ('waiting', 'playing') AND g.is_deleted = 0 AND (g.is_hidden = 0 OR g.player1_id = ? OR g.player2_id = ?)");
        $stmt->execute([$gameType, $currentUserId, $currentUserId]);
    } else {
        $stmt = $pdo->prepare("SELECT g.*, u.username as player1_name, u2.username as player2_name FROM games g LEFT JOIN users u ON g.player1_id = u.id LEFT JOIN users u2 ON g.player2_id = u2.id WHERE g.game_type = ? AND g.status IN ('waiting', 'playing') AND g.is_deleted = 0 AND g.is_hidden = 0");
        $stmt->execute([$gameType]);
    }
    return $stmt->fetchAll(PDO::FETCH_ASSOC);
}

function addGameMessage($gameId, $userId, $message) {
    global $pdo;
    $stmt = $pdo->prepare("INSERT INTO game_messages (game_id, user_id, message) VALUES (?, ?, ?)");
    return $stmt->execute([$gameId, $userId, $message]);
}

function getGameMessages($gameId, $lastId = 0) {
    global $pdo;
    $stmt = $pdo->prepare("SELECT gm.*, u.username FROM game_messages gm LEFT JOIN users u ON gm.user_id = u.id WHERE gm.game_id = ? AND gm.id > ? ORDER BY gm.created_at ASC");
    $stmt->execute([$gameId, $lastId]);
    return $stmt->fetchAll(PDO::FETCH_ASSOC);
}

function updateGame($gameId, $gameData) {
    global $pdo;
    $stmt = $pdo->prepare("UPDATE games SET game_data = ? WHERE id = ?");
    return $stmt->execute([json_encode($gameData), $gameId]);
}

function updateGameData($gameId, $gameData, $currentTurn, $status, $winnerId = null) {
    global $pdo;
    $sql = "UPDATE games SET game_data = ?, current_turn = ?, status = ?, updated_at = NOW()";
    $params = [json_encode($gameData), $currentTurn, $status];
    if ($winnerId) {
        $sql .= ", winner_id = ?";
        $params[] = $winnerId;
    }
    $sql .= " WHERE id = ?";
    $params[] = $gameId;
    
    $stmt = $pdo->prepare($sql);
    $result = $stmt->execute($params);
    
    if ($winnerId && $status === 'finished') {
        updatePlayerStats($winnerId, $gameId);
    }
    
    return $result;
}

function updatePlayerStats($winnerId, $gameId) {
    global $pdo;
    $game = getGame($gameId);
    if (!$game) return;
    
    $winner = getUser($winnerId);
    $loserId = $game['player1_id'] == $winnerId ? $game['player2_id'] : $game['player1_id'];
    
    if ($loserId && $loserId != 0) {
        $loser = getUser($loserId);
        
        $ratingChange = 20;
        $newWinnerRating = $winner['rating'] + $ratingChange;
        $newLoserRating = max(100, $loser['rating'] - $ratingChange);
        
        $pdo->prepare("UPDATE users SET rating = ?, wins = wins + 1 WHERE id = ?")
            ->execute([$newWinnerRating, $winnerId]);
        $pdo->prepare("UPDATE users SET rating = ?, losses = losses + 1 WHERE id = ?")
            ->execute([$newLoserRating, $loserId]);
    } else {
        $pdo->prepare("UPDATE users SET wins = wins + 1 WHERE id = ?")
            ->execute([$winnerId]);
    }
}

function getGame($gameId) {
    global $pdo;
    $stmt = $pdo->prepare("SELECT g.*, u1.username as player1_name, u2.username as player2_name FROM games g LEFT JOIN users u1 ON g.player1_id = u1.id LEFT JOIN users u2 ON g.player2_id = u2.id WHERE g.id = ?");
    $stmt->execute([$gameId]);
    $game = $stmt->fetch(PDO::FETCH_ASSOC);
    if ($game && $game['game_data']) {
        $game['game_data'] = json_decode($game['game_data'], true);
    }
    return $game;
}

function isAdmin($userId) {
    global $pdo;
    $stmt = $pdo->prepare("SELECT is_admin FROM users WHERE id = ?");
    $stmt->execute([$userId]);
    $user = $stmt->fetch(PDO::FETCH_ASSOC);
    return $user && $user['is_admin'] == 1;
}

function requireAdmin() {
    requireLogin();
    if (!isAdmin($_SESSION['user_id'])) {
        header('Location: index.php');
        exit;
    }
}

function deleteGame($gameId) {
    global $pdo;
    $stmt = $pdo->prepare("UPDATE games SET is_deleted = 1 WHERE id = ?");
    return $stmt->execute([$gameId]);
}

function getAllActiveGames() {
    global $pdo;
    $stmt = $pdo->prepare("SELECT g.*, u.username as player1_name, u2.username as player2_name FROM games g LEFT JOIN users u ON g.player1_id = u.id LEFT JOIN users u2 ON g.player2_id = u2.id WHERE g.is_deleted = 0 AND g.status IN ('waiting', 'playing') ORDER BY g.created_at DESC");
    $stmt->execute();
    return $stmt->fetchAll(PDO::FETCH_ASSOC);
}

function cleanupExpiredGames() {
    global $pdo;
    // 删除5分钟前创建且还在waiting状态的房间
    $stmt = $pdo->prepare("UPDATE games SET is_deleted = 1 WHERE status = 'waiting' AND created_at < DATE_SUB(NOW(), INTERVAL 5 MINUTE)");
    $stmt->execute();
    
    // 删除只有一个玩家且超过5分钟的playing状态房间
    $stmt = $pdo->prepare("UPDATE games SET is_deleted = 1 WHERE status = 'playing' AND player2_id IS NULL AND updated_at < DATE_SUB(NOW(), INTERVAL 5 MINUTE)");
    $stmt->execute();
}
?>
