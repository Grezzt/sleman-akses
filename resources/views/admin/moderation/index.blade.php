@extends('layouts.app')

@section('title', 'Moderasi Cerdas Crowdsourcing')
@section('page_title', 'Moderasi Cerdas')

@section('content')
    <div class="flex flex-col gap-6 pb-10">
        <div class="flex flex-col lg:flex-row justify-between items-start lg:items-center gap-4">
            <div>
                <span class="inline-flex items-center gap-1.5 px-3 py-1 rounded-full text-xs font-bold bg-[rgba(3,121,64,0.1)] text-primary border border-primary/20">
                    <i class="fa-solid fa-shield-halved"></i> TA-5 Smart Moderation
                </span>
                <h1 class="text-2xl lg:text-3xl font-black text-text-primary mt-2 mb-1">Moderasi Cerdas Data Pelaporan</h1>
                <p class="text-sm text-text-muted m-0">
                    Deteksi duplikasi radius {{ $overview['thresholds']['duplicate_radius_m'] }}m dalam {{ $overview['thresholds']['duplicate_window_hours'] }} jam,
                    skor integritas kontributor, dan filter anomali laporan.
                </p>
            </div>
            <div class="flex flex-wrap gap-2">
                <a href="{{ route('admin.reports.index') }}" class="px-4 py-2 rounded-full border-2 border-border-solid bg-surface font-bold text-sm shadow-[2px_2px_0px_0px_var(--color-border-solid)] hover:bg-slate-50">
                    <i class="fa-solid fa-clipboard-list mr-1"></i> Semua Laporan
                </a>
            </div>
        </div>

        <div class="grid grid-cols-1 md:grid-cols-3 gap-4">
            <div class="admin-card m-0 p-5">
                <p class="text-xs font-bold uppercase tracking-wide text-text-muted mb-1">Laporan Ditandai</p>
                <p class="text-3xl font-black text-primary m-0">{{ count($overview['flagged_reports']) }}</p>
            </div>
            <div class="admin-card m-0 p-5">
                <p class="text-xs font-bold uppercase tracking-wide text-text-muted mb-1">Kontributor Terpantau</p>
                <p class="text-3xl font-black text-primary m-0">{{ $overview['contributors']->count() }}</p>
            </div>
            <div class="admin-card m-0 p-5">
                <p class="text-xs font-bold uppercase tracking-wide text-text-muted mb-1">Ambang Duplikasi</p>
                <p class="text-2xl font-black text-primary m-0">{{ $overview['thresholds']['duplicate_radius_m'] }} m / {{ $overview['thresholds']['duplicate_window_hours'] }} jam</p>
            </div>
        </div>

        <div class="admin-card m-0">
            <h2 class="text-lg font-black text-text-primary mb-4">Laporan Perlu Perhatian</h2>
            <div class="overflow-x-auto">
                <table class="w-full text-left table-admin">
                    <thead>
                        <tr class="border-b-2 border-border-solid text-xs uppercase text-text-muted">
                            <th class="py-3 px-3">ID</th>
                            <th class="py-3 px-3">Pelapor</th>
                            <th class="py-3 px-3">Koordinat</th>
                            <th class="py-3 px-3">Flag Moderasi</th>
                            <th class="py-3 px-3">Skor Integritas</th>
                            <th class="py-3 px-3">Aksi</th>
                        </tr>
                    </thead>
                    <tbody>
                        @forelse ($overview['flagged_reports'] as $item)
                            @php $report = $item['report']; @endphp
                            <tr class="border-b border-border-solid hover:bg-slate-50">
                                <td class="py-3 px-3 font-black text-text-onsurface">#{{ $report->id }}</td>
                                <td class="py-3 px-3 text-sm font-bold">{{ $report->user?->full_name ?? 'Anonim' }}</td>
                                <td class="py-3 px-3 text-xs font-mono text-text-muted">
                                    {{ number_format((float) $report->latitude, 5) }}, {{ number_format((float) $report->longitude, 5) }}
                                </td>
                                <td class="py-3 px-3">
                                    <div class="flex flex-wrap gap-1.5">
                                        @foreach ($item['flags'] as $flag)
                                            <span class="px-2.5 py-1 rounded-full text-[10px] font-black border-2 {{ $flag === 'duplicate_proximity' ? 'bg-amber-100 border-amber-400 text-amber-800' : ($flag === 'outside_sleman' ? 'bg-rose-100 border-rose-400 text-rose-700' : 'bg-slate-100 border-slate-400 text-slate-700') }}">
                                                {{ strtoupper(str_replace('_', ' ', $flag)) }}
                                            </span>
                                        @endforeach
                                        @if (!empty($item['duplicates']))
                                            <span class="text-[10px] font-bold text-text-muted">
                                                ({{ count($item['duplicates']) }} duplikat, terdekat {{ $item['duplicates'][0]['distance_m'] }}m)
                                            </span>
                                        @endif
                                    </div>
                                </td>
                                <td class="py-3 px-3">
                                    <span class="px-2.5 py-1 rounded-full text-xs font-black border-2 {{ $item['integrity']['score'] >= 80 ? 'bg-emerald-100 border-emerald-400 text-emerald-800' : ($item['integrity']['score'] >= 60 ? 'bg-amber-100 border-amber-400 text-amber-800' : 'bg-rose-100 border-rose-400 text-rose-700') }}">
                                        {{ $item['integrity']['score'] }} / 100 ({{ $item['integrity']['label'] }})
                                    </span>
                                </td>
                                <td class="py-3 px-3">
                                    <a href="{{ route('admin.reports.show', $report->id) }}" class="inline-flex items-center gap-1 px-3 py-1.5 rounded-full border-2 border-primary text-primary text-xs font-bold hover:bg-primary hover:text-white transition-all">
                                        <i class="fa-solid fa-eye"></i> Detail
                                    </a>
                                </td>
                            </tr>
                        @empty
                            <tr>
                                <td colspan="6" class="py-8 text-center text-sm font-bold text-text-muted">
                                    Tidak ada laporan yang ditandai oleh algoritma moderasi.
                                </td>
                            </tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
        </div>

        <div class="admin-card m-0">
            <h2 class="text-lg font-black text-text-primary mb-4">Skor Integritas Kontributor</h2>
            <div class="overflow-x-auto">
                <table class="w-full text-left table-admin">
                    <thead>
                        <tr class="border-b-2 border-border-solid text-xs uppercase text-text-muted">
                            <th class="py-3 px-3">Nama</th>
                            <th class="py-3 px-3">Email</th>
                            <th class="py-3 px-3">Total</th>
                            <th class="py-3 px-3">Disetujui</th>
                            <th class="py-3 px-3">Ditolak</th>
                            <th class="py-3 px-3">Duplikat</th>
                            <th class="py-3 px-3">Skor</th>
                        </tr>
                    </thead>
                    <tbody>
                        @forelse ($overview['contributors'] as $contributor)
                            <tr class="border-b border-border-solid hover:bg-slate-50">
                                <td class="py-3 px-3 text-sm font-bold">{{ $contributor['user']->full_name }}</td>
                                <td class="py-3 px-3 text-xs font-bold text-text-muted">{{ $contributor['user']->email }}</td>
                                <td class="py-3 px-3 text-sm font-black">{{ $contributor['stats']['total'] }}</td>
                                <td class="py-3 px-3 text-sm font-bold text-emerald-700">{{ $contributor['stats']['approved'] }}</td>
                                <td class="py-3 px-3 text-sm font-bold text-rose-700">{{ $contributor['stats']['rejected'] }}</td>
                                <td class="py-3 px-3 text-sm font-bold text-amber-700">{{ $contributor['stats']['duplicate_count'] }}</td>
                                <td class="py-3 px-3">
                                    <span class="px-2.5 py-1 rounded-full text-xs font-black border-2 {{ $contributor['integrity']['score'] >= 80 ? 'bg-emerald-100 border-emerald-400 text-emerald-800' : ($contributor['integrity']['score'] >= 60 ? 'bg-amber-100 border-amber-400 text-amber-800' : 'bg-rose-100 border-rose-400 text-rose-700') }}">
                                        {{ $contributor['integrity']['score'] }} ({{ $contributor['integrity']['label'] }})
                                    </span>
                                </td>
                            </tr>
                        @empty
                            <tr>
                                <td colspan="7" class="py-8 text-center text-sm font-bold text-text-muted">Belum ada kontributor dengan laporan.</td>
                            </tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
        </div>
    </div>
@endsection
