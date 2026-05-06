<?php
try {
    $pdo = new PDO('mysql:host=localhost;dbname=attendance_system;charset=utf8mb4', 'root', '');
    $stmt = $pdo->query('SELECT student_code, full_name FROM students LIMIT 5');
    $students = $stmt->fetchAll(PDO::FETCH_ASSOC);
    echo json_encode($students, JSON_PRETTY_PRINT);
} catch (Exception $e) {
    echo 'Error: ' . $e->getMessage();
}
