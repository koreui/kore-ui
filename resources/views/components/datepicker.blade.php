@props([
    'label' => null,
    'hint' => null,
    'name' => null,
    'error' => null,
    'size' => null,
    'placeholder' => null,
    'clearable' => false,
    'disabled' => false,
    'readonly' => false,
    'required' => false,
    'showError' => true,

    // Mode
    'mode' => 'single',
    'multipleMax' => null,

    // Constraints
    'minDate' => null,
    'maxDate' => null,
    'disabledDates' => null,
    'disabledWeekdays' => null,
    'weekdaysOnly' => false,
    'weekendsOnly' => false,

    // Display
    'locale' => null,
    'startOfWeek' => null,
    'inline' => false,
    'months' => 1,
    'responsive' => true,
    'showWeekNumbers' => false,

    // Time
    'withTime' => false,
    'timeFormat' => '24',

    // Features
    'presets' => false,
    'helpers' => false,
    'manualInput' => false,
    'requiresConfirmation' => false,
    // `false` apaga las transiciones de este componente y de su panel. Ver
    // KoreUi\Core\Support\Motion.
    'animated' => null,
])

@php $attributes = \KoreUi\Core\Support\Motion::marcar($attributes, $animated); @endphp

@php
    $size = $size ?? config('kore-ui.form.size', 'md');
    $locale = $locale ?? config('kore-ui.form.datepicker.locale');
    $startOfWeek = $startOfWeek ?? config('kore-ui.form.datepicker.start_of_week', 1);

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

    $sizeClasses = match($size) {
        'sm' => 'text-xs pointer-coarse:text-base py-1.5 px-2.5',
        'lg' => 'text-base py-2.5 px-3.5',
        default => 'text-sm pointer-coarse:text-base py-2 px-3',
    };

    $iconSizeClasses = match($size) {
        'sm' => 'size-3.5',
        'lg' => 'size-5',
        default => 'size-4',
    };

    $baseClasses = collect([
        'w-full kore-control',
        $hasError ? 'kore-invalid' : '',
        $sizeClasses,
    ])->filter()->implode(' ');

    $wireModelAttr = $attributes->whereStartsWith('wire:model');

    $jsConfig = json_encode(array_filter([
        'mode' => $mode,
        'multipleMax' => $multipleMax,
        'minDate' => $minDate,
        'maxDate' => $maxDate,
        'disabledDates' => $disabledDates,
        'disabledWeekdays' => $disabledWeekdays,
        'weekdaysOnly' => $weekdaysOnly ?: null,
        'weekendsOnly' => $weekendsOnly ?: null,
        'locale' => $locale,
        'startOfWeek' => $startOfWeek,
        'inline' => $inline ?: null,
        'months' => $months > 1 ? $months : null,
        'responsive' => $responsive ?: null,
        'showWeekNumbers' => $showWeekNumbers ?: null,
        'withTime' => $withTime ?: null,
        'timeFormat' => $withTime ? $timeFormat : null,
        'presets' => $presets ?: null,
        'helpers' => $helpers ?: null,
        'manualInput' => $manualInput ?: null,
        'requiresConfirmation' => $requiresConfirmation ?: null,
        // Los atajos solo viajan si alguien los va a ver: son ocho cadenas por
        // calendario, y la mayoría no los usa.
        'labels' => ($presets === true || $helpers) ? [
            'today' => config('kore-ui.form.translations.date_today', 'Hoy'),
            'yesterday' => config('kore-ui.form.translations.date_yesterday', 'Ayer'),
            'tomorrow' => config('kore-ui.form.translations.date_tomorrow', 'Mañana'),
            'last7' => config('kore-ui.form.translations.date_last_7', 'Últimos 7 días'),
            'last30' => config('kore-ui.form.translations.date_last_30', 'Últimos 30 días'),
            'thisMonth' => config('kore-ui.form.translations.date_this_month', 'Este mes'),
            'lastMonth' => config('kore-ui.form.translations.date_last_month', 'Mes pasado'),
            'thisYear' => config('kore-ui.form.translations.date_this_year', 'Este año'),
        ] : null,
    ], fn ($v) => $v !== null));

    // Los atributos que el consumidor escribe en la etiqueta y que ningún
    // @props declara —`data-*`, `class`, `style`, `aria-*`, `x-on:*`— no los
    // consumía nadie: se quedaban en el bag y no llegaban al DOM. No daba error,
    // simplemente no existían. Se vuelcan en la raíz del componente.
    // `id` se excluye porque ya lo usa $fieldId sobre el control, y `wire:model`
    // porque vive en el input oculto: duplicarlos daría dos ids iguales y dos
    // enlaces al mismo modelo.
    $atributosRaiz = $attributes->whereDoesntStartWith('wire:model')->except(['id']);
    // Solo lectura: la fecha se lee y se envía, pero el calendario no se abre.
    // Vale para las dos formas del disparador —el input con `manual-input` y el
    // botón— y para el panel `inline`, que al estar siempre visible hay que
    // dejar inerte con `pointer-events-none` o cualquier día seguiría eligiéndose.
    $edicionBloqueada = $disabled || $readonly;

@endphp

<x-kore::field
    :label="$label"
    :hint="$hint"
    :has-error="$hasError"
    :error-message="$errorMessage"
    :field-id="$fieldId"
    :required="$required"
    :labelable="! $inline"
>
    <div
        x-data="KoreDatePicker({{ $jsConfig }})"
        x-on:keydown="onKeydown($event)"
        {{-- Solo donde el valor no cabe en el input oculto. Que el calendario se
             cerrase en cada re-render ajeno no era cosa del morph sino del `id`
             del campo, que cambiaba entre renders: el morph veía otro nodo y lo
             reemplazaba. Ver IdContext. --}}
        @if($mode === 'range' || $mode === 'multiple' || $withTime) wire:ignore @endif
        {{ $atributosRaiz->merge(['class' => "relative"]) }}
    >
        {{-- Hidden input for wire:model --}}
        <input
            type="hidden"
            x-ref="hiddenInput"
            {{ $wireModelAttr }}
            @if($name) name="{{ $name }}" @endif
        />

        @if(!$inline)
            {{-- Trigger --}}
            @if($manualInput)
                <input
                    type="text"
                    x-ref="trigger"
                    @if(! $edicionBloqueada)
                        x-on:focus="openDropdown()"
                        x-on:input.debounce.500ms="onManualInput($event)"
                        x-on:keydown.enter.stop.prevent="onManualEnter($event)"
                    @endif
                    x-bind:value="displayValue"
                    id="{{ $fieldId }}"
                    placeholder="{{ $placeholder ?? '' }}"
                    class="{{ $baseClasses }} {{ $edicionBloqueada ? 'cursor-default' : 'cursor-text' }} pr-10"
                    @if($disabled) disabled @endif
                    @if($readonly) readonly @endif
                />
                <div class="absolute inset-y-0 right-0 flex items-center pr-3 gap-1">
                    @if($clearable && ! $edicionBloqueada)
                        <button
                            type="button"
                            x-show="hasValue"
                            x-cloak
                            x-on:click.stop="clear()"
                            aria-label="{{ config('kore-ui.form.translations.clear', 'Limpiar') }}"
                            class="text-kore-muted-fg hover:text-kore-fg kore-transition"
                        >
                            <x-lucide-x class="{{ $iconSizeClasses }}" />
                        </button>
                    @endif
                    <x-lucide-calendar class="{{ $iconSizeClasses }} text-kore-muted-fg" />
                </div>
            @else
                <button
                    type="button"
                    x-ref="trigger"
                    @if(! $edicionBloqueada) x-on:click="toggle()" @endif
                    id="{{ $fieldId }}"
                    class="{{ $baseClasses }} flex items-center justify-between gap-2 text-left {{ $edicionBloqueada ? 'cursor-default' : 'cursor-pointer' }} {{ $disabled ? 'opacity-50 cursor-not-allowed' : '' }}"
                    @if($disabled) disabled @endif
                    @if($readonly) aria-readonly="true" @endif
                    role="combobox"
                    aria-haspopup="dialog"
                    x-bind:aria-expanded="open"
                >
                    <div class="flex-1 truncate min-w-0">
                        <span x-show="hasValue" x-text="displayValue" class="block truncate"></span>
                        <span x-show="!hasValue" class="text-kore-muted-fg">{!! $placeholder ? e($placeholder) : '&nbsp;' !!}</span>
                    </div>

                    <div class="flex items-center gap-1 shrink-0">
                        @if($clearable && ! $edicionBloqueada)
                            <template x-if="hasValue">
                                <button
                                    type="button"
                                    x-on:click.stop="clear()"
                                    aria-label="{{ config('kore-ui.form.translations.clear', 'Limpiar') }}"
                                    class="text-kore-muted-fg hover:text-kore-fg kore-transition"
                                >
                                    <x-lucide-x class="{{ $iconSizeClasses }}" />
                                </button>
                            </template>
                        @endif
                        <x-lucide-calendar class="{{ $iconSizeClasses }} text-kore-muted-fg" />
                    </div>
                </button>
            @endif
        @endif

        {{-- Calendar panel --}}
        @if($inline)
            {{-- Empotrado no hay trigger, así que el id del campo no existía en
                 ninguna parte y el `<label for>` del field quedaba huérfano.
                 Lo recibe el panel, que es lo que el usuario ve y opera. --}}
            <div
                id="{{ $fieldId }}"
                role="group"
                @if($label) aria-labelledby="{{ $fieldId }}-label" @endif
                @if($readonly) aria-readonly="true" @endif
                class="rounded-kore-lg border border-kore-border bg-kore-bg text-kore-fg p-3 {{ $edicionBloqueada ? 'pointer-events-none' : '' }}"
            >
                @include('kore::components._datepicker-panel')
            </div>
        @else
            {{-- El panel no se monta hasta la primera apertura: cerrado no aporta
                 ni un nodo ni una directiva. Ver `montado` en el componente. --}}
            <template x-if="montado">
            <template x-teleport="body">
                <div
                    data-kore-teleport
                    x-ref="dropdown"
                    x-show="open"
                    x-cloak
                    {{-- El panel escucha el teclado él mismo: teleportado a
                         `<body>`, los eventos de dentro no burbujean por la raíz
                         del componente. Hoy el foco no suele entrar aquí —el
                         calendario se maneja con foco virtual desde el
                         disparador— pero sus botones son tabulables, y si el
                         foco llega el teclado tiene que seguir funcionando. --}}
                    x-on:keydown="onKeydown($event)"
                    x-on:mousedown.stop
                    class="kore-pop fixed z-[9999] kore-panel p-3"
                    role="dialog"
                    aria-label="{{ config('kore-ui.form.translations.choose_date', 'Elegir fecha') }}"
                >
                    @include('kore::components._datepicker-panel')
                </div>
            </template>
            </template>
        @endif
    </div>
</x-kore::field>
