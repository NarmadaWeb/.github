<?php
require_once 'config/database.php';
session_start();

// Ensure user is logged in
if (!isset($_SESSION['user_id'])) {
    header("Location: auth/login.php");
    exit;
}

$user_id = $_SESSION['user_id'];

// Handle Cart Actions
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $action = $_POST['action'] ?? '';
    $product_id = $_POST['product_id'] ?? 0;

    if ($action === 'add' && $product_id) {
        // Check if already in cart
        $stmt = $pdo->prepare("SELECT id, quantity FROM cart WHERE user_id = ? AND product_id = ?");
        $stmt->execute([$user_id, $product_id]);
        $cart_item = $stmt->fetch();

        if ($cart_item) {
            // Update quantity
            $new_qty = $cart_item['quantity'] + 1;
            $update = $pdo->prepare("UPDATE cart SET quantity = ? WHERE id = ?");
            $update->execute([$new_qty, $cart_item['id']]);
        } else {
            // Insert new
            $insert = $pdo->prepare("INSERT INTO cart (user_id, product_id, quantity) VALUES (?, ?, 1)");
            $insert->execute([$user_id, $product_id]);
        }
        header("Location: cart.php");
        exit;
    }

    if ($action === 'update' && isset($_POST['cart_id']) && isset($_POST['quantity'])) {
        $cart_id = $_POST['cart_id'];
        $qty = (int)$_POST['quantity'];

        if ($qty > 0) {
            $stmt = $pdo->prepare("UPDATE cart SET quantity = ? WHERE id = ? AND user_id = ?");
            $stmt->execute([$qty, $cart_id, $user_id]);
        } else {
            $stmt = $pdo->prepare("DELETE FROM cart WHERE id = ? AND user_id = ?");
            $stmt->execute([$cart_id, $user_id]);
        }
        header("Location: cart.php");
        exit;
    }

    if ($action === 'delete' && isset($_POST['cart_id'])) {
        $cart_id = $_POST['cart_id'];
        $stmt = $pdo->prepare("DELETE FROM cart WHERE id = ? AND user_id = ?");
        $stmt->execute([$cart_id, $user_id]);
        header("Location: cart.php");
        exit;
    }
}

// Fetch Cart Items
$stmt = $pdo->prepare("
    SELECT c.id as cart_id, c.quantity, p.id as product_id, p.name, p.price, p.image
    FROM cart c
    JOIN products p ON c.product_id = p.id
    WHERE c.user_id = ?
");
$stmt->execute([$user_id]);
$cart_items = $stmt->fetchAll();

$total_price = 0;

require_once 'header.php';
?>

<div class="py-12 bg-gray-50 min-h-[calc(100vh-64px-150px)]">
    <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8">
        <h1 class="text-3xl font-bold text-gray-900 mb-8">Keranjang Belanja</h1>

        <?php if (count($cart_items) > 0): ?>
            <div class="flex flex-col lg:flex-row gap-8">
                <!-- Cart Items List -->
                <div class="lg:w-2/3 bg-white rounded-2xl shadow-sm overflow-hidden">
                    <ul class="divide-y divide-gray-100 p-6">
                        <?php foreach ($cart_items as $item): ?>
                            <?php
                                $subtotal = $item['price'] * $item['quantity'];
                                $total_price += $subtotal;
                            ?>
                            <li class="py-6 flex items-center flex-col sm:flex-row gap-6">
                                <div class="w-24 h-24 bg-gray-200 rounded-xl flex-shrink-0 flex items-center justify-center text-xs text-gray-400 overflow-hidden">
                                    <?php if ($item['image']): ?>
                                        <img src="images/<?= htmlspecialchars($item['image']) ?>" alt="<?= htmlspecialchars($item['name']) ?>" class="w-full h-full object-cover">
                                    <?php else: ?>
                                        Img
                                    <?php endif; ?>
                                </div>
                                <div class="flex-grow text-center sm:text-left">
                                    <h3 class="text-lg font-semibold text-gray-900"><?= htmlspecialchars($item['name']) ?></h3>
                                    <p class="text-orange-500 font-bold mt-1">Rp <?= number_format($item['price'], 0, ',', '.') ?></p>
                                </div>
                                <div class="flex items-center gap-4">
                                    <!-- Quantity Control -->
                                    <form action="cart.php" method="POST" class="flex items-center border rounded-lg">
                                        <input type="hidden" name="action" value="update">
                                        <input type="hidden" name="cart_id" value="<?= $item['cart_id'] ?>">
                                        <button type="submit" name="quantity" value="<?= $item['quantity'] - 1 ?>" class="px-3 py-1 text-gray-500 hover:text-orange-500 hover:bg-orange-50 rounded-l-lg transition">-</button>
                                        <input type="text" value="<?= $item['quantity'] ?>" class="w-12 text-center text-sm font-medium text-gray-900 border-x focus:outline-none" readonly>
                                        <button type="submit" name="quantity" value="<?= $item['quantity'] + 1 ?>" class="px-3 py-1 text-gray-500 hover:text-orange-500 hover:bg-orange-50 rounded-r-lg transition">+</button>
                                    </form>

                                    <!-- Delete -->
                                    <form action="cart.php" method="POST">
                                        <input type="hidden" name="action" value="delete">
                                        <input type="hidden" name="cart_id" value="<?= $item['cart_id'] ?>">
                                        <button type="submit" class="text-red-500 hover:text-red-700 p-2 bg-red-50 rounded-lg hover:bg-red-100 transition">
                                            <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19 7l-.867 12.142A2 2 0 0116.138 21H7.862a2 2 0 01-1.995-1.858L5 7m5 4v6m4-6v6m1-10V4a1 1 0 00-1-1h-4a1 1 0 00-1 1v3M4 7h16"></path></svg>
                                        </button>
                                    </form>
                                </div>
                            </li>
                        <?php endforeach; ?>
                    </ul>
                </div>

                <!-- Order Summary -->
                <div class="lg:w-1/3">
                    <div class="bg-white p-6 rounded-2xl shadow-sm sticky top-24">
                        <h2 class="text-xl font-bold text-gray-900 mb-6">Ringkasan Belanja</h2>
                        <div class="flex justify-between items-center mb-4 text-gray-600">
                            <span>Total Harga (<?= count($cart_items) ?> barang)</span>
                            <span class="font-medium">Rp <?= number_format($total_price, 0, ',', '.') ?></span>
                        </div>
                        <hr class="my-4 border-gray-100">
                        <div class="flex justify-between items-center mb-8">
                            <span class="text-lg font-bold text-gray-900">Total Tagihan</span>
                            <span class="text-xl font-bold text-orange-500">Rp <?= number_format($total_price, 0, ',', '.') ?></span>
                        </div>

                        <a href="checkout.php" class="block text-center w-full bg-orange-500 hover:bg-orange-600 text-white font-semibold py-3 rounded-xl transition duration-200 shadow-md">
                            Lanjut ke Pembayaran
                        </a>
                    </div>
                </div>
            </div>
        <?php else: ?>
            <div class="bg-white rounded-2xl shadow-sm p-12 text-center">
                <div class="w-24 h-24 bg-orange-50 rounded-full flex items-center justify-center mx-auto mb-6 text-orange-500">
                    <svg class="w-12 h-12" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M3 3h2l.4 2M7 13h10l4-8H5.4M7 13L5.4 5M7 13l-2.293 2.293c-.63.63-.184 1.707.707 1.707H17m0 0a2 2 0 100 4 2 2 0 000-4zm-8 2a2 2 0 11-4 0 2 2 0 014 0z"></path></svg>
                </div>
                <h2 class="text-2xl font-bold text-gray-900 mb-2">Keranjang Anda kosong</h2>
                <p class="text-gray-500 mb-8">Yuk, cari mozzarella stick favoritmu sekarang!</p>
                <a href="product.php" class="inline-block bg-orange-500 hover:bg-orange-600 text-white font-medium px-8 py-3 rounded-full transition shadow-md">
                    Mulai Belanja
                </a>
            </div>
        <?php endif; ?>
    </div>
</div>

<?php require_once 'footer.php'; ?>