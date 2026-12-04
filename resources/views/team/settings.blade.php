<x-layout title="Správa kina" description="Nastavenia týždňa, absencií a prevádzky tvojho kina.">
    <div class="container mx-auto px-4 py-8 max-w-3xl">
        <div class="flex flex-col gap-6">

            <x-page-header
                icon="fa-sliders"
                :title="'Správa kina – '.$team->name"
                subtitle="Konfigurácia parametrov týždňa, absencií a nastavení prevádzky"
            />

            <!-- Form Card -->
            <div class="bg-neutral-900 rounded-lg border border-neutral-800 shadow-sm p-6 sm:p-8">
                @if(session('message'))
                    <div class="mb-6 rounded-xl bg-emerald-500/10 border border-emerald-500/30 p-4 text-xs font-semibold text-emerald-400 flex items-center gap-2">
                        <i class="fa-solid fa-circle-check text-sm"></i>
                        {{ session('message') }}
                    </div>
                @endif

                @if(! $canEdit)
                    <div class="mb-6 rounded-xl bg-amber-500/10 border border-amber-500/30 p-4 text-xs font-semibold text-amber-400 flex items-center gap-2">
                        <i class="fa-solid fa-lock text-sm"></i>
                        Máš iba práva na zobrazenie nastavení. Polia sú vo forme iba na čítanie.
                    </div>
                @endif

                <form action="{{ route('team.settings.update') }}" method="POST" class="space-y-6">
                    @csrf
                    @method('PUT')

                    <x-error-summary />

                    <!-- Cinema Name -->
                    <x-form-input
                        type="text"
                        name="name"
                        label="Názov kina / prevádzky"
                        placeholder="Kino Žilina"
                        :value="old('name', $team->name)"
                        icon="fa-building-user"
                        :disabled="!$canEdit"
                        required
                    />

                    <div class="my-6 border-t border-neutral-800"></div>

                    <div class="space-y-4">
                        <h2 class="text-base font-semibold text-neutral-100 flex items-center gap-2">
                            <i class="fa-solid fa-calendar-week text-xs text-neutral-400" aria-hidden="true"></i>
                            Plánovanie a&nbsp;týždne
                        </h2>

                        <div class="grid grid-cols-1 sm:grid-cols-2 gap-5">
                            <!-- Week Start Day -->
                            <div>
                                <label for="week_start_day" class="block mb-2 text-sm font-medium text-neutral-300">Začiatok týždňa</label>
                                <div class="relative">
                                    <div class="absolute inset-y-0 left-0 flex items-center pl-3.5 pointer-events-none text-neutral-400">
                                        <i class="fa-solid fa-play"></i>
                                    </div>
                                    <select
                                        name="week_start_day"
                                        id="week_start_day"
                                        aria-describedby="week_start_day-hint @error('week_start_day') week_start_day-error @enderror"
                                        @error('week_start_day') aria-invalid="true" @enderror
                                        @disabled(! $canEdit)
                                        required
                                        class="w-full min-h-12 px-4 py-3 pl-11 rounded-xl bg-neutral-900 border border-neutral-500 text-white placeholder-neutral-400 transition-all duration-200 text-base sm:text-sm focus:outline-none focus:border-brand-500 hover:border-neutral-400 appearance-none cursor-pointer disabled:opacity-60 disabled:cursor-not-allowed"
                                    >
                                        @foreach($weekDays as $dayValue => $dayName)
                                            <option value="{{ $dayValue }}" @selected(old('week_start_day', $settings->week_start_day) == $dayValue)>
                                                {{ $dayName }}
                                            </option>
                                        @endforeach
                                    </select>
                                    <div class="absolute inset-y-0 right-0 flex items-center pr-4 pointer-events-none text-neutral-400">
                                        <i class="fa-solid fa-chevron-down text-xs"></i>
                                    </div>
                                </div>
                                <p id="week_start_day-hint" class="text-xs text-neutral-400 mt-1">Deň, ktorým sa začína nový pracovný týždeň.</p>
                                @error('week_start_day')
                                    <p id="week_start_day-error" class="text-rose-400 text-sm mt-1">{{ $message }}</p>
                                @enderror
                            </div>

                            <!-- Lookahead Weeks -->
                            <div>
                                <x-form-input
                                    type="number"
                                    name="week_lookahead"
                                    label="Počet týždňov dopredu"
                                    placeholder="5"
                                    :value="old('week_lookahead', $settings->week_lookahead)"
                                    icon="fa-forward-step"
                                    min="1"
                                    max="52"
                                    :disabled="!$canEdit"
                                    required
                                />
                                <p class="text-xs text-neutral-400 mt-1">Koľko týždňov dopredu sa dá v&nbsp;kalendári pozerať a&nbsp;zapisovať.</p>
                            </div>
                        </div>
                    </div>


                    <div class="my-6 border-t border-neutral-800"></div>

                    <div class="space-y-4">
                        <h2 class="text-base font-semibold text-neutral-100 flex items-center gap-2">
                            <i class="fa-solid fa-user-clock text-xs text-neutral-400" aria-hidden="true"></i>
                            Absencie a&nbsp;uzávierky
                        </h2>

                        <div class="grid grid-cols-1 sm:grid-cols-2 gap-5">
                            <!-- Absence Deadline Days -->
                            <div>
                                <x-form-input
                                    type="number"
                                    name="absence_deadline_days"
                                    label="Uzávierka absencií (dni)"
                                    placeholder="2"
                                    :value="old('absence_deadline_days', $settings->absence_deadline_days)"
                                    icon="fa-hourglass-half"
                                    min="0"
                                    max="30"
                                    :disabled="!$canEdit"
                                    required
                                />
                                <p class="text-xs text-neutral-400 mt-1">Koľko dní vopred musia brigádnici nahlásiť absenciu. Manažérov sa to netýka.</p>
                            </div>

                            <!-- Stale Absence Deletion Window Days -->
                            <div>
                                <x-form-input
                                    type="number"
                                    name="stale_absence_deletion_days"
                                    label="Vymazanie skončenej absencie (dni)"
                                    placeholder="30"
                                    :value="old('stale_absence_deletion_days', $team->staleAbsenceDeletionDays())"
                                    icon="fa-trash-can"
                                    min="0"
                                    max="365"
                                    :disabled="!$canEdit"
                                    required
                                />
                                <p class="text-xs text-neutral-400 mt-1">Po koľkých dňoch si brigádnik môže vymazať skončenú absenciu. 0 = hneď.</p>
                            </div>

                        </div>


                    </div>

                    @if($hasRozpis)
                        <div class="my-6 border-t border-neutral-800"></div>

                        <div class="space-y-4">
                            <h2 class="text-base font-semibold text-neutral-100 flex items-center gap-2">
                                <i class="fa-solid fa-scale-balanced text-xs text-neutral-400" aria-hidden="true"></i>
                                Spravodlivosť rozpisu
                            </h2>

                            <p class="text-xs text-neutral-400">
                                Koľko „váži“ odpracovaný deň. Vyššia váha = deň, na ktorý sa málokto hlási
                                dobrovoľne – kto ho odpracuje, má to započítané viac. Nižšia váha ako
                                <strong>1,0</strong> = deň, o&nbsp;ktorý je záujem (typicky víkend) – ten sa počíta za menej,
                                lebo ho netreba nikomu nanútiť.
                                Ako <strong>neobľúbený</strong> sa označí deň s&nbsp;váhou nad priemerom týždňa: v&nbsp;ňom sa
                                zoznam nezaradených zoradí podľa toho, kto takých dní odrobil najmenej – ten je na rade.
                                Ako <strong>obľúbený</strong> sa označí deň s&nbsp;váhou pod 1,0: v&nbsp;ňom sa zoradí podľa zásluh,
                                teda kto pre kino odrobil najviac dní a&nbsp;najviac tých neobľúbených. Pri menách sa v&nbsp;oboch
                                prípadoch zobrazí príslušné číslo, vyššie je vždy vyššie v&nbsp;poradí. Ak sú všetky váhy
                                rovnaké, neoznačí sa žiadny deň.
                            </p>

                            <div class="grid grid-cols-2 gap-3 sm:grid-cols-4 lg:grid-cols-7">
                                @foreach($fairnessDays as $day)
                                    <div>
                                        <label for="fairness_day_weights_{{ $day['index'] }}" class="mb-2 block text-xs font-semibold uppercase tracking-wider text-neutral-400">
                                            {{ $day['short'] }}
                                        </label>
                                        <input
                                            type="number"
                                            step="0.1"
                                            min="0.1"
                                            max="10"
                                            name="fairness_day_weights[{{ $day['index'] }}]"
                                            id="fairness_day_weights_{{ $day['index'] }}"
                                            value="{{ old('fairness_day_weights.'.$day['index'], $day['weight']) }}"
                                            @disabled(! $canEdit)
                                            required
                                            title="{{ $day['name'] }}"
                                            placeholder="1.0"
                                            class="w-full rounded-xl border border-neutral-700 bg-neutral-900 px-3 py-3 text-sm text-white transition hover:border-neutral-700 focus:border-brand-500 focus:outline-none focus:ring-2 focus:ring-brand-500/60 disabled:cursor-not-allowed disabled:opacity-60"
                                        >
                                        @error('fairness_day_weights.'.$day['index'])
                                            <p class="mt-1 text-xs text-rose-400">{{ $message }}</p>
                                        @enderror
                                    </div>
                                @endforeach
                            </div>

                            @error('fairness_day_weights')
                                <p class="text-xs text-rose-400">{{ $message }}</p>
                            @enderror

                            <div class="grid grid-cols-1 gap-5 sm:grid-cols-2">
                                <div>
                                    <x-form-input
                                        type="number"
                                        name="fairness_window_weeks"
                                        label="Obdobie hodnotenia (týždne dozadu)"
                                        placeholder="12"
                                        :value="old('fairness_window_weeks', $fairnessWindowWeeks)"
                                        icon="fa-clock-rotate-left"
                                        min="1"
                                        max="52"
                                        :disabled="!$canEdit"
                                        required
                                    />
                                    <p class="text-xs text-neutral-400 mt-1">Ako ďaleko do minulosti sa počítajú odpracované dni.</p>
                                </div>

                                <div>
                                    <x-form-input
                                        type="number"
                                        step="0.1"
                                        name="holiday_weight"
                                        label="Váha sviatku"
                                        placeholder="1.6"
                                        :value="old('holiday_weight', $holidayWeight)"
                                        icon="fa-star"
                                        min="0.1"
                                        max="10"
                                        :disabled="!$canEdit"
                                        required
                                    />
                                    <p class="text-xs text-neutral-400 mt-1">
                                        Váha slovenského štátneho sviatku – platí namiesto váhy jeho dňa v&nbsp;týždni,
                                        nech vyjde na ktorýkoľvek deň.
                                    </p>
                                </div>
                            </div>
                        </div>

                        <div class="my-6 border-t border-neutral-800"></div>

                        <div class="space-y-4" x-data="quickTimesEditor(@js($quickTimes))">
                            <h2 class="text-base font-semibold text-neutral-100 flex items-center gap-2">
                                <i class="fa-solid fa-clock text-xs text-neutral-400" aria-hidden="true"></i>
                                Časy nástupu
                            </h2>
                            <p class="text-xs text-neutral-400">
                                Rýchle tlačidlá pri zadávaní času nástupu v&nbsp;rozpise, aby si nemusel čas vždy vypisovať ručne.
                            </p>

                            <table class="w-full text-sm text-left text-neutral-300">
                                <tbody class="divide-y divide-neutral-800">
                                    <template x-for="(time, index) in times" :key="time">
                                        <tr>
                                            <td class="py-2 font-semibold tabular-nums text-white" x-text="time"></td>
                                            <td class="py-2 text-right">
                                                <input type="hidden" name="quick_times[]" :value="time">
                                                @if($canEdit)
                                                    <button type="button" @click="remove(index)" title="Odstrániť čas" aria-label="Odstrániť čas"
                                                            class="inline-flex h-7 w-7 items-center justify-center rounded-lg border border-rose-500/30 bg-rose-500/10 text-rose-300 transition hover:bg-rose-500/20">
                                                        <i class="fa-solid fa-trash text-[0.65rem]" aria-hidden="true"></i>
                                                    </button>
                                                @endif
                                            </td>
                                        </tr>
                                    </template>
                                    <tr x-show="times.length === 0">
                                        <td colspan="2" class="py-3 text-center text-neutral-400">Žiadne časy – použijú sa predvolené.</td>
                                    </tr>
                                </tbody>
                            </table>

                            @if($canEdit)
                                <div class="flex items-center gap-2">
                                    <input x-ref="newTimeInput" type="text" readonly placeholder="čas" aria-label="Nový čas nástupu"
                                           class="w-24 cursor-pointer rounded-xl border border-neutral-700 bg-neutral-900 px-3 py-2 text-center text-sm tabular-nums text-white focus:border-brand-500 focus:outline-none focus:ring-2 focus:ring-brand-500/60">
                                    <button type="button" @click="add()"
                                            class="inline-flex items-center gap-2 rounded-lg border border-neutral-700 bg-neutral-800 px-4 py-2 text-sm font-semibold text-white transition hover:border-brand-500/50">
                                        <i class="fa-solid fa-plus text-xs text-brand-400" aria-hidden="true"></i> Pridať
                                    </button>
                                </div>
                            @endif

                            @error('quick_times') <p class="text-xs text-rose-400">{{ $message }}</p> @enderror
                            @error('quick_times.*') <p class="text-xs text-rose-400">{{ $message }}</p> @enderror
                        </div>
                    @endif

                    @if($canEdit)
                        <div class="pt-4 flex justify-end">
                            <x-submit-button busy-label="Ukladám…" class="sm:w-auto">
                                <i class="fa-solid fa-floppy-disk mr-2 text-xs" aria-hidden="true"></i>Uložiť nastavenia
                            </x-submit-button>
                        </div>
                    @endif
                </form>
            </div>

            <section class="bg-neutral-900 rounded-lg border border-neutral-800 shadow-sm p-6 sm:p-8" aria-labelledby="occupancy-heading">
                <h2 id="occupancy-heading" class="text-base font-semibold text-neutral-100 flex items-center gap-2">
                    <i class="fa-solid fa-chart-column text-xs text-neutral-400" aria-hidden="true"></i>
                    Obsadenosť podľa dňa v&nbsp;týždni
                </h2>

                @if($occupancyMembers > 0)
                    <p class="mt-1 text-sm text-neutral-400">
                        Priemerný podiel z&nbsp;{{ $occupancyMembersLabel }} kina zapísaných v&nbsp;daný deň za posledných {{ $occupancyWeeks }}&nbsp;týždňov.
                    </p>

                    <div class="mt-5 h-48 sm:h-56 w-full min-w-0 relative">
                        <canvas data-rate-chart='@json($occupancyChart)' role="img" aria-label="Graf obsadenosti podľa dňa v týždni. Rovnaké čísla sú v prehľade pod grafom."></canvas>
                    </div>

                    <dl class="mt-4 grid grid-cols-7 gap-1 sm:gap-2 text-center">
                        @foreach($occupancy as $day)
                            <div class="rounded-lg border border-neutral-800 bg-neutral-950/60 p-1.5 sm:p-2.5 min-w-0">
                                <dt class="text-[11px] sm:text-xs font-medium text-neutral-400">
                                    <abbr title="{{ $day['name'] }}" class="no-underline">{{ $day['short'] }}</abbr>
                                </dt>
                                <dd class="mt-0.5 text-sm font-semibold text-neutral-100 tabular-nums">{{ $day['label'] }}</dd>
                            </div>
                        @endforeach
                    </dl>
                @else
                    <p class="mt-1 text-sm text-neutral-400">Zatiaľ tu nie sú žiadni schválení členovia.</p>
                @endif
            </section>

            <livewire:member-signup-ranking />

        </div>
    </div>
</x-layout>
