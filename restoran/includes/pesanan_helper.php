<?php
/**
 * Fungsi bantu modul pesanan (stok, total, status meja).
 * Semua fungsi dipanggil di dalam transaksi database oleh pemanggil.
 */

/** Kembalikan stok menu dari item pesanan (saat edit/batal/hapus) */
function kembalikan_stok(PDO $pdo, int $pesananId): void
{
    $pdo->prepare(
        'UPDATE menu m JOIN pesanan_item i ON i.menu_id = m.id
         SET m.stok = m.stok + i.qty WHERE i.pesanan_id = ?'
    )->execute([$pesananId]);
}

/**
 * Simpan item pesanan dari array [menu_id => qty], kurangi stok, hitung total.
 * @return int total harga
 * @throws RuntimeException jika stok tidak cukup / menu tidak tersedia / kosong
 */
function simpan_item(PDO $pdo, int $pesananId, array $qtyMap): int
{
    $total = 0;
    $jumlahItem = 0;
    $getMenu = $pdo->prepare('SELECT * FROM menu WHERE id = ? FOR UPDATE');
    $insItem = $pdo->prepare('INSERT INTO pesanan_item (pesanan_id, menu_id, qty, harga, subtotal) VALUES (?,?,?,?,?)');
    $updStok = $pdo->prepare('UPDATE menu SET stok = stok - ? WHERE id = ?');

    foreach ($qtyMap as $menuId => $qty) {
        $menuId = (int) $menuId;
        $qty = (int) $qty;
        if ($qty <= 0) {
            continue;
        }
        $getMenu->execute([$menuId]);
        $m = $getMenu->fetch();
        if (!$m || !$m['tersedia']) {
            throw new RuntimeException('Ada menu yang tidak tersedia.');
        }
        if ($m['stok'] < $qty) {
            throw new RuntimeException('Stok "' . $m['nama'] . '" tidak cukup (sisa ' . $m['stok'] . ').');
        }
        $subtotal = (int) $m['harga'] * $qty;
        $insItem->execute([$pesananId, $menuId, $qty, $m['harga'], $subtotal]);
        $updStok->execute([$qty, $menuId]);
        $total += $subtotal;
        $jumlahItem++;
    }
    if ($jumlahItem === 0) {
        throw new RuntimeException('Pilih minimal satu menu dengan jumlah lebih dari 0.');
    }
    return $total;
}

function set_status_meja(PDO $pdo, int $mejaId, string $status): void
{
    $pdo->prepare('UPDATE meja SET status = ? WHERE id = ?')->execute([$status, $mejaId]);
}

function kode_pesanan(PDO $pdo): string
{
    do {
        $kode = 'PSN' . date('ymd') . strtoupper(substr(bin2hex(random_bytes(2)), 0, 4));
        $cek = $pdo->prepare('SELECT COUNT(*) FROM pesanan WHERE kode = ?');
        $cek->execute([$kode]);
    } while ($cek->fetchColumn() > 0);
    return $kode;
}
