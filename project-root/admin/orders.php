<?php
session_start();
require_once '../config/database.php';

// Check if admin
if (!isset($_SESSION['user_id']) || $_SESSION['role'] !== 'Admin') {
    header("Location: ../auth/login.php");
    exit;
}

$success = '';
$error = '';

// Handle status update
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['action']) && $_POST['action'] === 'update_status') {
    $order_id = $_POST['order_id'] ?? null;
    $status = $_POST['status'] ?? '';

    if ($order_id && in_array($status, ['Pending', 'Diproses', 'Selesai'])) {
        $stmt = $pdo->prepare("UPDATE orders SET status = ? WHERE id = ?");
        if ($stmt->execute([$status, $order_id])) {
            $success = "Status pesanan #$order_id berhasil diperbarui.";
        } else {
            $error = "Gagal memperbarui status pesanan.";
        }
    }
}

// Fetch all orders
$orders = $pdo->query("
    SELECT o.id, o.total_price, o.status, o.created_at, u.name as customer_name, u.email
    FROM orders o
    JOIN users u ON o.user_id = u.id
    ORDER BY o.created_at DESC
")->fetchAll();

?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Kelola Pesanan - Admin Mozzarella Store</title>
    <script src="https://cdn.tailwindcss.com"></script>
    <link href="https://fonts.googleapis.com/css2?family=Poppins:wght@300;400;500;600;700&display=swap" rel="stylesheet">
    <style>
        body { font-family: 'Poppins', sans-serif; }
    </style>
</head>
<body class="bg-gray-50 flex h-screen">

    <!-- Sidebar -->
    <aside class="w-64 bg-white shadow-md flex flex-col h-full sticky top-0 flex-shrink-0">
        <div class="p-6 flex items-center gap-3">
            <div class="w-8 h-8 bg-orange-500 rounded-full flex items-center justify-center text-white font-bold">M</div>
            <span class="font-bold text-xl text-gray-800">Admin Panel</span>
        </div>
        <nav class="flex-grow px-4 space-y-2 mt-4">
            <a href="index.php" class="block px-4 py-3 text-gray-600 hover:bg-gray-50 hover:text-orange-500 rounded-xl font-medium transition">Dashboard</a>
            <a href="products.php" class="block px-4 py-3 text-gray-600 hover:bg-gray-50 hover:text-orange-500 rounded-xl font-medium transition">Kelola Produk</a>
            <a href="orders.php" class="block px-4 py-3 bg-orange-50 text-orange-600 rounded-xl font-medium transition">Kelola Pesanan</a>
        </nav>
        <div class="p-4 border-t">
            <a href="../auth/logout.php" class="block w-full text-center px-4 py-2 text-red-500 hover:bg-red-50 rounded-lg font-medium transition">Logout</a>
        </div>
    </aside>

    <!-- Main Content -->
    <main class="flex-grow p-8 overflow-y-auto">
        <div class="flex justify-between items-center mb-8">
            <h1 class="text-3xl font-bold text-gray-900">Kelola Pesanan</h1>
        </div>

        <?php if ($error): ?>
            <div class="bg-red-100 border border-red-400 text-red-700 px-4 py-3 rounded-lg mb-6">
                <?= htmlspecialchars($error) ?>
            </div>
        <?php endif; ?>

        <?php if ($success): ?>
            <div class="bg-green-100 border border-green-400 text-green-700 px-4 py-3 rounded-lg mb-6">
                <?= htmlspecialchars($success) ?>
            </div>
        <?php endif; ?>

        <!-- Orders Table -->
        <div class="bg-white rounded-2xl shadow-sm border border-gray-100 overflow-hidden">
            <div class="overflow-x-auto">
                <table class="w-full text-left border-collapse">
                    <thead>
                        <tr class="bg-gray-50 text-gray-500 text-sm border-b border-gray-100">
                            <th class="px-6 py-3 font-medium">ID Pesanan</th>
                            <th class="px-6 py-3 font-medium">Tanggal</th>
                            <th class="px-6 py-3 font-medium">Pelanggan</th>
                            <th class="px-6 py-3 font-medium">Total Harga</th>
                            <th class="px-6 py-3 font-medium">Status</th>
                            <th class="px-6 py-3 font-medium">Aksi</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-gray-100">
                        <?php if (count($orders) > 0): ?>
                            <?php foreach ($orders as $order): ?>
                                <tr class="hover:bg-gray-50 transition">
                                    <td class="px-6 py-4 text-sm font-medium text-gray-900">#<?= $order['id'] ?></td>
                                    <td class="px-6 py-4 text-sm text-gray-500"><?= date('d M Y H:i', strtotime($order['created_at'])) ?></td>
                                    <td class="px-6 py-4 text-sm text-gray-600">
                                        <div class="font-medium text-gray-900"><?= htmlspecialchars($order['customer_name']) ?></div>
                                        <div class="text-xs"><?= htmlspecialchars($order['email']) ?></div>
                                    </td>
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
                                    <td class="px-6 py-4">
                                        <form action="orders.php" method="POST" class="flex items-center gap-2">
                                            <input type="hidden" name="action" value="update_status">
                                            <input type="hidden" name="order_id" value="<?= $order['id'] ?>">
                                            <select name="status" class="text-sm border rounded-md px-2 py-1 focus:outline-none focus:ring-1 focus:ring-orange-500" onchange="this.form.submit()">
                                                <option value="Pending" <?= $order['status'] === 'Pending' ? 'selected' : '' ?>>Pending</option>
                                                <option value="Diproses" <?= $order['status'] === 'Diproses' ? 'selected' : '' ?>>Diproses</option>
                                                <option value="Selesai" <?= $order['status'] === 'Selesai' ? 'selected' : '' ?>>Selesai</option>
                                            </select>
                                        </form>
                                    </td>
                                </tr>
                            <?php endforeach; ?>
                        <?php else: ?>
                            <tr>
                                <td colspan="6" class="px-6 py-8 text-center text-gray-500">Belum ada pesanan.</td>
                            </tr>
                        <?php endif; ?>
                    </tbody>
                </table>
            </div>
        </div>
    </main>

</body>
</html>