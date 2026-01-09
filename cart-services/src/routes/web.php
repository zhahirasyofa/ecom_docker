<?php

use Illuminate\Http\Request; // Pastikan class Request di-import

// --- HEADERS (CORS) ---
// Penting agar Flutter Web/Mobile bisa akses tanpa diblokir
header('Access-Control-Allow-Origin: *');
header('Access-Control-Allow-Methods: GET, POST, PUT, DELETE, OPTIONS');
header('Access-Control-Allow-Headers: Content-Type, Authorization, X-Requested-With');

// Handle preflight request (OPTIONS) untuk browser
$router->options('/{any:.*}', function () {
    return response('', 200);
});

// --- DATA DUMMY ---
// Catatan: Karena ini array statis di memori PHP, perubahan (Edit/Delete) 
// TIDAK AKAN PERMANEN. Data akan reset setiap kali request baru masuk.
// Untuk permanen, Anda harus menggunakan Database (MySQL).
// --- FUNGSI BANTUAN DATABASE FILE (JSON) ---
// Kita simpan data di file bernama 'cart_db.json' agar tidak hilang saat restart
function getCartData() {
    $file = 'cart_db.json';
    
    // Jika file ada, baca isinya
    if (file_exists($file)) {
        $content = file_get_contents($file);
        $data = json_decode($content, true);
        if ($data) return $data;
    }

    // Jika file belum ada, return data default (dummy awal)
    return [
        'items' => [
            [ 'id' => 101, 'name' => 'Laptop Dummy', 'quantity' => 1, 'price' => 5000000 ],
            [ 'id' => 102, 'name' => 'Mouse Dummy', 'quantity' => 1, 'price' => 50000 ],
        ]
    ];
}

function saveCartData($data) {
    // Simpan array ke file json
    file_put_contents('cart_db.json', json_encode($data, JSON_PRETTY_PRINT));
}

// 1. CEK STATUS
// --- ROUTES (YANG SUDAH DIPERBAIKI) ---

// 1. CEK STATUS
$router->get('/cart', function () {
    return 'Cart Service is running';
});

// 2. AMBIL SEMUA CART (GET)
// PERBAIKAN: Hapus "use ($carts)" dan panggil getCartData()
$router->get('/carts', function () {
    $carts = getCartData(); // Ambil data terbaru dari file
    return response()->json($carts);
});

// 3. AMBIL CART BERDASARKAN ID (GET)
$router->get('/carts/{id}', function ($id) {
    $carts = getCartData(); // Ambil data terbaru dari file
    
    foreach ($carts['items'] as $item) {
        if ($item['id'] == $id) {
            return response()->json($item);
        }
    }
    return response()->json(['message' => 'Item not found'], 404);
});

// 4. EDIT CART (PUT)
$router->put('/carts/{id}', function ($id, Request $request) {
    $carts = getCartData(); // Ambil data terbaru
    
    // Cari index item
    $index = -1;
    foreach ($carts['items'] as $key => $item) {
        if ($item['id'] == $id) {
            $index = $key;
            break;
        }
    }

    if ($index === -1) {
        return response()->json(['message' => 'Item not found'], 404);
    }

    // Update data
    $currentQty = $carts['items'][$index]['quantity'];
    $newQty = $request->input('quantity', $currentQty);
    $carts['items'][$index]['quantity'] = (int) $newQty;

    saveCartData($carts); // Simpan perubahan ke file

    return response()->json([
        'message' => 'Item updated successfully',
        'data' => $carts['items'][$index]
    ]);
});

// 5. HAPUS ITEM (DELETE)
$router->delete('/carts/{id}', function ($id) {
    $carts = getCartData(); // Ambil data terbaru

    // Filter array: Buang item yang ID-nya sama
    $carts['items'] = array_values(array_filter($carts['items'], function ($item) use ($id) {
        return $item['id'] != $id;
    }));

    saveCartData($carts); // Simpan perubahan ke file

    return response()->json([
        'message' => 'Item Deleted Successfully',
        'remaining_items' => $carts['items']
    ]);
});

// 6. TAMBAH ITEM (POST)
// --- 6. TAMBAH ITEM KE CART (POST) ---
$router->post('/carts', function (Request $request) {
    $carts = getCartData(); 

    $productId = $request->input('product_id');
    $quantity = $request->input('quantity', 1);
    
    // PERUBAHAN DI SINI: Terima Nama & Harga dari Flutter
    // Jika tidak dikirim, baru pakai nilai default dummy
    $productName = $request->input('name', 'Product ' . $productId);
    $productPrice = $request->input('price', 100000);

    if (!$productId) {
        return response()->json(['message' => 'Product ID is required'], 400);
    }

    $existingItemIndex = -1;
    foreach ($carts['items'] as $index => $item) {
        if ($item['id'] == $productId) {
            $existingItemIndex = $index;
            break;
        }
    }

    if ($existingItemIndex !== -1) {
        $carts['items'][$existingItemIndex]['quantity'] += (int)$quantity;
    } else {
        // Simpan data sesuai yang dikirim Flutter
        $newItem = [
            'id' => (int)$productId, 
            'name' => $productName, // Pakai nama asli
            'quantity' => (int)$quantity,
            'price' => (int)$productPrice // Pakai harga asli
        ];
        $carts['items'][] = $newItem;
    }

    saveCartData($carts); 

    return response()->json(['message' => 'Cart updated', 'data' => $carts]);
});

?>