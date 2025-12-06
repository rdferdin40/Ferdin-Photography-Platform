<x-app-layout>
    <x-slot name="header">
        <div class="flex items-center space-x-4">
            <a href="{{ route('admin.sessions.index') }}" class="text-gray-500 hover:text-gray-700">
                <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M15 19l-7-7 7-7"/>
                </svg>
            </a>
            <h2 class="font-semibold text-xl text-gray-800 leading-tight">
                Create New Session
            </h2>
        </div>
    </x-slot>

    <div class="py-6">
        <div class="max-w-2xl mx-auto px-4 sm:px-6 lg:px-8">
            <form method="POST" action="{{ route('admin.sessions.store') }}" class="bg-white rounded-lg shadow p-6">
                @csrf

                <!-- Client Name -->
                <div class="mb-6">
                    <label for="client_name" class="block text-sm font-medium text-gray-700 mb-1">
                        Client Name <span class="text-red-500">*</span>
                    </label>
                    <input type="text" name="client_name" id="client_name" required
                           value="{{ old('client_name') }}"
                           class="w-full rounded-lg border-gray-300 focus:border-blue-500 focus:ring-blue-500"
                           placeholder="John & Jane Smith">
                    @error('client_name')
                        <p class="mt-1 text-sm text-red-600">{{ $message }}</p>
                    @enderror
                </div>

                <!-- Client Email -->
                <div class="mb-6">
                    <label for="client_email" class="block text-sm font-medium text-gray-700 mb-1">
                        Client Email <span class="text-red-500">*</span>
                    </label>
                    <input type="email" name="client_email" id="client_email" required
                           value="{{ old('client_email') }}"
                           class="w-full rounded-lg border-gray-300 focus:border-blue-500 focus:ring-blue-500"
                           placeholder="client@email.com">
                    @error('client_email')
                        <p class="mt-1 text-sm text-red-600">{{ $message }}</p>
                    @enderror
                </div>

                <!-- Session Date -->
                <div class="mb-6">
                    <label for="session_date" class="block text-sm font-medium text-gray-700 mb-1">
                        Session Date <span class="text-red-500">*</span>
                    </label>
                    <input type="date" name="session_date" id="session_date" required
                           value="{{ old('session_date', date('Y-m-d')) }}"
                           class="w-full rounded-lg border-gray-300 focus:border-blue-500 focus:ring-blue-500">
                    @error('session_date')
                        <p class="mt-1 text-sm text-red-600">{{ $message }}</p>
                    @enderror
                </div>

                <!-- Session Location -->
                <div class="mb-6">
                    <label for="session_location" class="block text-sm font-medium text-gray-700 mb-1">
                        Session Location
                    </label>
                    <input type="text" name="session_location" id="session_location"
                           value="{{ old('session_location') }}"
                           class="w-full rounded-lg border-gray-300 focus:border-blue-500 focus:ring-blue-500"
                           placeholder="Central Park, NYC">
                    @error('session_location')
                        <p class="mt-1 text-sm text-red-600">{{ $message }}</p>
                    @enderror
                </div>

                <!-- Package Type -->
                <div class="mb-6">
                    <label for="package_type" class="block text-sm font-medium text-gray-700 mb-1">
                        Package Type
                    </label>
                    <input type="text" name="package_type" id="package_type"
                           value="{{ old('package_type', $defaults['package_type']) }}"
                           class="w-full rounded-lg border-gray-300 focus:border-blue-500 focus:ring-blue-500"
                           placeholder="Standard, Premium, Mini, etc.">
                    @error('package_type')
                        <p class="mt-1 text-sm text-red-600">{{ $message }}</p>
                    @enderror
                </div>

                <!-- Notes -->
                <div class="mb-6">
                    <label for="notes" class="block text-sm font-medium text-gray-700 mb-1">
                        Notes <span class="text-gray-400">(only visible to you)</span>
                    </label>
                    <textarea name="notes" id="notes" rows="3"
                              class="w-full rounded-lg border-gray-300 focus:border-blue-500 focus:ring-blue-500"
                              placeholder="Any notes about this session...">{{ old('notes') }}</textarea>
                    @error('notes')
                        <p class="mt-1 text-sm text-red-600">{{ $message }}</p>
                    @enderror
                </div>

                <!-- Expiration -->
                <div class="mb-6">
                    <label for="expiration_days" class="block text-sm font-medium text-gray-700 mb-1">
                        Gallery Expires In (days)
                    </label>
                    <input type="number" name="expiration_days" id="expiration_days"
                           value="{{ old('expiration_days', $defaults['expiration_days']) }}"
                           min="1" max="3650"
                           class="w-full rounded-lg border-gray-300 focus:border-blue-500 focus:ring-blue-500">
                    <p class="mt-1 text-sm text-gray-500">
                        Gallery will expire on {{ now()->addDays(old('expiration_days', $defaults['expiration_days']))->format('F j, Y') }}
                    </p>
                    @error('expiration_days')
                        <p class="mt-1 text-sm text-red-600">{{ $message }}</p>
                    @enderror
                </div>

                <!-- Send Email -->
                <div class="mb-6">
                    <label class="flex items-center">
                        <input type="checkbox" name="send_email" value="1" checked
                               class="rounded border-gray-300 text-blue-600 focus:ring-blue-500">
                        <span class="ml-2 text-sm text-gray-700">Send access email to client immediately</span>
                    </label>
                </div>

                <hr class="my-6">

                <!-- Actions -->
                <div class="flex items-center justify-end space-x-4">
                    <a href="{{ route('admin.sessions.index') }}"
                       class="px-4 py-2 text-gray-700 hover:text-gray-900">
                        Cancel
                    </a>
                    <button type="submit"
                            class="px-6 py-2 bg-blue-600 text-white font-medium rounded-lg hover:bg-blue-700 transition">
                        Create Session
                    </button>
                </div>
            </form>
        </div>
    </div>
</x-app-layout>
