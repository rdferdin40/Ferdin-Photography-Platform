<x-app-layout>
    <x-slot name="header">
        <div class="flex items-center justify-between">
            <h2 class="font-semibold text-xl text-gray-800 leading-tight">Notifications</h2>
            @if($notifications->where('read_at', null)->count() > 0)
                <form method="POST" action="{{ route('admin.notifications.read-all') }}">
                    @csrf
                    <button type="submit" class="text-sm text-blue-600 hover:underline">Mark all as read</button>
                </form>
            @endif
        </div>
    </x-slot>

    <div class="py-6">
        <div class="max-w-3xl mx-auto px-4 sm:px-6 lg:px-8">
            <div class="bg-white rounded-lg shadow overflow-hidden">
                @if($notifications->isEmpty())
                    <div class="text-center py-12 text-gray-500">No notifications yet</div>
                @else
                    <div class="divide-y divide-gray-100">
                        @foreach($notifications as $notification)
                            <a href="{{ $notification->data['url'] ?? '#' }}"
                               class="block px-6 py-4 hover:bg-gray-50 {{ $notification->read_at ? '' : 'bg-blue-50' }}">
                                <div class="flex items-start space-x-3">
                                    <div class="flex-1">
                                        <p class="text-sm text-gray-900">{{ $notification->data['message'] ?? '' }}</p>
                                        <p class="text-xs text-gray-500 mt-1">{{ $notification->created_at->diffForHumans() }}</p>
                                    </div>
                                    @if(!$notification->read_at)
                                        <span class="w-2 h-2 bg-blue-500 rounded-full mt-2"></span>
                                    @endif
                                </div>
                            </a>
                        @endforeach
                    </div>
                    <div class="px-6 py-4 border-t">{{ $notifications->links() }}</div>
                @endif
            </div>
        </div>
    </div>
</x-app-layout>
