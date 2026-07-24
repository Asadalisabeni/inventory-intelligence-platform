@extends('layouts.app', ['title' => 'Role Permissions'])

@section('content')
    <div class="page-heading">
        <div>
            <p class="eyebrow">User Management</p>
            <h1>Role Permissions</h1>
            <p>Configure application access without changing source code.</p>
        </div>
    </div>

    <div class="grid gap-6 xl:grid-cols-[18rem_1fr]">
        <aside class="panel p-4">
            <p class="mb-3 text-xs font-bold uppercase tracking-wider text-slate-400">Select role</p>
            <nav class="space-y-1">
                @foreach ($roles as $role)
                    <a href="{{ route('permissions.index', ['role' => $role->value]) }}"
                       class="block rounded-xl px-4 py-3 text-sm font-semibold {{ $selectedRole === $role ? 'bg-sky-500 text-white' : 'text-slate-600 hover:bg-slate-50' }}">
                        {{ $role->label() }}
                    </a>
                @endforeach
            </nav>
        </aside>

        <form method="POST" action="{{ route('permissions.update') }}" class="space-y-5">
            @csrf
            @method('PUT')
            <input type="hidden" name="role" value="{{ $selectedRole->value }}">

            @foreach ($permissions as $module => $modulePermissions)
                <section class="panel p-5">
                    <div class="mb-4 flex items-center justify-between">
                        <div>
                            <h2 class="font-bold text-slate-900">{{ $module }}</h2>
                            <p class="text-sm text-slate-500">{{ $modulePermissions->count() }} configurable permissions</p>
                        </div>
                    </div>
                    <div class="grid gap-3 md:grid-cols-2">
                        @foreach ($modulePermissions as $permission)
                            <label class="flex cursor-pointer items-start gap-3 rounded-xl border border-slate-200 p-4 hover:border-sky-300 hover:bg-sky-50/40">
                                <input type="checkbox" name="permissions[]" value="{{ $permission->id }}"
                                    @checked(in_array($permission->id, $allowedIds, true))
                                    class="mt-0.5 rounded border-slate-300 text-sky-500 focus:ring-sky-500">
                                <span>
                                    <span class="block text-sm font-semibold text-slate-800">{{ $permission->name }}</span>
                                    <span class="text-xs text-slate-500">{{ $permission->slug }}</span>
                                </span>
                            </label>
                        @endforeach
                    </div>
                </section>
            @endforeach

            <div class="sticky bottom-4 flex justify-end">
                <button class="btn-primary shadow-lg">Save {{ $selectedRole->label() }} permissions</button>
            </div>
        </form>
    </div>
@endsection
