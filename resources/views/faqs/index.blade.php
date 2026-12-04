@extends(auth()->user()->isSuperAdmin() || auth()->user()->isComplaintAdmin() ? 'layouts.admin' : (auth()->user()->isTechnician() ? 'layouts.technician' : (auth()->user()->isGuru() ? 'layouts.guru' : (auth()->user()->isManagement() ? 'layouts.management' : 'layouts.user'))))

@section('title', 'Panduan dan FAQ')

@section('content')
<section class="dashboard-intro mb-4">
    <p class="dashboard-eyebrow mb-2">Bantuan pengguna</p>
    <h1>Panduan Perawatan dan FAQ</h1>
    <p class="dashboard-intro-copy">Petunjuk singkat sebelum membuat pengaduan atau melakukan pemeriksaan ringan.</p>
</section>
@if (auth()->user()->isSuperAdmin() || auth()->user()->isComplaintAdmin())
    <div class="card border-0 shadow-sm mb-4"><div class="card-body">
        <form method="POST" action="{{ route(auth()->user()->isSuperAdmin() ? 'admin.faqs.store' : 'complaint-admin.faqs.store') }}" class="d-grid gap-2">
            @csrf
            <label class="form-label" for="faq-question">Pertanyaan / judul panduan</label><input id="faq-question" name="question" class="form-control" maxlength="255" required>
            <label class="form-label" for="faq-answer">Jawaban / langkah perawatan</label><textarea id="faq-answer" name="answer" class="form-control" rows="4" maxlength="5000" required></textarea>
            <button class="btn btn-primary justify-self-start">Tambah panduan</button>
        </form>
    </div></div>
@endif
<div class="accordion" id="faq-list">
    @forelse($faqs as $faq)
        <article class="accordion-item">
            <h2 class="accordion-header" id="faq-heading-{{ $faq->id }}"><button class="accordion-button collapsed" type="button" data-bs-toggle="collapse" data-bs-target="#faq-answer-{{ $faq->id }}" aria-expanded="false" aria-controls="faq-answer-{{ $faq->id }}">{{ $faq->question }}</button></h2>
            <div id="faq-answer-{{ $faq->id }}" class="accordion-collapse collapse" aria-labelledby="faq-heading-{{ $faq->id }}" data-bs-parent="#faq-list"><div class="accordion-body">{!! nl2br(e($faq->answer)) !!}</div></div>
        </article>
    @empty
        <div class="alert alert-info">Panduan belum ditambahkan oleh admin.</div>
    @endforelse
</div>
@endsection
