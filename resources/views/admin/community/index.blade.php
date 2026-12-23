@extends('layouts.app')

@section('title', 'Komunitas Fasilitas')
@section('page_title', 'Komunitas Fasilitas')

@section('content')
    <div class="flex flex-col gap-6 pb-10">
        <div class="flex flex-col lg:flex-row justify-between items-start lg:items-center gap-4">
            <div>
                <span class="inline-flex items-center gap-1.5 px-3 py-1 rounded-full text-xs font-bold bg-[rgba(3,121,64,0.1)] text-primary border border-primary/20">
                    <i class="fa-solid fa-users"></i> Konfirmasi & Komentar Komunitas
                </span>
                <h1 class="text-2xl lg:text-3xl font-black text-text-primary mt-2 mb-1">Rekomendasi & Moderasi Komunitas</h1>
                <p class="text-sm text-text-muted m-0">Rekomendasi muncul bila ≥ {{ $threshold }} pengguna berbeda melaporkan fasilitas "Sudah Berubah". Status fasilitas tidak berubah otomatis.</p>
            </div>
        </div>

        @if (session('success'))
            <div class="p-4 rounded-2xl border-2 border-emerald-400 bg-emerald-50 text-emerald-800 font-bold text-sm">{{ session('success') }}</div>
        @endif
        @if (session('error'))
            <div class="p-4 rounded-2xl border-2 border-rose-400 bg-rose-50 text-rose-700 font-bold text-sm">{{ session('error') }}</div>
        @endif

        <div class="admin-card m-0">
            <div class="flex flex-wrap items-center justify-between gap-2 mb-4">
                <h2 class="text-lg font-black text-text-primary m-0">Rekomendasi Peninjauan Fasilitas</h2>
                <span class="px-3 py-1 rounded-full border-2 border-border-solid bg-amber-50 text-amber-800 text-xs font-black">{{ $recommendations->count() }} rekomendasi</span>
            </div>
            @if ($recommendations->isEmpty())
                <div class="py-8 text-center">
                    <img src="{{ asset('maskot-genit.svg') }}" alt="Maskot" class="w-24 h-24 mx-auto mb-3">
                    <p class="text-sm font-bold text-text-muted">Belum ada fasilitas yang mencapai ambang rekomendasi komunitas.</p>
                </div>
            @else
                <div class="grid grid-cols-1 md:grid-cols-2 xl:grid-cols-3 gap-4">
                    @foreach ($recommendations as $location)
                        <div class="p-4 rounded-2xl border-2 border-border-solid bg-amber-50 shadow-[3px_3px_0px_0px_var(--color-border-solid)]">
                            <p class="text-sm font-black text-text-primary mb-1">{{ $location->place_name }}</p>
                            <p class="text-xs font-bold text-text-muted mb-3">{{ $location->address }}</p>
                            <div class="flex flex-wrap gap-2 mb-3">
                                <span class="px-2.5 py-1 rounded-full bg-rose-100 border border-rose-400 text-rose-700 text-[10px] font-black">{{ $location->changed_count }} Sudah Berubah</span>
                                <span class="px-2.5 py-1 rounded-full bg-emerald-100 border border-emerald-400 text-emerald-700 text-[10px] font-black">{{ $location->still_valid_count }} Masih Sesuai</span>
                            </div>
                            <div class="flex flex-wrap gap-2">
                                <a href="{{ route('admin.facility-feedbacks.index', ['map_location_id' => $location->id]) }}" class="px-3 py-1.5 rounded-full bg-primary text-white text-[10px] font-black border-2 border-border-solid">Lihat Pengaduan</a>
                                <a href="{{ route('admin.map.index') }}#map" class="px-3 py-1.5 rounded-full bg-surface text-primary text-[10px] font-black border-2 border-border-solid">Buka Peta</a>
                            </div>
                        </div>
                    @endforeach
                </div>
            @endif
        </div>

        <div class="admin-card m-0">
            <h2 class="text-lg font-black text-text-primary mb-4">Konfirmasi & Komentar Publik</h2>
            <form method="GET" class="flex flex-wrap items-end gap-3 mb-5">
                <div class="flex flex-col gap-1">
                    <label class="text-[10px] font-black uppercase tracking-wider text-text-muted">Status</label>
                    <select name="status" class="px-3 py-2 rounded-xl border-2 border-border-solid bg-surface text-xs font-bold">
                        <option value="">Semua</option>
                        <option value="changed" @selected(($filters['status'] ?? '') === 'changed')>Sudah Berubah</option>
                        <option value="still_valid" @selected(($filters['status'] ?? '') === 'still_valid')>Masih Sesuai</option>
                    </select>
                </div>
                <div class="flex flex-col gap-1">
                    <label class="text-[10px] font-black uppercase tracking-wider text-text-muted">Visibilitas</label>
                    <select name="visibility" class="px-3 py-2 rounded-xl border-2 border-border-solid bg-surface text-xs font-bold">
                        <option value="">Semua</option>
                        <option value="visible" @selected(($filters['visibility'] ?? '') === 'visible')>Tampil</option>
                        <option value="hidden" @selected(($filters['visibility'] ?? '') === 'hidden')>Disembunyikan</option>
                    </select>
                </div>
                <button type="submit" class="px-5 py-2 rounded-full bg-primary text-white font-black text-xs border-2 border-border-solid shadow-[2px_2px_0px_0px_var(--color-secondary)]">Filter</button>
                <a href="{{ route('admin.community.index') }}" class="px-4 py-2 rounded-full border-2 border-border-solid bg-surface font-bold text-xs">Reset</a>
            </form>

            <div class="overflow-x-auto">
                <table class="w-full text-left table-admin">
                    <thead>
                        <tr class="border-b-2 border-border-solid text-xs uppercase text-text-muted">
                            <th class="py-3 px-3">Fasilitas</th>
                            <th class="py-3 px-3">Pengguna</th>
                            <th class="py-3 px-3">Konfirmasi</th>
                            <th class="py-3 px-3">Komentar</th>
                            <th class="py-3 px-3">Foto</th>
                            <th class="py-3 px-3">Status</th>
                            <th class="py-3 px-3">Aksi</th>
                        </tr>
                    </thead>
                    <tbody>
                        @forelse ($confirmations as $item)
                            <tr class="border-b border-border-solid hover:bg-slate-50 align-top">
                                <td class="py-3 px-3 text-sm font-bold">{{ $item->mapLocation?->place_name ?? '-' }}</td>
                                <td class="py-3 px-3 text-xs font-bold">{{ $item->user?->full_name ?? 'Anonim' }}</td>
                                <td class="py-3 px-3">
                                    <span class="px-2.5 py-1 rounded-full text-[10px] font-black border-2 {{ $item->status === 'changed' ? 'bg-rose-100 border-rose-400 text-rose-700' : 'bg-emerald-100 border-emerald-400 text-emerald-800' }}">
                                        {{ $item->status === 'changed' ? 'SUDAH BERUBAH' : 'MASIH SESUAI' }}
                                    </span>
                                </td>
                                <td class="py-3 px-3 text-xs font-medium max-w-xs">{{ $item->comment ?: '-' }}</td>
                                <td class="py-3 px-3">
                                    @if ($item->photo_url)
                                        <a href="{{ $item->photo_url }}" target="_blank"><img src="{{ $item->photo_url }}" alt="Foto komunitas" class="w-16 h-16 object-cover rounded-xl border-2 border-border-solid"></a>
                                    @else
                                        <span class="text-xs text-text-muted">-</span>
                                    @endif
                                </td>
                                <td class="py-3 px-3">
                                    <span class="px-2.5 py-1 rounded-full text-[10px] font-black border-2 {{ $item->is_visible ? 'bg-emerald-50 border-emerald-400 text-emerald-700' : 'bg-slate-200 border-slate-400 text-slate-700' }}">
                                        {{ $item->is_visible ? 'TAMPIL' : 'DISEMBUNYIKAN' }}
                                    </span>
                                </td>
                                <td class="py-3 px-3">
                                    <form method="POST" action="{{ route('admin.community.toggle_visibility', $item->id) }}">
                                        @csrf
                                        <button type="submit" class="px-3 py-1.5 rounded-full border-2 border-border-solid text-[10px] font-black {{ $item->is_visible ? 'bg-rose-100 text-rose-700' : 'bg-primary text-white' }}">
                                            {{ $item->is_visible ? 'Sembunyikan' : 'Tampilkan' }}
                                        </button>
                                    </form>
                                </td>
                            </tr>
                        @empty
                            <tr>
                                <td colspan="7" class="py-10 text-center">
                                    <img src="{{ asset('maskot-side-eye.svg') }}" alt="Maskot" class="w-24 h-24 mx-auto mb-3">
                                    <p class="text-sm font-bold text-text-muted">Belum ada konfirmasi komunitas.</p>
                                </td>
                            </tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
            <div class="mt-4">{{ $confirmations->links() }}</div>
        </div>
    </div>
@endsection
