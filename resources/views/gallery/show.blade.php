<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1, maximum-scale=5, user-scalable=yes">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <title>{{ $session->client_name }} - {{ $branding['business_name'] ?? 'Photo Gallery' }}</title>

    <!-- PWA -->
    <link rel="manifest" href="/manifest.json">
    <meta name="theme-color" content="{{ $branding['primary_color'] ?? '#3B82F6' }}">
    <meta name="apple-mobile-web-app-capable" content="yes">
    <meta name="apple-mobile-web-app-status-bar-style" content="default">

    <!-- Google Fonts -->
    @if($branding['font_family'] && $branding['font_family'] !== 'Inter')
        <link rel="preconnect" href="https://fonts.googleapis.com">
        <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
        <link href="https://fonts.googleapis.com/css2?family={{ str_replace(' ', '+', $branding['font_family']) }}:wght@400;500;600;700&display=swap" rel="stylesheet">
    @endif

    @vite(['resources/css/app.css', 'resources/js/app.js'])

    <style>
        :root {
            --primary-color: {{ $branding['primary_color'] ?? '#3B82F6' }};
            --secondary-color: {{ $branding['secondary_color'] ?? '#1E40AF' }};
        }
        body {
            font-family: '{{ $branding['font_family'] ?? 'Inter' }}', system-ui, sans-serif;
        }
        .btn-primary {
            background-color: var(--primary-color);
        }
        .btn-primary:hover {
            background-color: var(--secondary-color);
        }
        .text-primary {
            color: var(--primary-color);
        }
        .border-primary {
            border-color: var(--primary-color);
        }
        .ring-primary {
            --tw-ring-color: var(--primary-color);
        }
    </style>
</head>
<body class="bg-gray-50 min-h-screen" x-data="gallery()">
    <!-- Header -->
    <header class="bg-white shadow-sm sticky top-0 z-40">
        <div class="max-w-7xl mx-auto px-4 py-4">
            <div class="flex items-center justify-between">
                <div class="flex items-center space-x-4">
                    @if($branding['logo_path'])
                        <img src="{{ asset('storage/' . $branding['logo_path']) }}"
                             alt="{{ $branding['business_name'] }}"
                             class="h-10">
                    @else
                        <div class="w-10 h-10 rounded-full flex items-center justify-center" style="background-color: var(--primary-color)">
                            <svg class="w-5 h-5 text-white" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M3 9a2 2 0 012-2h.93a2 2 0 001.664-.89l.812-1.22A2 2 0 0110.07 4h3.86a2 2 0 011.664.89l.812 1.22A2 2 0 0018.07 7H19a2 2 0 012 2v9a2 2 0 01-2 2H5a2 2 0 01-2-2V9z"/>
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M15 13a3 3 0 11-6 0 3 3 0 016 0z"/>
                            </svg>
                        </div>
                    @endif
                    <div>
                        <h1 class="font-semibold text-gray-900">{{ $branding['business_name'] }}</h1>
                        <p class="text-sm text-gray-500">Code: {{ $session->access_code }}</p>
                    </div>
                </div>
            </div>
        </div>
    </header>

    <!-- Welcome Section -->
    <div class="bg-white border-b">
        <div class="max-w-7xl mx-auto px-4 py-6">
            <h2 class="text-xl font-semibold text-gray-900">Welcome, {{ $session->client_name }}!</h2>
            <p class="text-gray-600 mt-1">
                {{ $session->session_date->format('F j, Y') }}
                @if($session->session_location) • {{ $session->session_location }} @endif
            </p>
            @if($branding['welcome_message'])
                <p class="text-gray-500 mt-3">{{ $branding['welcome_message'] }}</p>
            @endif
        </div>
    </div>

    <!-- Tabs -->
    <div class="bg-white border-b sticky top-[72px] z-30">
        <div class="max-w-7xl mx-auto px-4">
            <nav class="flex space-x-8">
                <button @click="activeTab = 'proofs'"
                        :class="activeTab === 'proofs' ? 'border-b-2 text-gray-900' : 'text-gray-500'"
                        class="py-4 text-sm font-medium transition"
                        :style="activeTab === 'proofs' ? 'border-color: var(--primary-color)' : ''">
                    Proofs ({{ $proofs->count() }})
                </button>
                @if($finals->count() > 0)
                    <button @click="activeTab = 'finals'"
                            :class="activeTab === 'finals' ? 'border-b-2 text-gray-900' : 'text-gray-500'"
                            class="py-4 text-sm font-medium transition"
                            :style="activeTab === 'finals' ? 'border-color: var(--primary-color)' : ''">
                        Finals ({{ $finals->count() }})
                    </button>
                @endif
            </nav>
        </div>
    </div>

    <!-- Selection Counter (Proofs only) -->
    <div x-show="activeTab === 'proofs'" class="bg-gray-100 border-b">
        <div class="max-w-7xl mx-auto px-4 py-3 flex items-center justify-between">
            <span class="text-sm text-gray-600">
                <span class="font-semibold text-primary" x-text="selectionsCount">{{ $selectionsCount }}</span>
                of {{ $proofs->count() }} photos selected
            </span>
            <button @click="clearAll()"
                    x-show="selectionsCount > 0"
                    class="text-sm text-gray-500 hover:text-gray-700">
                Clear All
            </button>
        </div>
    </div>

    <!-- Main Content -->
    <main class="max-w-7xl mx-auto px-4 py-6 pb-32">
        <!-- Proofs Grid -->
        <div x-show="activeTab === 'proofs'">
            @if($proofs->isEmpty())
                <div class="text-center py-12">
                    <svg class="w-16 h-16 text-gray-300 mx-auto" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M4 16l4.586-4.586a2 2 0 012.828 0L16 16m-2-2l1.586-1.586a2 2 0 012.828 0L20 14m-6-6h.01M6 20h12a2 2 0 002-2V6a2 2 0 00-2-2H6a2 2 0 00-2 2v12a2 2 0 002 2z"/>
                    </svg>
                    <p class="text-gray-500 mt-4">Your photos are being prepared. Check back soon!</p>
                </div>
            @else
                <div class="grid grid-cols-2 sm:grid-cols-3 md:grid-cols-4 lg:grid-cols-5 gap-2 sm:gap-4">
                    @foreach($proofs as $index => $photo)
                        <div class="relative aspect-square cursor-pointer group"
                             @click="openLightbox({{ $index }}, 'proofs')">
                            <!-- Image -->
                            <img src="{{ $photo->getWatermarkedUrl() }}"
                                 alt="Photo {{ $index + 1 }}"
                                 loading="lazy"
                                 class="w-full h-full object-cover rounded-lg">

                            <!-- Selection Overlay -->
                            <div @click.stop="toggleSelection({{ $photo->id }})"
                                 class="absolute inset-0 flex items-center justify-center transition"
                                 :class="selections.includes({{ $photo->id }}) ? 'bg-black bg-opacity-20' : 'bg-transparent'">
                                <!-- Heart Icon -->
                                <div class="absolute top-2 right-2">
                                    <button class="w-10 h-10 rounded-full flex items-center justify-center transition shadow-lg"
                                            :class="selections.includes({{ $photo->id }}) ? 'bg-pink-500 text-white' : 'bg-white bg-opacity-90 text-gray-400 group-hover:text-pink-500'">
                                        <svg class="w-6 h-6" :fill="selections.includes({{ $photo->id }}) ? 'currentColor' : 'none'" stroke="currentColor" viewBox="0 0 24 24">
                                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M4.318 6.318a4.5 4.5 0 000 6.364L12 20.364l7.682-7.682a4.5 4.5 0 00-6.364-6.364L12 7.636l-1.318-1.318a4.5 4.5 0 00-6.364 0z"/>
                                        </svg>
                                    </button>
                                </div>

                                <!-- Selected Checkmark -->
                                <div x-show="selections.includes({{ $photo->id }})"
                                     class="absolute bottom-2 left-2 bg-pink-500 text-white px-2 py-1 rounded text-xs font-medium">
                                    Selected
                                </div>
                            </div>
                        </div>
                    @endforeach
                </div>
            @endif
        </div>

        <!-- Finals Grid -->
        <div x-show="activeTab === 'finals'" x-cloak>
            @if($finals->isEmpty())
                <div class="text-center py-12">
                    <p class="text-gray-500">Your edited photos will appear here when ready.</p>
                </div>
            @else
                @if($branding['thank_you_message'])
                    <div class="bg-green-50 border border-green-200 rounded-lg p-4 mb-6 text-center">
                        <p class="text-green-800">{{ $branding['thank_you_message'] }}</p>
                    </div>
                @endif

                <!-- Download Options -->
                <div class="bg-white rounded-lg shadow p-4 mb-6">
                    <h3 class="font-medium text-gray-900 mb-3">Download Your Photos</h3>
                    <div class="flex flex-col sm:flex-row gap-3">
                        <a href="{{ route('gallery.download.zip', ['code' => $session->access_code, 'resolution' => 'full']) }}"
                           class="flex-1 py-3 px-4 bg-green-600 text-white text-center rounded-lg hover:bg-green-700 transition font-medium">
                            Download All (Full Resolution)
                        </a>
                        <a href="{{ route('gallery.download.zip', ['code' => $session->access_code, 'resolution' => 'web']) }}"
                           class="flex-1 py-3 px-4 bg-gray-100 text-gray-700 text-center rounded-lg hover:bg-gray-200 transition font-medium">
                            Download All (Web Optimized)
                        </a>
                    </div>
                </div>

                <div class="grid grid-cols-2 sm:grid-cols-3 md:grid-cols-4 lg:grid-cols-5 gap-2 sm:gap-4">
                    @foreach($finals as $index => $photo)
                        <div class="relative aspect-square cursor-pointer group"
                             @click="openLightbox({{ $index }}, 'finals')">
                            <img src="{{ $photo->getWebUrl() }}"
                                 alt="Photo {{ $index + 1 }}"
                                 loading="lazy"
                                 class="w-full h-full object-cover rounded-lg">

                            <!-- Download Icon -->
                            <a href="{{ route('gallery.download.single', ['code' => $session->access_code, 'photo' => $photo->id]) }}"
                               @click.stop
                               class="absolute top-2 right-2 w-10 h-10 bg-white bg-opacity-90 rounded-full flex items-center justify-center opacity-0 group-hover:opacity-100 transition shadow-lg">
                                <svg class="w-5 h-5 text-gray-700" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M4 16v1a3 3 0 003 3h10a3 3 0 003-3v-1m-4-4l-4 4m0 0l-4-4m4 4V4"/>
                                </svg>
                            </a>
                        </div>
                    @endforeach
                </div>
            @endif
        </div>
    </main>

    <!-- Submit Selections Button (Fixed Bottom) -->
    <div x-show="activeTab === 'proofs' && selectionsCount > 0" x-cloak
         class="fixed bottom-0 left-0 right-0 bg-white border-t shadow-lg p-4 z-40">
        <div class="max-w-7xl mx-auto">
            <button @click="submitSelections()"
                    :disabled="submitting"
                    class="w-full py-4 px-6 btn-primary text-white font-medium rounded-xl transition text-lg disabled:opacity-50">
                <span x-show="!submitting">Submit <span x-text="selectionsCount"></span> Selections</span>
                <span x-show="submitting">Submitting...</span>
            </button>
        </div>
    </div>

    <!-- Lightbox -->
    <div x-show="lightboxOpen" x-cloak
         class="fixed inset-0 bg-black z-50 flex flex-col"
         @keydown.escape.window="closeLightbox()"
         @keydown.left.window="prevPhoto()"
         @keydown.right.window="nextPhoto()"
         @keydown.space.window.prevent="toggleCurrentSelection()">

        <!-- Lightbox Header -->
        <div class="flex items-center justify-between p-4 text-white">
            <button @click="closeLightbox()" class="p-2 hover:bg-white hover:bg-opacity-10 rounded-full">
                <svg class="w-6 h-6" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M6 18L18 6M6 6l12 12"/>
                </svg>
            </button>
            <span class="text-sm" x-text="(currentIndex + 1) + ' / ' + currentPhotos.length"></span>
            <div class="w-10"></div>
        </div>

        <!-- Lightbox Image -->
        <div class="flex-1 flex items-center justify-center relative overflow-hidden"
             @touchstart="handleTouchStart($event)"
             @touchmove="handleTouchMove($event)"
             @touchend="handleTouchEnd($event)">
            <img :src="currentPhoto?.url" class="max-w-full max-h-full object-contain">

            <!-- Nav Arrows -->
            <button @click="prevPhoto()"
                    class="absolute left-4 p-3 bg-black bg-opacity-50 text-white rounded-full hover:bg-opacity-70 hidden md:block">
                <svg class="w-6 h-6" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M15 19l-7-7 7-7"/>
                </svg>
            </button>
            <button @click="nextPhoto()"
                    class="absolute right-4 p-3 bg-black bg-opacity-50 text-white rounded-full hover:bg-opacity-70 hidden md:block">
                <svg class="w-6 h-6" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 5l7 7-7 7"/>
                </svg>
            </button>
        </div>

        <!-- Lightbox Footer -->
        <div class="p-4 flex items-center justify-center space-x-4">
            <!-- Selection Toggle (Proofs only) -->
            <template x-if="lightboxType === 'proofs'">
                <button @click="toggleCurrentSelection()"
                        class="flex items-center space-x-2 px-6 py-3 rounded-full transition"
                        :class="isCurrentSelected() ? 'bg-pink-500 text-white' : 'bg-white bg-opacity-10 text-white'">
                    <svg class="w-6 h-6" :fill="isCurrentSelected() ? 'currentColor' : 'none'" stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M4.318 6.318a4.5 4.5 0 000 6.364L12 20.364l7.682-7.682a4.5 4.5 0 00-6.364-6.364L12 7.636l-1.318-1.318a4.5 4.5 0 00-6.364 0z"/>
                    </svg>
                    <span x-text="isCurrentSelected() ? 'Selected' : 'Select'"></span>
                </button>
            </template>

            <!-- Download (Finals only) -->
            <template x-if="lightboxType === 'finals'">
                <a :href="currentPhoto?.downloadUrl"
                   class="flex items-center space-x-2 px-6 py-3 bg-green-600 text-white rounded-full">
                    <svg class="w-6 h-6" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M4 16v1a3 3 0 003 3h10a3 3 0 003-3v-1m-4-4l-4 4m0 0l-4-4m4 4V4"/>
                    </svg>
                    <span>Download</span>
                </a>
            </template>
        </div>
    </div>

    <!-- Success Modal -->
    <div x-show="showSuccess" x-cloak
         class="fixed inset-0 bg-black bg-opacity-50 flex items-center justify-center z-50 p-4">
        <div class="bg-white rounded-xl p-8 max-w-md text-center">
            <div class="w-16 h-16 bg-green-100 rounded-full flex items-center justify-center mx-auto mb-4">
                <svg class="w-8 h-8 text-green-600" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M5 13l4 4L19 7"/>
                </svg>
            </div>
            <h3 class="text-xl font-semibold text-gray-900 mb-2">Selections Submitted!</h3>
            <p class="text-gray-600">Your selections have been submitted. You'll receive an email when your edited photos are ready.</p>
            <button @click="showSuccess = false" class="mt-6 px-6 py-2 btn-primary text-white rounded-lg">
                Close
            </button>
        </div>
    </div>

    <script>
        function gallery() {
            return {
                activeTab: '{{ $finals->count() > 0 ? 'finals' : 'proofs' }}',
                selections: @json($proofs->where('is_selected', true)->pluck('id')->toArray()),
                selectionsCount: {{ $selectionsCount }},
                submitting: false,
                showSuccess: false,

                lightboxOpen: false,
                lightboxType: 'proofs',
                currentIndex: 0,
                currentPhotos: [],

                proofPhotos: @json($proofs->map(fn($p) => ['id' => $p->id, 'url' => $p->getWatermarkedUrl()])),
                finalPhotos: @json($finals->map(fn($p) => ['id' => $p->id, 'url' => $p->getWebUrl(), 'downloadUrl' => route('gallery.download.single', ['code' => $session->access_code, 'photo' => $p->id])])),

                touchStartX: 0,
                touchEndX: 0,

                get currentPhoto() {
                    return this.currentPhotos[this.currentIndex] || null;
                },

                toggleSelection(id) {
                    const index = this.selections.indexOf(id);
                    if (index > -1) {
                        this.selections.splice(index, 1);
                    } else {
                        this.selections.push(id);
                    }
                    this.selectionsCount = this.selections.length;

                    // Sync with server
                    fetch(`/gallery/{{ $session->access_code }}/toggle/${id}`, {
                        method: 'POST',
                        headers: {
                            'X-CSRF-TOKEN': '{{ csrf_token() }}',
                            'Content-Type': 'application/json'
                        }
                    });
                },

                clearAll() {
                    if (!confirm('Clear all selections?')) return;

                    fetch('/gallery/{{ $session->access_code }}/clear', {
                        method: 'POST',
                        headers: {
                            'X-CSRF-TOKEN': '{{ csrf_token() }}',
                            'Content-Type': 'application/json'
                        }
                    }).then(response => response.json()).then(data => {
                        this.selections = [];
                        this.selectionsCount = 0;
                    });
                },

                async submitSelections() {
                    if (!confirm(`Submit ${this.selectionsCount} selections?`)) return;

                    this.submitting = true;

                    try {
                        const response = await fetch('/gallery/{{ $session->access_code }}/submit', {
                            method: 'POST',
                            headers: {
                                'X-CSRF-TOKEN': '{{ csrf_token() }}',
                                'Content-Type': 'application/json'
                            }
                        });

                        const data = await response.json();

                        if (data.success) {
                            this.showSuccess = true;
                        } else {
                            alert(data.error || 'Something went wrong');
                        }
                    } catch (e) {
                        alert('Failed to submit selections. Please try again.');
                    } finally {
                        this.submitting = false;
                    }
                },

                openLightbox(index, type) {
                    this.lightboxType = type;
                    this.currentPhotos = type === 'proofs' ? this.proofPhotos : this.finalPhotos;
                    this.currentIndex = index;
                    this.lightboxOpen = true;
                    document.body.style.overflow = 'hidden';
                },

                closeLightbox() {
                    this.lightboxOpen = false;
                    document.body.style.overflow = '';
                },

                prevPhoto() {
                    this.currentIndex = (this.currentIndex - 1 + this.currentPhotos.length) % this.currentPhotos.length;
                },

                nextPhoto() {
                    this.currentIndex = (this.currentIndex + 1) % this.currentPhotos.length;
                },

                isCurrentSelected() {
                    return this.currentPhoto && this.selections.includes(this.currentPhoto.id);
                },

                toggleCurrentSelection() {
                    if (this.lightboxType === 'proofs' && this.currentPhoto) {
                        this.toggleSelection(this.currentPhoto.id);
                    }
                },

                handleTouchStart(event) {
                    this.touchStartX = event.changedTouches[0].screenX;
                },

                handleTouchMove(event) {
                    this.touchEndX = event.changedTouches[0].screenX;
                },

                handleTouchEnd(event) {
                    const diff = this.touchStartX - this.touchEndX;
                    if (Math.abs(diff) > 50) {
                        if (diff > 0) {
                            this.nextPhoto();
                        } else {
                            this.prevPhoto();
                        }
                    }
                }
            }
        }
    </script>
</body>
</html>
