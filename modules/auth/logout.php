<?php
session_start();
session_unset();
session_destroy();
header("Location: /hmpwk-system/modules/auth/login.php");
exit;
?>