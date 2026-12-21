<x-guest-layout>
    <div class="sj-page-shell py-10">
        <div class="mx-auto max-w-lg space-y-4 text-center">
            <h1 class="sj-type-section">{{ __('Acceso no disponible') }}</h1>
            <p class="text-sm text-slate-600">{{ $reason }}</p>
            @if ($license->company_label)
                <p class="text-xs text-slate-500">{{ $license->company_label }}</p>
            @endif
            <form method="POST" action="{{ route('logout') }}">
                @csrf
                <button type="submit" class="sj-ui-btn sj-ui-btn--ghost">{{ __('Cerrar sesión') }}</button>
            </form>
        </div>
    </div>
</x-guest-layout>
