{{-- layouts/app.blade.php を継承する --}}
@extends('layouts.app')

{{-- titleセクションに値を渡す（1行書き） --}}
@section('title', 'ホーム')

@php
    $tableTh = 'border border-gray-300 px-4 py-2 text-left';
    $tableTd = 'border border-gray-300 px-4 py-2';
    $formClass = 'max-w-sm mt-5 space-y-4';
    $inputClass =
        'w-full border border-gray-300 rounded-lg px-3 py-2 transition focus:border-cyan-500 focus:outline-none focus:ring-2 focus:ring-cyan-200';
    $chip = 'px-3 py-1 rounded-full border transition';
    $chipOn = 'bg-cyan-500 border-cyan-500 text-white';
    $chipOff = 'border-gray-300 hover:bg-gray-100';

    // フィルター用のボタン（スマホで横スクロールしても、つぶれないよう shrink-0 / whitespace-nowrap）
    $baseStyle = 'shrink-0 whitespace-nowrap rounded-full border px-3 py-1 text-sm transition';
    $activeStyle = 'bg-black border-black text-white';
    $normalStyle = 'bg-white border-gray-300 text-gray-700 hover:bg-gray-100';
    $currentCategoryId = request('category');

    $sortOptions = [
        'newest' => '追加が新しい順',
        'updated' => '更新が新しい順',
        'oldest' => '追加が古い順',
        'name' => '名前順',
    ];
@endphp

{{-- contentセクション（複数行なので endsection を使う） --}}
@section('content')
    <h2 class="mb-6 text-2xl font-bold md:text-3xl">{{ $greeting }}、{{ $user->name }}さん</h2>

    {{-- サイト追加フォーム（PCは横並び、スマホは縦並び） --}}
    {{-- 送信中は loading = true にして、ボタンを「取得中…」に変える（戻るボタンで戻ったときは解除） --}}
    <form action="{{ route('sites.store') }}" method="POST" x-data="{ loading: false }" @submit="loading = true"
        @pageshow.window="loading = false"
        class="mb-10 flex flex-col gap-3 rounded-xl bg-white p-4 shadow-sm md:flex-row md:items-start">
        @csrf
        <div class="md:w-1/3">
            <input type="text" name="name" value="{{ old('name') }}" placeholder="サイト名" class="{{ $inputClass }}">
            @error('name')
                <p class="mt-1 text-sm text-red-500">{{ $message }}</p>
            @enderror
        </div>
        <div class="md:flex-1">
            <input type="url" name="url" value="{{ old('url') }}" placeholder="https://example.com"
                class="{{ $inputClass }}">
            @error('url')
                <p class="mt-1 text-sm text-red-500">{{ $message }}</p>
            @enderror
        </div>
        <button :disabled="loading"
            class="flex w-full cursor-pointer items-center justify-center gap-2 rounded-lg bg-cyan-500 px-6 py-2 text-white transition hover:bg-cyan-600 active:scale-95 disabled:cursor-wait disabled:opacity-70 md:w-auto md:shrink-0">
            {{-- くるくる回るアイコン（送信中だけ表示） --}}
            <svg x-show="loading" x-cloak class="size-4 animate-spin" xmlns="http://www.w3.org/2000/svg" fill="none"
                viewBox="0 0 24 24">
                <circle class="opacity-25" cx="12" cy="12" r="10" stroke="currentColor" stroke-width="4">
                </circle>
                <path class="opacity-75" fill="currentColor" d="M4 12a8 8 0 018-8v4a4 4 0 00-4 4H4z"></path>
            </svg>
            <span x-text="loading ? '取得中…' : '追加'">追加</span>
        </button>
    </form>

    <div class="mb-4 flex items-end justify-between gap-3">
        <h3 class="text-lg font-bold">登録済みサイト<span
                class="ml-2 text-sm font-normal text-gray-500">{{ $sites->count() }}件</span></h3>
        <p class="text-xs text-gray-500">今月のスクリーンショット: {{ $screenshotCount }} 回</p>
    </div>

    {{-- フィルター（スマホは横スクロール、PCは折り返し） --}}
    <div class="mb-6 space-y-2">
        <div class="flex items-center gap-2 overflow-x-auto pb-1 md:flex-wrap md:overflow-visible">
            <span class="shrink-0 text-xs text-gray-500">カテゴリ</span>
            <a href="{{ route('user.dashboard', array_filter(['sort' => $sort])) }}"
                class="{{ $baseStyle }} {{ $currentCategoryId ? $normalStyle : $activeStyle }}">すべて</a>
            @foreach ($categories as $category)
                <a href="{{ route('user.dashboard', ['category' => $category->id, 'sort' => $sort]) }}"
                    class="{{ $baseStyle }} {{ $currentCategoryId == $category->id ? $activeStyle : $normalStyle }}">{{ $category->name }}</a>
            @endforeach
        </div>
        <div class="flex items-center gap-2 overflow-x-auto pb-1 md:flex-wrap md:overflow-visible">
            <span class="shrink-0 text-xs text-gray-500">並べ替え</span>
            @foreach ($sortOptions as $key => $label)
                <a href="{{ route('user.dashboard', array_filter(['category' => $currentCategoryId, 'sort' => $key])) }}"
                    class="{{ $baseStyle }} {{ $sort === $key ? $activeStyle : $normalStyle }}">{{ $label }}</a>
            @endforeach
        </div>
    </div>

    <div class="grid grid-cols-1 gap-6 sm:grid-cols-2 md:grid-cols-3">
        @forelse ($sites as $site)
            <div
                class="flex flex-col overflow-hidden rounded-xl bg-white shadow-sm transition duration-300 hover:shadow-lg">
                {{-- サムネイル（スクショ → OGP画像 → プレースホルダー）クリックでサイトを開く --}}
                <div class="relative">
                    <a href="{{ $site->url }}" target="_blank" rel="noopener noreferrer" class="group block">
                        <div
                            class="flex aspect-video items-center justify-center overflow-hidden bg-gray-200 text-gray-400">
                            @if ($site->screenshot_path)
                                <img src="{{ asset('storage/' . $site->screenshot_path) }}" alt="{{ $site->name }}"
                                    loading="lazy"
                                    class="h-full w-full object-cover transition duration-500 group-hover:scale-105">
                            @elseif ($site->og_image_url)
                                <img src="{{ $site->og_image_url }}" alt="{{ $site->name }}" loading="lazy"
                                    class="h-full w-full object-cover transition duration-500 group-hover:scale-105">
                            @else
                                <x-heroicon-o-photo class="size-10" />
                            @endif
                        </div>
                        <div class="absolute inset-0 bg-gray-900 opacity-20 transition duration-300 group-hover:opacity-0">
                        </div>
                    </a>
                    @if ($site->category)
                        <a href="{{ route('user.dashboard', ['category' => $site->category->id, 'sort' => $sort]) }}"
                            class="absolute bottom-0 left-0 rounded-tr-lg bg-black px-3 py-1 text-xs text-white transition duration-500 ease-in-out hover:bg-white hover:text-black">
                            {{ $site->category->name }}
                        </a>
                    @endif
                </div>

                <div class="flex flex-1 flex-col px-5 pb-2 pt-4">
                    <a href="{{ $site->url }}" target="_blank" rel="noopener noreferrer"
                        class="truncate text-lg font-semibold transition duration-500 ease-in-out hover:underline">{{ $site->name }}</a>
                    <p class="mt-1 line-clamp-3 flex-1 text-sm text-gray-500">{{ $site->memo }}</p>
                </div>
                {{-- フッター: 左に追加日・更新日（アイコン付き）、右にボタン --}}
                <div class="mx-5 flex items-center justify-between gap-3 border-t border-gray-100 py-3">
                    <div class="space-y-1 text-[11px] leading-none text-gray-400">
                        <p class="flex items-center gap-1" title="追加日">
                            <x-heroicon-o-calendar-days class="size-3.5 shrink-0" />
                            {{ $site->created_at->format('Y/m/d') }}
                        </p>
                        <p class="flex items-center gap-1" title="更新日">
                            <x-heroicon-o-arrow-path class="size-3.5 shrink-0" />
                            {{ $site->updated_at?->format('Y/m/d') ?? '—' }}
                        </p>
                    </div>
                    <div class="flex shrink-0 gap-2">
                        <form action="{{ route('sites.destroy', $site->id) }}" method="POST">
                            @csrf @method('DELETE')
                            <button
                                class="cursor-pointer whitespace-nowrap rounded-lg border border-red-500 px-3 py-1 text-sm text-red-500 transition hover:bg-red-500 hover:text-white active:scale-95">消去</button>
                        </form>
                        <a href="{{ route('sites.edit', $site->id) }}"
                            class="whitespace-nowrap rounded-lg border border-blue-500 px-3 py-1 text-sm text-blue-500 transition hover:bg-blue-500 hover:text-white active:scale-95">編集</a>
                    </div>
                </div>
            </div>
        @empty
            <p class="text-gray-500 sm:col-span-2 md:col-span-3">登録されたサイトがありません</p>
        @endforelse
    </div>
@endsection
