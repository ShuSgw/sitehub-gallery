{{-- layouts/app.blade.php を継承する --}}
@extends('layouts.app')

{{-- titleセクションに値を渡す（1行書き） --}}
@section('title', 'カテゴリ一覧')

@php
    $tableTh = 'border border-gray-300 px-4 py-2 text-left';
    $tableTd = 'border border-gray-300 px-4 py-2';
    $formClass = 'mt-5 space-y-4 w-full';
    $inputClass = 'w-full border rounded px-3 py-2';
@endphp

{{-- contentセクション（複数行なので endsection を使う） --}}
@section('content')
    <div class="flex items-center justify-between mb-15">
        <h2 class="text-3xl font-bold">カテゴリ一覧</h2>
        <div>
            <a href="{{ route('user.dashboard') }}"
                class="group inline-flex items-center gap-1 py-1 px-5 bg-gray-100/50 border border-gray-200 rounded-2xl transition hover:bg-white hover:shadow-md active:scale-95">
                <x-heroicon-o-arrow-left class="size-4 transition group-hover:-translate-x-1" />ダッシュボードに戻る</a>
        </div>
    </div>
    <div>
        <table class="border-collapse w-full border border-gray-300">
            <thead>
                <tr>
                    <th colspan="3" class="{{ $tableTh }}">カテゴリ名</th>
                </tr>
            </thead>
            <tbody>
                @forelse ($categories as $category)
                    <tr>
                        <td class="{{ $tableTd }}">{{ $category->name }}</td>
                        <td class="{{ $tableTd }}">
                            <a href="{{ route('categories.edit', $category->id) }}"
                                class="text-blue-500 hover:text-blue-700">編集</a>

                        </td>
                        <td class="{{ $tableTd }}">
                            <form action="{{ route('categories.destroy', $category->id) }}" method="POST" class="inline">
                                @csrf
                                @method('DELETE')
                                <button type="submit" class="text-red-500 hover:text-red-700">削除</button>
                            </form>
                        </td>
                    </tr>
                @empty
                    <tr>
                        <td colspan="3" class="{{ $tableTd }} text-gray-500">カテゴリがありません</td>
                    </tr>
                @endforelse
            </tbody>
        </table>

        {{-- 送信中は loading = true にして、ボタンを「追加中…」に変える（戻るボタンで戻ったときは解除） --}}
        <form action="{{ route('categories.store') }}" method="POST" x-data="{ loading: false }" @submit="loading = true"
            @pageshow.window="loading = false" class="{{ $formClass }}">
            @csrf
            <div>
                <input type="text" name="name" id="name" class="{{ $inputClass }}" placeholder="カテゴリ名"
                    required>
                @error('name')
                    <div class="text-red-500">{{ $message }}</div>
                @enderror


                <button type="submit" :disabled="loading"
                    class="mt-5 flex w-full cursor-pointer items-center justify-center gap-2 rounded bg-blue-500 px-4 py-2 text-white transition hover:bg-blue-600 active:scale-95 disabled:cursor-wait disabled:opacity-70">
                    {{-- くるくる回るアイコン（送信中だけ表示） --}}
                    <svg x-show="loading" x-cloak class="size-4 animate-spin" xmlns="http://www.w3.org/2000/svg"
                        fill="none" viewBox="0 0 24 24">
                        <circle class="opacity-25" cx="12" cy="12" r="10" stroke="currentColor" stroke-width="4">
                        </circle>
                        <path class="opacity-75" fill="currentColor" d="M4 12a8 8 0 018-8v4a4 4 0 00-4 4H4z"></path>
                    </svg>
                    <span x-text="loading ? '追加中…' : '追加'">追加</span>
                </button>
            </div>
        </form>
    @endsection
