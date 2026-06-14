<?php
// Redirect to blog.php for consistency
header('Location: blog.php?' . $_SERVER['QUERY_STRING']);
exit();
?>
