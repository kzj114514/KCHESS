<?php
require_once 'functions.php';
require_once 'version.php';
requireLogin();
$user = getUser($_SESSION['user_id']);
?>
<!DOCTYPE html>
<html lang="zh-CN">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>棋盘</title>
    <style>
        * { margin: 0; padding: 0; box-sizing: border-box; }
        body { font-family: 'Microsoft YaHei', sans-serif; background: #f5f5f5; min-height: 100vh; }
        .header { padding: 15px 20px; display: flex; flex-wrap: nowrap; justify-content: space-between; align-items: center; gap: 10px; border-bottom: 1px solid #ddd; }
        .header h1 { color: #333; font-size: 22px; cursor: default; user-select: none; white-space: nowrap; }
        .user-info { display: flex; align-items: center; flex-wrap: nowrap; gap: 8px; color: #333; }
        .user-name { font-weight: bold; }
        .user-rating { background: #e0e0e0; padding: 5px 12px; border-radius: 4px; font-weight: bold; font-size: 14px; }
        .btn { padding: 10px 16px; border: none; border-radius: 4px; cursor: pointer; text-decoration: none; font-weight: 600; transition: background 0.2s; font-size: 14px; }
        .btn:hover { filter: brightness(0.9); }
        .btn-profile { background: #667eea; color: white; }
        .btn-admin { background: #f39c12; color: white; display: none; }
        .btn-admin.visible { display: inline-block; }
        .btn-logout { background: #e74c3c; color: white; }
        .container { max-width: 800px; margin: 30px auto; padding: 0 20px; }
        .welcome { text-align: center; color: #333; margin-bottom: 30px; }
        .welcome h2 { font-size: 24px; margin-bottom: 10px; }
        .games-list { display: flex; flex-direction: column; gap: 20px; }
        .game-item { border-bottom: 1px solid #eee; padding-bottom: 25px; }
        .game-item:last-child { border-bottom: none; }
        .game-title { color: #333; font-size: 22px; margin-bottom: 10px; }
        .game-desc { color: #666; margin-bottom: 15px; font-size: 14px; }
        .game-actions { display: flex; gap: 10px; flex-wrap: wrap; }
        .game-btn { padding: 12px 20px; border: none; border-radius: 4px; font-size: 14px; font-weight: 600; cursor: pointer; transition: background 0.2s; text-decoration: none; display: inline-block; }
        .game-btn:hover { filter: brightness(0.9); }
        .game-btn-ai { background: #667eea; color: white; }
        .game-btn-multi { background: #f5576c; color: white; }
        .game-btn-coming { background: #ccc; color: #666; cursor: not-allowed; }
        .footer { text-align: center; padding: 40px 20px 30px; color: #b0b0b0; font-size: 12px; }
        @media (max-width: 600px) {
            .header { flex-direction: row; text-align: left; padding: 10px 12px; gap: 8px; }
            .header h1 { display: none; }
            .user-info { justify-content: flex-end; gap: 6px; }
            .user-name { font-size: 14px; }
            .user-rating { padding: 3px 8px; font-size: 12px; }
            .btn { padding: 6px 10px; font-size: 12px; }
            .welcome h2 { font-size: 20px; }
            .game-actions { width: 100%; }
            .game-btn { flex: 1; text-align: center; min-width: 120px; }
        }
    </style>
</head>
<body>
    <div class="header">
        <h1 id="title">棋盘</h1>
        <div class="user-info">
            <span class="user-name" id="userName"><?php echo htmlspecialchars($_SESSION['username']); ?></span>
            <span class="user-rating"><?php echo $user['rating']; ?> 分</span>
            <a href="profile.php" class="btn btn-profile">个人中心</a>
            <?php if (isAdmin($_SESSION['user_id'])): ?>
                <a href="admin.php" class="btn btn-admin" id="adminBtn">管理面板</a>
            <?php endif; ?>
            <form method="POST" action="logout.php" style="display: inline;">
                <?php echo csrfInput(); ?>
                <button type="submit" class="btn btn-logout" style="border: none; cursor: pointer;">退出登录</button>
            </form>
        </div>
    </div>
    <div class="container">
        <div class="welcome">
            <h2>选择你喜欢的游戏</h2>
            <p>支持人机对战和多人联机，游戏胜利可获得积分！</p>
        </div>
        <div class="games-list">
            <div class="game-item">
                <h3 class="game-title">五子棋</h3>
                <p class="game-desc">经典五子连珠游戏，谁先连成五子谁获胜</p>
                <div class="game-actions">
                    <a href="gomoku.php?mode=ai" class="game-btn game-btn-ai">人机对战</a>
                    <a href="gomoku_lobby.php" class="game-btn game-btn-multi">多人对战</a>
                </div>
            </div>
            <div class="game-item">
                <h3 class="game-title">围棋</h3>
                <p class="game-desc">博大精深的策略游戏，圈地占空，以目数定胜负</p>
                <div class="game-actions">
                    <span class="game-btn game-btn-coming">敬请期待</span>
                </div>
            </div>
        </div>
    </div>

    <script>
        <?php if (isAdmin($_SESSION['user_id'])): ?>
        let clickCount = 0;
        let lastClickTime = 0;
        const title = document.getElementById('title');
        const userName = document.getElementById('userName');
        const adminBtn = document.getElementById('adminBtn');
        
        function handleClick(e) {
            const now = Date.now();
            
            // 如果两次点击间隔超过1秒，重置计数
            if (now - lastClickTime > 1000) {
                clickCount = 0;
            }
            
            lastClickTime = now;
            clickCount++;
            
            if (clickCount >= 10) {
                adminBtn.classList.add('visible');
                clickCount = 0;
            }
        }
        
        title.addEventListener('click', handleClick);
        userName.addEventListener('click', handleClick);
        <?php endif; ?>
    </script>
    <div class="footer">
        v<?php echo APP_VERSION; ?>
    </div>
</body>
</html>
