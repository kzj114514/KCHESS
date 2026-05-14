<?php
require_once 'functions.php';
require_once 'version.php';
requireLogin();

$user = getUser($_SESSION['user_id']);

$gameId = isset($_GET['game_id']) ? $_GET['game_id'] : 0;
if (!$gameId) {
    header('Location: go_lobby.php');
    exit;
}

$isSpectator = isset($_GET['spectate']) ? true : false;

$game = getGame($gameId);
if (!$game) {
    header('Location: go_lobby.php');
    exit;
}

$playerColor = $game['player1_id'] == $_SESSION['user_id'] ? 'black' : 'white';
$player1 = getUser($game['player1_id']);
$player2 = $game['player2_id'] ? getUser($game['player2_id']) : null;

// 如果不是玩家且不是旁观模式，重定向
if (!$isSpectator && $game['player1_id'] != $_SESSION['user_id'] && $game['player2_id'] != $_SESSION['user_id']) {
    $isSpectator = true;
}
?>
<!DOCTYPE html>
<html lang="zh-CN">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>围棋对战 - c棋盘</title>
    <style>
        * { margin: 0; padding: 0; box-sizing: border-box; }
        body { font-family: 'Microsoft YaHei', sans-serif; background: #f5f5f5; min-height: 100vh; -webkit-tap-highlight-color: transparent; }
        .header { padding: 15px 20px; display: flex; flex-wrap: nowrap; justify-content: space-between; align-items: center; gap: 10px; border-bottom: 1px solid #ddd; background: white; }
        .header h1 { color: #333; font-size: 22px; cursor: default; user-select: none; white-space: nowrap; }
        .user-info { display: flex; align-items: center; flex-wrap: nowrap; gap: 8px; color: #333; }
        .user-name { font-weight: bold; }
        .user-rating { background: #e0e0e0; padding: 5px 12px; border-radius: 4px; font-weight: bold; font-size: 14px; }
        .btn { padding: 10px 16px; border: none; border-radius: 4px; cursor: pointer; text-decoration: none; font-weight: 600; transition: background 0.2s; font-size: 14px; }
        .btn:hover { filter: brightness(0.9); }
        .btn-back { background: #667eea; color: white; }
        .btn-admin { background: #f39c12; color: white; display: none; }
        .btn-admin.visible { display: inline-block; }
        .btn-logout { background: #e74c3c; color: white; }
        .game-info { color: #333; font-size: 20px; }
        .footer { text-align: center; padding: 40px 20px 30px; color: #b0b0b0; font-size: 12px; }
        .game-container { display: flex; gap: 30px; align-items: flex-start; flex-wrap: wrap; justify-content: center; }
        .players-info { padding: 25px; min-width: 200px; width: 100%; max-width: 400px; order: 2; }
        .player-card { padding: 15px; margin-bottom: 15px; }
        .player-card.active { color: #667eea; font-weight: bold; }
        .player-card.inactive { color: #666; }
        .player-name { font-weight: bold; font-size: 18px; }
        .player-color { font-size: 14px; opacity: 0.8; margin-top: 5px; }
        .board-container { background: #DEB887; padding: 20px; order: 1; }
        #board { display: grid; grid-template-columns: repeat(19, 28px); grid-template-rows: repeat(19, 28px); gap: 0; }
        .cell { width: 28px; height: 28px; position: relative; cursor: pointer; display: flex; align-items: center; justify-content: center; }
        .cell::before { content: ''; position: absolute; width: 100%; height: 1px; background: #000; }
        .cell::after { content: ''; position: absolute; width: 1px; height: 100%; background: #000; }
        .cell.star::before { content: ''; width: 8px; height: 8px; background: #000; border-radius: 50%; position: absolute; z-index: 0; }
        .piece { width: 24px; height: 24px; border-radius: 50%; position: relative; z-index: 1; box-shadow: 1px 1px 2px rgba(0,0,0,0.3); }
        .piece.black { background: #000; }
        .piece.white { background: #fff; border: 1px solid #000; }
        .cell:hover:not(.has-piece)::before { content: ''; width: 24px; height: 24px; border-radius: 50%; background: rgba(0,0,0,0.2); position: absolute; z-index: 1; }
        .cell.last-move { box-shadow: 0 0 0 3px #f39c12; }
        .status { margin-top: 20px; color: #333; font-size: 24px; font-weight: bold; text-align: center; }
        .waiting-text { color: #f39c12; animation: pulse 1.5s infinite; }
        @keyframes pulse { 0%, 100% { opacity: 1; } 50% { opacity: 0.5; } }
        .chat-container { padding: 15px; min-width: 250px; display: flex; flex-direction: column; height: 400px; border-top: 1px solid #eee; }
        .chat-header { font-weight: bold; font-size: 18px; color: #333; margin-bottom: 10px; padding-bottom: 10px; border-bottom: 1px solid #eee; }
        .chat-messages { flex: 1; overflow-y: auto; margin-bottom: 10px; padding-right: 5px; }
        .chat-message { margin-bottom: 8px; padding: 8px; background: #f0f0f0; border-radius: 4px; font-size: 14px; }
        .chat-message .username { font-weight: bold; color: #667eea; margin-right: 5px; }
        .chat-message .text { color: #333; word-break: break-word; }
        .chat-input { display: flex; gap: 10px; }
        .chat-input input { flex: 1; padding: 10px; border: 1px solid #ddd; border-radius: 4px; font-size: 14px; }
        .chat-input button { padding: 10px 20px; background: #667eea; color: white; border: none; border-radius: 4px; cursor: pointer; font-size: 14px; }
        .chat-input button:hover { filter: brightness(0.9); }
        .chat-messages::-webkit-scrollbar { width: 6px; }
        .chat-messages::-webkit-scrollbar-thumb { background: #ccc; border-radius: 3px; }
        .buttons { margin-top: 15px; display: flex; gap: 15px; width: 100%; justify-content: center; }
        .btn { padding: 12px 30px; background: #667eea; color: white; border: none; border-radius: 4px; font-size: 18px; cursor: pointer; }
        .btn:hover { filter: brightness(0.9); }
        
        .delete-room-btn {
            padding: 10px 20px;
            background: #e74c3c;
            color: white;
            border: none;
            border-radius: 4px;
            cursor: pointer;
            font-size: 14px;
            white-space: nowrap;
        }
        
        .delete-room-btn:hover {
            filter: brightness(0.9);
        }
        
        .modal {
            position: fixed;
            top: 0;
            left: 0;
            right: 0;
            bottom: 0;
            background: rgba(0, 0, 0, 0.5);
            display: flex;
            align-items: center;
            justify-content: center;
            z-index: 1000;
        }
        
        .modal-content {
            background: white;
            padding: 40px;
            border-radius: 8px;
            text-align: center;
            max-width: 400px;
            width: 90%;
        }
        
        .modal-title {
            font-size: 28px;
            font-weight: bold;
            margin-bottom: 20px;
            color: #333;
        }
        
        .modal-title.win {
            color: #27ae60;
        }
        
        .modal-title.lose {
            color: #e74c3c;
        }
        
        .modal-title.deleted {
            color: #666;
        }
        
        .modal-btn {
            padding: 12px 30px;
            background: #667eea;
            color: white;
            border: none;
            border-radius: 4px;
            font-size: 16px;
            cursor: pointer;
            margin-top: 20px;
        }
        
        .modal-btn:hover {
            filter: brightness(0.9);
        }
        
        @media (max-width: 600px) {
            .header { flex-direction: row; text-align: left; padding: 10px 12px; gap: 8px; }
            .header h1 { display: none; }
            .user-info { justify-content: flex-end; gap: 6px; }
            .user-name { font-size: 14px; }
            .user-rating { padding: 3px 8px; font-size: 12px; }
            .btn { padding: 6px 10px; font-size: 12px; }
            #board { grid-template-columns: repeat(19, 18px); grid-template-rows: repeat(19, 18px); }
            .cell { width: 18px; height: 18px; }
            .piece { width: 14px; height: 14px; }
            .cell:hover:not(.has-piece)::before { width: 14px; height: 14px; }
            .cell.last-move { box-shadow: 0 0 0 2px #f39c12; }
            .board-container { padding: 15px; order: 1; }
            .players-info { order: 2; padding: 15px; }
            .chat-container { order: 3; width: 100%; max-width: none; height: 300px; }
            .status { font-size: 18px; }
        }
        
        @media (max-width: 900px) {
            .game-container { flex-wrap: wrap; }
            .chat-container { width: 100%; max-width: none; height: 300px; }
        }
        
        @media (min-width: 601px) and (max-width: 800px) {
            #board { grid-template-columns: repeat(19, 22px); grid-template-rows: repeat(19, 22px); }
            .cell { width: 22px; height: 22px; }
            .piece { width: 18px; height: 18px; }
            .cell:hover:not(.has-piece)::before { width: 18px; height: 18px; }
        }
    </style>
</head>
<body>
    <div class="header">
        <h1 id="title">棋盘</h1>
        <div class="user-info">
            <span class="user-name" id="userName"><?php echo htmlspecialchars($_SESSION['username']); ?></span>
            <span class="user-rating"><?php echo $user['rating']; ?> 分</span>
            <a href="go_lobby.php" class="btn btn-back">返回大厅</a>
            <?php if (isAdmin($_SESSION['user_id'])): ?>
                <a href="admin.php" class="btn btn-admin" id="adminBtn">管理面板</a>
            <?php endif; ?>
            <a href="index.php" class="btn btn-logout">首页</a>
        </div>
    </div>
    <div style="text-align: center; padding: 20px; font-size: 18px; color: #333;">
        房间 #<?php echo $gameId; ?><?php echo $isSpectator ? ' - 旁观模式' : ''; ?>
    </div>
    <div class="game-container">
        <div class="players-info">
            <div class="player-card" id="player1-card">
                <div class="player-name"><?php echo htmlspecialchars($player1['username']); ?></div>
                <div class="player-color">黑棋</div>
            </div>
            <div class="player-card" id="player2-card">
                <div class="player-name"><?php echo $player2 ? htmlspecialchars($player2['username']) : '等待中...'; ?></div>
                <div class="player-color">白棋</div>
            </div>
            <div class="buttons">
                <button class="btn" onclick="pass()">跳过</button>
            </div>
            
            <?php if (!$isSpectator && $game['player1_id'] == $_SESSION['user_id']): ?>
            <div style="margin-top: 20px;">
                <button class="delete-room-btn" onclick="deleteRoom()">删除房间</button>
            </div>
            <?php endif; ?>
        </div>
        <div class="board-container">
            <div id="board"></div>
        </div>
        <div class="chat-container">
            <div class="chat-header">聊天</div>
            <div class="chat-messages" id="chat-messages"></div>
            <div class="chat-input">
                <input type="text" id="message-input" placeholder="输入消息..." autocomplete="off">
                <button id="send-btn" onclick="sendMessage()">发送</button>
            </div>
        </div>
    </div>
    <div class="status" id="status">等待对手...</div>

    <script>
        const csrfToken = '<?php echo htmlspecialchars(generateCsrfToken()); ?>';
        const BOARD_SIZE = 19;
        const STAR_POINTS = [[3, 3], [3, 9], [3, 15], [9, 3], [9, 9], [9, 15], [15, 3], [15, 9], [15, 15]];
        let board = [];
        let currentPlayer = 'black';
        let consecutivePasses = 0;
        let gameOver = false;
        let gameWinnerId = null;
        const gameId = '<?php echo $gameId; ?>';
        const myColor = '<?php echo $playerColor; ?>';
        const myId = <?php echo $_SESSION['user_id']; ?>;
        let rawGameData = <?php echo json_encode($game['game_data'] ?: []); ?>;
        let gameData = [];
        let lastMove = null;
        let pollInterval = null;
        let messagePollInterval = null;
        let lastMessageId = 0;
        let lastHeartbeat = Date.now();
        let heartbeatInterval = null;
        const isSpectator = <?php echo $isSpectator ? 'true' : 'false'; ?>;
        const isPlayer = <?php echo ($game['player1_id'] == $_SESSION['user_id'] || $game['player2_id'] == $_SESSION['user_id']) ? 'true' : 'false'; ?>;
        let currentPlayer2Id = <?php echo $game['player2_id'] ?: 'null'; ?>;
        let lastMoveTime = 0; // 记录最后一次落子时间，防止立即被覆盖

        // 安全解析 gameData
        if (rawGameData && Array.isArray(rawGameData)) {
            gameData = rawGameData;
        } else if (typeof rawGameData === 'string' && rawGameData) {
            try {
                gameData = JSON.parse(rawGameData);
                if (!Array.isArray(gameData)) {
                    gameData = [];
                }
            } catch (e) {
                gameData = [];
            }
        } else {
            gameData = [];
        }

        function safeInitBoard() {
            // 确保 board 元素存在
            const boardEl = document.getElementById('board');
            if (!boardEl) {
                console.error('Board element not found! Retrying in 100ms...');
                setTimeout(safeInitBoard, 100);
                return;
            }
            initBoard();
        }
        
        function initBoard() {
            // 确保棋盘总是被初始化
            board = Array(BOARD_SIZE).fill(null).map(() => Array(BOARD_SIZE).fill(null));
            currentPlayer = 'black';
            consecutivePasses = 0;
            gameOver = false;
            lastMove = null;
            
            // 尝试恢复已有棋步
            if (gameData && Array.isArray(gameData) && gameData.length > 0) {
                applyGameData(gameData);
            }
            
            updateStatus();
            renderBoard(); // 总是渲染棋盘
        }

        function renderBoard() {
            const boardEl = document.getElementById('board');
            boardEl.innerHTML = '';
            for (let i = 0; i < BOARD_SIZE; i++) {
                for (let j = 0; j < BOARD_SIZE; j++) {
                    const cell = document.createElement('div');
                    cell.className = 'cell';
                    if (STAR_POINTS.some(p => p[0] === i && p[1] === j)) {
                        cell.classList.add('star');
                    }
                    if (isSpectator) {
                        cell.style.cursor = 'default';
                    }
                    if (lastMove && lastMove.row === i && lastMove.col === j) {
                        cell.classList.add('last-move');
                    }
                    if (board[i][j]) {
                        cell.classList.add('has-piece');
                        const piece = document.createElement('div');
                        piece.className = `piece ${board[i][j]}`;
                        cell.appendChild(piece);
                    }
                    cell.onclick = () => makeMove(i, j);
                    boardEl.appendChild(cell);
                }
            }
        }

        async function makeMove(row, col) {
            if (isSpectator) {
                document.getElementById('status').textContent = '旁观者不能落子';
                return;
            }
            if (gameOver || board[row][col] || currentPlayer !== myColor) return;

            // 记录落子时间，防止立即被轮询覆盖
            lastMoveTime = Date.now();
            
            board[row][col] = myColor;
            lastMove = { row, col, player: myColor, type: 'move' };
            gameData.push(lastMove);
            consecutivePasses = 0;

            // 清除之前的高亮
            document.querySelectorAll('.cell.last-move').forEach(c => c.classList.remove('last-move'));

            const opponent = myColor === 'black' ? 'white' : 'black';
            const captured = [];
            for (const [dr, dc] of [[0, 1], [0, -1], [1, 0], [-1, 0]]) {
                const nr = row + dr;
                const nc = col + dc;
                if (nr >= 0 && nr < BOARD_SIZE && nc >= 0 && nc < BOARD_SIZE && board[nr][nc] === opponent) {
                    const group = getGroup(nr, nc);
                    if (getLiberties(group).length === 0) {
                        captured.push(...group);
                    }
                }
            }

            captured.forEach(([r, c]) => board[r][c] = null);

            if (captured.length === 0) {
                const group = getGroup(row, col);
                if (getLiberties(group).length === 0) {
                    board[row][col] = null;
                    gameData.pop();
                    lastMove = null;
                    return;
                }
            }

            currentPlayer = currentPlayer === 'black' ? 'white' : 'black';
            updateStatus();
            renderBoard();
            await saveGame();
        }

        function getGroup(row, col) {
            const color = board[row][col];
            if (!color) return [];
            const group = [];
            const visited = new Set();
            const stack = [[row, col]];
            while (stack.length > 0) {
                const [r, c] = stack.pop();
                const key = `${r},${c}`;
                if (visited.has(key) || r < 0 || r >= BOARD_SIZE || c < 0 || c >= BOARD_SIZE || board[r][c] !== color) continue;
                visited.add(key);
                group.push([r, c]);
                stack.push([r + 1, c], [r - 1, c], [r, c + 1], [r, c - 1]);
            }
            return group;
        }

        function getLiberties(group) {
            const liberties = new Set();
            group.forEach(([r, c]) => {
                for (const [dr, dc] of [[0, 1], [0, -1], [1, 0], [-1, 0]]) {
                    const nr = r + dr;
                    const nc = c + dc;
                    if (nr >= 0 && nr < BOARD_SIZE && nc >= 0 && nc < BOARD_SIZE && !board[nr][nc]) {
                        liberties.add(`${nr},${nc}`);
                    }
                }
            });
            return [...liberties];
        }

        async function pass() {
            if (isSpectator) {
                document.getElementById('status').textContent = '旁观者不能操作';
                return;
            }
            if (gameOver || currentPlayer !== myColor) return;
            consecutivePasses++;
            gameData.push({ player: myColor, type: 'pass' });
            
            if (consecutivePasses >= 2) {
                gameOver = true;
                gameWinnerId = myId;
                document.getElementById('status').textContent = '游戏结束！';
                showWinModal();
                await saveGame(myId);
                clearInterval(pollInterval);
                return;
            }
            
            currentPlayer = currentPlayer === 'black' ? 'white' : 'black';
            updateStatus();
            await saveGame();
        }

        function updateStatus() {
            const p1Card = document.getElementById('player1-card');
            const p2Card = document.getElementById('player2-card');
            
            p1Card.className = 'player-card ' + (currentPlayer === 'black' ? 'active' : 'inactive');
            p2Card.className = 'player-card ' + (currentPlayer === 'white' ? 'active' : 'inactive');
            
            if (gameOver) return;
            const statusEl = document.getElementById('status');
            if (isSpectator) {
                statusEl.textContent = currentPlayer === 'black' ? '黑方下棋中...' : '白方下棋中...';
                statusEl.className = 'status';
            } else if (currentPlayer === myColor) {
                statusEl.textContent = '轮到你下棋了！';
                statusEl.className = 'status';
            } else {
                statusEl.textContent = '等待对手下棋...';
                statusEl.className = 'status waiting-text';
            }
        }
        
        async function saveGame(winnerId = null) {
            await fetch('api.php?action=save_game', {
                method: 'POST',
                headers: { 
                    'Content-Type': 'application/json',
                    'X-CSRF-Token': csrfToken
                },
                body: JSON.stringify({
                    game_id: gameId,
                    game_data: gameData,
                    current_turn: currentPlayer,
                    status: gameOver ? 'finished' : 'playing',
                    winner_id: winnerId
                })
            });
        }
        
        async function pollGame() {
            const response = await fetch(`api.php?action=get_game&game_id=${gameId}`);
            const data = await response.json();
            
            if (data.deleted) {
                showDeletedModal();
                return;
            }
            
            if (data.success && data.game) {
                // 检查是否有对手加入
                if (data.game.player2_id && data.game.player2_id !== currentPlayer2Id) {
                    currentPlayer2Id = data.game.player2_id;
                    
                    // 更新玩家信息显示
                    const player2Card = document.getElementById('player2-card');
                    if (player2Card && data.game.player2_name) {
                        const nameElement = player2Card.querySelector('.player-name');
                        if (nameElement) {
                            nameElement.textContent = data.game.player2_name;
                        }
                    }
                    
                    // 更新状态显示，游戏开始！
                    if (!isSpectator) {
                        updateStatus();
                    }
                }
                
                // 安全解析 game_data
                let serverGameData = data.game.game_data;
                if (serverGameData && typeof serverGameData === 'string' && serverGameData.trim()) {
                    try {
                        serverGameData = JSON.parse(serverGameData);
                    } catch (e) {
                        serverGameData = [];
                    }
                }
                if (!serverGameData || !Array.isArray(serverGameData)) {
                    serverGameData = [];
                }
                
                // 只在数据真正变化时更新，并且在1秒内刚落子不更新，防止立即被覆盖
                const timeSinceLastMove = Date.now() - lastMoveTime;
                if (serverGameData.length !== gameData.length && timeSinceLastMove > 1000) {
                    applyGameData(serverGameData);
                    gameData = serverGameData;
                    updateStatus();
                }
                
                // 处理游戏结束状态
                if (data.game.status === 'finished' && !gameOver) {
                    gameOver = true;
                    gameWinnerId = data.game.winner_id;
                    if (isSpectator) {
                        document.getElementById('status').textContent = (gameWinnerId == <?php echo $game['player1_id']; ?>) ? '黑方获胜！' : '白方获胜！';
                    } else if (gameWinnerId == myId) {
                        document.getElementById('status').textContent = '你获胜了！';
                        showWinModal();
                    } else {
                        document.getElementById('status').textContent = '你输了！';
                        showLoseModal();
                    }
                    clearInterval(pollInterval);
                }
            }
        }
        
        function applyGameData(newGameData) {
            board = Array(BOARD_SIZE).fill(null).map(() => Array(BOARD_SIZE).fill(null));
            consecutivePasses = 0;
            lastMove = null;
            
            // 清除之前的高亮
            document.querySelectorAll('.cell.last-move').forEach(c => c.classList.remove('last-move'));
            
            newGameData.forEach(move => {
                if (move.type === 'pass') {
                    consecutivePasses++;
                    currentPlayer = move.player === 'black' ? 'white' : 'black';
                } else {
                    board[move.row][move.col] = move.player;
                    consecutivePasses = 0;
                    lastMove = move;
                    
                    const opponent = move.player === 'black' ? 'white' : 'black';
                    const captured = [];
                    for (const [dr, dc] of [[0, 1], [0, -1], [1, 0], [-1, 0]]) {
                        const nr = move.row + dr;
                        const nc = move.col + dc;
                        if (nr >= 0 && nr < BOARD_SIZE && nc >= 0 && nc < BOARD_SIZE && board[nr][nc] === opponent) {
                            const group = getGroup(nr, nc);
                            if (getLiberties(group).length === 0) {
                                captured.push(...group);
                            }
                        }
                    }
                    captured.forEach(([r, c]) => board[r][c] = null);
                    
                    currentPlayer = move.player === 'black' ? 'white' : 'black';
                }
            });
            
            renderBoard();
        }
        
        function showWinModal() {
            const modal = document.createElement('div');
            modal.className = 'modal';
            modal.innerHTML = `
                <div class="modal-content">
                    <div class="modal-title win">恭喜！你获胜了！</div>
                    <button class="modal-btn" onclick="window.location.href='go_lobby.php'">返回大厅</button>
                </div>
            `;
            document.body.appendChild(modal);
        }
        
        function showLoseModal() {
            const modal = document.createElement('div');
            modal.className = 'modal';
            modal.innerHTML = `
                <div class="modal-content">
                    <div class="modal-title lose">很遗憾，你输了！</div>
                    <button class="modal-btn" onclick="window.location.href='go_lobby.php'">返回大厅</button>
                </div>
            `;
            document.body.appendChild(modal);
        }
        
        function showEndModal() {
            if (gameWinnerId == myId) {
                showWinModal();
            } else {
                showLoseModal();
            }
        }
        
        function showDeletedModal() {
            clearInterval(pollInterval);
            clearInterval(messagePollInterval);
            if (heartbeatInterval) clearInterval(heartbeatInterval);
            
            const modal = document.createElement('div');
            modal.className = 'modal';
            modal.innerHTML = `
                <div class="modal-content">
                    <div class="modal-title deleted">房间已被清空</div>
                    <button class="modal-btn" onclick="window.location.href='go_lobby.php'">返回大厅</button>
                </div>
            `;
            document.body.appendChild(modal);
        }

        // 确保 DOM 完全加载后再初始化棋盘
        if (document.readyState === 'loading') {
            document.addEventListener('DOMContentLoaded', function() {
                safeInitBoard();
            });
        } else {
            safeInitBoard();
        }
        
        pollInterval = setInterval(pollGame, 1000);
        messagePollInterval = setInterval(pollMessages, 1000);
        pollMessages();
        
        // 弃局检测 - 只有玩家才检测
        if (isPlayer && !isSpectator) {
            // 更新心跳时间
            ['mousemove', 'click', 'keypress', 'scroll'].forEach(event => {
                document.addEventListener(event, () => {
                    lastHeartbeat = Date.now();
                });
            });
            
            // 页面可见性变化
            document.addEventListener('visibilitychange', () => {
                if (!document.hidden) {
                    lastHeartbeat = Date.now();
                }
            });
            
            // 每20秒检查一次
            heartbeatInterval = setInterval(checkHeartbeat, 20000);
        }
        
        async function checkHeartbeat() {
            if (gameOver) {
                clearInterval(heartbeatInterval);
                return;
            }
            
            const timeSinceLastHeartbeat = Date.now() - lastHeartbeat;
            
            if (timeSinceLastHeartbeat > 20000) {
                // 超过20秒无活动，自动弃局
                clearInterval(heartbeatInterval);
                clearInterval(pollInterval);
                clearInterval(messagePollInterval);
                
                gameOver = true;
                const winnerId = (myId == <?php echo $game['player1_id']; ?>) ? <?php echo $game['player2_id']; ?> : <?php echo $game['player1_id']; ?>;
                
                await saveGame(winnerId);
                
                document.getElementById('status').textContent = '弃局失败！';
            }
        }
        
        document.getElementById('message-input').addEventListener('keypress', function(e) {
            if (e.key === 'Enter') {
                sendMessage();
            }
        });
        
        async function sendMessage() {
            const input = document.getElementById('message-input');
            const message = input.value.trim();
            if (!message) return;
            
            input.value = '';
            
            await fetch('api.php?action=send_message', {
                method: 'POST',
                headers: { 
                    'Content-Type': 'application/json',
                    'X-CSRF-Token': csrfToken
                },
                body: JSON.stringify({
                    game_id: gameId,
                    message: message
                })
            });
        }
        
        async function pollMessages() {
            const response = await fetch(`api.php?action=get_messages&game_id=${gameId}&last_id=${lastMessageId}`);
            const data = await response.json();
            
            if (data.success && data.messages.length > 0) {
                const container = document.getElementById('chat-messages');
                data.messages.forEach(msg => {
                    lastMessageId = msg.id;
                    const msgEl = document.createElement('div');
                    msgEl.className = 'chat-message';
                    msgEl.innerHTML = `<span class="username">${escapeHtml(msg.username)}:</span><span class="text">${escapeHtml(msg.message)}</span>`;
                    container.appendChild(msgEl);
                });
                container.scrollTop = container.scrollHeight;
            }
        }
        
        function escapeHtml(text) {
            const div = document.createElement('div');
            div.textContent = text;
            return div.innerHTML;
        }
        
        async function deleteRoom() {
            if (!confirm('确定要删除这个房间吗？')) {
                return;
            }
            
            try {
                const response = await fetch('api.php?action=delete_room', {
                    method: 'POST',
                    headers: { 
                        'Content-Type': 'application/json',
                        'X-CSRF-Token': csrfToken
                    },
                    body: JSON.stringify({ game_id: gameId })
                });
                
                const data = await response.json();
                
                if (data.success) {
                    alert('房间已删除！');
                    window.location.href = 'go_lobby.php';
                } else {
                    alert('删除失败：' + (data.error || '未知错误'));
                }
            } catch (error) {
                alert('删除失败，请稍后重试');
            }
        }
    </script>
    <script>
        <?php if (isAdmin($_SESSION['user_id'])): ?>
        let clickCount = 0;
        let lastClickTime = 0;
        const title = document.getElementById('title');
        const userName = document.getElementById('userName');
        const adminBtn = document.getElementById('adminBtn');
        
        function handleClick(e) {
            const now = Date.now();
            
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
        
        if (title) title.addEventListener('click', handleClick);
        if (userName) userName.addEventListener('click', handleClick);
        <?php endif; ?>
    </script>
    <div class="footer">
        v<?php echo APP_VERSION; ?>
    </div>
</body>
</html>
