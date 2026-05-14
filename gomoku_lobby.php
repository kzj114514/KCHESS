<?php
require_once 'functions.php';
require_once 'version.php';
requireLogin();

if ($_SERVER['REQUEST_METHOD'] == 'POST' && isset($_POST['create_game'])) {
    // CSRF 验证
    if (!isset($_POST['csrf_token']) || !verifyCsrfToken($_POST['csrf_token'])) {
        die('安全验证失败，请刷新页面重试');
    }
    
    $isHidden = isset($_POST['is_hidden']) ? 1 : 0;
    $gameId = createGame('gomoku', $_SESSION['user_id'], false, $isHidden);
    header('Location: gomoku_multi.php?game_id=' . $gameId);
    exit;
}

if ($_SERVER['REQUEST_METHOD'] == 'POST' && isset($_POST['join_game'])) {
    // CSRF 验证
    if (!isset($_POST['csrf_token']) || !verifyCsrfToken($_POST['csrf_token'])) {
        die('安全验证失败，请刷新页面重试');
    }
    
    $gameId = $_POST['game_id'];
    if (joinGame($gameId, $_SESSION['user_id'])) {
        header('Location: gomoku_multi.php?game_id=' . $gameId);
        exit;
    }
}

$waitingGames = getAllGames('gomoku', $_SESSION['user_id']);
?>
<!DOCTYPE html>
<html lang="zh-CN">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>五子棋大厅 - 棋盘</title>
    <style>
        * { margin: 0; padding: 0; box-sizing: border-box; }
        body { font-family: 'Microsoft YaHei', sans-serif; background: #f5f5f5; min-height: 100vh; -webkit-tap-highlight-color: transparent; }
        .header { padding: 15px 20px; display: flex; flex-wrap: nowrap; justify-content: space-between; align-items: center; gap: 10px; border-bottom: 1px solid #ddd; background: white; }
        .header h1 { color: #333; font-size: 22px; cursor: default; user-select: none; white-space: nowrap; }
        .btn { padding: 10px 16px; border: none; border-radius: 4px; cursor: pointer; text-decoration: none; font-weight: 600; transition: background 0.2s; font-size: 14px; }
        .btn:hover { filter: brightness(0.9); }
        .btn-back { background: #667eea; color: white; }
        .container { max-width: 900px; margin: 30px auto; padding: 0 20px; }
        .create-section { padding: 35px; margin-bottom: 30px; text-align: center; background: white; border-radius: 8px; }
        .create-btn { padding: 15px 40px; background: #667eea; color: white; border: none; border-radius: 4px; font-size: 16px; font-weight: 600; cursor: pointer; -webkit-appearance: none; }
        .create-btn:hover { filter: brightness(0.9); }
        .games-list { padding: 35px; background: white; border-radius: 8px; }
        .games-list h2 { margin-bottom: 25px; color: #333; font-size: 20px; }
        .game-item { display: flex; justify-content: space-between; align-items: center; padding: 15px; border-bottom: 1px solid #eee; }
        .game-item:hover { background: #f8f8f8; }
        .game-item:last-child { border-bottom: none; }
        .game-info { display: flex; align-items: center; gap: 12px; }
        .game-id { background: #667eea; color: white; padding: 4px 12px; border-radius: 15px; font-weight: bold; font-size: 13px; }
        .player-name { font-size: 15px; color: #333; font-weight: 500; }
        .game-buttons { display: flex; gap: 10px; }
        .join-btn { padding: 8px 20px; background: #27ae60; color: white; border: none; border-radius: 4px; cursor: pointer; font-weight: 600; -webkit-appearance: none; font-size: 14px; }
        .join-btn:hover { filter: brightness(0.9); }
        .no-games { color: #666; text-align: center; padding: 50px; font-size: 16px; }
        .refresh-text { color: #999; font-size: 13px; margin-top: 15px; text-align: center; }
        .footer { text-align: center; padding: 40px 20px 30px; color: #b0b0b0; font-size: 12px; }
        
        @media (max-width: 600px) {
            .header { flex-direction: row; text-align: left; padding: 10px 12px; gap: 8px; }
            .header h1 { display: none; }
            .btn { padding: 6px 10px; font-size: 12px; }
            .container { margin: 20px auto; padding: 0 15px; }
            .create-section, .games-list { padding: 20px; }
            .create-btn { padding: 12px 30px; font-size: 15px; }
            .game-item { flex-direction: column; align-items: stretch; gap: 12px; }
            .game-info { flex-direction: column; align-items: flex-start; }
            .player-name { font-size: 14px; }
            .game-buttons { flex-direction: column; gap: 8px; }
            .join-btn { padding: 10px 20px; font-size: 14px; width: 100%; }
        }
    </style>
</head>
<body>
    <div class="header">
        <h1 id="title">五子棋大厅</h1>
        <div class="user-info">
            <a href="index.php" class="btn btn-back">← 返回</a>
        </div>
    </div>
    <div class="container">
        <div class="create-section">
            <form method="POST">
                <?php echo csrfInput(); ?>
                <label style="display: flex; align-items: center; gap: 8px; margin-bottom: 15px; justify-content: center; color: #333; font-size: 14px;">
                    <input type="checkbox" name="is_hidden">
                    隐藏房间（不显示在列表中）
                </label>
                <button type="submit" name="create_game" class="create-btn">创建新房间</button>
            </form>
        </div>
        <div class="games-list">
            <h2>游戏列表</h2>
            <div id="games-container">
                <?php if (empty($waitingGames)): ?>
                    <div class="no-games">暂无游戏，创建一个吧！</div>
                <?php else: ?>
                    <?php foreach ($waitingGames as $game): ?>
                        <div class="game-item">
                            <div class="game-info">
                                <span class="game-id">#<?php echo $game['id']; ?></span>
                                <span class="player-name">
                                    <?php 
                                    if ($game['is_hidden']) echo '[隐藏] ';
                                    if ($game['status'] === 'waiting') {
                                        echo htmlspecialchars($game['player1_name']) . ' - 等待中';
                                    } else {
                                        echo htmlspecialchars($game['player1_name']) . ' vs ' . htmlspecialchars($game['player2_name']);
                                    }
                                    ?>
                                </span>
                            </div>
                            <div class="game-buttons">
                                <?php if ($game['status'] === 'waiting'): ?>
                                    <form method="POST">
                                        <?php echo csrfInput(); ?>
                                        <input type="hidden" name="game_id" value="<?php echo $game['id']; ?>">
                                        <button type="submit" name="join_game" class="join-btn">加入游戏</button>
                                    </form>
                                <?php endif; ?>
                                <a href="gomoku_multi.php?game_id=<?php echo $game['id']; ?>&spectate=1" class="join-btn" style="background: #f39c12; text-align: center; text-decoration: none; display: inline-block;">旁观</a>
                            </div>
                        </div>
                    <?php endforeach; ?>
                <?php endif; ?>
            </div>
            <div class="refresh-text">列表每5秒自动刷新</div>
        </div>
    </div>
    <div class="footer">v<?php echo APP_VERSION; ?></div>

    <script>
        const csrfToken = '<?php echo htmlspecialchars(generateCsrfToken()); ?>';
        
        async function refreshGames() {
            const response = await fetch('api.php?action=poll_games&game_type=gomoku');
            const data = await response.json();
            if (data.success) {
                const container = document.getElementById('games-container');
                if (data.games.length === 0) {
                    container.innerHTML = '<div class="no-games">暂无游戏，创建一个吧！</div>';
                } else {
                    container.innerHTML = data.games.map(game => {
                        let playerText = '';
                        let joinButton = '';
                        
                        let hiddenTag = game.is_hidden ? '[隐藏] ' : '';
                        if (game.status === 'waiting') {
                            playerText = hiddenTag + escapeHtml(game.player1_name) + ' - 等待中';
                            joinButton = `<form method="POST">
                                <input type="hidden" name="csrf_token" value="${csrfToken}">
                                <input type="hidden" name="game_id" value="${game.id}">
                                <button type="submit" name="join_game" class="join-btn">加入游戏</button>
                            </form>`;
                        } else {
                            playerText = hiddenTag + escapeHtml(game.player1_name) + ' vs ' + escapeHtml(game.player2_name);
                        }
                        
                        return `
                        <div class="game-item">
                            <div class="game-info">
                                <span class="game-id">#${game.id}</span>
                                <span class="player-name">${playerText}</span>
                            </div>
                            <div class="game-buttons">
                                ${joinButton}
                                <a href="gomoku_multi.php?game_id=${game.id}&spectate=1" class="join-btn" style="background: #f39c12; text-align: center; text-decoration: none; display: inline-block;">旁观</a>
                            </div>
                        </div>
                        `;
                    }).join('');
                }
            }
        }
        function escapeHtml(text) {
            const div = document.createElement('div');
            div.textContent = text;
            return div.innerHTML;
        }
        setInterval(refreshGames, 5000);
    </script>
</body>
</html>
