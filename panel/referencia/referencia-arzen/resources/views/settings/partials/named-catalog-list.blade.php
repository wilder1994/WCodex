<form method="POST" action="{{ route($catalogStore) }}" class="sj-position-add">
    @csrf
    @if (! empty($catalogKind ?? null))
        <input type="hidden" name="kind" value="{{ $catalogKind }}">
    @endif
    <input name="name" type="text" required maxlength="255" placeholder="{{ $catalogPlaceholder }}" class="sj-ui-field__control" aria-label="{{ $catalogLabel }}">
    <button type="submit" class="sj-ui-btn sj-ui-btn--primary sj-ui-btn--sm">{{ __('Agregar') }}</button>
</form>

<hr class="sj-ui-divider">

<div class="sj-position-row sj-position-row--head" aria-hidden="true">
    <span>{{ $catalogLabel }}</span>
    <span>{{ __('Orden') }}</span>
    <span>{{ __('Estado') }}</span>
    <span>{{ __('Acciones') }}</span>
</div>

@forelse ($catalogItems as $item)
    @include('settings.partials.name-catalog-row', [
        'item' => $item,
        'label' => $catalogLabel,
        'formPrefix' => $catalogPrefix,
        'updateRoute' => $catalogUpdate,
        'moveRoute' => $catalogMove,
        'destroyRoute' => $catalogDestroy,
        'deleteConfirm' => $catalogConfirm,
    ])
@empty
    <p class="sj-company__hint">{{ $catalogEmpty }}</p>
@endforelse
