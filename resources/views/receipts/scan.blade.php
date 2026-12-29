@extends('layouts.app')

@section('title', 'Scan Receipt with AI')

@section('content')
    <div x-data="receiptUploader()" class="max-w-5xl mx-auto space-y-8 relative">
        {{-- Full-Screen Scanning Overlay --}}
        <div x-show="submitting" x-cloak class="fixed inset-0 z-50 bg-slate-950/70 backdrop-blur-xs flex items-center justify-center p-4">
            <div class="bg-white rounded-2xl p-8 max-w-sm w-full text-center shadow-2xl border border-slate-200">
                <div class="w-14 h-14 mx-auto rounded-2xl bg-indigo-50 flex items-center justify-center mb-4">
                    <svg class="w-8 h-8 text-indigo-600 animate-spin" fill="none" viewBox="0 0 24 24">
                        <circle class="opacity-25" cx="12" cy="12" r="10" stroke="currentColor" stroke-width="4"></circle>
                        <path class="opacity-75" fill="currentColor" d="M4 12a8 8 0 018-8V0C5.373 0 0 5.373 0 12h4zm2 5.291A7.962 7.962 0 014 12H0c0 3.042 1.135 5.824 3 7.938l3-2.647z"></path>
                    </svg>
                </div>
                <h3 class="text-lg font-bold text-slate-900">Analyzing Receipt with AI...</h3>
                <p class="mt-2 text-sm text-slate-600">
                    Extracting merchant details, transaction date, taxes, category, and itemized line items via Gemini Vision.
                </p>
            </div>
        </div>

        {{-- Header --}}
        <div class="flex flex-col sm:flex-row sm:items-center sm:justify-between gap-4">
            <div>
                <a href="{{ route('dashboard') }}" class="text-xs font-semibold text-indigo-600 hover:text-indigo-700">&larr; Back to Dashboard</a>
                <h1 class="mt-1 text-2xl font-bold tracking-tight text-slate-900">AI Receipt Scanner</h1>
                <p class="mt-1 text-sm text-slate-600">Upload a receipt photo or try one of our sample receipts to inspect structured extraction in real time.</p>
            </div>

            <div class="inline-flex items-center gap-2 px-3 py-1.5 rounded-full text-xs font-semibold border {{ $hasGeminiKey ? 'bg-emerald-50 border-emerald-200 text-emerald-700' : 'bg-amber-50 border-amber-200 text-amber-800' }}">
                <span class="w-2 h-2 rounded-full {{ $hasGeminiKey ? 'bg-emerald-500' : 'bg-amber-500' }}"></span>
                {{ $hasGeminiKey ? 'Gemini 2.5 Flash Live' : 'Demo Preview Ready (Add GEMINI_API_KEY for custom uploads)' }}
            </div>
        </div>

        @if ($errors->any())
            <div class="rounded-xl bg-rose-50 border border-rose-200 p-4 text-sm text-rose-800">
                <p class="font-semibold mb-1">Could not process receipt:</p>
                <ul class="list-disc list-inside space-y-0.5 text-xs">
                    @foreach ($errors->all() as $error)
                        <li>{{ $error }}</li>
                    @endforeach
                </ul>
            </div>
        @endif

        {{-- Drag & Drop Upload Card --}}
        <form method="POST"
              action="{{ route('receipts.scan') }}"
              enctype="multipart/form-data"
              @submit="submitting = true"
              class="bg-white rounded-2xl border border-slate-200/80 p-6 sm:p-8 shadow-xs">
            @csrf

            <div @dragover.prevent="dragging = true"
                 @dragleave.prevent="dragging = false"
                 @drop.prevent="handleDrop($event)"
                 :class="dragging ? 'border-indigo-500 bg-indigo-50/50' : 'border-slate-300 bg-slate-50/60 hover:border-indigo-400'"
                 class="relative rounded-2xl border-2 border-dashed p-8 sm:p-12 text-center transition">

                <input type="file"
                       x-ref="fileInput"
                       name="receipt_image"
                       accept=".jpg,.jpeg,.png,.webp,image/jpeg,image/png,image/webp"
                       @change="handleFileSelect($event)"
                       class="hidden">

                {{-- Empty State --}}
                <div x-show="!previewUrl" class="space-y-4">
                    <div class="w-14 h-14 mx-auto rounded-2xl bg-indigo-600/10 text-indigo-600 flex items-center justify-center">
                        <svg class="w-7 h-7" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="1.8">
                            <path stroke-linecap="round" stroke-linejoin="round" d="M7 16a4 4 0 01-.88-7.903A5 5 0 1115.9 6L16 6a5 5 0 011 9.9M15 13l-3-3m0 0l-3 3m3-3v12" />
                        </svg>
                    </div>
                    <div>
                        <p class="text-base font-semibold text-slate-900">Drag &amp; drop your receipt image here</p>
                        <p class="text-sm text-slate-500 mt-1">Supports JPG, PNG, and WEBP files up to 10 MB</p>
                    </div>
                    <div>
                        <button type="button"
                                @click="$refs.fileInput.click()"
                                class="inline-flex items-center gap-2 px-5 py-2.5 rounded-lg bg-white border border-slate-300 hover:bg-slate-50 text-slate-800 text-sm font-semibold shadow-xs transition cursor-pointer">
                            Browse Files
                        </button>
                    </div>
                </div>

                {{-- Selected File Preview --}}
                <div x-show="previewUrl" x-cloak class="flex flex-col sm:flex-row items-center justify-center gap-6">
                    <img :src="previewUrl" alt="Receipt preview" class="w-36 h-44 object-cover rounded-xl border border-slate-200 shadow-sm bg-white">
                    <div class="text-left space-y-2 max-w-xs">
                        <span class="inline-flex items-center px-2.5 py-0.5 rounded-full text-xs font-semibold bg-emerald-50 text-emerald-700">Ready for AI Scan</span>
                        <p class="text-sm font-bold text-slate-900 break-all" x-text="fileName"></p>
                        <p class="text-xs text-slate-500" x-text="fileSizeLabel"></p>
                        <div class="pt-2 flex items-center gap-3">
                            <button type="submit"
                                    class="inline-flex items-center gap-2 px-5 py-2.5 rounded-lg bg-indigo-600 hover:bg-indigo-700 text-white text-sm font-semibold shadow-sm shadow-indigo-600/20 transition cursor-pointer">
                                <svg class="w-4 h-4" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2">
                                    <path stroke-linecap="round" stroke-linejoin="round" d="M13 10V3L4 14h7v7l9-11h-7z" />
                                </svg>
                                Extract with AI
                            </button>
                            <button type="button"
                                    @click="clearFile()"
                                    class="text-xs font-semibold text-slate-500 hover:text-rose-600 cursor-pointer">
                                Remove
                            </button>
                        </div>
                    </div>
                </div>
            </div>
        </form>

        {{-- 3 Try Sample Receipt Buttons --}}
        <div class="space-y-4">
            <div class="flex items-center justify-between">
                <div>
                    <h2 class="text-base font-bold text-slate-900">Try a Sample Receipt</h2>
                    <p class="text-xs text-slate-500 mt-0.5">No receipt on hand? Click any realistic receipt below to test the full AI extraction &amp; review pipeline.</p>
                </div>
            </div>

            <div class="grid grid-cols-1 md:grid-cols-3 gap-5">
                @foreach ($samples as $sample)
                    <form method="POST"
                          action="{{ route('receipts.scan') }}"
                          @submit="submitting = true"
                          class="bg-white rounded-2xl border border-slate-200/80 p-4 shadow-xs hover:border-indigo-400 hover:shadow-md transition flex flex-col justify-between group">
                        @csrf
                        <input type="hidden" name="sample_key" value="{{ $sample['key'] }}">

                        <div class="rounded-xl bg-slate-100 border border-slate-200/70 overflow-hidden mb-4 h-48 flex items-center justify-center p-2">
                            <img src="{{ asset($sample['path']) }}"
                                 alt="{{ $sample['label'] }}"
                                 class="max-h-full w-auto object-contain rounded shadow-xs group-hover:scale-[1.03] transition">
                        </div>

                        <div class="space-y-3">
                            <div>
                                <div class="flex items-center gap-2">
                                    <span class="w-2.5 h-2.5 rounded-full" style="background-color: {{ $sample['badge_color'] }}"></span>
                                    <h3 class="text-sm font-bold text-slate-900">{{ $sample['label'] }}</h3>
                                </div>
                                <p class="text-xs text-slate-500 mt-1">{{ $sample['subtitle'] }}</p>
                            </div>

                            <button type="submit"
                                    class="w-full py-2 px-3 rounded-lg bg-slate-900 group-hover:bg-indigo-600 text-white text-xs font-semibold transition cursor-pointer">
                                Try Sample Receipt &rarr;
                            </button>
                        </div>
                    </form>
                @endforeach
            </div>
        </div>
    </div>
@endsection

@push('scripts')
<script>
    function receiptUploader() {
        return {
            dragging: false,
            submitting: false,
            previewUrl: null,
            fileName: '',
            fileSizeLabel: '',
            handleFileSelect(event) {
                const file = event.target.files[0];
                if (file) this.loadPreview(file);
            },
            handleDrop(event) {
                this.dragging = false;
                const file = event.dataTransfer.files[0];
                if (!file) return;
                const dt = new DataTransfer();
                dt.items.add(file);
                this.$refs.fileInput.files = dt.files;
                this.loadPreview(file);
            },
            loadPreview(file) {
                this.fileName = file.name;
                this.fileSizeLabel = (file.size / 1024 / 1024).toFixed(2) + ' MB · ' + (file.type || 'image');
                const reader = new FileReader();
                reader.onload = (e) => {
                    this.previewUrl = e.target.result;
                };
                reader.readAsDataURL(file);
            },
            clearFile() {
                this.previewUrl = null;
                this.fileName = '';
                this.fileSizeLabel = '';
                this.$refs.fileInput.value = '';
            }
        };
    }
</script>
@endpush
