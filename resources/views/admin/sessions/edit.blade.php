<x-app-layout>
    <x-slot name="header">
        <div class="flex items-center space-x-4">
            <a href="{{ route('admin.sessions.show', $session) }}" class="text-gray-500 hover:text-gray-700">
                <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M15 19l-7-7 7-7"/>
                </svg>
            </a>
            <h2 class="font-semibold text-xl text-gray-800 leading-tight">
                Edit Session: {{ $session->client_name }}
            </h2>
        </div>
    </x-slot>

    <div class="py-6">
        <div class="max-w-2xl mx-auto px-4 sm:px-6 lg:px-8">
            <form method="POST" action="{{ route('admin.sessions.update', $session) }}" class="bg-white rounded-lg shadow p-6">
                @csrf
                @method('PUT')

                <div class="mb-6">
                    <label for="client_name" class="block text-sm font-medium text-gray-700 mb-1">Client Name</label>
                    <input type="text" name="client_name" id="client_name" required
                           value="{{ old('client_name', $session->client_name) }}"
                           class="w-full rounded-lg border-gray-300 focus:border-blue-500 focus:ring-blue-500">
                    @error('client_name')<p class="mt-1 text-sm text-red-600">{{ $message }}</p>@enderror
                </div>

                <div class="mb-6">
                    <label for="client_email" class="block text-sm font-medium text-gray-700 mb-1">Client Email</label>
                    <input type="email" name="client_email" id="client_email" required
                           value="{{ old('client_email', $session->client_email) }}"
                           class="w-full rounded-lg border-gray-300 focus:border-blue-500 focus:ring-blue-500">
                    @error('client_email')<p class="mt-1 text-sm text-red-600">{{ $message }}</p>@enderror
                </div>

                <div class="mb-6">
                    <label for="session_date" class="block text-sm font-medium text-gray-700 mb-1">Session Date</label>
                    <input type="date" name="session_date" id="session_date" required
                           value="{{ old('session_date', $session->session_date->format('Y-m-d')) }}"
                           class="w-full rounded-lg border-gray-300 focus:border-blue-500 focus:ring-blue-500">
                    @error('session_date')<p class="mt-1 text-sm text-red-600">{{ $message }}</p>@enderror
                </div>

                <div class="mb-6">
                    <label for="session_location" class="block text-sm font-medium text-gray-700 mb-1">Location</label>
                    <input type="text" name="session_location" id="session_location"
                           value="{{ old('session_location', $session->session_location) }}"
                           class="w-full rounded-lg border-gray-300 focus:border-blue-500 focus:ring-blue-500">
                </div>

                <div class="mb-6">
                    <label for="package_type" class="block text-sm font-medium text-gray-700 mb-1">Package Type</label>
                    <input type="text" name="package_type" id="package_type"
                           value="{{ old('package_type', $session->package_type) }}"
                           class="w-full rounded-lg border-gray-300 focus:border-blue-500 focus:ring-blue-500">
                </div>

                <div class="mb-6">
                    <label for="notes" class="block text-sm font-medium text-gray-700 mb-1">Notes</label>
                    <textarea name="notes" id="notes" rows="3"
                              class="w-full rounded-lg border-gray-300 focus:border-blue-500 focus:ring-blue-500">{{ old('notes', $session->notes) }}</textarea>
                </div>

                <hr class="my-6">

                <div class="flex items-center justify-end space-x-4">
                    <a href="{{ route('admin.sessions.show', $session) }}" class="px-4 py-2 text-gray-700 hover:text-gray-900">Cancel</a>
                    <button type="submit" class="px-6 py-2 bg-blue-600 text-white font-medium rounded-lg hover:bg-blue-700 transition">
                        Save Changes
                    </button>
                </div>
            </form>
        </div>
    </div>
</x-app-layout>
