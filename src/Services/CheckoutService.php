<?php
declare(strict_types=1);

namespace App\Services;

use PDO;
use RuntimeException;
use Throwable;

class CheckoutService
{
    public function __construct(private PDO $db) {}

    /**
     * @param array<int, array{product_id: int, qty: int}> $items
     */
    public function process(array $items): string
    {
        if (empty($items)) {
            throw new RuntimeException('Keranjang masih kosong.');
        }

        $this->db->beginTransaction();

        try {
            $totalAmount = 0;
            $verifiedItems = [];

            // Siapkan statement sekali agar efisien di dalam loop
            $lockStmt = $this->db->prepare(
                'SELECT id, name, price, stock FROM products WHERE id = :id FOR UPDATE'
            );
            $updateStockStmt = $this->db->prepare(
                'UPDATE products SET stock = stock - :qty WHERE id = :id'
            );

            foreach ($items as $item) {
                $qty = (int) $item['qty'];
                if ($qty <= 0) {
                    throw new RuntimeException('Jumlah beli minimal 1.');
                }

                // 1. Kunci baris produk
                $lockStmt->execute(['id' => $item['product_id']]);
                $product = $lockStmt->fetch();

                if (!$product) {
                    throw new RuntimeException("Produk ID {$item['product_id']} tidak ditemukan.");
                }

                // 2. Cek stok setelah terkunci
                if ($product['stock'] < $qty) {
                    throw new RuntimeException("Stok {$product['name']} tidak cukup (sisa {$product['stock']}).");
                }

                // 3. Kurangi stok
                $updateStockStmt->execute([
                    'qty' => $qty,
                    'id'  => $product['id'],
                ]);

                $totalAmount += $product['price'] * $qty;
                $verifiedItems[] = [
                    'product_id' => $product['id'],
                    'qty'        => $qty,
                    'unit_price' => $product['price'],
                ];
            }

            // 4. Simpan header order
            $orderCode = 'ORD-' . date('Ymd-His') . '-' . random_int(100, 999);
            $orderStmt = $this->db->prepare(
                'INSERT INTO orders (order_code, total_amount) VALUES (:code, :total)'
            );
            $orderStmt->execute([
                'code'  => $orderCode,
                'total' => $totalAmount,
            ]);
            $orderId = (int) $this->db->lastInsertId();

            // 5. Simpan detail item order
            $itemStmt = $this->db->prepare(
                'INSERT INTO order_items (order_id, product_id, qty, unit_price)
                 VALUES (:order_id, :product_id, :qty, :unit_price)'
            );

            foreach ($verifiedItems as $vItem) {
                $itemStmt->execute([
                    'order_id'   => $orderId,
                    'product_id' => $vItem['product_id'],
                    'qty'        => $vItem['qty'],
                    'unit_price' => $vItem['unit_price'],
                ]);
            }

            $this->db->commit();
            return $orderCode;
        } catch (Throwable $e) {
            if ($this->db->inTransaction()) {
                $this->db->rollBack();
            }
            throw $e;
        }
    }
}