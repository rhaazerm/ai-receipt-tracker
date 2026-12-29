<!DOCTYPE html>
<html lang="en" class="h-full bg-slate-50">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <title>@yield('title', 'Sign In') — {{ config('app.name', 'ReceiptLens AI') }}</title>
    <link rel="preconnect" href="https://fonts.bunny.net">
    <link href="https://fonts.bunny.net/css?family=inter:400,500,600,700,800&display=swap" rel="stylesheet" />
    @vite(['resources/css/app.css', 'resources/js/app.js'])
</head>
<body class="h-full font-sans antialiased text-slate-900">
    <div class="min-h-full grid lg:grid-cols-12">
        {{-- Left Brand Showcase Panel --}}
        <div class="hidden lg:flex lg:col-span-5 xl:col-span-5 flex-col justify-between bg-slate-950 text-white p-10 xl:p-14 relative overflow-hidden">
            <div class="absolute -top-24 -left-24 w-96 h-96 rounded-full bg-indigo-600/25 blur-3xl pointer-events-none"></div>
            <div class="absolute bottom-0 right-0 w-80 h-80 rounded-full bg-emerald-500/15 blur-3xl pointer-events-none"></div>

            <div class="relative z-10 flex items-center gap-3">
                <div class="w-10 h-10 rounded-xl bg-indigo-500 flex items-center justify-center shadow-lg shadow-indigo-500/30">
                    <svg class="w-6 h-6 text-white" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2">
                        <path stroke-linecap="round" stroke-linejoin="round" d="M9 12h6m-6 4h6m2 5l-2-1.5L13 21l-2-1.5L9 21l-2-1.5L5 21V5a2 2 0 012-2h10a2 2 0 012 2v16z" />
                    </svg>
                </div>
                <div>
                    <span class="text-lg font-bold tracking-tight">ReceiptLens AI</span>
                    <span class="ml-2 inline-flex items-center px-2 py-0.5 rounded-full text-[11px] font-semibold bg-indigo-500/20 text-indigo-300 border border-indigo-400/30">Gemini 2.5 Flash</span>
                </div>
            </div>

            <div class="relative z-10 my-auto py-12">
                <p class="text-xs font-semibold uppercase tracking-widest text-indigo-400 mb-3">AI-Powered Expense Automation</p>
                <h1 class="text-3xl xl:text-4xl font-bold tracking-tight leading-tight text-white">
                    Turn paper receipts into structured accounting data in seconds.
                </h1>
                <p class="mt-4 text-slate-300 text-sm leading-relaxed max-w-md">
                    Upload any receipt image to automatically extract merchants, tax breakdowns, itemized line items, and smart expense categories with Gemini Vision AI.
                </p>

                <div class="mt-8 space-y-4">
                    <div class="flex items-start gap-3">
                        <div class="mt-0.5 w-6 h-6 rounded-lg bg-emerald-500/15 border border-emerald-400/30 flex items-center justify-center shrink-0">
                            <svg class="w-3.5 h-3.5 text-emerald-400" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2.5">
                                <path stroke-linecap="round" stroke-linejoin="round" d="M5 13l4 4L19 7" />
                            </svg>
                        </div>
                        <p class="text-sm text-slate-300"><strong class="text-white">Split-Screen Verification:</strong> Inspect original receipt imagery alongside editable line items.</p>
                    </div>
                    <div class="flex items-start gap-3">
                        <div class="mt-0.5 w-6 h-6 rounded-lg bg-emerald-500/15 border border-emerald-400/30 flex items-center justify-center shrink-0">
                            <svg class="w-3.5 h-3.5 text-emerald-400" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2.5">
                                <path stroke-linecap="round" stroke-linejoin="round" d="M5 13l4 4L19 7" />
                            </svg>
                        </div>
                        <p class="text-sm text-slate-300"><strong class="text-white">Real-Time Spend Analytics:</strong> Interactive category charts, filters, and one-click CSV exports.</p>
                    </div>
                    <div class="flex items-start gap-3">
                        <div class="mt-0.5 w-6 h-6 rounded-lg bg-emerald-500/15 border border-emerald-400/30 flex items-center justify-center shrink-0">
                            <svg class="w-3.5 h-3.5 text-emerald-400" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2.5">
                                <path stroke-linecap="round" stroke-linejoin="round" d="M5 13l4 4L19 7" />
                            </svg>
                        </div>
                        <p class="text-sm text-slate-300"><strong class="text-white">Sanctum REST API V1:</strong> Ready for native Flutter & iOS/Android mobile scanning apps.</p>
                    </div>
                </div>
            </div>

            <div class="relative z-10 text-xs text-slate-400 flex items-center justify-between border-t border-slate-800 pt-5">
                <span>Laravel 12 · Tailwind CSS · Alpine.js · Gemini Vision</span>
                <span>USD Multi-Item Ledger</span>
            </div>
        </div>

        {{-- Right Auth Card Panel --}}
        <div class="lg:col-span-7 xl:col-span-7 flex flex-col justify-center px-6 py-12 sm:px-12 lg:px-16 bg-slate-50">
            <div class="w-full max-w-md mx-auto">
                {{-- Mobile brand header --}}
                <div class="lg:hidden flex items-center gap-2.5 mb-8">
                    <div class="w-9 h-9 rounded-xl bg-indigo-600 flex items-center justify-center">
                        <svg class="w-5 h-5 text-white" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2">
                            <path stroke-linecap="round" stroke-linejoin="round" d="M9 12h6m-6 4h6m2 5l-2-1.5L13 21l-2-1.5L9 21l-2-1.5L5 21V5a2 2 0 012-2h10a2 2 0 012 2v16z" />
                        </svg>
                    </div>
                    <span class="text-lg font-bold tracking-tight text-slate-900">ReceiptLens AI</span>
                </div>

                @yield('content')
            </div>
        </div>
    </div>
</body>
</html>
