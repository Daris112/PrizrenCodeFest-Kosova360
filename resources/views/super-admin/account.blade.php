<x-layouts.dashboard title="Super Admin Account Settings" current="super-admin.account">
    <!-- Header Banner -->
    <section class="pc-dash-banner">
        <div>
            <p class="pc-eyebrow text-[var(--pc-brand-accent)]">SECURITY & GOVERNANCE</p>
            <h1>Administrator Account</h1>
            <p>Maintain your platform super administrator profile, access credentials, and security settings.</p>
        </div>
        <div class="pc-dash-banner-actions">
            <a class="pc-btn pc-btn--outline" href="{{ route('super-admin.dashboard') }}">
                <x-icon name="chart" class="h-4 w-4" />
                <span>Command Center</span>
            </a>
        </div>
    </section>

    @if (session('success'))
        <x-alert type="success">{{ session('success') }}</x-alert>
    @endif
    @if ($errors->any())
        <x-alert type="danger" title="Review your account settings">{{ $errors->first() }}</x-alert>
    @endif

    <div class="grid grid-cols-1 lg:grid-cols-12 gap-6 items-start">
        <form method="POST" action="{{ route('super-admin.account.update') }}" class="pc-card pc-card--padding-lg lg:col-span-8 space-y-6">
            @csrf
            @method('PUT')

            <div>
                <h2 class="text-lg font-bold text-[var(--pc-brand-dark)]">Profile Information</h2>
                <p class="text-xs text-slate-500 m-0">Primary administrative identity associated with governance actions.</p>
            </div>

            <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
                <div class="pc-field">
                    <label class="pc-label text-xs">Full Name <span class="text-rose-500">*</span></label>
                    <input class="pc-input" name="name" value="{{ old('name', auth()->user()->name) }}" required maxlength="120">
                </div>

                <div class="pc-field">
                    <label class="pc-label text-xs">Username <span class="text-rose-500">*</span></label>
                    <input class="pc-input" name="username" value="{{ old('username', auth()->user()->username) }}" required minlength="3" maxlength="40">
                </div>
            </div>

            <div class="pc-field">
                <label class="pc-label text-xs">Administrator Email <span class="text-rose-500">*</span></label>
                <input class="pc-input" type="email" name="email" value="{{ old('email', auth()->user()->email) }}" required maxlength="255">
            </div>

            <hr class="border-slate-100 my-4">

            <div>
                <h2 class="text-lg font-bold text-[var(--pc-brand-dark)]">Credential Security</h2>
                <p class="text-xs text-slate-500 m-0">Confirm your current password to apply any changes. Leave new password empty to keep existing password.</p>
            </div>

            <div class="pc-field">
                <label class="pc-label text-xs">Current Password <span class="text-rose-500">*</span></label>
                <input class="pc-input" type="password" name="current_password" required autocomplete="current-password" placeholder="Enter current password">
            </div>

            <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
                <div class="pc-field">
                    <label class="pc-label text-xs">New Password (Optional)</label>
                    <input class="pc-input" type="password" name="password" minlength="12" autocomplete="new-password" placeholder="Leave blank to keep current">
                </div>

                <div class="pc-field">
                    <label class="pc-label text-xs">Confirm New Password</label>
                    <input class="pc-input" type="password" name="password_confirmation" minlength="12" autocomplete="new-password" placeholder="Repeat new password">
                </div>
            </div>

            <div class="pt-4 border-t border-slate-100 flex justify-end">
                <button class="pc-btn pc-btn--primary" type="submit">
                    <x-icon name="check" class="h-4 w-4" />
                    <span>Save Account Settings</span>
                </button>
            </div>
        </form>

        <aside class="pc-card pc-card--padding-lg lg:col-span-4 space-y-4">
            <h3 class="text-base font-bold text-[var(--pc-brand-dark)]">Role Permissions</h3>
            <div class="p-3.5 rounded-xl bg-slate-50 border border-slate-200/80 text-xs text-slate-700 space-y-2">
                <div class="flex items-center gap-2 font-semibold text-[var(--pc-brand-primary)]">
                    <x-icon name="shield" class="h-4 w-4" />
                    <span>Super Administrator Level</span>
                </div>
                <p class="text-slate-500 leading-relaxed m-0">
                    You have platform-wide administrative privileges to manage user status, provision municipal administrators, and review national aggregate statistics.
                </p>
            </div>

            <div class="p-3.5 rounded-xl bg-amber-50 border border-amber-200 text-xs text-amber-900 space-y-1">
                <strong class="block font-bold">Privacy Safeguard</strong>
                <p class="text-amber-800 leading-relaxed m-0">
                    By platform security design, individual incident narratives and private citizen identities remain isolated from Super Administrator views.
                </p>
            </div>
        </aside>
    </div>
</x-layouts.dashboard>
