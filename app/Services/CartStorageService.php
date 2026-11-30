<?php

namespace App\Services;

use Carbon\Carbon;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Storage;

class CartStorageService
{
    private const DISK = 'local';
    private const DIRECTORY = 'carts';

    /**
     * Mengambil daftar item keranjang [item_id => quantity] dari session atau file JSON user.
     *
     * @return array<int, int>
     */
    public function getCart(?int $userId = null): array
    {
        $userId = $userId ?? Auth::id();
        $sessionCart = session('cart');

        if (is_array($sessionCart) && !empty($sessionCart)) {
            return $this->normalizeCart($sessionCart);
        }

        if ($userId) {
            $stored = $this->readFromDisk($userId);
            if (!empty($stored['cart'])) {
                session([
                    'cart'        => $stored['cart'],
                    'cart_period' => $stored['period'],
                ]);

                return $stored['cart'];
            }
        }

        return is_array($sessionCart) ? $this->normalizeCart($sessionCart) : [];
    }

    /**
     * Mengambil periode sewa ['start_date' => Y-m-d, 'end_date' => Y-m-d].
     *
     * @return array{start_date: string, end_date: string}
     */
    public function getPeriod(?int $userId = null): array
    {
        $userId = $userId ?? Auth::id();
        $sessionPeriod = session('cart_period');

        if (is_array($sessionPeriod) && !empty($sessionPeriod['start_date']) && !empty($sessionPeriod['end_date'])) {
            return $this->sanitizePeriod($sessionPeriod);
        }

        if ($userId) {
            $stored = $this->readFromDisk($userId);
            if (!empty($stored['period'])) {
                session(['cart_period' => $stored['period']]);

                return $stored['period'];
            }
        }

        return $this->defaultPeriod();
    }

    /**
     * Menyimpan keranjang & periode sewa ke session sekaligus ke file JSON server (jika login).
     *
     * @param array<int|string, int|string> $cart
     * @param array{start_date?: string, end_date?: string}|null $period
     */
    public function save(array $cart, ?array $period = null, ?int $userId = null): void
    {
        $userId = $userId ?? Auth::id();
        $normalizedCart = $this->normalizeCart($cart);
        $resolvedPeriod = $period !== null
            ? $this->sanitizePeriod($period)
            : $this->getPeriod($userId);

        if (empty($normalizedCart)) {
            $this->clear($userId);
            return;
        }

        session([
            'cart'        => $normalizedCart,
            'cart_period' => $resolvedPeriod,
        ]);

        if ($userId) {
            $this->writeToDisk($userId, $normalizedCart, $resolvedPeriod);
        }
    }

    /**
     * Memperbarui periode sewa saja tanpa mengubah daftar item keranjang.
     */
    public function updatePeriod(string $startDate, string $endDate, ?int $userId = null): void
    {
        $userId = $userId ?? Auth::id();
        $period = $this->sanitizePeriod([
            'start_date' => $startDate,
            'end_date'   => $endDate,
        ]);

        session(['cart_period' => $period]);

        $cart = $this->getCart($userId);
        if ($userId && !empty($cart)) {
            $this->writeToDisk($userId, $cart, $period);
        }
    }

    /**
     * Mengosongkan keranjang di session maupun file JSON server.
     */
    public function clear(?int $userId = null): void
    {
        $userId = $userId ?? Auth::id();

        session()->forget(['cart', 'cart_period']);

        if ($userId) {
            $path = $this->filePath($userId);
            if (Storage::disk(self::DISK)->exists($path)) {
                Storage::disk(self::DISK)->delete($path);
            }
        }
    }

    /**
     * Memulihkan keranjang tersimpan saat user login kembali (serta menggabungkan item tamu jika ada).
     */
    public function syncOnLogin(int $userId): void
    {
        $guestCart = $this->normalizeCart((array) session('cart', []));
        $guestPeriod = session('cart_period');

        $stored = $this->readFromDisk($userId);
        $mergedCart = $stored['cart'];

        foreach ($guestCart as $itemId => $qty) {
            $mergedCart[$itemId] = ($mergedCart[$itemId] ?? 0) + $qty;
        }

        if (empty($mergedCart)) {
            return;
        }

        $period = (is_array($guestPeriod) && !empty($guestPeriod['start_date']) && !empty($guestPeriod['end_date']))
            ? $this->sanitizePeriod($guestPeriod)
            : ($stored['period'] ?? $this->defaultPeriod());

        session([
            'cart'        => $mergedCart,
            'cart_period' => $period,
        ]);

        $this->writeToDisk($userId, $mergedCart, $period);
    }

    /**
     * @return array{cart: array<int, int>, period: array{start_date: string, end_date: string}}
     */
    private function readFromDisk(int $userId): array
    {
        $path = $this->filePath($userId);

        if (!Storage::disk(self::DISK)->exists($path)) {
            return [
                'cart'   => [],
                'period' => $this->defaultPeriod(),
            ];
        }

        $raw = Storage::disk(self::DISK)->get($path);
        $decoded = json_decode((string) $raw, true);

        if (!is_array($decoded)) {
            return [
                'cart'   => [],
                'period' => $this->defaultPeriod(),
            ];
        }

        return [
            'cart'   => $this->normalizeCart((array) ($decoded['cart'] ?? [])),
            'period' => $this->sanitizePeriod((array) ($decoded['cart_period'] ?? [])),
        ];
    }

    /**
     * @param array<int, int> $cart
     * @param array{start_date: string, end_date: string} $period
     */
    private function writeToDisk(int $userId, array $cart, array $period): void
    {
        $payload = json_encode([
            'user_id'     => $userId,
            'cart'        => $cart,
            'cart_period' => $period,
            'updated_at'  => now()->toIso8601String(),
        ], JSON_PRETTY_PRINT);

        if ($payload !== false) {
            Storage::disk(self::DISK)->put($this->filePath($userId), $payload);
        }
    }

    private function filePath(int $userId): string
    {
        return self::DIRECTORY . "/user_{$userId}.json";
    }

    /**
     * @param array<int|string, int|string> $cart
     * @return array<int, int>
     */
    private function normalizeCart(array $cart): array
    {
        $normalized = [];

        foreach ($cart as $itemId => $qty) {
            $id = (int) $itemId;
            $quantity = (int) $qty;
            if ($id > 0 && $quantity > 0) {
                $normalized[$id] = $quantity;
            }
        }

        return $normalized;
    }

    /**
     * @param array<string, mixed> $period
     * @return array{start_date: string, end_date: string}
     */
    private function sanitizePeriod(array $period): array
    {
        if (empty($period['start_date']) || empty($period['end_date'])) {
            return $this->defaultPeriod();
        }

        try {
            $today = now()->startOfDay();
            $start = Carbon::parse((string) $period['start_date'])->startOfDay();
            $end = Carbon::parse((string) $period['end_date'])->startOfDay();
            $duration = max(0, (int) $start->diffInDays($end));

            if ($start->lt($today)) {
                $start = now()->addDay()->startOfDay();
                $end = $start->copy()->addDays($duration);
            } elseif ($end->lt($start)) {
                $end = $start->copy();
            }

            return [
                'start_date' => $start->toDateString(),
                'end_date'   => $end->toDateString(),
            ];
        } catch (\Throwable) {
            return $this->defaultPeriod();
        }
    }

    /**
     * @return array{start_date: string, end_date: string}
     */
    private function defaultPeriod(): array
    {
        $tomorrow = now()->addDay()->toDateString();

        return [
            'start_date' => $tomorrow,
            'end_date'   => $tomorrow,
        ];
    }
}
