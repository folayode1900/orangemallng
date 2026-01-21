<?php
session_start();
require_once 'config.php';

// Check if admin is logged in
if (!isset($_SESSION['admin_id'])) {
    header('HTTP/1.1 403 Forbidden');
    echo json_encode(['success' => false, 'message' => 'Not authorized']);
    exit();
}

if (isset($_GET['blog_id'])) {
    $blog_id = intval($_GET['blog_id']);
    
    // Get blog title
    $blog_query = $conn->prepare("SELECT title FROM blogs WHERE blog_id = ?");
    $blog_query->bind_param("i", $blog_id);
    $blog_query->execute();
    $blog_result = $blog_query->get_result();
    $blog = $blog_result->fetch_assoc();
    $blog_query->close();
    
    // Get comments
    $comments_query = $conn->prepare("
        SELECT c.*, u.first_name, u.last_name 
        FROM blog_comments c 
        LEFT JOIN users u ON c.user_id = u.user_id 
        WHERE c.blog_id = ? 
        ORDER BY c.created_at DESC
    ");
    $comments_query->bind_param("i", $blog_id);
    $comments_query->execute();
    $comments_result = $comments_query->get_result();
    $comments = $comments_result->fetch_all(MYSQLI_ASSOC);
    $comments_query->close();
    
    echo json_encode([
        'success' => true,
        'blog_title' => $blog['title'],
        'comments' => $comments
    ]);
} else {
    echo json_encode(['success' => false, 'message' => 'Blog ID not provided']);
}