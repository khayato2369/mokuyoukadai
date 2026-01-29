<?php
$pdo = require 'config.php';
$errors = [];

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $username = $_POST['username'] ?? '';
    $password = $_POST['password'] ?? '';

    if (mb_strlen($username) < 3) {
        $errors[] = "ユーザー名は3文字以上で入力してください。";
    }
    if (mb_strlen($password) < 6) {
        $errors[] = "パスワードは6文字以上で入力してください。";
    }

    if (empty($errors)) {
        try {
            $hash = password_hash($password, PASSWORD_DEFAULT);
            $stmt = $pdo->prepare("INSERT INTO users (username, password) VALUES (?, ?)");
            $stmt->execute([$username, $hash]);
            header("Location: login.php?msg=registered");
            exit();
        } catch (PDOException $e) {
            $errors[] = "このユーザー名は既に使われています。";
        }
    }
}
?>
<!DOCTYPE html>
<html lang="ja">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>新規登録 - My Diary</title>
    <style>
        /* ログイン画面と共通のCSS */
        body { font-family: 'Helvetica Neue', Arial, sans-serif; background: #f4f7f6; display: flex; align-items: center; justify-content: center; height: 100vh; margin: 0; }
        .auth-card { background: white; padding: 40px; border-radius: 12px; box-shadow: 0 10px 25px rgba(0,0,0,0.1); width: 100%; max-width: 400px; }
        .auth-card h1 { margin-top: 0; color: #333; text-align: center; font-size: 24px; }
        .auth-card p.subtitle { text-align: center; color: #666; margin-bottom: 30px; }
        .form-group { margin-bottom: 20px; }
        .form-group label { display: block; margin-bottom: 8px; color: #555; font-weight: bold; }
        .form-group input { width: 100%; padding: 12px; border: 1px solid #ddd; border-radius: 6px; box-sizing: border-box; font-size: 16px; }
        .form-group input:focus { border-color: #4caf50; outline: none; }
        .btn-primary { width: 100%; padding: 12px; background: #4caf50; border: none; border-radius: 6px; color: white; font-size: 16px; font-weight: bold; cursor: pointer; transition: background 0.3s; }
        .btn-primary:hover { background: #43a047; }
        .error-list { background: #ffebee; color: #c62828; padding: 12px; border-radius: 6px; margin-bottom: 20px; font-size: 14px; list-style: none; padding-left: 0; }
        .footer-link { text-align: center; margin-top: 25px; font-size: 14px; color: #666; }
        .footer-link a { color: #4caf50; text-decoration: none; font-weight: bold; }
    </style>
</head>
<body>

<div class="auth-card">
    <h1>Create Account</h1>
    <p class="subtitle">今日から日記を始めましょう</p>

    <?php if (!empty($errors)): ?>
        <ul class="error-list">
            <?php foreach ($errors as $e): ?>
                <li><?= htmlspecialchars($e) ?></li>
            <?php endforeach; ?>
        </ul>
    <?php endif; ?>

    <form method="POST">
        <div class="form-group">
            <label for="username">ユーザー名</label>
            <input type="text" id="username" name="username" placeholder="3文字以上で入力" required>
        </div>
        <div class="form-group">
            <label for="password">パスワード</label>
            <input type="password" id="password" name="password" placeholder="6文字以上で入力" required>
        </div>
        <button type="submit" class="btn-primary">新規登録する</button>
    </form>

    <div class="footer-link">
        既にアカウントをお持ちですか？ <br>
        <a href="login.php">ログインはこちら</a>
    </div>
</div>

</body>
</html>