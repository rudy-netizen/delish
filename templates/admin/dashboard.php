<?php require __DIR__ . '/partials/header.php'; ?>

<h1 class="text-3xl font-bold">Admin Dashboard</h1>
<p class="mt-4">Welcome, <span class="font-semibold"><?php echo htmlspecialchars($_SESSION['username']); ?></span>!</p>
<p class="mt-2">Your role is: <span class="font-semibold"><?php echo htmlspecialchars($_SESSION['role']); ?></span></p>

<?php require __DIR__ . '/partials/footer.php'; ?>
