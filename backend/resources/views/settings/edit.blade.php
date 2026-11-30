@extends('layouts.app')
@section('title', 'Settings')
@section('content')
<div class="max-w-3xl mx-auto p-8">
    <h1 class="text-3xl font-bold mb-6">Settings</h1>

    @if(session('success'))
        <div class="bg-green-100 text-green-700 p-3 rounded mb-4">{{ session('success') }}</div>
    @endif

    <form action="{{ route('settings.update') }}" method="POST" class="bg-white rounded-lg shadow p-6 space-y-4">
        @csrf @method('PUT')
        <h2 class="text-xl font-bold">Company</h2>

        <div>
            <label class="block mb-2 font-semibold">Company name</label>
            <input type="text" name="company_name" value="{{ old('company_name', $values['company_name']) }}" class="w-full border rounded p-3" required>
            @error('company_name')<p class="text-red-600 text-sm mt-1">{{ $message }}</p>@enderror
            <p class="text-sm text-gray-500 mt-1">Shown at the top of the sidebar.</p>
        </div>
        <div>
            <label class="block mb-2 font-semibold">Email</label>
            <input type="email" name="company_email" value="{{ old('company_email', $values['company_email']) }}" class="w-full border rounded p-3">
            @error('company_email')<p class="text-red-600 text-sm mt-1">{{ $message }}</p>@enderror
        </div>
        <div>
            <label class="block mb-2 font-semibold">Phone</label>
            <input type="text" name="company_phone" value="{{ old('company_phone', $values['company_phone']) }}" class="w-full border rounded p-3">
        </div>
        <div>
            <label class="block mb-2 font-semibold">Address</label>
            <textarea name="company_address" rows="3" class="w-full border rounded p-3">{{ old('company_address', $values['company_address']) }}</textarea>
        </div>

        <h2 class="text-xl font-bold pt-4">Team check-in network</h2>
        <div>
            <label class="block mb-2 font-semibold">Office IP addresses</label>
            <textarea name="office_ips" rows="4" class="w-full border rounded p-3" placeholder="192.168.10.0/24&#10;192.168.0.0/24">{{ old('office_ips', $values['office_ips']) }}</textarea>
            @error('office_ips')<p class="text-red-600 text-sm mt-1">{{ $message }}</p>@enderror
            <p class="text-sm text-gray-500 mt-1">
                Team members can check in, take a break and check out only from these addresses. One per line; a range like <code>192.168.10.0/24</code> covers the whole office network. Leave empty to allow check-in from anywhere.
            </p>
            <p class="text-sm text-gray-500 mt-1">The address you are using right now: <strong>{{ $currentIp }}</strong></p>
        </div>

        <h2 class="text-xl font-bold pt-4">Telegram check-out reminders</h2>
        <div>
            <label class="block mb-2 font-semibold">Bot token</label>
            <input type="password" name="telegram_bot_token" autocomplete="off" class="w-full border rounded p-3"
                   placeholder="{{ $telegramBot ? 'Saved (bot @'.$telegramBot.'). Leave empty to keep it.' : '123456:ABC... from @BotFather' }}">
            @error('telegram_bot_token')<p class="text-red-600 text-sm mt-1">{{ $message }}</p>@enderror
            <p class="text-sm text-gray-500 mt-1">
                Create a bot with @BotFather in Telegram and paste its token here. Team members then connect their own Telegram from My Profile and get a message 5 minutes before the shift ends.
            </p>
        </div>

        @if($groupCode)
        <div class="rounded border p-4 bg-gray-50">
            <p class="font-semibold mb-1">Team group</p>
            @if($telegramGroup)
                <p class="text-green-700 text-sm">Connected. Reminders are posted in your Telegram group.</p>
                <p class="text-sm text-gray-500 mt-1">To use another group, add the bot there and send the command below in that group.</p>
            @else
                <p class="text-sm text-gray-600">Not connected yet. Add the bot to your team group, then send this message in the group:</p>
            @endif
            <p class="mt-2"><code class="bg-white border rounded px-2 py-1">/setgroup {{ $groupCode }}</code></p>
        </div>
        @endif

        @if($connectedUsers->isNotEmpty())
        <div class="rounded border p-4 bg-gray-50">
            <p class="font-semibold mb-1">Who gets system report messages</p>
            <p class="text-sm text-gray-600 mb-2">A private Telegram message when the monthly accounts PDFs are saved (or fail). Never posted in the group. If nobody is ticked, every connected Super Admin gets it.</p>
            <input type="hidden" name="report_users_shown" value="1">
            @foreach($connectedUsers as $cu)
                <label class="flex items-center gap-2 py-1">
                    <input type="checkbox" name="report_users[]" value="{{ $cu->id }}" @checked(in_array($cu->id, $reportUserIds))>
                    <span>{{ $cu->name }} <span class="text-gray-500 text-sm">({{ $cu->email }}, {{ $cu->role }})</span></span>
                </label>
            @endforeach
        </div>
        @endif

        <button class="bg-green-600 hover:bg-green-700 text-white px-6 py-3 rounded">Save settings</button>
    </form>

    <div class="bg-white rounded-lg shadow p-6 mt-6">
        <h2 class="text-xl font-bold mb-2">Your account</h2>
        <p class="text-gray-600 mb-3">Change your own name, email or password.</p>
        <a href="{{ route('profile.edit') }}" class="bg-blue-600 text-white px-4 py-2 rounded">Open profile</a>
    </div>
</div>
@endsection
