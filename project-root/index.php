<?php
require_once 'config/database.php';
require_once 'header.php';

// Fetch featured products (latest 4)
$stmt = $pdo->query("SELECT * FROM products ORDER BY created_at DESC LIMIT 4");
$featured_products = $stmt->fetchAll();
?>

<!-- Hero Section -->
<div class="bg-orange-50 py-16">
    <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8">
        <div class="flex flex-col md:flex-row items-center justify-between">
            <div class="md:w-1/2 text-center md:text-left mb-8 md:mb-0">
                <h1 class="text-4xl md:text-5xl font-bold text-gray-900 leading-tight mb-4">
                    Nikmati Lezatnya <br> <span class="text-orange-500">Mozzarella Stick</span>
                </h1>
                <p class="text-lg text-gray-600 mb-8">
                    Lumer di dalam, renyah di luar. Dibuat dengan keju mozzarella pilihan dan bahan berkualitas tinggi. Pesan sekarang dan rasakan sensasinya!
                </p>
                <a href="product.php" class="inline-block bg-orange-500 hover:bg-orange-600 text-white font-semibold px-8 py-3 rounded-full transition shadow-lg hover:shadow-xl transform hover:-translate-y-1">
                    Beli Sekarang
                </a>
            </div>
            <div class="md:w-1/2 flex justify-center">
                <!-- Placeholder for Hero Image -->
                <div class="w-64 h-64 md:w-80 md:h-80 bg-white rounded-full flex items-center justify-center shadow-xl border-4 border-orange-100 relative overflow-hidden">
                     <span class="text-orange-300 font-bold text-xl">Gambar Promo</span>
                </div>
            </div>
        </div>
    </div>
</div>

<!-- Featured Products Section -->
<div class="py-16">
    <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8">
        <div class="text-center mb-12">
            <h2 class="text-3xl font-bold text-gray-900">Produk Terlaris</h2>
            <div class="w-24 h-1 bg-orange-500 mx-auto mt-4 rounded"></div>
        </div>

        <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-4 gap-8">
            <?php if (count($featured_products) > 0): ?>
                <?php foreach ($featured_products as $product): ?>
                    <div class="bg-white rounded-2xl shadow-sm hover:shadow-xl transition-shadow duration-300 overflow-hidden border border-gray-100">
                        <div class="h-48 bg-gray-200 relative">
                            <?php if ($product['image']): ?>
                                <img src="images/<?= htmlspecialchars($product['image']) ?>" alt="<?= htmlspecialchars($product['name']) ?>" class="w-full h-full object-cover">
                            <?php else: ?>
                                <div class="absolute inset-0 flex items-center justify-center text-gray-400">Gambar Produk</div>
                            <?php endif; ?>
                        </div>
                        <div class="p-6">
                            <h3 class="text-lg font-semibold text-gray-900 mb-2 truncate"><?= htmlspecialchars($product['name']) ?></h3>
                            <p class="text-orange-500 font-bold text-xl mb-4">Rp <?= number_format($product['price'], 0, ',', '.') ?></p>

                            <form action="cart.php" method="POST">
                                <input type="hidden" name="action" value="add">
                                <input type="hidden" name="product_id" value="<?= $product['id'] ?>">
                                <button type="submit" class="w-full bg-orange-50 hover:bg-orange-500 text-orange-600 hover:text-white font-medium py-2 rounded-lg transition duration-200 border border-orange-200 hover:border-orange-500">
                                    Tambah ke Keranjang
                                </button>
                            </form>
                        </div>
                    </div>
                <?php endforeach; ?>
            <?php else: ?>
                <div class="col-span-full text-center text-gray-500 py-8">
                    Belum ada produk yang tersedia.
                </div>
            <?php endif; ?>
        </div>

        <div class="text-center mt-12">
            <a href="product.php" class="inline-block text-orange-500 font-medium hover:text-orange-600 transition">
                Lihat Semua Produk &rarr;
            </a>
        </div>
    </div>
</div>

<?php require_once 'footer.php'; ?>