<x-app-layout>
    <x-slot name="header">
        <div class="flex items-center justify-between">
            <div class="flex items-center space-x-4">
                <a href="{{ route('admin.sessions.index') }}" class="text-gray-500 hover:text-gray-700">
                    <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M15 19l-7-7 7-7"/>
                    </svg>
                </a>
                <div>
                    <h2 class="font-semibold text-xl text-gray-800 leading-tight">
                        {{ $session->client_name }}
                    </h2>
                    <p class="text-sm text-gray-500">{{ $session->session_date->format('F j, Y') }} @if($session->session_location) • {{ $session->session_location }} @endif</p>
                </div>
            </div>
            <div class="flex items-center space-x-3">
                @php $badge = $session->status_badge; @endphp
                <span class="inline-flex items-center px-3 py-1 rounded-full text-sm font-medium
                    {{ $badge['color'] === 'green' ? 'bg-green-100 text-green-800' : '' }}
                    {{ $badge['color'] === 'yellow' ? 'bg-yellow-100 text-yellow-800' : '' }}
                    {{ $badge['color'] === 'blue' ? 'bg-blue-100 text-blue-800' : '' }}
                    {{ $badge['color'] === 'purple' ? 'bg-purple-100 text-purple-800' : '' }}
                    {{ $badge['color'] === 'red' ? 'bg-red-100 text-red-800' : '' }}
                    {{ $badge['color'] === 'gray' ? 'bg-gray-100 text-gray-800' : '' }}">
                    {{ $badge['label'] }}
                </span>
                <a href="{{ route('admin.sessions.edit', $session) }}"
                   class="px-4 py-2 bg-gray-100 text-gray-700 rounded-lg hover:bg-gray-200 transition">
                    Edit
                </a>
            </div>
        </div>
    </x-slot>

    <div class="py-6" x-data="sessionManager()">
        <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8">
            <!-- Session Info Card -->
            <div class="bg-white rounded-lg shadow mb-6 p-6">
                <div class="grid grid-cols-1 md:grid-cols-2 lg:grid-cols-4 gap-6">
                    <div>
                        <p class="text-sm text-gray-500">Access Code</p>
                        <div class="flex items-center space-x-2 mt-1">
                            <code class="text-lg font-mono font-semibold bg-gray-100 px-3 py-1 rounded">{{ $session->access_code }}</code>
                            <button onclick="copyToClipboard('{{ $session->access_code }}')" class="text-gray-400 hover:text-gray-600" title="Copy">
                                <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M8 5H6a2 2 0 00-2 2v12a2 2 0 002 2h10a2 2 0 002-2v-1M8 5a2 2 0 002 2h2a2 2 0 002-2M8 5a2 2 0 012-2h2a2 2 0 012 2m0 0h2a2 2 0 012 2v3m2 4H10m0 0l3-3m-3 3l3 3"/>
                                </svg>
                            </button>
                        </div>
                    </div>
                    <div>
                        <p class="text-sm text-gray-500">Client Email</p>
                        <p class="mt-1 text-gray-900">{{ $session->client_email }}</p>
                    </div>
                    <div>
                        <p class="text-sm text-gray-500">Expires</p>
                        <p class="mt-1 text-gray-900">{{ $session->access_expires_at->format('F j, Y') }}</p>
                        @if($session->access_expires_at->diffInDays(now()) < 30)
                            <p class="text-xs text-red-600">Expires in {{ $session->access_expires_at->diffForHumans() }}</p>
                        @endif
                    </div>
                    <div>
                        <p class="text-sm text-gray-500">Gallery Link</p>
                        <div class="flex items-center space-x-2 mt-1">
                            <a href="{{ $session->getGalleryUrl() }}" target="_blank" class="text-blue-600 hover:underline text-sm truncate">
                                View Gallery
                            </a>
                            <button onclick="copyToClipboard('{{ $session->getGalleryUrl() }}')" class="text-gray-400 hover:text-gray-600" title="Copy link">
                                <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M8 5H6a2 2 0 00-2 2v12a2 2 0 002 2h10a2 2 0 002-2v-1M8 5a2 2 0 002 2h2a2 2 0 002-2M8 5a2 2 0 012-2h2a2 2 0 012 2m0 0h2a2 2 0 012 2v3m2 4H10m0 0l3-3m-3 3l3 3"/>
                                </svg>
                            </button>
                        </div>
                    </div>
                </div>

                <!-- Quick Actions -->
                <div class="mt-6 pt-6 border-t flex flex-wrap gap-3">
                    <form method="POST" action="{{ route('admin.sessions.resend-email', $session) }}" class="inline">
                        @csrf
                        <button type="submit" class="px-4 py-2 text-sm bg-gray-100 text-gray-700 rounded-lg hover:bg-gray-200 transition">
                            Resend Access Email
                        </button>
                    </form>

                    <div x-data="{ showExtend: false }" class="inline">
                        <button @click="showExtend = true" class="px-4 py-2 text-sm bg-gray-100 text-gray-700 rounded-lg hover:bg-gray-200 transition">
                            Extend Expiration
                        </button>
                        <div x-show="showExtend" x-cloak class="fixed inset-0 bg-black bg-opacity-50 flex items-center justify-center z-50">
                            <div class="bg-white rounded-lg p-6 w-96" @click.away="showExtend = false">
                                <h3 class="font-semibold text-lg mb-4">Extend Expiration</h3>
                                <form method="POST" action="{{ route('admin.sessions.extend', $session) }}">
                                    @csrf
                                    <input type="number" name="days" value="365" min="1" class="w-full rounded-lg border-gray-300 mb-4">
                                    <div class="flex justify-end space-x-3">
                                        <button type="button" @click="showExtend = false" class="px-4 py-2 text-gray-700">Cancel</button>
                                        <button type="submit" class="px-4 py-2 bg-blue-600 text-white rounded-lg">Extend</button>
                                    </div>
                                </form>
                            </div>
                        </div>
                    </div>

                    @if($session->selections_count > 0)
                        <a href="{{ route('admin.sessions.export-selections', $session) }}"
                           class="px-4 py-2 text-sm bg-gray-100 text-gray-700 rounded-lg hover:bg-gray-200 transition">
                            Export Selections CSV
                        </a>
                    @endif
                </div>
            </div>

            <!-- Stats -->
            <div class="grid grid-cols-2 md:grid-cols-4 gap-4 mb-6">
                <div class="bg-white rounded-lg shadow p-4 text-center">
                    <p class="text-3xl font-bold text-gray-900">{{ $session->proofs_count }}</p>
                    <p class="text-sm text-gray-500">Proofs</p>
                </div>
                <div class="bg-white rounded-lg shadow p-4 text-center">
                    <p class="text-3xl font-bold text-pink-600">{{ $session->selections_count }}</p>
                    <p class="text-sm text-gray-500">Selections</p>
                </div>
                <div class="bg-white rounded-lg shadow p-4 text-center">
                    <p class="text-3xl font-bold text-green-600">{{ $session->finals_count }}</p>
                    <p class="text-sm text-gray-500">Finals</p>
                </div>
                <div class="bg-white rounded-lg shadow p-4 text-center">
                    <p class="text-3xl font-bold text-purple-600">{{ $session->downloads_count }}</p>
                    <p class="text-sm text-gray-500">Downloads</p>
                </div>
            </div>

            <!-- Tabs -->
            <div class="bg-white rounded-lg shadow" x-data="{ activeTab: 'proofs' }">
                <div class="border-b">
                    <nav class="flex -mb-px">
                        <button @click="activeTab = 'proofs'"
                                :class="activeTab === 'proofs' ? 'border-blue-500 text-blue-600' : 'border-transparent text-gray-500 hover:text-gray-700'"
                                class="px-6 py-4 text-sm font-medium border-b-2 transition">
                            Proofs ({{ $session->proofs_count }})
                        </button>
                        <button @click="activeTab = 'finals'"
                                :class="activeTab === 'finals' ? 'border-blue-500 text-blue-600' : 'border-transparent text-gray-500 hover:text-gray-700'"
                                class="px-6 py-4 text-sm font-medium border-b-2 transition">
                            Finals ({{ $session->finals_count }})
                        </button>
                        <button @click="activeTab = 'activity'"
                                :class="activeTab === 'activity' ? 'border-blue-500 text-blue-600' : 'border-transparent text-gray-500 hover:text-gray-700'"
                                class="px-6 py-4 text-sm font-medium border-b-2 transition">
                            Activity
                        </button>
                    </nav>
                </div>

                <!-- Proofs Tab -->
                <div x-show="activeTab === 'proofs'" class="p-6">
                    <!-- Upload Area -->
                    <div class="mb-6">
                        <div id="proofs-dropzone"
                             class="border-2 border-dashed border-gray-300 rounded-lg p-8 text-center hover:border-blue-400 transition cursor-pointer"
                             @dragover.prevent="$el.classList.add('border-blue-500', 'bg-blue-50')"
                             @dragleave.prevent="$el.classList.remove('border-blue-500', 'bg-blue-50')"
                             @drop.prevent="handleDrop($event, 'proofs')">
                            <input type="file" id="proofs-input" multiple accept="image/*" class="hidden"
                                   @change="handleFiles($event.target.files, 'proofs')">
                            <svg class="mx-auto h-12 w-12 text-gray-400" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M4 16l4.586-4.586a2 2 0 012.828 0L16 16m-2-2l1.586-1.586a2 2 0 012.828 0L20 14m-6-6h.01M6 20h12a2 2 0 002-2V6a2 2 0 00-2-2H6a2 2 0 00-2 2v12a2 2 0 002 2z"/>
                            </svg>
                            <p class="mt-2 text-gray-600">Drag and drop proof photos here, or
                                <label for="proofs-input" class="text-blue-600 hover:underline cursor-pointer">browse</label>
                            </p>
                            <p class="text-sm text-gray-400 mt-1">JPG, PNG, WEBP up to 50MB each</p>
                        </div>

                        <!-- Upload Progress -->
                        <div x-show="proofsUploading" class="mt-4">
                            <div class="flex items-center justify-between mb-2">
                                <span class="text-sm text-gray-600">Uploading <span x-text="proofsUploadProgress"></span>%</span>
                                <span class="text-sm text-gray-500" x-text="proofsUploadStatus"></span>
                            </div>
                            <div class="w-full bg-gray-200 rounded-full h-2">
                                <div class="bg-blue-600 h-2 rounded-full transition-all" :style="'width: ' + proofsUploadProgress + '%'"></div>
                            </div>
                        </div>
                    </div>

                    <!-- Proofs Grid -->
                    @if($session->proofs->isEmpty())
                        <div class="text-center py-8 text-gray-500">
                            <p>No proofs uploaded yet. Drag and drop photos above to upload.</p>
                        </div>
                    @else
                        <div class="grid grid-cols-2 sm:grid-cols-3 md:grid-cols-4 lg:grid-cols-5 gap-4">
                            @foreach($session->proofs as $photo)
                                <div class="relative group aspect-square bg-gray-100 rounded-lg overflow-hidden">
                                    @if($photo->isProcessed())
                                        <img src="{{ $photo->getWatermarkedUrl() }}" alt="{{ $photo->original_filename }}"
                                             class="w-full h-full object-cover">
                                    @elseif($photo->isProcessing() || $photo->isPending())
                                        <div class="w-full h-full flex items-center justify-center">
                                            <svg class="animate-spin h-8 w-8 text-blue-600" fill="none" viewBox="0 0 24 24">
                                                <circle class="opacity-25" cx="12" cy="12" r="10" stroke="currentColor" stroke-width="4"></circle>
                                                <path class="opacity-75" fill="currentColor" d="M4 12a8 8 0 018-8V0C5.373 0 0 5.373 0 12h4zm2 5.291A7.962 7.962 0 014 12H0c0 3.042 1.135 5.824 3 7.938l3-2.647z"></path>
                                            </svg>
                                        </div>
                                    @else
                                        <div class="w-full h-full flex items-center justify-center bg-red-50">
                                            <span class="text-red-500 text-sm">Failed</span>
                                        </div>
                                    @endif

                                    @if($photo->is_selected)
                                        <div class="absolute top-2 left-2">
                                            <span class="bg-pink-500 text-white px-2 py-1 rounded text-xs flex items-center">
                                                <svg class="w-3 h-3 mr-1" fill="currentColor" viewBox="0 0 20 20">
                                                    <path fill-rule="evenodd" d="M3.172 5.172a4 4 0 015.656 0L10 6.343l1.172-1.171a4 4 0 115.656 5.656L10 17.657l-6.828-6.829a4 4 0 010-5.656z" clip-rule="evenodd"/>
                                                </svg>
                                                Selected
                                            </span>
                                        </div>
                                    @endif

                                    <div class="absolute inset-0 bg-black bg-opacity-0 group-hover:bg-opacity-40 transition flex items-center justify-center opacity-0 group-hover:opacity-100">
                                        <form method="POST" action="{{ route('admin.photos.destroy', $photo) }}"
                                              onsubmit="return confirm('Delete this photo?')">
                                            @csrf
                                            @method('DELETE')
                                            <button type="submit" class="p-2 bg-red-500 text-white rounded-full hover:bg-red-600">
                                                <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19 7l-.867 12.142A2 2 0 0116.138 21H7.862a2 2 0 01-1.995-1.858L5 7m5 4v6m4-6v6m1-10V4a1 1 0 00-1-1h-4a1 1 0 00-1 1v3M4 7h16"/>
                                                </svg>
                                            </button>
                                        </form>
                                    </div>
                                </div>
                            @endforeach
                        </div>

                        @if($session->proofs_count > 0 && $session->selections_count === 0)
                            <div class="mt-6 pt-6 border-t">
                                <form method="POST" action="{{ route('admin.sessions.mark-all-selected', $session) }}"
                                      onsubmit="return confirm('Mark all proofs as selected?')">
                                    @csrf
                                    <button type="submit" class="px-4 py-2 bg-pink-100 text-pink-700 rounded-lg hover:bg-pink-200 transition">
                                        Mark All as Selected
                                    </button>
                                </form>
                                <p class="text-sm text-gray-500 mt-2">Use this if the client selected all photos via phone/text.</p>
                            </div>
                        @endif
                    @endif
                </div>

                <!-- Finals Tab -->
                <div x-show="activeTab === 'finals'" x-cloak class="p-6">
                    <!-- Upload Area -->
                    <div class="mb-6">
                        <div id="finals-dropzone"
                             class="border-2 border-dashed border-gray-300 rounded-lg p-8 text-center hover:border-green-400 transition cursor-pointer"
                             @dragover.prevent="$el.classList.add('border-green-500', 'bg-green-50')"
                             @dragleave.prevent="$el.classList.remove('border-green-500', 'bg-green-50')"
                             @drop.prevent="handleDrop($event, 'finals')">
                            <input type="file" id="finals-input" multiple accept="image/*" class="hidden"
                                   @change="handleFiles($event.target.files, 'finals')">
                            <svg class="mx-auto h-12 w-12 text-gray-400" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 12l2 2 4-4m6 2a9 9 0 11-18 0 9 9 0 0118 0z"/>
                            </svg>
                            <p class="mt-2 text-gray-600">Drag and drop final edited photos here, or
                                <label for="finals-input" class="text-green-600 hover:underline cursor-pointer">browse</label>
                            </p>
                            <p class="text-sm text-gray-400 mt-1">JPG, PNG, WEBP up to 100MB each</p>
                        </div>

                        <!-- Upload Progress -->
                        <div x-show="finalsUploading" class="mt-4">
                            <div class="flex items-center justify-between mb-2">
                                <span class="text-sm text-gray-600">Uploading <span x-text="finalsUploadProgress"></span>%</span>
                                <span class="text-sm text-gray-500" x-text="finalsUploadStatus"></span>
                            </div>
                            <div class="w-full bg-gray-200 rounded-full h-2">
                                <div class="bg-green-600 h-2 rounded-full transition-all" :style="'width: ' + finalsUploadProgress + '%'"></div>
                            </div>
                        </div>
                    </div>

                    <!-- Finals Grid -->
                    @if($session->finals->isEmpty())
                        <div class="text-center py-8 text-gray-500">
                            <p>No finals uploaded yet. Upload edited photos when ready.</p>
                        </div>
                    @else
                        <div class="grid grid-cols-2 sm:grid-cols-3 md:grid-cols-4 lg:grid-cols-5 gap-4">
                            @foreach($session->finals as $photo)
                                <div class="relative group aspect-square bg-gray-100 rounded-lg overflow-hidden">
                                    @if($photo->isProcessed())
                                        <img src="{{ $photo->getWebUrl() }}" alt="{{ $photo->original_filename }}"
                                             class="w-full h-full object-cover">
                                    @elseif($photo->isProcessing() || $photo->isPending())
                                        <div class="w-full h-full flex items-center justify-center">
                                            <svg class="animate-spin h-8 w-8 text-green-600" fill="none" viewBox="0 0 24 24">
                                                <circle class="opacity-25" cx="12" cy="12" r="10" stroke="currentColor" stroke-width="4"></circle>
                                                <path class="opacity-75" fill="currentColor" d="M4 12a8 8 0 018-8V0C5.373 0 0 5.373 0 12h4zm2 5.291A7.962 7.962 0 014 12H0c0 3.042 1.135 5.824 3 7.938l3-2.647z"></path>
                                            </svg>
                                        </div>
                                    @else
                                        <div class="w-full h-full flex items-center justify-center bg-red-50">
                                            <span class="text-red-500 text-sm">Failed</span>
                                        </div>
                                    @endif

                                    <div class="absolute inset-0 bg-black bg-opacity-0 group-hover:bg-opacity-40 transition flex items-center justify-center opacity-0 group-hover:opacity-100">
                                        <form method="POST" action="{{ route('admin.photos.destroy', $photo) }}"
                                              onsubmit="return confirm('Delete this photo?')">
                                            @csrf
                                            @method('DELETE')
                                            <button type="submit" class="p-2 bg-red-500 text-white rounded-full hover:bg-red-600">
                                                <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19 7l-.867 12.142A2 2 0 0116.138 21H7.862a2 2 0 01-1.995-1.858L5 7m5 4v6m4-6v6m1-10V4a1 1 0 00-1-1h-4a1 1 0 00-1 1v3M4 7h16"/>
                                                </svg>
                                            </button>
                                        </form>
                                    </div>
                                </div>
                            @endforeach
                        </div>
                    @endif
                </div>

                <!-- Activity Tab -->
                <div x-show="activeTab === 'activity'" x-cloak class="p-6">
                    @if($session->activityLogs->isEmpty())
                        <div class="text-center py-8 text-gray-500">
                            <p>No activity recorded yet.</p>
                        </div>
                    @else
                        <div class="space-y-4">
                            @foreach($session->activityLogs as $log)
                                <div class="flex items-start space-x-3">
                                    <div class="flex-shrink-0 mt-1">
                                        <div class="w-8 h-8 rounded-full bg-{{ $log->color }}-100 flex items-center justify-center">
                                            <svg class="w-4 h-4 text-{{ $log->color }}-600" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 8v4l3 3m6-3a9 9 0 11-18 0 9 9 0 0118 0z"/>
                                            </svg>
                                        </div>
                                    </div>
                                    <div class="flex-1">
                                        <p class="text-sm text-gray-900">{{ $log->description }}</p>
                                        <p class="text-xs text-gray-500 mt-1">
                                            {{ $log->created_at->format('M j, Y g:i A') }}
                                            <span class="text-gray-300 mx-1">•</span>
                                            <span class="capitalize">{{ $log->actor_type }}</span>
                                        </p>
                                    </div>
                                </div>
                            @endforeach
                        </div>
                    @endif
                </div>
            </div>
        </div>
    </div>

    <script>
        function sessionManager() {
            return {
                proofsUploading: false,
                proofsUploadProgress: 0,
                proofsUploadStatus: '',
                finalsUploading: false,
                finalsUploadProgress: 0,
                finalsUploadStatus: '',

                handleDrop(event, type) {
                    event.target.classList.remove('border-blue-500', 'bg-blue-50', 'border-green-500', 'bg-green-50');
                    const files = event.dataTransfer.files;
                    this.handleFiles(files, type);
                },

                async handleFiles(files, type) {
                    if (files.length === 0) return;

                    const formData = new FormData();
                    for (let i = 0; i < files.length; i++) {
                        formData.append('photos[]', files[i]);
                    }

                    const url = type === 'proofs'
                        ? '{{ route("admin.sessions.upload-proofs", $session) }}'
                        : '{{ route("admin.sessions.upload-finals", $session) }}';

                    if (type === 'proofs') {
                        this.proofsUploading = true;
                        this.proofsUploadProgress = 0;
                        this.proofsUploadStatus = 'Uploading...';
                    } else {
                        this.finalsUploading = true;
                        this.finalsUploadProgress = 0;
                        this.finalsUploadStatus = 'Uploading...';
                    }

                    try {
                        const xhr = new XMLHttpRequest();
                        xhr.open('POST', url, true);
                        xhr.setRequestHeader('X-CSRF-TOKEN', '{{ csrf_token() }}');

                        xhr.upload.onprogress = (e) => {
                            if (e.lengthComputable) {
                                const percent = Math.round((e.loaded / e.total) * 100);
                                if (type === 'proofs') {
                                    this.proofsUploadProgress = percent;
                                } else {
                                    this.finalsUploadProgress = percent;
                                }
                            }
                        };

                        xhr.onload = () => {
                            if (xhr.status === 200) {
                                const response = JSON.parse(xhr.responseText);
                                if (type === 'proofs') {
                                    this.proofsUploadStatus = response.message;
                                } else {
                                    this.finalsUploadStatus = response.message;
                                }
                                setTimeout(() => window.location.reload(), 2000);
                            } else {
                                const status = type === 'proofs' ? 'proofsUploadStatus' : 'finalsUploadStatus';
                                this[status] = 'Upload failed. Please try again.';
                            }
                        };

                        xhr.onerror = () => {
                            const status = type === 'proofs' ? 'proofsUploadStatus' : 'finalsUploadStatus';
                            this[status] = 'Upload failed. Please try again.';
                        };

                        xhr.send(formData);
                    } catch (error) {
                        console.error('Upload error:', error);
                    }
                }
            }
        }

        function copyToClipboard(text) {
            navigator.clipboard.writeText(text).then(() => {
                const notification = document.createElement('div');
                notification.className = 'fixed bottom-4 right-4 bg-gray-900 text-white px-4 py-2 rounded-lg shadow-lg z-50';
                notification.textContent = 'Copied to clipboard!';
                document.body.appendChild(notification);
                setTimeout(() => notification.remove(), 2000);
            });
        }
    </script>
</x-app-layout>
