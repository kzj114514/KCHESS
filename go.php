<?php
require_once 'functions.php';
require_once 'version.php';
requireLogin();
$isAI = isset($_GET['mode']) && $_GET['mode'] === 'ai';
?>
<!DOCTYPE html>
<html lang="zh-CN">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>围棋 - 棋盘</title>
    <style>
        * { margin: 0; padding: 0; box-sizing: border-box; }
        body { font-family: 'Microsoft YaHei', sans-serif; background: #fff; min-height: 100vh; display: flex; flex-direction: column; align-items: center; padding: 20px; }
        .header { width: 100%; max-width: 700px; display: flex; justify-content: space-between; align-items: center; margin-bottom: 20px; }
        .back-btn { padding: 10px 20px; background: #f0f0f0; color: #333; border: 1px solid #ddd; border-radius: 4px; cursor: pointer; text-decoration: none; }
        .game-info { color: #333; font-size: 20px; }
        .board-container { background: #DEB887; padding: 20px; }
        #board { display: grid; grid-template-columns: repeat(19, 28px); grid-template-rows: repeat(19, 28px); gap: 0; }
        .cell { width: 28px; height: 28px; position: relative; cursor: pointer; display: flex; align-items: center; justify-content: center; }
        .cell::before { content: ''; position: absolute; width: 100%; height: 1px; background: #000; }
        .cell::after { content: ''; position: absolute; width: 1px; height: 100%; background: #000; }
        .cell.star::before { content: ''; width: 8px; height: 8px; background: #000; border-radius: 50%; position: absolute; z-index: 0; }
        .piece { width: 24px; height: 24px; border-radius: 50%; position: relative; z-index: 1; box-shadow: 1px 1px 2px rgba(0,0,0,0.3); }
        .piece.black { background: #000; }
        .piece.white { background: #fff; border: 1px solid #000; }
        .cell:hover:not(.has-piece)::before { content: ''; width: 24px; height: 24px; border-radius: 50%; background: rgba(0,0,0,0.2); position: absolute; z-index: 1; }
        .status { margin-top: 20px; color: #333; font-size: 24px; font-weight: bold; }
        .buttons { margin-top: 15px; display: flex; gap: 15px; }
        .btn { padding: 12px 30px; background: #667eea; color: white; border: none; border-radius: 4px; font-size: 18px; cursor: pointer; }
        .pass-btn { background: #f5576c; }
        .footer { text-align: center; padding: 40px 20px 30px; color: #b0b0b0; font-size: 12px; }
    </style>
</head>
<body>
    <div class="header">
        <a href="index.php" class="back-btn">← 返回</a>
        <div class="game-info"><?php echo $isAI ? '围棋 - 人机对战' : '围棋'; ?></div>
        <div></div>
    </div>
    <div class="board-container">
        <div id="board"></div>
    </div>
    <div class="status" id="status">黑棋先行</div>
    <div class="buttons">
        <button class="btn" onclick="pass()">跳过</button>
        <button class="btn" onclick="initBoard()">重新开始</button>
    </div>
    <div class="footer">v<?php echo APP_VERSION; ?></div>

    <script>
        const BOARD_SIZE = 19;
        const STAR_POINTS = [[3, 3], [3, 9], [3, 15], [9, 3], [9, 9], [9, 15], [15, 3], [15, 9], [15, 15]];
        let board = [];
        let currentPlayer = 'black';
        let consecutivePasses = 0;
        let gameOver = false;
        const isAI = <?php echo $isAI ? 'true' : 'false'; ?>;

        function initBoard() {
            board = Array(BOARD_SIZE).fill(null).map(() => Array(BOARD_SIZE).fill(null));
            currentPlayer = 'black';
            consecutivePasses = 0;
            gameOver = false;
            document.getElementById('status').textContent = '黑棋先行';
            renderBoard();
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

        function makeMove(row, col) {
            if (gameOver || board[row][col]) return;
            if (isAI && currentPlayer === 'white') return;

            board[row][col] = currentPlayer;
            
            const opponent = currentPlayer === 'black' ? 'white' : 'black';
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
                    return;
                }
            }

            consecutivePasses = 0;
            currentPlayer = currentPlayer === 'black' ? 'white' : 'black';
            document.getElementById('status').textContent = `${currentPlayer === 'black' ? '黑棋' : '白棋'}回合`;
            renderBoard();

            if (isAI && currentPlayer === 'white') {
                setTimeout(aiMove, 600);
            }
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

        function pass() {
            if (gameOver) return;
            consecutivePasses++;
            if (consecutivePasses >= 2) {
                gameOver = true;
                document.getElementById('status').textContent = '游戏结束！';
                return;
            }
            currentPlayer = currentPlayer === 'black' ? 'white' : 'black';
            document.getElementById('status').textContent = `${currentPlayer === 'black' ? '黑棋' : '白棋'}回合`;
            
            if (isAI && currentPlayer === 'white') {
                setTimeout(aiMove, 600);
            }
        }

        function aiMove() {
            if (gameOver) return;

            // 简化AI：直接找一个能下的位置，优先下中间
            let bestMove = null;
            let bestDist = Infinity;
            
            for (let i = 0; i < BOARD_SIZE; i++) {
                for (let j = 0; j < BOARD_SIZE; j++) {
                    if (board[i][j]) continue;
                    
                    // 测试这个位置能否落子
                    const canPlay = testMove(i, j, 'white');
                    if (canPlay) {
                        const dist = Math.abs(i - 9) + Math.abs(j - 9);
                        if (dist < bestDist) {
                            bestDist = dist;
                            bestMove = [i, j];
                        }
                    }
                }
            }
            
            if (bestMove) {
                makeMove(bestMove[0], bestMove[1]);
            } else {
                pass();
            }
        }
        
        function testMove(row, col, color) {
            // 临时落子
            board[row][col] = color;
            
            const opponent = color === 'black' ? 'white' : 'black';
            const captured = [];
            
            // 检查吃子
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
            
            // 先移除被吃的子
            captured.forEach(([r, c]) => board[r][c] = null);
            
            // 检查自己是否有气
            const group = getGroup(row, col);
            const hasLiberties = getLiberties(group).length > 0;
            
            // 恢复棋盘
            captured.forEach(([r, c]) => board[r][c] = opponent);
            board[row][col] = null;
            
            return hasLiberties;
        }

        initBoard();
    </script>
</body>
</html>