<html lang="en">
  <head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <meta http-equiv="X-UA-Compatible" content="ie=edge">

    <meta name="csrf-token" content="{{ csrf_token() }}">

    <title>OnePage</title>

    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Plus+Jakarta+Sans:wght@400;500;600;700;800&display=swap" rel="stylesheet">

    {{-- Vite compiled CSS & JS (Tailwind, Alpine, etc.) --}}
    @vite(['resources/css/app.css', 'resources/js/app.js'])
    @stack('scripts')
    <script src="//unpkg.com/alpinejs" defer></script>

    {{-- Font Awesome --}}
    <script src="https://kit.fontawesome.com/cd50bed0a1.js" crossorigin="anonymous"></script>
    <!-- icon -->
    <link rel="icon" type="image/png" href="{{ asset('onepage-blue.png') }}">
    {{-- Datatables link --}}
    <link rel="stylesheet" href="https://cdn.datatables.net/2.3.4/css/dataTables.dataTables.css" />

    <style>
      .jakarta { font-family: 'Plus Jakarta Sans', system-ui, sans-serif; }
      .text-xs {
        font-size: 13px;
      }
      aside {
        overflow-x: visible !important;
      }
      [x-cloak] { display: none !important; }
      /* Keep page content clear of the pinned mobile action bar (components/document-actions). */
      @media (max-width: 767.98px) {
        body:has(.doc-actions-bar) { padding-bottom: 5rem; }
      }
    </style>
  </head>

  <body x-data="{ collapsed: true, mobileOpen: false }" class="jakarta flex bg-[#F5F7FA] text-[#0B1020]">
    @auth
    <!-- Sidebar -->
    <aside
      :class="collapsed ? 'w-16 rounded-tr-3xl rounded-br-3xl' : 'w-60'"
      class="fixed top-0 left-0 h-screen bg-[#141A33] text-white transition-all duration-300 shadow-[0_0_40px_rgba(11,16,32,.15)] flex flex-col z-20 overflow-y-auto">
      <!-- Sidebar Header -->
      <div class="flex mx-auto w-10/12 items-center justify-between px-4 py-3 border-b border-white/10 text-center h-14">
        <h2 x-show="!collapsed" class="text-lg font-extrabold text-white tracking-[-0.02em]">OnePage</h2>
        <button
          @click="collapsed = !collapsed"
          class="text-white/70 cursor-pointer transition-colors duration-200 hover:text-white"
          :class="collapsed ? 'justify-center w-full py-1' : ''"
        >
          <i class="fa-solid fa-bars text-lg"></i>
        </button>
      </div>

      <!-- Nav Links -->
      <nav class="mt-4 flex flex-col items-center flex-1 space-y-1 w-11/12 mx-auto">

        <!-- DASHBOARD -->
        <a href="{{ route('dashboard') }}" x-data="{ showTooltip: false }"
          @mouseenter="showTooltip = true"
          @mouseleave="showTooltip = false"
          class="relative flex h-10 items-center px-4 py-2 rounded-xl transition-colors duration-300
            {{ request()->routeIs('dashboard', 'dashboard')
            ? 'bg-white/10 text-white'
            : 'text-white/55 hover:text-white hover:bg-white/5'
          }}"
            :class="collapsed ? 'justify-center w-10' : 'w-full'"
        >
          <i class="fa-solid fa-house text-lg {{ request()->routeIs('dashboard', 'dashboard') ? 'text-[#3DE0C8]' : '' }}"></i>
          <span x-show="!collapsed" class="ml-3 text-[14px] font-medium">Dashboard</span>
          <div x-show="collapsed && showTooltip" class="fixed left-13 ml-3 px-2 py-1 text-sm bg-[#0B1020] text-white rounded-lg shadow-lg whitespace-nowrap z-[9999]">Dashboard</div>
        </a>

        <!-- DOCUMENTS -->
        <a href="{{ route('document.index') }}" x-data="{ showTooltip: false }"
          @mouseenter="showTooltip = true"
          @mouseleave="showTooltip = false"
          class="relative flex h-10 items-center px-4 py-2 rounded-xl transition-colors duration-300
            {{ request()->routeIs('document.*')
              ? 'bg-white/10 text-white'
              : 'text-white/55 hover:text-white hover:bg-white/5'
          }}"
            :class="collapsed ? 'justify-center w-10' : 'w-full'"
        >
          <i class="fa-solid fa-file-lines text-lg {{ request()->routeIs('document.*') ? 'text-[#3DE0C8]' : '' }}"></i>
          <span x-show="!collapsed" class="ml-3 text-[14px] font-medium">Documents</span>
          <div x-show="collapsed && showTooltip" class="fixed left-13 ml-3 px-2 py-1 text-sm bg-[#0B1020] text-white rounded-lg shadow-lg whitespace-nowrap z-[9999]">Documents</div>
        </a>

        <!-- RISK MANAGEMENT (FCU's own space only until the module is released) -->
        @can('risk-module')
        <a href="{{ route('risk.index') }}" x-data="{ showTooltip: false }"
          @mouseenter="showTooltip = true"
          @mouseleave="showTooltip = false"
          class="relative flex h-10 items-center px-4 py-2 rounded-2xl transition-colors duration-300
            {{ request()->routeIs('risk.*', 'soar.*')
              ? 'bg-white/10 text-white'
              : 'text-white/55 hover:text-white hover:bg-white/5'
          }}"
            :class="collapsed ? 'justify-center w-10' : 'w-full'"
        >
          <i class="fa-solid fa-triangle-exclamation text-lg {{ request()->routeIs('risk.*', 'soar.*') ? 'text-[#3DE0C8]' : '' }}"></i>
          <span x-show="!collapsed" class="ml-3 text-[14px] font-medium">Risk Management</span>
          <div x-show="collapsed && showTooltip" class="fixed left-13 ml-3 px-2 py-1 text-sm bg-[#0B1020] text-white rounded-lg shadow-lg whitespace-nowrap z-[9999]">Risk Management</div>
        </a>
        @endcan

        <!-- SETTINGS -->
        <a href="{{ route('settings.index') }}" x-data="{ showTooltip: false }"
          @mouseenter="showTooltip = true"
          @mouseleave="showTooltip = false"
          class="relative flex h-10 items-center px-4 py-2 rounded-xl transition-colors duration-300
            {{ request()->routeIs('settings.*')
              ? 'bg-white/10 text-white'
              : 'text-white/55 hover:text-white hover:bg-white/5'
          }}"
            :class="collapsed ? 'justify-center w-10' : 'w-full'"
        >
          <i class="fa-solid fa-gear text-lg {{ request()->routeIs('settings.*') ? 'text-[#3DE0C8]' : '' }}"></i>
          <span x-show="!collapsed" class="ml-3 text-[14px] font-medium">Settings</span>
          <div x-show="collapsed && showTooltip" class="fixed left-13 ml-3 px-2 py-1 text-sm bg-[#0B1020] text-white rounded-lg shadow-lg whitespace-nowrap z-[9999]">Settings</div>
        </a>

        <!-- ADMIN -->
        @can('enter-admin')
        <a href="{{ route('admin.index') }}" x-data="{ showTooltip: false }"
          @mouseenter="showTooltip = true"
          @mouseleave="showTooltip = false"
          class="relative flex h-10 items-center px-4 py-2 rounded-xl transition-colors duration-300
            {{ request()->routeIs('admin.*')
              ? 'bg-white/10 text-white'
              : 'text-white/55 hover:text-white hover:bg-white/5'
          }}"
            :class="collapsed ? 'justify-center w-10' : 'w-full'"
        >
          <i class="fa-solid fa-user-tie {{ request()->routeIs('admin.*') ? 'text-[#3DE0C8]' : '' }}"></i>
          <span x-show="!collapsed" class="ml-3 text-[14px] font-medium">Admin</span>
          <div x-show="collapsed && showTooltip" class="fixed left-13 ml-3 px-2 py-1 text-sm bg-[#0B1020] text-white rounded-lg shadow-lg whitespace-nowrap z-[9999]">Admin</div>
        </a>
        @endcan

        <!-- CONSULTANT -->
        @can('consultant-access')
        <a href="{{ route('consultant.clients') }}" x-data="{ showTooltip: false }"
          @mouseenter="showTooltip = true"
          @mouseleave="showTooltip = false"
          class="relative flex h-10 items-center px-4 py-2 rounded-xl transition-colors duration-300
            {{ request()->routeIs('consultant.*')
              ? 'bg-white/10 text-white'
              : 'text-white/55 hover:text-white hover:bg-white/5'
          }}"
            :class="collapsed ? 'justify-center w-10' : 'w-full'"
        >
          <i class="fa-solid fa-handshake {{ request()->routeIs('consultant.*') ? 'text-[#3DE0C8]' : '' }}"></i>
          <span x-show="!collapsed" class="ml-3 text-[14px] font-medium">Clients</span>
          <div x-show="collapsed && showTooltip" class="fixed left-13 ml-3 px-2 py-1 text-sm bg-[#0B1020] text-white rounded-lg shadow-lg whitespace-nowrap z-[9999]">Clients</div>
        </a>
        @endcan
      </nav>

      <!-- HELP (pinned to the bottom of the sidebar) -->
      <div class="flex flex-col items-center w-11/12 mx-auto mt-4 pt-3 pb-4 border-t border-white/10">
        <a href="{{ route('help.index') }}" x-data="{ showTooltip: false }"
          @mouseenter="showTooltip = true"
          @mouseleave="showTooltip = false"
          class="relative flex h-10 items-center px-4 py-2 rounded-xl transition-colors duration-300
            {{ request()->routeIs('help.*')
              ? 'bg-white/10 text-white'
              : 'text-white/55 hover:text-white hover:bg-white/5'
          }}"
            :class="collapsed ? 'justify-center w-10' : 'w-full'"
        >
          <i class="fa-solid fa-circle-question text-lg {{ request()->routeIs('help.*') ? 'text-[#3DE0C8]' : '' }}"></i>
          <span x-show="!collapsed" class="ml-3 text-[14px] font-medium">Help</span>
          <div x-show="collapsed && showTooltip" class="fixed left-13 ml-3 px-2 py-1 text-sm bg-[#0B1020] text-white rounded-lg shadow-lg whitespace-nowrap z-[9999]">Help</div>
        </a>
      </div>
    </aside>

    <!-- Header -->
    <header
      class="fixed top-0 left-0 bg-white border-b border-[#E7EAF0] z-19 h-14 flex items-center justify-end transition-all duration-300 w-full"
      :class="collapsed ? 'pl-16' : 'pl-60'"
    >
      <div class="hidden lg:flex flex-col justify-center px-5 h-full w-3/4">
        @php
          $hour = now()->format('H');
          if ($hour < 12) {
            $greeting = 'Good Morning';
          } elseif ($hour < 18) {
            $greeting = 'Good Afternoon';
          } else {
            $greeting = 'Good Evening';
          }
        @endphp

        <h4 class="font-bold text-[15px] leading-tight m-0 text-[#0B1020]">
          @auth
            {{ $greeting }}, {{ auth()->user()->first_name }}!
          @else
            {{ $greeting }}!
          @endauth
        </h4>
        <div class="text-[12.5px] leading-none mt-1 text-[#8B93A7]"> {{ date('M. d, Y - l') }} <span id="clock"></span></div>
      </div>
      @auth
      <div class="flex justify-end items-center px-5 h-full w-1/2 gap-4">
        <a href="{{route('profile.edit', auth()->user()->id)}}" class="text-[15px] cursor-pointer transition-colors duration-200 text-[#8B93A7] hover:text-[#1F6FEB]"><i class="fa-solid fa-user" title="Profile"></i></a>
        <form method="POST" action="{{ route('logout') }}">
          @csrf
          <button type="submit" class="text-[15px] cursor-pointer transition-colors duration-200 text-[#8B93A7] hover:text-[#1F6FEB]" title="Logout">
            <i class="fas fa-sign-out-alt"></i>
          </button>
        </form>
      </div>
      @endauth
    </header>
    @endauth

    <!-- Main content area -->
    <main class="flex-1 transition-all duration-300 {{ request()->routeIs('login', 'register', 'password.request', 'password.reset') ? 'ml-0' : '' }}" :class="!{{ request()->routeIs('login', 'register', 'password.request', 'password.reset') ? 'true' : 'false' }} ? (collapsed ? 'ml-16' : 'ml-60') : ''">

      <!-- Page Content -->
      <section class="{{!(request()->routeIs('login', 'register', 'password.request', 'password.reset')) ? 'pt-14' : ''}} min-h-full flex-grow relative overflow-hidden">

        @auth
          <x-demo-bar />
        @endauth

        <!-- Consultant Mode Banner -->
        @if (\App\Support\CompanyContext::isConsultantMode())
          <div class="bg-amber-100 border border-amber-300 text-amber-900 px-4 py-3 mb-2 flex items-center justify-center gap-3">
            <i class="fa-solid fa-user-tie"></i>
            <span>Working in: <strong>{{ \App\Support\CompanyContext::activeClient()?->name }}</strong></span>
            <form method="POST" action="{{ route('consultant.exit') }}">
              @csrf
              <button type="submit" class="underline font-semibold cursor-pointer">Exit</button>
            </form>
          </div>
        @endif

        <!-- Flash Messages -->
        @if (session()->has('success'))
          <div class="max-w-4xl mx-auto px-4">
            <div class="bg-[#E6FAF6] border border-[#10C9B6]/30 text-[#0E9E8E] text-center px-4 py-3 rounded-2xl mb-2">
              {{ session('success') }}
            </div>
          </div>
        @endif

        @if (session()->has('error'))
          <div class="max-w-4xl mx-auto px-4">
            <div class="bg-red-50 border border-red-200 text-red-700 text-center px-4 py-3 rounded-2xl mb-2">
              {{ session('failure') }}
            </div>
          </div>
        @endif
        @if ($errors->any())
          <div class="max-w-4xl mx-auto px-4">
            <div class="bg-red-50 border border-red-200 text-red-700 px-4 py-3 rounded-2xl mb-2">
              <ul class="list-disc list-inside text-left">
                @foreach ($errors->all() as $error)
                  <li>{{ $error }}</li>
                @endforeach
              </ul>
            </div>
          </div>
        @endif

        {{ $slot }}

        <script src="https://code.jquery.com/jquery-3.7.0.min.js"></script>
        <script src="https://cdn.datatables.net/2.3.4/js/dataTables.js"></script>
        {{ $scripts ?? '' }}
        @auth
        @if(!(request()->routeIs('login') || request()->routeIs('register')))
          <script>
            setInterval(() => {
                fetch('/auth-check', { headers: { 'X-Requested-With': 'XMLHttpRequest' } })
                    .then(res => {
                        if (res.status === 401) {
                            window.location.href = '/login';
                        }
                    });
            }, 60000);

    let serverTime = new Date({{ now()->timestamp * 1000 }});

    function updateClock() {
        document.getElementById('clock').innerText =
            serverTime.toLocaleTimeString('en-US', {
                hour: 'numeric',
                minute: '2-digit',
                hour12: true
            });

        serverTime.setMinutes(serverTime.getMinutes() + 1);
    }

    updateClock();
    setInterval(updateClock, 60000);

            window.addEventListener('pageshow', event => {
              if (event.persisted) {
                  window.location.href = '/login';
              }
            });
          </script>
        @endif
        @endauth
      </section>

      <!-- Footer -->
      <footer class="border-t border-[#E7EAF0] text-center text-[12.5px] text-[#8B93A7] py-4">
        <p class="m-0">
          &copy; {{ date('Y') }}
          <a href="/" class="text-[#8B93A7] hover:text-[#1F6FEB] transition-colors">OnePage</a>.
          All rights reserved.
        </p>
      </footer>
    </main>
  </body>
</html>
