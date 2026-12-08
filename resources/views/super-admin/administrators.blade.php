<x-layouts.dashboard title="Administrator Management" current="super-admin.administrators">
    <!-- Header Banner -->
    <section class="pc-dash-banner">
        <div>
            <p class="pc-eyebrow text-[var(--pc-brand-accent)]">DECENTRALIZED GOVERNANCE</p>
            <h1>Administrator Management</h1>
            <p>Create and manage police and community administrators. Each account is bound to one municipality and receives only its assigned system permissions.</p>
        </div>
        <div class="pc-dash-banner-actions">
            <a class="pc-btn pc-btn--primary" href="#create-admin-section">
                <x-icon name="plus" class="h-4 w-4" />
                <span>New Administrator</span>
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
    @if (session('error'))
        <x-alert type="danger">{{ session('error') }}</x-alert>
    @endif
    @if ($errors->any())
        <x-alert type="danger" title="Review the highlighted form errors">{{ $errors->first() }}</x-alert>
    @endif

    <!-- Create Municipal Administrator Card -->
    <section id="create-admin-section" class="pc-card pc-card--padding-lg">
        <div class="flex items-center justify-between pb-4 mb-5 border-b border-slate-100">
            <div>
                <p class="pc-eyebrow">Account Provisioning</p>
                <h2 class="text-xl font-bold text-[var(--pc-brand-dark)]">Create Administrator</h2>
                <p class="text-xs text-slate-500 m-0">Choose the administrator type and municipality for this account.</p>
            </div>

            <span class="inline-flex items-center gap-1.5 px-3 py-1 rounded-full bg-blue-50 text-blue-700 text-xs font-semibold border border-blue-200">
                <x-icon name="shield" class="h-3.5 w-3.5 text-[var(--pc-brand-primary)]" />
                Jurisdiction Bound
            </span>
        </div>

        <form method="POST" action="{{ route('super-admin.administrators.store') }}" class="space-y-5">
            @csrf
            <fieldset class="space-y-2">
                <legend class="pc-label">Administrator type <span class="text-rose-500">*</span></legend>
                <div class="grid grid-cols-1 lg:grid-cols-2 gap-3">
                    <label class="pc-admin-type-card">
                        <input type="radio" name="administrator_type" value="police_admin" @checked(old('administrator_type') === 'police_admin') required>
                        <span class="pc-admin-type-card__icon"><x-icon name="shield" class="h-5 w-5" /></span>
                        <span><strong>Police Administrator</strong><small>Manages authorized police reports and police administration within the assigned municipality.</small></span>
                    </label>
                    <label class="pc-admin-type-card">
                        <input type="radio" name="administrator_type" value="municipal_admin" @checked(old('administrator_type', 'municipal_admin') === 'municipal_admin') required>
                        <span class="pc-admin-type-card__icon pc-admin-type-card__icon--community"><x-icon name="building" class="h-5 w-5" /></span>
                        <span><strong>Community Administrator</strong><small>Manages community reports, projects, announcements, campaigns and volunteer activities within the assigned municipality.</small></span>
                    </label>
                </div>
            </fieldset>
            <div class="grid grid-cols-1 md:grid-cols-2 lg:grid-cols-4 gap-4">
                <div class="pc-field">
                    <label class="pc-label text-xs">Full Name <span class="text-rose-500">*</span></label>
                    <input class="pc-input" type="text" name="name" maxlength="120" value="{{ old('name') }}" placeholder="e.g. Agron Krasniqi" required>
                </div>

                <div class="pc-field">
                    <label class="pc-label text-xs">System Username <span class="text-rose-500">*</span></label>
                    <input class="pc-input" type="text" name="username" maxlength="40" value="{{ old('username') }}" placeholder="e.g. agron.krasniqi" required autocomplete="off">
                </div>

                <div class="pc-field">
                    <label class="pc-label text-xs">Official Email <span class="text-rose-500">*</span></label>
                    <input class="pc-input" type="email" name="email" maxlength="255" value="{{ old('email') }}" placeholder="name@municipality.rks-gov.net" required>
                </div>

                <div class="pc-field">
                    <label class="pc-label text-xs">Assigned Municipality <span class="text-rose-500">*</span></label>
                    <select class="pc-input pc-select" name="municipality_id" required>
                        <option value="">Choose Municipality</option>
                        @foreach ($municipalities as $municipality)
                            <option value="{{ $municipality->id }}" @selected(old('municipality_id') == $municipality->id)>
                                {{ $municipality->nameFor(app()->getLocale()) }}
                            </option>
                        @endforeach
                    </select>
                </div>
            </div>

            <div class="grid grid-cols-1 md:grid-cols-2 gap-4">
                <div class="pc-field">
                    <label class="pc-label text-xs">Temporary Password <span class="text-rose-500">*</span></label>
                    <input class="pc-input" type="password" name="password" minlength="12" placeholder="Minimum 12 characters" autocomplete="new-password" required>
                </div>

                <div class="pc-field">
                    <label class="pc-label text-xs">Confirm Temporary Password <span class="text-rose-500">*</span></label>
                    <input class="pc-input" type="password" name="password_confirmation" minlength="12" placeholder="Repeat password" autocomplete="new-password" required>
                </div>
            </div>

            <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-4 pt-4 border-t border-slate-100">
                <p class="text-xs text-slate-500 max-w-xl m-0">
                    Set a one-time temporary password and transmit it to the administrator through a secure channel. Password resets remain available by email.
                </p>
                <button class="pc-btn pc-btn--primary" type="submit">
                    <x-icon name="plus" class="h-4 w-4" />
                    <span>Create Administrator</span>
                </button>
            </div>
        </form>
    </section>

    <!-- Administrator Directory -->
    <section class="pc-card pc-card--padding-lg">
        <div class="flex items-center justify-between pb-4 mb-4 border-b border-slate-100">
            <div>
                <p class="pc-eyebrow">Active Directory</p>
                <h2 class="text-xl font-bold text-[var(--pc-brand-dark)]">Current Administrators</h2>
                <p class="text-xs text-slate-500 m-0">Review administrator type and status, change municipality or type, and send password reset links.</p>
            </div>
            <span class="text-xs font-semibold px-2.5 py-1 rounded-full bg-slate-100 text-slate-700">
                {{ $administrators->total() }} administrators
            </span>
        </div>

        <form method="GET" action="{{ route('super-admin.administrators') }}" class="grid grid-cols-1 md:grid-cols-4 gap-3 mb-5" aria-label="Filter administrators">
            <label class="pc-field"><span class="pc-label">Municipality</span>
                <select class="pc-input pc-select" name="municipality"><option value="">All municipalities</option>
                    @foreach ($municipalities as $municipality)
                        <option value="{{ $municipality->id }}" @selected(($filters['municipality'] ?? null) == $municipality->id)>{{ $municipality->nameFor(app()->getLocale()) }}</option>
                    @endforeach
                </select>
            </label>
            <label class="pc-field"><span class="pc-label">Administrator type</span>
                <select class="pc-input pc-select" name="administrator_type">
                    <option value="">All types</option>
                    <option value="police_admin" @selected(($filters['administrator_type'] ?? null) === 'police_admin')>Police Administrator</option>
                    <option value="municipal_admin" @selected(($filters['administrator_type'] ?? null) === 'municipal_admin')>Community Administrator</option>
                </select>
            </label>
            <label class="pc-field"><span class="pc-label">Account status</span>
                <select class="pc-input pc-select" name="status">
                    <option value="">All statuses</option>
                    <option value="active" @selected(($filters['status'] ?? null) === 'active')>Active</option>
                    <option value="inactive" @selected(($filters['status'] ?? null) === 'inactive')>Inactive</option>
                </select>
            </label>
            <div class="flex gap-2 items-end"><button class="pc-btn pc-btn--primary" type="submit">Filter</button><a class="pc-btn pc-btn--outline" href="{{ route('super-admin.administrators') }}">Clear</a></div>
        </form>

        <div class="pc-table-wrap">
            <table class="pc-table">
                <thead>
                    <tr>
                        <th scope="col">Administrator</th>
                        <th scope="col">Municipality Assignment</th>
                        <th scope="col">Administrator Type</th>
                        <th scope="col">Created</th>
                        <th scope="col">Status</th>
                        <th scope="col" class="text-right">Actions</th>
                    </tr>
                </thead>
                <tbody>
                    @forelse ($administrators as $administrator)
                        <tr>
                            <th scope="row" class="font-semibold text-slate-900 min-w-[14rem]">
                                <form id="admin-form-{{ $administrator->id }}" method="POST" action="{{ route('super-admin.administrators.update', $administrator) }}">
                                    @csrf
                                    @method('PATCH')
                                </form>
                                <div class="flex items-center gap-3">
                                    <div class="w-8 h-8 rounded-full bg-blue-100 text-[var(--pc-brand-primary)] flex items-center justify-center font-bold text-xs shrink-0">
                                        {{ strtoupper(substr($administrator->name, 0, 1)) }}
                                    </div>
                                    <div class="min-w-0 flex-1">
                                        <input form="admin-form-{{ $administrator->id }}" class="pc-input !min-h-[2.2rem] !py-1 !text-xs font-semibold mb-1" name="name" value="{{ $administrator->name }}" required aria-label="Administrator name">
                                        <input form="admin-form-{{ $administrator->id }}" class="pc-input !min-h-[2.2rem] !py-1 !text-xs" type="email" name="email" value="{{ $administrator->email }}" required aria-label="Administrator email">
                                    </div>
                                </div>
                            </th>
                            <td class="min-w-[12rem]">
                                <select form="admin-form-{{ $administrator->id }}" class="pc-input pc-select !min-h-[2.2rem] !py-1 !text-xs" name="municipality_id">
                                    @foreach ($municipalities as $municipality)
                                        <option value="{{ $municipality->id }}" @selected($administrator->municipality_id === $municipality->id)>
                                            {{ $municipality->nameFor(app()->getLocale()) }}
                                        </option>
                                    @endforeach
                                </select>
                            </td>
                            <td class="min-w-[12rem]">
                                <select form="admin-form-{{ $administrator->id }}" class="pc-input pc-select !min-h-[2.2rem] !py-1 !text-xs" name="administrator_type" aria-label="Administrator type">
                                    <option value="police_admin" @selected($administrator->role === 'police_admin')>Police Administrator</option>
                                    <option value="municipal_admin" @selected($administrator->role === 'municipal_admin')>Community Administrator</option>
                                </select>
                            </td>
                            <td class="text-xs text-slate-500 whitespace-nowrap">{{ $administrator->created_at->format('M j, Y') }}</td>
                            <td class="min-w-[7rem]">
                                <select form="admin-form-{{ $administrator->id }}" class="pc-input pc-select !min-h-[2.2rem] !py-1 !text-xs" name="is_active">
                                    <option value="1" @selected($administrator->is_active)>Active</option>
                                    <option value="0" @selected(! $administrator->is_active)>Inactive</option>
                                </select>
                            </td>
                            <td class="text-right">
                                <div class="flex items-center justify-end gap-2">
                                    <button form="admin-form-{{ $administrator->id }}" class="pc-btn pc-btn--primary !min-h-[2.15rem] !py-1 !px-3 text-xs" type="submit">
                                        Save
                                    </button>
                                    <form method="POST" action="{{ route('super-admin.administrators.password-reset', $administrator) }}" onsubmit="return confirm('Send a password reset link to this administrator?')">
                                        @csrf
                                        <button class="pc-btn pc-btn--outline !min-h-[2.15rem] !py-1 !px-2.5 text-xs text-slate-600" type="submit" title="Send password reset link">
                                            Reset Link
                                        </button>
                                    </form>
                                </div>
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="6" class="p-8 text-center text-slate-500 text-sm">
                                <x-icon name="building" class="h-8 w-8 mx-auto mb-2 opacity-40" />
                                <p>No administrator accounts match these filters.</p>
                            </td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>

        <div class="mt-6">
            {{ $administrators->links() }}
        </div>
    </section>
</x-layouts.dashboard>
