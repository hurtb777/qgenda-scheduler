<?php
/**
 * Qgenda Scheduler - Index Page
 * Redirects to admin interface
 */

// Security check - ensure this is running on expected server
if (!isset($_SERVER['SERVER_NAME']) || 
    (strpos($_SERVER['SERVER_NAME'], 'localhost') === false && 
     strpos($_SERVER['SERVER_NAME'], '127.0.0.1') === false)) {
    
    // In production, you might want to add IP restrictions here
    // For now, allow access but log it
    error_log('Qgenda Scheduler accessed from: ' . $_SERVER['SERVER_NAME']);
}

// Redirect to admin interface
header('Location: admin.php');
exit;
?>
