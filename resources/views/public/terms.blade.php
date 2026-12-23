@extends('layouts.public')

@section('title', 'Syarat & Ketentuan - Sleman Akses')

@section('content')
    <section class="py-16 bg-[var(--color-background)]">
        <div class="container mx-auto max-w-4xl px-4">
            <div class="card-solid p-8 md:p-10">
                <span class="inline-flex items-center gap-2 px-3 py-1 rounded-full text-xs font-bold bg-[rgba(3,121,64,0.1)] text-primary border border-primary/20 mb-4">
                    <i class="fa-solid fa-file-contract"></i> Ketentuan Layanan
                </span>
                <h1 class="text-3xl md:text-4xl font-black text-primary mb-3">Syarat & Ketentuan</h1>
                <p class="text-sm font-bold text-text-muted mb-8">Terakhir diperbarui: Desember 2026</p>

                <div class="space-y-6 text-text-onsurface leading-relaxed">
                    <div>
                        <h2 class="text-lg font-black text-primary mb-2">1. Ketentuan Umum</h2>
                        <p>Dengan menggunakan aplikasi mobile dan situs web Sleman Akses, Anda menyetujui syarat dan ketentuan ini serta kebijakan privasi yang berlaku.</p>
                    </div>
                    <div>
                        <h2 class="text-lg font-black text-primary mb-2">2. Kontribusi Laporan</h2>
                        <p>Relawan wajib mengirimkan data yang benar, menggunakan foto asli yang diambil langsung melalui kamera perangkat di lokasi fasilitas, serta mengisi checklist ketersediaan fasilitas sesuai kondisi lapangan.</p>
                    </div>
                    <div>
                        <h2 class="text-lg font-black text-primary mb-2">3. Kurasi Administrator</h2>
                        <p>Setiap laporan akan ditinjau oleh administrator. Laporan dapat disetujui untuk dipublikasikan ke peta atau ditolak dengan catatan evaluasi. Data nama tempat, alamat, dan tipe fasilitas dilengkapi oleh administrator saat kurasi.</p>
                    </div>
                    <div>
                        <h2 class="text-lg font-black text-primary mb-2">4. Penggunaan yang Dilarang</h2>
                        <p>Pengguna dilarang mengirimkan laporan palsu, duplikat yang disengaja, konten yang menyesatkan, atau menyalahgunakan layanan untuk tujuan di luar pemetaan aksesibilitas fasilitas umum.</p>
                    </div>
                    <div>
                        <h2 class="text-lg font-black text-primary mb-2">5. Penangguhan Akun</h2>
                        <p>Administrator berwenang menonaktifkan akun yang melanggar ketentuan. Penonaktifan akun akan mencabut seluruh token akses aktif pada aplikasi mobile.</p>
                    </div>
                </div>

                <div class="mt-10 pt-6 border-t-2 border-border-solid">
                    <a href="{{ url('/') }}" class="btn-primary-solid inline-flex items-center gap-2">
                        <i class="fa-solid fa-arrow-left"></i> Kembali ke Beranda
                    </a>
                </div>
            </div>
        </div>
    </section>
@endsection
