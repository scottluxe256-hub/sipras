@extends('layouts.public')

@section('title', $facility->nama.' — SIPRAS')

@section('content')
<main class="public-shell">
    <div class="container py-4 py-md-5" style="max-width: 42rem">
        <nav aria-label="breadcrumb">
            <ol class="breadcrumb small">
                <li class="breadcrumb-item"><a href="{{ route('home') }}">Beranda</a></li>
                <li class="breadcrumb-item active" aria-current="page">{{ $facility->kode }}</li>
            </ol>
        </nav>

        <div class="card shadow-sm border-0">
            <div class="card-body p-4">
                <p class="text-uppercase small fw-semibold text-muted mb-1">Sarana Terdata</p>
                <h1 class="h3 mb-1">{{ $facility->nama }}</h1>
                <p class="text-muted mb-4">
                    <code>{{ $facility->kode }}</code> · {{ $facility->lokasi }}
                </p>

                <dl class="row small mb-4">
                    <dt class="col-5 col-sm-4 fw-semibold">Kondisi</dt>
                    <dd class="col-7 col-sm-8 mb-2">
                        <span class="badge {{ ['baik' => 'text-bg-success', 'rusak_ringan' => 'text-bg-warning', 'rusak_berat' => 'text-bg-danger'][$facility->kondisi] ?? 'text-bg-secondary' }}">
                            {{ ucfirst(str_replace('_', ' ', (string) $facility->kondisi)) }}
                        </span>
                    </dd>
                    <dt class="col-5 col-sm-4 fw-semibold">Kategori</dt>
                    <dd class="col-7 col-sm-8 mb-2">{{ $facility->category?->nama ?? '—' }}</dd>
                    <dt class="col-5 col-sm-4 fw-semibold">Jumlah</dt>
                    <dd class="col-7 col-sm-8 mb-2">{{ $facility->jumlah }} unit</dd>
                    <dt class="col-5 col-sm-4 fw-semibold">Status</dt>
                    <dd class="col-7 col-sm-8 mb-0">{{ ucfirst((string) $facility->status) }}</dd>
                </dl>

                @if ($facility->deskripsi)
                    <p class="small text-secondary">{{ $facility->deskripsi }}</p>
                @endif

                @auth
                    <a class="btn btn-primary w-100 mt-3" href="{{ route('facilities.report', $facility) }}">
                        Laporkan kerusakan sarana ini
                    </a>
                @else
                    <div class="alert alert-info small mt-4 mb-3" role="status">
                        Masuk ke SIPRAS untuk melaporkan kerusakan sarana ini. Form pengaduan akan otomatis terisi dengan data sarana di atas.
                    </div>
                    <a class="btn btn-primary w-100" href="{{ route('login') }}">Masuk untuk melapor</a>
                @endauth
            </div>
        </div>

        <p class="text-center text-muted small mt-4 mb-0">
            Pindai QR pada label sarana untuk membuka halaman ini kapan saja.
        </p>
    </div>
</main>
@endsection
