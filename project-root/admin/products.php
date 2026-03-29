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

// Handle CRUD operations
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $action = $_POST['action'] ?? '';

    if ($action === 'add' || $action === 'edit') {
        $id = $_POST['id'] ?? null;
        $name = trim($_POST['name'] ?? '');
        $price = str_replace('.', '', $_POST['price'] ?? '0');
        $description = trim($_POST['description'] ?? '');
        $image = $_POST['existing_image'] ?? '';

        // Basic validation
        if (empty($name) || empty($price)) {
            $error = "Nama dan Harga wajib diisi!";
        } else {
            // Handle image upload
            if (isset($_FILES['image']) && $_FILES['image']['error'] === UPLOAD_ERR_OK) {
                $upload_dir = '../images/';
                if (!is_dir($upload_dir)) mkdir($upload_dir, 0777, true);

                $file_extension = strtolower(pathinfo($_FILES['image']['name'], PATHINFO_EXTENSION));
                $allowed_extensions = ['jpg', 'jpeg', 'png', 'gif', 'webp'];

                if (in_array($file_extension, $allowed_extensions)) {
                    $new_filename = uniqid('prod_') . '.' . $file_extension;

                    if (move_uploaded_file($_FILES['image']['tmp_name'], $upload_dir . $new_filename)) {
                        $image = $new_filename;
                    } else {
                        $error = "Gagal mengupload gambar.";
                    }
                } else {
                    $error = "Format gambar tidak valid. Hanya JPG, PNG, GIF, dan WEBP yang diizinkan.";
                }
            }

            if (empty($error)) {
                if ($action === 'add') {
                    $stmt = $pdo->prepare("INSERT INTO products (name, price, image, description) VALUES (?, ?, ?, ?)");
                    if ($stmt->execute([$name, $price, $image, $description])) {
                        $success = "Produk berhasil ditambahkan.";
                    } else {
                        $error = "Gagal menambahkan produk.";
                    }
                } elseif ($action === 'edit' && $id) {
                    $stmt = $pdo->prepare("UPDATE products SET name = ?, price = ?, image = ?, description = ? WHERE id = ?");
                    if ($stmt->execute([$name, $price, $image, $description, $id])) {
                        $success = "Produk berhasil diperbarui.";
                    } else {
                        $error = "Gagal memperbarui produk.";
                    }
                }
            }
        }
    } elseif ($action === 'delete') {
        $id = $_POST['id'] ?? null;
        if ($id) {
            $stmt = $pdo->prepare("DELETE FROM products WHERE id = ?");
            if ($stmt->execute([$id])) {
                $success = "Produk berhasil dihapus.";
            } else {
                $error = "Gagal menghapus produk.";
            }
        }
    }
}

// Fetch products
$products = $pdo->query("SELECT * FROM products ORDER BY created_at DESC")->fetchAll();

?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Kelola Produk - Admin Mozzarella Store</title>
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
            <a href="products.php" class="block px-4 py-3 bg-orange-50 text-orange-600 rounded-xl font-medium transition">Kelola Produk</a>
            <a href="orders.php" class="block px-4 py-3 text-gray-600 hover:bg-gray-50 hover:text-orange-500 rounded-xl font-medium transition">Kelola Pesanan</a>
        </nav>
        <div class="p-4 border-t">
            <a href="../auth/logout.php" class="block w-full text-center px-4 py-2 text-red-500 hover:bg-red-50 rounded-lg font-medium transition">Logout</a>
        </div>
    </aside>

    <!-- Main Content -->
    <main class="flex-grow p-8 overflow-y-auto">
        <div class="flex justify-between items-center mb-8">
            <h1 class="text-3xl font-bold text-gray-900">Kelola Produk</h1>
            <button onclick="openModal('addModal')" class="bg-orange-500 hover:bg-orange-600 text-white font-medium py-2 px-4 rounded-lg transition shadow-sm">
                + Tambah Produk
            </button>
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

        <!-- Products Table -->
        <div class="bg-white rounded-2xl shadow-sm border border-gray-100 overflow-hidden">
            <div class="overflow-x-auto">
                <table class="w-full text-left border-collapse">
                    <thead>
                        <tr class="bg-gray-50 text-gray-500 text-sm border-b border-gray-100">
                            <th class="px-6 py-3 font-medium">Gambar</th>
                            <th class="px-6 py-3 font-medium">Nama Produk</th>
                            <th class="px-6 py-3 font-medium">Harga</th>
                            <th class="px-6 py-3 font-medium w-48">Aksi</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-gray-100">
                        <?php if (count($products) > 0): ?>
                            <?php foreach ($products as $product): ?>
                                <tr class="hover:bg-gray-50 transition">
                                    <td class="px-6 py-4">
                                        <div class="w-12 h-12 bg-gray-200 rounded-md flex items-center justify-center text-xs text-gray-400 overflow-hidden">
                                            <?php if ($product['image']): ?>
                                                <img src="../images/<?= htmlspecialchars($product['image']) ?>" class="object-cover w-full h-full">
                                            <?php else: ?>
                                                Img
                                            <?php endif; ?>
                                        </div>
                                    </td>
                                    <td class="px-6 py-4 text-sm font-medium text-gray-900"><?= htmlspecialchars($product['name']) ?></td>
                                    <td class="px-6 py-4 text-sm text-gray-600">Rp <?= number_format($product['price'], 0, ',', '.') ?></td>
                                    <td class="px-6 py-4 flex gap-2">
                                        <!-- Edit button triggers a JS function to populate the edit modal -->
                                        <button onclick="editProduct(<?= htmlspecialchars(json_encode($product), ENT_QUOTES, 'UTF-8') ?>)" class="bg-blue-50 text-blue-600 hover:bg-blue-100 px-3 py-1 rounded-md text-sm font-medium transition">Edit</button>

                                        <!-- Delete form -->
                                        <form action="products.php" method="POST" onsubmit="return confirm('Yakin ingin menghapus produk ini?');">
                                            <input type="hidden" name="action" value="delete">
                                            <input type="hidden" name="id" value="<?= $product['id'] ?>">
                                            <button type="submit" class="bg-red-50 text-red-600 hover:bg-red-100 px-3 py-1 rounded-md text-sm font-medium transition">Hapus</button>
                                        </form>
                                    </td>
                                </tr>
                            <?php endforeach; ?>
                        <?php else: ?>
                            <tr>
                                <td colspan="4" class="px-6 py-8 text-center text-gray-500">Belum ada produk.</td>
                            </tr>
                        <?php endif; ?>
                    </tbody>
                </table>
            </div>
        </div>
    </main>

    <!-- Modal Tambah/Edit Produk -->
    <div id="productModal" class="fixed inset-0 bg-black bg-opacity-50 hidden items-center justify-center z-50">
        <div class="bg-white rounded-2xl shadow-xl w-full max-w-lg mx-4 overflow-hidden">
            <div class="px-6 py-4 border-b flex justify-between items-center">
                <h3 id="modalTitle" class="text-lg font-bold text-gray-900">Tambah Produk</h3>
                <button onclick="closeModal()" class="text-gray-400 hover:text-gray-600">&times;</button>
            </div>
            <form action="products.php" method="POST" enctype="multipart/form-data" class="p-6 space-y-4">
                <input type="hidden" name="action" id="formAction" value="add">
                <input type="hidden" name="id" id="productId">
                <input type="hidden" name="existing_image" id="existingImage">

                <div>
                    <label class="block text-sm font-medium text-gray-700 mb-1">Nama Produk</label>
                    <input type="text" name="name" id="productName" required class="w-full px-4 py-2 border rounded-lg focus:outline-none focus:ring-1 focus:ring-orange-500">
                </div>
                <div>
                    <label class="block text-sm font-medium text-gray-700 mb-1">Harga (Rp)</label>
                    <input type="number" name="price" id="productPrice" required class="w-full px-4 py-2 border rounded-lg focus:outline-none focus:ring-1 focus:ring-orange-500">
                </div>
                <div>
                    <label class="block text-sm font-medium text-gray-700 mb-1">Deskripsi</label>
                    <textarea name="description" id="productDesc" rows="3" class="w-full px-4 py-2 border rounded-lg focus:outline-none focus:ring-1 focus:ring-orange-500"></textarea>
                </div>
                <div>
                    <label class="block text-sm font-medium text-gray-700 mb-1">Gambar Produk</label>
                    <input type="file" name="image" accept="image/*" class="w-full px-4 py-2 border rounded-lg focus:outline-none">
                    <p id="imageHint" class="text-xs text-gray-500 mt-1 hidden">Biarkan kosong jika tidak ingin mengubah gambar.</p>
                </div>
                <div class="mt-6 flex justify-end gap-3">
                    <button type="button" onclick="closeModal()" class="px-4 py-2 text-gray-600 bg-gray-100 hover:bg-gray-200 rounded-lg transition">Batal</button>
                    <button type="submit" class="px-4 py-2 bg-orange-500 hover:bg-orange-600 text-white font-medium rounded-lg transition">Simpan</button>
                </div>
            </form>
        </div>
    </div>

    <script>
        const modal = document.getElementById('productModal');

        function openModal(type) {
            modal.classList.remove('hidden');
            modal.classList.add('flex');
            if (type === 'add') {
                document.getElementById('modalTitle').innerText = 'Tambah Produk';
                document.getElementById('formAction').value = 'add';
                document.getElementById('productId').value = '';
                document.getElementById('productName').value = '';
                document.getElementById('productPrice').value = '';
                document.getElementById('productDesc').value = '';
                document.getElementById('existingImage').value = '';
                document.getElementById('imageHint').classList.add('hidden');
            }
        }

        function closeModal() {
            modal.classList.add('hidden');
            modal.classList.remove('flex');
        }

        function editProduct(product) {
            openModal('edit');
            document.getElementById('modalTitle').innerText = 'Edit Produk';
            document.getElementById('formAction').value = 'edit';
            document.getElementById('productId').value = product.id;
            document.getElementById('productName').value = product.name;
            document.getElementById('productPrice').value = Math.floor(product.price);
            document.getElementById('productDesc').value = product.description;
            document.getElementById('existingImage').value = product.image;
            document.getElementById('imageHint').classList.remove('hidden');
        }
    </script>
</body>
</html>