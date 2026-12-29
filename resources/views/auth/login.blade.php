@extends('layouts.guest')

@section('title', 'Sign In')

@section('content')
    <div class="bg-white rounded-2xl shadow-sm border border-slate-200/80 p-8">
        <div class="mb-6">
            <h2 class="text-2xl font-bold tracking-tight text-slate-900">Welcome back</h2>
            <p class="mt-1.5 text-sm text-slate-600">Sign in to manage your AI-scanned receipts and expense analytics.</p>
        </div>

        {{-- One-Click Demo Login Box --}}
        <div class="mb-6 rounded-xl bg-indigo-50/80 border border-indigo-200/80 p-4">
            <div class="flex items-start justify-between gap-3 mb-3">
                <div>
                    <p class="text-xs font-semibold uppercase tracking-wider text-indigo-700">Instant Recruiter &amp; Client Preview</p>
                    <p class="text-xs text-slate-600 mt-0.5">Explore 15 pre-seeded USD expenses, charts, and sample receipt scanning with one click.</p>
                </div>
            </div>
            <form method="POST" action="{{ route('demo.login') }}">
                @csrf
                <button type="submit"
                        class="w-full inline-flex items-center justify-center gap-2 px-4 py-2.5 rounded-lg bg-indigo-600 hover:bg-indigo-700 text-white text-sm font-semibold shadow-sm shadow-indigo-600/20 transition cursor-pointer">
                    <svg class="w-4 h-4" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2">
                        <path stroke-linecap="round" stroke-linejoin="round" d="M13 10V3L4 14h7v7l9-11h-7z" />
                    </svg>
                    One-Click Demo Login
                </button>
            </form>
            <p class="mt-2 text-[11px] text-slate-500 text-center">
                Demo credentials: <code class="font-mono text-slate-700">demo@receiptlens.ai</code> / <code class="font-mono text-slate-700">password</code>
            </p>
        </div>

        <div class="relative my-6">
            <div class="absolute inset-0 flex items-center">
                <div class="w-full border-t border-slate-200"></div>
            </div>
            <div class="relative flex justify-center text-xs uppercase">
                <span class="bg-white px-3 text-slate-400 font-medium">Or sign in with email</span>
            </div>
        </div>

        <form method="POST" action="{{ route('login.store') }}" class="space-y-4">
            @csrf

            <div>
                <label for="email" class="block text-sm font-medium text-slate-700 mb-1.5">Email address</label>
                <input id="email"
                       name="email"
                       type="email"
                       value="{{ old('email') }}"
                       required
                       autofocus
                       autocomplete="username"
                       placeholder="you@company.com"
                       class="block w-full rounded-lg border border-slate-300 bg-white px-3.5 py-2.5 text-sm text-slate-900 placeholder:text-slate-400 focus:border-indigo-500 focus:ring-2 focus:ring-indigo-500/20 focus:outline-none transition">
                @error('email')
                    <p class="mt-1.5 text-xs text-rose-600">{{ $message }}</p>
                @enderror
            </div>

            <div>
                <label for="password" class="block text-sm font-medium text-slate-700 mb-1.5">Password</label>
                <input id="password"
                       name="password"
                       type="password"
                       required
                       autocomplete="current-password"
                       placeholder="••••••••"
                       class="block w-full rounded-lg border border-slate-300 bg-white px-3.5 py-2.5 text-sm text-slate-900 placeholder:text-slate-400 focus:border-indigo-500 focus:ring-2 focus:ring-indigo-500/20 focus:outline-none transition">
                @error('password')
                    <p class="mt-1.5 text-xs text-rose-600">{{ $message }}</p>
                @enderror
            </div>

            <div class="flex items-center justify-between pt-1">
                <label class="inline-flex items-center gap-2 text-sm text-slate-600 cursor-pointer">
                    <input type="checkbox" name="remember" class="rounded border-slate-300 text-indigo-600 focus:ring-indigo-500">
                    <span>Remember me</span>
                </label>
            </div>

            <button type="submit"
                    class="w-full py-2.5 px-4 rounded-lg bg-slate-900 hover:bg-slate-800 text-white text-sm font-semibold transition cursor-pointer">
                Sign In
            </button>
        </form>

        <p class="mt-6 text-center text-sm text-slate-600">
            New to ReceiptLens AI?
            <a href="{{ route('register') }}" class="font-semibold text-indigo-600 hover:text-indigo-700">Create a free account</a>
        </p>
    </div>
@endsection
