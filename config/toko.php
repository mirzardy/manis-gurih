<?php

return [
    'nama'            => 'Manis Gurih',
    'rekening'        => env('TOKO_REKENING', 'BCA 0000000000 a.n. Manis Gurih (ubah di .env: TOKO_REKENING)'),
    'batas_bayar_jam' => (int) env('TOKO_BATAS_BAYAR_JAM', 24),
    // pesanan berisi produk pre-order paling cepat diambil hari ini + N hari (waktu produksi)
    'min_hari_produksi' => (int) env('TOKO_MIN_HARI_PRODUKSI', 2),
    // 1 kuota periode PO = maksimal N kue pre-order dalam satu pesanan (1-10 kue = 1, 11-20 = 2, dst.)
    'kue_per_kuota' => (int) env('TOKO_KUE_PER_KUOTA', 10),
];
