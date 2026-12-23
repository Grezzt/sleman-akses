@extends('layouts.app')

@section('title', 'Pengaduan Fasilitas')
@section('page_title', 'Pengaduan Fasilitas')

@section('content')
    <div class="flex flex-col gap-6 pb-10">
        <div class="flex flex-col lg:flex-row justify-between items-start lg:items-center gap-4">
            <div>
                <span class="inline-flex items-center gap-1.5 px-3 py-1 rounded-full text-xs font-bold bg-[rgba(3,121,64,0.1)] text-primary border border-primary/20">
                    <i class="fa-solid fa-bullhorn"></i> Pelaporan Perubahan
                </span>
                <h1 class="text-2xl lg:text-3xl font-black text-text-primary mt-2 mb-1">Pengaduan Perubahan Fasilitas</h1>
                <p class="text-sm text-text-muted m-0">Tinjau laporan komunitas mengenai fasilitas yang berubah, rusak, atau sudah tidak ada.</p>
            </div>
            <div class="flex items-center gap-2">
                <span class="px-4 py-2 rounded-full border-2 border-border-solid bg-amber-50 text-amber-800 font-black text-xs">
                    {{ $pendingCount }} menunggu tinjauan
                </span>
            </div>
        </div>

        @if (session('success'))
            <div class="p-4 rounded-2xl border-2 border-emerald-400 bg-emerald-50 text-emerald-800 font-bold text-sm">
                {{ session('success') }}
            </div>
        @endif

        <div class="admin-card m-0">
            <form method="GET" class="flex flex-wrap items-end gap-3 mb-5">
                <div class="flex flex-col gap-1">
                    <label class="text-[10px] font-black uppercase tracking-wider text-text-muted">Status</label>
                    <select name="status" class="px-3 py-2 rounded-xl border-2 border-border-solid bg-surface text-xs font-bold">
                        <option value="">Semua Status</option>
                        @foreach (['pending' => 'Menunggu', 'approved' => 'Disetujui', 'rejected' => 'Ditolak'] as $value => $label)
                            <option value="{{ $value }}" @selected(($filters['status'] ?? '') === $value)>{{ $label }}</option>
                        @endforeach
                    </select>
                </div>
                <div class="flex flex-col gap-1">
                    <label class="text-[10px] font-black uppercase tracking-wider text-text-muted">Kategori</label>
                    <select name="category" class="px-3 py-2 rounded-xl border-2 border-border-solid bg-surface text-xs font-bold">
                        <option value="">Semua Kategori</option>
                        @foreach ($categories as $category)
                            <option value="{{ $category->code }}" @selected(($filters['category'] ?? '') === $category->code)>{{ $category->label }}</option>
                        @endforeach
                    </select>
                </div>
                @if (!empty($filters['map_location_id']))
                    <input type="hidden" name="map_location_id" value="{{ $filters['map_location_id'] }}">
                    <span class="text-xs font-bold text-text-muted">Filter fasilitas #{{ $filters['map_location_id'] }}</span>
                @endif
                <button type="submit" class="px-5 py-2 rounded-full bg-primary text-white font-black text-xs border-2 border-border-solid shadow-[2px_2px_0px_0px_var(--color-secondary)] hover:translate-x-0.5 hover:translate-y-0.5 transition-all">
                    <i class="fa-solid fa-filter mr-1"></i> Terapkan
                </button>
                <a href="{{ route('admin.facility-feedbacks.index') }}" class="px-4 py-2 rounded-full border-2 border-border-solid bg-surface font-bold text-xs">Reset</a>
            </form>

            <div class="overflow-x-auto">
                <table class="w-full text-left table-admin">
                    <thead>
                        <tr class="border-b-2 border-border-solid text-xs uppercase text-text-muted">
                            <th class="py-3 px-3">ID</th>
                            <th class="py-3 px-3">Fasilitas</th>
                            <th class="py-3 px-3">Pelapor</th>
                            <th class="py-3 px-3">Kategori</th>
                            <th class="py-3 px-3">Status</th>
                            <th class="py-3 px-3">Tanggal</th>
                            <th class="py-3 px-3">Aksi</th>
                        </tr>
                    </thead>
                    <tbody>
                        @forelse ($feedbacks as $feedback)
                            <tr class="border-b border-border-solid hover:bg-slate-50">
                                <td class="py-3 px-3 font-black text-text-onsurface">#{{ $feedback->id }}</td>
                                <td class="py-3 px-3 text-sm font-bold">
                                    {{ $feedback->mapLocation?->place_name ?? 'Fasilitas dihapus' }}
                                    @if ($feedback->mapLocation?->status === 'inactive')
                                        <span class="ml-1 px-2 py-0.5 rounded-full text-[10px] font-black bg-slate-200 text-slate-700 border border-slate-400">TIDAK AKTIF</span>
                                    @endif
                                </td>
                                <td class="py-3 px-3 text-sm font-bold">{{ $feedback->user?->full_name ?? 'Anonim' }}</td>
                                <td class="py-3 px-3">
                                    <div class="flex flex-wrap gap-1">
                                        @foreach (($feedback->categories ?? []) as $code)
                                            <span class="px-2 py-0.5 rounded-full text-[10px] font-black bg-amber-100 border border-amber-400 text-amber-800">{{ $code }}</span>
                                        @endforeach
                                    </div>
                                </td>
                                <td class="py-3 px-3">
                                    @php
                                        $badge = match ($feedback->status) {
                                            'approved' => 'bg-emerald-100 border-emerald-400 text-emerald-800',
                                            'rejected' => 'bg-rose-100 border-rose-400 text-rose-700',
                                            default => 'bg-amber-100 border-amber-400 text-amber-800',
                                        };
                                    @endphp
                                    <span class="px-2.5 py-1 rounded-full text-[10px] font-black border-2 {{ $badge }}">
                                        {{ strtoupper($feedback->status) }}
                                    </span>
                                </td>
                                <td class="py-3 px-3 text-xs font-bold text-text-muted">{{ $feedback->created_at?->format('d M Y H:i') }}</td>
                                <td class="py-3 px-3">
                                    <a href="{{ route('admin.facility-feedbacks.show', $feedback->id) }}" class="inline-flex items-center gap-1 px-3 py-1.5 rounded-full border-2 border-primary text-primary text-xs font-bold hover:bg-primary hover:text-white transition-all">
                                        <i class="fa-solid fa-eye"></i> Detail
                                    </a>
                                </td>
                            </tr>
                        @empty
                            <tr>
                                <td colspan="7" class="py-10 text-center">
                                    <img src="{{ asset('maskot-genit.svg') }}" alt="Maskot" class="w-24 h-24 mx-auto mb-3">
                                    <p class="text-sm font-bold text-text-muted">Belum ada pengaduan perubahan fasilitas.</p>
                                </td>
                            </tr>
                        @endforelse
                    </tbody>
                </table>
            </div>

            <div class="mt-4">{{ $feedbacks->links() }}</div>
        </div>
    </div>
@endsection
