@extends('layouts.app')

@section('title', 'Detail Pengaduan Fasilitas')
@section('page_title', 'Detail Pengaduan')

@section('content')
    @php
        $location = $feedback->mapLocation;
        $categoryLabels = $categories->keyBy('code');
        $categoryActions = $categories->whereIn('code', $feedback->categories ?? [])->pluck('action_type', 'code');
        $defaultDeactivate = collect($feedback->categories ?? [])->contains(fn ($code) => ($categoryActions[$code] ?? 'review') === 'deactivate');
        $defaultUsePhoto = $feedback->photo_url && collect($feedback->categories ?? [])->contains(fn ($code) => ($categoryActions[$code] ?? 'review') === 'update_photo');
    @endphp

    <div class="flex flex-col gap-6 pb-10">
        <div class="flex flex-wrap items-center justify-between gap-3">
            <div>
                <a href="{{ route('admin.facility-feedbacks.index') }}" class="text-xs font-black text-primary hover:underline">
                    <i class="fa-solid fa-arrow-left mr-1"></i> Kembali ke daftar pengaduan
                </a>
                <h1 class="text-2xl lg:text-3xl font-black text-text-primary mt-2 mb-1">Pengaduan #{{ $feedback->id }}</h1>
                <p class="text-sm text-text-muted m-0">Dikirim {{ $feedback->created_at?->format('d M Y H:i') }} oleh {{ $feedback->user?->full_name ?? 'Anonim' }}</p>
            </div>
            @php
                $badge = match ($feedback->status) {
                    'approved' => 'bg-emerald-100 border-emerald-400 text-emerald-800',
                    'rejected' => 'bg-rose-100 border-rose-400 text-rose-700',
                    default => 'bg-amber-100 border-amber-400 text-amber-800',
                };
            @endphp
            <span class="px-4 py-2 rounded-full border-2 text-sm font-black {{ $badge }}">{{ strtoupper($feedback->status) }}</span>
        </div>

        @if (session('success'))
            <div class="p-4 rounded-2xl border-2 border-emerald-400 bg-emerald-50 text-emerald-800 font-bold text-sm">{{ session('success') }}</div>
        @endif
        @if (session('error'))
            <div class="p-4 rounded-2xl border-2 border-rose-400 bg-rose-50 text-rose-700 font-bold text-sm">{{ session('error') }}</div>
        @endif
        @if ($errors->any())
            <div class="p-4 rounded-2xl border-2 border-rose-400 bg-rose-50 text-rose-700 font-bold text-sm">{{ $errors->first() }}</div>
        @endif

        <div class="grid grid-cols-1 lg:grid-cols-3 gap-6">
            <div class="lg:col-span-2 flex flex-col gap-6">
                <div class="admin-card m-0">
                    <h2 class="text-lg font-black text-text-primary mb-4">Informasi Fasilitas</h2>
                    @if ($location)
                        <div class="grid grid-cols-1 sm:grid-cols-2 gap-3 text-sm">
                            <div><span class="text-xs font-bold text-text-muted block">Nama Fasilitas</span><span class="font-black">{{ $location->place_name }}</span></div>
                            <div><span class="text-xs font-bold text-text-muted block">Status Saat Ini</span>
                                <span class="font-black {{ $location->status === 'inactive' ? 'text-rose-700' : 'text-emerald-700' }}">
                                    {{ $location->status === 'inactive' ? 'TIDAK AKTIF' : 'AKTIF' }}
                                </span>
                            </div>
                            <div><span class="text-xs font-bold text-text-muted block">Alamat</span><span class="font-bold">{{ $location->address }}</span></div>
                            <div><span class="text-xs font-bold text-text-muted block">Tipe Fasilitas</span><span class="font-bold">{{ $location->facility_type }}</span></div>
                            <div><span class="text-xs font-bold text-text-muted block">Koordinat</span><span class="font-mono text-xs">{{ $location->latitude }}, {{ $location->longitude }}</span></div>
                            <div><span class="text-xs font-bold text-text-muted block">Terakhir Dipublikasikan</span><span class="font-bold">{{ $location->publish_date?->format('d M Y') }}</span></div>
                        </div>
                        @if ($location->status === 'inactive')
                            <div class="mt-4 p-3 rounded-xl border-2 border-rose-300 bg-rose-50 text-xs font-bold text-rose-700">
                                Alasan nonaktif: {{ $location->inactive_reason ?? '-' }}
                            </div>
                        @endif
                    @else
                        <p class="text-sm font-bold text-text-muted">Fasilitas sudah dihapus.</p>
                    @endif
                </div>

                <div class="admin-card m-0">
                    <h2 class="text-lg font-black text-text-primary mb-4">Isi Pengaduan</h2>
                    <div class="space-y-4">
                        <div>
                            <p class="text-xs font-black uppercase tracking-wider text-text-muted mb-2">Kategori</p>
                            <div class="flex flex-wrap gap-2">
                                @foreach (($feedback->categories ?? []) as $code)
                                    <span class="px-3 py-1.5 rounded-full text-xs font-black border-2 bg-amber-100 border-amber-400 text-amber-800">
                                        {{ $categoryLabels[$code]->label ?? $code }}
                                    </span>
                                @endforeach
                            </div>
                        </div>
                        <div>
                            <p class="text-xs font-black uppercase tracking-wider text-text-muted mb-1">Catatan Pelapor</p>
                            <p class="text-sm font-medium whitespace-pre-line">{{ $feedback->note ?: '-' }}</p>
                        </div>
                        @if ($feedback->photo_url)
                            <div>
                                <p class="text-xs font-black uppercase tracking-wider text-text-muted mb-2">Foto Bukti</p>
                                <img src="{{ $feedback->photo_url }}" alt="Foto bukti pengaduan" class="max-h-72 rounded-2xl border-2 border-border-solid object-cover">
                            </div>
                        @endif
                        @if ($feedback->evaluation_note)
                            <div class="p-3 rounded-xl border-2 border-border-solid bg-slate-50">
                                <p class="text-xs font-black uppercase tracking-wider text-text-muted mb-1">Catatan Admin</p>
                                <p class="text-sm font-bold">{{ $feedback->evaluation_note }}</p>
                            </div>
                        @endif
                        @if ($location && $location->histories->isNotEmpty())
                            <div>
                                <p class="text-xs font-black uppercase tracking-wider text-text-muted mb-2">Riwayat Perubahan Fasilitas</p>
                                <div class="space-y-2">
                                    @foreach ($location->histories as $history)
                                        <div class="p-3 rounded-xl border border-border-solid text-xs font-bold">
                                            <span class="text-primary">{{ strtoupper($history->action) }}</span>
                                            · {{ $history->created_at?->format('d M Y H:i') }}
                                            · oleh {{ $history->actor?->full_name ?? 'Sistem' }}
                                            @if ($history->note)
                                                <p class="mt-1 font-medium text-text-muted">{{ $history->note }}</p>
                                            @endif
                                        </div>
                                    @endforeach
                                </div>
                            </div>
                        @endif
                    </div>
                </div>
            </div>

            <div class="lg:col-span-1">
                @if ($feedback->status === 'pending')
                    <div class="admin-card m-0 flex flex-col gap-5">
                        <div>
                            <h2 class="text-lg font-black text-text-primary mb-1">Keputusan Admin</h2>
                            <p class="text-xs font-bold text-text-muted m-0">Setujui untuk menindaklanjuti atau tolak dengan catatan.</p>
                        </div>

                        <form method="POST" action="{{ route('admin.facility-feedbacks.approve', $feedback->id) }}" class="flex flex-col gap-3">
                            @csrf
                            <div class="p-3 rounded-xl border-2 border-border-solid bg-slate-50 font-black text-xs text-primary">Setujui & Tindak Lanjuti</div>
                            <label class="flex items-center gap-2 text-xs font-bold">
                                <input type="hidden" name="deactivate" value="0">
                                <input type="checkbox" name="deactivate" value="1" class="w-4 h-4" @checked($defaultDeactivate)>
                                Tandai fasilitas Tidak Aktif (hilang dari publik & agregat)
                            </label>
                            @if ($feedback->photo_url)
                                <label class="flex items-center gap-2 text-xs font-bold">
                                    <input type="hidden" name="use_feedback_photo" value="0">
                                    <input type="checkbox" name="use_feedback_photo" value="1" class="w-4 h-4" @checked($defaultUsePhoto)>
                                    Gunakan foto pengaduan sebagai foto fasilitas
                                </label>
                            @endif
                            <div>
                                <label class="block text-[10px] font-black uppercase tracking-wider text-text-muted mb-1">Alasan Nonaktif (opsional)</label>
                                <input type="text" name="inactive_reason" value="{{ old('inactive_reason') }}" maxlength="500" class="w-full px-3 py-2 rounded-xl border-2 border-border-solid bg-white text-xs font-bold" placeholder="Contoh: fasilitas sudah dibongkar">
                            </div>
                            <div>
                                <label class="block text-[10px] font-black uppercase tracking-wider text-text-muted mb-1">Nama Fasilitas (opsional, koreksi)</label>
                                <input type="text" name="place_name" value="{{ old('place_name', $location?->place_name) }}" maxlength="255" class="w-full px-3 py-2 rounded-xl border-2 border-border-solid bg-white text-xs font-bold">
                            </div>
                            <div>
                                <label class="block text-[10px] font-black uppercase tracking-wider text-text-muted mb-1">Alamat (opsional, koreksi)</label>
                                <input type="text" name="address" value="{{ old('address', $location?->address) }}" maxlength="500" class="w-full px-3 py-2 rounded-xl border-2 border-border-solid bg-white text-xs font-bold">
                            </div>
                            <div>
                                <label class="block text-[10px] font-black uppercase tracking-wider text-text-muted mb-1">Tipe Fasilitas (opsional, koreksi)</label>
                                <input type="text" name="facility_type" value="{{ old('facility_type', $location?->facility_type) }}" maxlength="100" class="w-full px-3 py-2 rounded-xl border-2 border-border-solid bg-white text-xs font-bold">
                            </div>
                            <div>
                                <label class="block text-[10px] font-black uppercase tracking-wider text-text-muted mb-1">Catatan Persetujuan (opsional)</label>
                                <textarea name="evaluation_note" rows="2" maxlength="1000" class="w-full px-3 py-2 rounded-xl border-2 border-border-solid bg-white text-xs font-medium">{{ old('evaluation_note') }}</textarea>
                            </div>
                            <button type="submit" class="px-5 py-2.5 rounded-full bg-primary text-white font-black text-xs border-2 border-border-solid shadow-[2px_2px_0px_0px_var(--color-secondary)] hover:translate-x-0.5 hover:translate-y-0.5 transition-all">
                                <i class="fa-solid fa-circle-check mr-1"></i> Setujui Pengaduan
                            </button>
                        </form>

                        <div class="border-t-2 border-border-solid pt-4">
                            <form method="POST" action="{{ route('admin.facility-feedbacks.reject', $feedback->id) }}" class="flex flex-col gap-3">
                                @csrf
                                <div class="font-black text-xs text-rose-700">Tolak Pengaduan</div>
                                <textarea name="evaluation_note" rows="2" maxlength="1000" required class="w-full px-3 py-2 rounded-xl border-2 border-border-solid bg-white text-xs font-medium" placeholder="Catatan penolakan wajib diisi..."></textarea>
                                <button type="submit" class="px-5 py-2.5 rounded-full bg-rose-600 text-white font-black text-xs border-2 border-border-solid shadow-[2px_2px_0px_0px_rgba(0,0,0,0.15)] hover:translate-x-0.5 hover:translate-y-0.5 transition-all">
                                    <i class="fa-solid fa-circle-xmark mr-1"></i> Tolak Pengaduan
                                </button>
                            </form>
                        </div>
                    </div>
                @else
                    <div class="admin-card m-0 text-center">
                        <img src="{{ asset($feedback->status === 'approved' ? 'maskot-genit.svg' : 'maskot-nangis.svg') }}" alt="Maskot" class="w-24 h-24 mx-auto mb-3">
                        <p class="text-sm font-black text-text-primary">Pengaduan sudah diputuskan.</p>
                        <p class="text-xs font-bold text-text-muted mt-1">Status: {{ strtoupper($feedback->status) }}</p>
                    </div>
                @endif
            </div>
        </div>
    </div>
@endsection
