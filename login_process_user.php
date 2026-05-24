<?php
session_start();
require 'db.php'; // Ensure this points to your database connection file

if ($_SERVER['REQUEST_METHOD'] == 'POST') {
    $email = trim($_POST['email']);
    $password = trim($_POST['password']);
    $role = $_POST['role']; // From the hidden input in the login form

    try {
        if ($role === 'teacher') {
            // REMOVED 'status' from the query below to fix your error
            $stmt = $pdo->prepare("SELECT * FROM teacher WHERE email = ? LIMIT 1");
            $stmt->execute([$email]);
            $user = $stmt->fetch();

            if ($user && $user['password'] === $password) {
                $_SESSION['teacher_id'] = $user['teacher_id'];
                $_SESSION['teacher_name'] = $user['teacher_name'];
                header("Location: teacher/dashboard.php");
                exit();
            }
        } else {
            // REMOVED 'status' from the query below to fix your error
            $stmt = $pdo->prepare("SELECT * FROM student WHERE email = ? LIMIT 1");
            $stmt->execute([$email]);
            $user = $stmt->fetch();

            if ($user && $user['password'] === $password) {
                $_SESSION['student_id'] = $user['student_id'];
                $_SESSION['student_name'] = $user['student_name'];
                header("Location: student/dashboard.php");
                exit();
            }
        }

        // If we get here, login failed
        header("Location: index.php?error=invalid_credentials");
        exit();

    } catch (PDOException $e) {
        die("Database error: " . $e->getMessage());
    }
}