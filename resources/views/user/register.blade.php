{{-- layouts/app.blade.php を継承する --}}
@extends('layouts.app')

{{-- titleセクションに値を渡す（1行書き） --}}
@section('title', 'ホーム')


@php
    $formClass = 'max-w-sm mx-auto mt-5 space-y-4';
    $inputClass = 'w-full border rounded px-3 py-2';
@endphp

{{-- contentセクション（複数行なので endsection を使う） --}}
@section('content')
    {{-- ここが実際にページごとに変わる部分 --}}
    <p class="text-center">ユーザー登録ページです</p>
    <div class="max-w-sm mx-auto mt-4 rounded-xl border border-cyan-100 bg-cyan-50/60 px-4 py-3">
        <p class="text-sm font-medium text-gray-700">アカウントを作成すると</p>
        <ul class="mt-1.5 space-y-1 text-sm text-gray-600">
            <li class="flex items-start gap-1.5">
                <x-heroicon-o-check-circle class="mt-0.5 size-4 shrink-0 text-cyan-500" />
                <span>ブラウザのデータを消しても、保存したサイトが消えません</span>
            </li>
            <li class="flex items-start gap-1.5">
                <x-heroicon-o-check-circle class="mt-0.5 size-4 shrink-0 text-cyan-500" />
                <span>パソコンでもスマホでも、同じサイトを見られます</span>
            </li>
            <li class="flex items-start gap-1.5">
                <x-heroicon-o-check-circle class="mt-0.5 size-4 shrink-0 text-cyan-500" />
                <span>サイトのスクリーンショットを、自動で保存します</span>
            </li>
        </ul>
    </div>
    <form method="POST" action="{{ route('register.store') }}" class="{{ $formClass }}">
        @csrf
        <input type="text" name="name" class="{{ $inputClass }}" placeholder="name">
        @error('name')
            <div class="text-red-500">{{ $message }}</div>
        @enderror
        <input type="email" name="email" class="{{ $inputClass }}" placeholder="email">
        @error('email')
            <div class="text-red-500">{{ $message }}</div>
        @enderror
        <input type="password" name="password" class="{{ $inputClass }}" placeholder="password">
        @error('password')
            <div class="text-red-500">{{ $message }}</div>
        @enderror
        <button class="w-full bg-green-500 text-white py-2 rounded">登録</button>
    </form>
@endsection
