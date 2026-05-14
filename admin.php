<?php
session_start();
require_once 'functions.php';
require_once 'version.php';
requireAdmin();

if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['delete_game'])) {
    // CSRF 验证
    if (!isset($_POST['csrf_token']) || !verifyCsrfToken($_POST['csrf_token'])) {
        die('安全验证失败，请刷新页面重试');
    }
    
    $gameId = intval($_POST['game_id']);
    deleteGame($gameId);
    header('Location: admin.php');
    exit;
}

$games = getAllActiveGames();
?>
<!DOCTYPE html>
<html lang="zh-CN">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>管理面板</title>
    <style>
        * { margin: 0; padding: 0; box-sizing: border-box; }
        body { font-family: 'Microsoft YaHei', sans-serif; background: #f5f5f5; min-height: 100vh; padding: 20px; }
        .header { max-width: 1000px; margin: 0 auto 30px; display: flex; justify-content: space-between; align-items: center; }
        .back-btn { padding: 10px 20px; background: #666; color: white; border: none; border-radius: 4px; cursor: pointer; text-decoration: none; }
        h1 { color: #333; font-size: 32px; }
        .container { max-width: 1000px; margin: 0 auto; }
        .games-list { background: white; padding: 30px; border: 1px solid #eee; }
        .games-list h2 { margin-bottom: 20px; color: #333; }
        .game-item { display: flex; justify-content: space-between; align-items: center; padding: 15px; border-bottom: 1px solid #eee; gap: 15px; }
        .game-item:last-child { border-bottom: none; }
        .game-info { flex: 1; }
        .game-id { color: #666; font-size: 14px; }
        .game-type { color: #667eea; font-weight: bold; }
        .players { color: #333; margin-top: 5px; }
        .delete-btn { padding: 8px 20px; background: #e74c3c; color: white; border: none; border-radius: 4px; cursor: pointer; }
        .delete-btn:hover { filter: brightness(0.9); }
        .no-games { color: #666; text-align: center; padding: 30px; }
        .footer { text-align: center; padding: 40px 20px 30px; color: #b0b0b0; font-size: 12px; }
        
        @media (max-width: 600px) {
            body { padding: 15px; }
            h1 { font-size: 24px; }
            .games-list { padding: 20px; }
            .game-item { flex-direction: column; align-items: stretch; }
            .delete-btn { padding: 10px 20px; width: 100%; }
        }
    </style>
</head>
<body>
    <div class="header">
        <a href="index.php" class="back-btn">返回主页</a>
        <h1>管理面板</h1>
        <div></div>
    </div>
    
    <div class="container">
        <div class="games-list">
            <h2>所有对局</h2>
            <?php if (count($games) > 0): ?>
                <?php foreach ($games as $game): ?>
                    <div class="game-item">
                        <div class="game-info">
                            <div>
                                <span class="game-id">#<?php echo $game['id']; ?></span>
                                <span class="game-type"><?php echo $game['game_type'] === 'gomoku' ? '五子棋' : '围棋'; ?></span>
                            </div>
                            <div class="players">
                                <?php echo htmlspecialchars($game['player1_name']); ?>
                                <?php if ($game['player2_name']): ?>
                                    vs <?php echo htmlspecialchars($game['player2_name']); ?>
                                <?php endif; ?>
                            </div>
                        </div>
                        <form method="POST">
                            <?php echo csrfInput(); ?>
                            <input type="hidden" name="game_id" value="<?php echo $game['id']; ?>">
                            <button type="submit" name="delete_game" class="delete-btn">删除房间</button>
                        </form>
                    </div>
                <?php endforeach; ?>
            <?php else: ?>
                <p class="no-games">暂无对局</p>
            <?php endif; ?>
        </div>
    </div>
    <div class="footer">v<?php echo APP_VERSION; ?></div>
</body>
</html>
