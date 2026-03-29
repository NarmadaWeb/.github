<?php
require_once 'config/database.php';
session_start();

if (!isset($_SESSION['user_id'])) {
    header("Location: auth/login.php");
    exit;
}

$user_id = $_SESSION['user_id'];
$success = '';
$error = '';

// Fetch cart items
$stmt = $pdo->prepare("
    SELECT c.quantity, p.id as product_id, p.name, p.price
    FROM cart c
    JOIN products p ON c.product_id = p.id
    WHERE c.user_id = ?
");
$stmt->execute([$user_id]);
$cart_items = $stmt->fetchAll();

if (count($cart_items) === 0) {
    header("Location: cart.php");
    exit;
}

$total_price = 0;
foreach ($cart_items as $item) {
    $total_price += $item['price'] * $item['quantity'];
}

// Process Checkout
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $nama = trim($_POST['nama'] ?? '');
    $alamat = trim($_POST['alamat'] ?? '');
    $hp = trim($_POST['hp'] ?? '');
    $payment = $_POST['payment'] ?? '';

    if (empty($nama) || empty($alamat) || empty($hp) || empty($payment)) {
        $error = "Semua data pengiriman dan pembayaran wajib diisi!";
    } else {
        try {
            $pdo->beginTransaction();

            // Insert into orders
            $orderStmt = $pdo->prepare("INSERT INTO orders (user_id, total_price, status) VALUES (?, ?, 'Pending')");
            $orderStmt->execute([$user_id, $total_price]);
            $order_id = $pdo->lastInsertId();

            // Insert into order_details
            $detailStmt = $pdo->prepare("INSERT INTO order_details (order_id, product_id, quantity, price) VALUES (?, ?, ?, ?)");
            foreach ($cart_items as $item) {
                $detailStmt->execute([$order_id, $item['product_id'], $item['quantity'], $item['price']]);
            }

            // Clear cart
            $clearCart = $pdo->prepare("DELETE FROM cart WHERE user_id = ?");
            $clearCart->execute([$user_id]);

            $pdo->commit();
            $success = "Pesanan berhasil dibuat! Anda akan diarahkan ke beranda...";
            header("refresh:3;url=index.php");
        } catch (Exception $e) {
            $pdo->rollBack();
            $error = "Terjadi kesalahan sistem. Silakan coba lagi.";
        }
    }
}

require_once 'header.php';
?>

<div class="py-12 bg-gray-50 min-h-[calc(100vh-64px-150px)]">
    <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8">
        <h1 class="text-3xl font-bold text-gray-900 mb-8">Checkout</h1>

        <?php if ($error): ?>
            <div class="bg-red-100 border border-red-400 text-red-700 px-4 py-3 rounded-lg mb-6">
                <?= htmlspecialchars($error) ?>
            </div>
        <?php endif; ?>

        <?php if ($success): ?>
            <div class="bg-green-100 border border-green-400 text-green-700 px-4 py-3 rounded-lg mb-6">
                <?= htmlspecialchars($success) ?>
            </div>
        <?php else: ?>

        <div class="flex flex-col lg:flex-row gap-8">
            <!-- Form Pengiriman & Pembayaran -->
            <div class="lg:w-2/3">
                <form action="checkout.php" method="POST" id="checkoutForm" class="bg-white rounded-2xl shadow-sm p-8 space-y-6">
                    <div>
                        <h2 class="text-xl font-bold text-gray-900 mb-4">Informasi Pengiriman</h2>
                        <div class="space-y-4">
                            <div>
                                <label class="block text-gray-700 text-sm font-medium mb-1">Nama Penerima</label>
                                <input type="text" name="nama" required class="w-full px-4 py-2 border rounded-lg focus:outline-none focus:border-orange-500 focus:ring-1 focus:ring-orange-500">
                            </div>
                            <div>
                                <label class="block text-gray-700 text-sm font-medium mb-1">Nomor HP / WhatsApp</label>
                                <input type="text" name="hp" required class="w-full px-4 py-2 border rounded-lg focus:outline-none focus:border-orange-500 focus:ring-1 focus:ring-orange-500">
                            </div>
                            <div>
                                <label class="block text-gray-700 text-sm font-medium mb-1">Alamat Lengkap</label>
                                <textarea name="alamat" rows="3" required class="w-full px-4 py-2 border rounded-lg focus:outline-none focus:border-orange-500 focus:ring-1 focus:ring-orange-500"></textarea>
                            </div>
                        </div>
                    </div>

                    <hr class="border-gray-100">

                    <div>
                        <h2 class="text-xl font-bold text-gray-900 mb-4">Metode Pembayaran</h2>
                        <div class="space-y-3">
                            <label class="flex items-center p-4 border rounded-lg cursor-pointer hover:bg-orange-50 transition">
                                <input type="radio" name="payment" value="COD" required class="text-orange-500 focus:ring-orange-500">
                                <span class="ml-3 font-medium text-gray-900">Cash on Delivery (Bayar di Tempat)</span>
                            </label>
                            <label class="flex items-center p-4 border rounded-lg cursor-pointer hover:bg-orange-50 transition">
                                <input type="radio" name="payment" value="Transfer" required class="text-orange-500 focus:ring-orange-500">
                                <span class="ml-3 font-medium text-gray-900">Transfer Bank (BCA / Mandiri)</span>
                            </label>
                        </div>
                    </div>
                </form>
            </div>

            <!-- Order Summary -->
            <div class="lg:w-1/3">
                <div class="bg-white p-6 rounded-2xl shadow-sm sticky top-24">
                    <h2 class="text-xl font-bold text-gray-900 mb-6">Ringkasan Pesanan</h2>

                    <ul class="space-y-4 mb-6">
                        <?php foreach ($cart_items as $item): ?>
                            <li class="flex justify-between text-sm">
                                <span class="text-gray-600"><?= htmlspecialchars($item['name']) ?> <span class="font-medium text-gray-900">x<?= $item['quantity'] ?></span></span>
                                <span class="font-medium text-gray-900">Rp <?= number_format($item['price'] * $item['quantity'], 0, ',', '.') ?></span>
                            </li>
                        <?php endforeach; ?>
                    </ul>

                    <hr class="my-4 border-gray-100">

                    <div class="flex justify-between items-center mb-8">
                        <span class="text-lg font-bold text-gray-900">Total Pembayaran</span>
                        <span class="text-xl font-bold text-orange-500">Rp <?= number_format($total_price, 0, ',', '.') ?></span>
                    </div>

                    <button type="submit" form="checkoutForm" class="w-full bg-orange-500 hover:bg-orange-600 text-white font-semibold py-3 rounded-xl transition duration-200 shadow-md">
                        Bayar Sekarang
                    </button>
                </div>
            </div>
        </div>

        <?php endif; ?>
    </div>
</div>

<?php require_once 'footer.php'; ?>