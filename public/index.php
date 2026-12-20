<?php
declare(strict_types=1);

session_start();

spl_autoload_register(function (string $class): void {
    $prefix = 'App\\';
    if (!str_starts_with($class, $prefix)) {
        return;
    }
    $relativeClass = substr($class, strlen($prefix));
    $file = dirname(__DIR__) . '/src/' . str_replace('\\', '/', $relativeClass) . '.php';
    if (file_exists($file)) {
        require $file;
    }
});

use App\Config\Database;
use App\Repositories\OrderRepository;
use App\Repositories\ProductRepository;
use App\Services\CheckoutService;

$db          = Database::getConnection();
$productRepo = new ProductRepository($db);
$orderRepo   = new OrderRepository($db);
$checkoutSvc = new CheckoutService($db);

$_SESSION['cart'] ??= [];

$path   = parse_url($_SERVER['REQUEST_URI'], PHP_URL_PATH) ?: '/';
$method = $_SERVER['REQUEST_METHOD'];

if ($method === 'POST') {
    try {
        switch ($path) {
            case '/cart/add':
                $productId = (int) ($_POST['product_id'] ?? 0);
                $qty       = max(1, (int) ($_POST['qty'] ?? 1));
                $product   = $productRepo->findById($productId);

                if (!$product) {
                    throw new RuntimeException('Produk tidak ditemukan.');
                }

                $currentQty = (int) ($_SESSION['cart'][$productId] ?? 0);
                if ($currentQty + $qty > (int) $product['stock']) {
                    throw new RuntimeException("Maksimal {$product['stock']} pcs untuk {$product['name']}.");
                }

                $_SESSION['cart'][$productId] = $currentQty + $qty;
                $_SESSION['flash_success'] = "{$product['name']} ditambahkan ke keranjang.";
                break;

            case '/cart/remove':
                $productId = (int) ($_POST['product_id'] ?? 0);
                unset($_SESSION['cart'][$productId]);
                break;

            case '/cart/clear':
                $_SESSION['cart'] = [];
                break;

            case '/checkout':
                $items = [];
                foreach ($_SESSION['cart'] as $productId => $qty) {
                    $items[] = ['product_id' => (int) $productId, 'qty' => (int) $qty];
                }
                $orderCode = $checkoutSvc->process($items);
                $_SESSION['cart'] = [];
                $_SESSION['flash_success'] = "Transaksi {$orderCode} berhasil diproses!";
                break;
        }
    } catch (Throwable $e) {
        $_SESSION['flash_error'] = $e->getMessage();
    }

    header('Location: /');
    exit;
}

$products = $productRepo->all();
$orders   = $orderRepo->recent(10);

$cartItems = [];
$cartTotal = 0;
foreach ($_SESSION['cart'] as $productId => $qty) {
    $p = $productRepo->findById((int) $productId);
    if (!$p) {
        continue;
    }
    $subtotal = (int) $p['price'] * (int) $qty;
    $cartTotal += $subtotal;
    $cartItems[] = [
        'id'       => $p['id'],
        'name'     => $p['name'],
        'brand'    => $p['brand'],
        'size'     => $p['size'],
        'qty'      => $qty,
        'subtotal' => $subtotal,
    ];
}

$flashSuccess = $_SESSION['flash_success'] ?? null;
$flashError   = $_SESSION['flash_error'] ?? null;
unset($_SESSION['flash_success'], $_SESSION['flash_error']);

require dirname(__DIR__) . '/views/home.php';