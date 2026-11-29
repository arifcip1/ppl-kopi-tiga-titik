@extends('layouts.owner')

@section('title', 'Profil Owner')
@section('active_menu', 'profil')
@section('page_title', 'Profil Pengelola')
@section('role_badge', 'OWNER')
@section('page_subtitle', 'Kelola informasi profil akun dan data operasional lapak')

@section('content')

    @php
        $ownerUser = $owner ?? auth()->user();
        $ownerName = $ownerUser?->name ?? 'Owner';
        $ownerEmail = $ownerUser?->email ?? 'owner@kopitigatitik.com';
        $ownerInitial = strtoupper(substr($ownerName, 0, 1));
        $isLapakOpen = ($operational['is_open'] ?? true);
        $jamBukaText = $operational['jam_buka'] ?? '15:00';
        $jamTutupText = $operational['jam_tutup'] ?? '23:00';
        $isOutsideHours = ($operational['is_outside_hours'] ?? false);
        $savedLocations = $locations ?? collect();
    @endphp

    <x-flash-message class="mb-2" />

    <div class="grid grid-cols-1 lg:grid-cols-5 gap-4 md:gap-6 items-start">

        <!-- Kolom Kiri: Kartu Profil & Info Operasional Lapak -->
        <div class="lg:col-span-2 flex flex-col gap-4">

            <!-- Profil Singkat Card -->
            <div class="relative p-6 bg-white rounded-2xl border border-slate-200/90 shadow-xs overflow-hidden flex flex-col items-center">
                @if(!empty($authAvatarUrl))
                    <img src="{{ $authAvatarUrl }}" alt="Foto Profil {{ $ownerName }}" class="w-20 h-20 rounded-full object-cover ring-4 ring-blue-50 shadow-md mb-3 border border-blue-200" />
                @else
                    <div class="w-20 h-20 bg-blue-900 rounded-full flex items-center justify-center text-white text-3xl font-extrabold ring-4 ring-blue-50 shadow-md mb-3">
                        {{ $ownerInitial }}
                    </div>
                @endif
                <h2 class="text-base md:text-lg font-bold text-slate-900 font-['Plus_Jakarta_Sans']">{{ $ownerName }}</h2>

                <div class="mt-2 px-3 py-1 bg-slate-50 rounded-full border border-slate-200 flex items-center gap-2">
                    <span class="material-symbols-outlined text-slate-400 text-sm">mail</span>
                    <span id="ownerEmail" class="text-xs font-medium text-slate-700">{{ $ownerEmail }}</span>
                    <button type="button" id="copyEmail" aria-label="Salin email" class="p-0.5 rounded text-slate-400 hover:text-blue-900 transition-colors cursor-pointer" title="Salin Email">
                        <span class="material-symbols-outlined text-sm">content_copy</span>
                    </button>
                </div>

                <div class="mt-1.5 text-xs text-slate-500 font-mono flex items-center gap-1">
                    <span class="material-symbols-outlined text-slate-400 text-sm">call</span>
                    <span>{{ $ownerUser?->telepon ?: 'Nomor HP belum diisi' }}</span>
                </div>

                <div class="w-full my-4 border-t border-slate-100"></div>

                <div class="flex items-center gap-1.5 text-xs font-semibold text-emerald-700 bg-emerald-50 px-3 py-1 rounded-full border border-emerald-200">
                    <span class="material-symbols-outlined text-emerald-600 text-base">verified</span>
                    <span>Pemilik Usaha Kopi Tiga Titik</span>
                </div>
            </div>

            <!-- Pusat Operasional Lapak & Produksi Card -->
            <div class="p-5 bg-white rounded-2xl border border-slate-200/90 shadow-xs flex flex-col gap-3.5">
                <div class="pb-2 border-b border-slate-100 flex items-center justify-between gap-2.5">
                    <div class="flex items-center gap-2.5">
                        <div class="w-8 h-8 bg-blue-50 text-blue-900 rounded-lg flex items-center justify-center shrink-0">
                            <span class="material-symbols-outlined text-lg">store</span>
                        </div>
                        <div>
                            <h3 class="text-xs md:text-sm font-bold text-slate-900 font-['Plus_Jakarta_Sans']">Pusat Operasional &amp; Produksi</h3>
                            <p class="text-[10px] text-slate-500">Status &amp; lokasi tersimpan Kota Mojokerto</p>
                        </div>
                    </div>
                    <a href="{{ route('owner.update-lokasi') }}" class="text-[11px] font-bold text-blue-900 hover:underline shrink-0">Atur Lapak</a>
                </div>

                @if($isLapakOpen)
                    <div class="px-3.5 py-2 bg-emerald-50 rounded-xl border border-emerald-200 flex items-center gap-2">
                        <span class="relative flex w-2 h-2">
                            <span class="absolute inline-flex w-full h-full rounded-full bg-emerald-400 opacity-75 animate-ping"></span>
                            <span class="relative inline-flex w-2 h-2 rounded-full bg-emerald-600"></span>
                        </span>
                        <span class="text-xs font-bold text-emerald-800">Lapak Buka ({{ $jamBukaText }} - {{ $jamTutupText }} WIB)</span>
                    </div>
                @else
                    <div class="px-3.5 py-2 bg-rose-50 rounded-xl border border-rose-200 flex items-center gap-2">
                        <span class="w-2 h-2 rounded-full bg-rose-600"></span>
                        <span class="text-xs font-bold text-rose-800">{{ $isOutsideHours ? 'Lapak Tutup (Di Luar Jam)' : 'Lapak Tutup' }} ({{ $jamBukaText }} - {{ $jamTutupText }} WIB)</span>
                    </div>
                @endif

                <div class="flex flex-col gap-2.5">
                    @forelse($savedLocations as $loc)
                        @php
                            $isCurrentActive = ($activeLocationId ?? 0) === (int) $loc->id || $loc->aktif;
                        @endphp
                        <div class="p-3 bg-slate-50 rounded-xl border {{ $isCurrentActive ? 'border-blue-200 bg-blue-50/40' : 'border-slate-200/80' }} flex items-start gap-2.5">
                            <div class="w-8 h-8 {{ $isCurrentActive ? 'bg-blue-100 text-blue-900' : 'bg-amber-100 text-amber-800' }} rounded-lg flex items-center justify-center shrink-0">
                                <span class="material-symbols-outlined text-base">{{ $isCurrentActive ? 'storefront' : 'location_on' }}</span>
                            </div>
                            <div class="flex flex-col min-w-0">
                                <div class="flex items-center gap-1.5 flex-wrap">
                                    <span class="text-xs font-bold text-slate-800 font-['Plus_Jakarta_Sans']">{{ $loc->nama_lokasi }}</span>
                                    @if($isCurrentActive)
                                        <span class="px-1.5 py-0.5 bg-blue-900 text-white text-[9px] font-bold rounded">AKTIF</span>
                                    @endif
                                </div>
                                <span class="text-[11px] text-slate-600 leading-snug">{{ $loc->alamat }}</span>
                            </div>
                        </div>
                    @empty
                        <div class="p-3 bg-slate-50 rounded-xl border border-slate-200/80 text-xs text-slate-500">
                            Belum ada lokasi lapak tersimpan. Atur lokasi melalui menu Pengaturan Lapak.
                        </div>
                    @endforelse
                </div>
            </div>

        </div>

        <!-- Kolom Kanan: Form Akun Owner -->
        <div class="lg:col-span-3 p-5 md:p-6 bg-white rounded-2xl border border-slate-200/90 shadow-xs flex flex-col gap-4">
            <div class="pb-3 border-b border-slate-100 flex items-center gap-2.5">
                <div class="w-9 h-9 bg-blue-50 text-blue-900 rounded-xl flex items-center justify-center shrink-0">
                    <span class="material-symbols-outlined text-lg">manage_accounts</span>
                </div>
                <div>
                    <h3 class="text-sm md:text-base font-bold text-slate-900 font-['Plus_Jakarta_Sans']">Informasi Akun Owner</h3>
                    <p class="text-[11px] text-slate-500">Perbarui data nama dan kredensial login pemilik usaha</p>
                </div>
            </div>

            <form action="{{ route('owner.profil.update') }}" method="POST" enctype="multipart/form-data" class="flex flex-col gap-4">
                @csrf
                @method('PUT')

                <!-- Foto Profil Opsional + Hapus Foto (Sama dengan Profil Pelanggan - TC-06) -->
                <div class="p-3.5 bg-slate-50 rounded-xl border border-slate-200/80 flex flex-col sm:flex-row sm:items-center justify-between gap-3">
                    <div class="flex items-center gap-3 min-w-0">
                        @if(!empty($authAvatarUrl))
                            <img id="owner-avatar-preview" src="{{ $authAvatarUrl }}" alt="Foto Profil Owner" class="w-12 h-12 rounded-full object-cover border border-blue-200 shrink-0" />
                        @else
                            <div id="owner-avatar-initial" class="w-12 h-12 rounded-full bg-blue-900 text-white text-lg font-extrabold flex items-center justify-center shrink-0">
                                {{ $ownerInitial }}
                            </div>
                            <img id="owner-avatar-preview" src="" alt="Preview" class="hidden w-12 h-12 rounded-full object-cover border border-blue-200 shrink-0" />
                        @endif
                        <div class="min-w-0">
                            <label for="owner_foto_profil" class="text-xs font-bold text-slate-800 block">Foto Profil <span class="text-slate-400 font-normal">(Opsional)</span></label>
                            <p class="text-[10px] text-slate-500">JPG/PNG/WEBP maks. 2 MB. Jika kosong, tampil huruf inisial depan.</p>
                        </div>
                    </div>
                    <div class="flex items-center gap-2 shrink-0 flex-wrap">
                        <label for="owner_foto_profil" class="px-3 py-1.5 bg-white hover:bg-blue-50 text-blue-900 border border-blue-200 rounded-xl text-[11px] font-bold cursor-pointer transition-colors inline-flex items-center gap-1">
                            <span class="material-symbols-outlined text-sm">photo_camera</span>
                            <span>Pilih Foto</span>
                        </label>
                        <input id="owner_foto_profil" name="foto_profil" type="file" accept="image/jpeg,image/png,image/webp" class="hidden" onchange="previewOwnerAvatar(this)" />
                        @if(!empty($authAvatarUrl))
                            <button type="button" onclick="document.getElementById('form-delete-owner-avatar').submit()" class="px-3 py-1.5 bg-rose-50 hover:bg-rose-100 text-rose-700 border border-rose-200 rounded-xl text-[11px] font-bold cursor-pointer transition-colors inline-flex items-center gap-1">
                                <span class="material-symbols-outlined text-sm">delete</span>
                                <span>Hapus Foto</span>
                            </button>
                        @endif
                    </div>
                </div>
                @error('foto_profil') <p class="text-[11px] text-rose-600 -mt-2">{{ $message }}</p> @enderror

                <div class="grid grid-cols-1 md:grid-cols-2 gap-3.5">
                    <!-- Nama Lengkap -->
                    <div class="flex flex-col gap-1.5">
                        <label for="name" class="text-xs font-bold text-slate-700">Nama Lengkap Owner</label>
                        <div class="relative">
                            <span class="material-symbols-outlined absolute left-3.5 top-1/2 -translate-y-1/2 text-slate-400 text-base">person</span>
                            <input id="name" name="name" type="text" value="{{ old('name', $ownerName) }}" required
                                   class="w-full py-2.5 pl-10 pr-3.5 bg-slate-50 border border-slate-200 rounded-xl text-xs text-slate-800 focus:outline-none focus:border-blue-900 focus:bg-white transition-colors" />
                        </div>
                        @error('name') <p class="text-[11px] text-rose-600">{{ $message }}</p> @enderror
                    </div>

                    <!-- Nomor HP / WhatsApp -->
                    <div class="flex flex-col gap-1.5">
                        <label for="telepon" class="text-xs font-bold text-slate-700">Nomor HP / WhatsApp</label>
                        <div class="relative">
                            <span class="material-symbols-outlined absolute left-3.5 top-1/2 -translate-y-1/2 text-slate-400 text-base">call</span>
                            <input id="telepon" name="telepon" type="text" value="{{ old('telepon', $ownerUser?->telepon) }}" placeholder="08xxxxxxxxxx"
                                   class="w-full py-2.5 pl-10 pr-3.5 bg-slate-50 border border-slate-200 rounded-xl text-xs text-slate-800 focus:outline-none focus:border-blue-900 focus:bg-white transition-colors" />
                        </div>
                        @error('telepon') <p class="text-[11px] text-rose-600">{{ $message }}</p> @enderror
                    </div>
                </div>

                <!-- Email (Editable, terisi otomatis data saat ini) -->
                <div class="flex flex-col gap-1.5">
                    <label for="email" class="text-xs font-bold text-slate-700">Alamat Email Utama</label>
                    <div class="relative">
                        <span class="material-symbols-outlined absolute left-3.5 top-1/2 -translate-y-1/2 text-slate-400 text-base">mail</span>
                        <input id="email" name="email" type="email" value="{{ old('email', $ownerEmail) }}" required
                               class="w-full py-2.5 pl-10 pr-3.5 bg-slate-50 border border-slate-200 rounded-xl text-xs text-slate-800 focus:outline-none focus:border-blue-900 focus:bg-white transition-colors" />
                    </div>
                    @error('email') <p class="text-[11px] text-rose-600">{{ $message }}</p> @enderror
                </div>

                <!-- Kata Sandi Baru -->
                <div class="grid grid-cols-1 md:grid-cols-2 gap-3.5">
                    <div class="flex flex-col gap-1.5">
                        <label for="password" class="text-xs font-bold text-slate-700">Kata Sandi Baru</label>
                        <div class="relative">
                            <span class="material-symbols-outlined absolute left-3.5 top-1/2 -translate-y-1/2 text-slate-400 text-base">lock</span>
                            <input id="password" name="password" type="password" minlength="8"
                                   placeholder="Kosongkan jika tidak diubah"
                                   class="w-full py-2.5 pl-10 pr-10 bg-slate-50 border border-slate-200 rounded-xl text-xs text-slate-800 placeholder:text-slate-400 focus:outline-none focus:border-blue-900 focus:bg-white transition-colors" />
                            <button type="button" data-toggle="password" aria-label="Tampilkan kata sandi"
                                    class="absolute right-3 top-1/2 -translate-y-1/2 text-slate-400 hover:text-blue-900 transition-colors cursor-pointer">
                                <span class="material-symbols-outlined text-base">visibility</span>
                            </button>
                        </div>
                        @error('password') <p class="text-[11px] text-rose-600">{{ $message }}</p> @enderror
                    </div>

                    <div class="flex flex-col gap-1.5">
                        <label for="password_confirmation" class="text-xs font-bold text-slate-700">Ulangi Kata Sandi Baru</label>
                        <div class="relative">
                            <span class="material-symbols-outlined absolute left-3.5 top-1/2 -translate-y-1/2 text-slate-400 text-base">lock_reset</span>
                            <input id="password_confirmation" name="password_confirmation" type="password"
                                   placeholder="Ulangi kata sandi baru"
                                   class="w-full py-2.5 pl-10 pr-10 bg-slate-50 border border-slate-200 rounded-xl text-xs text-slate-800 placeholder:text-slate-400 focus:outline-none focus:border-blue-900 focus:bg-white transition-colors" />
                            <button type="button" data-toggle="password_confirmation" aria-label="Tampilkan kata sandi"
                                    class="absolute right-3 top-1/2 -translate-y-1/2 text-slate-400 hover:text-blue-900 transition-colors cursor-pointer">
                                <span class="material-symbols-outlined text-base">visibility</span>
                            </button>
                        </div>
                    </div>
                </div>

                <!-- Info Box -->
                <div class="p-3 bg-blue-50/70 rounded-xl border border-blue-100 flex items-start gap-2.5">
                    <span class="material-symbols-outlined text-blue-900 text-base mt-0.5">info</span>
                    <p class="text-xs text-slate-600 leading-relaxed">
                        Pastikan kata sandi baru mengandung minimal 8 karakter dengan kombinasi huruf dan angka untuk keamanan data usaha Kopi Tiga Titik.
                    </p>
                </div>

                <!-- Tombol Submit & Aksi -->
                <div class="pt-3 border-t border-slate-100 flex items-center justify-end gap-3">
                    <button type="submit"
                            class="w-full md:w-auto px-6 py-2.5 bg-blue-900 hover:bg-blue-800 text-white rounded-xl text-xs font-bold flex items-center justify-center gap-2 shadow-xs hover:shadow-md transition-all cursor-pointer">
                        <span class="material-symbols-outlined text-base">save</span>
                        <span>Simpan Perubahan Data</span>
                    </button>
                </div>
            </form>

            <form id="form-delete-owner-avatar" action="{{ route('owner.profil.avatar.delete') }}" method="POST" class="hidden">
                @csrf
                @method('DELETE')
            </form>
        </div>

    </div>

@endsection

@push('scripts')
<script>
    function previewOwnerAvatar(input) {
        if (!input.files || !input.files[0]) return;
        const reader = new FileReader();
        reader.onload = function (e) {
            const img = document.getElementById('owner-avatar-preview');
            const init = document.getElementById('owner-avatar-initial');
            if (img) {
                img.src = e.target.result;
                img.classList.remove('hidden');
            }
            if (init) init.classList.add('hidden');
        };
        reader.readAsDataURL(input.files[0]);
    }

    // Toggle Password Visibility
    document.querySelectorAll('[data-toggle]').forEach((btn) => {
        btn.addEventListener('click', () => {
            const input = document.getElementById(btn.dataset.toggle);
            if (!input) return;
            const isHidden = input.type === 'password';
            input.type = isHidden ? 'text' : 'password';
            btn.querySelector('span').textContent = isHidden ? 'visibility_off' : 'visibility';
        });
    });

    // Copy Email
    const copyBtn = document.getElementById('copyEmail');
    if (copyBtn) {
        copyBtn.addEventListener('click', async () => {
            const email = document.getElementById('ownerEmail').textContent.trim();
            const icon = copyBtn.querySelector('span');
            try {
                await navigator.clipboard.writeText(email);
                icon.textContent = 'check';
                setTimeout(() => (icon.textContent = 'content_copy'), 1500);
            } catch (err) {
                console.error('Gagal menyalin email', err);
            }
        });
    }
</script>
@endpush
