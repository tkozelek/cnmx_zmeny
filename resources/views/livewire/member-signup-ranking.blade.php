<div>
    @if($allowed)
        <section class="bg-neutral-900 rounded-lg border border-neutral-800 shadow-sm p-6 sm:p-8" aria-labelledby="ranking-heading">
            <h2 id="ranking-heading" class="text-base font-semibold text-neutral-100 flex items-center gap-2">
                <i class="fa-solid fa-ranking-star text-xs text-neutral-400" aria-hidden="true"></i>
                Najčastejšie zapísaní
            </h2>
            <p class="mt-1 text-sm text-neutral-400">Kto sa zapísal na najviac dní vo&nbsp;zvolenom období.</p>

            {{-- Period filter: presets and a custom range --}}
            <div class="mt-5 flex flex-col gap-3 lg:flex-row lg:items-center lg:justify-between">
                <div class="grid grid-cols-2 gap-2 sm:grid-cols-4 lg:flex" role="group" aria-label="Obdobie">
                    @foreach($presets as $preset)
                        <button type="button"
                                wire:click="setPreset('{{ $preset['key'] }}')"
                                aria-pressed="{{ $preset['active'] ? 'true' : 'false' }}"
                                @class([
                                    'flex h-11 items-center justify-center rounded-lg border px-4 text-sm font-semibold transition-colors duration-150 active:scale-[0.96]',
                                    'border-brand-400 bg-brand-500/15 text-white' => $preset['active'],
                                    'border-neutral-700 bg-neutral-800 text-neutral-300 hover:border-neutral-500' => ! $preset['active'],
                                ])>
                            {{ $preset['label'] }}
                        </button>
                    @endforeach
                </div>

                <div x-data="signupRangePicker(@js($pickerMax))" class="relative min-w-0">
                    <button type="button"
                            x-ref="triggerButton"
                            @click="open()"
                            aria-haspopup="dialog"
                            :aria-expanded="isOpen.toString()"
                            @class([
                                'flex h-11 w-full items-center justify-between gap-3 rounded-lg border px-4 text-sm font-semibold text-neutral-100 transition-colors duration-150 active:scale-[0.96] lg:w-auto',
                                'border-brand-400 bg-brand-500/15 text-white' => $isCustomRange,
                                'border-neutral-700 bg-neutral-900 hover:border-neutral-500' => ! $isCustomRange,
                            ])>
                        <span class="flex min-w-0 items-center gap-2.5">
                            <i class="fa-regular fa-calendar text-neutral-400 shrink-0" aria-hidden="true"></i>
                            <span class="sr-only">Zvolené obdobie:</span>
                            <span class="truncate tabular-nums">{{ $rangeLabel }}</span>
                        </span>
                        <i class="fa-solid fa-chevron-down text-[10px] text-neutral-400 shrink-0" aria-hidden="true"></i>
                    </button>

                    {{-- flatpickr's anchor only - the button above is the control. --}}
                    <div wire:ignore>
                        <input x-ref="pickerInput" type="text" class="sr-only" tabindex="-1" aria-hidden="true">
                    </div>
                </div>
            </div>

            <div wire:loading.class="opacity-60" wire:target="setPreset,setRange" class="transition-opacity duration-150">
                <p class="mt-3 text-xs text-neutral-400">Obdobie má {{ $rangeDays }}.</p>

                <dl class="mt-4 grid grid-cols-3 gap-2 sm:gap-3">
                    @foreach($stats as $stat)
                        <div class="min-w-0 rounded-lg border border-neutral-800 bg-neutral-950/60 p-2.5 sm:p-3.5">
                            <dt class="text-[11px] sm:text-xs font-medium text-neutral-400 text-balance">{{ $stat['label'] }}</dt>
                            <dd class="mt-1 text-lg sm:text-2xl font-semibold text-neutral-100 tabular-nums">{{ $stat['value'] }}</dd>
                        </div>
                    @endforeach
                </dl>

                @if(count($rows) > 0)
                    <ol class="mt-5 space-y-0.5" aria-label="Poradie podľa počtu dní">
                        @foreach($rows as $row)
                            <li wire:key="ranking-{{ $row['id'] }}" @class([
                                'grid grid-cols-[1.5rem_minmax(0,1fr)_auto] items-baseline gap-x-3 rounded-lg px-2 py-2 transition-colors duration-150',
                                'bg-neutral-800/40' => $row['isViewer'],
                            ])>
                                <span class="text-right text-xs font-medium text-neutral-400 tabular-nums">{{ $row['rank'] }}.</span>
                                <div class="min-w-0">
                                    <p class="truncate text-sm {{ $row['isViewer'] ? 'font-semibold text-white' : 'text-neutral-200' }}">
                                        {{ $row['name'] }}@if($row['isViewer']) <span class="font-normal text-neutral-400">(ja)</span>@endif
                                    </p>
                                    <div class="mt-1.5 h-2 rounded-full bg-neutral-800" aria-hidden="true">
                                        <div class="h-full rounded-full bg-brand-500/85 transition-[width] duration-300 ease-out" style="width: {{ $row['share'] }}%"></div>
                                    </div>
                                </div>
                                <span class="text-sm font-semibold text-neutral-200 tabular-nums">{{ $row['daysLabel'] }}</span>
                            </li>
                        @endforeach
                    </ol>

                    @if($canToggle)
                        <button type="button" wire:click="toggleShowAll" class="mt-3 flex h-11 w-full items-center justify-center rounded-lg border border-neutral-700 bg-neutral-800 text-sm font-semibold text-neutral-300 transition-colors duration-150 hover:border-neutral-500 active:scale-[0.96]">
                            {{ $toggleLabel }}
                        </button>
                    @endif
                @else
                    <p class="mt-5 rounded-lg border border-dashed border-neutral-700 px-4 py-6 text-center text-sm text-neutral-400">
                        V&nbsp;tomto období sa nikto nezapísal.
                    </p>
                @endif

                @if($hasIdle)
                    <details class="group mt-4 rounded-lg border border-neutral-800 bg-neutral-950/60">
                        <summary class="flex min-h-11 cursor-pointer list-none items-center justify-between gap-3 px-3.5 text-sm text-neutral-300 [&::-webkit-details-marker]:hidden">
                            {{ $idleSummary }}
                            <i class="fa-solid fa-chevron-down text-[10px] text-neutral-400 transition-transform duration-150 group-open:rotate-180" aria-hidden="true"></i>
                        </summary>
                        <p class="px-3.5 pb-3 text-sm text-neutral-400 text-pretty">{{ $idleNames }}</p>
                    </details>
                @endif
            </div>
        </section>
    @endif
</div>
