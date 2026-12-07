<!DOCTYPE html>
<html lang="{{ app()->getLocale() }}">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <title>@yield('title', __('menu.dashboard')) - {{ auth()->user()->business->name ?? __('menu.app_name') }}</title>
    
    <!-- Google Fonts: Hind Siliguri (Bangla) & Plus Jakarta Sans (English) -->
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Hind+Siliguri:wght@400;500;600;700&family=Plus+Jakarta+Sans:wght@400;600;700;800&display=swap" rel="stylesheet">
    
    <!-- FontAwesome Icons -->
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.1/css/all.min.css">
    
    <!-- Chart.js for High-Definition Interactive Graphs -->
    <script src="https://cdn.jsdelivr.net/npm/chart.js"></script>

    <!-- Tailwind CSS (CDN for zero-setup instant load) -->
    <script src="https://cdn.tailwindcss.com"></script>
    <script>
        tailwind.config = {
            darkMode: 'class',
            theme: {
                extend: {
                    colors: {
                        theme: {
                            50: 'var(--color-primary-50)',
                            100: 'var(--color-primary-100)',
                            500: 'var(--color-primary-500)',
                            600: 'var(--color-primary-600)',
                            700: 'var(--color-primary-700)',
                            800: 'var(--color-primary-800)',
                        }
                    },
                    fontFamily: {
                        sans: ['"Hind Siliguri"', '"Plus Jakarta Sans"', 'sans-serif'],
                    }
                }
            }
        }
    </script>
    
    <!-- Alpine.js -->
    <script defer src="https://cdn.jsdelivr.net/npm/alpinejs@3.14.8/dist/cdn.min.js"></script>
    
    <!-- তাত্ক্ষণিক থিম ইনিশিয়ালাইজার (যাতে কোনো ফ্লিকার ছাড়া লোড হয়) -->
    <script>
        (function() {
            try {
                const saved = localStorage.getItem('dokan_custom_theme');
                if (saved) {
                    const cfg = JSON.parse(saved);
                    const root = document.documentElement;
                    if (cfg.sidebarBg) root.style.setProperty('--sidebar-bg', cfg.sidebarBg);
                    if (cfg.sidebarHeaderBg) root.style.setProperty('--sidebar-header-bg', cfg.sidebarHeaderBg);
                    if (cfg.sidebarText) root.style.setProperty('--sidebar-text', cfg.sidebarText);
                    if (cfg.headerBg) root.style.setProperty('--header-bg', cfg.headerBg);
                    if (cfg.headerText) root.style.setProperty('--header-text', cfg.headerText);
                    if (cfg.bodyBg) root.style.setProperty('--body-bg', cfg.bodyBg);
                    if (cfg.bodyText) root.style.setProperty('--body-text', cfg.bodyText);
                    if (cfg.primaryColor50) root.style.setProperty('--color-primary-50', cfg.primaryColor50);
                    if (cfg.primaryColor100) root.style.setProperty('--color-primary-100', cfg.primaryColor100);
                    if (cfg.primaryColor500) root.style.setProperty('--color-primary-500', cfg.primaryColor500);
                    if (cfg.primaryColor600) root.style.setProperty('--color-primary-600', cfg.primaryColor600);
                    if (cfg.primaryColor700) root.style.setProperty('--color-primary-700', cfg.primaryColor700);
                    if (cfg.primaryColor800) root.style.setProperty('--color-primary-800', cfg.primaryColor800);
                    if (cfg.themeGradient) root.style.setProperty('--theme-gradient', cfg.themeGradient);
                }
            } catch(e) {}
        })();
    </script>

    <style>
        body { font-family: 'Hind Siliguri', 'Plus Jakarta Sans', sans-serif; }
        [x-cloak] { display: none !important; }
        
        /* ডিফল্ট থিম ভ্যারিয়েবলসমূহ (CSS Custom Properties) */
        :root {
            --color-primary-50: #ecfdf5;
            --color-primary-100: #d1fae5;
            --color-primary-500: #10b981;
            --color-primary-600: #059669;
            --color-primary-700: #047857;
            --color-primary-800: #065f46;
            --theme-gradient: linear-gradient(135deg, #059669, #047857);

            /* আলাদা সেকশন রঙসমূহ */
            --sidebar-bg: #0f172a;
            --sidebar-header-bg: #020617;
            --sidebar-text: #e2e8f0;
            --sidebar-hover-bg: #1e293b;
            --sidebar-border: #1e293b;

            --header-bg: #ffffff;
            --header-text: #0f172a;
            --header-border: #e2e8f0;

            --body-bg: #f8fafc;
            --body-text: #1e293b;
            --card-bg: #ffffff;
            --card-border: #e2e8f0;
        }

        .bg-theme-main { background-color: var(--color-primary-600); }
        .text-theme-main { color: var(--color-primary-600); }
        .border-theme-main { border-color: var(--color-primary-600); }
        .hover\:bg-theme-dark:hover { background-color: var(--color-primary-700); }

        /* ডাইনামিক স্টাইলিং ক্লাসসমূহ */
        .app-sidebar {
            background-color: var(--sidebar-bg) !important;
            color: var(--sidebar-text) !important;
            border-color: var(--sidebar-border) !important;
        }
        .app-sidebar-header {
            background-color: var(--sidebar-header-bg) !important;
            border-color: var(--sidebar-border) !important;
        }
        .app-sidebar a.nav-link {
            color: var(--sidebar-text) !important;
        }
        .app-sidebar a.nav-link:hover {
            background-color: var(--sidebar-hover-bg, rgba(255, 255, 255, 0.08)) !important;
        }
        .app-sidebar a.nav-link.active-link {
            background-color: var(--color-primary-600) !important;
            color: #ffffff !important;
        }
        .app-header {
            background-color: var(--header-bg) !important;
            color: var(--header-text) !important;
            border-color: var(--header-border) !important;
        }
        .app-body {
            background-color: var(--body-bg) !important;
            color: var(--body-text) !important;
        }

        /* প্রিলোডার টপ প্রগ্রেস বার */
        #top-preloader {
            height: 3px;
            width: 0%;
            position: fixed;
            top: 0;
            left: 0;
            z-index: 99999;
            transition: width 0.3s ease;
            background: var(--theme-gradient);
            box-shadow: 0 0 10px rgba(5, 150, 105, 0.5);
        }

        @keyframes marquee {
            0% { transform: translateX(100%); }
            100% { transform: translateX(-100%); }
        }
        .animate-marquee {
            display: inline-block;
            white-space: nowrap;
            animation: marquee 28s linear infinite;
        }
        .animate-marquee:hover {
            animation-play-state: paused;
        }

        @media print {
            .no-print { display: none !important; }
        }
    </style>
    @stack('styles')
</head>
<body class="app-body antialiased selection:bg-emerald-500 selection:text-white" 
      x-data="themeManager()">

    <!-- পেজ লোডিং প্রিলোডার বার (Top Progress Bar) -->
    <div id="top-preloader"></div>

    <div class="min-h-screen flex flex-col md:flex-row">
        
        <!-- মোবাইল সাইডবার ব্যাকড্রপ -->
        <div x-show="sidebarOpen" x-cloak @click="sidebarOpen = false" 
             x-transition:enter="transition-opacity ease-linear duration-200"
             x-transition:enter-start="opacity-0"
             x-transition:enter-end="opacity-100"
             x-transition:leave="transition-opacity ease-linear duration-200"
             x-transition:leave-start="opacity-100"
             x-transition:leave-end="opacity-0"
             class="fixed inset-0 z-40 bg-black/60 backdrop-blur-xs md:hidden"></div>

        <!-- সাইডবার (Sidebar with Section Theming) -->
        <aside :class="sidebarOpen ? 'translate-x-0' : '-translate-x-full md:translate-x-0'" 
               class="app-sidebar fixed md:static inset-y-0 left-0 z-50 w-64 flex flex-col transition-transform duration-300 ease-in-out shrink-0 shadow-2xl border-r">
            
            <!-- শপ লোগো ও ব্র্যান্ডিং -->
            <div class="app-sidebar-header h-20 flex items-center justify-between px-5 border-b">
                <a href="{{ route('dashboard') }}" class="flex items-center space-x-3 space-x-reverse overflow-hidden">
                    <div class="w-11 h-11 rounded-xl bg-slate-800/80 border border-slate-700/60 flex items-center justify-center overflow-hidden shrink-0 shadow-md">
                        @if(auth()->user()->business && auth()->user()->business->logo)
                            <img src="{{ asset('storage/' . auth()->user()->business->logo) }}" alt="Logo" class="w-full h-full object-cover">
                        @else
                            <i class="fa-solid fa-store text-emerald-400 text-xl"></i>
                        @endif
                    </div>
                    <div class="truncate">
                        <h1 class="font-bold text-sm sm:text-base leading-tight truncate max-w-[140px]" title="{{ auth()->user()->business->name ?? __('menu.app_name') }}">
                            {{ auth()->user()->business->name ?? __('menu.app_name') }}
                        </h1>
                        <span class="text-[11px] font-semibold text-emerald-400 flex items-center gap-1.5 mt-0.5">
                            <span class="relative inline-flex shrink-0 ml-1">
                                <span class="w-1.5 h-1.5 rounded-full bg-emerald-400 animate-ping absolute inline-flex opacity-75"></span>
                                <span class="w-1.5 h-1.5 rounded-full bg-emerald-400 inline-flex relative"></span>
                            </span>
                            {{ __(auth()->user()->role === 'owner' ? 'menu.owner' : (auth()->user()->role === 'manager' ? 'menu.manager' : (auth()->user()->role === 'cashier' ? 'menu.cashier' : 'menu.super_admin'))) }}
                        </span>
                    </div>
                </a>
                <button @click="sidebarOpen = false" class="md:hidden text-slate-400 hover:text-white p-1">
                    <i class="fa-solid fa-xmark text-lg"></i>
                </button>
            </div>

            <!-- মেনু লিংকসমূহ -->
            <nav class="flex-1 overflow-y-auto py-4 px-3 space-y-1 text-sm font-medium">
                @if(auth()->user()->isSuperAdmin())
                    <a href="{{ route('superadmin.dashboard') }}" class="nav-link flex items-center gap-3 px-3 py-2.5 rounded-xl transition-all {{ request()->routeIs('superadmin.dashboard') ? 'active-link font-bold shadow-md' : '' }}">
                        <i class="fa-solid fa-chart-line w-5 text-center"></i>
                        <span>{{ __('menu.dashboard') }}</span>
                    </a>
                    <a href="{{ route('superadmin.roles.index') }}" class="nav-link flex items-center gap-3 px-3 py-2.5 rounded-xl transition-all {{ request()->routeIs('superadmin.roles.*') ? 'active-link font-bold shadow-md' : '' }}">
                        <i class="fa-solid fa-user-shield w-5 text-center"></i>
                        <span>{{ __('menu.role_management') }}</span>
                    </a>
                    <a href="{{ route('superadmin.notices.index') }}" class="nav-link flex items-center gap-3 px-3 py-2.5 rounded-xl transition-all {{ request()->routeIs('superadmin.notices.*') ? 'active-link font-bold shadow-md' : '' }}">
                        <i class="fa-solid fa-bullhorn w-5 text-center"></i>
                        <span>{{ __('menu.notice_board') }}</span>
                    </a>
                    <a href="{{ route('superadmin.helpline') }}" class="nav-link flex items-center gap-3 px-3 py-2.5 rounded-xl transition-all {{ request()->routeIs('superadmin.helpline*') ? 'active-link font-bold shadow-md' : '' }}">
                        <i class="fa-solid fa-headset w-5 text-center"></i>
                        <span>{{ __('menu.helpline_support') }}</span>
                    </a>
                    <a href="{{ route('superadmin.plans') }}" class="nav-link flex items-center gap-3 px-3 py-2.5 rounded-xl transition-all {{ request()->routeIs('superadmin.plans*') ? 'active-link font-bold shadow-md' : '' }}">
                        <i class="fa-solid fa-gem w-5 text-center"></i>
                        <span>{{ __('menu.packages_billing') }}</span>
                    </a>
                    <a href="{{ route('superadmin.languages') }}" class="nav-link flex items-center gap-3 px-3 py-2.5 rounded-xl transition-all {{ request()->routeIs('superadmin.languages*') ? 'active-link font-bold shadow-md' : '' }}">
                        <i class="fa-solid fa-language w-5 text-center"></i>
                        <span>{{ __('menu.language_settings') }}</span>
                    </a>
                    <a href="{{ route('superadmin.app_settings') }}" class="nav-link flex items-center gap-3 px-3 py-2.5 rounded-xl transition-all {{ request()->routeIs('superadmin.app_settings*') ? 'active-link font-bold shadow-md' : '' }}">
                        <i class="fa-brands fa-android w-5 text-center"></i>
                        <span>{{ __('menu.app_settings') }}</span>
                    </a>
                @else
                    @php
                        $hasProPlan = auth()->user()->business && auth()->user()->business->hasProPlan();
                    @endphp
                    <!-- ড্যাশবোর্ড -->
                    <a href="{{ route('dashboard') }}" class="nav-link flex items-center gap-3 px-3 py-2.5 rounded-xl transition-all {{ request()->routeIs('dashboard') ? 'active-link font-bold shadow-md' : '' }}">
                        <i class="fa-solid fa-gauge-high w-5 text-center text-emerald-400"></i>
                        <span>{{ __('menu.dashboard') }}</span>
                    </a>

                    <!-- দ্রুত পিওএস কাউন্টার -->
                    @if(auth()->user()->hasPermission('pos.create'))
                        <a href="{{ route('pos.index') }}" class="flex items-center justify-between px-3 py-2.5 rounded-xl bg-gradient-to-r from-emerald-500/20 to-teal-500/20 text-emerald-300 hover:from-emerald-500 hover:to-teal-600 hover:text-white border border-emerald-500/30 transition-all font-bold my-2 shadow-sm">
                            <span class="flex items-center gap-3">
                                <i class="fa-solid fa-cash-register w-5 text-center text-emerald-400"></i>
                                <span>{{ __('menu.pos_billing') }}</span>
                            </span>
                            <span class="text-[10px] bg-emerald-500 text-white px-2 py-0.5 rounded-full font-extrabold animate-pulse">{{ __('menu.live') }}</span>
                        </a>
                    @endif

                    <!-- পণ্য ও স্টক -->
                    @if(auth()->user()->hasPermission('products.view'))
                        <a href="{{ route('products.index') }}" class="nav-link flex items-center gap-3 px-3 py-2.5 rounded-xl transition-all {{ request()->routeIs('products.*') ? 'active-link font-bold shadow-md' : '' }}">
                            <i class="fa-solid fa-boxes-stacked w-5 text-center"></i>
                            <span>{{ __('menu.products_stock') }}</span>
                        </a>
                    @endif

                    <!-- ক্যাটাগরি ও ব্র্যান্ড -->
                    @if(auth()->user()->hasPermission('categories.view'))
                        <div class="grid grid-cols-2 gap-1.5 px-1 py-1">
                            <a href="{{ route('categories.index') }}" class="text-xs text-center py-2 px-2 rounded-lg bg-black/20 hover:bg-black/40 transition-colors border border-white/5">
                                <i class="fa-solid fa-layer-group text-[10px] mr-1 text-emerald-400"></i>{{ __('menu.categories') }}
                            </a>
                            <a href="{{ route('brands.index') }}" class="text-xs text-center py-2 px-2 rounded-lg bg-black/20 hover:bg-black/40 transition-colors border border-white/5">
                                <i class="fa-solid fa-tags text-[10px] mr-1 text-teal-400"></i>{{ __('menu.brands') }}
                            </a>
                        </div>
                    @endif

                    <!-- বিক্রয় তালিকা -->
                    @if(auth()->user()->hasPermission('sales.view'))
                        <a href="{{ route('sales.index') }}" class="nav-link flex items-center gap-3 px-3 py-2.5 rounded-xl transition-all {{ request()->routeIs('sales.*') ? 'active-link font-bold shadow-md' : '' }}">
                            <i class="fa-solid fa-file-invoice-dollar w-5 text-center"></i>
                            <span>{{ __('menu.sales_invoices') }}</span>
                        </a>
                    @endif

                    <!-- বাকি খাতা (কাস্টমার) -->
                    @if(auth()->user()->hasPermission('customers.view'))
                        <a href="{{ route('customers.index') }}" class="nav-link flex items-center gap-3 px-3 py-2.5 rounded-xl transition-all {{ request()->routeIs('customers.*') ? 'active-link font-bold shadow-md' : '' }}">
                            <i class="fa-solid fa-book-open w-5 text-center text-amber-400"></i>
                            <span>{{ __('menu.due_book') }}</span>
                        </a>

                        <!-- হালখাতা / ইভেন্ট ম্যানেজমেন্ট (শুধুমাত্র প্রো / আনলিমিটেড প্যাকেজ) -->
                        @if($hasProPlan)
                        <div x-data="{ halakhataOpen: {{ request()->routeIs('halakhata.*') ? 'true' : 'false' }} }" class="space-y-1">
                            <button type="button" @click="halakhataOpen = !halakhataOpen"
                                    class="nav-link w-full flex items-center justify-between px-3 py-2.5 rounded-xl transition-all {{ request()->routeIs('halakhata.*') ? 'bg-white/10 font-bold text-white shadow-sm' : 'hover:bg-white/5' }}">
                                <span class="flex items-center gap-3">
                                    <i class="fa-solid fa-calendar-check w-5 text-center text-emerald-400"></i>
                                    <span>{{ __('Halakhata / Events') }}</span>
                                </span>
                                <i class="fa-solid fa-chevron-down text-[11px] transition-transform duration-200" :class="halakhataOpen ? 'rotate-180' : ''"></i>
                            </button>

                            <div x-show="halakhataOpen" x-cloak
                                 x-transition:enter="transition ease-out duration-150"
                                 x-transition:enter-start="opacity-0 -translate-y-1"
                                 x-transition:enter-end="opacity-100 translate-y-0"
                                 class="pl-4 space-y-1 border-l border-white/10 ml-5">
                                <a href="{{ route('halakhata.dashboard') }}" class="nav-link flex items-center gap-2.5 px-3 py-2 rounded-lg text-xs transition-all {{ request()->routeIs('halakhata.dashboard') ? 'active-link font-bold shadow-sm' : '' }}">
                                    <i class="fa-solid fa-chart-pie w-4 text-center text-emerald-400"></i>
                                    <span>{{ __('Halakhata Dashboard') }}</span>
                                </a>
                                <a href="{{ route('halakhata.events') }}" class="nav-link flex items-center gap-2.5 px-3 py-2 rounded-lg text-xs transition-all {{ request()->routeIs('halakhata.events*') ? 'active-link font-bold shadow-sm' : '' }}">
                                    <i class="fa-solid fa-champagne-glasses w-4 text-center text-amber-400"></i>
                                    <span>{{ __('Event Management') }}</span>
                                </a>
                                <a href="{{ route('halakhata.ledger') }}" class="nav-link flex items-center gap-2.5 px-3 py-2 rounded-lg text-xs transition-all {{ request()->routeIs('halakhata.ledger*') ? 'active-link font-bold shadow-sm' : '' }}">
                                    <i class="fa-solid fa-hand-holding-dollar w-4 text-center text-cyan-400"></i>
                                    <span>{{ __('Due Ledger') }}</span>
                                </a>
                                <a href="{{ route('halakhata.communication') }}" class="nav-link flex items-center gap-2.5 px-3 py-2 rounded-lg text-xs transition-all {{ request()->routeIs('halakhata.communication*') ? 'active-link font-bold shadow-sm' : '' }}">
                                    <i class="fa-solid fa-paper-plane w-4 text-center text-sky-400"></i>
                                    <span>{{ __('Communication (SMS/Email)') }}</span>
                                </a>
                                <a href="{{ route('halakhata.templates') }}" class="nav-link flex items-center gap-2.5 px-3 py-2 rounded-lg text-xs transition-all {{ request()->routeIs('halakhata.templates*') ? 'active-link font-bold shadow-sm' : '' }}">
                                    <i class="fa-solid fa-file-lines w-4 text-center text-purple-400"></i>
                                    <span>{{ __('Template Management') }}</span>
                                </a>
                                <a href="{{ route('halakhata.reports') }}" class="nav-link flex items-center gap-2.5 px-3 py-2 rounded-lg text-xs transition-all {{ request()->routeIs('halakhata.reports*') ? 'active-link font-bold shadow-sm' : '' }}">
                                    <i class="fa-solid fa-file-export w-4 text-center text-rose-400"></i>
                                    <span>{{ __('Halakhata Reports') }}</span>
                                </a>
                            </div>
                        </div>
                        @endif
                    @endif

                    <!-- মহাজনের খাতা ও ক্রয় (শুধুমাত্র প্রো / আনলিমিটেড প্যাকেজ) -->
                    @if($hasProPlan && auth()->user()->hasPermission('suppliers.view'))
                        <a href="{{ route('suppliers.index') }}" class="nav-link flex items-center gap-3 px-3 py-2.5 rounded-xl transition-all {{ request()->routeIs('suppliers.*') || request()->routeIs('purchases.*') ? 'active-link font-bold shadow-md' : '' }}">
                            <i class="fa-solid fa-truck-ramp-box w-5 text-center"></i>
                            <span>{{ __('menu.suppliers_purchases') }}</span>
                        </a>
                    @endif

                    <!-- আয়-ব্যয় -->
                    @if(auth()->user()->hasPermission('expenses.view'))
                        <a href="{{ route('expenses.index') }}" class="nav-link flex items-center gap-3 px-3 py-2.5 rounded-xl transition-all {{ request()->routeIs('expenses.*') ? 'active-link font-bold shadow-md' : '' }}">
                            <i class="fa-solid fa-money-bill-transfer w-5 text-center text-rose-400"></i>
                            <span>{{ __('menu.daily_expenses') }}</span>
                        </a>
                    @endif

                    @if($hasProPlan && (auth()->user()->canManageBusiness() || auth()->user()->hasPermission('reports.view')))
                        <!-- রিপোর্ট ও লাভ-ক্ষতি (শুধুমাত্র প্রো / আনলিমিটেড প্যাকেজ) -->
                        <a href="{{ route('reports.index') }}" class="nav-link flex items-center gap-3 px-3 py-2.5 rounded-xl transition-all {{ request()->routeIs('reports.*') ? 'active-link font-bold shadow-md' : '' }}">
                            <i class="fa-solid fa-chart-pie w-5 text-center text-cyan-400"></i>
                            <span>{{ __('menu.reports_analytics') }}</span>
                        </a>
                    @endif

                    @if(auth()->user()->isOwner())
                        <!-- কর্মচারী ও পারমিশন -->
                        <a href="{{ route('staff.index') }}" class="nav-link flex items-center gap-3 px-3 py-2.5 rounded-xl transition-all {{ request()->routeIs('staff.index') ? 'active-link font-bold shadow-md' : '' }}">
                            <i class="fa-solid fa-users-gear w-5 text-center"></i>
                            <span>{{ __('menu.staff_roles') }}</span>
                        </a>

                        <!-- রোলের পারমিশন বিস্তারিত -->
                        <a href="{{ route('staff.roles') }}" class="nav-link flex items-center gap-3 px-3 py-2.5 rounded-xl transition-all {{ request()->routeIs('staff.roles*') ? 'active-link font-bold shadow-md' : '' }}">
                            <i class="fa-solid fa-shield-halved w-5 text-center text-emerald-400"></i>
                            <span>{{ __('menu.role_permissions') }}</span>
                        </a>

                        <!-- স্টাফ এক্টিভিটি -->
                        <a href="{{ route('staff.activity') }}" class="nav-link flex items-center gap-3 px-3 py-2.5 rounded-xl transition-all {{ request()->routeIs('staff.activity') ? 'active-link font-bold shadow-md' : '' }}">
                            <i class="fa-solid fa-user-clock w-5 text-center text-teal-400"></i>
                            <span>{{ __('menu.staff_activity') }}</span>
                        </a>

                        <!-- সেটিংস -->
                        <a href="{{ route('settings.index') }}" class="nav-link flex items-center gap-3 px-3 py-2.5 rounded-xl transition-all {{ request()->routeIs('settings.*') ? 'active-link font-bold shadow-md' : '' }}">
                            <i class="fa-solid fa-gear w-5 text-center"></i>
                            <span>{{ __('menu.shop_settings') }}</span>
                        </a>
                    @endif

                    <!-- সাবস্ক্রিপশন প্যাকেজ -->
                    <a href="{{ route('subscription.index') }}" class="nav-link flex items-center gap-3 px-3 py-2.5 rounded-xl transition-all {{ request()->routeIs('subscription.*') ? 'active-link font-bold shadow-md' : '' }}">
                        <i class="fa-solid fa-crown w-5 text-center text-yellow-400"></i>
                        <span>{{ __('menu.packages_billing') }}</span>
                    </a>
                @endif

                <!-- ব্যবহারকারী ম্যানুয়াল / User Manual Flipbook -->
                <div class="pt-2 mt-2 border-t border-slate-700/50">
                    <button type="button" 
                            id="open-manual-btn"
                            class="w-full nav-link flex items-center justify-between px-3 py-2.5 rounded-xl transition-all hover:bg-white/10 text-slate-300 hover:text-white group text-left cursor-pointer"
                            aria-label="{{ __('menu.user_manual') }}">
                        <span class="flex items-center gap-3">
                            <!-- Heroicon Book Open SVG -->
                            <svg xmlns="http://www.w3.org/2000/svg" class="w-5 h-5 text-emerald-400 group-hover:text-emerald-300 transition-colors shrink-0" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2">
                                <path stroke-linecap="round" stroke-linejoin="round" d="M12 6.253v13m0-13C10.832 5.477 9.246 5 7.5 5S4.168 5.477 3 6.253v13C4.168 18.477 5.754 18 7.5 18s3.332.477 4.5 1.253m0-13C13.168 5.477 14.754 5 16.5 5c1.747 0 3.332.477 4.5 1.253v13C19.832 18.477 18.247 18 16.5 18c-1.746 0-3.332.477-4.5 1.253" />
                            </svg>
                            <span class="font-medium">{{ __('menu.user_manual') }}</span>
                        </span>
                        <span class="text-[10px] bg-emerald-500/20 text-emerald-300 border border-emerald-500/30 px-1.5 py-0.5 rounded font-bold uppercase tracking-wider">{{ __('menu.guide') }}</span>
                    </button>
                </div>
            </nav>

            <!-- নিচে ব্যবহারকারীর প্রোফাইল ও লগআউট -->
            <div class="app-sidebar-header p-3 border-t flex items-center justify-between">
                <div class="flex items-center space-x-2.5 space-x-reverse truncate">
                    <div class="w-9 h-9 rounded-xl bg-white/10 border border-white/10 flex items-center justify-center font-bold shrink-0">
                        {{ mb_substr(auth()->user()->name, 0, 1) }}
                    </div>
                    <div class="truncate text-xs">
                        <p class="font-bold truncate max-w-[120px]">{{ auth()->user()->name }}</p>
                        <p class="opacity-70 text-[11px] truncate max-w-[120px]">{{ auth()->user()->email }}</p>
                    </div>
                </div>
                <form action="{{ route('logout') }}" method="POST">
                    @csrf
                    <button type="submit" title="{{ __('menu.logout') }}" class="p-2 opacity-70 hover:opacity-100 hover:text-rose-400 rounded-xl transition-colors">
                        <i class="fa-solid fa-right-from-bracket"></i>
                    </button>
                </form>
            </div>
        </aside>

        <!-- প্রধান কন্টেন্ট এরিয়া (Main Area) -->
        <div class="flex-1 flex flex-col min-w-0 overflow-hidden">
            
            <!-- টপবার (Modern Header with Language & Section Theme Customizer) -->
            <header class="app-header h-18 border-b flex items-center justify-between gap-3 px-4 md:px-6 2xl:px-8 shrink-0 no-print shadow-xs z-30">
                <div class="flex items-center space-x-3 min-w-0 flex-1">
                    <button @click="sidebarOpen = true" class="md:hidden p-2 rounded-xl hover:bg-slate-100/50 transition-colors shrink-0">
                        <i class="fa-solid fa-bars text-xl"></i>
                    </button>
                    <div class="min-w-0">
                        <h2 class="text-base md:text-xl font-bold leading-tight truncate">
                            @yield('header_title', __('menu.dashboard'))
                        </h2>
                        @if(auth()->user()->business)
                            <span class="text-xs opacity-70 hidden sm:block truncate">
                                {{ auth()->user()->business->name }} &bull; {{ auth()->user()->business->phone }}
                            </span>
                        @endif
                    </div>
                </div>

                <!-- ডান পাশের কন্ট্রোলস (Plan Badge, Theme Customizer, Language, POS) -->
                <div class="flex items-center space-x-2 sm:space-x-2.5 shrink-0">
                    
                    <!-- কারেন্ট প্ল্যান স্ট্যাটাস ব্যাজ -->
                    @if(auth()->user()->business)
                        @php
                            $curSub = auth()->user()->business->activeSubscription;
                            $daysLeft = $curSub ? max(0, (int) now()->diffInDays($curSub->ends_at, false)) : 0;
                        @endphp
                        <a href="{{ route('subscription.index') }}" title="প্যাকেজ বিশদ" 
                           class="hidden lg:flex items-center gap-1.5 px-3 py-1.5 rounded-full text-xs font-bold transition-all border whitespace-nowrap shrink-0 {{ $daysLeft <= 5 ? 'bg-amber-50 text-amber-800 border-amber-300' : 'bg-emerald-50 text-emerald-800 border-emerald-200' }}">
                            <i class="fa-solid fa-crown {{ $daysLeft <= 5 ? 'text-amber-500' : 'text-emerald-600' }}"></i>
                            <span>{{ $curSub->plan->name ?? 'প্ল্যান' }}</span>
                            <span class="text-[10px] px-1.5 py-0.5 rounded-full {{ $daysLeft <= 5 ? 'bg-amber-200 text-amber-900' : 'bg-emerald-200 text-emerald-900' }}">
                                {{ $daysLeft }} দিন
                            </span>
                        </a>
                    @endif

                    <!-- বাংলা টু ইংলিশ পরিবর্তন বাটন (Language Switcher) -->
                    <div class="inline-flex rounded-xl bg-slate-100 p-0.5 border border-slate-200 text-xs font-bold shrink-0">
                        <a href="{{ route('language.switch', 'bn') }}" 
                           class="px-2.5 py-1 rounded-lg transition-all whitespace-nowrap {{ app()->getLocale() === 'bn' ? 'bg-white text-emerald-700 shadow-xs' : 'text-slate-500 hover:text-slate-900' }}">
                            🇧🇩 বাংলা
                        </a>
                        <a href="{{ route('language.switch', 'en') }}" 
                           class="px-2.5 py-1 rounded-lg transition-all whitespace-nowrap {{ app()->getLocale() === 'en' ? 'bg-white text-emerald-700 shadow-xs' : 'text-slate-500 hover:text-slate-900' }}">
                            🇬🇧 EN
                        </a>
                    </div>

                    <!-- হেল্পলাইন ও কাস্টমার সাপোর্ট বাটন -->
                    @if(isset($systemHelpline) && ($systemHelpline['is_active'] ?? true))
                        <button @click="helplineModalOpen = true" title="{{ __('Helpline & Support') }}" 
                                class="h-9 px-2.5 rounded-xl bg-emerald-50 hover:bg-emerald-100 text-emerald-800 border border-emerald-200 flex items-center gap-1.5 transition-colors shadow-xs text-xs font-bold whitespace-nowrap shrink-0">
                            <i class="fa-solid fa-headset text-emerald-600 text-sm"></i>
                            <span class="hidden xl:inline">{{ __('Helpline') }}</span>
                        </button>
                    @endif

                    <!-- নোটিফিকেশন বেল ও ড্রপডাউন -->
                    <div class="relative" x-data="{ open: false }" @click.away="open = false">
                        <button @click="open = !open" title="{{ __('Notice Board') }}"
                                class="w-9 h-9 rounded-xl bg-slate-100 hover:bg-slate-200 border border-slate-200 flex items-center justify-center text-slate-700 transition-colors shadow-xs relative">
                            <i class="fa-solid fa-bell text-sm"></i>
                            @if(isset($systemNormalNotices) && $systemNormalNotices->count() > 0)
                                <span class="absolute -top-1 -right-1 w-4 h-4 bg-rose-500 text-white rounded-full text-[9px] font-black flex items-center justify-center shadow-xs">
                                    {{ $systemNormalNotices->count() }}
                                </span>
                            @endif
                        </button>

                        <!-- ড্রপডাউন মেনু -->
                        <div x-show="open" x-cloak
                             x-transition:enter="transition ease-out duration-150"
                             x-transition:enter-start="opacity-0 scale-95"
                             x-transition:enter-end="opacity-100 scale-100"
                             class="absolute right-0 mt-2 w-80 sm:w-96 bg-white rounded-2xl shadow-xl border border-slate-200 overflow-hidden z-50">
                            
                            <div class="p-3.5 border-b border-slate-100 bg-slate-50/70 flex items-center justify-between">
                                <div class="flex items-center gap-2">
                                    <i class="fa-solid fa-bullhorn text-emerald-600 text-xs"></i>
                                    <h4 class="font-bold text-slate-800 text-xs">{{ __('Notice Board') }}</h4>
                                </div>
                                @if(isset($systemNormalNotices) && $systemNormalNotices->count() > 0)
                                    <span class="px-2 py-0.5 rounded-full bg-emerald-100 text-emerald-800 font-bold text-[10px]">
                                        {{ $systemNormalNotices->count() }} {{ __('Active') }}
                                    </span>
                                @endif
                            </div>

                            <div class="max-h-80 overflow-y-auto divide-y divide-slate-100">
                                @if(isset($systemNormalNotices) && $systemNormalNotices->isNotEmpty())
                                    @foreach($systemNormalNotices as $n)
                                        <div @click="selectedNotice = {{ json_encode($n) }}; noticeDetailModalOpen = true; open = false" 
                                             class="p-3.5 hover:bg-slate-50 transition-colors cursor-pointer">
                                            <div class="flex items-start justify-between gap-2">
                                                <h5 class="font-bold text-xs text-slate-900 line-clamp-1">{{ $n->title }}</h5>
                                                <span class="text-[10px] text-slate-400 shrink-0">{{ $n->created_at->diffForHumans() }}</span>
                                            </div>
                                            <p class="text-[11px] text-slate-500 line-clamp-2 mt-1 leading-relaxed">{{ $n->message }}</p>
                                        </div>
                                    @endforeach
                                @else
                                    <div class="p-8 text-center text-slate-400">
                                        <i class="fa-regular fa-bell-slash text-2xl mb-2 text-slate-300"></i>
                                        <p class="text-xs">{{ __('No notices at this time.') }}</p>
                                    </div>
                                @endif
                            </div>
                        </div>
                    </div>

                    <!-- নান্দনিক আলাদা সেকশন কালার ও থিম পিকার বাটন -->
                    <button @click="themeModalOpen = true" title="কালার ও থিম কাস্টমাইজ করুন" 
                            class="w-9 h-9 rounded-xl bg-slate-100 hover:bg-slate-200 border border-slate-200 flex items-center justify-center text-slate-700 transition-colors shadow-xs">
                        <i class="fa-solid fa-palette text-sm"></i>
                    </button>

                    <!-- কুইক পিওএস বাটন -->
                    @if(!auth()->user()->isSuperAdmin())
                        <a href="{{ route('pos.index') }}" 
                           class="inline-flex items-center gap-2 bg-theme-main hover:bg-theme-dark text-white px-3 md:px-4 py-2 rounded-xl text-xs font-bold shadow-sm transition-all transform active:scale-95 whitespace-nowrap shrink-0">
                            <i class="fa-solid fa-cash-register"></i>
                            <span class="hidden sm:inline">{{ __('New Bill (POS)') }}</span>
                        </a>
                    @endif

                </div>
            </header>

            <!-- জরুরি নোটিশ টাইপরাইটার অ্যানিমেশন / হালকা এলার্ট স্ট্রিপ (Emergency Notice Typewriter Alert) -->
            @if(isset($systemEmergencyNotices) && $systemEmergencyNotices->isNotEmpty())
                @php
                    $emergencyNoticeList = $systemEmergencyNotices->map(fn($n) => [
                        'id' => $n->id,
                        'title' => $n->title,
                        'message' => $n->message,
                        'full_text' => '📢 ' . $n->title . ': ' . $n->message
                    ])->values();
                    $firstEmergency = $systemEmergencyNotices->first();
                @endphp
                <div x-data="emergencyNoticeTypewriter({{ json_encode($emergencyNoticeList) }})"
                     x-show="!dismissed" x-cloak
                     class="bg-rose-50/95 border-b border-rose-200/90 text-rose-950 px-4 py-2.5 flex items-center justify-between shadow-2xs relative z-20 shrink-0 transition-all">
                    
                    <div class="flex items-center gap-2 sm:gap-3 overflow-hidden flex-1 mr-3">
                        <!-- ব্লিঙ্কিং জরুরি ব্যাজ -->
                        <div class="flex items-center gap-1.5 px-2.5 py-1 rounded-full bg-rose-100 border border-rose-300 text-rose-800 text-[10px] sm:text-[11px] font-black shrink-0 tracking-wider shadow-2xs">
                            <span class="w-2 h-2 rounded-full bg-rose-600 animate-ping"></span>
                            <i class="fa-solid fa-triangle-exclamation text-rose-600"></i>
                            <span class="uppercase tracking-widest">{{ __('EMERGENCY') }}</span>
                        </div>

                        <!-- টাইপরাইটার লাইভ টেক্সট -->
                        <div class="flex-1 overflow-hidden relative text-xs sm:text-sm font-bold text-slate-800 select-none cursor-pointer"
                             @click="if(currentNotice) { selectedNotice = currentNotice; noticeDetailModalOpen = true; }">
                            <span class="text-rose-900 font-extrabold" x-text="displayText"></span>
                            <span class="inline-block w-1.5 h-3.5 bg-rose-600 ml-0.5 align-middle animate-pulse"></span>
                        </div>
                    </div>

                    <!-- বাটনসমূহ -->
                    <div class="flex items-center gap-1.5 shrink-0">
                        <button @click="selectedNotice = currentNotice || {{ json_encode($firstEmergency) }}; noticeDetailModalOpen = true" type="button"
                                class="px-2.5 py-1 rounded-lg bg-white hover:bg-rose-100 text-rose-800 text-[11px] font-bold transition-all border border-rose-200 shadow-2xs">
                            {{ __('View Details') }}
                        </button>
                        <button @click="dismissed = true" type="button" class="text-slate-400 hover:text-rose-700 p-1 rounded-lg transition-colors" title="{{ __('Dismiss') }}">
                            <i class="fa-solid fa-xmark text-xs"></i>
                        </button>
                    </div>
                </div>
            @endif

            <!-- প্রধান কন্টেন্ট এরিয়া -->
            <main class="flex-1 overflow-y-auto p-4 md:p-5 lg:p-6 2xl:p-8">
                @yield('content')
            </main>
        </div>
    </div>

    <!-- সেকশন ভিত্তিক কালার ও থিম কাস্টমাইজার মডাল (Section-wise Theme Customizer Modal) -->
    <div x-show="themeModalOpen" x-cloak 
         class="fixed inset-0 z-50 overflow-y-auto bg-slate-900/60 backdrop-blur-xs flex items-center justify-center p-4"
         x-transition:enter="transition-opacity ease-linear duration-200"
         x-transition:enter-start="opacity-0"
         x-transition:enter-end="opacity-100"
         x-transition:leave="transition-opacity ease-linear duration-150"
         x-transition:leave-start="opacity-100"
         x-transition:leave-end="opacity-0">
        
        <div class="bg-white rounded-3xl max-w-xl w-full p-6 shadow-2xl border border-slate-100 relative" 
             @click.away="themeModalOpen = false"
             x-transition:enter="transition ease-out duration-200"
             x-transition:enter-start="opacity-0 scale-95"
             x-transition:enter-end="opacity-100 scale-100"
             x-transition:leave="transition ease-in duration-150"
             x-transition:leave-start="opacity-100 scale-100"
             x-transition:leave-end="opacity-0 scale-95">
            
            <div class="flex items-center justify-between pb-4 border-b border-slate-100">
                <div class="flex items-center gap-2.5">
                    <div class="w-9 h-9 rounded-xl bg-emerald-50 text-emerald-600 flex items-center justify-center">
                        <i class="fa-solid fa-brush text-base"></i>
                    </div>
                    <div>
                        <h3 class="font-bold text-slate-900 text-base">থিম ও কালার কাস্টমাইজেশন</h3>
                        <p class="text-xs text-slate-500">আলাদা আলাদা সেকশনের রঙ আপনার পছন্দমতো নির্ধারণ করুন</p>
                    </div>
                </div>
                <button @click="themeModalOpen = false" class="text-slate-400 hover:text-slate-600 p-1">
                    <i class="fa-solid fa-xmark text-lg"></i>
                </button>
            </div>

            <!-- ট্যাব নেভিগেশন (Presets vs Section Customization) -->
            <div class="flex border-b border-slate-100 mt-4 mb-5">
                <button type="button" @click="activeTab = 'sections'" 
                        :class="activeTab === 'sections' ? 'border-b-2 border-emerald-600 text-emerald-700 font-bold' : 'text-slate-500 hover:text-slate-800 font-medium'"
                        class="pb-2.5 px-4 text-xs transition-colors">
                    <i class="fa-solid fa-sliders mr-1.5"></i>আলাদা সেকশন কালার
                </button>
                <button type="button" @click="activeTab = 'presets'" 
                        :class="activeTab === 'presets' ? 'border-b-2 border-emerald-600 text-emerald-700 font-bold' : 'text-slate-500 hover:text-slate-800 font-medium'"
                        class="pb-2.5 px-4 text-xs transition-colors">
                    <i class="fa-solid fa-wand-magic-sparkles mr-1.5"></i>তাত্ক্ষণিক প্রিসেট থিম
                </button>
            </div>

            <!-- ট্যাব ১: আলাদা সেকশন কালার (Independent Section Controls) -->
            <div x-show="activeTab === 'sections'" class="space-y-4 max-h-[60vh] overflow-y-auto pr-1">
                
                <!-- ১. সাইডবার রঙ (Sidebar Background) -->
                <div class="p-3 bg-slate-50 rounded-2xl border border-slate-100">
                    <label class="block text-xs font-bold text-slate-800 mb-2 flex items-center justify-between">
                        <span><i class="fa-solid fa-table-columns mr-1.5 text-emerald-600"></i>সাইডবার ব্যাকগ্রাউন্ড ও টেক্সট</span>
                        <span class="text-[10px] text-slate-500">Sidebar Color</span>
                    </label>
                    <div class="grid grid-cols-6 gap-2">
                        <button type="button" @click="setSidebarColor('#0f172a', '#020617', '#e2e8f0')" 
                                class="flex flex-col items-center gap-1 p-1 rounded-xl border border-slate-200 hover:border-emerald-500 transition-all text-center">
                            <span class="w-7 h-7 rounded-lg bg-slate-900 border border-slate-700 shadow-xs"></span>
                            <span class="text-[9px] font-bold text-slate-700">ডার্ক স্লেট</span>
                        </button>
                        <button type="button" @click="setSidebarColor('#0a192f', '#020c1b', '#ccd6f6')" 
                                class="flex flex-col items-center gap-1 p-1 rounded-xl border border-slate-200 hover:border-emerald-500 transition-all text-center">
                            <span class="w-7 h-7 rounded-lg bg-[#0a192f] border border-blue-900 shadow-xs"></span>
                            <span class="text-[9px] font-bold text-slate-700">ডিপ নেভি</span>
                        </button>
                        <button type="button" @click="setSidebarColor('#064e3b', '#022c22', '#d1fae5')" 
                                class="flex flex-col items-center gap-1 p-1 rounded-xl border border-slate-200 hover:border-emerald-500 transition-all text-center">
                            <span class="w-7 h-7 rounded-lg bg-[#064e3b] border border-emerald-800 shadow-xs"></span>
                            <span class="text-[9px] font-bold text-slate-700">ফরেস্ট গ্রিন</span>
                        </button>
                        <button type="button" @click="setSidebarColor('#2e1065', '#1e054a', '#ede9fe')" 
                                class="flex flex-col items-center gap-1 p-1 rounded-xl border border-slate-200 hover:border-emerald-500 transition-all text-center">
                            <span class="w-7 h-7 rounded-lg bg-[#2e1065] border border-purple-900 shadow-xs"></span>
                            <span class="text-[9px] font-bold text-slate-700">রয়েল ভায়োলেট</span>
                        </button>
                        <button type="button" @click="setSidebarColor('#18181b', '#09090b', '#f4f4f5')" 
                                class="flex flex-col items-center gap-1 p-1 rounded-xl border border-slate-200 hover:border-emerald-500 transition-all text-center">
                            <span class="w-7 h-7 rounded-lg bg-zinc-900 border border-zinc-800 shadow-xs"></span>
                            <span class="text-[9px] font-bold text-slate-700">চারকোল</span>
                        </button>
                        <button type="button" @click="setSidebarColor('#ffffff', '#f8fafc', '#1e293b')" 
                                class="flex flex-col items-center gap-1 p-1 rounded-xl border border-slate-200 hover:border-emerald-500 transition-all text-center">
                            <span class="w-7 h-7 rounded-lg bg-white border border-slate-300 shadow-xs"></span>
                            <span class="text-[9px] font-bold text-slate-700">স্নো হোয়াইট</span>
                        </button>
                    </div>
                </div>

                <!-- ২. হেডার ও টপবার রঙ (Header/Topbar Background) -->
                <div class="p-3 bg-slate-50 rounded-2xl border border-slate-100">
                    <label class="block text-xs font-bold text-slate-800 mb-2 flex items-center justify-between">
                        <span><i class="fa-solid fa-window-maximize mr-1.5 text-blue-600"></i>হেডার ও টপবার কালার</span>
                        <span class="text-[10px] text-slate-500">Header Color</span>
                    </label>
                    <div class="grid grid-cols-4 gap-2">
                        <button type="button" @click="setHeaderColor('#ffffff', '#0f172a')" 
                                class="flex items-center gap-2 p-2 rounded-xl bg-white border border-slate-200 hover:border-blue-500 text-left transition-all">
                            <span class="w-5 h-5 rounded-full bg-white border border-slate-300 shrink-0"></span>
                            <span class="text-xs font-bold text-slate-800">পিউর হোয়াইট</span>
                        </button>
                        <button type="button" @click="setHeaderColor('#f8fafc', '#1e293b')" 
                                class="flex items-center gap-2 p-2 rounded-xl bg-white border border-slate-200 hover:border-blue-500 text-left transition-all">
                            <span class="w-5 h-5 rounded-full bg-slate-100 border border-slate-300 shrink-0"></span>
                            <span class="text-xs font-bold text-slate-800">সফট স্লেট</span>
                        </button>
                        <button type="button" @click="setHeaderColor('#0f172a', '#ffffff')" 
                                class="flex items-center gap-2 p-2 rounded-xl bg-white border border-slate-200 hover:border-blue-500 text-left transition-all">
                            <span class="w-5 h-5 rounded-full bg-slate-900 border border-slate-700 shrink-0"></span>
                            <span class="text-xs font-bold text-slate-800">ডার্ক মোড</span>
                        </button>
                        <button type="button" @click="setHeaderColor('#064e3b', '#ffffff')" 
                                class="flex items-center gap-2 p-2 rounded-xl bg-white border border-slate-200 hover:border-blue-500 text-left transition-all">
                            <span class="w-5 h-5 rounded-full bg-emerald-800 border border-emerald-900 shrink-0"></span>
                            <span class="text-xs font-bold text-slate-800">এমারেল্ড টিন্ট</span>
                        </button>
                    </div>
                </div>

                <!-- ৩. মূল কন্টেন্ট ব্যাকগ্রাউন্ড (Page Content Background) -->
                <div class="p-3 bg-slate-50 rounded-2xl border border-slate-100">
                    <label class="block text-xs font-bold text-slate-800 mb-2 flex items-center justify-between">
                        <span><i class="fa-solid fa-layer-group mr-1.5 text-purple-600"></i>মূল কন্টেন্ট ব্যাকগ্রাউন্ড কালার</span>
                        <span class="text-[10px] text-slate-500">Body Background</span>
                    </label>
                    <div class="grid grid-cols-5 gap-2">
                        <button type="button" @click="setBodyColor('#f8fafc', '#1e293b')" 
                                class="flex flex-col items-center gap-1 p-1 rounded-xl border border-slate-200 hover:border-purple-500 transition-all text-center">
                            <span class="w-7 h-7 rounded-lg bg-slate-50 border border-slate-200 shadow-xs"></span>
                            <span class="text-[9px] font-bold text-slate-700">সফট ক্লাউড</span>
                        </button>
                        <button type="button" @click="setBodyColor('#ffffff', '#0f172a')" 
                                class="flex flex-col items-center gap-1 p-1 rounded-xl border border-slate-200 hover:border-purple-500 transition-all text-center">
                            <span class="w-7 h-7 rounded-lg bg-white border border-slate-300 shadow-xs"></span>
                            <span class="text-[9px] font-bold text-slate-700">পিউর হোয়াইট</span>
                        </button>
                        <button type="button" @click="setBodyColor('#f1f5f9', '#0f172a')" 
                                class="flex flex-col items-center gap-1 p-1 rounded-xl border border-slate-200 hover:border-purple-500 transition-all text-center">
                            <span class="w-7 h-7 rounded-lg bg-slate-100 border border-slate-300 shadow-xs"></span>
                            <span class="text-[9px] font-bold text-slate-700">লাইট স্লেট</span>
                        </button>
                        <button type="button" @click="setBodyColor('#fcfbf7', '#292524')" 
                                class="flex flex-col items-center gap-1 p-1 rounded-xl border border-slate-200 hover:border-purple-500 transition-all text-center">
                            <span class="w-7 h-7 rounded-lg bg-[#fcfbf7] border border-amber-200 shadow-xs"></span>
                            <span class="text-[9px] font-bold text-slate-700">আইভরি ক্রিম</span>
                        </button>
                        <button type="button" @click="setBodyColor('#0b0f19', '#f1f5f9')" 
                                class="flex flex-col items-center gap-1 p-1 rounded-xl border border-slate-200 hover:border-purple-500 transition-all text-center">
                            <span class="w-7 h-7 rounded-lg bg-[#0b0f19] border border-slate-800 shadow-xs"></span>
                            <span class="text-[9px] font-bold text-slate-700">ডার্ক নাইট</span>
                        </button>
                    </div>
                </div>

                <!-- ৪. প্রাইমারি বাটন ও অ্যাকসেন্ট রঙ (Accent/Brand Color) -->
                <div class="p-3 bg-slate-50 rounded-2xl border border-slate-100">
                    <label class="block text-xs font-bold text-slate-800 mb-2 flex items-center justify-between">
                        <span><i class="fa-solid fa-circle-dot mr-1.5 text-rose-600"></i>বাটন ও অ্যাকসেন্ট হাইলাইট রঙ</span>
                        <span class="text-[10px] text-slate-500">Accent Color</span>
                    </label>
                    <div class="grid grid-cols-6 gap-2">
                        <button type="button" @click="setAccent('emerald')" class="p-1 rounded-xl border border-slate-200 hover:border-emerald-500 flex flex-col items-center gap-1">
                            <span class="w-6 h-6 rounded-full bg-emerald-600 shadow-xs"></span>
                            <span class="text-[9px] font-bold text-slate-700">সবুজ</span>
                        </button>
                        <button type="button" @click="setAccent('blue')" class="p-1 rounded-xl border border-slate-200 hover:border-blue-500 flex flex-col items-center gap-1">
                            <span class="w-6 h-6 rounded-full bg-blue-600 shadow-xs"></span>
                            <span class="text-[9px] font-bold text-slate-700">ব্লু</span>
                        </button>
                        <button type="button" @click="setAccent('purple')" class="p-1 rounded-xl border border-slate-200 hover:border-purple-500 flex flex-col items-center gap-1">
                            <span class="w-6 h-6 rounded-full bg-purple-600 shadow-xs"></span>
                            <span class="text-[9px] font-bold text-slate-700">পার্পল</span>
                        </button>
                        <button type="button" @click="setAccent('amber')" class="p-1 rounded-xl border border-slate-200 hover:border-amber-500 flex flex-col items-center gap-1">
                            <span class="w-6 h-6 rounded-full bg-amber-500 shadow-xs"></span>
                            <span class="text-[9px] font-bold text-slate-700">সোনালী</span>
                        </button>
                        <button type="button" @click="setAccent('rose')" class="p-1 rounded-xl border border-slate-200 hover:border-rose-500 flex flex-col items-center gap-1">
                            <span class="w-6 h-6 rounded-full bg-rose-600 shadow-xs"></span>
                            <span class="text-[9px] font-bold text-slate-700">রোজ</span>
                        </button>
                        <button type="button" @click="setAccent('rainbow')" class="p-1 rounded-xl border border-slate-200 hover:border-pink-500 flex flex-col items-center gap-1">
                            <span class="w-6 h-6 rounded-full bg-gradient-to-r from-red-500 via-green-500 to-blue-500 shadow-xs"></span>
                            <span class="text-[9px] font-bold text-slate-700">রেইনবো</span>
                        </button>
                    </div>
                </div>

            </div>

            <!-- ট্যাব ২: তাত্ক্ষণিক প্রিসেট থিমসমূহ (Presets) -->
            <div x-show="activeTab === 'presets'" class="space-y-3 max-h-[60vh] overflow-y-auto pr-1">
                <div class="grid grid-cols-2 sm:grid-cols-3 gap-3">
                    <!-- পান্না সবুজ -->
                    <button type="button" @click="applyPreset('emerald')" 
                            class="p-3 rounded-2xl border-2 border-slate-100 hover:border-emerald-500 hover:bg-emerald-50/20 text-left transition-all group">
                        <div class="flex items-center gap-2 mb-2">
                            <span class="w-6 h-6 rounded-full bg-emerald-600 shadow-xs"></span>
                            <span class="text-xs font-bold text-slate-800">পান্না সবুজ</span>
                        </div>
                        <p class="text-[10px] text-slate-500">ক্লাসিক মুদি ও রিটেইল শপ থিম</p>
                    </button>

                    <!-- রয়্যাল ব্লু -->
                    <button type="button" @click="applyPreset('blue')" 
                            class="p-3 rounded-2xl border-2 border-slate-100 hover:border-blue-500 hover:bg-blue-50/20 text-left transition-all group">
                        <div class="flex items-center gap-2 mb-2">
                            <span class="w-6 h-6 rounded-full bg-blue-600 shadow-xs"></span>
                            <span class="text-xs font-bold text-slate-800">রয়্যাল ব্লু</span>
                        </div>
                        <p class="text-[10px] text-slate-500">করপোরেট ও টেক শপ থিম</p>
                    </button>

                    <!-- রাজকীয় পার্পল -->
                    <button type="button" @click="applyPreset('purple')" 
                            class="p-3 rounded-2xl border-2 border-slate-100 hover:border-purple-500 hover:bg-purple-50/20 text-left transition-all group">
                        <div class="flex items-center gap-2 mb-2">
                            <span class="w-6 h-6 rounded-full bg-purple-600 shadow-xs"></span>
                            <span class="text-xs font-bold text-slate-800">রাজকীয় পার্পল</span>
                        </div>
                        <p class="text-[10px] text-slate-500">বুটিক ও প্রসাধন সামগ্রী শপ</p>
                    </button>

                    <!-- উষ্ণ সোনালী -->
                    <button type="button" @click="applyPreset('amber')" 
                            class="p-3 rounded-2xl border-2 border-slate-100 hover:border-amber-500 hover:bg-amber-50/20 text-left transition-all group">
                        <div class="flex items-center gap-2 mb-2">
                            <span class="w-6 h-6 rounded-full bg-amber-500 shadow-xs"></span>
                            <span class="text-xs font-bold text-slate-800">উষ্ণ সোনালী</span>
                        </div>
                        <p class="text-[10px] text-slate-500">জুয়েলারি ও সুইটমিট শপ</p>
                    </button>

                    <!-- রোজ পিঙ্ক -->
                    <button type="button" @click="applyPreset('rose')" 
                            class="p-3 rounded-2xl border-2 border-slate-100 hover:border-rose-500 hover:bg-rose-50/20 text-left transition-all group">
                        <div class="flex items-center gap-2 mb-2">
                            <span class="w-6 h-6 rounded-full bg-rose-600 shadow-xs"></span>
                            <span class="text-xs font-bold text-slate-800">রোজ পিঙ্ক</span>
                        </div>
                        <p class="text-[10px] text-slate-500">ফ্যাশন ও লাইফস্টাইল শপ</p>
                    </button>

                    <!-- ডার্ক মোড -->
                    <button type="button" @click="applyPreset('dark')" 
                            class="p-3 rounded-2xl border-2 border-slate-100 hover:border-slate-700 hover:bg-slate-900/10 text-left transition-all group">
                        <div class="flex items-center gap-2 mb-2">
                            <span class="w-6 h-6 rounded-full bg-slate-900 shadow-xs"></span>
                            <span class="text-xs font-bold text-slate-800">ডার্ক মোড</span>
                        </div>
                        <p class="text-[10px] text-slate-500">রাতের কাজের জন্য আরামদায়ক</p>
                    </button>
                </div>

                <!-- রেইনবো স্পেশাল মোড -->
                <div class="pt-2">
                    <button type="button" @click="applyPreset('rainbow')" 
                            class="w-full py-2.5 px-4 rounded-2xl text-xs font-bold text-white bg-gradient-to-r from-red-500 via-amber-500 via-green-500 via-blue-500 to-purple-600 hover:opacity-95 shadow-md flex items-center justify-center gap-2 transition-transform active:scale-98">
                        <i class="fa-solid fa-wand-magic-sparkles"></i>
                        <span>ভাইব্রেন্ট রেইনবো স্পেশাল মোড</span>
                    </button>
                </div>
            </div>

            <!-- ফুটার অ্যাকশন (রিসেট ও সেভ) -->
            <div class="flex items-center justify-between pt-4 mt-4 border-t border-slate-100">
                <button type="button" @click="resetToDefault()" 
                        class="text-xs text-rose-600 hover:text-rose-800 font-bold flex items-center gap-1.5">
                    <i class="fa-solid fa-rotate-left"></i>ডিফল্ট কালারে রিসেট
                </button>
                <button type="button" @click="themeModalOpen = false" 
                        class="py-2 px-5 bg-slate-900 hover:bg-slate-800 text-white text-xs font-bold rounded-xl shadow-xs transition-colors">
                    সম্পন্ন (Done)
                </button>
            </div>
        </div>
    </div>

    <!-- গ্লোবাল নোটিফিকেশন টোস্ট এরিয়া (Floating Toast Notifications) -->
    <div x-data="toastManager()" class="fixed top-5 right-5 z-50 flex flex-col space-y-2 pointer-events-none max-w-sm w-full">
        <template x-for="toast in toasts" :key="toast.id">
            <div x-show="toast.visible" 
                 x-transition:enter="transition ease-out duration-300"
                 x-transition:enter-start="opacity-0 transform translate-x-8 scale-90"
                 x-transition:enter-end="opacity-100 transform translate-x-0 scale-100"
                 x-transition:leave="transition ease-in duration-200"
                 x-transition:leave-start="opacity-100 transform translate-x-0 scale-100"
                 x-transition:leave-end="opacity-0 transform translate-x-8 scale-90"
                 :class="{
                     'bg-white border-l-4 border-emerald-500 text-slate-800 shadow-xl': toast.type === 'success',
                     'bg-white border-l-4 border-rose-500 text-slate-800 shadow-xl': toast.type === 'error',
                     'bg-white border-l-4 border-amber-500 text-slate-800 shadow-xl': toast.type === 'warning',
                     'bg-white border-l-4 border-blue-500 text-slate-800 shadow-xl': toast.type === 'info'
                 }"
                 class="pointer-events-auto p-4 rounded-xl border border-slate-100 flex items-start justify-between gap-3 relative overflow-hidden">
                
                <div class="flex items-start gap-3">
                    <span class="mt-0.5 text-base" :class="{
                        'text-emerald-600': toast.type === 'success',
                        'text-rose-600': toast.type === 'error',
                        'text-amber-600': toast.type === 'warning',
                        'text-blue-600': toast.type === 'info'
                    }">
                        <i class="fa-solid" :class="{
                            'fa-circle-check': toast.type === 'success',
                            'fa-circle-exclamation': toast.type === 'error',
                            'fa-triangle-exclamation': toast.type === 'warning',
                            'fa-circle-info': toast.type === 'info'
                        }"></i>
                    </span>
                    <div>
                        <p class="text-xs font-bold text-slate-900" x-text="toast.title"></p>
                        <p class="text-xs text-slate-600 mt-0.5" x-text="toast.message"></p>
                    </div>
                </div>

                <button @click="dismiss(toast.id)" class="text-slate-400 hover:text-slate-600">
                    <i class="fa-solid fa-xmark text-sm"></i>
                </button>
            </div>
        </template>
    </div>

    <!-- গ্লোবাল ডিলেট কনফার্মেশন পপআপ মডাল (Pure JS — Alpine-independent, সকল টেবিলের জন্য) -->
    <div id="global-confirm-modal"
         style="display:none;"
         class="fixed inset-0 z-[9999] flex items-center justify-center p-4 bg-slate-900/70 backdrop-blur-sm">

        <div id="global-confirm-box"
             class="bg-white rounded-3xl max-w-sm w-full p-7 text-center shadow-2xl border border-slate-100"
             style="transform: scale(0.92); opacity:0; transition: transform 0.22s cubic-bezier(.4,0,.2,1), opacity 0.22s ease;">

            <!-- আইকন -->
            <div id="confirm-icon-wrap"
                 class="w-16 h-16 rounded-2xl mx-auto flex items-center justify-center text-2xl mb-4 bg-rose-100 text-rose-600">
                <i id="confirm-modal-icon" class="fa-solid fa-trash-can"></i>
            </div>

            <!-- টাইটেল ও মেসেজ -->
            <h3 id="confirm-title" class="font-bold text-slate-900 text-base leading-snug"></h3>
            <p id="confirm-message" class="text-xs text-slate-500 mt-2 leading-relaxed"></p>

            <!-- বাটনসমূহ -->
            <div class="grid grid-cols-2 gap-3 mt-6">
                <button type="button" id="confirm-cancel-btn"
                        class="py-2.5 px-4 bg-slate-100 hover:bg-slate-200 text-slate-700 font-bold rounded-xl text-xs transition-colors flex items-center justify-center gap-1.5">
                    <i class="fa-solid fa-xmark"></i> <span id="confirm-cancel-text">বাতিল</span>
                </button>
                <button type="button" id="confirm-ok-btn"
                        class="py-2.5 px-4 bg-rose-600 hover:bg-rose-700 text-white font-bold rounded-xl text-xs transition-colors shadow-md flex items-center justify-center gap-1.5">
                    <i id="confirm-ok-icon" class="fa-solid fa-trash-can"></i> <span id="confirm-ok-text">হ্যাঁ, নিশ্চিত করুন</span>
                </button>
            </div>
        </div>
    </div>

    <!-- হেল্পলাইন ও কাস্টমার সাপোর্ট মডাল (Helpline Support Modal) -->
    @if(isset($systemHelpline))
    <div x-show="helplineModalOpen" x-cloak
         class="fixed inset-0 z-50 overflow-y-auto bg-slate-900/60 backdrop-blur-xs flex items-center justify-center p-4"
         x-transition:enter="transition ease-out duration-200"
         x-transition:enter-start="opacity-0"
         x-transition:enter-end="opacity-100"
         x-transition:leave="transition ease-in duration-150"
         x-transition:leave-start="opacity-100"
         x-transition:leave-end="opacity-0">
        
        <div class="bg-white rounded-3xl border border-slate-200 shadow-2xl w-full max-w-md overflow-hidden my-8"
             @click.away="helplineModalOpen = false"
             x-transition:enter="transition ease-out duration-200"
             x-transition:enter-start="opacity-0 scale-95"
             x-transition:enter-end="opacity-100 scale-100">
            
            <div class="bg-gradient-to-r from-emerald-600 to-teal-700 p-6 text-white text-center relative">
                <button @click="helplineModalOpen = false" type="button" class="absolute top-4 right-4 text-white/80 hover:text-white p-1 rounded-lg">
                    <i class="fa-solid fa-xmark text-lg"></i>
                </button>
                <div class="w-14 h-14 rounded-2xl bg-white/10 backdrop-blur-md border border-white/20 flex items-center justify-center text-white text-2xl mx-auto mb-3 shadow-sm">
                    <i class="fa-solid fa-headset"></i>
                </div>
                <h3 class="font-black text-lg">{{ __('Helpline & Support Center') }}</h3>
                <p class="text-xs text-emerald-100 mt-1">{{ __('We are here to assist you with any questions or technical issues') }}</p>
            </div>

            <div class="p-6 space-y-3.5 text-xs">
                <!-- ফোন কল বাটন -->
                <a href="tel:{{ $systemHelpline['phone'] ?? '' }}" class="p-3.5 rounded-2xl border border-slate-200 hover:border-emerald-300 hover:bg-emerald-50/50 flex items-center justify-between transition-all group">
                    <div class="flex items-center gap-3">
                        <div class="w-10 h-10 rounded-xl bg-emerald-50 text-emerald-600 flex items-center justify-center text-base group-hover:bg-emerald-600 group-hover:text-white transition-colors">
                            <i class="fa-solid fa-phone"></i>
                        </div>
                        <div>
                            <span class="text-[11px] text-slate-400 font-semibold block">{{ __('Direct Phone Call') }}</span>
                            <span class="font-bold text-slate-800 text-sm font-mono">{{ $systemHelpline['phone'] ?? '+880 1700-000000' }}</span>
                        </div>
                    </div>
                    <span class="px-2.5 py-1 rounded-lg bg-emerald-100 text-emerald-800 font-bold text-[10px]">{{ __('Call Now') }}</span>
                </a>

                <!-- হোয়াটসঅ্যাপ বাটন -->
                @if(!empty($systemHelpline['whatsapp']))
                    @php
                        $cleanPhone = preg_replace('/[^0-9]/', '', $systemHelpline['whatsapp']);
                    @endphp
                    <a href="https://wa.me/{{ $cleanPhone }}" target="_blank" rel="noopener" class="p-3.5 rounded-2xl border border-slate-200 hover:border-teal-300 hover:bg-teal-50/50 flex items-center justify-between transition-all group">
                        <div class="flex items-center gap-3">
                            <div class="w-10 h-10 rounded-xl bg-teal-50 text-teal-600 flex items-center justify-center text-base group-hover:bg-teal-600 group-hover:text-white transition-colors">
                                <i class="fa-brands fa-whatsapp text-lg"></i>
                            </div>
                            <div>
                                <span class="text-[11px] text-slate-400 font-semibold block">{{ __('WhatsApp Live Chat') }}</span>
                                <span class="font-bold text-slate-800 text-sm font-mono">{{ $systemHelpline['whatsapp'] }}</span>
                            </div>
                        </div>
                        <span class="px-2.5 py-1 rounded-lg bg-teal-100 text-teal-800 font-bold text-[10px]">{{ __('Chat') }}</span>
                    </a>
                @endif

                <!-- ইমেইল বাটন -->
                @if(!empty($systemHelpline['email']))
                    <a href="mailto:{{ $systemHelpline['email'] }}" class="p-3.5 rounded-2xl border border-slate-200 hover:border-blue-300 hover:bg-blue-50/50 flex items-center justify-between transition-all group">
                        <div class="flex items-center gap-3">
                            <div class="w-10 h-10 rounded-xl bg-blue-50 text-blue-600 flex items-center justify-center text-base group-hover:bg-blue-600 group-hover:text-white transition-colors">
                                <i class="fa-solid fa-envelope"></i>
                            </div>
                            <div>
                                <span class="text-[11px] text-slate-400 font-semibold block">{{ __('Support Email') }}</span>
                                <span class="font-bold text-slate-800 font-mono">{{ $systemHelpline['email'] }}</span>
                            </div>
                        </div>
                        <span class="px-2.5 py-1 rounded-lg bg-blue-100 text-blue-800 font-bold text-[10px]">{{ __('Send Email') }}</span>
                    </a>
                @endif

                <!-- সাপোর্ট সময় ও বিবরণ -->
                <div class="p-3.5 rounded-2xl bg-slate-50 border border-slate-100 space-y-1.5">
                    <div class="flex items-center gap-2 text-slate-700 font-bold text-[11px]">
                        <i class="fa-solid fa-clock text-emerald-600"></i>
                        <span>{{ __('Working Hours') }}: {{ $systemHelpline['hours'] ?? 'সকাল ৯:০০ - রাত ১০:০০ (প্রতিদিন)' }}</span>
                    </div>
                    @if(!empty($systemHelpline['note']))
                        <p class="text-[11px] text-slate-500 leading-relaxed">{{ $systemHelpline['note'] }}</p>
                    @endif
                </div>

                <div class="pt-2">
                    <button type="button" @click="helplineModalOpen = false" class="w-full py-2.5 bg-slate-900 hover:bg-slate-800 text-white rounded-xl font-bold transition-all text-xs">
                        {{ __('Close') }}
                    </button>
                </div>
            </div>
        </div>
    </div>
    @endif

    <!-- নোটিশ বিস্তারিত পড়ার মডাল (Notice Detail Modal) -->
    <div x-show="noticeDetailModalOpen" x-cloak
         class="fixed inset-0 z-50 overflow-y-auto bg-slate-900/60 backdrop-blur-xs flex items-center justify-center p-4"
         x-transition:enter="transition ease-out duration-200"
         x-transition:enter-start="opacity-0"
         x-transition:enter-end="opacity-100"
         x-transition:leave="transition ease-in duration-150"
         x-transition:leave-start="opacity-100"
         x-transition:leave-end="opacity-0">
        
        <div class="bg-white rounded-3xl border border-slate-200 shadow-2xl w-full max-w-lg overflow-hidden my-8"
             @click.away="noticeDetailModalOpen = false"
             x-transition:enter="transition ease-out duration-200"
             x-transition:enter-start="opacity-0 scale-95"
             x-transition:enter-end="opacity-100 scale-100">
            
            <div class="p-5 border-b border-slate-100 flex items-center justify-between"
                 :class="selectedNotice && selectedNotice.type === 'emergency' ? 'bg-rose-50' : 'bg-slate-50/70'">
                <div class="flex items-center gap-2.5">
                    <div class="w-8 h-8 rounded-xl flex items-center justify-center"
                         :class="selectedNotice && selectedNotice.type === 'emergency' ? 'bg-rose-100 text-rose-600' : 'bg-emerald-100 text-emerald-600'">
                        <i :class="selectedNotice && selectedNotice.type === 'emergency' ? 'fa-solid fa-triangle-exclamation' : 'fa-solid fa-bullhorn'"></i>
                    </div>
                    <div>
                        <span class="text-[10px] font-bold uppercase tracking-wider block"
                              :class="selectedNotice && selectedNotice.type === 'emergency' ? 'text-rose-600' : 'text-emerald-600'"
                              x-text="selectedNotice && selectedNotice.type === 'emergency' ? '{{ __('Emergency Alert') }}' : '{{ __('Official Notice') }}'">
                        </span>
                        <h4 class="font-bold text-slate-800 text-sm" x-text="selectedNotice ? selectedNotice.title : ''"></h4>
                    </div>
                </div>
                <button @click="noticeDetailModalOpen = false" type="button" class="text-slate-400 hover:text-slate-600 p-1 rounded-lg">
                    <i class="fa-solid fa-xmark text-lg"></i>
                </button>
            </div>

            <div class="p-6 space-y-4 text-xs">
                <div class="p-4 rounded-2xl bg-slate-50 border border-slate-100 text-slate-700 leading-relaxed whitespace-pre-line text-sm"
                     x-text="selectedNotice ? selectedNotice.message : ''">
                </div>

                <div class="flex items-center justify-between text-[11px] text-slate-400 border-t border-slate-100 pt-3">
                    <span x-text="selectedNotice && selectedNotice.created_at ? '{{ __('Published') }}: ' + new Date(selectedNotice.created_at).toLocaleDateString('bn-BD', { day: 'numeric', month: 'short', year: 'numeric' }) : ''"></span>
                    <div class="flex items-center gap-2">
                        @if(auth()->check() && auth()->user()->isOwner())
                            <a href="{{ route('subscription.index') }}" class="px-3.5 py-2 bg-emerald-600 hover:bg-emerald-700 text-white font-bold rounded-xl text-xs transition-colors flex items-center gap-1.5 shadow-xs">
                                <i class="fa-solid fa-crown text-amber-300 text-[10px]"></i>
                                <span>{{ __('Upgrade / Renew Package') ?? 'প্যাকেজ রিনিউ করুন' }}</span>
                            </a>
                        @endif
                        <button type="button" @click="noticeDetailModalOpen = false" class="px-4 py-2 bg-slate-900 hover:bg-slate-800 text-white font-bold rounded-xl text-xs transition-colors">
                            {{ __('Close') }}
                        </button>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <!-- স্ক্রিপ্টস ও গ্লোবাল ইভেন্ট লিসেনার -->
    <script>
        // ১. অ্যাডভান্সড সেকশন-ওয়াইজ থিম ম্যানেজার
        function themeManager() {
            return {
                sidebarOpen: false,
                themeModalOpen: false,
                helplineModalOpen: false,
                noticeDetailModalOpen: false,
                selectedNotice: null,
                activeTab: 'sections',
                
                config: {
                    sidebarBg: '#0f172a',
                    sidebarHeaderBg: '#020617',
                    sidebarText: '#e2e8f0',
                    headerBg: '#ffffff',
                    headerText: '#0f172a',
                    bodyBg: '#f8fafc',
                    bodyText: '#1e293b',
                    primaryColor50: '#ecfdf5',
                    primaryColor100: '#d1fae5',
                    primaryColor500: '#10b981',
                    primaryColor600: '#059669',
                    primaryColor700: '#047857',
                    primaryColor800: '#065f46',
                    themeGradient: 'linear-gradient(135deg, #059669, #047857)'
                },

                init() {
                    const saved = localStorage.getItem('dokan_custom_theme');
                    if (saved) {
                        try {
                            this.config = Object.assign({}, this.config, JSON.parse(saved));
                            this.applyStyles();
                        } catch(e) {}
                    }
                },

                setSidebarColor(bg, headerBg, text) {
                    this.config.sidebarBg = bg;
                    this.config.sidebarHeaderBg = headerBg;
                    this.config.sidebarText = text;
                    this.saveAndApply();
                },

                setHeaderColor(bg, text) {
                    this.config.headerBg = bg;
                    this.config.headerText = text;
                    this.saveAndApply();
                },

                setBodyColor(bg, text) {
                    this.config.bodyBg = bg;
                    this.config.bodyText = text;
                    this.saveAndApply();
                },

                setAccent(colorName) {
                    const accents = {
                        emerald: {
                            50: '#ecfdf5', 100: '#d1fae5', 500: '#10b981', 600: '#059669', 700: '#047857', 800: '#065f46',
                            grad: 'linear-gradient(135deg, #059669, #047857)'
                        },
                        blue: {
                            50: '#eff6ff', 100: '#dbeafe', 500: '#3b82f6', 600: '#2563eb', 700: '#1d4ed8', 800: '#1e40af',
                            grad: 'linear-gradient(135deg, #2563eb, #1d4ed8)'
                        },
                        purple: {
                            50: '#faf5ff', 100: '#f3e8ff', 500: '#a855f7', 600: '#9333ea', 700: '#7e22ce', 800: '#6b21a8',
                            grad: 'linear-gradient(135deg, #9333ea, #6b21a8)'
                        },
                        amber: {
                            50: '#fffbeb', 100: '#fef3c7', 500: '#f59e0b', 600: '#d97706', 700: '#b45309', 800: '#92400e',
                            grad: 'linear-gradient(135deg, #d97706, #b45309)'
                        },
                        rose: {
                            50: '#fff1f2', 100: '#ffe4e6', 500: '#f43f5e', 600: '#e11d48', 700: '#be123c', 800: '#9f1239',
                            grad: 'linear-gradient(135deg, #e11d48, #9f1239)'
                        },
                        rainbow: {
                            50: '#fdf2f8', 100: '#fce7f3', 500: '#ec4899', 600: '#db2777', 700: '#be185d', 800: '#9d174d',
                            grad: 'linear-gradient(90deg, #ef4444, #f59e0b, #10b981, #06b6d4, #6366f1, #d946ef)'
                        }
                    };

                    const acc = accents[colorName] || accents.emerald;
                    this.config.primaryColor50 = acc[50];
                    this.config.primaryColor100 = acc[100];
                    this.config.primaryColor500 = acc[500];
                    this.config.primaryColor600 = acc[600];
                    this.config.primaryColor700 = acc[700];
                    this.config.primaryColor800 = acc[800];
                    this.config.themeGradient = acc.grad;
                    this.saveAndApply();
                },

                applyPreset(name) {
                    if (name === 'emerald') {
                        this.setSidebarColor('#0f172a', '#020617', '#e2e8f0');
                        this.setHeaderColor('#ffffff', '#0f172a');
                        this.setBodyColor('#f8fafc', '#1e293b');
                        this.setAccent('emerald');
                    } else if (name === 'blue') {
                        this.setSidebarColor('#0a192f', '#020c1b', '#ccd6f6');
                        this.setHeaderColor('#ffffff', '#0f172a');
                        this.setBodyColor('#f8fafc', '#1e293b');
                        this.setAccent('blue');
                    } else if (name === 'purple') {
                        this.setSidebarColor('#2e1065', '#1e054a', '#ede9fe');
                        this.setHeaderColor('#ffffff', '#0f172a');
                        this.setBodyColor('#f8fafc', '#1e293b');
                        this.setAccent('purple');
                    } else if (name === 'amber') {
                        this.setSidebarColor('#18181b', '#09090b', '#f4f4f5');
                        this.setHeaderColor('#ffffff', '#0f172a');
                        this.setBodyColor('#fcfbf7', '#292524');
                        this.setAccent('amber');
                    } else if (name === 'rose') {
                        this.setSidebarColor('#1f121d', '#11070f', '#fce7f3');
                        this.setHeaderColor('#ffffff', '#0f172a');
                        this.setBodyColor('#fff1f2', '#1e293b');
                        this.setAccent('rose');
                    } else if (name === 'dark') {
                        this.setSidebarColor('#090d16', '#020617', '#e2e8f0');
                        this.setHeaderColor('#0f172a', '#f8fafc');
                        this.setBodyColor('#0b0f19', '#f1f5f9');
                        this.setAccent('emerald');
                    } else if (name === 'rainbow') {
                        this.setSidebarColor('#0f172a', '#020617', '#e2e8f0');
                        this.setHeaderColor('#ffffff', '#0f172a');
                        this.setBodyColor('#f8fafc', '#1e293b');
                        this.setAccent('rainbow');
                    }
                    if (window.showToast) {
                        window.showToast('থিম সফলভাবে প্রয়োগ করা হয়েছে!', 'success');
                    }
                },

                resetToDefault() {
                    localStorage.removeItem('dokan_custom_theme');
                    this.applyPreset('emerald');
                    if (window.showToast) {
                        window.showToast('ডিফল্ট সেটিংসে সফলভাবে রিসেট হয়েছে!', 'info');
                    }
                },

                saveAndApply() {
                    localStorage.setItem('dokan_custom_theme', JSON.stringify(this.config));
                    this.applyStyles();
                },

                applyStyles() {
                    const root = document.documentElement;
                    root.style.setProperty('--sidebar-bg', this.config.sidebarBg);
                    root.style.setProperty('--sidebar-header-bg', this.config.sidebarHeaderBg);
                    root.style.setProperty('--sidebar-text', this.config.sidebarText);
                    root.style.setProperty('--header-bg', this.config.headerBg);
                    root.style.setProperty('--header-text', this.config.headerText);
                    root.style.setProperty('--body-bg', this.config.bodyBg);
                    root.style.setProperty('--body-text', this.config.bodyText);
                    root.style.setProperty('--color-primary-50', this.config.primaryColor50);
                    root.style.setProperty('--color-primary-100', this.config.primaryColor100);
                    root.style.setProperty('--color-primary-500', this.config.primaryColor500);
                    root.style.setProperty('--color-primary-600', this.config.primaryColor600);
                    root.style.setProperty('--color-primary-700', this.config.primaryColor700);
                    root.style.setProperty('--color-primary-800', this.config.primaryColor800);
                    root.style.setProperty('--theme-gradient', this.config.themeGradient);
                }
            }
        }

        // ২. গ্লোবাল নোটিফিকেশন টোস্ট সিস্টেম
        function toastManager() {
            return {
                toasts: [],
                init() {
                    window.showToast = (message, type = 'success', title = null) => {
                        const id = Date.now();
                        const titles = {
                            success: 'সফল হয়েছে!',
                            error: 'সমস্যা দেখা দিয়েছে!',
                            warning: 'সতর্কতা!',
                            info: 'তথ্য'
                        };
                        this.toasts.push({
                            id,
                            message,
                            type,
                            title: title || titles[type],
                            visible: true
                        });
                        setTimeout(() => this.dismiss(id), 4000);
                    };

                    // লারাভেল সেশন মেসেজ হ্যান্ডলিং
                    @if(session('success'))
                        window.showToast("{{ session('success') }}", 'success');
                    @endif
                    @if(session('error'))
                        window.showToast("{{ session('error') }}", 'error');
                    @endif
                    @if(session('info'))
                        window.showToast("{{ session('info') }}", 'info');
                    @endif
                },
                dismiss(id) {
                    const idx = this.toasts.findIndex(t => t.id === id);
                    if (idx > -1) this.toasts[idx].visible = false;
                }
            }
        }

        // ৩. গ্লোবাল ডিলেট কনফার্মেশন পপআপ — Pure Vanilla JS (Alpine-independent)
        (function() {
            var _callback = null;

            function getElements() {
                return {
                    modal:     document.getElementById('global-confirm-modal'),
                    box:       document.getElementById('global-confirm-box'),
                    titleEl:   document.getElementById('confirm-title'),
                    msgEl:     document.getElementById('confirm-message'),
                    okBtn:     document.getElementById('confirm-ok-btn'),
                    cancelBtn: document.getElementById('confirm-cancel-btn'),
                    okTextEl:  document.getElementById('confirm-ok-text'),
                    cancelTextEl: document.getElementById('confirm-cancel-text')
                };
            }

            function openModal(opts) {
                opts = opts || {};
                var els = getElements();
                if (!els.modal || !els.box) return;

                if (els.titleEl) els.titleEl.textContent = opts.title || 'আপনি কি নিশ্চিত?';
                if (els.msgEl)   els.msgEl.textContent   = opts.message || 'এই কাজটি সম্পন্ন করার পর ডাটা পুনরায় ফিরিয়ে আনা সম্ভব নাও হতে পারে।';
                if (els.okTextEl) els.okTextEl.textContent = opts.confirmText || opts.btnText || 'হ্যাঁ, নিশ্চিত করুন';
                if (els.cancelTextEl) els.cancelTextEl.textContent = opts.cancelText || 'বাতিল';

                _callback = opts.onConfirm || null;
                els.modal.style.display = 'flex';

                requestAnimationFrame(function(){
                    requestAnimationFrame(function(){
                        els.box.style.transform = 'scale(1)';
                        els.box.style.opacity   = '1';
                    });
                });
            }

            function closeModal() {
                var els = getElements();
                if (!els.modal || !els.box) return;
                els.box.style.transform = 'scale(0.92)';
                els.box.style.opacity   = '0';
                setTimeout(function(){
                    els.modal.style.display = 'none';
                }, 220);
            }

            // গ্লোবাল ফাংশন
            window.confirmAction = openModal;
            window.closeConfirmModal = closeModal;

            document.addEventListener('DOMContentLoaded', function () {
                var els = getElements();
                if (els.okBtn) {
                    els.okBtn.addEventListener('click', function () {
                        closeModal();
                        if (_callback) {
                            var cb = _callback;
                            _callback = null;
                            setTimeout(cb, 230);
                        }
                    });
                }

                if (els.cancelBtn) {
                    els.cancelBtn.addEventListener('click', closeModal);
                }

                if (els.modal) {
                    els.modal.addEventListener('click', function (e) {
                        if (e.target === els.modal) closeModal();
                    });
                }

                document.addEventListener('keydown', function (e) {
                    var m = document.getElementById('global-confirm-modal');
                    if (e.key === 'Escape' && m && m.style.display !== 'none') {
                        closeModal();
                    }
                });
            });

            // Event Delegation — সকল .confirm-delete বাটনের জন্য
            document.addEventListener('click', function (e) {
                var btn = e.target.closest('.confirm-delete');
                if (!btn) return;
                e.preventDefault();
                e.stopPropagation();

                var formId = btn.getAttribute('data-form');
                var form = formId ? document.getElementById(formId) : btn.closest('form');

                openModal({
                    title:       btn.getAttribute('data-title') || 'মুছে ফেলতে চান?',
                    message:     btn.getAttribute('data-message') || 'এই তথ্যটি স্থায়ীভাবে মুছে যাবে।',
                    confirmText: btn.getAttribute('data-confirm-text') || 'হ্যাঁ, নিশ্চিত করুন',
                    onConfirm: function () {
                        if (form) {
                            if (typeof form.requestSubmit === 'function') {
                                form.requestSubmit();
                            } else {
                                form.submit();
                            }
                        } else if (btn.tagName === 'A' && btn.href && !btn.href.startsWith('javascript:')) {
                            window.location.href = btn.href;
                        }
                    }
                });
            }, true);
        })();

        // ৪. প্রিলোডার অ্যানিমেশন (Top Progress Bar)
        document.addEventListener('DOMContentLoaded', () => {
            const bar = document.getElementById('top-preloader');
            if (bar) {
                bar.style.width = '100%';
                setTimeout(() => {
                    bar.style.opacity = '0';
                    setTimeout(() => {
                        bar.style.width = '0%';
                        bar.style.opacity = '1';
                    }, 300);
                }, 300);
            }
        });

        window.addEventListener('beforeunload', () => {
            const bar = document.getElementById('top-preloader');
            if (bar) {
                bar.style.width = '70%';
            }
        });

        // ৫. জরুরি নোটিশ টাইপরাইটার অ্যানিমেশন হ্যান্ডলার (রিপিটেড টাইপিং ও রিভার্স অ্যানিমেশন)
        function emergencyNoticeTypewriter(notices) {
            return {
                notices: notices || [],
                currentIndex: 0,
                displayText: '',
                charIndex: 0,
                isDeleting: false,
                dismissed: false,
                typingSpeed: 40,
                deletingSpeed: 20,
                pauseTime: 3200,
                timer: null,

                get currentNotice() {
                    return (this.notices && this.notices.length > 0) ? this.notices[this.currentIndex] : null;
                },

                init() {
                    if (!this.notices || this.notices.length === 0) return;
                    this.$nextTick(() => {
                        this.typeNextChar();
                    });
                },

                typeNextChar() {
                    if (this.dismissed || !this.notices || this.notices.length === 0) return;
                    const fullText = this.notices[this.currentIndex].full_text || '';
                    const chars = Array.from(fullText);

                    if (!this.isDeleting) {
                        // টাইপিং মোড (অক্ষরগুলো একে একে টাইপ হবে)
                        this.charIndex++;
                        this.displayText = chars.slice(0, this.charIndex).join('');

                        if (this.charIndex >= chars.length) {
                            // লেখা সম্পন্ন হলে নির্দিষ্ট সময় বিরতি দিয়ে রিভার্স (মুছে যাওয়া) শুরু হবে
                            this.timer = setTimeout(() => {
                                this.isDeleting = true;
                                this.typeNextChar();
                            }, this.pauseTime);
                            return;
                        }
                        this.timer = setTimeout(() => this.typeNextChar(), this.typingSpeed);
                    } else {
                        // রিভার্স / ডিলিট মোড (অক্ষরগুলো উল্টো দিকে কেটে কেটে যাবে)
                        this.charIndex--;
                        this.displayText = chars.slice(0, Math.max(0, this.charIndex)).join('');

                        if (this.charIndex <= 0) {
                            // সম্পূর্ণ কেটে যাওয়ার পর পরবর্তী নোটিশ বা একই নোটিশ রিপিট হবে
                            this.charIndex = 0;
                            this.displayText = '';
                            this.isDeleting = false;
                            this.currentIndex = (this.currentIndex + 1) % this.notices.length;
                            this.timer = setTimeout(() => this.typeNextChar(), 400);
                            return;
                        }
                        this.timer = setTimeout(() => this.typeNextChar(), this.deletingSpeed);
                    }
                }
            };
        }
    </script>

    {{-- Interactive User Manual Flipbook Modal --}}
    @include('partials.manual-flipbook')

    @stack('scripts')
</body>
</html>