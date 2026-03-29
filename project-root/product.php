<?php
require_once 'config/database.php';
require_once 'header.php';

// Search and filter handling
$search = $_GET['search'] ?? '';
$query = "SELECT * FROM products";
$params = [];

if ($search) {
    $query .= " WHERE name LIKE ?";
    $params[] = "%$search%";
}

$query .= " ORDER BY created_at DESC";

$stmt = $pdo->prepare($query);
$stmt->execute($params);
$products = $stmt->fetchAll();
?>

<div class="py-12 bg-white">
    <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8">

        <!-- Header & Search -->
        <div class="flex flex-col md:flex-row md:items-center justify-between mb-8">
            <div>
                <h1 class="text-3xl font-bold text-gray-900">Semua Produk</h1>
                <p class="text-gray-500 mt-1">Pilih varian mozzarella stick kesukaanmu.</p>
            </div>

            <div class="mt-4 md:mt-0">
                <form action="product.php" method="GET" class="flex relative">
                    <input type="text" name="search" value="<?= htmlspecialchars($search) ?>" placeholder="Cari produk..." class="w-full md:w-72 pl-4 pr-10 py-2 border rounded-full focus:outline-none focus:border-orange-500 focus:ring-1 focus:ring-orange-500">
                    <button type="submit" class="absolute right-3 top-1/2 transform -translate-y-1/2 text-gray-400 hover:text-orange-500">
                        <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M21 21l-6-6m2-5a7 7 0 11-14 0 7 7 0 0114 0z"></path></svg>
                    </button>
                </form>
            </div>
        </div>

        <!-- Product Grid -->
        <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-4 gap-8">
            <?php if (count($products) > 0): ?>
                <?php foreach ($products as $product): ?>
                    <div class="bg-white rounded-2xl shadow-sm hover:shadow-xl transition-shadow duration-300 overflow-hidden border border-gray-100 flex flex-col h-full">
                        <div class="h-48 bg-gray-200 relative">
                            <?php if ($product['image']): ?>
                                <img src="images/<?= htmlspecialchars($product['image']) ?>" alt="<?= htmlspecialchars($product['name']) ?>" class="w-full h-full object-cover">
                            <?php else: ?>
                                <div class="absolute inset-0 flex items-center justify-center text-gray-400">Gambar Produk</div>
                            <?php endif; ?>
                        </div>
                        <div class="p-6 flex flex-col flex-grow">
                            <h3 class="text-lg font-semibold text-gray-900 mb-2 truncate"><?= htmlspecialchars($product['name']) ?></h3>
                            <p class="text-gray-500 text-sm mb-4 line-clamp-2"><?= htmlspecialchars($product['description']) ?></p>

                            <div class="mt-auto">
                                <p class="text-orange-500 font-bold text-xl mb-4">Rp <?= number_format($product['price'], 0, ',', '.') ?></p>
                                <form action="cart.php" method="POST">
                                    <input type="hidden" name="action" value="add">
                                    <input type="hidden" name="product_id" value="<?= $product['id'] ?>">
                                    <button type="submit" class="w-full bg-orange-500 hover:bg-orange-600 text-white font-medium py-2 rounded-lg transition duration-200 shadow-md">
                                        Tambah ke Keranjang
                                    </button>
                                </form>
                            </div>
                        </div>
                    </div>
                <?php endforeach; ?>
            <?php else: ?>
                <div class="col-span-full py-12 text-center bg-gray-50 rounded-2xl border border-dashed border-gray-300">
                    <svg class="mx-auto h-12 w-12 text-gray-400" fill="none" viewBox="0 0 24 24" stroke="currentColor" aria-hidden="true">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9.172 16.172a4 4 0 015.656 0M9 10h.01M15 10h.01M21 12a9 9 0 11-18 0 9 9 0 0118 0z" />
                    </svg>
                    <h3 class="mt-2 text-sm font-medium text-gray-900">Produk tidak ditemukan</h3>
                    <p class="mt-1 text-sm text-gray-500">Coba gunakan kata kunci pencarian yang lain.</p>
                </div>
            <?php endif; ?>
        </div>

    </div>
</div>

<?php require_once 'footer.php'; ?>