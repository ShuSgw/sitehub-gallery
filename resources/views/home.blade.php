{{-- layouts/app.blade.php を継承する --}}
@extends('layouts.app')

{{-- titleセクションに値を渡す（1行書き） --}}
@section('title', 'ホーム')

@php
    $inputClass =
        'w-full rounded-lg border border-gray-300 px-3 py-2 transition focus:border-cyan-500 focus:outline-none focus:ring-2 focus:ring-cyan-200';
@endphp

@section('content')
    <p>シンプルに気に入ったサイトを保存して行くサイトです。</p>
    <p class="mt-2 text-sm leading-relaxed text-gray-500">
        登録なしで使えます。保存先はこのブラウザの中だけなので、ブラウザのデータを消すと消えます。
        <a href="{{ route('register.form') }}"
            class="font-medium text-cyan-600 underline hover:no-underline">アカウント登録</a>すると、ずっと保存できます。
    </p>
    {{-- ログインなしで使える。保存場所は、このブラウザだけ（localStorage） --}}
    <div x-data="guestSites('{{ route('ogp.show', [], false) }}')" class="mt-8">


        {{-- ===== 一覧 ===== --}}
        <div x-show="!editing && !managing">
            {{-- 追加フォーム（PCは横並び、スマホは縦並び） --}}
            <form @submit.prevent="add()" novalidate
                class="mb-3 flex flex-col gap-3 rounded-xl bg-white p-4 shadow-sm md:flex-row md:items-start">
                <input type="text" x-model="form.name" @input="error = ''" placeholder="サイト名"
                    class="{{ $inputClass }} md:w-1/3">
                <input type="url" x-model="form.url" @input="error = ''" placeholder="https://example.com"
                    class="{{ $inputClass }} md:flex-1">
                <button
                    class="w-full cursor-pointer rounded-lg bg-cyan-500 px-6 py-2 text-white transition hover:bg-cyan-600 active:scale-95 md:w-auto md:shrink-0">追加</button>
            </form>
            <p x-show="error && !editing && !managing" x-cloak x-text="error" class="mb-4 text-sm text-red-500"></p>

            {{-- カテゴリの絞り込み（スマホは横スクロール、PCは折り返し） --}}
            <div x-show="categories.length > 0" x-cloak
                class="mt-4 flex items-center gap-2 overflow-x-auto pb-1 md:flex-wrap md:overflow-visible">
                <span class="shrink-0 text-xs text-gray-500">カテゴリ</span>
                <button @click="filterCategoryId = null"
                    :class="filterCategoryId === null ? 'border-black bg-black text-white' :
                        'border-gray-300 bg-white text-gray-700 hover:bg-gray-100'"
                    class="shrink-0 cursor-pointer whitespace-nowrap rounded-full border px-3 py-1 text-sm transition">すべて</button>
                <template x-for="category in categories" :key="category.id">
                    <button @click="filterCategoryId = category.id" x-text="category.name"
                        :class="filterCategoryId === category.id ? 'border-black bg-black text-white' :
                            'border-gray-300 bg-white text-gray-700 hover:bg-gray-100'"
                        class="shrink-0 cursor-pointer whitespace-nowrap rounded-full border px-3 py-1 text-sm transition"></button>
                </template>
            </div>

            {{-- 並べ替え（ダッシュボードと同じ4種類。スマホは横スクロール、PCは折り返し） --}}
            <div x-show="sites.length > 1" x-cloak
                class="mt-2 flex items-center gap-2 overflow-x-auto pb-1 md:flex-wrap md:overflow-visible">
                <span class="shrink-0 text-xs text-gray-500">並べ替え</span>
                <template x-for="option in sortOptions" :key="option.key">
                    <button @click="sort = option.key" x-text="option.label"
                        :class="sort === option.key ? 'border-black bg-black text-white' :
                            'border-gray-300 bg-white text-gray-700 hover:bg-gray-100'"
                        class="shrink-0 cursor-pointer whitespace-nowrap rounded-full border px-3 py-1 text-sm transition"></button>
                </template>
            </div>

            {{-- カード一覧 --}}
            <div class="mt-6 grid grid-cols-1 gap-6 sm:grid-cols-2 md:grid-cols-3">
                <template x-for="site in visibleSites" :key="site.id">
                    <div
                        class="flex flex-col overflow-hidden rounded-xl bg-white shadow-sm transition duration-300 hover:shadow-lg">
                        <div class="relative">
                            <a :href="site.url" target="_blank" rel="noopener noreferrer"
                                class="flex aspect-video items-center justify-center overflow-hidden bg-gray-200 text-gray-400">
                                {{-- 画像があれば表示。読み込みに失敗したら、画像を消して、アイコンに戻す --}}
                                <template x-if="site.ogImageUrl && !site.imgFailed">
                                    <img :src="site.ogImageUrl" :alt="site.name" loading="lazy"
                                        referrerpolicy="no-referrer" x-on:error="site.imgFailed = true"
                                        class="h-full w-full object-cover">
                                </template>
                                <template x-if="!site.ogImageUrl || site.imgFailed">
                                    <x-heroicon-o-photo class="size-10" />
                                </template>
                            </a>
                            {{-- カテゴリのバッジ。押すと、そのカテゴリで絞り込む --}}
                            <button x-show="categoryName(site.categoryId)" x-cloak
                                @click="filterCategoryId = site.categoryId" x-text="categoryName(site.categoryId)"
                                class="absolute bottom-0 left-0 cursor-pointer rounded-tr-lg bg-black px-3 py-1 text-xs text-white transition duration-500 hover:bg-white hover:text-black"></button>
                        </div>
                        <div class="flex flex-1 flex-col px-5 pb-2 pt-4">
                            <a :href="site.url" target="_blank" rel="noopener noreferrer" x-text="site.name"
                                class="truncate text-lg font-semibold hover:underline"></a>
                            <p x-text="site.url" class="mt-1 truncate text-xs text-gray-400"></p>
                            <p x-show="site.memo" x-text="site.memo" class="mt-2 line-clamp-3 text-sm text-gray-500"></p>
                        </div>
                        {{-- フッター: 左に追加日・更新日（アイコン付き）、右にボタン（ダッシュボードと同じ） --}}
                        <div class="mx-5 flex items-center justify-between gap-3 border-t border-gray-100 py-3">
                            <div class="space-y-1 text-[11px] leading-none text-gray-400">
                                <p class="flex items-center gap-1" title="追加日">
                                    <x-heroicon-o-calendar-days class="size-3.5 shrink-0" />
                                    <span x-text="formatDate(site.createdAt)"></span>
                                </p>
                                <p class="flex items-center gap-1" title="更新日">
                                    <x-heroicon-o-arrow-path class="size-3.5 shrink-0" />
                                    <span x-text="formatDate(site.updatedAt)"></span>
                                </p>
                            </div>
                            <div class="flex shrink-0 gap-2">
                                <button @click="remove(site.id)"
                                    class="cursor-pointer whitespace-nowrap rounded-lg border border-red-500 px-3 py-1 text-sm text-red-500 transition hover:bg-red-500 hover:text-white active:scale-95">消去</button>
                                <button @click="startEdit(site)"
                                    class="cursor-pointer whitespace-nowrap rounded-lg border border-blue-500 px-3 py-1 text-sm text-blue-500 transition hover:bg-blue-500 hover:text-white active:scale-95">編集</button>
                            </div>
                        </div>
                    </div>
                </template>
            </div>

            <p x-show="sites.length === 0" x-cloak class="text-gray-500">まだ保存したサイトがありません</p>
        </div>

        {{-- ===== 編集画面（URLは変えず、同じページの中で切り替える） ===== --}}
        <template x-if="editing && !managing">
            <div>
                <div class="mb-8 flex items-center justify-between">
                    <h2 class="text-2xl font-bold">サイト詳細 編集</h2>
                    <button @click="cancelEdit()"
                        class="group inline-flex cursor-pointer items-center gap-1 rounded-2xl border border-gray-200 bg-gray-100/50 px-5 py-1 transition hover:bg-white hover:shadow-md active:scale-95">
                        <x-heroicon-o-arrow-left class="size-4 transition group-hover:-translate-x-1" />一覧に戻る
                    </button>
                </div>

                <form @submit.prevent="saveEdit()" novalidate class="max-w-sm space-y-4">
                    <div class="flex items-center gap-3">
                        <label class="w-16 shrink-0 whitespace-nowrap">名前</label>
                        <input type="text" x-model="editing.name" @input="error = ''" class="{{ $inputClass }}">
                    </div>
                    <div class="flex items-center gap-3">
                        <label class="w-16 shrink-0 whitespace-nowrap">URL</label>
                        <input type="url" x-model="editing.url" @input="error = ''" class="{{ $inputClass }}">
                    </div>
                    <div class="flex items-start gap-3">
                        <label class="w-16 shrink-0 whitespace-nowrap pt-2">メモ</label>
                        <textarea x-model="editing.memo" @input="error = ''" rows="4" class="{{ $inputClass }}"></textarea>
                    </div>
                    <div class="flex items-center gap-3">
                        <label class="w-16 shrink-0 whitespace-nowrap">カテゴリ</label>
                        <select x-model="editing.categoryId"
                            class="{{ $inputClass }} bg-white text-gray-900 scheme-light">
                            {{-- 選択肢は後から作られるので、:selected で、今のカテゴリを選んだ状態にする --}}
                            <option value="" :selected="!editing.categoryId">未分類</option>
                            <template x-for="category in categories" :key="category.id">
                                <option :value="category.id" x-text="category.name"
                                    :selected="category.id === editing.categoryId"></option>
                            </template>
                        </select>
                    </div>
                    <div class="text-right">
                        <button type="button" @click="openCategories()"
                            class="cursor-pointer text-sm text-blue-500 underline hover:no-underline">カテゴリ追加</button>
                    </div>
                    <p x-show="error" x-text="error" class="text-sm text-red-500"></p>
                    <button
                        class="w-full cursor-pointer rounded bg-cyan-500 py-2 text-white transition hover:bg-cyan-600 active:scale-95">更新</button>
                </form>
            </div>
        </template>
        {{-- ===== カテゴリ管理（URLは変えず、同じページの中で切り替える） ===== --}}
        <template x-if="managing">
            <div>
                {{-- ログイン時の「カテゴリ一覧」ページ（category/index.blade.php）と同じ見た目 --}}
                <div class="flex items-center justify-between mb-15">
                    <h2 class="text-3xl font-bold">カテゴリ一覧</h2>
                    <div>
                        <button @click="closeCategories()"
                            class="group inline-flex cursor-pointer items-center gap-1 py-1 px-5 bg-gray-100/50 border border-gray-200 rounded-2xl transition hover:bg-white hover:shadow-md active:scale-95">
                            <x-heroicon-o-arrow-left class="size-4 transition group-hover:-translate-x-1" />戻る
                        </button>
                    </div>
                </div>
                <div>
                    <table class="border-collapse w-full border border-gray-300">
                        <thead>
                            <tr>
                                <th colspan="2" class="border border-gray-300 px-4 py-2 text-left">カテゴリ名</th>
                            </tr>
                        </thead>
                        <tbody>
                            <template x-for="category in categories" :key="category.id">
                                <tr>
                                    <td class="border border-gray-300 px-4 py-2">
                                        <span x-text="category.name"></span>
                                        <span x-text="'（' + countSites(category.id) + ' 件）'"
                                            class="text-xs text-gray-400"></span>
                                    </td>
                                    <td class="border border-gray-300 px-4 py-2">
                                        <button @click="removeCategory(category.id)"
                                            class="cursor-pointer text-red-500 hover:text-red-700">削除</button>
                                    </td>
                                </tr>
                            </template>
                            <tr x-show="categories.length === 0" x-cloak>
                                <td colspan="2" class="border border-gray-300 px-4 py-2 text-gray-500">カテゴリがありません</td>
                            </tr>
                        </tbody>
                    </table>

                    <form @submit.prevent="addCategory()" novalidate class="mt-5 space-y-4 w-full">
                        <div>
                            <input type="text" x-model="categoryForm" @input="error = ''" placeholder="カテゴリ名"
                                class="w-full border rounded px-3 py-2">
                            <div x-show="error" x-cloak x-text="error" class="text-red-500"></div>
                            <button
                                class="mt-5 flex w-full cursor-pointer items-center justify-center gap-2 rounded bg-blue-500 px-4 py-2 text-white transition hover:bg-blue-600 active:scale-95">追加</button>
                        </div>
                    </form>
                    <p class="mt-3 text-xs text-gray-400">
                        カテゴリを削除すると、そのカテゴリのサイトは「未分類」に戻ります（サイトは消えません）。</p>
                </div>
            </div>
        </template>

    </div>
@endsection
