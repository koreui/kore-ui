@props([
    'label' => null,
    'hint' => null,
    'name' => null,
    'error' => null,
    'items' => [],
    'searchable' => null,
    'titles' => null,
    'disabled' => false,
    'readonly' => false,
    'required' => false,
    'showError' => true,
    // `false` apaga las transiciones de este componente y de su panel. Ver
    // KoreUi\Core\Support\Motion.
    'animated' => null,
])

@php $attributes = \KoreUi\Core\Support\Motion::marcar($attributes, $animated); @endphp

@php
    $searchable = $searchable ?? config('kore-ui.ui.transfer.searchable', true);
    $titles = $titles ?? ['Disponibles', 'Seleccionados'];

    $name = $name ?? $attributes->whereStartsWith('wire:model')->first();

    $hasError = false;
    $errorMessage = null;

    if ($showError) {
        if ($error) {
            $hasError = true;
            $errorMessage = $error;
        } elseif ($name && isset($errors) && $errors->has($name)) {
            $hasError = true;
            $errorMessage = $errors->first($name);
        }
    }

    $fieldId = $attributes->get('id', \KoreUi\Core\Support\IdContext::para($name));

    $wireModelAttr = $attributes->whereStartsWith('wire:model');

    // Normalize items to [{value, label}]
    $normalizedItems = collect($items)->map(function ($item, $key) {
        if (is_array($item)) {
            return ['value' => $item['value'] ?? $key, 'label' => $item['label'] ?? $item['value'] ?? $key];
        }
        return ['value' => $key, 'label' => $item];
    })->values()->all();

    $itemsJson = json_encode($normalizedItems, JSON_UNESCAPED_UNICODE);
    $itemsId = \KoreUi\Core\Support\IdContext::secuencia('kore-transfer-items');

    $tBuscar = config('kore-ui.ui.translations.transfer_search', 'Buscar en :panel');
    $tElegir = config('kore-ui.ui.translations.transfer_select', 'Elegir :item');

    $panelClass = 'flex flex-col rounded-kore-lg border border-kore-border bg-kore-surface overflow-hidden';
    $searchClass = 'w-full border-0 border-b border-kore-border bg-transparent px-3 py-2 text-sm pointer-coarse:text-base text-kore-fg placeholder:text-kore-muted-fg outline-none kore-transition focus:border-kore-ring';
    $rowClass = 'flex items-center gap-2 px-3 py-2 text-sm cursor-pointer hover:bg-kore-muted/50 kore-transition';
    $moveBtnClass = 'inline-flex items-center justify-center size-8 rounded-kore-md border border-kore-border text-kore-muted-fg enabled:hover:bg-kore-muted enabled:hover:text-kore-fg disabled:opacity-40 disabled:cursor-not-allowed kore-transition';
    // Solo lectura: las dos listas se leen y se buscan —buscar no es editar—,
    // pero no se marca ni se mueve nada. Los cuatro botones del centro se apagan
    // y las filas dejan de responder al clic.
    $edicionBloqueada = $disabled || $readonly;

@endphp

<x-kore::field
    :label="$label"
    :hint="$hint"
    :has-error="$hasError"
    :error-message="$errorMessage"
    :field-id="$fieldId"
    :required="$required"
>
    {{-- Los items van FUERA del `wire:ignore` de abajo, en un nodo que Livewire
         sí actualiza al hacer morph. Dentro del `x-data` se quedaban con los de
         la primera carga: medido, el servidor pasaba de cuatro elementos a cinco
         y el componente seguía enseñando cuatro para siempre. Es el mismo
         arreglo que las opciones del select. --}}
    <script type="application/json" id="{{ $itemsId }}" data-kore-transfer-items>{!! $itemsJson !!}</script>

    <div
        x-data="KoreTransfer({ itemsId: '{{ $itemsId }}' })"
        wire:ignore
        @if($readonly) aria-readonly="true" @endif
        class="grid grid-cols-[1fr_auto_1fr] items-stretch gap-3 {{ $disabled ? 'opacity-50 pointer-events-none' : '' }}"
    >
        <input type="hidden" x-ref="hiddenInput" {{ $wireModelAttr }} @if($name) name="{{ $name }}" @endif id="{{ $fieldId }}" />

        {{-- Source panel --}}
        <div class="{{ $panelClass }}">
            <div class="flex items-center justify-between px-3 py-2 border-b border-kore-border bg-kore-muted/40">
                <span class="text-xs font-medium text-kore-muted-fg">{{ $titles[0] }}</span>
                <span class="text-xs text-kore-muted-fg" x-text="availableCount"></span>
            </div>
            @if($searchable)
                {{-- El `placeholder` desaparece en cuanto se escribe algo, así
                     que no vale como nombre del campo. --}}
                <input type="text" x-model="sourceSearch" placeholder="{{ config('kore-ui.ui.translations.transfer_search_placeholder', 'Buscar…') }}"
                       aria-label="{{ str_replace(':panel', $titles[0], $tBuscar) }}"
                       class="{{ $searchClass }}" />
            @endif
            <ul class="flex-1 overflow-y-auto max-h-64 divide-y divide-kore-border">
                <template x-for="item in sourceItems" :key="item.value">
                    <li class="{{ $rowClass }}" :class="isChecked('source', item.value) && 'bg-kore-primary/5'" @if(! $edicionBloqueada) x-on:click="toggleCheck('source', item.value)" @endif>
                        <input type="checkbox" :checked="isChecked('source', item.value)"
                               @if($edicionBloqueada) disabled @endif
                               :aria-label="@js($tElegir).replace(':item', item.label)"
                               class="pointer-events-none size-4 kore-checkmark" />
                        <span class="text-kore-fg" x-text="item.label"></span>
                    </li>
                </template>
                <template x-if="sourceItems.length === 0">
                    <li class="px-3 py-4 text-center text-xs text-kore-muted-fg">{{ config('kore-ui.ui.translations.transfer_empty', 'Sin elementos') }}</li>
                </template>
            </ul>
        </div>

        {{-- Move buttons --}}
        <div class="flex flex-col justify-center gap-2">
            <button type="button" class="{{ $moveBtnClass }}" x-on:click="moveAllToTarget()" @if($edicionBloqueada) disabled @endif aria-label="{{ config('kore-ui.ui.translations.transfer_move_all', 'Mover todo a seleccionados') }}">
                <x-lucide-chevrons-right class="size-4" />
            </button>
            <button type="button" class="{{ $moveBtnClass }}" x-on:click="moveToTarget()" x-bind:disabled="{{ $edicionBloqueada ? 'true' : 'checkedSource.length === 0' }}" aria-label="{{ config('kore-ui.ui.translations.transfer_move', 'Mover seleccionados') }}">
                <x-lucide-chevron-right class="size-4" />
            </button>
            <button type="button" class="{{ $moveBtnClass }}" x-on:click="moveToSource()" x-bind:disabled="{{ $edicionBloqueada ? 'true' : 'checkedTarget.length === 0' }}" aria-label="{{ config('kore-ui.ui.translations.transfer_take', 'Quitar seleccionados') }}">
                <x-lucide-chevron-left class="size-4" />
            </button>
            <button type="button" class="{{ $moveBtnClass }}" x-on:click="moveAllToSource()" @if($edicionBloqueada) disabled @endif aria-label="{{ config('kore-ui.ui.translations.transfer_take_all', 'Quitar todo') }}">
                <x-lucide-chevrons-left class="size-4" />
            </button>
        </div>

        {{-- Target panel --}}
        <div class="{{ $panelClass }}">
            <div class="flex items-center justify-between px-3 py-2 border-b border-kore-border bg-kore-muted/40">
                <span class="text-xs font-medium text-kore-muted-fg">{{ $titles[1] }}</span>
                <span class="text-xs text-kore-muted-fg" x-text="selectedCount"></span>
            </div>
            @if($searchable)
                <input type="text" x-model="targetSearch" placeholder="{{ config('kore-ui.ui.translations.transfer_search_placeholder', 'Buscar…') }}"
                       aria-label="{{ str_replace(':panel', $titles[1], $tBuscar) }}"
                       class="{{ $searchClass }}" />
            @endif
            <ul class="flex-1 overflow-y-auto max-h-64 divide-y divide-kore-border">
                <template x-for="item in targetItems" :key="item.value">
                    <li class="{{ $rowClass }}" :class="isChecked('target', item.value) && 'bg-kore-primary/5'" @if(! $edicionBloqueada) x-on:click="toggleCheck('target', item.value)" @endif>
                        <input type="checkbox" :checked="isChecked('target', item.value)"
                               @if($edicionBloqueada) disabled @endif
                               :aria-label="@js($tElegir).replace(':item', item.label)"
                               class="pointer-events-none size-4 kore-checkmark" />
                        <span class="text-kore-fg" x-text="item.label"></span>
                    </li>
                </template>
                <template x-if="targetItems.length === 0">
                    <li class="px-3 py-4 text-center text-xs text-kore-muted-fg">{{ config('kore-ui.ui.translations.transfer_empty', 'Sin elementos') }}</li>
                </template>
            </ul>
        </div>
    </div>
</x-kore::field>
