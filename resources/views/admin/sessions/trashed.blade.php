<x-app-layout>
    <x-slot name="header">
        <div class="flex items-center space-x-4">
            <a href="{{ route('admin.sessions.index') }}" class="text-gray-500 hover:text-gray-700">
                <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M15 19l-7-7 7-7"/>
                </svg>
            </a>
            <h2 class="font-semibold text-xl text-gray-800 leading-tight">Trashed Sessions</h2>
        </div>
    </x-slot>

    <div class="py-6">
        <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8">
            <div class="bg-yellow-50 border border-yellow-200 rounded-lg p-4 mb-6">
                <p class="text-yellow-800 text-sm">Sessions in trash will be permanently deleted after 30 days.</p>
            </div>

            <div class="bg-white rounded-lg shadow overflow-hidden">
                @if($sessions->isEmpty())
                    <div class="text-center py-12 text-gray-500">No trashed sessions</div>
                @else
                    <table class="min-w-full divide-y divide-gray-200">
                        <thead class="bg-gray-50">
                            <tr>
                                <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase">Client</th>
                                <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase">Deleted</th>
                                <th class="px-6 py-3 text-right text-xs font-medium text-gray-500 uppercase">Actions</th>
                            </tr>
                        </thead>
                        <tbody class="divide-y divide-gray-200">
                            @foreach($sessions as $session)
                                <tr>
                                    <td class="px-6 py-4">
                                        <div class="text-sm font-medium text-gray-900">{{ $session->client_name }}</div>
                                        <div class="text-sm text-gray-500">{{ $session->client_email }}</div>
                                    </td>
                                    <td class="px-6 py-4 text-sm text-gray-500">{{ $session->deleted_at->diffForHumans() }}</td>
                                    <td class="px-6 py-4 text-right space-x-2">
                                        <form method="POST" action="{{ route('admin.sessions.restore', $session) }}" class="inline">
                                            @csrf
                                            <button type="submit" class="text-blue-600 hover:underline text-sm">Restore</button>
                                        </form>
                                        <form method="POST" action="{{ route('admin.sessions.force-delete', $session) }}"
                                              onsubmit="return confirm('Permanently delete? This cannot be undone.')" class="inline">
                                            @csrf
                                            @method('DELETE')
                                            <button type="submit" class="text-red-600 hover:underline text-sm">Delete Forever</button>
                                        </form>
                                    </td>
                                </tr>
                            @endforeach
                        </tbody>
                    </table>
                    <div class="px-6 py-4 border-t">{{ $sessions->links() }}</div>
                @endif
            </div>
        </div>
    </div>
</x-app-layout>
