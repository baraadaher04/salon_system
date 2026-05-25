<!DOCTYPE html>
<html lang="en" class="h-full">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <title>Login — {{ config('app.name') }}</title>
    <link href="https://fonts.bunny.net/css?family=plus-jakarta-sans:400,500,600,700" rel="stylesheet" />
    @if (file_exists(public_path('build/manifest.json')) || file_exists(public_path('hot')))
        @vite(['resources/css/app.css', 'resources/js/app.js'])
    @else
        <script src="https://cdn.tailwindcss.com"></script>
    @endif
</head>
<body class="h-full font-sans antialiased">
<div class="min-h-full flex">
    <div class="hidden lg:flex lg:w-1/2 bg-gradient-to-br from-fuchsia-700 via-rose-600 to-pink-500 p-12 flex-col justify-between text-white">
        <div>
            <p class="text-sm uppercase tracking-widest text-white/70">BSMS v1.0</p>
            <h1 class="text-4xl font-bold mt-2">Beauty Salon<br>Management</h1>
            <p class="mt-4 text-white/80 max-w-md">Clients, appointments, payments, inventory & reports — all in one professional system.</p>
        </div>
        <p class="text-sm text-white/60">Laravel + MySQL · Flutter mobile ready</p>
    </div>
    <div class="flex-1 flex items-center justify-center p-8 bg-slate-50">
        <div class="w-full max-w-md">
            <h2 class="text-2xl font-bold text-slate-900 lg:hidden mb-2">Beauty Salon BSMS</h2>
            <p class="text-slate-500 mb-8 lg:mb-6">Sign in to your account</p>

            @if($errors->any())
                <div class="mb-4 rounded-lg bg-red-50 border border-red-200 text-red-700 px-4 py-3 text-sm">
                    {{ $errors->first() }}
                </div>
            @endif

            <form method="POST" action="{{ route('login') }}" class="space-y-5 bg-white p-8 rounded-2xl shadow-lg border border-slate-100">
                @csrf
                <div>
                    <label class="block text-sm font-medium text-slate-700 mb-1">Email</label>
                    <input type="email" name="email" value="{{ old('email') }}" required autofocus
                           class="w-full rounded-lg border-slate-300 shadow-sm focus:border-fuchsia-500 focus:ring-fuchsia-500">
                </div>
                <div>
                    <label class="block text-sm font-medium text-slate-700 mb-1">Password</label>
                    <input type="password" name="password" required
                           class="w-full rounded-lg border-slate-300 shadow-sm focus:border-fuchsia-500 focus:ring-fuchsia-500">
                </div>
                <label class="flex items-center gap-2 text-sm text-slate-600">
                    <input type="checkbox" name="remember" class="rounded border-slate-300 text-fuchsia-600">
                    Remember me
                </label>
                <button type="submit" class="w-full py-3 rounded-lg bg-gradient-to-r from-fuchsia-600 to-rose-600 text-white font-semibold hover:from-fuchsia-700 hover:to-rose-700 transition shadow-md">
                    Sign in
                </button>
            </form>
            <p class="mt-6 text-center text-xs text-slate-400">
                Admin: admin@salon.test · Employee: rana@salon.test · password
            </p>
        </div>
    </div>
</div>
</body>
</html>
