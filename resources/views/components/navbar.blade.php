<style>
    #navbar-mobile-menu {
        transition: max-height 0.3s ease, opacity 0.2s ease;
    }
</style>

<nav class="bg-white sticky top-0 z-50 drop-shadow-xl">
    <div class="w-full flex items-center justify-between px-3 lg:px-6 py-3">

        {{-- Logo (Kiri)--}}
        <a href="/dashboard" class="flex items-center space-x-3 shrink-0  lg:w-56">
            <img src="{{ asset('assets/img/logo-k3.png') }}" class="h-9" alt="K3 Logo" />
            <span class="self-center text-xl font-semibold whitespace-nowrap text-green-600">Unit OHS</span>
        </a>

        {{-- Menu (Tengah) --}}
        <div class="hidden lg:flex flex-1 justify-center">
            <div class="bg-white shadow-md rounded-full px-2 py-1">
                <ul class="flex items-center space-x-2">
                    <li>
                        <a href="{{ route('dashboard') }}" class="inline-flex items-center justify-center min-w-30 px-4 py-2 rounded-full transition-colors duration-300 {{ request()->routeIs('dashboard') ? 'text-green-700 font-bold bg-green-100' : 'text-gray-800 hover:text-green-700 font-medium' }}">Home</a>
                    </li>
                </ul>
            </div>
        </div>

        {{-- Menu Profil (Kanan) --}}
        <div class="flex items-center lg:order-2 space-x-2 shrink-0 justify-end lg:w-56">
            {{-- TAMPILAN JIKA BELUM LOGIN --}}
                <a href="{{ route('dashboard') }}" class="text-white bg-green-700 hover:bg-green-800 focus:ring-4 focus:ring-green-300 font-medium rounded-lg text-sm px-5 py-2.5 transition">Login/Register</a>

            {{-- Tombol Hamburger (Mobile) --}}
            <button data-mobile-menu-toggle="navbar-mobile-menu" type="button" class="inline-flex items-center p-2 w-10 h-10 justify-center text-sm text-gray-500 rounded-lg lg:hidden hover:bg-gray-100 focus:outline-none focus:ring-2 focus:ring-gray-200" aria-controls="navbar-mobile-menu" aria-expanded="false">
                <span class="sr-only">Buka menu utama</span>
                <svg class="icon-hamburger w-6 h-6" aria-hidden="true" xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 17 14">
                    <path stroke="currentColor" stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M1 1h15M1 7h15M1 13h15"/>
                </svg>

                <svg class="icon-close w-6 h-6 text-gray-800 hidden" aria-hidden="true" xmlns="http://www.w3.org/2000/svg" width="24" height="24" fill="none" viewBox="0 0 24 24">
                    <path stroke="currentColor" stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M6 18 17.94 6M18 18 6.06 6"/>
                </svg>
            </button>
        </div>
    </div>

    <div class="hidden lg:hidden max-h-0 opacity-0 overflow-hidden" id="navbar-mobile-menu">
        <ul class="flex flex-col font-medium p-4">
            <li>
                <a href="{{ route('dashboard') }}" class="block py-2 px-3 text-gray-900 rounded hover:bg-gray-100">Home</a>
            </li>
            @auth
                <li>
                    <form method="POST" action="{{ route('logout') }}">
                        @csrf
                        <a class="block py-2 px-3 text-red-600 rounded hover:bg-gray-100 cursor-pointer" onclick="event.preventDefault(); this.closest('form').submit();">Logout</a>
                    </form>
                </li>
            @endauth
        </ul>
    </div>
</nav>

