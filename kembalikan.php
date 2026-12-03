<?php
require_once __DIR__ . '/../config/config.php';
require_once __DIR__ . '/../includes/functions.php';

$id = filter_input(INPUT_POST, 'id', FILTER_VALIDATE_INT);
if (!$id) {
    set_flash('error', 'ID peminjaman tidak valid.');
    redirect('index.php');
}

try {
    $pdo->beginTransaction();

    $stmt = $pdo->prepare(
        "SELECT id_pinjam, id_buku, status
         FROM peminjaman
         WHERE id_pinjam = ?
         FOR UPDATE"
    );
    $stmt->execute([$id]);
    $pinjam = $stmt->fetch();

    if (!$pinjam) {
        throw new RuntimeException('Data peminjaman tidak ditemukan.');
    }

    if ($pinjam['status'] !== 'dipinjam') {
        throw new RuntimeException('Transaksi ini sudah dikembalikan.');
    }

    $stmtUpdate = $pdo->prepare(
        "UPDATE peminjaman
         SET status = 'kembali', tgl_kembali = CURDATE()
         WHERE id_pinjam = ?"
    );
    $stmtUpdate->execute([$id]);

    $stmtStok = $pdo->prepare("UPDATE buku SET stok = stok + 1 WHERE id_buku = ?");
    $stmtStok->execute([$pinjam['id_buku']]);

    $pdo->commit();
    set_flash('success', 'Buku berhasil dikembalikan.');
} catch (RuntimeException $e) {
    if ($pdo->inTransaction()) {
        $pdo->rollBack();
    }
    set_flash('error', $e->getMessage());
} catch (Throwable $e) {
    if ($pdo->inTransaction()) {
        $pdo->rollBack();
    }
    throw $e;
}

redirect('index.php');