<?php

namespace App\Http\Controllers;

use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class ApiTokenWebController extends Controller
{
    public function index(Request $request): View
    {
        $tokens = $request->user()
            ->tokens()
            ->latest()
            ->get(['id', 'name', 'last_used_at', 'created_at']);

        return view('api-tokens.index', [
            'tokens' => $tokens,
            'newPlainTextToken' => session('new_api_token'),
        ]);
    }

    public function store(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'token_name' => ['required', 'string', 'max:80'],
        ]);

        $token = $request->user()->createToken($validated['token_name'])->plainTextToken;

        return redirect()
            ->route('api-tokens.index')
            ->with('new_api_token', $token)
            ->with('status', 'Sanctum API token generated. Copy it now—it will not be shown again.');
    }

    public function destroy(Request $request, int $tokenId): RedirectResponse
    {
        $request->user()->tokens()->where('id', $tokenId)->delete();

        return redirect()
            ->route('api-tokens.index')
            ->with('status', 'API token revoked.');
    }
}
