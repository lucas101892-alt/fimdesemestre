<?php
$host = '127.0.0.1';   // ou 'localhost'
$port = 3306;          // mesma porta que aparece no Workbench
$db   = 'chat_faculdade';

// USE AQUI EXATAMENTE O QUE VOCÊ USA NO WORKBENCH:
$user = 'root';            // ou o outro usuário que você usa lá
$pass = '1234';  // a MESMA senha do Workbench

$options = [
    PDO::ATTR_ERRMODE            => PDO::ERRMODE_EXCEPTION,
    PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
];

try {
    $dsn = "mysql:host=$host;port=$port;dbname=$db;charset=utf8mb4";
    $pdo = new PDO($dsn, $user, $pass, $options);
} catch (PDOException $e) {
    echo json_encode(['error' => $e->getMessage()]);
    exit;
}
