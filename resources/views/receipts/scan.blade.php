@extends('layouts.app')

@section('title', 'Scan Receipt')

@section('content')
    <div x-data="receiptUploader()" class="max-w-4xl mx-auto space-y-8 relative">
        {{-- Minimal Processing Overlay --}}
        <div x-show="submitting" x-cloak class="fixed inset-0 z-50 bg-slate-900/40 flex items-center justify-center p-4">
            <div class="bg-white rounded-xl p-6 max-w-xs w-full text-center border border-slate-200 shadow-lg">
                <div class="w-8 h-8 mx-auto flex items-center justify-center mb-3">
                    <svg class="w-5 h-5 text-slate-900 animate-spin" fill="none" viewBox="0 0 24 24">
                        <circle class="opacity-20" cx="12" cy="12" r="10" stroke="currentColor" stroke-width="3"></circle>
                        <path class="opacity-90" fill="currentColor" d="M4 12a8 8 0 018-8V0C5.373 0 0 5.373 0 12h4z"></path>
                    </svg>
                </div>
                <h3 class="text-sm font-semibold text-slate-900">Extracting receipt data</h3>
                <p class="mt-1 text-xs text-slate-500">
                    Parsing merchant, tax breakdown, and line items via Gemini Vision...
                </p>
            </div>
        </div>

        {{-- Header --}}
        <div class="flex flex-col sm:flex-row sm:items-center sm:justify-between gap-3">
            <div>
                <a href="{{ route('dashboard') }}" class="text-xs font-medium text-slate-500 hover:text-slate-900">&larr; Back to Expenses</a>
                <h1 class="mt-1.5 text-xl font-semibold tracking-tight text-slate-900">Scan Receipt</h1>
                <p class="mt-1 text-sm text-slate-500">Upload a receipt image or run one of the sample receipts below.</p>
            </div>

            <div class="inline-flex items-center gap-2 px-3 py-1 rounded-md text-xs font-medium bg-white border border-slate-200 text-slate-600 self-start sm:self-auto">
                <span class="w-1.5 h-1.5 rounded-full {{ $hasGeminiKey ? 'bg-emerald-500' : 'bg-amber-500' }}"></span>
                {{ $hasGeminiKey ? config('services.gemini.model', 'gemini-3.5-flash-lite').' Active' : 'Sample Preview Mode' }}
            </div>
        </div>

        @if ($errors->any())
            <div class="rounded-lg bg-red-50/60 border border-red-200 p-4 text-xs text-red-700">
                <p class="font-semibold mb-1">Unable to process receipt</p>
                <ul class="list-disc list-inside space-y-0.5">
                    @foreach ($errors->all() as $error)
                        <li>{{ $error }}</li>
                    @endforeach
                </ul>
            </div>
        @endif

        {{-- Drag & Drop Upload Surface --}}
        <form method="POST"
              action="{{ route('receipts.scan') }}"
              enctype="multipart/form-data"
              @submit="submitting = true"
              class="bg-white rounded-xl border border-slate-200 p-6">
            @csrf

            <div @dragover.prevent="dragging = true"
                 @dragleave.prevent="dragging = false"
                 @drop.prevent="handleDrop($event)"
                 :class="dragging ? 'border-indigo-600 bg-slate-50' : 'border-slate-200 bg-slate-50/50 hover:border-slate-300'"
                 class="relative rounded-lg border border-dashed p-8 sm:p-10 text-center transition">

                <input type="file"
                       x-ref="fileInput"
                       name="receipt_image"
                       accept=".jpg,.jpeg,.png,.webp,image/jpeg,image/png,image/webp"
                       @change="handleFileSelect($event)"
                       class="hidden">

                {{-- Empty State --}}
                <div x-show="!previewUrl" class="space-y-3">
                    <div class="w-10 h-10 mx-auto rounded-lg bg-white border border-slate-200 text-slate-600 flex items-center justify-center">
                        <svg class="w-5 h-5" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="1.6">
                            <path stroke-linecap="round" stroke-linejoin="round" d="M7 16a4 4 0 01-.88-7.903A5 5 0 1115.9 6L16 6a5 5 0 011 9.9M15 13l-3-3m0 0l-3 3m3-3v12" />
                        </svg>
                    </div>
                    <div>
                        <p class="text-sm font-medium text-slate-900">Drop receipt image here, or browse</p>
                        <p class="text-xs text-slate-500 mt-1">JPG, PNG, or WEBP up to 10 MB</p>
                    </div>
                    <div class="pt-1">
                        <button type="button"
                                @click="$refs.fileInput.click()"
                                class="inline-flex items-center px-3.5 py-1.5 rounded-lg bg-white border border-slate-200 hover:bg-slate-50 text-slate-800 text-xs font-medium transition cursor-pointer">
                            Choose file
                        </button>
                    </div>
                </div>

                {{-- Selected File Preview --}}
                <div x-show="previewUrl" x-cloak class="flex flex-col sm:flex-row items-center justify-center gap-6">
                    <img :src="previewUrl" alt="Receipt preview" class="w-28 h-36 object-cover rounded-lg border border-slate-200 bg-white">
                    <div class="text-left space-y-2 max-w-xs">
                        <p class="text-xs font-medium text-emerald-700">Ready to extract</p>
                        <p class="text-sm font-medium text-slate-900 break-all" x-text="fileName"></p>
                        <p class="text-xs text-slate-500 tabular-nums" x-text="fileSizeLabel"></p>
                        <div class="pt-2 flex items-center gap-3">
                            <button type="submit"
                                    class="inline-flex items-center gap-1.5 px-4 py-2 rounded-lg bg-indigo-600 hover:bg-indigo-700 text-white text-xs font-medium transition cursor-pointer">
                                Extract fields
                                <span aria-hidden="true">&rarr;</span>
                            </button>
                            <button type="button"
                                    @click="clearFile()"
                                    class="text-xs font-medium text-slate-500 hover:text-slate-900 cursor-pointer">
                                Remove
                            </button>
                        </div>
                    </div>
                </div>
            </div>
        </form>

        {{-- 3 Sample Receipts --}}
        <div class="space-y-3">
            <div>
                <h2 class="text-sm font-semibold text-slate-900">Sample Receipts</h2>
                <p class="text-xs text-slate-500 mt-0.5">Test structured extraction and line-item verification immediately with a pre-rendered receipt.</p>
            </div>

            <div class="grid grid-cols-1 md:grid-cols-3 gap-4">
                @foreach ($samples as $sample)
                    <form method="POST"
                          action="{{ route('receipts.scan') }}"
                          @submit="submitting = true"
                          class="bg-white rounded-xl border border-slate-200 p-4 hover:border-slate-300 transition flex flex-col justify-between">
                        @csrf
                        <input type="hidden" name="sample_key" value="{{ $sample['key'] }}">

                        <div class="rounded-lg bg-slate-50 border border-slate-200/80 overflow-hidden mb-3.5 h-44 flex items-center justify-center p-2">
                            <img src="{{ asset($sample['path']) }}"
                                 alt="{{ $sample['label'] }}"
                                 class="max-h-full w-auto object-contain rounded">
                        </div>

                        <div class="space-y-3">
                            <div>
                                <div class="flex items-center gap-2">
                                    <span class="w-1.5 h-1.5 rounded-full" style="background-color: {{ $sample['badge_color'] }}"></span>
                                    <h3 class="text-sm font-medium text-slate-900">{{ $sample['label'] }}</h3>
                                </div>
                                <p class="text-xs text-slate-500 mt-0.5 tabular-nums">{{ $sample['subtitle'] }}</p>
                            </div>

                            <button type="submit"
                                    class="w-full py-1.5 px-3 rounded-lg bg-white border border-slate-200 hover:bg-slate-50 text-slate-800 text-xs font-medium transition cursor-pointer">
                                Try Sample Receipt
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
