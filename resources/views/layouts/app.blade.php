<!DOCTYPE html>
<html lang="ja">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <meta http-equiv="X-UA-Compatible" content="ie=edge">
    <link rel="icon" href="{{ Vite::asset('resources/images/favicon.ico') }}">
    {{-- 各ページごとにタイトルを差し込むもし指定されなければ「sgwのアプリ」がデフォルトになる --}}
    <title>@yield('title', 'sgwのアプリ')</title>
    @vite(['resources/css/app.css', 'resources/js/app.js'])
</head>

<body class="bg-slate-50 flex flex-col min-h-screen" x-data="{ open: false }">
    @php
        $iconPosition = 'md:right-10 lg:right-69';
        $iconStyle =
            'size-8 z-10 text-white cursor-pointer hover:text-gray-300 hover:scale-110 transition-all duration-200';
    @endphp
    @include('layouts.nav')
    <header class="bg-black py-5 fixed w-full z-30">
        <div class="max-w-4xl mx-auto px-4 flex items-center justify-between">
            <h1 class="text-lg font-semibold text-white">
                {{-- ログイン中はダッシュボード、ログインしていないときはホームへ --}}
                <a href="{{ auth()->check() ? route('user.dashboard') : route('home') }}"
                    class="hover:underline whitespace-nowrap mr-">サイト置き場</a>
            </h1>
            <div class="relative">
                <x-heroicon-o-bars-3 class="{{ $iconPosition }} {{ $iconStyle }}" @click="open = true"
                    click="open = true" />
            </div>
        </div>
    </header>
    <div x-show="open" x-cloak x-transition.opacity class="fixed inset-0 bg-black/40 z-40" @click="open = false"></div>

    {{-- ページ移動中に、画面の中央で回るローディング（表示・非表示は resources/js/app.js が切り替える） --}}
    <div id="page-loader" aria-hidden="true"
        class="pointer-events-none fixed inset-0 z-20 flex items-center justify-center bg-white/90 opacity-0 transition-opacity duration-200">
        <div class="flex flex-col items-center gap-5">
            {{-- 3つの点が、時間差で、ぴょんぴょん跳ねる（色は、右にいくほど薄くなる） --}}
            <div class="flex items-end gap-2.5">
                <span class="size-3 animate-bounce rounded-full bg-cyan-600 motion-reduce:animate-none"
                    style="animation-delay: -0.3s"></span>
                <span class="size-3 animate-bounce rounded-full bg-cyan-400 motion-reduce:animate-none"
                    style="animation-delay: -0.15s"></span>
                <span class="size-3 animate-bounce rounded-full bg-cyan-200 motion-reduce:animate-none"></span>
            </div>
            <p class="animate-pulse text-[10px] font-medium tracking-[0.35em] text-gray-400 motion-reduce:animate-none">
                LOADING</p>
        </div>
    </div>

    <main class="flex-1 max-w-4xl mx-auto px-4 py-12 w-full text-black mt-15">
        {{-- 各ページのメインコンテンツがここに入る --}}
        @yield('content')
    </main>

    <footer class="bg-black text-center py-6 w-full">
        <p class="text-sm text-white">© 2026</p>
    </footer>

</body>

</html>
