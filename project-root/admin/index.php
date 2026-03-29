<?php
session_start();
require_once '../config/database.php';

// Check if admin
if (!isset($_SESSION['user_id']) || $_SESSION['role'] !== 'Admin') {
    header("Location: ../auth/login.php");
    exit;
}

// Fetch stats
$total_products = $pdo->query("SELECT COUNT(*) FROM products")->fetchColumn();
$total_orders = $pdo->query("SELECT COUNT(*) FROM orders")->fetchColumn();
$total_revenue = $pdo->query("SELECT SUM(total_price) FROM orders WHERE status = 'Selesai'")->fetchColumn() ?: 0;

// Fetch recent orders
$recent_orders = $pdo->query("
    SELECT o.id, o.total_price, o.status, o.created_at, u.name
    FROM orders o
    JOIN users u ON o.user_id = u.id
    ORDER BY o.created_at DESC LIMIT 5
")->fetchAll();

?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Admin Dashboard - Mozzarella Store</title>
    <script src="https://cdn.tailwindcss.com"></script>
    <link href="https://fonts.googleapis.com/css2?family=Poppins:wght@300;400;500;600;700&display=swap" rel="stylesheet">
    <style>
        body { font-family: 'Poppins', sans-serif; }
    </style>
</head>
<body class="bg-gray-50 flex h-screen">

    <!-- Sidebar -->
    <aside class="w-64 bg-white shadow-md flex flex-col h-full sticky top-0">
        <div class="p-6 flex items-center gap-3">
            <div class="w-8 h-8 bg-orange-500 rounded-full flex items-center justify-center text-white font-bold">M</div>
            <span class="font-bold text-xl text-gray-800">Admin Panel</span>
        </div>
        <nav class="flex-grow px-4 space-y-2 mt-4">
            <a href="index.php" class="block px-4 py-3 bg-orange-50 text-orange-600 rounded-xl font-medium transition">Dashboard</a>
            <a href="products.php" class="block px-4 py-3 text-gray-600 hover:bg-gray-50 hover:text-orange-500 rounded-xl font-medium transition">Kelola Produk</a>
            <a href="orders.php" class="block px-4 py-3 text-gray-600 hover:bg-gray-50 hover:text-orange-500 rounded-xl font-medium transition">Kelola Pesanan</a>
        </nav>
        <div class="p-4 border-t">
            <a href="../auth/logout.php" class="block w-full text-center px-4 py-2 text-red-500 hover:bg-red-50 rounded-lg font-medium transition">Logout</a>
        </div>
    </aside>

    <!-- Main Content -->
    <main class="flex-grow p-8 overflow-y-auto">
        <div class="flex justify-between items-center mb-8">
            <h1 class="text-3xl font-bold text-gray-900">Dashboard</h1>
            <div class="text-gray-600">Halo, <span class="font-semibold"><?= htmlspecialchars($_SESSION['name']) ?></span></div>
        </div>

        <!-- Stats Grid -->
        <div class="grid grid-cols-1 md:grid-cols-3 gap-6 mb-8">
            <div class="bg-white p-6 rounded-2xl shadow-sm border border-gray-100 flex items-center gap-4">
                <div class="w-14 h-14 bg-blue-50 text-blue-500 rounded-full flex items-center justify-center">
                    <svg class="w-7 h-7" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M20 7l-8-4-8 4m16 0l-8 4m8-4v10l-8 4m0-10L4 7m8 4v10M4 7v10l8 4"></path></svg>
                </div>
                <div>
                    <p class="text-gray-500 text-sm font-medium">Total Produk</p>
                    <p class="text-2xl font-bold text-gray-900"><?= $total_products ?></p>
                </div>
            </div>

            <div class="bg-white p-6 rounded-2xl shadow-sm border border-gray-100 flex items-center gap-4">
                <div class="w-14 h-14 bg-orange-50 text-orange-500 rounded-full flex items-center justify-center">
                    <svg class="w-7 h-7" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M16 11V7a4 4 0 00-8 0v4M5 9h14l1 12H4L5 9z"></path></svg>
                </div>
                <div>
                    <p class="text-gray-500 text-sm font-medium">Total Pesanan</p>
                    <p class="text-2xl font-bold text-gray-900"><?= $total_orders ?></p>
                </div>
            </div>

            <div class="bg-white p-6 rounded-2xl shadow-sm border border-gray-100 flex items-center gap-4">
                <div class="w-14 h-14 bg-green-50 text-green-500 rounded-full flex items-center justify-center">
                    <svg class="w-7 h-7" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 8c-1.657 0-3 .895-3 2s1.343 2 3 2 3 .895 3 2-1.343 2-3 2m0-8c1.11 0 2.08.402 2.599 1M12 8V7m0 1v8m0 0v1m0-1c-1.11 0-2.08-.402-2.599-1M21 12a9 9 0 11-18 0 9 9 0 0118 0z"></path></svg>
                </div>
                <div>
                    <p class="text-gray-500 text-sm font-medium">Total Pendapatan</p>
                    <p class="text-2xl font-bold text-gray-900">Rp <?= number_format($total_revenue, 0, ',', '.') ?></p>
                </div>
            </div>
        </div>

        <!-- Recent Orders -->
        <div class="bg-white rounded-2xl shadow-sm border border-gray-100 overflow-hidden">
            <div class="px-6 py-4 border-b border-gray-100 flex justify-between items-center">
                <h2 class="text-lg font-bold text-gray-900">Pesanan Terbaru</h2>
                <a href="orders.php" class="text-orange-500 text-sm font-medium hover:underline">Lihat Semua</a>
            </div>
            <div class="overflow-x-auto">
                <table class="w-full text-left border-collapse">
                    <thead>
                        <tr class="bg-gray-50 text-gray-500 text-sm border-b border-gray-100">
                            <th class="px-6 py-3 font-medium">ID Pesanan</th>
                            <th class="px-6 py-3 font-medium">Pelanggan</th>
                            <th class="px-6 py-3 font-medium">Total</th>
                            <th class="px-6 py-3 font-medium">Status</th>
                            <th class="px-6 py-3 font-medium">Tanggal</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-gray-100">
                        <?php if (count($recent_orders) > 0): ?>
                            <?php foreach ($recent_orders as $order): ?>
                                <tr class="hover:bg-gray-50 transition">
                                    <td class="px-6 py-4 text-sm font-medium text-gray-900">#<?= $order['id'] ?></td>
                                    <td class="px-6 py-4 text-sm text-gray-600"><?= htmlspecialchars($order['name']) ?></td>
                                    <td class="px-6 py-4 text-sm font-medium text-gray-900">Rp <?= number_format($order['total_price'], 0, ',', '.') ?></td>
                                    <td class="px-6 py-4">
                                        <?php
                                            $statusClass = '';
                                            if ($order['status'] == 'Pending') $statusClass = 'bg-yellow-100 text-yellow-800';
                                            if ($order['status'] == 'Diproses') $statusClass = 'bg-blue-100 text-blue-800';
                                            if ($order['status'] == 'Selesai') $statusClass = 'bg-green-100 text-green-800';
                                        ?>
                                        <span class="px-3 py-1 text-xs font-semibold rounded-full <?= $statusClass ?>"><?= $order['status'] ?></span>
                                    </td>
                                    <td class="px-6 py-4 text-sm text-gray-500"><?= date('d M Y', strtotime($order['created_at'])) ?></td>
                                </tr>
                            <?php endforeach; ?>
                        <?php else: ?>
                            <tr>
                                <td colspan="5" class="px-6 py-8 text-center text-gray-500">Belum ada pesanan.</td>
                            </tr>
                        <?php endif; ?>
                    </tbody>
                </table>
            </div>
        </div>
    </main>

</body>
</html>