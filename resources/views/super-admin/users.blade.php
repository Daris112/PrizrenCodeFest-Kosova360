<x-layouts.dashboard title="User Directory & Governance" current="super-admin.users">
    <!-- Header Banner -->
    <section class="pc-dash-banner">
        <div>
            <p class="pc-eyebrow text-[var(--pc-brand-accent)]">CENTRAL DIRECTORY</p>
            <h1>User Accounts</h1>
            <p>Search, inspect, and govern platform user accounts across Kosovo. Individual report contents and private narratives remain completely restricted.</p>
        </div>
        <div class="pc-dash-banner-actions">
            <a class="pc-btn pc-btn--primary" href="{{ route('super-admin.administrators') }}">
                <x-icon name="plus" class="h-4 w-4" />
                <span>Municipal Admins</span>
            </a>
            <a class="pc-btn pc-btn--outline" href="{{ route('super-admin.dashboard') }}">
                <x-icon name="chart" class="h-4 w-4" />
                <span>Command Center</span>
            </a>
        </div>
    </section>

    @if (session('success'))
        <x-alert type="success">{{ session('success') }}</x-alert>
    @endif

    <!-- Filter Card -->
    <section class="pc-card pc-card--padding-md">
        <form method="GET" action="{{ route('super-admin.users') }}" class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-5 gap-4 items-end" aria-label="Filter users">
            <div class="pc-field">
                <label class="pc-label text-xs">Search name, email, or username</label>
                <div class="relative">
                    <input class="pc-input !min-h-[2.75rem] !pl-9" type="search" name="q" value="{{ $filters['q'] ?? '' }}" placeholder="Search query...">
                    <span class="absolute left-3 top-3 text-slate-400 pointer-events-none">
                        <x-icon name="search" class="h-4 w-4" />
                    </span>
                </div>
            </div>

            <div class="pc-field">
                <label class="pc-label text-xs">Municipality</label>
                <select class="pc-input pc-select !min-h-[2.75rem]" name="municipality">
                    <option value="">All Municipalities</option>
                    @foreach ($municipalities as $municipality)
                        <option value="{{ $municipality->id }}" @selected(($filters['municipality'] ?? '') == $municipality->id)>
                            {{ $municipality->nameFor(app()->getLocale()) }}
                        </option>
                    @endforeach
                </select>
            </div>

            <div class="pc-field">
                <label class="pc-label text-xs">Account Role</label>
                <select class="pc-input pc-select !min-h-[2.75rem]" name="role">
                    <option value="">All Account Roles</option>
                    @foreach (['citizen', 'municipal_admin', 'municipal_staff', 'police_admin', 'police_staff', 'volunteer_organizer', 'super_admin'] as $role)
                        <option value="{{ $role }}" @selected(($filters['role'] ?? '') === $role)>
                            {{ str($role)->replace('_', ' ')->headline() }}
                        </option>
                    @endforeach
                </select>
            </div>

            <div class="pc-field">
                <label class="pc-label text-xs">Account Status</label>
                <select class="pc-input pc-select !min-h-[2.75rem]" name="status">
                    <option value="">All Statuses</option>
                    <option value="active" @selected(($filters['status'] ?? '') === 'active')>Active</option>
                    <option value="inactive" @selected(($filters['status'] ?? '') === 'inactive')>Inactive</option>
                </select>
            </div>

            <div class="flex items-center gap-2">
                <button class="pc-btn pc-btn--primary !min-h-[2.75rem] w-full" type="submit">Filter</button>
                @if (!empty(array_filter($filters ?? [])))
                    <a href="{{ route('super-admin.users') }}" class="pc-btn pc-btn--outline !min-h-[2.75rem] px-3 text-slate-500" title="Reset filters">Reset</a>
                @endif
            </div>
        </form>
    </section>

    <!-- Users Table Card -->
    <section class="pc-card pc-card--padding-lg">
        <div class="flex items-center justify-between pb-4 mb-4 border-b border-slate-100">
            <div>
                <h2 class="text-lg font-bold text-[var(--pc-brand-dark)]">Registered Platform Accounts</h2>
                <p class="text-xs text-slate-500 m-0">Showing verified accounts matching current parameters.</p>
            </div>
            <span class="text-xs font-semibold px-2.5 py-1 rounded-full bg-slate-100 text-slate-600">
                {{ $users->total() }} accounts total
            </span>
        </div>

        <div class="pc-table-wrap">
            <table class="pc-table">
                <thead>
                    <tr>
                        <th scope="col">User</th>
                        <th scope="col">Assigned Municipality</th>
                        <th scope="col">Role</th>
                        <th scope="col">Joined</th>
                        <th scope="col">Last Login</th>
                        <th scope="col">Status</th>
                        <th scope="col" class="text-right">Governance Action</th>
                    </tr>
                </thead>
                <tbody>
                    @forelse ($users as $user)
                        <tr>
                            <th scope="row" class="font-semibold text-slate-900">
                                <div class="flex items-center gap-3">
                                    <div class="w-8 h-8 rounded-full bg-slate-100 border border-slate-200 text-slate-700 flex items-center justify-center font-bold text-xs shrink-0">
                                        {{ strtoupper(substr($user->name, 0, 1)) }}
                                    </div>
                                    <div class="min-w-0">
                                        <span class="block truncate font-bold text-slate-900">{{ $user->name }}</span>
                                        <span class="block text-xs font-normal text-slate-500 truncate">
                                            {{ $user->username ? '@'.$user->username.' · ' : '' }}{{ $user->email }}
                                        </span>
                                    </div>
                                </div>
                            </th>
                            <td class="text-slate-700">
                                @if ($user->municipality)
                                    <span class="inline-flex items-center gap-1.5 text-xs font-medium text-slate-800">
                                        <x-icon name="map-pin" class="h-3.5 w-3.5 text-[var(--pc-brand-primary)]" />
                                        {{ $user->municipality->nameFor(app()->getLocale()) }}
                                    </span>
                                @else
                                    <span class="text-xs text-slate-400">National / None</span>
                                @endif
                            </td>
                            <td>
                                @php
                                    $roleColors = [
                                        'super_admin' => 'bg-purple-50 text-purple-700 border-purple-200',
                                        'municipal_admin' => 'bg-blue-50 text-blue-700 border-blue-200',
                                        'municipal_staff' => 'bg-sky-50 text-sky-700 border-sky-200',
                                        'police_admin' => 'bg-indigo-50 text-indigo-700 border-indigo-200',
                                        'police_staff' => 'bg-cyan-50 text-cyan-700 border-cyan-200',
                                        'citizen' => 'bg-emerald-50 text-emerald-700 border-emerald-200',
                                    ];
                                    $roleColor = $roleColors[$user->role] ?? 'bg-slate-50 text-slate-700 border-slate-200';
                                @endphp
                                <span class="inline-flex items-center px-2 py-0.5 rounded text-xs font-semibold border {{ $roleColor }}">
                                    {{ str($user->role)->replace('_', ' ')->headline() }}
                                </span>
                            </td>
                            <td class="text-xs text-slate-600 whitespace-nowrap">{{ $user->created_at->format('M j, Y') }}</td>
                            <td class="text-xs text-slate-500 whitespace-nowrap">{{ $user->last_login_at?->diffForHumans() ?? 'Never' }}</td>
                            <td>
                                @if ($user->is_active)
                                    <span class="pc-status pc-status--approved">
                                        <span class="pc-status-dot"></span>
                                        Active
                                    </span>
                                @else
                                    <span class="pc-status pc-status--rejected">
                                        <span class="pc-status-dot"></span>
                                        Suspended
                                    </span>
                                @endif
                            </td>
                            <td class="text-right">
                                @if ($user->id !== auth()->id())
                                    <form method="POST" action="{{ route('super-admin.users.status', $user) }}" onsubmit="return confirm('Change this account’s access status?')">
                                        @csrf
                                        @method('PATCH')
                                        <input type="hidden" name="is_active" value="{{ $user->is_active ? 0 : 1 }}">
                                        <button type="submit" class="pc-btn {{ $user->is_active ? 'pc-btn--outline text-rose-600 hover:border-rose-300 hover:bg-rose-50' : 'pc-btn--primary' }} !min-h-[2.15rem] !py-1 !px-3 text-xs">
                                            {{ $user->is_active ? 'Deactivate' : 'Activate' }}
                                        </button>
                                    </form>
                                @else
                                    <span class="text-xs text-slate-400 font-medium italic">Current Account</span>
                                @endif
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="7" class="p-8 text-center text-slate-500 text-sm">
                                <x-icon name="users" class="h-8 w-8 mx-auto mb-2 opacity-40" />
                                <p>No platform accounts matched the selected filters.</p>
                            </td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>

        <div class="mt-6">
            {{ $users->links() }}
        </div>
    </section>
</x-layouts.dashboard>
