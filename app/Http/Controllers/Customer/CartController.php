<?php

namespace App\Http\Controllers\Customer;

use App\Http\Controllers\Controller;
use App\Models\Barang as Item;
use App\Services\AvailabilityService;
use App\Services\CartStorageService;
use Carbon\Carbon;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class CartController extends Controller
{
    public function __construct(
        protected AvailabilityService $availabilityService,
        protected CartStorageService $cartStorage
    ) {}

    /**
     * Menampilkan halaman Keranjang Pesanan beserta status stok per tanggal (UC-08).
     */
    public function index(): View
    {
        $cart = $this->cartStorage->getCart();
        $period = $this->cartStorage->getPeriod();

        $startDate = $period['start_date'];
        $endDate = $period['end_date'];

        $start = Carbon::parse($startDate)->startOfDay();
        $end = Carbon::parse($endDate)->startOfDay();
        $totalDays = max(1, (int) $start->diffInDays($end) + 1);

        $cartItems = [];
        $totalUnit = 0;
        $totalPrice = 0;
        $insufficientItems = [];

        if (!empty($cart)) {
            $items = Item::with('kategori')
                ->whereIn('id', array_keys($cart))
                ->get()
                ->keyBy('id');

            foreach ($cart as $itemId => $qty) {
                $item = $items->get($itemId);
                if (!$item) {
                    continue;
                }

                $qty = max(1, (int) $qty);
                $check = $this->availabilityService->checkAvailability($item, $startDate, $endDate, $qty);
                $isEnough = $check['available_stock'] >= $qty && $check['available_stock'] > 0;
                $subtotal = (float) ($item->harga_per_hari * $qty * $totalDays);

                if (!$isEnough) {
                    $insufficientItems[] = [
                        'item'            => $item,
                        'requested_qty'   => $qty,
                        'available_stock' => $check['available_stock'],
                        'status'          => $check['status'],
                    ];
                }

                $cartItems[] = [
                    'item'            => $item,
                    'quantity'        => $qty,
                    'available_stock' => $check['available_stock'],
                    'is_enough'       => $isEnough,
                    'subtotal'        => $subtotal,
                ];

                $totalUnit += $qty;
                $totalPrice += $subtotal;
            }
        }

        return view('customer.cart.index', compact(
            'cartItems',
            'startDate',
            'endDate',
            'totalDays',
            'totalUnit',
            'totalPrice',
            'insufficientItems'
        ));
    }

    /**
     * Menambahkan barang dari halaman Detail Produk ke keranjang.
     */
    public function add(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'item_id'    => ['required', 'exists:barangs,id'],
            'quantity'   => ['required', 'integer', 'min:1'],
            'start_date' => ['required', 'date', 'after_or_equal:today'],
            'end_date'   => ['required', 'date', 'after_or_equal:start_date'],
        ]);

        $cart = $this->cartStorage->getCart();
        $itemId = (int) $validated['item_id'];

        $cart[$itemId] = ($cart[$itemId] ?? 0) + (int) $validated['quantity'];

        $this->cartStorage->save($cart, [
            'start_date' => $validated['start_date'],
            'end_date'   => $validated['end_date'],
        ]);

        return redirect()
            ->route('cart.index')
            ->with('success', 'Barang berhasil ditambahkan ke keranjang pesanan.');
    }

    /**
     * Mengubah tanggal mulai & tanggal selesai untuk seluruh barang di keranjang.
     */
    public function updatePeriod(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'start_date' => ['required', 'date', 'after_or_equal:today'],
            'end_date'   => ['required', 'date', 'after_or_equal:start_date'],
        ]);

        $this->cartStorage->updatePeriod($validated['start_date'], $validated['end_date']);

        return redirect()->route('cart.index');
    }

    /**
     * Mengubah jumlah unit item di dalam keranjang (+/-).
     */
    public function update(Request $request, Item $item): RedirectResponse
    {
        $validated = $request->validate([
            'quantity' => ['required', 'integer', 'min:1'],
        ]);

        $cart = $this->cartStorage->getCart();
        if (isset($cart[$item->id])) {
            $cart[$item->id] = (int) $validated['quantity'];
            $this->cartStorage->save($cart);
        }

        return redirect()->route('cart.index');
    }

    /**
     * Menghapus satu item dari keranjang.
     */
    public function remove(Item $item): RedirectResponse
    {
        $cart = $this->cartStorage->getCart();
        unset($cart[$item->id]);
        $this->cartStorage->save($cart);

        return redirect()
            ->route('cart.index')
            ->with('success', 'Barang dikeluarkan dari keranjang.');
    }
}