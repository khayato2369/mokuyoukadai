<?php
session_start();

if (!isset($_SESSION['user_id'])) {
    header("Location: login.php");
    exit();
}

$pdo = require 'config.php';
$user_id = $_SESSION['user_id'];
$errors = [];

$target_date = $_GET['view_date'] ?? null;
$year = isset($_GET['y']) ? (int)$_GET['y'] : (int)date('Y');
$month = isset($_GET['m']) ? (int)$_GET['m'] : (int)date('m');

function handleImageUpload($file) {
    if (!$file || $file['error'] !== UPLOAD_ERR_OK) return null;
    $extension = pathinfo($file['name'], PATHINFO_EXTENSION);
    $allowed = ['jpg', 'jpeg', 'png', 'gif'];
    if (!in_array(strtolower($extension), $allowed)) return null;
    $new_filename = uniqid() . '.' . $extension;
    $upload_dir = 'uploads/';
    if (!is_dir($upload_dir)) mkdir($upload_dir, 0777, true);
    if (move_uploaded_file($file['tmp_name'], $upload_dir . $new_filename)) {
        return $new_filename;
    }
    return null;
}

if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['body'])) {
    $diary_date = $_POST['diary_date'];
    $body = $_POST['body'];
    $update_id = $_POST['update_id'] ?? null;
    $image_path = handleImageUpload($_FILES['diary_image'] ?? null);

    try {
        if ($update_id) {
            if ($image_path) {
                $stmt = $pdo->prepare("UPDATE posts SET diary_date = ?, body = ?, image_path = ? WHERE id = ? AND user_id = ?");
                $stmt->execute([$diary_date, $body, $image_path, $update_id, $user_id]);
            } else {
                $stmt = $pdo->prepare("UPDATE posts SET diary_date = ?, body = ? WHERE id = ? AND user_id = ?");
                $stmt->execute([$diary_date, $body, $update_id, $user_id]);
            }
        } else {
            $stmt = $pdo->prepare("INSERT INTO posts (user_id, diary_date, body, image_path) VALUES (?, ?, ?, ?)");
            $stmt->execute([$user_id, $diary_date, $body, $image_path]);
        }
        header("Location: index.php?y=$year&m=$month&view_date=$diary_date");
        exit();
    } catch (PDOException $e) { $errors[] = "保存失敗"; }
}

if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['delete_id'])) {
    $delete_id = $_POST['delete_id'];
    $stmt = $pdo->prepare("SELECT image_path FROM posts WHERE id = ? AND user_id = ?");
    $stmt->execute([$delete_id, $user_id]);
    $img = $stmt->fetchColumn();
    if ($img && file_exists("uploads/$img")) unlink("uploads/$img");
    $stmt = $pdo->prepare("DELETE FROM posts WHERE id = ? AND user_id = ?");
    $stmt->execute([$delete_id, $user_id]);
    header("Location: index.php?y=$year&m=$month&view_date=$target_date");
    exit();
}

$editing_diary = null;
if (isset($_GET['edit_id'])) {
    $stmt = $pdo->prepare("SELECT * FROM posts WHERE id = ? AND user_id = ?");
    $stmt->execute([$_GET['edit_id'], $user_id]);
    $editing_diary = $stmt->fetch();
}

if ($target_date) {
    $stmt = $pdo->prepare("SELECT * FROM posts WHERE user_id = ? AND diary_date = ? ORDER BY created_at DESC");
    $stmt->execute([$user_id, $target_date]);
    $display_title = $target_date . " の日記";
} else {
    $stmt = $pdo->prepare("SELECT * FROM posts WHERE user_id = ? ORDER BY diary_date DESC LIMIT 20");
    $stmt->execute([$user_id]);
    $display_title = "最近の日記一覧";
}
$diaries = $stmt->fetchAll();

$stmt_dates = $pdo->prepare("SELECT DISTINCT diary_date FROM posts WHERE user_id = ? AND diary_date LIKE ?");
$stmt_dates->execute([$user_id, "$year-" . sprintf('%02d', $month) . "-%"]);
$has_diary_dates = $stmt_dates->fetchAll(PDO::FETCH_COLUMN);

$first_day = strtotime("$year-$month-01");
$days_in_month = date('t', $first_day);
$start_weekday = date('w', $first_day);
?>
<!DOCTYPE html>
<html lang="ja">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>My Photo Diary</title>
    <style>
        body { font-family: sans-serif; max-width: 700px; margin: 0 auto; padding: 20px; background: #f0f2f5; color: #1c1e21; }
        header { display: flex; justify-content: space-between; align-items: center; margin-bottom: 20px; }
        .card { background: white; padding: 20px; border-radius: 8px; box-shadow: 0 1px 2px rgba(0,0,0,0.1); margin-bottom: 20px; }
        
        /* カレンダー */
        .calendar-table { width: 100%; border-collapse: collapse; table-layout: fixed; }
        .calendar-table th { padding: 10px; color: #65676b; font-size: 0.9em; text-align: center; }
        .calendar-table td { border: 1px solid #eee; padding: 0; }

        /* 数字を中央に配置し、マス目いっぱいに広げる */
        .calendar-table td a { 
            display: flex;
            justify-content: center;
            align-items: center;
            text-decoration: none; 
            color: #333; 
            width: 100%; 
            min-height: 50px; /* マス目の高さを揃える */
        }
        .calendar-table td a:hover { background: #f0f2f5; }

        .has-diary { background-color: #e7f3ff; font-weight: bold; }
        .has-diary a { color: #1877f2; }
        .selected a { background-color: #1877f2 !important; color: white !important; }

        .diary-image { width: 100%; max-height: 400px; object-fit: cover; border-radius: 8px; margin: 10px 0; }
        textarea { width: 100%; padding: 10px; border: 1px solid #ddd; border-radius: 4px; resize: vertical; }
        .btn { background: #1877f2; color: white; border: none; padding: 8px 16px; border-radius: 4px; cursor: pointer; font-weight: bold; }
        .btn-delete { background: #f02849; }
        .btn-secondary { background: #e4e6eb; color: #050505; }
    </style>
</head>
<body>

<header>
    <h1>日記</h1>
    <div><b><?= htmlspecialchars($_SESSION['username']) ?></b> さん | <a href="login.php">ログアウト</a></div>
</header>

<div class="card">
    <div style="text-align:center; margin-bottom:15px; display: flex; justify-content: center; align-items: center; gap: 20px;">
        <a href="?y=<?= $month==1 ? $year-1 : $year ?>&m=<?= $month==1 ? 12 : $month-1 ?>" style="text-decoration:none; font-size:1.5em;">◀</a>
        <b style="font-size:1.2em;"><?= $year ?>年 <?= $month ?>月</b>
        <a href="?y=<?= $month==12 ? $year+1 : $year ?>&m=<?= $month==12 ? 1 : $month+1 ?>" style="text-decoration:none; font-size:1.5em;">▶</a>
    </div>
    <table class="calendar-table">
        <tr><th>日</th><th>月</th><th>火</th><th>水</th><th>木</th><th>金</th><th>土</th></tr>
        <tr>
            <?php
            for ($i = 0; $i < $start_weekday; $i++) echo "<td></td>";
            for ($day = 1; $day <= $days_in_month; $day++) {
                $cur = sprintf('%d-%02d-%02d', $year, $month, $day);
                $class = in_array($cur, $has_diary_dates) ? 'has-diary' : '';
                if ($target_date === $cur) $class .= ' selected';
                echo "<td class='$class'><a href='?y=$year&m=$month&view_date=$cur'>$day</a></td>";
                if (($day + $start_weekday) % 7 == 0) echo "</tr><tr>";
            }
            ?>
        </tr>
    </table>
    <div style="text-align:right; margin-top:10px;"><a href="index.php" style="font-size:0.85em; color:#1877f2;">最近の日記を表示</a></div>
</div>

<div class="card">
    <h3><?= $editing_diary ? '日記を編集' : '今日を記録する' ?></h3>
    <form method="POST" enctype="multipart/form-data">
        <input type="hidden" name="update_id" value="<?= $editing_diary['id'] ?? '' ?>">
        <input type="date" name="diary_date" value="<?= $editing_diary['diary_date'] ?? ($target_date ?: date('Y-m-d')) ?>" required>
        <div style="margin-top:10px;"><textarea name="body" rows="3" placeholder="どんな一日でしたか？" required><?= htmlspecialchars($editing_diary['body'] ?? '') ?></textarea></div>
        <div style="margin-top:10px;"><label style="font-size:0.9em; color:#65676b;">📷 写真を追加:</label><br><input type="file" name="diary_image" accept="image/*"></div>
        <div style="margin-top:15px; display:flex; gap:10px; align-items:center;">
            <button type="submit" class="btn"><?= $editing_diary ? '更新する' : '投稿する' ?></button>
            <?php if($editing_diary): ?><a href="index.php?y=<?= $year ?>&m=<?= $month ?>&view_date=<?= $target_date ?>" style="font-size:0.9em; color:#65676b;">キャンセル</a><?php endif; ?>
        </div>
    </form>
</div>

<div>
    <h3 style="color:#65676b; margin-left:10px;"><?= htmlspecialchars($display_title) ?></h3>
    <?php if (empty($diaries)): ?>
        <p style="text-align:center; color:#65676b;">日記がありません。</p>
    <?php else: ?>
        <?php foreach ($diaries as $d): ?>
            <div class="card">
                <div style="font-weight:bold; color:#1877f2; margin-bottom:10px;">🗓️ <?= htmlspecialchars($d['diary_date']) ?></div>
                <?php if ($d['image_path']): ?><img src="uploads/<?= htmlspecialchars($d['image_path']) ?>" class="diary-image"><?php endif; ?>
                <p style="white-space:pre-wrap; margin: 15px 0;"><?= htmlspecialchars($d['body']) ?></p>
                <div style="display:flex; gap:10px; border-top:1px solid #eee; padding-top:15px;">
                    <a href="?edit_id=<?= $d['id'] ?>&y=<?= $year ?>&m=<?= $month ?>&view_date=<?= $target_date ?>"><button class="btn btn-secondary">編集</button></a>
                    <form method="POST" onsubmit="return confirm('本当に削除しますか？')"><input type="hidden" name="delete_id" value="<?= $d['id'] ?>"><button type="submit" class="btn btn-delete">削除</button></form>
                </div>
            </div>
        <?php endforeach; ?>
    <?php endif; ?>
</div>

</body>
</html>