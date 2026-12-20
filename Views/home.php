<?php
declare(strict_types=1);

function rupiah(int $amount): string {
    return 'Rp' . number_format($amount, 0, ',', '.');
}
?>
<!doctype html>
<html lang="id">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1.0">
  <title>Mini Kasir Toko Sepatu</title>
  <link rel="stylesheet" href="/style.css">
</head>
<body>
  <header class="topbar">
    <div>
      <h1>Mini-Kasir Toko Sepatu</h1>
      <p>Proyek 1 · PHP Native + PDO + MySQL · Transaksi Atomik</p>
    </div>
    <span class="badge">MySQL Connected</span>
  </header>

  <main class="container">
    <?php if (!empty($flashSuccess)): ?>
      <div class="alert alert-success"><?= htmlspecialchars($flashSuccess) ?></div>
    <?php endif; ?>

    <?php if (!empty($flashError)): ?>
      <div class="alert alert-error"><?= htmlspecialchars($flashError) ?></div>
    <?php endif; ?>

    <div class="grid">
      <section class="card">
        <div class="card-header">
          <h2>Katalog Produk</h2>
          <span class="muted"><?= count($products) ?> SKU</span>
        </div>
        <div class="table-wrap">
          <table>
            <thead>
              <tr>
                <th>SKU</th>
                <th>Produk</th>
                <th>Uk.</th>
                <th>Harga</th>
                <th>Stok</th>
                <th>Aksi</th>
              </tr>
            </thead>
            <tbody>
              <?php foreach ($products as $p): ?>
                <tr>
                  <td><code><?= htmlspecialchars($p['sku']) ?></code></td>
                  <td>
                    <strong><?= htmlspecialchars($p['name']) ?></strong>
                    <div class="muted small"><?= htmlspecialchars($p['brand']) ?></div>
                  </td>
                  <td><?= htmlspecialchars($p['size']) ?></td>
                  <td><?= rupiah((int) $p['price']) ?></td>
                  <td>
                    <span class="stock <?= (int) $p['stock'] <= 1 ? 'stock-low' : 'stock-ok' ?>">
                      <?= (int) $p['stock'] ?>
                    </span>
                  </td>
                  <td>
                    <form method="POST" action="/cart/add" class="inline-form">
                      <input type="hidden" name="product_id" value="<?= (int) $p['id'] ?>">
                      <input type="number" name="qty" value="1" min="1" max="<?= max(1, (int) $p['stock']) ?>" class="qty-input" <?= (int) $p['stock'] === 0 ? 'disabled' : '' ?>>
                      <button type="submit" class="btn btn-primary" <?= (int) $p['stock'] === 0 ? 'disabled' : '' ?>>
                        <?= (int) $p['stock'] === 0 ? 'Habis' : '+ Tambah' ?>
                      </button>
                    </form>
                  </td>
                </tr>
              <?php endforeach; ?>
            </tbody>
          </table>
        </div>
      </section>

      <section class="card">
        <div class="card-header">
          <h2>Keranjang Kasir</h2>
          <?php if (!empty($cartItems)): ?>
            <form method="POST" action="/cart/clear">
              <button type="submit" class="btn-link">Kosongkan</button>
            </form>
          <?php endif; ?>
        </div>

        <?php if (empty($cartItems)): ?>
          <p class="empty">Belum ada produk di keranjang. Klik <strong>+ Tambah</strong> pada katalog.</p>
        <?php else: ?>
          <ul class="cart-list">
            <?php foreach ($cartItems as $item): ?>
              <li>
                <div>
                  <strong><?= htmlspecialchars($item['name']) ?></strong>
                  <div class="muted small"><?= htmlspecialchars($item['brand']) ?> · Uk. <?= htmlspecialchars($item['size']) ?> × <?= (int) $item['qty'] ?></div>
                </div>
                <div class="cart-right">
                  <span><?= rupiah((int) $item['subtotal']) ?></span>
                  <form method="POST" action="/cart/remove">
                    <input type="hidden" name="product_id" value="<?= (int) $item['id'] ?>">
                    <button type="submit" class="btn-remove" title="Hapus">×</button>
                  </form>
                </div>
              </li>
            <?php endforeach; ?>
          </ul>

          <div class="cart-total">
            <span>Total</span>
            <strong><?= rupiah((int) $cartTotal) ?></strong>
          </div>

          <form method="POST" action="/checkout">
            <button type="submit" class="btn btn-checkout">Proses Checkout</button>
          </form>
        <?php endif; ?>
      </section>
    </div>

    <section class="card" style="margin-top: 20px;">
      <h2>Riwayat Transaksi Terbaru</h2>
      <?php if (empty($orders)): ?>
        <p class="empty">Belum ada transaksi yang diproses.</p>
      <?php else: ?>
        <div class="table-wrap">
          <table>
            <thead>
              <tr>
                <th>Kode Order</th>
                <th>Jumlah Item</th>
                <th>Total</th>
                <th>Waktu</th>
              </tr>
            </thead>
            <tbody>
              <?php foreach ($orders as $o): ?>
                <tr>
                  <td><code><?= htmlspecialchars($o['order_code']) ?></code></td>
                  <td><?= (int) $o['total_qty'] ?> pcs</td>
                  <td><strong><?= rupiah((int) $o['total_amount']) ?></strong></td>
                  <td class="muted small"><?= htmlspecialchars($o['created_at']) ?></td>
                </tr>
              <?php endforeach; ?>
            </tbody>
          </table>
        </div>
      <?php endif; ?>
    </section>
  </main>
</body>
</html>