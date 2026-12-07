<nav aria-label="Subnavigasi Pembangunan Desa" class="-mb-px flex items-center gap-6 overflow-x-auto border-b border-line text-sm">
    @if(\App\Models\SiteSetting::isEnabled('module_development_enabled', false))
        <a href="{{ route('pembangunan.index') }}"
           class="whitespace-nowrap border-b-2 py-3 transition-colors {{ request()->routeIs('pembangunan.index') ? 'border-brand-forest font-semibold text-brand-forest' : 'border-transparent font-medium text-ink-muted hover:text-ink' }}">
            Program Pembangunan
        </a>
        <a href="{{ route('pembangunan.realisasi') }}"
           class="whitespace-nowrap border-b-2 py-3 transition-colors {{ request()->routeIs('pembangunan.realisasi*') ? 'border-brand-forest font-semibold text-brand-forest' : 'border-transparent font-medium text-ink-muted hover:text-ink' }}">
            Realisasi Pembangunan
        </a>
    @endif
    @if(\App\Models\SiteSetting::isEnabled('module_apbdes_enabled', false))
        <a href="{{ route('pembangunan.anggaran') }}"
           class="whitespace-nowrap border-b-2 py-3 transition-colors {{ request()->routeIs('pembangunan.anggaran') ? 'border-brand-forest font-semibold text-brand-forest' : 'border-transparent font-medium text-ink-muted hover:text-ink' }}">
            APBDes &amp; Penggunaan Anggaran
        </a>
    @endif
</nav>
