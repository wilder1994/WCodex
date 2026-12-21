<x-app-layout>
    <x-slot name="header">
        <div class="pf pf-head">
            <div class="pf-head__title">
                <h2>{{ __('Auditoría') }}</h2>
                <span class="pf-head__sub">{{ __('Historial de cambios del sistema.') }}</span>
            </div>

            <div class="pf-keystats">
                <span class="pf-keystats__item">
                    <span class="pf-keystats__value">{{ $logs->total() }}</span>
                    <span class="pf-keystats__label">{{ __('eventos en el rango') }}</span>
                </span>
            </div>
        </div>
    </x-slot>

    <div class="py-4">
        <div class="sj-page-shell sj-page-shell--wide">
            <section class="pf wd rv">
                <form method="GET" action="{{ route('audit.index') }}" class="pf-toolbar">
                    <select name="days" class="pf-select" aria-label="{{ __('Rango') }}" onchange="this.form.submit()">
                        <option value="30" @selected($days === 30)>{{ __('Últimos 30 días') }}</option>
                        <option value="90" @selected($days === 90)>{{ __('Últimos 90 días') }}</option>
                    </select>
                    <select name="module" class="pf-select" aria-label="{{ __('Módulo') }}" onchange="this.form.submit()">
                        @foreach ($modules as $value => $label)
                            <option value="{{ $value }}" @selected($module === $value)>{{ $label }}</option>
                        @endforeach
                    </select>
                    @if ($module !== 'all' || $days !== 30)
                        <a href="{{ route('audit.index') }}" class="pf-link">{{ __('Limpiar') }}</a>
                    @endif
                </form>

                <div class="pf-table">
                    <div class="pf-row pf-row--head aud-row aud-row--history">
                        <span>{{ __('Fecha') }}</span>
                        <span>{{ __('Quién') }}</span>
                        <span>{{ __('Qué ocurrió') }}</span>
                        <span>{{ __('Sobre') }}</span>
                        <span>{{ __('Detalle') }}</span>
                    </div>

                    @forelse ($logs as $log)
                        @php($entity = $audit->entity($log))
                        <div class="pf-row aud-row aud-row--history">
                            <span class="pf-num pf-cell-muted">{{ $log->created_at?->format('d/m/Y H:i') }}</span>
                            <span>{{ $log->user?->directoryDisplayName() ?? __('Sistema') }}</span>
                            <span>{{ $audit->actionLabel($log) }}</span>
                            <span class="pf-cell-trunc">
                                {{ $entity['label'] }}
                                @if ($entity['name'])
                                    <span class="pf-cell-muted">{{ $entity['name'] }}</span>
                                @endif
                            </span>
                            <span class="pf-cell-trunc">{{ $audit->detail($log) }}</span>
                        </div>
                    @empty
                        <div class="pf-row aud-row"><span class="pf-cell-muted">{{ __('Sin movimientos en el rango.') }}</span></div>
                    @endforelse
                </div>

                <div class="mt-4">{{ $logs->links() }}</div>
            </section>
        </div>
    </div>
</x-app-layout>
