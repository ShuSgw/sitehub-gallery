{{-- layouts/app.blade.php を継承する --}}
@extends('layouts.app')

{{-- titleセクションに値を渡す（1行書き） --}}
@section('title', 'サイト編集')

@php
    $formClass = 'max-w-sm mt-5 space-y-4';
    $inputClass = 'w-full border rounded px-3 py-2';
@endphp


@section('content')
    <div class="flex items-center justify-between mb-15">
        <h2 class="text-3xl font-bold">サイト詳細 編集</h2>
        <a href="{{ route('user.dashboard') }}"
            class="group inline-flex items-center gap-1 py-1 px-5 bg-gray-100/50 border border-gray-200 rounded-2xl transition hover:bg-white hover:shadow-md active:scale-95"><x-heroicon-o-arrow-left
                class="size-4 transition group-hover:-translate-x-1" />ダッシュボードに戻る</a>
    </div>
    <div class="flex">
        <div class="flex-1">
            {{-- スクショ → OGP画像 → プレースホルダー の順に表示 --}}
            <a href="{{ $site->url }}" target="_blank" rel="noopener noreferrer"
                class="group max-w-sm aspect-video bg-gray-200 flex items-center justify-center text-gray-400 overflow-hidden rounded shadow-lg transition duration-300 hover:shadow-xl">
                @if ($site->screenshot_path)
                    <img src="{{ asset('storage/' . $site->screenshot_path) }}" alt="{{ $site->name }}"
                        class="w-full h-full object-cover transition duration-500 group-hover:scale-105">
                @elseif ($site->og_image_url)
                    <img src="{{ $site->og_image_url }}" alt="{{ $site->name }}"
                        class="w-full h-full object-cover transition duration-500 group-hover:scale-105">
                @else
                    <x-heroicon-o-photo class="size-10" />
                @endif
            </a>
            {{-- 送信中は loading = true にして、ボタンを「更新中…」に変える（戻るボタンで戻ったときは解除） --}}
            <form action="{{ route('sites.update', $site->id) }}" method="POST" x-data="{ loading: false }"
                @submit="loading = true" @pageshow.window="loading = false" class="{{ $formClass }}">
                @csrf
                @method('PATCH')
                <div class="flex items-center gap-3">
                    <label class="w-20 shrink-0 whitespace-nowrap" for="name">名前</label>
                    <input type="text" name="name" class="{{ $inputClass }} flex-8"
                        value="{{ old('name', $site->name) }}">
                </div>
                @error('name')
                    <div class="text-red-500">{{ $message }}</div>
                @enderror
                <div class="flex items-center gap-3">
                    <label class="w-20 shrink-0 whitespace-nowrap" for="url">URL</label>
                    <input type="url" name="url" class="{{ $inputClass }} flex-8"
                        value="{{ old('url', $site->url) }}">
                </div>
                @error('url')
                    <div class="text-red-500">{{ $message }}</div>
                @enderror
                <div class="flex items-center gap-3">
                    <label class="w-20 shrink-0 whitespace-nowrap" for="memo">メモ</label>
                    <input type="text" name="memo" class="{{ $inputClass }} flex-8"
                        value="{{ old('memo', $site->memo) }}">
                </div>
                @error('memo')
                    <div class="text-red-500">{{ $message }}</div>
                @enderror
                <div class="flex items-center gap-3">
                    <label class="w-20 shrink-0 whitespace-nowrap" for="category_id">カテゴリ</label>
                    @php
                        // old(): バリデーションエラーで戻ってきたとき、直前に選んだ値（なければ第2引数を使う）
                        // $site->category_id: 初めて開いたときの、DBに保存されている値
                        $selectedId = old('category_id', $site->category_id);
                    @endphp
                    <select name="category_id" id="category_id"
                        class="{{ $inputClass }} flex-1 bg-white text-gray-900 scheme-light">
                        <option value="" disabled @selected(!$selectedId)>未選択</option>
                        @foreach ($categories as $category)
                            <option value="{{ $category->id }}" @selected($selectedId == $category->id)>
                                {{ $category->name }}
                            </option>
                        @endforeach
                    </select>
                </div>
                <div class="text-right w-full">
                    <a href="{{ route('categories.index', ['site' => $site->id]) }}"
                        class="text-blue-500 underline hover:no-underline">カテゴリ追加</a>
                </div>
                <button :disabled="loading"
                    class="flex w-full cursor-pointer items-center justify-center gap-2 rounded bg-cyan-500 py-2 text-white transition hover:bg-cyan-600 active:scale-95 disabled:cursor-wait disabled:opacity-70">
                    {{-- くるくる回るアイコン（送信中だけ表示） --}}
                    <svg x-show="loading" x-cloak class="size-4 animate-spin" xmlns="http://www.w3.org/2000/svg"
                        fill="none" viewBox="0 0 24 24">
                        <circle class="opacity-25" cx="12" cy="12" r="10" stroke="currentColor" stroke-width="4">
                        </circle>
                        <path class="opacity-75" fill="currentColor" d="M4 12a8 8 0 018-8v4a4 4 0 00-4 4H4z"></path>
                    </svg>
                    <span x-text="loading ? '更新中…' : '更新'">更新</span>
                </button>
            </form>
        </div>
        <div class="flex-1">
            <h3 class="text-lg font-bold mb-2">ログ</h3>
            <p class="text-sm text-gray-500">作成日: {{ $site->created_at->format('Y/m/d H:i') }}</p>
            <p class="text-sm text-gray-500">最終更新日: {{ $site->updated_at?->format('Y/m/d H:i') ?? '—' }}</p>
            <p class="text-sm text-gray-500 mt-4">スクリーンショット:
                @if ($site->screenshot_path)
                    取得済み
                @elseif ($site->screenshot_failed_at)
                    失敗（{{ $site->screenshot_failed_at->timezone('Asia/Tokyo')->format('Y/m/d H:i') }}）
                @else
                    未取得
                @endif
            </p>
        </div>
    </div>
@endsection
