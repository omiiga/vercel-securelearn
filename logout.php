<?php 
    session_start();

    // Clear all session variables
    unset($_SESSION);
    session_destroy();

    // Redirect to login page
    header("Location: index.php");
    exit();
?>