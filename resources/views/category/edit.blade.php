{{-- layouts/app.blade.php を継承する --}}
@extends('layouts.app')

{{-- titleセクションに値を渡す（1行書き） --}}
@section('title', 'サイト編集')

@php
    $formClass = 'mt-5 space-y-4';
    $inputClass = 'w-full border rounded px-3 py-2';
@endphp


@section('content')
    <div class="flex items-center justify-between">
        <h2 class="text-3xl font-bold mb-8">カテゴリ編集</h2>
        <a href="{{ route('categories.index') }}"
            class="group inline-flex items-center gap-1 py-1 px-5 bg-gray-100/50 border border-gray-200 rounded-2xl transition hover:bg-white hover:shadow-md active:scale-95">
            <x-heroicon-o-arrow-left class="size-4 transition group-hover:-translate-x-1" />カテゴリリストに戻る</a>
    </div>
    {{-- 送信中は loading = true にして、ボタンを「更新中…」に変える（戻るボタンで戻ったときは解除） --}}
    <form action="{{ route('categories.update', $category->id) }}" method="POST" x-data="{ loading: false }"
        @submit="loading = true" @pageshow.window="loading = false" class="{{ $formClass }}">
        @csrf
        <table class="w-full border-collapse border border-gray-300 mt-5">
            <thead>
                <tr class="bg-gray-100">
                    <th class="border border-gray-300 px-4 py-2 text-left">カテゴリ名</th>
                </tr>
            </thead>
            <tbody>
                <tr>
                    <td class="border border-gray-300 px-4 py-2">
                        @method('PATCH')
                        <input type="text" name="name" class="{{ $inputClass }}" placeholder="カテゴリ名"
                            value="{{ $category->name }}">
                        @error('name')
                            <div class="text-red-500">{{ $message }}</div>
                        @enderror

                    </td>
                </tr>
            </tbody>
        </table>
        <button :disabled="loading"
            class="flex w-full cursor-pointer items-center justify-center gap-2 rounded bg-blue-500 py-2 text-white transition hover:bg-blue-600 active:scale-95 disabled:cursor-wait disabled:opacity-70">
            {{-- くるくる回るアイコン（送信中だけ表示） --}}
            <svg x-show="loading" x-cloak class="size-4 animate-spin" xmlns="http://www.w3.org/2000/svg" fill="none"
                viewBox="0 0 24 24">
                <circle class="opacity-25" cx="12" cy="12" r="10" stroke="currentColor" stroke-width="4"></circle>
                <path class="opacity-75" fill="currentColor" d="M4 12a8 8 0 018-8v4a4 4 0 00-4 4H4z"></path>
            </svg>
            <span x-text="loading ? '更新中…' : '更新'">更新</span>
        </button>
    </form>

@endsection
