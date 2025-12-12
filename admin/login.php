<?php
session_start();
require_once __DIR__ . '/../config.php';
if ($_SERVER['REQUEST_METHOD']==='POST') {
  $pass = $_POST['password'] ?? '';
  if ($pass === $ADMIN_PASSWORD) { $_SESSION['admin_logged'] = true; header('Location: index.php'); exit; }
  $error = 'Invalid password';
}
?>
<!DOCTYPE html>
<html lang="en"><head><meta charset="utf-8"><meta name="viewport" content="width=device-width, initial-scale=1"><title>Admin Login</title><link rel="stylesheet" href="../css/bootstrap.min.css"></head>
<body><div class="container" style="max-width:400px;margin-top:60px">
  <h3>Admin Login</h3>
  <?php if (!empty($error)): ?><div class="alert alert-danger"><?php echo $error; ?></div><?php endif; ?>
  <form method="post"><div class="form-group"><input type="password" name="password" class="form-control" placeholder="Password" required></div><button class="btn btn-primary btn-block" type="submit">Login</button></form>
</div><script src="../js/jquery.js"></script><script src="../js/bootstrap.min.js"></script></body></html>
