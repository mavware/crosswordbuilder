{{--
    On-screen keyboard for touch devices. Hidden on devices with a fine pointer
    (mouse / trackpad) where the physical keyboard is the better experience.
    Lives inside the crosswordSolver Alpine scope, so it can call typeCharacter,
    pressBackspace, and toggleDirection directly. The bottom-left key flips
    between the QWERTY layout and a digits/symbols layout.
--}}
{{-- Reserve space below the solver so the fixed virtual keyboard never
     covers the bottom clues or post-solve sections when scrolled down. --}}
<div
    x-ref="virtualKeyboardSpacer"
    class="pointer-coarse:block hidden shrink-0"
    :class="virtualKeyboardHeight > 0 ? '' : 'h-52'"
    :style="virtualKeyboardHeight > 0 ? 'height: ' + virtualKeyboardHeight + 'px' : ''"
    aria-hidden="true"
></div>

<div
    x-ref="virtualKeyboard"
    class="pointer-coarse:flex hidden fixed inset-x-0 bottom-0 z-40 flex-col gap-1 border-t border-zinc-200 bg-zinc-100 px-1.5 pt-1.5 pb-[max(0.5rem,env(safe-area-inset-bottom))] shadow-2xl dark:border-zinc-800 dark:bg-zinc-900"
    role="group"
    aria-label="{{ __('Virtual keyboard') }}"
>
    {{-- Active clue banner: stays pinned directly above the keys so the current
         clue is always readable while typing, regardless of grid size or scroll. --}}
    <template x-if="activeClue">
        <div
            class="flex items-center gap-1 rounded-md border border-zinc-200/80 bg-white px-1 py-1 dark:border-zinc-700/80 dark:bg-zinc-800"
            data-test="mobile-active-clue-bar"
        >
            <button
                type="button"
                x-on:click="jumpToNextClue(true)"
                x-on:touchstart.prevent="jumpToNextClue(true)"
                aria-label="{{ __('Previous clue') }}"
                class="flex size-8 shrink-0 items-center justify-center rounded text-zinc-600 active:bg-zinc-200 dark:text-zinc-300 dark:active:bg-zinc-700"
            >
                <svg xmlns="http://www.w3.org/2000/svg" class="size-4" viewBox="0 0 20 20" fill="currentColor" aria-hidden="true">
                    <path fill-rule="evenodd" d="M11.78 5.22a.75.75 0 0 1 0 1.06L8.06 10l3.72 3.72a.75.75 0 1 1-1.06 1.06l-4.25-4.25a.75.75 0 0 1 0-1.06l4.25-4.25a.75.75 0 0 1 1.06 0Z" clip-rule="evenodd" />
                </svg>
            </button>

            <button
                type="button"
                x-on:click="toggleDirection()"
                x-on:touchstart.prevent="toggleDirection()"
                class="flex min-w-0 flex-1 items-baseline gap-1.5 px-1 py-0.5 text-left"
                :aria-label="(direction === 'across' ? '{{ __('Across') }}' : '{{ __('Down') }}') + ' ' + activeClue.displayNumber + ': ' + (activeClue.clue || '')"
            >
                <span
                    class="shrink-0 text-xs font-bold uppercase text-blue-600 dark:text-blue-400"
                    x-text="activeClue.displayNumber + (direction === 'across' ? 'A' : 'D')"
                ></span>
                <span
                    class="line-clamp-2 flex-1 text-xs leading-snug text-zinc-800 dark:text-zinc-200"
                    x-text="activeClue.clue || '—'"
                ></span>
                <span
                    class="shrink-0 text-[11px] text-zinc-500 dark:text-zinc-400"
                    x-text="'(' + activeClue.length + ')'"
                ></span>
            </button>

            <button
                type="button"
                x-on:click="jumpToNextClue(false)"
                x-on:touchstart.prevent="jumpToNextClue(false)"
                aria-label="{{ __('Next clue') }}"
                class="flex size-8 shrink-0 items-center justify-center rounded text-zinc-600 active:bg-zinc-200 dark:text-zinc-300 dark:active:bg-zinc-700"
            >
                <svg xmlns="http://www.w3.org/2000/svg" class="size-4" viewBox="0 0 20 20" fill="currentColor" aria-hidden="true">
                    <path fill-rule="evenodd" d="M8.22 5.22a.75.75 0 0 1 1.06 0l4.25 4.25a.75.75 0 0 1 0 1.06l-4.25 4.25a.75.75 0 0 1-1.06-1.06L11.94 10 8.22 6.28a.75.75 0 0 1 0-1.06Z" clip-rule="evenodd" />
                </svg>
            </button>
        </div>
    </template>
    @php
        $layouts = [
            'letters' => [
                ['Q','W','E','R','T','Y','U','I','O','P'],
                ['A','S','D','F','G','H','J','K','L'],
                ['Z','X','C','V','B','N','M'],
            ],
            'symbols' => [
                ['1','2','3','4','5','6','7','8','9','0'],
                ['#','@','$','%','&','-','+','(',')','/'],
                ['*','"',"'",':',';','!',',','.'],
            ],
        ];
    @endphp

    @foreach ($layouts as $layout => $rows)
        <template x-if="virtualKeyboardSymbols === {{ $layout === 'symbols' ? 'true' : 'false' }}">
            <div class="flex flex-col gap-1">
                @foreach ($rows as $rowIdx => $row)
                    <div class="flex w-full justify-center gap-1">
                        @if ($rowIdx === 2)
                            <button
                                type="button"
                                x-on:click="virtualKeyboardSymbols = !virtualKeyboardSymbols"
                                x-on:touchstart.prevent="virtualKeyboardSymbols = !virtualKeyboardSymbols"
                                aria-label="{{ $layout === 'symbols' ? __('Show letters') : __('Show numbers and symbols') }}"
                                class="flex h-10 min-w-[2.75rem] flex-1 items-center justify-center rounded-md bg-zinc-200 px-1 text-xs font-semibold text-zinc-700 active:bg-zinc-300 dark:bg-zinc-700 dark:text-zinc-200 dark:active:bg-zinc-600"
                            >{{ $layout === 'symbols' ? 'ABC' : '?123' }}</button>
                            <button
                                type="button"
                                x-on:click="toggleDirection()"
                                x-on:touchstart.prevent="toggleDirection()"
                                :aria-label="direction === 'across' ? '{{ __('Switch to down clues') }}' : '{{ __('Switch to across clues') }}'"
                                class="flex h-10 min-w-[2.75rem] flex-1 items-center justify-center rounded-md bg-zinc-200 px-1 text-xs font-semibold text-zinc-700 active:bg-zinc-300 dark:bg-zinc-700 dark:text-zinc-200 dark:active:bg-zinc-600"
                            >
                                <span x-text="direction === 'across' ? '↕' : '↔'"></span>
                            </button>
                        @endif

                        @foreach ($row as $key)
                            <button
                                type="button"
                                data-key="{{ $key }}"
                                x-on:click="typeCharacter($el.dataset.key)"
                                x-on:touchstart.prevent="typeCharacter($el.dataset.key)"
                                class="flex h-10 min-w-0 flex-1 items-center justify-center rounded-md bg-white text-base font-semibold text-zinc-900 shadow-sm active:bg-zinc-300 dark:bg-zinc-700 dark:text-zinc-100 dark:active:bg-zinc-600"
                                aria-label="{{ $key }}"
                            >{{ $key }}</button>
                        @endforeach

                        @if ($rowIdx === 2)
                            <button
                                type="button"
                                x-on:click="pressBackspace()"
                                x-on:touchstart.prevent="pressBackspace()"
                                :aria-label="'{{ __('Backspace') }}'"
                                class="flex h-10 min-w-[2.75rem] flex-1 items-center justify-center rounded-md bg-zinc-200 px-1 text-base font-semibold text-zinc-700 active:bg-zinc-300 dark:bg-zinc-700 dark:text-zinc-200 dark:active:bg-zinc-600"
                            >⌫</button>
                        @endif
                    </div>
                @endforeach
            </div>
        </template>
    @endforeach
</div>
