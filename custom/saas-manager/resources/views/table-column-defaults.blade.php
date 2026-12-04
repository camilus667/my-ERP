<x-filament-panels::page>
    <div class="space-y-4">
        {{-- Pestañas por módulo en orden lógico --}}
        <x-filament::tabs>
            @foreach ($this->getModules() as $module)
                <x-filament::tabs.item
                    :active="$activeModule === $module"
                    wire:click="setModule('{{ $module }}')"
                >
                    {{ $module }}
                </x-filament::tabs.item>
            @endforeach
        </x-filament::tabs>

        {{-- Tarjetas de grupos de columnas --}}
        <div class="grid grid-cols-1 gap-4 md:grid-cols-2 lg:grid-cols-3 xl:grid-cols-4">
            @foreach ($cards as $groupKey => $card)
                @continue($card['module'] !== $activeModule)

                <div
                    class="rounded-xl border border-gray-200 bg-white p-4 shadow-sm dark:border-white/10 dark:bg-gray-900"
                    wire:key="col-card-{{ $groupKey }}"
                    x-data="{
                        items: @js($card['columns']),
                        draggingIndex: null,
                        dirty: false,
                        dragStart(index) {
                            this.draggingIndex = index;
                        },
                        dragOver(index) {
                            if (this.draggingIndex === null || this.draggingIndex === index) return;
                            const moved = this.items.splice(this.draggingIndex, 1)[0];
                            this.items.splice(index, 0, moved);
                            this.draggingIndex = index;
                            this.dirty = true;
                        },
                        dragEnd() {
                            this.draggingIndex = null;
                            if (this.dirty) {
                                this.save();
                            }
                        },
                        toggle(index) {
                            this.items[index].isToggled = !this.items[index].isToggled;
                            this.dirty = true;
                            this.save();
                        },
                        save() {
                            this.dirty = false;
                            $wire.saveCard('{{ $groupKey }}', this.items);
                        }
                    }"
                >
                    <div class="mb-3 flex items-start justify-between gap-2 border-b border-gray-100 pb-2 dark:border-white/10">
                        <div>
                            <h3 class="text-sm font-semibold text-gray-950 dark:text-white leading-snug">
                                {{ $card['label'] }}
                            </h3>
                            <p class="mt-0.5 text-xs text-gray-500 dark:text-gray-400">
                                @if ($card['is_global'])
                                    Default activo ({{ $card['updated_at'] }})
                                @else
                                    Sin configurar aún
                                @endif
                            </p>
                        </div>
                    </div>

                    @if (empty($card['columns']))
                        <p class="py-4 text-center text-xs text-gray-500 dark:text-gray-400">
                            Abre esta pantalla 1 vez en Empresa Base para cargar sus columnas.
                        </p>
                    @else
                        <div class="space-y-1">
                            <template x-for="(col, index) in items" :key="col.name">
                                <div
                                    draggable="true"
                                    x-on:dragstart="dragStart(index)"
                                    x-on:dragover.prevent="dragOver(index)"
                                    x-on:dragend="dragEnd()"
                                    :class="draggingIndex === index ? 'opacity-50 bg-primary-500/10' : 'hover:bg-gray-50 dark:hover:bg-white/5'"
                                    class="flex cursor-grab items-center justify-between gap-2 rounded-lg px-2 py-1.5 text-sm transition active:cursor-grabbing"
                                >
                                    <label class="flex flex-1 cursor-pointer items-center gap-2.5 select-none">
                                        <input
                                            type="checkbox"
                                            :checked="col.isToggled"
                                            x-on:change="toggle(index)"
                                            class="h-4 w-4 rounded border-gray-300 text-primary-600 focus:ring-primary-500 dark:border-white/20 dark:bg-white/5"
                                        />
                                        <span
                                            class="text-sm font-medium text-gray-800 dark:text-gray-200"
                                            x-text="col.label"
                                        ></span>
                                    </label>

                                    <span class="text-gray-400 dark:text-gray-500" title="Arrastrar para reordenar">
                                        <svg class="h-4 w-4" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2">
                                            <path stroke-linecap="round" stroke-linejoin="round" d="M4 9h16M4 15h16" />
                                        </svg>
                                    </span>
                                </div>
                            </template>
                        </div>
                    @endif
                </div>
            @endforeach
        </div>
    </div>
</x-filament-panels::page>
