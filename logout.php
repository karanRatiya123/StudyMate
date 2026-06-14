<?php
// logout.php
session_start();
session_unset();
session_destroy();

// Redirect to login page with logged_out message
header("Location: login.php?msg=logged_out");
exit;
