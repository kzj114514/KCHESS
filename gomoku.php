<?php
require_once 'functions.php';
require_once 'version.php';
requireLogin();
$isAI = isset($_GET['mode']) && $_GET['mode'] === 'ai';
$gameId = isset($_GET['game_id']) ? intval($_GET['game_id']) : 0;
if ($isAI && !$gameId) {
    $gameId = createGame('gomoku', $_SESSION['user_id'], true);
}
?>
<!DOCTYPE html>
<html lang="zh-CN">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>五子棋 - 棋盘</title>
    <style>
        * { margin: 0; padding: 0; box-sizing: border-box; }
        body { font-family: 'Microsoft YaHei', sans-serif; background: #f5f5f5; min-height: 100vh; display: flex; flex-direction: column; align-items: center; }
        .header { width: 100%; padding: 15px 20px; display: flex; flex-wrap: nowrap; justify-content: space-between; align-items: center; gap: 10px; border-bottom: 1px solid #ddd; background: white; }
        .header h1 { color: #333; font-size: 22px; cursor: default; user-select: none; white-space: nowrap; }
        .btn { padding: 10px 16px; border: none; border-radius: 4px; cursor: pointer; text-decoration: none; font-weight: 600; transition: background 0.2s; font-size: 14px; }
        .btn:hover { filter: brightness(0.9); }
        .btn-back { background: #667eea; color: white; }
        .board-container { background: #DEB887; padding: 12px; margin-top: 20px; }
        #board { display: grid; grid-template-columns: repeat(15, 20px); grid-template-rows: repeat(15, 20px); gap: 0; }
        .cell { width: 20px; height: 20px; position: relative; cursor: pointer; display: flex; align-items: center; justify-content: center; }
        .cell::before { content: ''; position: absolute; width: 100%; height: 1px; background: #000; }
        .cell::after { content: ''; position: absolute; width: 1px; height: 100%; background: #000; }
        .cell:active { background: rgba(0,0,0,0.1); }
        .piece { width: 16px; height: 16px; border-radius: 50%; position: relative; z-index: 1; box-shadow: 1px 1px 2px rgba(0,0,0,0.3); }
        .piece.black { background: #000; }
        .piece.white { background: #fff; border: 1px solid #000; }
        .cell:hover::after { content: ''; width: 16px; height: 16px; border-radius: 50%; background: rgba(0,0,0,0.2); position: absolute; z-index: 1; }
        .cell.has-piece:hover::after { display: none; }
        .status { margin-top: 20px; color: #333; font-size: 18px; font-weight: bold; text-align: center; }
        .restart-btn { margin-top: 12px; padding: 12px 28px; background: #667eea; color: white; border: none; border-radius: 4px; font-size: 16px; cursor: pointer; }
        .footer { text-align: center; padding: 40px 20px 30px; color: #b0b0b0; font-size: 12px; }
        @media (max-width: 600px) {
            .header { flex-direction: row; text-align: left; padding: 10px 12px; gap: 8px; }
            .header h1 { display: none; }
            .btn { padding: 6px 10px; font-size: 12px; }
            .board-container { margin-top: 15px; padding: 10px; }
        }
        @media (min-width: 400px) {
            #board { grid-template-columns: repeat(15, 23px); grid-template-rows: repeat(15, 23px); }
            .cell { width: 23px; height: 23px; }
            .piece { width: 19px; height: 19px; }
            .cell:hover::after { width: 19px; height: 19px; }
        }
        @media (min-width: 500px) {
            #board { grid-template-columns: repeat(15, 28px); grid-template-rows: repeat(15, 28px); }
            .cell { width: 28px; height: 28px; }
            .piece { width: 24px; height: 24px; }
            .cell:hover::after { width: 24px; height: 24px; }
            .board-container { padding: 15px; }
            .status { font-size: 20px; }
        }
        @media (min-width: 600px) {
            #board { grid-template-columns: repeat(15, 30px); grid-template-rows: repeat(15, 30px); }
            .cell { width: 30px; height: 30px; }
            .piece { width: 26px; height: 26px; }
            .cell:hover::after { width: 26px; height: 26px; }
            .board-container { padding: 20px; }
            .status { font-size: 24px; }
        }
    </style>
</head>
<body>
    <div class="header">
        <h1 id="title"><?php echo $isAI ? '五子棋 - 人机对战' : '五子棋'; ?></h1>
        <div class="user-info">
            <a href="index.php" class="btn btn-back">← 返回</a>
        </div>
    </div>
    <div class="board-container">
        <div id="board"></div>
    </div>
    <div class="status" id="status">黑棋先行</div>
    <button class="restart-btn" onclick="restartGame()">重新开始</button>
    <div class="footer">v<?php echo APP_VERSION; ?></div>

    <script>
        const BOARD_SIZE = 15;
        let board = [];
        let currentPlayer = 'black';
        let gameOver = false;
        const isAI = <?php echo $isAI ? 'true' : 'false'; ?>;

        function initBoard() {
            board = Array(BOARD_SIZE).fill(null).map(() => Array(BOARD_SIZE).fill(null));
            currentPlayer = 'black';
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
            renderBoard();

            if (checkWin(row, col)) {
                gameOver = true;
                document.getElementById('status').textContent = `${currentPlayer === 'black' ? '黑棋' : '白棋'}获胜！`;
                return;
            }

            currentPlayer = currentPlayer === 'black' ? 'white' : 'black';
            document.getElementById('status').textContent = `${currentPlayer === 'black' ? '黑棋' : '白棋'}回合`;

            if (isAI && currentPlayer === 'white') {
                setTimeout(aiMove, 500);
            }
        }

        function checkWin(row, col) {
            const directions = [[1, 0], [0, 1], [1, 1], [1, -1]];
            const player = board[row][col];

            for (const [dr, dc] of directions) {
                let count = 1;
                for (let i = 1; i < 5; i++) {
                    const nr = row + dr * i;
                    const nc = col + dc * i;
                    if (nr >= 0 && nr < BOARD_SIZE && nc >= 0 && nc < BOARD_SIZE && board[nr][nc] === player) {
                        count++;
                    } else break;
                }
                for (let i = 1; i < 5; i++) {
                    const nr = row - dr * i;
                    const nc = col - dc * i;
                    if (nr >= 0 && nr < BOARD_SIZE && nc >= 0 && nc < BOARD_SIZE && board[nr][nc] === player) {
                        count++;
                    } else break;
                }
                if (count >= 5) return true;
            }
            return false;
        }

        function aiMove() {
            if (gameOver) return;
            
            let bestMove = null;
            let bestScore = -Infinity;

            for (let i = 0; i < BOARD_SIZE; i++) {
                for (let j = 0; j < BOARD_SIZE; j++) {
                    if (!board[i][j]) {
                        const score = evaluateMove(i, j, 'white');
                        if (score > bestScore) {
                            bestScore = score;
                            bestMove = [i, j];
                        }
                    }
                }
            }

            if (bestMove) {
                board[bestMove[0]][bestMove[1]] = 'white';
                renderBoard();

                if (checkWin(bestMove[0], bestMove[1])) {
                    gameOver = true;
                    document.getElementById('status').textContent = '白棋获胜！';
                    return;
                }

                currentPlayer = 'black';
                document.getElementById('status').textContent = '黑棋回合';
            }
        }

        function evaluateMove(row, col, player) {
            let score = 0;
            const directions = [[1, 0], [0, 1], [1, 1], [1, -1]];
            
            board[row][col] = player;
            for (const [dr, dc] of directions) {
                let count = 1;
                for (let i = 1; i < 5; i++) {
                    const nr = row + dr * i;
                    const nc = col + dc * i;
                    if (nr >= 0 && nr < BOARD_SIZE && nc >= 0 && nc < BOARD_SIZE && board[nr][nc] === player) {
                        count++;
                    } else break;
                }
                for (let i = 1; i < 5; i++) {
                    const nr = row - dr * i;
                    const nc = col - dc * i;
                    if (nr >= 0 && nr < BOARD_SIZE && nc >= 0 && nc < BOARD_SIZE && board[nr][nc] === player) {
                        count++;
                    } else break;
                }
                if (count >= 5) score += 10000;
                else if (count === 4) score += 1000;
                else if (count === 3) score += 100;
                else if (count === 2) score += 10;
            }
            board[row][col] = null;

            board[row][col] = player === 'white' ? 'black' : 'white';
            for (const [dr, dc] of directions) {
                let count = 1;
                for (let i = 1; i < 5; i++) {
                    const nr = row + dr * i;
                    const nc = col + dc * i;
                    if (nr >= 0 && nr < BOARD_SIZE && nc >= 0 && nc < BOARD_SIZE && board[nr][nc] === (player === 'white' ? 'black' : 'white')) {
                        count++;
                    } else break;
                }
                for (let i = 1; i < 5; i++) {
                    const nr = row - dr * i;
                    const nc = col - dc * i;
                    if (nr >= 0 && nr < BOARD_SIZE && nc >= 0 && nc < BOARD_SIZE && board[nr][nc] === (player === 'white' ? 'black' : 'white')) {
                        count++;
                    } else break;
                }
                if (count >= 5) score += 5000;
                else if (count === 4) score += 500;
                else if (count === 3) score += 50;
            }
            board[row][col] = null;

            return score + Math.random();
        }

        function restartGame() {
            initBoard();
        }

        initBoard();
    </script>
</body>
</html>