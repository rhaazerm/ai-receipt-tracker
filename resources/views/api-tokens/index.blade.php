@extends('layouts.app')

@section('title', 'Sanctum REST API V1')

@section('content')
    <div class="max-w-5xl mx-auto space-y-8">
        <div>
            <h1 class="text-2xl font-bold tracking-tight text-slate-900">Mobile &amp; REST API V1 (Laravel Sanctum)</h1>
            <p class="mt-1 text-sm text-slate-600">Generate personal access tokens to integrate your Flutter mobile app or external accounting workflows.</p>
        </div>

        @if ($newPlainTextToken)
            <div class="rounded-2xl bg-slate-900 text-white p-6 space-y-3 shadow-lg" x-data="{ copied: false }">
                <div class="flex items-center justify-between gap-4">
                    <span class="text-xs font-semibold uppercase tracking-wider text-emerald-400">New Sanctum Bearer Token — Copy Now</span>
                    <button type="button"
                            @click="navigator.clipboard.writeText('{{ $newPlainTextToken }}'); copied = true; setTimeout(() => copied = false, 2000)"
                            class="px-3 py-1 rounded-lg bg-white/10 hover:bg-white/20 text-xs font-semibold transition cursor-pointer"
                            x-text="copied ? 'Copied!' : 'Copy Token'">
                    </button>
                </div>
                <code class="block font-mono text-sm bg-slate-950/70 border border-slate-700 rounded-xl px-4 py-3 break-all text-indigo-300">
                    {{ $newPlainTextToken }}
                </code>
                <p class="text-xs text-slate-400">For security, this token is shown only once. Store it securely in your Flutter app's secure storage.</p>
            </div>
        @endif

        <div class="grid grid-cols-1 lg:grid-cols-12 gap-6">
            {{-- Token Manager --}}
            <div class="lg:col-span-5 bg-white rounded-2xl border border-slate-200/80 p-6 shadow-xs space-y-6">
                <div>
                    <h2 class="text-base font-bold text-slate-900">Create Access Token</h2>
                    <p class="text-xs text-slate-500 mt-0.5">Issue a Sanctum token for mobile or automated API clients.</p>
                </div>

                <form method="POST" action="{{ route('api-tokens.store') }}" class="space-y-3">
                    @csrf
                    <div>
                        <label for="token_name" class="block text-xs font-semibold text-slate-700 mb-1.5">Token Name</label>
                        <input id="token_name"
                               name="token_name"
                               type="text"
                               required
                               placeholder="e.g. Flutter iOS Client"
                               class="w-full rounded-lg border border-slate-300 px-3.5 py-2.5 text-sm text-slate-900 focus:border-indigo-500 focus:outline-none">
                        @error('token_name')
                            <p class="mt-1 text-xs text-rose-600">{{ $message }}</p>
                        @enderror
                    </div>
                    <button type="submit"
                            class="w-full py-2.5 px-4 rounded-lg bg-indigo-600 hover:bg-indigo-700 text-white text-sm font-semibold transition cursor-pointer">
                        Generate Token
                    </button>
                </form>

                <div class="pt-4 border-t border-slate-200">
                    <h3 class="text-xs font-bold uppercase tracking-wider text-slate-500 mb-3">Active Tokens</h3>
                    @forelse ($tokens as $token)
                        <div class="flex items-center justify-between py-2.5 border-b border-slate-100 last:border-0">
                            <div>
                                <p class="text-sm font-semibold text-slate-800">{{ $token->name }}</p>
                                <p class="text-xs text-slate-500">Created {{ $token->created_at->diffForHumans() }}</p>
                            </div>
                            <form method="POST" action="{{ route('api-tokens.destroy', $token->id) }}">
                                @csrf
                                @method('DELETE')
                                <button type="submit" class="text-xs font-semibold text-rose-600 hover:text-rose-700 cursor-pointer">Revoke</button>
                            </form>
                        </div>
                    @empty
                        <p class="text-xs text-slate-500">No active API tokens yet.</p>
                    @endforelse
                </div>
            </div>

            {{-- Endpoint Reference --}}
            <div class="lg:col-span-7 bg-white rounded-2xl border border-slate-200/80 p-6 shadow-xs space-y-5">
                <div>
                    <h2 class="text-base font-bold text-slate-900">API V1 Quick Reference</h2>
                    <p class="text-xs text-slate-500 mt-0.5">All protected endpoints require <code class="font-mono text-indigo-600">Authorization: Bearer &lt;token&gt;</code> and <code class="font-mono text-indigo-600">Accept: application/json</code>.</p>
                </div>

                <div class="space-y-4 text-xs">
                    <div class="rounded-xl bg-slate-950 text-slate-200 p-4 space-y-2">
                        <div class="flex items-center gap-2">
                            <span class="px-2 py-0.5 rounded bg-emerald-500/20 text-emerald-300 font-bold">POST</span>
                            <code class="font-mono text-white">/api/v1/receipts/scan</code>
                        </div>
                        <p class="text-slate-400">Upload a receipt image via multipart form-data and receive structured Gemini Vision JSON (optional <code class="text-indigo-300">auto_save=1</code>).</p>
                        <pre class="overflow-x-auto text-[11px] text-indigo-200 pt-1"><code>curl -X POST {{ url('/api/v1/receipts/scan') }} \
  -H "Authorization: Bearer YOUR_TOKEN" \
  -H "Accept: application/json" \
  -F "receipt_image=@receipt.png" \
  -F "auto_save=1"</code></pre>
                    </div>

                    <div class="rounded-xl bg-slate-950 text-slate-200 p-4 space-y-2">
                        <div class="flex items-center gap-2">
                            <span class="px-2 py-0.5 rounded bg-sky-500/20 text-sky-300 font-bold">GET</span>
                            <code class="font-mono text-white">/api/v1/expenses</code>
                        </div>
                        <p class="text-slate-400">List paginated expenses with category metadata and line items. Supports <code class="text-indigo-300">search</code>, <code class="text-indigo-300">category_id</code>, <code class="text-indigo-300">date_from</code>, <code class="text-indigo-300">date_to</code>.</p>
                        <pre class="overflow-x-auto text-[11px] text-indigo-200 pt-1"><code>curl {{ url('/api/v1/expenses') }} \
  -H "Authorization: Bearer YOUR_TOKEN" \
  -H "Accept: application/json"</code></pre>
                    </div>

                    <div class="rounded-xl bg-slate-950 text-slate-200 p-4 space-y-2">
                        <div class="flex items-center gap-2">
                            <span class="px-2 py-0.5 rounded bg-amber-500/20 text-amber-300 font-bold">POST</span>
                            <code class="font-mono text-white">/api/v1/auth/token</code>
                        </div>
                        <p class="text-slate-400">Issue a Sanctum bearer token directly from Flutter mobile sign-in screens.</p>
                        <pre class="overflow-x-auto text-[11px] text-indigo-200 pt-1"><code>curl -X POST {{ url('/api/v1/auth/token') }} \
  -H "Content-Type: application/json" \
  -H "Accept: application/json" \
  -d '{"email":"demo@receiptlens.ai","password":"password","device_name":"flutter-ios"}'</code></pre>
                    </div>
                </div>
            </div>
        </div>
    </div>
@endsection
