<?php

namespace App\Api\Controllers;

use App\Http\Controllers\Controller;
use App\Models\Activity;
use App\Models\Faq;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class ApiFaqController extends Controller
{
    public function index(Request $request): JsonResponse
    {
        $user = $request->user();
        $faqs = Faq::query()
            ->when(! ($user->isSuperAdmin() || $user->isComplaintAdmin()), fn ($query) => $query->where('is_published', true))
            ->orderBy('sort_order')
            ->orderBy('question')
            ->get();

        return response()->json([
            'data' => $faqs,
            'can_manage' => $user->isSuperAdmin() || $user->isComplaintAdmin(),
        ]);
    }

    public function store(Request $request): JsonResponse
    {
        $user = $request->user();
        abort_unless($user->isSuperAdmin() || $user->isComplaintAdmin(), 403);
        $validated = $request->validate([
            'question' => ['required', 'string', 'max:255'],
            'answer' => ['required', 'string', 'max:5000'],
        ]);
        $faq = Faq::create($validated);
        Activity::create([
            'user_id' => $user->id,
            'aktivitas' => 'Menambahkan panduan SIPRAS',
            'referensi' => $faq->id,
        ]);

        return response()->json(['data' => $faq], 201);
    }
}
