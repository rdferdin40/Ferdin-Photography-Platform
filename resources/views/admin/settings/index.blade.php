<x-app-layout>
    <x-slot name="header">
        <h2 class="font-semibold text-xl text-gray-800 leading-tight">Settings</h2>
    </x-slot>

    <div class="py-6">
        <div class="max-w-4xl mx-auto px-4 sm:px-6 lg:px-8" x-data="{ activeTab: 'branding' }">
            <!-- Tabs -->
            <div class="bg-white rounded-lg shadow mb-6">
                <nav class="flex border-b overflow-x-auto">
                    <button @click="activeTab = 'branding'"
                            :class="activeTab === 'branding' ? 'border-blue-500 text-blue-600' : 'border-transparent text-gray-500'"
                            class="px-6 py-4 text-sm font-medium border-b-2 whitespace-nowrap">Branding</button>
                    <button @click="activeTab = 'defaults'"
                            :class="activeTab === 'defaults' ? 'border-blue-500 text-blue-600' : 'border-transparent text-gray-500'"
                            class="px-6 py-4 text-sm font-medium border-b-2 whitespace-nowrap">Session Defaults</button>
                    <button @click="activeTab = 'emails'"
                            :class="activeTab === 'emails' ? 'border-blue-500 text-blue-600' : 'border-transparent text-gray-500'"
                            class="px-6 py-4 text-sm font-medium border-b-2 whitespace-nowrap">Email Templates</button>
                    <button @click="activeTab = 'account'"
                            :class="activeTab === 'account' ? 'border-blue-500 text-blue-600' : 'border-transparent text-gray-500'"
                            class="px-6 py-4 text-sm font-medium border-b-2 whitespace-nowrap">Account</button>
                </nav>
            </div>

            <!-- Branding Tab -->
            <div x-show="activeTab === 'branding'" class="bg-white rounded-lg shadow p-6">
                <h3 class="font-semibold text-lg mb-4">Branding Settings</h3>
                <form method="POST" action="{{ route('admin.settings.branding') }}" enctype="multipart/form-data">
                    @csrf

                    <div class="mb-6">
                        <label class="block text-sm font-medium text-gray-700 mb-2">Logo</label>
                        @if($settings['logo_path'])
                            <div class="flex items-center space-x-4 mb-2">
                                <img src="{{ asset('storage/' . $settings['logo_path']) }}" class="h-12">
                                <form method="POST" action="{{ route('admin.settings.remove-logo') }}">
                                    @csrf @method('DELETE')
                                    <button type="submit" class="text-sm text-red-600 hover:underline">Remove</button>
                                </form>
                            </div>
                        @endif
                        <input type="file" name="logo" accept="image/png,image/jpeg" class="text-sm">
                        <p class="text-xs text-gray-500 mt-1">PNG or JPG, max 2MB</p>
                    </div>

                    <div class="mb-6">
                        <label for="business_name" class="block text-sm font-medium text-gray-700 mb-1">Business Name</label>
                        <input type="text" name="business_name" id="business_name"
                               value="{{ $settings['business_name'] }}"
                               class="w-full rounded-lg border-gray-300 focus:border-blue-500 focus:ring-blue-500">
                    </div>

                    <div class="grid grid-cols-2 gap-4 mb-6">
                        <div>
                            <label class="block text-sm font-medium text-gray-700 mb-1">Primary Color</label>
                            <input type="color" name="primary_color" value="{{ $settings['primary_color'] }}" class="h-10 w-full rounded">
                        </div>
                        <div>
                            <label class="block text-sm font-medium text-gray-700 mb-1">Secondary Color</label>
                            <input type="color" name="secondary_color" value="{{ $settings['secondary_color'] }}" class="h-10 w-full rounded">
                        </div>
                    </div>

                    <div class="mb-6">
                        <label class="block text-sm font-medium text-gray-700 mb-1">Font Family</label>
                        <select name="font_family" class="w-full rounded-lg border-gray-300">
                            @foreach(['Inter', 'Lora', 'Poppins', 'Playfair Display', 'Roboto'] as $font)
                                <option value="{{ $font }}" {{ $settings['font_family'] === $font ? 'selected' : '' }}>{{ $font }}</option>
                            @endforeach
                        </select>
                    </div>

                    <div class="mb-6">
                        <label class="block text-sm font-medium text-gray-700 mb-1">Welcome Message</label>
                        <textarea name="welcome_message" rows="2" class="w-full rounded-lg border-gray-300">{{ $settings['welcome_message'] }}</textarea>
                    </div>

                    <div class="mb-6">
                        <label class="block text-sm font-medium text-gray-700 mb-1">Thank You Message</label>
                        <textarea name="thank_you_message" rows="2" class="w-full rounded-lg border-gray-300">{{ $settings['thank_you_message'] }}</textarea>
                    </div>

                    <button type="submit" class="px-6 py-2 bg-blue-600 text-white rounded-lg hover:bg-blue-700">Save Branding</button>
                </form>
            </div>

            <!-- Defaults Tab -->
            <div x-show="activeTab === 'defaults'" x-cloak class="bg-white rounded-lg shadow p-6">
                <h3 class="font-semibold text-lg mb-4">Session Defaults</h3>
                <form method="POST" action="{{ route('admin.settings.defaults') }}">
                    @csrf

                    <div class="grid grid-cols-2 gap-6 mb-6">
                        <div>
                            <label class="block text-sm font-medium text-gray-700 mb-1">Default Expiration (days)</label>
                            <input type="number" name="default_expiration_days" value="{{ $settings['default_expiration_days'] }}"
                                   min="30" max="3650" class="w-full rounded-lg border-gray-300">
                        </div>
                        <div>
                            <label class="block text-sm font-medium text-gray-700 mb-1">Default Package Type</label>
                            <input type="text" name="default_package_type" value="{{ $settings['default_package_type'] }}"
                                   class="w-full rounded-lg border-gray-300">
                        </div>
                    </div>

                    <div class="mb-6">
                        <label class="block text-sm font-medium text-gray-700 mb-1">Watermark Text</label>
                        <input type="text" name="watermark_text" value="{{ $settings['watermark_text'] }}"
                               class="w-full rounded-lg border-gray-300">
                    </div>

                    <div class="grid grid-cols-2 gap-6 mb-6">
                        <div>
                            <label class="block text-sm font-medium text-gray-700 mb-1">Watermark Opacity ({{ $settings['watermark_opacity'] }}%)</label>
                            <input type="range" name="watermark_opacity" value="{{ $settings['watermark_opacity'] }}"
                                   min="10" max="50" class="w-full">
                        </div>
                        <div>
                            <label class="block text-sm font-medium text-gray-700 mb-1">Image Quality ({{ $settings['image_quality'] }}%)</label>
                            <input type="range" name="image_quality" value="{{ $settings['image_quality'] }}"
                                   min="70" max="95" class="w-full">
                        </div>
                    </div>

                    <div class="grid grid-cols-2 gap-6 mb-6">
                        <div>
                            <label class="block text-sm font-medium text-gray-700 mb-1">Max Image Width (px)</label>
                            <input type="number" name="max_image_width" value="{{ $settings['max_image_width'] }}"
                                   min="800" max="4000" class="w-full rounded-lg border-gray-300">
                        </div>
                        <div>
                            <label class="block text-sm font-medium text-gray-700 mb-1">Grid Layout</label>
                            <select name="grid_layout" class="w-full rounded-lg border-gray-300">
                                <option value="fixed" {{ $settings['grid_layout'] === 'fixed' ? 'selected' : '' }}>Fixed Height</option>
                                <option value="masonry" {{ $settings['grid_layout'] === 'masonry' ? 'selected' : '' }}>Masonry</option>
                            </select>
                        </div>
                    </div>

                    <button type="submit" class="px-6 py-2 bg-blue-600 text-white rounded-lg hover:bg-blue-700">Save Defaults</button>
                </form>
            </div>

            <!-- Email Templates Tab -->
            <div x-show="activeTab === 'emails'" x-cloak class="space-y-6">
                @foreach($emailTemplates as $template)
                    <div class="bg-white rounded-lg shadow p-6">
                        <h4 class="font-semibold mb-4">{{ $template->name }}</h4>
                        <form method="POST" action="{{ route('admin.settings.email-template', $template) }}">
                            @csrf @method('PUT')

                            <div class="mb-4">
                                <label class="block text-sm font-medium text-gray-700 mb-1">Subject</label>
                                <input type="text" name="subject" value="{{ $template->subject }}" class="w-full rounded-lg border-gray-300">
                            </div>

                            <div class="mb-4">
                                <label class="block text-sm font-medium text-gray-700 mb-1">Body (HTML)</label>
                                <textarea name="body" rows="8" class="w-full rounded-lg border-gray-300 font-mono text-sm">{{ $template->body }}</textarea>
                            </div>

                            <p class="text-xs text-gray-500 mb-4">
                                Variables: @foreach($template->available_variables ?? [] as $var) <code class="bg-gray-100 px-1">@{{ {{ $var }} }}</code> @endforeach
                            </p>

                            <div class="flex space-x-3">
                                <button type="submit" class="px-4 py-2 bg-blue-600 text-white rounded-lg hover:bg-blue-700 text-sm">Save</button>
                            </div>
                        </form>
                    </div>
                @endforeach
            </div>

            <!-- Account Tab -->
            <div x-show="activeTab === 'account'" x-cloak class="space-y-6">
                <div class="bg-white rounded-lg shadow p-6">
                    <h3 class="font-semibold text-lg mb-4">Account Settings</h3>
                    <form method="POST" action="{{ route('admin.settings.account') }}">
                        @csrf

                        <div class="mb-4">
                            <label class="block text-sm font-medium text-gray-700 mb-1">Name</label>
                            <input type="text" name="name" value="{{ auth()->user()->name }}" class="w-full rounded-lg border-gray-300">
                        </div>

                        <div class="mb-4">
                            <label class="block text-sm font-medium text-gray-700 mb-1">Email</label>
                            <input type="email" name="email" value="{{ auth()->user()->email }}" class="w-full rounded-lg border-gray-300">
                        </div>

                        <div class="grid grid-cols-2 gap-4 mb-4">
                            <div>
                                <label class="block text-sm font-medium text-gray-700 mb-1">Timezone</label>
                                <select name="timezone" class="w-full rounded-lg border-gray-300">
                                    @foreach(timezone_identifiers_list() as $tz)
                                        <option value="{{ $tz }}" {{ $settings['timezone'] === $tz ? 'selected' : '' }}>{{ $tz }}</option>
                                    @endforeach
                                </select>
                            </div>
                            <div>
                                <label class="block text-sm font-medium text-gray-700 mb-1">Date Format</label>
                                <select name="date_format" class="w-full rounded-lg border-gray-300">
                                    <option value="M j, Y" {{ $settings['date_format'] === 'M j, Y' ? 'selected' : '' }}>Jan 1, 2024</option>
                                    <option value="Y-m-d" {{ $settings['date_format'] === 'Y-m-d' ? 'selected' : '' }}>2024-01-01</option>
                                    <option value="d/m/Y" {{ $settings['date_format'] === 'd/m/Y' ? 'selected' : '' }}>01/01/2024</option>
                                    <option value="m/d/Y" {{ $settings['date_format'] === 'm/d/Y' ? 'selected' : '' }}>01/01/2024</option>
                                </select>
                            </div>
                        </div>

                        <button type="submit" class="px-4 py-2 bg-blue-600 text-white rounded-lg hover:bg-blue-700">Save Account</button>
                    </form>
                </div>

                <div class="bg-white rounded-lg shadow p-6">
                    <h3 class="font-semibold text-lg mb-4">Change Password</h3>
                    <form method="POST" action="{{ route('admin.settings.password') }}">
                        @csrf

                        <div class="mb-4">
                            <label class="block text-sm font-medium text-gray-700 mb-1">Current Password</label>
                            <input type="password" name="current_password" required class="w-full rounded-lg border-gray-300">
                        </div>

                        <div class="mb-4">
                            <label class="block text-sm font-medium text-gray-700 mb-1">New Password</label>
                            <input type="password" name="password" required minlength="8" class="w-full rounded-lg border-gray-300">
                        </div>

                        <div class="mb-4">
                            <label class="block text-sm font-medium text-gray-700 mb-1">Confirm New Password</label>
                            <input type="password" name="password_confirmation" required class="w-full rounded-lg border-gray-300">
                        </div>

                        <button type="submit" class="px-4 py-2 bg-blue-600 text-white rounded-lg hover:bg-blue-700">Change Password</button>
                    </form>
                </div>
            </div>
        </div>
    </div>
</x-app-layout>
