<?php
// 環境変数からDB接続情報を取得
$host = getenv('MYSQL_HOST');
$db   = getenv('MYSQL_DATABASE');
$user = getenv('MYSQL_USER');
$pass = getenv('MYSQL_PASSWORD');
$charset = 'utf8mb4';

$dsn = "mysql:host=$host;dbname=$db;charset=$charset";
$options = [
    // エラー発生時に例外をスローする設定
    PDO::ATTR_ERRMODE            => PDO::ERRMODE_EXCEPTION,
    // 結果を連想配列で取得する設定
    PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
    // プリペアドステートメントのエミュレーションを無効にする
    PDO::ATTR_EMULATE_PREPARES   => false,
];

try {
     // PDO (PHP Data Objects) を使用してデータベースに接続
     $pdo = new PDO($dsn, $user, $pass, $options);
     return $pdo; // ★接続済みのPDOインスタンスを返す。この行が重要です。
} catch (\PDOException $e) {
     // 接続に失敗した場合はエラーを出力して処理を中断
     http_response_code(500);
     echo "データベース接続エラー: " . $e->getMessage();
     exit();
}