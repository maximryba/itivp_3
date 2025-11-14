<?php
header("Content-Type: application/json; charset=UTF-8");

echo json_encode([
    "status" => "OK",
    "message" => "Test script works",
    "files_check" => [
        "Database.php" => file_exists(__DIR__ . '/config/Database.php'),
        "Auth.php" => file_exists(__DIR__ . '/config/Auth.php'),
        "ProjectModel.php" => file_exists(__DIR__ . '/models/ProjectModel.php')
    ],
    "directory" => __DIR__
]);
?>