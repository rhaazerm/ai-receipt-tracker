@extends('layouts.app')

@section('title', 'API Keys')

@section('content')
    <div class="max-w-5xl mx-auto space-y-8">
        <div>
            <h1 class="text-xl font-semibold tracking-tight text-slate-900">API Keys &amp; Mobile Endpoints</h1>
            <p class="mt-1 text-sm text-slate-500">Manage Laravel Sanctum bearer tokens for Flutter mobile apps and programmatic integrations.</p>
        </div>

        @if ($newPlainTextToken)
            <div class="rounded-xl bg-white border border-slate-200 p-5 space-y-3" x-data="{ copied: false }">
                <div class="flex items-center justify-between gap-4">
                    <div class="flex items-center gap-2">
                        <span class="w-2 h-2 rounded-full bg-emerald-500"></span>
                        <span class="text-xs font-semibold text-slate-900">Personal Access Token Created</span>
                    </div>
                    <button type="button"
                            @click="navigator.clipboard.writeText('{{ $newPlainTextToken }}'); copied = true; setTimeout(() => copied = false, 2000)"
                            class="px-3 py-1 rounded-md border border-slate-200 hover:bg-slate-50 text-xs font-medium text-slate-700 transition cursor-pointer"
                            x-text="copied ? 'Copied' : 'Copy token'">
                    </button>
                </div>
                <code class="block font-mono text-xs bg-slate-50 border border-slate-200 rounded-lg px-3.5 py-2.5 break-all text-slate-900">
                    {{ $newPlainTextToken }}
                </code>
                <p class="text-xs text-slate-500">This token will only be displayed once. Store it securely in your client keychain.</p>
            </div>
        @endif

        <div class="grid grid-cols-1 lg:grid-cols-12 gap-6 items-start">
            {{-- Token Manager --}}
            <div class="lg:col-span-5 bg-white rounded-xl border border-slate-200 p-6 space-y-6">
                <div>
                    <h2 class="text-sm font-semibold text-slate-900">Create Token</h2>
                    <p class="text-xs text-slate-500 mt-0.5">Tokens authenticate requests to <code class="font-mono text-slate-700">/api/v1/*</code>.</p>
                </div>

                <form method="POST" action="{{ route('api-tokens.store') }}" class="space-y-3">
                    @csrf
                    <div>
                        <label for="token_name" class="block text-xs font-medium text-slate-700 mb-1.5">Token label</label>
                        <input id="token_name"
                               name="token_name"
                               type="text"
                               required
                               placeholder="e.g. Flutter iOS App"
                               class="w-full rounded-lg border border-slate-200 px-3 py-2 text-sm text-slate-900 placeholder:text-slate-400 focus:border-indigo-600 focus:ring-1 focus:ring-indigo-600 focus:outline-none">
                        @error('token_name')
                            <p class="mt-1 text-xs text-red-600">{{ $message }}</p>
                        @enderror
                    </div>
                    <button type="submit"
                            class="w-full py-2 px-4 rounded-lg bg-indigo-600 hover:bg-indigo-700 text-white text-xs font-medium transition cursor-pointer">
                        Generate Token
                    </button>
                </form>

                <div class="pt-5 border-t border-slate-200">
                    <h3 class="text-[11px] font-medium uppercase tracking-wider text-slate-500 mb-3">Active Tokens</h3>
                    @forelse ($tokens as $token)
                        <div class="flex items-center justify-between py-2.5 border-b border-slate-100 last:border-0">
                            <div>
                                <p class="text-xs font-medium text-slate-900">{{ $token->name }}</p>
                                <p class="text-[11px] text-slate-500 tabular-nums">Created {{ $token->created_at->format('M d, Y') }}</p>
                            </div>
                            <form method="POST" action="{{ route('api-tokens.destroy', $token->id) }}">
                                @csrf
                                @method('DELETE')
                                <button type="submit" class="text-xs font-medium text-slate-500 hover:text-red-600 transition cursor-pointer">Revoke</button>
                            </form>
                        </div>
                    @empty
                        <p class="text-xs text-slate-500">No active tokens issued.</p>
                    @endforelse
                </div>
            </div>

            {{-- Endpoint Reference --}}
            <div class="lg:col-span-7 bg-white rounded-xl border border-slate-200 p-6 space-y-5">
                <div>
                    <h2 class="text-sm font-semibold text-slate-900">REST API V1 Reference</h2>
                    <p class="text-xs text-slate-500 mt-0.5">Include <code class="font-mono text-slate-700">Authorization: Bearer &lt;token&gt;</code> and <code class="font-mono text-slate-700">Accept: application/json</code>.</p>
                </div>

                <div class="space-y-4 text-xs">
                    <div class="rounded-lg border border-slate-200 overflow-hidden">
                        <div class="px-3.5 py-2 bg-slate-50 border-b border-slate-200 flex items-center gap-2">
                            <span class="font-mono text-[11px] font-semibold text-slate-900">POST</span>
                            <code class="font-mono text-slate-600">/api/v1/receipts/scan</code>
                        </div>
                        <div class="p-3.5 space-y-2 bg-white">
                            <p class="text-slate-500">Upload a multipart receipt image for Gemini Vision OCR extraction (pass <code class="font-mono text-slate-700">auto_save=1</code> to persist immediately).</p>
                            <pre class="overflow-x-auto rounded-md bg-slate-50 border border-slate-200 p-3 text-[11px] font-mono text-slate-800"><code>curl -X POST {{ url('/api/v1/receipts/scan') }} \
  -H "Authorization: Bearer YOUR_TOKEN" \
  -H "Accept: application/json" \
  -F "receipt_image=@receipt.png" \
  -F "auto_save=1"</code></pre>
                        </div>
                    </div>

                    <div class="rounded-lg border border-slate-200 overflow-hidden">
                        <div class="px-3.5 py-2 bg-slate-50 border-b border-slate-200 flex items-center gap-2">
                            <span class="font-mono text-[11px] font-semibold text-slate-900">GET</span>
                            <code class="font-mono text-slate-600">/api/v1/expenses</code>
                        </div>
                        <div class="p-3.5 space-y-2 bg-white">
                            <p class="text-slate-500">Retrieve paginated expenses with category metadata and line items. Supports <code class="font-mono text-slate-700">search</code>, <code class="font-mono text-slate-700">category_id</code>, <code class="font-mono text-slate-700">date_from</code>, <code class="font-mono text-slate-700">date_to</code>.</p>
                            <pre class="overflow-x-auto rounded-md bg-slate-50 border border-slate-200 p-3 text-[11px] font-mono text-slate-800"><code>curl {{ url('/api/v1/expenses') }} \
  -H "Authorization: Bearer YOUR_TOKEN" \
  -H "Accept: application/json"</code></pre>
                        </div>
                    </div>

                    <div class="rounded-lg border border-slate-200 overflow-hidden">
                        <div class="px-3.5 py-2 bg-slate-50 border-b border-slate-200 flex items-center gap-2">
                            <span class="font-mono text-[11px] font-semibold text-slate-900">POST</span>
                            <code class="font-mono text-slate-600">/api/v1/auth/token</code>
                        </div>
                        <div class="p-3.5 space-y-2 bg-white">
                            <p class="text-slate-500">Exchange credentials for a Sanctum bearer token from a mobile login screen.</p>
                            <pre class="overflow-x-auto rounded-md bg-slate-50 border border-slate-200 p-3 text-[11px] font-mono text-slate-800"><code>curl -X POST {{ url('/api/v1/auth/token') }} \
  -H "Content-Type: application/json" \
  -H "Accept: application/json" \
  -d '{"email":"demo@receiptlens.ai","password":"password","device_name":"flutter-ios"}'</code></pre>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>
@endsection
