{{-- The platform console. Same frame as the school admin panel (components/admin/shell.blade.php); the menu and its school counts come from ConsoleNavigationComposer. --}}
<x-admin.shell :site="$site" :page-title="$__env->yieldContent('title')" :title-suffix="__(':app console', ['app' => config('app.name')])"
    :brand="config('app.name')" :brand-note="__('console')" :brand-url="route('console.dashboard')" :nav-label="__('Console')"
    :home-crumb="['label' => __('Overview'), 'url' => route('console.dashboard')]"
    :logout-url="route('console.logout')" :locale-url="route('console.locale.update')">
    <x-slot:nav>
        <x-admin.nav-group id="nav-console">
            @foreach ($consoleNav as $item)
                <x-admin.nav-link :href="$item['url']" :icon="$item['icon']" :active="$item['active']" :count="$item['count'] ?? null">{{ $item['label'] }}</x-admin.nav-link>
                @if (! empty($item['children']))
                    <li>
                        <x-admin.nav-group id="nav-console-school-status" sub :aria-label="__('Schools by status')">
                            @foreach ($item['children'] as $child)
                                <x-admin.nav-link sub :href="$child['url']" :active="$child['active']" :count="$child['count']">{{ $child['label'] }}</x-admin.nav-link>
                            @endforeach
                        </x-admin.nav-group>
                    </li>
                @endif
            @endforeach
        </x-admin.nav-group>
    </x-slot:nav>

    <x-slot:sidebarFooter>
        <form method="POST" action="{{ route('console.logout') }}">
            @csrf
            <button type="submit" class="flex w-full items-center gap-3 rounded-(--radius-control) px-3 py-2 text-sm transition-colors duration-150 hover:bg-white/5 hover:text-white active:bg-white/15">
                <x-heroicon-o-arrow-right-start-on-rectangle class="size-5" aria-hidden="true" /> {{ __('Sign out') }}
            </button>
        </form>
    </x-slot:sidebarFooter>

    <x-slot:breadcrumbs>@yield('breadcrumbs')</x-slot:breadcrumbs>

    <x-slot:account>
        <a href="{{ route('console.two-factor.show') }}" class="menu-item">
            <x-heroicon-o-shield-check class="size-4" aria-hidden="true" /> {{ __('Account security') }}
        </a>
    </x-slot:account>

    <x-admin.flash />
    @yield('content')
</x-admin.shell>
