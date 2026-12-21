<x-app-layout>
    <x-slot name="header">
        <div class="pf pf-head">
            <div class="pf-head__title">
                <h2>{{ __('Usuarios') }}</h2>
                <span class="pf-head__sub">{{ __('Plataforma y campo, con su rol y acceso.') }}</span>
            </div>

            <div class="pf-keystats">
                <span class="pf-keystats__item">
                    <span class="pf-keystats__value">{{ $stats['total'] }}</span>
                    <span class="pf-keystats__label">{{ __('usuarios') }}</span>
                </span>
                <span class="pf-keystats__item">
                    <span class="pf-keystats__value">{{ $stats['active'] }}</span>
                    <span class="pf-keystats__label">{{ __('activos') }}</span>
                </span>
                <span class="pf-keystats__item">
                    <span class="pf-keystats__value">{{ $stats['field'] }}</span>
                    <span class="pf-keystats__label">{{ __('de campo') }}</span>
                </span>
            </div>
        </div>
    </x-slot>

    {{-- Delimitar x-data con comillas simples: @json() añade " y rompe un atributo x-data="..." --}}
    <div class="py-4" x-data='{
        showClientsModal: false,
        modalUserName: "",
        modalClients: [],
        modalSeesAll: false,
        openClientsModal(name, clients, seesAll) {
            this.modalUserName = name;
            this.modalClients = clients;
            this.modalSeesAll = !!seesAll;
            this.showClientsModal = true;
        }
    }' @keydown.escape.window="showClientsModal = false">
        <div class="sj-page-shell sj-page-shell--wide">
            <section class="pf wd rv">
                @if ($errors->has('email'))
                    <div class="wd-flash wd-flash--danger" role="alert"><p>{{ $errors->first('email') }}</p></div>
                @endif

                @if (session('generated_temporary_password'))
                    <div class="wd-flash wd-flash--warn" role="status" x-data="{ copied: false }">
                        @if (session('status'))
                            <p class="wd-flash__title">{{ session('status') }}</p>
                        @endif
                        <p>{{ __('Contraseña temporal (cópiela ahora; no se volverá a mostrar)') }}</p>
                        <p style="display: flex; flex-wrap: wrap; gap: 0.5rem; align-items: center; margin-top: 0.35rem;">
                            <code id="sj-temp-user-password" style="font-size: 0.75rem; word-break: break-all;">{{ session('generated_temporary_password') }}</code>
                            <button
                                type="button"
                                class="pf-btn"
                                @click="
                                    const el = document.getElementById('sj-temp-user-password');
                                    if (el) { navigator.clipboard.writeText(el.textContent.trim()); copied = true; setTimeout(() => copied = false, 2000); }
                                "
                            >
                                <span x-text='copied ? @json(__("Copiado")) : @json(__("Copiar"))'></span>
                            </button>
                        </p>
                    </div>
                @elseif (session('status'))
                    <div class="wd-flash wd-flash--ok" role="status"><p>{{ session('status') }}</p></div>
                @endif

                <form method="GET" action="{{ route('users.index') }}" class="pf-toolbar">
                    <label class="pf-search">
                        <svg width="12" height="12" viewBox="0 0 16 16" fill="none" stroke="currentColor" stroke-width="1.6" aria-hidden="true"><circle cx="7" cy="7" r="4.5"/><path d="m10.5 10.5 3 3" stroke-linecap="round"/></svg>
                        <input type="search" name="q" value="{{ $search }}" placeholder="{{ __('Nombre, correo o documento…') }}" aria-label="{{ __('Buscar usuarios') }}">
                    </label>
                    <select name="rol" class="pf-select" aria-label="{{ __('Filtrar por rol') }}" onchange="this.form.submit()">
                        <option value="">{{ __('Todos los roles') }}</option>
                        @foreach ($roles as $value => $label)
                            <option value="{{ $value }}" @selected($roleFilter === $value)>{{ $label }}</option>
                        @endforeach
                        <option value="field" @selected($roleFilter === 'field')>{{ __('Campo') }}</option>
                    </select>
                    @if ($search !== '' || $roleFilter !== '')
                        <a href="{{ route('users.index') }}" class="pf-link">{{ __('Limpiar') }}</a>
                    @endif
                    <span class="pf-toolbar__spacer"></span>
                    <a href="{{ route('users.create') }}" class="pf-btn pf-btn--primary">{{ __('Nuevo usuario') }}</a>
                </form>

                <div class="pf-table">
                    <div class="pf-row pf-row--head rv-row us-row">
                        <span>{{ __('Nombre') }}</span>
                        <span>{{ __('Rol') }}</span>
                        <span>{{ __('Cargo / programación') }}</span>
                        <span class="pf-cell-r">{{ __('Clientes') }}</span>
                        <span>{{ __('Estado') }}</span>
                        <span></span>
                    </div>

                    @forelse ($users as $user)
                        <div class="pf-row rv-row us-row">
                            <span class="rv-cell-stack">
                                <span><strong>{{ $user->name }}</strong></span>
                                <span class="pf-cell-muted">{{ $user->email }}</span>
                            </span>
                            <span>
                                <span class="pf-tag">{{ $user->isField() ? __('Campo') : ($roles[$user->role] ?? $user->role) }}</span>
                            </span>
                            <span class="pf-cell-trunc pf-cell-muted" title="{{ $user->isField() ? \App\Support\FieldAccessSchedule::describe($user) : '' }}">
                                {{ $user->isField() ? \App\Support\FieldAccessSchedule::describe($user) : ($user->position?->name ?? '—') }}
                            </span>
                            <span class="pf-cell-r">
                                <button
                                    type="button"
                                    class="pf-link"
                                    @click='openClientsModal(@json($user->name), @json($user->clients->pluck("name")->values()->all()), @json($user->isAdmin()))'
                                >
                                    {{ $user->isAdmin() ? __('Todos') : $user->clients->count() }}
                                </button>
                            </span>
                            <span>
                                <form method="POST" action="{{ route('users.status', $user) }}">
                                    @csrf
                                    @method('PATCH')
                                    <input type="hidden" name="is_active" value="{{ $user->is_active ? 0 : 1 }}">
                                    <button type="submit" class="pf-state" style="background: transparent; border: 0; cursor: pointer; padding: 0;" title="{{ $user->is_active ? __('Clic para desactivar') : __('Clic para activar') }}" aria-label="{{ $user->is_active ? __('Activo') : __('Inactivo') }}">
                                        <i class="pf-dot {{ $user->is_active ? 'pf-dot--ok' : '' }}"></i>
                                        {{ $user->is_active ? __('Activo') : __('Inactivo') }}
                                    </button>
                                </form>
                            </span>
                            <span class="rv-actions">
                                <a href="{{ route('users.edit', $user) }}" class="pf-link">{{ __('Editar') }}</a>
                                <form method="POST" action="{{ route('users.destroy', $user) }}" data-confirm="{{ __('¿Eliminar usuario?') }}" data-confirm-tone="danger">
                                    @csrf
                                    @method('DELETE')
                                    <button class="pf-link" style="color: var(--pf-lock)">{{ __('Eliminar') }}</button>
                                </form>
                            </span>
                        </div>
                    @empty
                        <div class="pf-empty">{{ __('Sin usuarios registrados.') }}</div>
                    @endforelse
                </div>

                <div class="mt-3">{{ $users->links() }}</div>
            </section>
        </div>

        <div class="pf-modal wd" x-show="showClientsModal" x-cloak role="dialog" aria-modal="true">
            <div class="pf-modal__backdrop" @click="showClientsModal = false"></div>
            <div class="pf pf-modal__dialog pf-modal__dialog--md">
                <div class="pf-modal__header">
                    <h3 class="pf-modal__title">{{ __('Clientes asignados') }} <small x-text="modalUserName"></small></h3>
                    <button type="button" class="pf-modal__close" @click="showClientsModal = false" aria-label="{{ __('Cerrar') }}">&times;</button>
                </div>
                <div class="pf-modal__body">
                    <p class="pf-modal__note" x-show="modalSeesAll">{{ __('Ve todos los clientes.') }}</p>
                    <div class="pf-table" x-show="!modalSeesAll && modalClients.length > 0">
                        <template x-for="(clientName, idx) in modalClients" :key="idx">
                            <div class="pf-row" style="min-height: 1.75rem;"><span x-text="clientName"></span></div>
                        </template>
                    </div>
                    <p class="pf-modal__note" x-show="!modalSeesAll && modalClients.length === 0">{{ __('Sin clientes asignados.') }}</p>
                </div>
            </div>
        </div>
    </div>
</x-app-layout>
