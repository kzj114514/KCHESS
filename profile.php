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
    <title>个人中心 - 棋盘</title>
    <style>
        * { margin: 0; padding: 0; box-sizing: border-box; }
        body { font-family: 'Microsoft YaHei', sans-serif; background: #f5f5f5; min-height: 100vh; }
        .header { padding: 15px 20px; display: flex; flex-wrap: nowrap; justify-content: space-between; align-items: center; gap: 10px; border-bottom: 1px solid #ddd; background: white; }
        .header h1 { color: #333; font-size: 22px; cursor: default; user-select: none; white-space: nowrap; }
        .btn { padding: 10px 16px; border: none; border-radius: 4px; cursor: pointer; text-decoration: none; font-weight: 600; transition: background 0.2s; font-size: 14px; }
        .btn:hover { filter: brightness(0.9); }
        .btn-back { background: #667eea; color: white; }
        .container { max-width: 800px; margin: 30px auto; padding: 0 20px; }
        .profile-card { padding: 25px; background: white; border-radius: 8px; }
        .username { font-size: 28px; font-weight: bold; color: #333; margin-bottom: 10px; }
        .rating { font-size: 38px; font-weight: bold; color: #667eea; margin-bottom: 25px; }
        .stats { display: grid; grid-template-columns: repeat(3, 1fr); gap: 15px; margin-bottom: 25px; }
        .stat-card { padding: 18px; text-align: center; }
        .stat-value { font-size: 28px; font-weight: bold; color: #333; }
        .stat-label { color: #666; margin-top: 5px; font-size: 14px; }
        .wins .stat-value { color: #27ae60; }
        .losses .stat-value { color: #e74c3c; }
        .draws .stat-value { color: #f39c12; }
        .footer { text-align: center; padding: 40px 20px 30px; color: #b0b0b0; font-size: 12px; }
        @media (max-width: 600px) {
            .header { flex-direction: row; text-align: left; padding: 10px 12px; gap: 8px; }
            .header h1 { display: none; }
            .btn { padding: 6px 10px; font-size: 12px; }
            .container { margin: 20px auto; padding: 0 15px; }
            .profile-card { padding: 20px; }
            .username { font-size: 24px; }
            .rating { font-size: 32px; }
            .stats { gap: 10px; }
            .stat-card { padding: 15px; }
            .stat-value { font-size: 24px; }
            .stat-label { font-size: 12px; }
        }
        @media (max-width: 360px) {
            .stats { grid-template-columns: 1fr; }
        }
    </style>
</head>
<body>
    <div class="header">
        <h1 id="title">个人中心</h1>
        <div class="user-info">
            <a href="index.php" class="btn btn-back">← 返回</a>
        </div>
    </div>
    <div class="container">
        <div class="profile-card">
            <div class="username"><?php echo htmlspecialchars($user['username']); ?></div>
            <div class="rating"><?php echo $user['rating']; ?> 积分</div>
            <div class="stats">
                <div class="stat-card wins">
                    <div class="stat-value"><?php echo $user['wins']; ?></div>
                    <div class="stat-label">胜利</div>
                </div>
                <div class="stat-card losses">
                    <div class="stat-value"><?php echo $user['losses']; ?></div>
                    <div class="stat-label">失败</div>
                </div>
                <div class="stat-card draws">
                    <div class="stat-value"><?php echo $user['draws']; ?></div>
                    <div class="stat-label">平局</div>
                </div>
            </div>
        </div>
    </div>
    <div class="footer">v<?php echo APP_VERSION; ?></div>
</body>
</html>
