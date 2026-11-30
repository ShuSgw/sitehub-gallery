<aside x-show="open" x-cloak x-transition:enter="transition duration-300" x-transition:enter-start="translate-x-full"
    x-transition:enter-end="translate-x-0" x-transition:leave="transition duration-300"
    x-transition:leave-start="translate-x-0" x-transition:leave-end="translate-x-full"
    class="fixed right-0 top-0 z-50 h-full w-80 bg-black shadow-xl py-6">

    <div class="flex items-center justify-between px-6">
        @include('components.badge')
        <x-heroicon-o-x-mark class="peer-checked:block {{ $iconStyle }}" @click="open = false" />
    </div>
    @php
        $itemBase =
            'cursor-pointer h-12.5 flex items-center justify-center text-center hover:text-gray-300 text-sm transition-colors duration-200';
        $userItem = $itemBase . ' bg-blue-900 hover:bg-blue-800';
        $adminItem = $itemBase . ' bg-red-900 hover:bg-red-800';
        $defaultItem = $itemBase . ' hover:bg-gray-900';
        $listBase = 'divide-y divide-gray-700';

    @endphp
    <ul class="mt-5 w-full">
        <li>
            <a href="{{ route('admin.login') }}" class="{{ $adminItem }}">
                アドミンログイン
            </a>
        </li>
        <li>
            <a href="{{ route('admin.dashboard') }}" class="{{ $adminItem }}">
                アドミン管理画面
            </a>
        </li>
        <form method="POST" action="{{ route('admin.logout') }}">
            @csrf
            <button class="{{ $adminItem }} w-full">
                アドミンログアウト
            </button>
        </form>
        <li>
            <a href="{{ route('register.form') }}" class="{{ $userItem }}">
                ユーザーアカウント登録
            </a>
        </li>
        <li>
            <a href="{{ route('user.login') }}" class="{{ $userItem }}">
                ユーザーログイン
            </a>
        </li>
        <li>
            <a href="{{ route('user.dashboard') }}" class="{{ $userItem }}">
                ユーザー管理画面
            </a>
        </li>
        <form method="POST" action="{{ route('logout') }}">
            @csrf
            <button class="{{ $userItem }} w-full">
                ユーザーログアウト
            </button>
        </form>
    </ul>
</aside>
