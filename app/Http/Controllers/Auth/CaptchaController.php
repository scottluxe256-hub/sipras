<?php

namespace App\Http\Controllers\Auth;

use App\Http\Controllers\Controller;
use App\Services\CaptchaChallenge;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class CaptchaController extends Controller
{
    public function refresh(Request $request, CaptchaChallenge $captcha): JsonResponse
    {
        return response()->json(['image' => $captcha->issue()]);
    }
}
