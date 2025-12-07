<?php
session_start();
session_destroy();
header("Location: loading2.php");
exit();
?>