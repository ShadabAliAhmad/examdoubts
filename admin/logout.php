<?php
session_start();
session_destroy();
header("Location: /examdoubts/login.php");
exit;
