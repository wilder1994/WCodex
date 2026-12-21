<x-app-layout>
    <x-slot name="header">
        <div class="pf pf-head">
            <div class="pf-head__title">
                <a href="{{ route('users.index') }}" class="pf-head__back">&larr; {{ __('Usuarios') }}</a>
                <h2>{{ __('Nuevo usuario') }}</h2>
                <span class="pf-head__sub">{{ __('Plataforma o campo, con su acceso.') }}</span>
                <x-help-drawer :title="__('Usuarios')">
                    @include('users.partials.help')
                </x-help-drawer>
            </div>
        </div>
    </x-slot>

    <div class="py-4">
        <div class="sj-page-shell sj-page-shell--wide">
            <div class="pf wd">
                <div class="wd-flash wd-flash--warn" role="note">
                    <p>{{ __('Al guardar se genera una contraseña y se muestra una sola vez. El usuario de plataforma debe cambiarla en su primer ingreso. El de campo usa esa misma contraseña en Revista armas.') }}</p>
                </div>

                <form method="POST" action="{{ route('users.store') }}" enctype="multipart/form-data">
                    @csrf
                    @include('users.partials.form')

                    <div class="uf-actions">
                        <a href="{{ route('users.index') }}" class="pf-btn">{{ __('Cancelar') }}</a>
                        <button type="submit" class="pf-btn pf-btn--primary">{{ __('Guardar') }}</button>
                    </div>
                </form>
            </div>
        </div>
    </div>
</x-app-layout>