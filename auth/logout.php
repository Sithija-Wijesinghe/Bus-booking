<?php
session_start();

// Clear all session variables
session_unset();
session_destroy();

// Redirect to home page with logout message
header('Location: ../index.php');
exit();
?>