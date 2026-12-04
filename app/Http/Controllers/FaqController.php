<?php

namespace App\Http\Controllers;

use App\Models\Activity;
use App\Models\Faq;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\View\View;

class FaqController extends Controller
{
    public function index(): View
    {
        $faqs = Faq::query()
            ->when(! (Auth::user()?->isSuperAdmin() || Auth::user()?->isComplaintAdmin()), fn ($query) => $query->where('is_published', true))
            ->orderBy('sort_order')
            ->orderBy('question')
            ->get();

        return view('faqs.index', compact('faqs'));
    }

    public function store(Request $request): RedirectResponse
    {
        abort_unless(Auth::user()?->isSuperAdmin() || Auth::user()?->isComplaintAdmin(), 403);
        $validated = $request->validate([
            'question' => ['required', 'string', 'max:255'],
            'answer' => ['required', 'string', 'max:5000'],
        ]);
        $faq = Faq::create($validated);
        Activity::create(['user_id' => Auth::id(), 'aktivitas' => 'Menambahkan panduan SIPRAS', 'referensi' => $faq->id]);

        return back()->with('success', 'Panduan berhasil ditambahkan.');
    }
}
