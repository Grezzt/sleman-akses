@extends('layouts.public')

@section('title', 'Kebijakan Privasi - Sleman Akses')

@section('content')
    <section class="py-16 bg-[var(--color-background)]">
        <div class="container mx-auto max-w-4xl px-4">
            <div class="card-solid p-8 md:p-10">
                <span class="inline-flex items-center gap-2 px-3 py-1 rounded-full text-xs font-bold bg-[rgba(3,121,64,0.1)] text-primary border border-primary/20 mb-4">
                    <i class="fa-solid fa-shield-halved"></i> Perlindungan Data
                </span>
                <h1 class="text-3xl md:text-4xl font-black text-primary mb-3">Kebijakan Privasi</h1>
                <p class="text-sm font-bold text-text-muted mb-8">Terakhir diperbarui: Desember 2026</p>

                <div class="space-y-6 text-text-onsurface leading-relaxed">
                    <div>
                        <h2 class="text-lg font-black text-primary mb-2">1. Data yang Kami Kumpulkan</h2>
                        <p>Kami mengumpulkan nama lengkap, alamat email, koordinat GPS, foto fasilitas, serta checklist ketersediaan fasilitas (ramp, lift, toilet difabel, parkir difabel) yang dikirimkan relawan melalui aplikasi mobile Sleman Akses.</p>
                    </div>
                    <div>
                        <h2 class="text-lg font-black text-primary mb-2">2. Penggunaan Data</h2>
                        <p>Data digunakan untuk memverifikasi laporan oleh administrator, mempublikasikan fasilitas yang telah disetujui ke peta publik, menampilkan riwayat laporan pengguna, serta mengirim notifikasi status laporan.</p>
                    </div>
                    <div>
                        <h2 class="text-lg font-black text-primary mb-2">3. Penyimpanan & Keamanan</h2>
                        <p>Data akun dan laporan disimpan pada server Sleman Akses. Foto laporan disimpan melalui layanan media Cloudinary. Kata sandi disimpan dalam bentuk hash bcrypt dan tidak dapat dibaca oleh administrator.</p>
                    </div>
                    <div>
                        <h2 class="text-lg font-black text-primary mb-2">4. Berbagi Data Publik</h2>
                        <p>Lokasi fasilitas yang telah disetujui beserta foto dan daftar fasilitasnya ditampilkan secara publik pada peta dan aplikasi. Kami tidak menjual data pribadi kepada pihak ketiga.</p>
                    </div>
                    <div>
                        <h2 class="text-lg font-black text-primary mb-2">5. Hak Pengguna</h2>
                        <p>Anda dapat memperbarui nama dan email melalui menu Edit Profil, mengubah kata sandi, serta menghubungi admin melalui info@slemanakses.id untuk permintaan terkait data pribadi.</p>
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
