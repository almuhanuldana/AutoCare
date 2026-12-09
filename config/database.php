<?php
// AutoCare жобасының MySQL дерекқорына PDO арқылы қосылуы.
//
// Әдепкі баптаулар — XAMPP (localhost, root, құпиясөз бос).
// Хостингте config/db_config.php файлы жасалады (үлгі: db_config.example.php).
// Бұл файл .gitignore ішінде, сондықтан хостинг құпиясөзі GitHub-қа жүктелмейді.

$dbConfig = [
    'host'     => 'localhost',
    'dbname'   => 'autocare_db',
    'username' => 'root',
    'password' => '',
];

if (is_file(__DIR__ . '/db_config.php')) {
    $dbConfig = array_merge($dbConfig, require __DIR__ . '/db_config.php');
}

try {
    $pdo = new PDO(
        "mysql:host={$dbConfig['host']};dbname={$dbConfig['dbname']};charset=utf8mb4",
        $dbConfig['username'],
        $dbConfig['password'],
        [
            PDO::ATTR_ERRMODE            => PDO::ERRMODE_EXCEPTION,
            PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
            PDO::ATTR_EMULATE_PREPARES   => false,
        ]
    );
} catch (PDOException $e) {
    // Құпия сервер қатесін пайдаланушыға ашпаймыз.
    error_log($e->getMessage());
    http_response_code(500);
    exit('Дерекқорға қосылу мүмкін болмады. Кейінірек қайталап көріңіз.');
}
