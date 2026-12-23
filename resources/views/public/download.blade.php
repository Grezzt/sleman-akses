@extends('layouts.public')

@section('title', 'Unduh Aplikasi - Sleman Akses')

@section('content')
    <section class="py-16 bg-secondary">
        <div class="container mx-auto max-w-5xl px-4">
            <div class="grid grid-cols-1 md:grid-cols-2 gap-10 items-center">
                <div class="card-solid bg-surface p-8 text-center">
                    <div class="mx-auto w-28 h-28 rounded-3xl bg-primary border-2 border-border-solid shadow-[4px_4px_0px_0px_var(--color-secondary)] flex items-center justify-center mb-5">
                        <img src="{{ asset('Logo Image_margin.svg') }}" alt="Sleman Akses" class="h-16">
                    </div>
                    <h2 class="text-2xl font-black text-primary mb-1">Sleman Akses Mobile</h2>
                    <p class="text-sm font-bold text-text-muted">Versi Android · Peta Aksesibilitas Kabupaten Sleman</p>
                </div>
                <div>
                    <p class="font-bold text-primary mb-2 uppercase tracking-wider text-sm">Aplikasi Mobile Relawan</p>
                    <h1 class="text-3xl md:text-4xl font-black text-primary mb-4">Kontribusi Fasilitas Ramah Disabilitas</h1>
                    <p class="text-primary/80 font-medium mb-6 leading-relaxed">
                        Unduh aplikasi Sleman Akses untuk memetakan fasilitas umum ramah disabilitas menggunakan GPS, kamera perangkat, dan checklist empat fasilitas dasar.
                    </p>
                    @if ($apkAvailable)
                        <a href="{{ route('public.download.apk') }}" class="btn-primary-solid inline-flex items-center gap-3">
                            <i class="fa-brands fa-android text-xl"></i>
                            <span>Unduh APK ({{ $apkSizeMb }} MB)</span>
                        </a>
                    @else
                        <div class="card-solid bg-surface p-4 text-sm font-bold text-text-onsurface">
                            <i class="fa-solid fa-circle-info text-primary mr-2"></i>
                            Berkas APK sedang disiapkan. Silakan hubungi <a href="mailto:info@slemanakses.id" class="text-primary underline">info@slemanakses.id</a> untuk mendapatkan installer.
                        </div>
                    @endif
                    <div class="mt-4">
                        <a href="{{ url('/') }}" class="text-sm font-bold text-primary hover:underline"><i class="fa-solid fa-arrow-left mr-1"></i> Kembali ke Beranda</a>
                    </div>
                </div>
            </div>
        </div>
    </section>
@endsection
