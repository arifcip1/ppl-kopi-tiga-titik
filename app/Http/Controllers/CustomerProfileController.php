<?php

namespace App\Http\Controllers;

use App\Models\Setting;
use App\Services\Shipping\OsmRouteShippingCostResolver;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Storage;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

/**
 * Pengelolaan profil, foto profil, dan alamat pengiriman utama pelanggan (TC-04 & TC-CHK-01).
 *
 * Menyimpan preferensi alamat default & foto profil pada tabel `settings`
 * (`customer_address_{user_id}` dan `user_avatar_{user_id}`) agar tetap mematuhi
 * Kontrak 10 tabel domain tanpa mengubah schema database.
 */
class CustomerProfileController extends Controller
{
    public const DEFAULT_LAT = -7.472100;
    public const DEFAULT_LNG = 112.434000;

    /**
     * Menampilkan halaman profil pelanggan beserta alamat pengiriman utama.
     * Endpoint: GET /profil-pelanggan
     */
    public function show(): View
    {
        $user = Auth::user();
        $savedAddress = $this->resolveSavedAddress($user);
        $hasSavedAddress = $savedAddress !== null;

        $completedOrders = $user->orders()
            ->where('status', 'selesai')
            ->with('orderItems')
            ->get();

        $totalOrdersCount = $user->orders()->count();
        $totalBottlesCount = $completedOrders->sum(fn ($order) => $order->orderItems->sum('jumlah'));

        // Hitung varian favorit nyata dari pesanan selesai (kosong jika akun baru / belum ada pesanan)
        $favoriteVariant = null;
        if ($completedOrders->isNotEmpty()) {
            $variantTotals = [];
            foreach ($completedOrders as $order) {
                foreach ($order->orderItems as $item) {
                    $label = $item->nama_produk . ($item->rasa ? " ({$item->rasa})" : '');
                    $variantTotals[$label] = ($variantTotals[$label] ?? 0) + (int) $item->jumlah;
                }
            }
            if (! empty($variantTotals)) {
                arsort($variantTotals);
                $favoriteVariant = array_key_first($variantTotals);
            }
        }

        return view('Profil Pelanggan Page', compact(
            'savedAddress',
            'hasSavedAddress',
            'totalOrdersCount',
            'totalBottlesCount',
            'favoriteVariant'
        ));
    }

    /**
     * Memperbarui data profil pelanggan (nama, email, no. HP/WA, password opsional, foto profil opsional).
     * Endpoint: PUT /profil-pelanggan
     */
    public function updateProfile(Request $request): RedirectResponse
    {
        /** @var \App\Models\User $user */
        $user = Auth::user();

        $validated = $request->validate([
            'name'        => ['required', 'string', 'max:255'],
            'email'       => ['required', 'string', 'email', 'max:255', Rule::unique('users', 'email')->ignore($user->id)],
            'telepon'     => ['nullable', 'string', 'max:20'],
            'password'    => ['nullable', 'string', 'min:8', 'confirmed'],
            'foto_profil' => ['nullable', 'image', 'mimes:jpeg,png,jpg,webp', 'max:2048'],
        ], [
            'name.required'      => 'Nama lengkap wajib diisi.',
            'email.required'     => 'Alamat email wajib diisi.',
            'email.email'        => 'Format alamat email tidak valid.',
            'email.unique'       => 'Alamat email tersebut sudah digunakan oleh akun lain.',
            'password.min'       => 'Kata sandi baru minimal 8 karakter.',
            'password.confirmed' => 'Konfirmasi kata sandi baru tidak cocok.',
            'foto_profil.image'  => 'File foto profil harus berupa gambar.',
            'foto_profil.mimes'  => 'Format foto profil harus JPG, JPEG, PNG, atau WEBP.',
            'foto_profil.max'    => 'Ukuran foto profil maksimal 2 MB.',
        ]);

        $normalizedPhone = null;
        if (! empty($validated['telepon'])) {
            $digits = preg_replace('/[^0-9]/', '', (string) $validated['telepon']);
            if ($digits !== '') {
                $normalizedPhone = str_starts_with($digits, '62') ? '0' . substr($digits, 2) : $digits;
            }
        }

        $user->name = trim($validated['name']);
        $user->email = trim($validated['email']);
        $user->telepon = $normalizedPhone;

        if (! empty($validated['password'])) {
            $user->password = Hash::make($validated['password']);
        }

        $user->save();

        // Hapus foto jika diminta, atau ganti dengan foto baru
        if ($request->boolean('hapus_foto')) {
            $this->removeUserAvatar($user->id);
        } elseif ($request->hasFile('foto_profil')) {
            $this->removeUserAvatar($user->id);
            $path = $request->file('foto_profil')->store('avatars', 'public');
            Setting::updateOrCreate(
                ['key' => 'user_avatar_' . $user->id],
                [
                    'value'       => $path,
                    'description' => 'Foto profil pengguna #' . $user->id,
                ]
            );
        }

        return redirect()
            ->route('profile')
            ->with('success', 'Profil akun berhasil diperbarui!');
    }

    /**
     * Menghapus foto profil pelanggan agar kembali ke tampilan huruf inisial depan.
     * Endpoint: DELETE /profil-pelanggan/foto
     */
    public function deleteAvatar(): RedirectResponse
    {
        $this->removeUserAvatar((int) Auth::id());

        return redirect()
            ->route('profile')
            ->with('success', 'Foto profil berhasil dihapus.');
    }

    /**
     * Memperbarui alamat pengiriman utama dan koordinat peta pelanggan.
     * Endpoint: PUT /profil-pelanggan/alamat
     */
    public function updateAddress(Request $request, OsmRouteShippingCostResolver $resolver): RedirectResponse
    {
        $validated = $request->validate([
            'label'   => ['nullable', 'string', 'max:50'],
            'alamat'  => ['required', 'string', 'max:500'],
            'patokan' => ['nullable', 'string', 'max:255'],
            'lat'     => ['required', 'numeric', 'between:-90,90'],
            'lng'     => ['required', 'numeric', 'between:-180,180'],
        ], [
            'alamat.required' => 'Alamat lengkap pengiriman wajib diisi.',
            'lat.required'    => 'Titik koordinat lokasi di peta wajib ditentukan.',
            'lng.required'    => 'Titik koordinat lokasi di peta wajib ditentukan.',
        ]);

        $lat = (float) $validated['lat'];
        $lng = (float) $validated['lng'];

        // Validasi Geofence Wilayah Layanan: Kota Mojokerto (BR-8, FR-7.5)
        if (! $resolver->isInsideMojokertoCity($lat, $lng)) {
            return back()
                ->withInput()
                ->withErrors([
                    'lat' => 'Titik alamat pengiriman berada di luar wilayah layanan Kota Mojokerto. Silakan pilih lokasi di dalam Kota Mojokerto.',
                ])
                ->with('error', 'Titik alamat pengiriman berada di luar wilayah Kota Mojokerto!');
        }

        $user = Auth::user();

        $payload = [
            'label'   => trim((string) ($validated['label'] ?? '')) ?: 'Rumah / Kost',
            'alamat'  => trim((string) $validated['alamat']),
            'patokan' => trim((string) ($validated['patokan'] ?? '')),
            'lat'     => round($lat, 6),
            'lng'     => round($lng, 6),
        ];

        Setting::updateOrCreate(
            ['key' => 'customer_address_' . $user->id],
            [
                'value'       => json_encode($payload, JSON_UNESCAPED_UNICODE),
                'description' => 'Alamat pengiriman utama pelanggan #' . $user->id,
            ]
        );

        return redirect()
            ->route('profile')
            ->with('success', 'Alamat pengiriman utama berhasil diperbarui dan otomatis digunakan saat checkout!');
    }

    /**
     * Mengambil alamat tersimpan pelanggan dari settings atau pesanan terakhir.
     * Mengembalikan null untuk akun baru yang belum pernah mengatur alamat atau memesan.
     *
     * @return array{label: string, alamat: string, patokan: string, lat: float, lng: float}|null
     */
    private function resolveSavedAddress($user): ?array
    {
        $raw = Setting::where('key', 'customer_address_' . $user->id)->value('value');
        $decoded = is_string($raw) ? json_decode($raw, true) : null;

        if (is_array($decoded) && ! empty($decoded['alamat']) && isset($decoded['lat'], $decoded['lng'])) {
            return [
                'label'   => (string) ($decoded['label'] ?? 'Rumah / Kost'),
                'alamat'  => (string) $decoded['alamat'],
                'patokan' => (string) ($decoded['patokan'] ?? ''),
                'lat'     => (float) $decoded['lat'],
                'lng'     => (float) $decoded['lng'],
            ];
        }

        $latestOrder = $user->orders()
            ->where('metode_pemenuhan', 'pengiriman')
            ->whereNotNull('alamat')
            ->whereNotNull('lat')
            ->whereNotNull('lng')
            ->latest()
            ->first();

        if ($latestOrder) {
            return [
                'label'   => 'Alamat Terakhir',
                'alamat'  => (string) $latestOrder->alamat,
                'patokan' => '',
                'lat'     => (float) $latestOrder->lat,
                'lng'     => (float) $latestOrder->lng,
            ];
        }

        return null;
    }

    private function removeUserAvatar(int $userId): void
    {
        $key = 'user_avatar_' . $userId;
        $existingPath = Setting::where('key', $key)->value('value');
        if (is_string($existingPath) && $existingPath !== '' && Storage::disk('public')->exists($existingPath)) {
            Storage::disk('public')->delete($existingPath);
        }
        Setting::where('key', $key)->delete();
    }
}
