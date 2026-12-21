@php
    $levels = collect(old('grants', $grantLevels))->only(array_keys($modules))->all() + $grantLevels;
    $pickedClients = collect(old('client_ids', $selectedClientIds))->map(fn ($id) => (int) $id)->values()->all();
    $nameParts = preg_split('/\s+/u', trim((string) $user->name), 2) ?: [];
    $firstName = old('first_name', $user->first_name ?? ($nameParts[0] ?? ''));
    $lastName = old('last_name', $user->last_name ?? ($nameParts[1] ?? ''));
    $responsibleLabel = fn ($responsible) => $responsible->name.($responsible->role === \App\Models\User::ROLE_ADMIN ? ' · '.__('Administrador') : '');
    $formConfig = [
        'role' => old('role', $user->role),
        'levels' => $levels,
        'defaults' => $roleDefaults,
        'clients' => $clients->map(fn ($client) => ['id' => $client->id, 'name' => $client->name.($client->is_own_company ? ' · '.__('Mi empresa') : '')])->values(),
        'picked' => $pickedClients,
        'accountKind' => old('account_kind', $user->account_kind ?: \App\Models\User::KIND_PLATFORM),
        'fieldShared' => (bool) old('field_shared', $user->field_shared),
        'responsibles' => $responsibles->map(fn ($responsible) => ['id' => $responsible->id, 'name' => $responsibleLabel($responsible)])->values(),
        'sharedIds' => collect(old('field_responsible_ids', $sharedResponsibleIds))->map(fn ($id) => (int) $id)->values(),
        'dayStart' => (int) old('field_day_start', $user->field_day_start ?: 1),
        'dayEnd' => (int) old('field_day_end', $user->field_day_end ?: 5),
        'periodMonths' => (int) old('field_period_months', $user->field_period_months ?: 1),
        'periodStart' => (string) old('field_period_start', $user->field_period_start?->format('Y-m-d') ?? ($user->exists ? '' : now()->toDateString())),
    ];
@endphp

<script type="application/json" id="user-form-config">@json($formConfig)</script>
<div x-data="userAccessForm()" class="uf">
    {{-- Tipo de cuenta --}}
    <section class="uf-section">
        <div class="uf-section__head">
            <h3 class="uf-section__title">{{ __('Tipo de usuario') }}</h3>
            <x-help-tip :text="__('Plataforma: ingresa a Arzen con rol y permisos. Campo: solo ingresa a Revista armas para subir fotos, dentro del rango de fechas que se le programe.')" />
        </div>
        <div class="uf-section__body">
            @if ($user->exists)
                <input type="hidden" name="account_kind" value="{{ $user->account_kind ?: \App\Models\User::KIND_PLATFORM }}">
            @endif
            <div class="uf-field uf-field--wide">
                <div class="uf-radios">
                    <label class="uf-check">
                        <input type="radio" name="account_kind" value="platform" class="sj-ui-check" x-model="accountKind" @disabled($user->exists)>
                        <span>{{ __('Plataforma') }}</span>
                    </label>
                    <label class="uf-check">
                        <input type="radio" name="account_kind" value="field" class="sj-ui-check" x-model="accountKind" @disabled($user->exists)>
                        <span>{{ __('Campo') }}</span>
                    </label>
                </div>
            </div>
        </div>
    </section>

    {{-- Datos de plataforma --}}
    <section class="uf-section" x-show="accountKind === 'platform'">
        <div class="uf-section__head">
            <h3 class="uf-section__title">{{ __('Datos del usuario') }}</h3>
        </div>
        <div class="uf-identity">
            <div class="uf-portrait" x-data="userPortrait(@js($user->portraitUrl()))">
                <input x-ref="file" name="photo" type="file" accept="image/jpeg,image/png,image/webp" class="sr-only" :disabled="accountKind === 'field'" @change="useFile($event)">
                <button type="button" class="uf-portrait__frame" @click="$refs.file.click()" :aria-label="@js(__('Elegir foto'))">
                    <img x-show="preview" :src="preview" alt="">
                    <span x-show="!preview" class="uf-portrait__empty">{{ __('Foto') }}</span>
                </button>
                <button type="button" class="pf-link" @click="openCamera()">{{ __('Tomar foto') }}</button>
                <x-input-error :messages="$errors->get('photo')" />

                <div x-show="cameraOpen" x-cloak class="sj-user-camera" @keydown.escape.window="closeCamera()">
                    <div class="sj-user-camera__panel" @click.outside="closeCamera()">
                        <video x-ref="video" autoplay playsinline muted></video>
                        <canvas x-ref="canvas" class="sr-only"></canvas>
                        <p x-show="cameraError" class="uf-hint" x-text="cameraError"></p>
                        <div class="sj-user-camera__actions">
                            <button type="button" class="pf-btn" @click="closeCamera()">{{ __('Cancelar') }}</button>
                            <button type="button" class="pf-btn pf-btn--primary" @click="capture()" :disabled="cameraError !== ''">{{ __('Usar esta foto') }}</button>
                        </div>
                    </div>
                </div>
            </div>

            <div class="uf-grid">
                <div class="uf-field">
                    <label for="user-first-name" class="uf-label">{{ __('Nombre') }}</label>
                    <input id="user-first-name" name="first_name" type="text" maxlength="120" value="{{ $firstName }}" class="pf-input" :required="accountKind === 'platform'" :disabled="accountKind === 'field'">
                    <x-input-error :messages="$errors->get('first_name')" />
                </div>
                <div class="uf-field">
                    <label for="user-last-name" class="uf-label">{{ __('Apellido') }}</label>
                    <input id="user-last-name" name="last_name" type="text" maxlength="120" value="{{ $lastName }}" class="pf-input" :required="accountKind === 'platform'" :disabled="accountKind === 'field'">
                    <x-input-error :messages="$errors->get('last_name')" />
                </div>
                <div class="uf-field">
                    <label for="user-document-type" class="uf-label">{{ __('Tipo de documento') }}</label>
                    <select id="user-document-type" name="document_type" class="pf-select" :required="accountKind === 'platform'" :disabled="accountKind === 'field'">
                        @foreach (\App\Models\User::documentTypeLabels() as $value => $label)
                            <option value="{{ $value }}" @selected(old('document_type', $user->document_type ?? 'CC') === $value)>{{ $label }}</option>
                        @endforeach
                    </select>
                    <x-input-error :messages="$errors->get('document_type')" />
                </div>
                <div class="uf-field">
                    <label for="user-document" class="uf-label">{{ __('Número de documento') }}</label>
                    <input id="user-document" name="document" type="text" maxlength="50" value="{{ old('document', $user->document) }}" class="pf-input" :required="accountKind === 'platform'" :disabled="accountKind === 'field'">
                    <x-input-error :messages="$errors->get('document')" />
                </div>
                <div class="uf-field">
                    <label for="user-phone" class="uf-label">{{ __('Teléfono de contacto') }}</label>
                    <input id="user-phone" name="phone" type="tel" maxlength="30" value="{{ old('phone', $user->phone) }}" class="pf-input" :disabled="accountKind === 'field'">
                    <x-input-error :messages="$errors->get('phone')" />
                </div>
                <div class="uf-field">
                    <label for="user-email" class="uf-label">{{ __('Correo corporativo') }}</label>
                    <input id="user-email" name="email" type="email" maxlength="255" value="{{ old('email', $user->email) }}" class="pf-input" :required="accountKind === 'platform'" :disabled="accountKind === 'field'">
                    <x-input-error :messages="$errors->get('email')" />
                </div>
                <div class="uf-field">
                    <span class="uf-label uf-label--row">
                        <label for="user-position">{{ __('Cargo') }}</label>
                        <x-help-tip :text="__('Se crean en Ajustes → Cargos. Es el mismo catálogo que usan los trabajadores.')" />
                    </span>
                    <select id="user-position" name="position_id" class="pf-select" :disabled="accountKind === 'field'">
                        <option value="">{{ __('Sin cargo') }}</option>
                        @foreach ($positions as $position)
                            <option value="{{ $position->id }}" @selected((int) old('position_id', $user->position_id) === $position->id)>{{ $position->name }}</option>
                        @endforeach
                    </select>
                    <x-input-error :messages="$errors->get('position_id')" />
                </div>
                <div class="uf-field">
                    <span class="uf-label uf-label--row">
                        <label for="user-role">{{ __('Rol') }}</label>
                        <x-help-tip :text="__('El rol define qué datos ve el usuario (por ejemplo, el responsable solo ve los clientes de su cartera). Al cambiarlo se cargan sus permisos por defecto en la matriz.')" />
                    </span>
                    <select id="user-role" name="role" class="pf-select" x-model="role" @change="applyDefaults()" :required="accountKind === 'platform'">
                        @foreach ($roles as $value => $label)
                            @continue($value === \App\Models\User::ROLE_ADMIN && ! $canAssignAdmin)
                            <option value="{{ $value }}">{{ $label }}</option>
                        @endforeach
                    </select>
                    <x-input-error :messages="$errors->get('role')" />
                </div>
                <div class="uf-field">
                    <label for="user-active" class="uf-label">{{ __('Estado') }}</label>
                    <select id="user-active" name="is_active" class="pf-select" :disabled="accountKind === 'field'">
                        <option value="1" @selected((string) old('is_active', (int) $user->is_active) === '1')>{{ __('Activo') }}</option>
                        <option value="0" @selected((string) old('is_active', (int) $user->is_active) === '0')>{{ __('Inactivo') }}</option>
                    </select>
                    <x-input-error :messages="$errors->get('is_active')" />
                </div>
            </div>
        </div>
    </section>

    {{-- Usuario de campo --}}
    <section class="uf-section" x-show="accountKind === 'field'" x-cloak>
        <div class="uf-section__head">
            <h3 class="uf-section__title">{{ __('Usuario de campo') }}</h3>
        </div>
        <input type="hidden" name="is_active" value="{{ (string) old('is_active', (int) $user->is_active) }}" :disabled="accountKind !== 'field'">
        <div class="uf-section__body">
            <div class="uf-field">
                <label for="field-email" class="uf-label">{{ __('Correo (usuario de ingreso)') }}</label>
                <input id="field-email" name="email" type="email" maxlength="255" value="{{ old('email', $user->email) }}" class="pf-input" :required="accountKind === 'field'" :disabled="accountKind !== 'field'">
                <x-input-error :messages="$errors->get('email')" />
            </div>
            <div class="uf-field">
                <label for="field-zone" class="uf-label">{{ __('Zona') }}</label>
                <input id="field-zone" name="zone" type="text" class="pf-input" value="{{ old('zone', $user->zone) }}">
                <x-input-error :messages="$errors->get('zone')" />
            </div>
            <div class="uf-field">
                <label for="field-owner" class="uf-label">{{ __('Responsable a cargo') }}</label>
                <select id="field-owner" name="field_owner_id" class="pf-select">
                    <option value="">{{ __('Seleccione') }}</option>
                    @foreach ($responsibles as $responsible)
                        <option value="{{ $responsible->id }}" @selected((int) old('field_owner_id', $user->field_owner_id) === $responsible->id)>{{ $responsibleLabel($responsible) }}</option>
                    @endforeach
                </select>
                @if ($responsibles->isEmpty())
                    <p class="uf-hint">{{ __('No hay usuarios activos que puedan ser responsables. Cree uno en Plataforma.') }}</p>
                @endif
                <x-input-error :messages="$errors->get('field_owner_id')" />
            </div>
            <div class="uf-field">
                <span class="uf-label">{{ __('Uso compartido') }}</span>
                <label class="uf-check">
                    <input type="checkbox" name="field_shared" value="1" class="sj-ui-check" x-model="fieldShared">
                    <span>{{ __('Compartir con otros responsables') }}</span>
                </label>
            </div>
            <div class="uf-field uf-field--wide" x-show="fieldShared" x-cloak>
                <span class="uf-label">{{ __('Responsables con los que se comparte') }}</span>
                <div class="uf-list">
                    <template x-for="responsible in responsibles" :key="responsible.id">
                        <label class="uf-check">
                            <input type="checkbox" class="sj-ui-check" name="field_responsible_ids[]" :value="responsible.id" :checked="sharedIds.includes(responsible.id)">
                            <span x-text="responsible.name"></span>
                        </label>
                    </template>
                </div>
            </div>
        </div>

        <div class="uf-subhead">
            <span>{{ __('Cuándo puede subir fotos') }}</span>
            <x-help-tip :text="__('Programe la frecuencia, el rango de días y el primer día de inicio. Desde esa fecha el sistema calcula solo los periodos siguientes. Al habilitarse se avisa por correo al responsable y al usuario de campo.')" />
        </div>
        <div class="uf-schedule">
            <input type="hidden" name="field_period_months" :value="periodMonths">
            <input type="hidden" name="field_day_start" :value="dayStart">
            <input type="hidden" name="field_day_end" :value="dayEnd">
            <input type="hidden" name="field_period_start" :value="periodStart">

            <div class="uf-schedule__buttons">
                <button type="button" class="uf-schedule__btn" @click="openSchedule('frequency')">
                    <span class="uf-label">{{ __('Frecuencia') }}</span>
                    <strong x-text="frequencyLabel()"></strong>
                    <span class="uf-hint" x-text="dayRangeLabel()"></span>
                </button>
                <button type="button" class="uf-schedule__btn" @click="openSchedule('calendar')">
                    <span class="uf-label">{{ __('Calendario') }}</span>
                    <strong x-text="periodStart ? formatDate(periodStart) : @js(__('Elegir fecha de inicio'))"></strong>
                    <span class="uf-hint">{{ __('Primer día de toma de fotos') }}</span>
                </button>
            </div>
            <p class="uf-summary" x-text="scheduleSummary()"></p>
            <x-input-error :messages="$errors->get('field_period_months')" />
            <x-input-error :messages="$errors->get('field_day_start')" />
            <x-input-error :messages="$errors->get('field_day_end')" />
            <x-input-error :messages="$errors->get('field_period_start')" />
        </div>

        <template x-teleport="body">
            <div class="pf pf-modal wd" x-show="scheduleOpen" x-cloak role="dialog" aria-modal="true" aria-labelledby="schedule-title" @keydown.escape.window="scheduleOpen = false">
                <div class="pf-modal__backdrop" @click="scheduleOpen = false"></div>
                <div class="pf pf-modal__dialog pf-modal__dialog--md">
                    <div class="pf-modal__header">
                        <h3 class="pf-modal__title" id="schedule-title">{{ __('Programar subida de fotos') }}</h3>
                        <button type="button" class="pf-modal__close" @click="scheduleOpen = false" aria-label="{{ __('Cerrar') }}">&times;</button>
                    </div>
                    <div class="pf-modal__body">
                        <div class="uf-modal-row" x-ref="frequencyRow">
                            <span class="uf-modal-row__label">{{ __('Frecuencia') }}</span>
                            <select class="pf-select uf-modal-row__control" x-model.number="periodMonths" aria-label="{{ __('Frecuencia') }}">
                                <option value="1">{{ __('Mensual') }}</option>
                                @for ($months = 2; $months <= \App\Support\FieldAccessSchedule::MAX_PERIOD_MONTHS; $months++)
                                    <option value="{{ $months }}">{{ __('Cada :n meses', ['n' => $months]) }}</option>
                                @endfor
                            </select>
                        </div>

                        <div class="uf-modal-row">
                            <span class="uf-modal-row__label">{{ __('Rango de días en el mes para subir las fotos') }}</span>
                            <span class="uf-inline">
                                <span>{{ __('Desde') }}</span>
                                <select class="pf-select uf-narrow" x-model.number="dayStart" @change="if (dayEnd < dayStart) dayEnd = dayStart" aria-label="{{ __('Desde el día') }}">
                                    <template x-for="day in 31" :key="'ds' + day"><option :value="day" x-text="day" :selected="day === dayStart"></option></template>
                                </select>
                                <span>{{ __('hasta') }}</span>
                                <select class="pf-select uf-narrow" x-model.number="dayEnd" @change="if (dayEnd < dayStart) dayStart = dayEnd" aria-label="{{ __('Hasta el día') }}">
                                    <template x-for="day in 31" :key="'de' + day"><option :value="day" x-text="day" :selected="day === dayEnd"></option></template>
                                </select>
                            </span>
                        </div>

                        <div class="uf-calendar" x-ref="calendarBlock">
                            <div class="uf-calendar__head">
                                <span class="uf-modal-row__label">{{ __('Primer día de inicio de la toma de fotos') }}</span>
                                <span class="uf-calendar__nav">
                                    <button type="button" class="pf-btn" @click="shiftMonth(-1)" aria-label="{{ __('Mes anterior') }}">&lsaquo;</button>
                                    <strong x-text="monthNames[calMonth] + ' ' + calYear"></strong>
                                    <button type="button" class="pf-btn" @click="shiftMonth(1)" aria-label="{{ __('Mes siguiente') }}">&rsaquo;</button>
                                </span>
                            </div>
                            <div class="uf-calendar__grid" role="grid">
                                <template x-for="name in weekdayNames" :key="'wd' + name"><span class="uf-calendar__dow" x-text="name"></span></template>
                                <template x-for="(cell, index) in calendarCells()" :key="'c' + index">
                                    <button
                                        type="button"
                                        class="uf-calendar__day"
                                        :class="{ 'is-empty': cell === null, 'is-selected': cell !== null && isSelectedDay(cell), 'is-window': cell !== null && isWindowDay(cell), 'is-today': cell !== null && isToday(cell) }"
                                        :disabled="cell === null"
                                        @click="cell !== null && pickDay(cell)"
                                        x-text="cell === null ? '' : cell"
                                    ></button>
                                </template>
                            </div>
                            <p class="uf-hint">{{ __('Los días sombreados son los que se habilitan en los periodos que le tocan.') }}</p>
                        </div>

                        <div class="uf-upcoming">
                            <span class="uf-modal-row__label">{{ __('Próximos periodos') }}</span>
                            <template x-if="periodStart">
                                <ul>
                                    <template x-for="(window, index) in upcomingWindows(4)" :key="'u' + index">
                                        <li x-text="window"></li>
                                    </template>
                                </ul>
                            </template>
                            <p class="uf-hint" x-show="!periodStart">{{ __('Elija la fecha de inicio para calcular los periodos.') }}</p>
                        </div>
                    </div>
                    <div class="pf-modal__footer">
                        <span class="pf-modal__note" x-text="scheduleSummary()"></span>
                        <span class="pf-modal__actions">
                            <button type="button" class="pf-btn pf-btn--primary" @click="scheduleOpen = false">{{ __('Listo') }}</button>
                        </span>
                    </div>
                </div>
            </div>
        </template>    </section>

    <div x-show="accountKind === 'platform'">
        <section class="uf-section">
            <div class="uf-section__head">
                <button type="button" class="uf-toggle" x-show="role !== 'ADMIN'" x-on:click="clientsOpen = !clientsOpen" x-bind:aria-expanded="clientsOpen.toString()">
                    <span class="sj-catalog__chevron" x-bind:class="clientsOpen && 'is-open'" aria-hidden="true"></span>
                    <span class="uf-section__title">{{ __('Clientes (cartera)') }}</span>
                    <span class="uf-hint" x-text="picked.length + ' {{ __('seleccionados') }}'"></span>
                </button>
                <h3 class="uf-section__title" x-show="role === 'ADMIN'">{{ __('Clientes (cartera)') }}</h3>
                <x-help-tip :text="__('Clientes cuyas armas, puestos y trabajadores puede ver y operar el usuario. El administrador ve todos.')" />
            </div>
            <div x-show="role === 'ADMIN'" class="uf-note">{{ __('El administrador tiene acceso a todos los clientes.') }}</div>
            <div x-show="role !== 'ADMIN' && clientsOpen" x-cloak class="uf-clients">
                <input type="search" x-model="clientQuery" class="pf-input" placeholder="{{ __('Filtrar clientes…') }}" aria-label="{{ __('Filtrar clientes') }}">
                <template x-for="id in picked" :key="'picked-' + id">
                    <input type="hidden" name="client_ids[]" :value="id">
                </template>
                <div class="uf-list uf-list--tall">
                    <template x-for="client in filteredClients" :key="client.id">
                        <label class="uf-check">
                            <input type="checkbox" class="sj-ui-check rounded" :value="client.id" :checked="picked.includes(client.id)" @change="toggleClient(client.id)">
                            <span x-text="client.name"></span>
                        </label>
                    </template>
                    <p x-show="filteredClients.length === 0" class="uf-hint">{{ __('Sin coincidencias.') }}</p>
                </div>
                <x-input-error :messages="$errors->get('client_ids')" />
            </div>
        </section>

        <section class="uf-section">
            <div class="uf-section__head">
                <h3 class="uf-section__title">{{ __('Permisos por módulo') }}</h3>
                <span class="uf-section__actions">
                    <x-help-tip :text="__('Nada: no ve el módulo. Ver: consulta sin modificar. Gestionar: puede crear, editar y eliminar.')" />
                    <button type="button" class="pf-link" x-show="role !== 'ADMIN'" @click="applyDefaults()">{{ __('Restablecer según el rol') }}</button>
                </span>
            </div>
            <div x-show="role === 'ADMIN'" class="uf-note">{{ __('El administrador tiene acceso total a todos los módulos.') }}</div>
            <div x-show="role !== 'ADMIN'" class="uf-grants-wrap">
                <table class="uf-grants">
                    <thead>
                        <tr>
                            <th>{{ __('Módulo') }}</th>
                            <th>{{ __('Vista') }}</th>
                            @foreach ($levelLabels as $label)
                                <th class="uf-grants__level">{{ $label }}</th>
                            @endforeach
                            <th class="uf-grants__level">{{ __('Ayuda') }}</th>
                        </tr>
                    </thead>
                    <tbody>
                        @foreach ($modules as $key => $module)
                            <tr>
                                <td>{{ $module['group'] }}</td>
                                <td>{{ $module['label'] }}</td>
                                @foreach (array_keys($levelLabels) as $level)
                                    <td class="uf-grants__level">
                                        <input type="radio" name="grants[{{ $key }}]" value="{{ $level }}" class="sj-ui-check" x-model="levels['{{ $key }}']" aria-label="{{ $module['label'] }}: {{ $levelLabels[$level] }}">
                                    </td>
                                @endforeach
                                <td class="uf-grants__level">
                                    <x-help-tip :text="$module['hint']" />
                                </td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>
            <x-input-error :messages="$errors->get('grants')" />
        </section>
    </div>
</div>
@once
    @push('scripts')
        <script>
            window.userPortrait = function (initial) {
                return {
                    preview: initial || '',
                    cameraOpen: false,
                    cameraError: '',
                    stream: null,
                    useFile(event) {
                        const file = event.target.files && event.target.files[0];
                        if (!file) {
                            return;
                        }
                        if (this.preview && this.preview.startsWith('blob:')) {
                            URL.revokeObjectURL(this.preview);
                        }
                        this.preview = URL.createObjectURL(file);
                    },
                    async openCamera() {
                        this.cameraError = '';
                        this.cameraOpen = true;
                        try {
                            this.stream = await navigator.mediaDevices.getUserMedia({ video: { facingMode: 'user' }, audio: false });
                            this.$refs.video.srcObject = this.stream;
                        } catch (e) {
                            this.cameraError = @js(__('No se pudo abrir la cámara. Elija una foto desde el recuadro.'));
                        }
                    },
                    closeCamera() {
                        if (this.stream) {
                            this.stream.getTracks().forEach((track) => track.stop());
                            this.stream = null;
                        }
                        this.cameraOpen = false;
                    },
                    capture() {
                        const video = this.$refs.video;
                        const canvas = this.$refs.canvas;
                        if (!video.videoWidth) {
                            return;
                        }
                        canvas.width = video.videoWidth;
                        canvas.height = video.videoHeight;
                        canvas.getContext('2d').drawImage(video, 0, 0);
                        canvas.toBlob((blob) => {
                            if (!blob) {
                                return;
                            }
                            const file = new File([blob], 'selfie.jpg', { type: 'image/jpeg' });
                            const transfer = new DataTransfer();
                            transfer.items.add(file);
                            this.$refs.file.files = transfer.files;
                            if (this.preview && this.preview.startsWith('blob:')) {
                                URL.revokeObjectURL(this.preview);
                            }
                            this.preview = URL.createObjectURL(blob);
                            this.closeCamera();
                        }, 'image/jpeg', 0.9);
                    },
                };
            };

            window.userAccessForm = function () {
                const cfg = JSON.parse(document.getElementById('user-form-config').textContent);

                return {
                    role: cfg.role,
                    accountKind: cfg.accountKind || 'platform',
                    fieldShared: !!cfg.fieldShared,
                    responsibles: cfg.responsibles || [],
                    sharedIds: cfg.sharedIds || [],
                    dayStart: cfg.dayStart || 1,
                    dayEnd: cfg.dayEnd || 5,
                    periodMonths: cfg.periodMonths || 1,
                    periodStart: (cfg.periodStart || '').length === 7 ? cfg.periodStart + '-01' : (cfg.periodStart || ''),
                    scheduleOpen: false,
                    calYear: 0,
                    calMonth: 0,
                    monthNames: ['Enero', 'Febrero', 'Marzo', 'Abril', 'Mayo', 'Junio', 'Julio', 'Agosto', 'Septiembre', 'Octubre', 'Noviembre', 'Diciembre'],
                    weekdayNames: ['L', 'M', 'X', 'J', 'V', 'S', 'D'],
                    init() {
                        const base = this.parseDate(this.periodStart) || new Date();
                        this.calYear = base.getFullYear();
                        this.calMonth = base.getMonth();
                    },
                    parseDate(value) {
                        const match = /^(\d{4})-(\d{2})-(\d{2})$/.exec(value || '');

                        return match ? new Date(Number(match[1]), Number(match[2]) - 1, Number(match[3])) : null;
                    },
                    pad(number) {
                        return String(number).padStart(2, '0');
                    },
                    toIso(date) {
                        return date.getFullYear() + '-' + this.pad(date.getMonth() + 1) + '-' + this.pad(date.getDate());
                    },
                    formatDate(value) {
                        const date = this.parseDate(value);

                        return date ? this.pad(date.getDate()) + '/' + this.pad(date.getMonth() + 1) + '/' + date.getFullYear() : '';
                    },
                    openSchedule(focus) {
                        this.scheduleOpen = true;
                        this.$nextTick(() => {
                            const target = focus === 'calendar' ? this.$refs.calendarBlock : this.$refs.frequencyRow;
                            if (target && target.scrollIntoView) {
                                target.scrollIntoView({ block: 'nearest' });
                            }
                        });
                    },
                    frequencyLabel() {
                        return this.periodMonths === 1 ? 'Mensual' : 'Cada ' + this.periodMonths + ' meses';
                    },
                    dayRangeLabel() {
                        return 'Días ' + this.dayStart + ' a ' + this.dayEnd + ' del mes';
                    },
                    scheduleSummary() {
                        const base = this.frequencyLabel() + ', del día ' + this.dayStart + ' al día ' + this.dayEnd + '.';

                        return this.periodStart ? base + ' Inicia el ' + this.formatDate(this.periodStart) + '.' : base + ' Sin fecha de inicio.';
                    },
                    shiftMonth(step) {
                        const date = new Date(this.calYear, this.calMonth + step, 1);
                        this.calYear = date.getFullYear();
                        this.calMonth = date.getMonth();
                    },
                    daysInMonth(year, month) {
                        return new Date(year, month + 1, 0).getDate();
                    },
                    calendarCells() {
                        const offset = (new Date(this.calYear, this.calMonth, 1).getDay() + 6) % 7;
                        const cells = Array(offset).fill(null);
                        for (let day = 1; day <= this.daysInMonth(this.calYear, this.calMonth); day++) {
                            cells.push(day);
                        }

                        return cells;
                    },
                    pickDay(day) {
                        this.periodStart = this.toIso(new Date(this.calYear, this.calMonth, day));
                    },
                    isSelectedDay(day) {
                        return this.periodStart === this.toIso(new Date(this.calYear, this.calMonth, day));
                    },
                    isToday(day) {
                        return this.toIso(new Date()) === this.toIso(new Date(this.calYear, this.calMonth, day));
                    },
                    monthIsDue(year, month) {
                        const start = this.parseDate(this.periodStart);
                        if (!start || this.periodMonths <= 1) {
                            return true;
                        }
                        const distance = (year - start.getFullYear()) * 12 + (month - start.getMonth());

                        return ((distance % this.periodMonths) + this.periodMonths) % this.periodMonths === 0;
                    },
                    windowFor(year, month) {
                        const last = this.daysInMonth(year, month);
                        let from = new Date(year, month, Math.min(this.dayStart, last));
                        const to = new Date(year, month, Math.min(this.dayEnd, last));
                        const start = this.parseDate(this.periodStart);
                        if (start && from < start && start.getFullYear() === year && start.getMonth() === month) {
                            from = start;
                        }

                        return { from, to };
                    },
                    isWindowDay(day) {
                        if (!this.monthIsDue(this.calYear, this.calMonth)) {
                            return false;
                        }
                        const { from, to } = this.windowFor(this.calYear, this.calMonth);
                        const date = new Date(this.calYear, this.calMonth, day);
                        const start = this.parseDate(this.periodStart);

                        return date >= from && date <= to && (!start || date >= start);
                    },
                    upcomingWindows(count) {
                        const start = this.parseDate(this.periodStart);
                        if (!start) {
                            return [];
                        }
                        const result = [];
                        for (let step = 0; step < 240 && result.length < count; step++) {
                            const month = new Date(start.getFullYear(), start.getMonth() + step, 1);
                            if (!this.monthIsDue(month.getFullYear(), month.getMonth())) {
                                continue;
                            }
                            const { from, to } = this.windowFor(month.getFullYear(), month.getMonth());
                            if (to < from || to < start) {
                                continue;
                            }
                            result.push('Del ' + this.formatDate(this.toIso(from)) + ' al ' + this.formatDate(this.toIso(to)));
                        }

                        return result;
                    },                    levels: { ...cfg.levels },
                    clients: cfg.clients,
                    picked: cfg.picked,
                    clientsOpen: cfg.picked.length > 0,
                    clientQuery: '',
                    get filteredClients() {
                        const query = this.clientQuery.trim().toLowerCase();

                        return query ? this.clients.filter((client) => client.name.toLowerCase().includes(query)) : this.clients;
                    },
                    toggleClient(id) {
                        this.picked = this.picked.includes(id) ? this.picked.filter((item) => item !== id) : [...this.picked, id];
                    },
                    applyDefaults() {
                        this.levels = { ...(cfg.defaults[this.role] || {}) };
                    },
                };
            };
        </script>
    @endpush
@endonce
