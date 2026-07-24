<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <title>{{ $title ?? config('app.name') }}</title>
    @vite(['resources/css/app.css', 'resources/js/app.js'])
</head>
<body class="min-h-screen bg-slate-100 text-slate-800">
    @php
        $initials = collect(explode(' ', auth()->user()->name))->take(2)->map(fn ($part) => mb_strtoupper(mb_substr($part, 0, 1)))->join('');
        $businessType = request()->route('recordType');
    @endphp
    <div class="min-h-screen lg:grid lg:grid-cols-[17.5rem_minmax(0,1fr)]">
        <aside id="sidebar" class="fixed inset-y-0 left-0 z-40 hidden w-[17.5rem] overflow-y-auto bg-[#26394d] text-slate-200 lg:static lg:block lg:w-auto">
            <div class="flex min-h-full flex-col px-4 py-6">
                <a href="{{ route('dashboard') }}" class="mb-6 flex items-center gap-3 px-2 text-white">
                    <span class="grid h-11 w-11 place-items-center rounded-2xl bg-sky-400 text-sm font-black text-[#26394d] shadow-lg shadow-sky-950/20">II</span>
                    <span><strong class="block text-sm tracking-wide">Inventory Intelligence</strong><small class="text-xs text-slate-400">Business Platform</small></span>
                </a>

                <div class="mb-6 rounded-2xl bg-white/5 p-3">
                    <div class="flex items-center gap-3">
                        <span class="grid h-11 w-11 shrink-0 place-items-center rounded-full border-2 border-white/20 bg-slate-600 text-sm font-bold text-white">{{ $initials }}</span>
                        <div class="min-w-0">
                            <p class="truncate text-sm font-bold text-white">{{ auth()->user()->name }}</p>
                            <p class="truncate text-xs text-slate-400">{{ auth()->user()->role->label() }}</p>
                        </div>
                    </div>
                </div>

                <nav class="flex-1 space-y-5 text-sm">
                    @can('dashboard.view')
                        <div><a href="{{ route('dashboard') }}" class="flex items-center gap-3 rounded-xl px-3 py-2.5 font-semibold {{ request()->routeIs('dashboard') ? 'bg-sky-500 text-white shadow-md shadow-sky-950/20' : 'hover:bg-white/8' }}"><span class="text-base">◫</span> Dashboard</a></div>
                    @endcan

                    @canany(['inventory.view','inventory.transfer','inventory.adjustment','inventory.opname','products.manage'])
                        <section>
                            <p class="mb-2 px-3 text-[10px] font-black uppercase tracking-[0.2em] text-slate-500">Inventory</p>
                            <div class="space-y-1">
                                @can('inventory.view')<a href="{{ route('inventory-transactions.index') }}" class="block rounded-xl px-3 py-2 {{ request()->routeIs('inventory-transactions.*') ? 'bg-sky-500 font-semibold text-white' : 'hover:bg-white/8' }}">Stock In / Out</a>@endcan
                                @can('inventory.transfer')<a href="{{ route('inventory-transfers.index') }}" class="block rounded-xl px-3 py-2 {{ request()->routeIs('inventory-transfers.*') ? 'bg-sky-500 font-semibold text-white' : 'hover:bg-white/8' }}">Stock Transfer</a>@endcan
                                @can('inventory.adjustment')<a href="{{ route('inventory-transactions.create', ['type' => 'stock_adjustment']) }}" class="block rounded-xl px-3 py-2 hover:bg-white/8">Stock Adjustment</a>@endcan
                                @can('inventory.opname')<a href="{{ route('stock-opnames.index') }}" class="block rounded-xl px-3 py-2 {{ request()->routeIs('stock-opnames.*') ? 'bg-sky-500 font-semibold text-white' : 'hover:bg-white/8' }}">Stock Opname</a>@endcan
                                @can('products.manage')<a href="{{ route('products.index') }}" class="block rounded-xl px-3 py-2 {{ request()->routeIs('products.*') ? 'bg-sky-500 font-semibold text-white' : 'hover:bg-white/8' }}">Products</a>@endcan
                                @can('inventory.transfer')<a href="{{ route('warehouses.index') }}" class="block rounded-xl px-3 py-2 {{ request()->routeIs('warehouses.*') ? 'bg-sky-500 font-semibold text-white' : 'hover:bg-white/8' }}">Warehouses</a>@endcan
                            </div>
                        </section>
                    @endcanany

                    @canany(['purchasing.request','purchasing.order','purchasing.receipt','purchasing.supplier'])
                        <section>
                            <p class="mb-2 px-3 text-[10px] font-black uppercase tracking-[0.2em] text-slate-500">Purchasing</p>
                            <div class="space-y-1">
                                @can('purchasing.request')<a href="{{ route('purchase-requests.index') }}" class="block rounded-xl px-3 py-2 {{ request()->routeIs('purchase-requests.*') ? 'bg-sky-500 font-semibold text-white' : 'hover:bg-white/8' }}">Purchase Request</a>@endcan
                                @can('purchasing.order')<a href="{{ route('purchase-orders.index') }}" class="block rounded-xl px-3 py-2 {{ request()->routeIs('purchase-orders.*') ? 'bg-sky-500 font-semibold text-white' : 'hover:bg-white/8' }}">Purchase Order</a>@endcan
                                @can('purchasing.receipt')<a href="{{ route('goods-receipts.index') }}" class="block rounded-xl px-3 py-2 {{ request()->routeIs('goods-receipts.*') ? 'bg-sky-500 font-semibold text-white' : 'hover:bg-white/8' }}">Goods Receipt</a>@endcan
                                @can('purchasing.supplier')<a href="{{ route('suppliers.index') }}" class="block rounded-xl px-3 py-2 {{ request()->routeIs('suppliers.*') ? 'bg-sky-500 font-semibold text-white' : 'hover:bg-white/8' }}">Suppliers</a>@endcan
                            </div>
                        </section>
                    @endcanany

                    @canany(['crm.customer','crm.lead','crm.follow-up'])
                        <section>
                            <p class="mb-2 px-3 text-[10px] font-black uppercase tracking-[0.2em] text-slate-500">CRM</p>
                            @can('crm.customer')<a href="{{ route('business-records.index', 'customer') }}" class="block rounded-xl px-3 py-2 {{ $businessType === 'customer' ? 'bg-sky-500 font-semibold text-white' : 'hover:bg-white/8' }}">Customers</a>@endcan
                            @can('crm.lead')<a href="{{ route('business-records.index', 'lead') }}" class="block rounded-xl px-3 py-2 {{ $businessType === 'lead' ? 'bg-sky-500 font-semibold text-white' : 'hover:bg-white/8' }}">Leads</a>@endcan
                            @can('crm.follow-up')<a href="{{ route('business-records.index', 'follow-up') }}" class="block rounded-xl px-3 py-2 {{ $businessType === 'follow-up' ? 'bg-sky-500 font-semibold text-white' : 'hover:bg-white/8' }}">Follow Ups</a>@endcan
                        </section>
                    @endcanany

                    @canany(['accounting.journal','accounting.cash-flow','accounting.general-ledger','accounting.trial-balance'])
                        <section>
                            <p class="mb-2 px-3 text-[10px] font-black uppercase tracking-[0.2em] text-slate-500">Accounting</p>
                            @can('accounting.journal')<a href="{{ route('journals.index') }}" class="block rounded-xl px-3 py-2 {{ request()->routeIs('journals.*') ? 'bg-sky-500 font-semibold text-white' : 'hover:bg-white/8' }}">Journal</a>@endcan
                            @can('accounting.cash-flow')<a href="{{ route('accounting.cash-flow') }}" class="block rounded-xl px-3 py-2 {{ request()->routeIs('accounting.cash-flow') ? 'bg-sky-500 font-semibold text-white' : 'hover:bg-white/8' }}">Cash Flow</a>@endcan
                            @can('accounting.general-ledger')<a href="{{ route('accounting.general-ledger') }}" class="block rounded-xl px-3 py-2 {{ request()->routeIs('accounting.general-ledger') ? 'bg-sky-500 font-semibold text-white' : 'hover:bg-white/8' }}">General Ledger</a>@endcan
                            @can('accounting.trial-balance')<a href="{{ route('accounting.trial-balance') }}" class="block rounded-xl px-3 py-2 {{ request()->routeIs('accounting.trial-balance') ? 'bg-sky-500 font-semibold text-white' : 'hover:bg-white/8' }}">Trial Balance</a>@endcan
                        </section>
                    @endcanany

                    @canany(['hr.employee','hr.attendance','hr.payroll','hr.leave'])
                        <section>
                            <p class="mb-2 px-3 text-[10px] font-black uppercase tracking-[0.2em] text-slate-500">Human Resources</p>
                            @foreach (['employee' => 'Employees', 'attendance' => 'Attendance', 'payroll' => 'Payroll', 'leave' => 'Leave'] as $type => $label)
                                @can('hr.'.$type)<a href="{{ route('business-records.index', $type) }}" class="block rounded-xl px-3 py-2 {{ $businessType === $type ? 'bg-sky-500 font-semibold text-white' : 'hover:bg-white/8' }}">{{ $label }}</a>@endcan
                            @endforeach
                        </section>
                    @endcanany

                    @canany(['users.manage','permissions.manage'])
                        <section>
                            <p class="mb-2 px-3 text-[10px] font-black uppercase tracking-[0.2em] text-slate-500">User Management</p>
                            @can('users.manage')<a href="{{ route('users.index') }}" class="block rounded-xl px-3 py-2 {{ request()->routeIs('users.*') ? 'bg-sky-500 font-semibold text-white' : 'hover:bg-white/8' }}">Users & Roles</a>@endcan
                            @can('permissions.manage')<a href="{{ route('permissions.index') }}" class="block rounded-xl px-3 py-2 {{ request()->routeIs('permissions.*') ? 'bg-sky-500 font-semibold text-white' : 'hover:bg-white/8' }}">Permissions</a>@endcan
                        </section>
                    @endcanany
                </nav>

                <form action="{{ route('logout') }}" method="POST" class="mt-6 border-t border-white/10 pt-4">@csrf
                    <button class="w-full rounded-xl px-3 py-2 text-left text-sm font-semibold text-slate-300 hover:bg-white/8 hover:text-white">Sign out</button>
                </form>
            </div>
        </aside>

        <div class="min-w-0">
            <header class="sticky top-0 z-30 flex h-20 items-center gap-4 border-b border-slate-200/70 bg-white/95 px-5 backdrop-blur sm:px-8">
                <button id="menu-toggle" class="grid h-10 w-10 place-items-center rounded-xl border border-slate-200 lg:hidden" aria-label="Toggle navigation">☰</button>
                <div>
                    <p class="text-xs font-semibold uppercase tracking-wider text-slate-400">Workspace</p>
                    <p class="font-bold text-slate-800">{{ $title ?? 'Operations' }}</p>
                </div>
                <div class="ml-auto hidden max-w-sm flex-1 sm:block">
                    <label class="relative block"><span class="pointer-events-none absolute left-3 top-2.5 text-slate-400">⌕</span><input type="search" placeholder="Search this page…" class="w-full bg-slate-50 pl-9"></label>
                </div>
                <span class="relative grid h-10 w-10 place-items-center rounded-xl bg-slate-100 text-lg">●<i class="absolute right-2 top-2 h-2 w-2 rounded-full bg-orange-400"></i></span>
            </header>

            <main class="p-5 sm:p-8">
                @if (session('success'))
                    <div class="mb-6 rounded-xl border border-emerald-200 bg-emerald-50 px-4 py-3 text-sm font-medium text-emerald-800">{{ session('success') }}</div>
                @endif
                @if ($errors->any())
                    <div class="mb-6 rounded-xl border border-rose-200 bg-rose-50 px-4 py-3 text-sm text-rose-800">
                        <p class="font-bold">Please fix the following:</p>
                        <ul class="mt-1 list-inside list-disc">@foreach ($errors->all() as $error)<li>{{ $error }}</li>@endforeach</ul>
                    </div>
                @endif
                @yield('content')
            </main>
            <footer class="border-t border-slate-200 px-5 py-5 text-center text-xs text-slate-500 sm:px-8">
                <p>Copyright © 2026 As'ad Alisabeni. Community edition licensed under AGPL-3.0-only; provided without warranty.</p>
                <p class="mt-1">
                    <a class="font-semibold text-sky-600 hover:text-sky-700" href="https://github.com/Asadalisabeni/inventory-intelligence-platform" target="_blank" rel="noopener noreferrer">Corresponding source</a>
                    <span aria-hidden="true"> · </span>
                    <a class="font-semibold text-sky-600 hover:text-sky-700" href="https://github.com/Asadalisabeni/inventory-intelligence-platform/blob/main/LICENSE" target="_blank" rel="noopener noreferrer">License</a>
                </p>
            </footer>
        </div>
    </div>
    <script>
        document.getElementById('menu-toggle')?.addEventListener('click', () => document.getElementById('sidebar')?.classList.toggle('hidden'));
    </script>
    @stack('scripts')
</body>
</html>
