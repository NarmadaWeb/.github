<?php
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}
// Get cart count
$cart_count = 0;
if (isset($_SESSION['user_id']) && $_SESSION['role'] === 'Customer') {
    require_once __DIR__ . '/config/database.php';
    $stmt = $pdo->prepare("SELECT SUM(quantity) as count FROM cart WHERE user_id = ?");
    $stmt->execute([$_SESSION['user_id']]);
    $result = $stmt->fetch();
    $cart_count = $result['count'] ?? 0;
}
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Hod Store - Mozzarella Stick</title>
    <script src="https://cdn.tailwindcss.com"></script>
    <link href="https://fonts.googleapis.com/css2?family=Poppins:wght@300;400;500;600;700&display=swap" rel="stylesheet">
    <style>
        body { font-family: 'Poppins', sans-serif; }
    </style>
</head>
<body class="bg-gray-50 flex flex-col min-h-screen">

    <!-- Navbar -->
    <nav class="bg-white shadow-sm sticky top-0 z-50">
        <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8">
            <div class="flex justify-between h-16">
                <!-- Logo -->
                <div class="flex items-center">
                    <a href="/project-root/index.php" class="flex-shrink-0 flex items-center gap-2">
                        <div class="w-8 h-8 bg-orange-500 rounded-full flex items-center justify-center text-white font-bold">M</div>
                        <span class="font-bold text-xl text-gray-800">Hod Store</span>
                    </a>
                </div>

                <!-- Desktop Menu -->
                <div class="hidden sm:flex sm:items-center sm:space-x-8">
                    <a href="/project-root/index.php" class="text-gray-600 hover:text-orange-500 font-medium transition">Home</a>
                    <a href="/project-root/product.php" class="text-gray-600 hover:text-orange-500 font-medium transition">Produk</a>

                    <a href="/project-root/cart.php" class="text-gray-600 hover:text-orange-500 font-medium transition relative">
                        Keranjang
                        <?php if ($cart_count > 0): ?>
                            <span class="absolute -top-2 -right-3 bg-red-500 text-white text-xs font-bold rounded-full h-5 w-5 flex items-center justify-center">
                                <?= $cart_count ?>
                            </span>
                        <?php endif; ?>
                    </a>

                    <?php if (isset($_SESSION['user_id'])): ?>
                        <?php if ($_SESSION['role'] === 'Admin'): ?>
                            <a href="/project-root/admin/index.php" class="text-gray-600 hover:text-orange-500 font-medium transition">Dashboard</a>
                        <?php endif; ?>
                        <div class="relative group">
                            <button class="flex items-center text-gray-600 hover:text-orange-500 font-medium transition focus:outline-none">
                                <?= htmlspecialchars($_SESSION['name']) ?>
                                <svg class="w-4 h-4 ml-1" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19 9l-7 7-7-7"></path></svg>
                            </button>
                            <div class="absolute right-0 mt-2 w-48 bg-white rounded-md shadow-lg py-1 opacity-0 invisible group-hover:opacity-100 group-hover:visible transition-all duration-300">
                                <a href="/project-root/auth/logout.php" class="block px-4 py-2 text-sm text-gray-700 hover:bg-gray-100">Logout</a>
                            </div>
                        </div>
                    <?php else: ?>
                        <a href="/project-root/auth/login.php" class="bg-orange-500 hover:bg-orange-600 text-white px-4 py-2 rounded-lg font-medium transition shadow-sm">Login</a>
                    <?php endif; ?>
                </div>

                <!-- Mobile menu button -->
                <div class="flex items-center sm:hidden">
                    <button type="button" onclick="document.getElementById('mobile-menu').classList.toggle('hidden')" class="text-gray-500 hover:text-gray-600 focus:outline-none focus:text-gray-600" aria-label="toggle menu">
                        <svg viewBox="0 0 24 24" class="h-6 w-6 fill-current">
                            <path fill-rule="evenodd" d="M4 5h16a1 1 0 0 1 0 2H4a1 1 0 1 1 0-2zm0 6h16a1 1 0 0 1 0 2H4a1 1 0 0 1 0-2zm0 6h16a1 1 0 0 1 0 2H4a1 1 0 0 1 0-2z"></path>
                        </svg>
                    </button>
                </div>
            </div>
        </div>

        <!-- Mobile Menu -->
        <div id="mobile-menu" class="hidden sm:hidden border-t border-gray-100 bg-white">
            <div class="px-2 pt-2 pb-3 space-y-1">
                <a href="/project-root/index.php" class="block px-3 py-2 rounded-md text-base font-medium text-gray-700 hover:text-orange-500 hover:bg-orange-50">Home</a>
                <a href="/project-root/product.php" class="block px-3 py-2 rounded-md text-base font-medium text-gray-700 hover:text-orange-500 hover:bg-orange-50">Produk</a>
                <a href="/project-root/cart.php" class="block px-3 py-2 rounded-md text-base font-medium text-gray-700 hover:text-orange-500 hover:bg-orange-50 flex justify-between items-center">
                    Keranjang
                    <?php if ($cart_count > 0): ?>
                        <span class="bg-red-500 text-white text-xs font-bold px-2 py-1 rounded-full"><?= $cart_count ?></span>
                    <?php endif; ?>
                </a>
                <?php if (isset($_SESSION['user_id'])): ?>
                    <?php if ($_SESSION['role'] === 'Admin'): ?>
                        <a href="/project-root/admin/index.php" class="block px-3 py-2 rounded-md text-base font-medium text-gray-700 hover:text-orange-500 hover:bg-orange-50">Dashboard</a>
                    <?php endif; ?>
                    <div class="px-3 py-2 text-base font-medium text-gray-700">Halo, <?= htmlspecialchars($_SESSION['name']) ?></div>
                    <a href="/project-root/auth/logout.php" class="block px-3 py-2 rounded-md text-base font-medium text-red-600 hover:bg-red-50">Logout</a>
                <?php else: ?>
                    <a href="/project-root/auth/login.php" class="block px-3 py-2 rounded-md text-base font-medium text-orange-600 bg-orange-50">Login</a>
                <?php endif; ?>
            </div>
        </div>
    </nav>

    <!-- Main content container -->
    <main class="flex-grow">