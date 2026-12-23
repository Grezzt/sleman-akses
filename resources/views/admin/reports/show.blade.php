@extends('layouts.app')

@section('title', 'Verifikasi Laporan #' . $report->id . ' - Sleman Akses')
@section('page_title', 'Verifikasi Laporan')

@push('styles')
    <link href="https://unpkg.com/leaflet@1.9.4/dist/leaflet.css" rel="stylesheet" crossorigin="">
@endpush

@section('content')
    @php
        $photos = $report->photo_url ? array_filter(array_map('trim', explode(',', $report->photo_url))) : [];
        $mapLocation = $report->validation?->mapLocation;

        $getIconForCategory = function ($name) {
            $n = strtolower($name ?? '');
            if (str_contains($n, 'parkir')) {
                return 'fa-solid fa-square-parking';
            }
            if (str_contains($n, 'toilet') || str_contains($n, 'kamar mandi')) {
                return 'fa-solid fa-restroom';
            }
            if (str_contains($n, 'ramp') || str_contains($n, 'landai') || str_contains($n, 'kursi roda')) {
                return 'fa-solid fa-wheelchair';
            }
            if (str_contains($n, 'lift') || str_contains($n, 'elevator')) {
                return 'fa-solid fa-elevator';
            }
            return 'fa-solid fa-universal-access';
        };
    @endphp

    {{-- Main Workstation Container: Fits 1 Screen (No Scroll on Desktop) --}}
    <div class="flex flex-col gap-3.5 -mt-2">
        {{-- 1. Top Navigation & Report Metadata Bar (Sleman Akses Neobrutalism) --}}
        <div
            class="flex flex-col sm:flex-row sm:items-center justify-between gap-3 p-3.5 bg-surface border-2 border-border-solid rounded-2xl shadow-[4px_4px_0px_0px_var(--color-border-solid)]">
            <div class="flex items-center gap-3">
                <a href="{{ route('admin.reports.index') }}"
                    class="inline-flex items-center gap-2 px-4 py-2 bg-white text-text-primary font-black border-2 border-border-solid rounded-full shadow-[2px_2px_0px_0px_var(--color-border-solid)] hover:shadow-[1px_1px_0px_0px_var(--color-border-solid)] hover:translate-x-0.5 hover:translate-y-0.5 transition-all text-xs">
                    <i class="fa-solid fa-arrow-left"></i>
                    <span>Kembali</span>
                </a>
                <div class="h-6 w-[2px] bg-border-solid"></div>
                <div class="flex items-center gap-2.5">
                    <div
                        class="w-8 h-8 rounded-xl bg-secondary text-primary border-2 border-border-solid flex items-center justify-center shadow-[1px_1px_0px_0px_var(--color-border-solid)] flex-shrink-0">
                        <i class="fa-solid fa-file-shield text-xs"></i>
                    </div>
                    <span class="font-black text-base text-text-primary">Laporan #{{ $report->id }}</span>
                    <x-badge-status :status="$report->validation?->approval_status ?? 'pending'" />
                </div>
            </div>

            <div class="flex flex-wrap items-center gap-2 text-xs">
                {{-- Reporter Pill --}}
                <div
                    class="inline-flex items-center gap-2 px-3.5 py-1.5 bg-white text-text-onsurface font-bold border-2 border-border-solid rounded-full shadow-[2px_2px_0px_0px_var(--color-border-solid)] text-xs">
                    <i class="fa-solid fa-user-circle text-primary text-sm"></i>
                    <span>{{ $report->user?->full_name ?? 'Anonim' }}</span>
                    <span class="text-text-muted font-medium text-[11px]">({{ $report->user?->email ?? '-' }})</span>
                </div>

                {{-- Timestamp Pill --}}
                <div
                    class="inline-flex items-center gap-1.5 px-3 py-1.5 bg-white text-text-muted font-bold border-2 border-border-solid rounded-full shadow-[2px_2px_0px_0px_var(--color-border-solid)] text-xs">
                    <i class="fa-regular fa-clock text-primary"></i>
                    <span>{{ $report->timestamp?->format('d M Y, H:i') }}</span>
                </div>

                {{-- Coordinates Pill --}}
                <a href="https://www.google.com/maps?q={{ $report->latitude }},{{ $report->longitude }}" target="_blank"
                    class="inline-flex items-center gap-1.5 px-3 py-1.5 bg-emerald-50 hover:bg-emerald-100 text-primary font-black border-2 border-primary/30 rounded-full shadow-[2px_2px_0px_0px_var(--color-secondary)] hover:translate-x-0.5 hover:translate-y-0.5 transition-all text-xs"
                    title="Buka titik koordinat di Google Maps">
                    <i class="fa-solid fa-location-dot text-emerald-600"></i>
                    <span>{{ number_format((float) $report->latitude, 5) }},
                        {{ number_format((float) $report->longitude, 5) }}</span>
                </a>
            </div>
        </div>

        {{-- 2. Balanced 2-Column Workstation Layout --}}
        <div class="grid grid-cols-1 lg:grid-cols-12 gap-3.5 items-stretch">
            {{-- KOLOM KIRI: Bukti Visual & Peta Lokasi (Col Span 5) --}}
            <div class="lg:col-span-5 flex flex-col gap-3.5">
                <div class="admin-card p-4 m-0 flex flex-col gap-3 h-full">
                    {{-- Header Bukti Foto --}}
                    <div>
                        <div class="flex items-center justify-between pb-2 mb-2 border-b-2 border-border-solid">
                            <div class="flex items-center gap-2.5">
                                <div
                                    class="w-8 h-8 rounded-xl bg-secondary text-primary border-2 border-border-solid flex items-center justify-center shadow-[1px_1px_0px_0px_var(--color-border-solid)] flex-shrink-0">
                                    <i class="fa-solid fa-camera-retro text-xs"></i>
                                </div>
                                <div>
                                    <h5
                                        class="font-black text-xs uppercase tracking-wider text-text-primary leading-tight m-0">
                                        Foto Bukti Lapangan
                                    </h5>
                                    <p class="text-[10px] text-text-muted font-bold m-0">Dokumentasi kondisi fasilitas</p>
                                </div>
                            </div>
                            @if (count($photos) > 0)
                                <span
                                    class="text-[10px] font-black text-text-primary bg-secondary px-2.5 py-0.5 rounded-full border-2 border-border-solid shadow-[1px_1px_0px_0px_var(--color-border-solid)]">
                                    {{ count($photos) }} Foto
                                </span>
                            @endif
                        </div>

                        {{-- Photo Preview & Thumbnails --}}
                        @if (count($photos) > 0)
                            <div class="flex flex-col gap-2">
                                <div class="relative group h-[160px] w-full rounded-xl overflow-hidden border-2 border-border-solid bg-slate-100 cursor-pointer shadow-[2px_2px_0px_0px_var(--color-border-solid)]"
                                    onclick="openLightbox(document.getElementById('mainReportPhoto').src, 'Foto Bukti Laporan #{{ $report->id }}')">
                                    <img id="mainReportPhoto" src="{{ $photos[0] }}" alt="Foto Laporan"
                                        class="w-full h-full object-cover transition-transform duration-300 group-hover:scale-105">
                                    <div
                                        class="absolute inset-0 bg-slate-900/40 opacity-0 group-hover:opacity-100 transition-opacity flex items-center justify-center gap-2 text-white font-black text-xs backdrop-blur-[1px]">
                                        <i class="fa-solid fa-magnifying-glass-plus text-sm"></i>
                                        <span>Perbesar Foto</span>
                                    </div>
                                </div>

                                @if (count($photos) > 1)
                                    <div class="flex gap-2 overflow-x-auto pb-1">
                                        @foreach ($photos as $idx => $photoUrl)
                                            <img src="{{ $photoUrl }}" alt="Thumb {{ $idx + 1 }}"
                                                class="h-9 w-9 object-cover rounded-lg border-2 {{ $idx === 0 ? 'border-primary ring-2 ring-primary/30 shadow-[2px_2px_0px_0px_var(--color-primary)]' : 'border-border-solid shadow-[1px_1px_0px_0px_var(--color-border-solid)]' }} cursor-pointer hover:border-primary transition-all flex-shrink-0 photo-thumb"
                                                onclick="event.stopPropagation(); setMainPhoto('{{ $photoUrl }}', this);">
                                        @endforeach
                                    </div>
                                @endif
                            </div>
                        @else
                            <div
                                class="h-[135px] rounded-xl border-2 border-dashed border-border-solid flex flex-col items-center justify-center text-text-muted gap-1 bg-slate-50">
                                <i class="fa-regular fa-image text-2xl text-slate-300"></i>
                                <span class="text-xs font-bold">Tidak ada foto laporan terlampir.</span>
                            </div>
                        @endif
                    </div>

                    {{-- Header & Container Peta Lokasi (Mengisi Sisa Tinggi Card Sepenuhnya) --}}
                    <div class="flex-1 flex flex-col min-h-0 pt-0.5">
                        <div
                            class="flex items-center justify-between pb-2 mb-2 border-b-2 border-border-solid flex-shrink-0">
                            <div class="flex items-center gap-2.5">
                                <div
                                    class="w-8 h-8 rounded-xl bg-secondary text-primary border-2 border-border-solid flex items-center justify-center shadow-[1px_1px_0px_0px_var(--color-border-solid)] flex-shrink-0">
                                    <i class="fa-solid fa-map-location-dot text-xs"></i>
                                </div>
                                <div>
                                    <h5
                                        class="font-black text-xs uppercase tracking-wider text-text-primary leading-tight m-0">
                                        Peta Lokasi GPS
                                    </h5>
                                    <p class="text-[10px] text-text-muted font-bold m-0">Titik koordinat presisi pelapor</p>
                                </div>
                            </div>
                            <a href="https://www.google.com/maps/dir/?api=1&destination={{ $report->latitude }},{{ $report->longitude }}"
                                target="_blank"
                                class="inline-flex items-center gap-1.5 px-3 py-1 bg-white hover:bg-slate-50 text-primary font-black border-2 border-border-solid rounded-full shadow-[2px_2px_0px_0px_var(--color-border-solid)] hover:translate-x-0.5 hover:translate-y-0.5 transition-all text-[11px]">
                                <i class="fa-solid fa-diamond-turn-right text-[10px]"></i>
                                <span>Rute Maps</span>
                            </a>
                        </div>
                        <div id="report-map"
                            class="flex-1 w-full min-h-[220px] rounded-xl border-2 border-border-solid shadow-[2px_2px_0px_0px_var(--color-border-solid)] z-0">
                        </div>
                    </div>
                </div>
            </div>

            {{-- KOLOM KANAN: Checklist Difabel & Form Keputusan Admin (Col Span 7) --}}
            <div class="lg:col-span-7 flex flex-col gap-3.5">
                <div class="admin-card p-4 m-0 flex flex-col justify-between gap-3 h-full">
                    {{-- 1. Checklist Aksesibilitas Difabel (2x2 Neobrutalism Badges) --}}
                    <div>
                        <div class="flex items-center justify-between pb-2 mb-2 border-b-2 border-border-solid">
                            <div class="flex items-center gap-2.5">
                                <div
                                    class="w-8 h-8 rounded-xl bg-secondary text-primary border-2 border-border-solid flex items-center justify-center shadow-[1px_1px_0px_0px_var(--color-border-solid)] flex-shrink-0">
                                    <i class="fa-solid fa-wheelchair text-xs"></i>
                                </div>
                                <div>
                                    <h5
                                        class="font-black text-xs uppercase tracking-wider text-text-primary leading-tight m-0">
                                        Checklist Aksesibilitas Difabel
                                    </h5>
                                    <p class="text-[10px] text-text-muted font-bold m-0">Ketersediaan 4 fasilitas ramah
                                        difabel utama</p>
                                </div>
                            </div>
                            <span
                                class="text-[11px] font-black text-text-primary bg-emerald-100 px-3 py-0.5 rounded-full border-2 border-emerald-400 shadow-[1px_1px_0px_0px_var(--color-border-solid)]">
                                {{ $report->details->where('availability_status', true)->count() }} dari
                                {{ $report->details->count() }} Tersedia
                            </span>
                        </div>

                        <div class="grid grid-cols-2 gap-2">
                            @forelse($report->details as $detail)
                                @php
                                    $fname = $detail->category?->facility_name ?? '-';
                                    $iconClass = $getIconForCategory($fname);
                                    $isAvail = (bool) $detail->availability_status;
                                @endphp
                                <div
                                    class="flex items-center justify-between p-2 px-3 rounded-xl border-2 {{ $isAvail ? 'border-emerald-500 bg-emerald-50/80 shadow-[2px_2px_0px_0px_#10B981]' : 'border-slate-300 bg-slate-50 shadow-[2px_2px_0px_0px_var(--color-border-solid)]' }}">
                                    <span class="text-xs font-black text-text-onsurface flex items-center gap-2 truncate">
                                        <i
                                            class="{{ $iconClass }} {{ $isAvail ? 'text-primary' : 'text-slate-400' }} text-sm"></i>
                                        <span class="truncate" title="{{ $fname }}">{{ $fname }}</span>
                                    </span>
                                    @if ($isAvail)
                                        <span
                                            class="inline-flex items-center gap-1 px-2.5 py-0.5 rounded-full text-[10px] font-black bg-emerald-600 text-white border border-emerald-700 shadow-sm flex-shrink-0">
                                            <i class="fa-solid fa-check text-[9px]"></i> Tersedia
                                        </span>
                                    @else
                                        <span
                                            class="inline-flex items-center gap-1 px-2 py-0.5 rounded-full text-[10px] font-bold bg-slate-200 text-slate-600 border border-slate-300 flex-shrink-0">
                                            <i class="fa-solid fa-xmark text-[9px]"></i> Tidak
                                        </span>
                                    @endif
                                </div>
                            @empty
                                <div class="col-span-2 text-center py-2 text-xs font-bold text-text-muted">
                                    Belum ada data checklist fasilitas.
                                </div>
                            @endforelse
                        </div>
                    </div>

                    {{-- Riwayat Validasi Kompak (Jika Ada) --}}
                    @if ($report->validation && $report->validation->approval_status !== 'pending')
                        <div
                            class="p-2.5 px-3.5 bg-amber-50/90 border-2 border-amber-300 rounded-xl flex items-center justify-between text-xs shadow-[2px_2px_0px_0px_var(--color-border-solid)]">
                            <div class="flex items-center gap-2">
                                <span class="font-black text-amber-950 uppercase tracking-wide text-[11px]">Riwayat:</span>
                                <x-badge-status :status="$report->validation->approval_status" />
                                <span class="text-text-muted text-[11px] font-bold hidden sm:inline">
                                    ({{ $report->validation->updated_at?->format('d M Y H:i') }})
                                </span>
                            </div>
                            @if ($report->validation->evaluation_note)
                                <span class="text-text-muted text-[11px] font-medium italic truncate max-w-[260px]"
                                    title="{{ $report->validation->evaluation_note }}">
                                    "{{ $report->validation->evaluation_note }}"
                                </span>
                            @endif
                        </div>
                    @endif

                    {{-- 2. Form Keputusan & Kurasi Admin (Sleman Akses Standard Form) --}}
                    <div class="flex-1 flex flex-col justify-between pt-1">
                        <div class="flex items-center justify-between pb-2 mb-2 border-b-2 border-border-solid">
                            <div class="flex items-center gap-2.5">
                                <div
                                    class="w-8 h-8 rounded-xl bg-secondary text-primary border-2 border-border-solid flex items-center justify-center shadow-[1px_1px_0px_0px_var(--color-border-solid)] flex-shrink-0">
                                    <i class="fa-solid fa-stamp text-xs"></i>
                                </div>
                                <div>
                                    <h5
                                        class="font-black text-xs uppercase tracking-wider text-text-primary leading-tight m-0">
                                        Keputusan & Kurasi Admin
                                    </h5>
                                    <p class="text-[10px] text-text-muted font-bold m-0">Tentukan status dan kurasi data
                                        publikasi</p>
                                </div>
                            </div>
                            <span
                                class="text-[10px] font-black uppercase tracking-wider text-text-muted bg-slate-100 px-2.5 py-0.5 rounded-full border border-border-solid">
                                Langkah Final
                            </span>
                        </div>

                        <form id="validationForm" action="{{ route('admin.reports.validate', $report->id) }}"
                            method="POST" class="flex flex-col gap-2.5">
                            @csrf

                            {{-- Pilihan Status: Neobrutalism Segmented Toggle --}}
                            <div>
                                <label class="block font-black text-xs uppercase text-text-primary tracking-wider mb-1">
                                    Status Keputusan <span class="text-rose-500">*</span>
                                </label>
                                <div
                                    class="grid grid-cols-2 gap-2 p-1.5 bg-slate-100 rounded-2xl border-2 border-border-solid shadow-[2px_2px_0px_0px_var(--color-border-solid)]">
                                    <label id="label-approved"
                                        class="cursor-pointer text-center py-2 px-4 rounded-xl font-black text-xs transition-all flex items-center justify-center gap-2 border-2 shadow-[2px_2px_0px_0px_var(--color-border-solid)] hover:translate-x-0.5 hover:translate-y-0.5">
                                        <input type="radio" name="approval_status" value="approved" class="hidden"
                                            @checked(old('approval_status', $report->validation?->approval_status ?? 'approved') === 'approved') required>
                                        <i class="fa-solid fa-circle-check text-sm"></i>
                                        <span>Disetujui (ACC)</span>
                                    </label>
                                    <label id="label-rejected"
                                        class="cursor-pointer text-center py-2 px-4 rounded-xl font-black text-xs transition-all flex items-center justify-center gap-2 border-2 shadow-[2px_2px_0px_0px_var(--color-border-solid)] hover:translate-x-0.5 hover:translate-y-0.5">
                                        <input type="radio" name="approval_status" value="rejected" class="hidden"
                                            @checked(old('approval_status', $report->validation?->approval_status) === 'rejected') required>
                                        <i class="fa-solid fa-circle-xmark text-sm"></i>
                                        <span>Tolak Laporan</span>
                                    </label>
                                </div>
                            </div>

                            {{-- Bidang Kurasi Peta (Hanya Wajib Bila Disetujui) --}}
                            <div id="curationFields"
                                class="grid grid-cols-1 sm:grid-cols-2 gap-2.5 transition-all duration-200">
                                <div>
                                    <label
                                        class="block font-black text-xs uppercase text-text-primary tracking-wider mb-1">
                                        Nama Tempat <span class="text-rose-500" data-req-star>*</span>
                                    </label>
                                    <input type="text" name="place_name"
                                        class="w-full px-3 py-2 bg-white border-2 border-border-solid rounded-xl font-bold focus:outline-none focus:border-primary shadow-[2px_2px_0px_0px_var(--color-border-solid)] text-xs text-text-onsurface"
                                        placeholder="Contoh: RSUD Sleman"
                                        value="{{ old('place_name', $mapLocation?->place_name) }}" maxlength="150"
                                        data-map-field />
                                </div>

                                <div>
                                    <label
                                        class="block font-black text-xs uppercase text-text-primary tracking-wider mb-1">
                                        Kategori Badge <span class="text-rose-500" data-req-star>*</span>
                                    </label>
                                    <input type="text" name="facility_type"
                                        class="w-full px-3 py-2 bg-white border-2 border-border-solid rounded-xl font-bold focus:outline-none focus:border-primary shadow-[2px_2px_0px_0px_var(--color-border-solid)] text-xs text-text-onsurface"
                                        placeholder="Contoh: KESEHATAN"
                                        value="{{ old('facility_type', $mapLocation?->facility_type) }}" maxlength="100"
                                        data-map-field />
                                </div>

                                <div>
                                    <label
                                        class="block font-black text-xs uppercase text-text-primary tracking-wider mb-1">
                                        Status Lokasi Peta <span class="text-rose-500" data-req-star>*</span>
                                    </label>
                                    <select name="status"
                                        class="w-full px-3 py-2 bg-white border-2 border-border-solid rounded-xl font-bold focus:outline-none focus:border-primary shadow-[2px_2px_0px_0px_var(--color-border-solid)] text-xs text-text-onsurface"
                                        data-map-field>
                                        <option value="active" @selected(old('status', $mapLocation?->status ?? 'active') === 'active')>Aktif (Tampil di Peta)</option>
                                        <option value="inactive" @selected(old('status', $mapLocation?->status) === 'inactive')>Nonaktif (Disembunyikan)
                                        </option>
                                    </select>
                                </div>

                                <div>
                                    <label
                                        class="block font-black text-xs uppercase text-text-primary tracking-wider mb-1">
                                        Alamat Lengkap <span class="text-rose-500" data-req-star>*</span>
                                    </label>
                                    <input type="text" name="address"
                                        class="w-full px-3 py-2 bg-white border-2 border-border-solid rounded-xl font-medium focus:outline-none focus:border-primary shadow-[2px_2px_0px_0px_var(--color-border-solid)] text-xs text-text-onsurface"
                                        placeholder="Alamat fasilitas..."
                                        value="{{ old('address', $mapLocation?->address) }}" maxlength="255"
                                        data-map-field />
                                </div>
                            </div>

                            {{-- Catatan Evaluasi --}}
                            <div>
                                <div class="flex justify-between items-center mb-1">
                                    <label class="font-black text-xs uppercase text-text-primary tracking-wider">
                                        Catatan Evaluasi <span id="note-required-star"
                                            class="text-rose-500 hidden">*</span>
                                    </label>
                                    <span id="note-hint" class="text-[10px] text-text-muted font-bold">Opsional jika
                                        disetujui</span>
                                </div>
                                <textarea name="evaluation_note" rows="2"
                                    class="w-full px-3 py-2 bg-white border-2 border-border-solid rounded-xl font-medium focus:outline-none focus:border-primary shadow-[2px_2px_0px_0px_var(--color-border-solid)] text-xs text-text-onsurface leading-relaxed"
                                    placeholder="Catatan hasil verifikasi (Wajib diisi jika ditolak)..." maxlength="1000">{{ old('evaluation_note', $report->validation?->evaluation_note) }}</textarea>
                            </div>

                            {{-- Action Submit Row --}}
                            <div class="flex items-center justify-between pt-1">
                                <span class="text-[11px] text-text-muted font-bold flex items-center gap-1.5">
                                    <i class="fa-solid fa-shield-halved text-primary"></i>
                                    <span>Kurator: {{ auth()->user()?->full_name ?? 'Admin Sleman Akses' }}</span>
                                </span>
                                <button type="submit"
                                    class="px-6 py-2.5 rounded-full bg-primary hover:bg-emerald-800 text-white font-black text-xs border-2 border-border-solid shadow-[3px_3px_0px_0px_var(--color-secondary)] hover:shadow-[1px_1px_0px_0px_var(--color-secondary)] hover:translate-x-0.5 hover:translate-y-0.5 transition-all flex items-center gap-2 cursor-pointer">
                                    <i class="fa-solid fa-floppy-disk text-sm"></i>
                                    <span>Simpan Keputusan Validasi</span>
                                </button>
                            </div>
                        </form>
                    </div>
                </div>
            </div>
        </div>
    </div>

    {{-- Lightbox Modal untuk Preview Foto Beresolusi Penuh --}}
    <div id="imageLightbox"
        class="fixed inset-0 z-50 bg-black/80 backdrop-blur-sm hidden flex items-center justify-center p-4 transition-opacity duration-200">
        <div
            class="relative max-w-4xl max-h-[90vh] bg-surface rounded-2xl border-3 border-border-solid shadow-2xl p-3 flex flex-col items-center">
            <button id="closeLightbox" type="button"
                class="absolute -top-3 -right-3 w-8 h-8 bg-rose-600 text-white rounded-full border-2 border-border-solid flex items-center justify-center font-black hover:scale-110 shadow-md transition-transform z-10 cursor-pointer">
                <i class="fa-solid fa-xmark text-sm"></i>
            </button>
            <img id="lightboxImg" src="" alt="Foto Bukti Perbesar"
                class="max-h-[80vh] w-auto max-w-full rounded-xl object-contain border border-slate-200 shadow-sm">
            <div id="lightboxCaption" class="mt-2 text-xs font-bold text-text-muted text-center"></div>
        </div>
    </div>
@endsection

@push('scripts')
    <script src="https://cdn.jsdelivr.net/npm/sweetalert2@11"></script>
    <script src="https://unpkg.com/leaflet@1.9.4/dist/leaflet.js"></script>
    <script>
        // --- 1. Leaflet Map Initialization ---
        const map = L.map('report-map').setView([{{ $report->latitude }}, {{ $report->longitude }}], 15);

        const maptilerKey = '{{ config('services.maptiler.key') }}';
        if (maptilerKey) {
            L.tileLayer(`https://api.maptiler.com/maps/streets-v2/{z}/{x}/{y}.png?key=${maptilerKey}`, {
                maxZoom: 19,
                attribution: '&copy; MapTiler &copy; OpenStreetMap contributors',
                crossOrigin: true
            }).addTo(map);
        } else {
            L.tileLayer('https://{s}.tile.openstreetmap.org/{z}/{x}/{y}.png', {
                maxZoom: 19,
                attribution: '&copy; OpenStreetMap contributors'
            }).addTo(map);
        }

        @php
            $primaryCategory = $report->details->first()?->category;
            $primaryNameStr = strtolower($primaryCategory?->facility_name ?? '');
            $primaryIconFile = 'parkir-difabel.svg';
            if (\Illuminate\Support\Str::contains($primaryNameStr, 'parkir')) {
                $primaryIconFile = 'parkir-difabel.svg';
            } elseif (\Illuminate\Support\Str::contains($primaryNameStr, ['toilet', 'kamar mandi'])) {
                $primaryIconFile = 'toilet-difabel.svg';
            } elseif (\Illuminate\Support\Str::contains($primaryNameStr, ['ramp', 'landai', 'kursi roda'])) {
                $primaryIconFile = 'ramp.svg';
            } elseif (\Illuminate\Support\Str::contains($primaryNameStr, ['lift', 'elevator'])) {
                $primaryIconFile = 'lift.svg';
            } elseif (!empty($primaryCategory->icon_marker) && \Illuminate\Support\Str::endsWith($primaryCategory->icon_marker, '.svg')) {
                $primaryIconFile = $primaryCategory->icon_marker;
            }
        @endphp

        const iconHtml = `
            <div class="sleman-marker hover:scale-110 transition-transform duration-200" style="display:flex; justify-content:center; align-items:flex-start; width:44px; height:54px; position:relative;">
                <i class="fas fa-map-marker pin" style="color:var(--color-primary); font-size:44px; filter:drop-shadow(0px 3px 3px rgba(0,0,0,0.25)); transition: color 0.3s;"></i>
                <div class="icon-circle" style="position:absolute; top:6px; width:22px; height:22px; background:var(--color-surface); border-radius:50%; display:flex; align-items:center; justify-content:center; box-shadow:inset 0px 1px 3px rgba(0,0,0,0.1);">
                    <img src="{{ asset($primaryIconFile) }}" alt="icon" style="width: 12px; height: 12px; object-fit: contain;">
                </div>
            </div>
        `;

        const customIcon = L.divIcon({
            html: iconHtml,
            className: '',
            iconSize: [44, 54],
            iconAnchor: [22, 54],
            popupAnchor: [0, -54]
        });

        L.marker([{{ $report->latitude }}, {{ $report->longitude }}], {
            icon: customIcon
        }).addTo(map);

        setTimeout(() => {
            map.invalidateSize();
        }, 150);

        window.addEventListener('resize', () => {
            map.invalidateSize();
        });

        // --- 2. Interactive Decision State Machine & Form Fields ---
        const approvalRadios = document.querySelectorAll('input[name="approval_status"]');
        const labelApproved = document.getElementById('label-approved');
        const labelRejected = document.getElementById('label-rejected');
        const curationFields = document.getElementById('curationFields');
        const mapFields = document.querySelectorAll('[data-map-field]');
        const reqStars = document.querySelectorAll('[data-req-star]');
        const noteReqStar = document.getElementById('note-required-star');
        const noteHint = document.getElementById('note-hint');
        const noteField = document.querySelector('[name="evaluation_note"]');

        const updateDecisionUI = () => {
            const selectedStatus = document.querySelector('input[name="approval_status"]:checked')?.value || 'approved';
            const isApproved = selectedStatus === 'approved';

            if (isApproved) {
                labelApproved.className =
                    'cursor-pointer text-center py-2 px-4 rounded-xl font-black text-xs transition-all flex items-center justify-center gap-2 border-2 bg-emerald-600 text-white border-emerald-700 shadow-[2px_2px_0px_0px_#065F46] hover:translate-x-0.5 hover:translate-y-0.5';
                labelRejected.className =
                    'cursor-pointer text-center py-2 px-4 rounded-xl font-black text-xs transition-all flex items-center justify-center gap-2 border-2 bg-white text-text-muted border-border-solid shadow-[2px_2px_0px_0px_var(--color-border-solid)] hover:text-text-primary hover:translate-x-0.5 hover:translate-y-0.5';

                curationFields.classList.remove('opacity-40', 'pointer-events-none');
                mapFields.forEach((field) => {
                    field.disabled = false;
                    field.required = true;
                });
                reqStars.forEach((star) => star.classList.remove('hidden'));

                noteReqStar.classList.add('hidden');
                noteHint.textContent = 'Opsional jika disetujui';
                noteHint.className = 'text-[10px] text-text-muted font-bold';
                if (noteField) noteField.required = false;
            } else {
                labelRejected.className =
                    'cursor-pointer text-center py-2 px-4 rounded-xl font-black text-xs transition-all flex items-center justify-center gap-2 border-2 bg-rose-600 text-white border-rose-700 shadow-[2px_2px_0px_0px_#9F1239] hover:translate-x-0.5 hover:translate-y-0.5';
                labelApproved.className =
                    'cursor-pointer text-center py-2 px-4 rounded-xl font-black text-xs transition-all flex items-center justify-center gap-2 border-2 bg-white text-text-muted border-border-solid shadow-[2px_2px_0px_0px_var(--color-border-solid)] hover:text-text-primary hover:translate-x-0.5 hover:translate-y-0.5';

                curationFields.classList.add('opacity-40', 'pointer-events-none');
                mapFields.forEach((field) => {
                    field.disabled = true;
                    field.required = false;
                });
                reqStars.forEach((star) => star.classList.add('hidden'));

                noteReqStar.classList.remove('hidden');
                noteHint.textContent = 'Wajib diisi untuk penolakan';
                noteHint.className = 'text-[10px] text-rose-600 font-black';
                if (noteField) noteField.required = true;
            }
        };

        approvalRadios.forEach(radio => radio.addEventListener('change', updateDecisionUI));
        updateDecisionUI();

        // --- 3. Photo Switcher & Lightbox ---
        window.setMainPhoto = (url, thumbEl) => {
            const mainPhoto = document.getElementById('mainReportPhoto');
            if (mainPhoto) mainPhoto.src = url;
            document.querySelectorAll('.photo-thumb').forEach(el => {
                el.classList.remove('border-primary', 'ring-2', 'ring-primary/30',
                    'shadow-[2px_2px_0px_0px_var(--color-primary)]');
                el.classList.add('border-border-solid', 'shadow-[1px_1px_0px_0px_var(--color-border-solid)]');
            });
            if (thumbEl) {
                thumbEl.classList.remove('border-border-solid', 'shadow-[1px_1px_0px_0px_var(--color-border-solid)]');
                thumbEl.classList.add('border-primary', 'ring-2', 'ring-primary/30',
                    'shadow-[2px_2px_0px_0px_var(--color-primary)]');
            }
        };

        const lightbox = document.getElementById('imageLightbox');
        const lightboxImg = document.getElementById('lightboxImg');
        const lightboxCaption = document.getElementById('lightboxCaption');
        const closeLightboxBtn = document.getElementById('closeLightbox');

        window.openLightbox = (url, caption) => {
            if (!lightbox || !lightboxImg) return;
            lightboxImg.src = url;
            if (lightboxCaption) lightboxCaption.textContent = caption || '';
            lightbox.classList.remove('hidden');
        };

        const closeLightbox = () => {
            if (lightbox) lightbox.classList.add('hidden');
        };

        if (closeLightboxBtn) closeLightboxBtn.addEventListener('click', closeLightbox);
        if (lightbox) {
            lightbox.addEventListener('click', (e) => {
                if (e.target === lightbox) closeLightbox();
            });
        }
        document.addEventListener('keydown', (e) => {
            if (e.key === 'Escape') closeLightbox();
        });

        // --- 4. SweetAlert Submit Confirmation ---
        document.getElementById('validationForm').addEventListener('submit', function(event) {
            event.preventDefault();
            const selectedStatus = document.querySelector('input[name="approval_status"]:checked')?.value ||
                'approved';
            const isApproved = selectedStatus === 'approved';

            if (!isApproved && noteField && !noteField.value.trim()) {
                Swal.fire({
                    icon: 'warning',
                    title: 'Catatan Diperlukan',
                    text: 'Mohon tuliskan catatan evaluasi alasan penolakan laporan ini.',
                    confirmButtonText: 'Mengerti',
                    customClass: {
                        popup: 'swal-neobrutalism',
                        confirmButton: 'swal-btn-confirm-primary'
                    }
                });
                noteField.focus();
                return;
            }

            window.showConfirmDialog({
                title: isApproved ? 'Setujui Laporan Ini?' : 'Tolak Laporan Ini?',
                text: isApproved ?
                    'Data fasilitas akan dipublikasikan ke peta publik dan aplikasi mobile.' :
                    'Laporan akan ditandai ditolak dan catatan evaluasi akan disimpan.',
                icon: isApproved ? 'info' : 'warning',
                confirmText: isApproved ? 'Ya, Setujui' : 'Ya, Tolak',
                confirmColor: isApproved ? 'primary' : 'warning',
                onConfirm: () => {
                    event.target.submit();
                }
            });
        });
    </script>
@endpush
