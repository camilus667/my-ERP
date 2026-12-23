<x-filament-panels::page>
    <style>
        .tcd-row {
            display: flex;
            align-items: center;
            justify-content: space-between;
            gap: 0.5rem;
            border-radius: 0.45rem;
            padding: 0.34rem 0.5rem;
            transition: background 0.14s ease;
        }
        .tcd-row:hover {
            background: rgba(148, 163, 184, 0.08);
        }
        .tcd-row.is-hidden {
            opacity: 0.65;
        }
        .tcd-check {
            width: 0.98rem;
            height: 0.98rem;
            border-radius: 0.25rem;
            border: 1px solid rgba(148, 163, 184, 0.4);
            background-color: transparent;
            cursor: pointer;
        }
        .tcd-check:checked {
            background-color: #0ea5e9 !important;
            border-color: #38bdf8 !important;
            color: #0ea5e9 !important;
        }
        .tcd-label {
            font-size: 0.84rem;
            font-weight: 500;
        }
        .tcd-row.is-active .tcd-label {
            color: #0f172a;
        }
        .dark .tcd-row.is-active .tcd-label {
            color: #f8fafc;
        }
        .tcd-row.is-inactive .tcd-label {
            color: #64748b;
        }
        .dark .tcd-row.is-inactive .tcd-label {
            color: #94a3b8;
        }
        .tcd-row.is-hidden .tcd-label {
            color: #ef4444;
            text-decoration: line-through;
        }
        .dark .tcd-row.is-hidden .tcd-label {
            color: #f87171;
        }
        .tcd-footer {
            margin-top: 0.85rem;
            padding-top: 0.8rem;
            border-top: 1px solid rgba(15, 23, 42, 0.08);
            display: flex;
            align-items: center;
            justify-content: space-between;
            gap: 0.5rem;
        }
        .dark .tcd-footer {
            border-top-color: rgba(255, 255, 255, 0.1);
        }
        .tcd-save-btn {
            padding: 0.42rem 0.9rem;
            border-radius: 0.5rem;
            font-size: 0.75rem;
            font-weight: 600;
            line-height: 1.1;
            transition: background 0.14s ease, color 0.14s ease;
        }
    </style>

    <div
        class="space-y-4"
        x-data="{
            dirtyCards: {},
            setDirty(key, flag) {
                if (flag) {
                    this.dirtyCards[key] = true;
                } else {
                    delete this.dirtyCards[key];
                }
                window.__tcdHasDirty = Object.keys(this.dirtyCards).length > 0;
            },
            switchModule(mod) {
                if (Object.keys(this.dirtyCards).length > 0) {
                    if (!confirm('Tienes cambios sin guardar en las columnas. ¿Cambiar de pestaña y descartarlos?')) {
                        return;
                    }
                    this.dirtyCards = {};
                    window.__tcdHasDirty = false;
                }
                $wire.setModule(mod);
            }
        }"
        x-init="
            window.__tcdHasDirty = false;
            window.addEventListener('beforeunload', (e) => {
                if (window.__tcdHasDirty) {
                    e.preventDefault();
                    e.returnValue = '';
                }
            });
        "
    >
        {{-- Pestañas por módulo en orden lógico --}}
        <x-filament::tabs>
            @foreach ($this->getModules() as $module)
                <x-filament::tabs.item
                    :active="$activeModule === $module"
                    x-on:click="switchModule('{{ $module }}')"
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
                        saving: false,
                        markDirty() {
                            this.dirty = true;
                            setDirty('{{ $groupKey }}', true);
                        },
                        dragStart(index) {
                            this.draggingIndex = index;
                        },
                        dragOver(index) {
                            if (this.draggingIndex === null || this.draggingIndex === index) return;
                            const moved = this.items.splice(this.draggingIndex, 1)[0];
                            this.items.splice(index, 0, moved);
                            this.draggingIndex = index;
                            this.markDirty();
                        },
                        dragEnd() {
                            this.draggingIndex = null;
                        },
                        toggle(index) {
                            if (this.items[index].isHidden) return;
                            this.items[index].isToggled = !this.items[index].isToggled;
                            this.markDirty();
                        },
                        toggleHidden(index) {
                            this.items[index].isHidden = !this.items[index].isHidden;
                            if (this.items[index].isHidden) {
                                this.items[index].isToggled = false;
                            }
                            this.markDirty();
                        },
                        async save() {
                            if (this.saving) return;
                            this.saving = true;
                            try {
                                await $wire.saveCard('{{ $groupKey }}', this.items);
                                this.dirty = false;
                                setDirty('{{ $groupKey }}', false);
                            } finally {
                                this.saving = false;
                            }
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
                                    :class="[
                                        draggingIndex === index ? 'opacity-50' : '',
                                        col.isHidden ? 'is-hidden' : (col.isToggled ? 'is-active' : 'is-inactive')
                                    ]"
                                    class="tcd-row cursor-grab active:cursor-grabbing"
                                >
                                    <label class="flex flex-1 cursor-pointer items-center gap-2.5 select-none">
                                        <input
                                            type="checkbox"
                                            :checked="col.isToggled && !col.isHidden"
                                            :disabled="col.isHidden"
                                            x-on:change="toggle(index)"
                                            class="tcd-check"
                                        />
                                        <span
                                            class="tcd-label"
                                            x-text="col.label"
                                        ></span>
                                    </label>

                                    <div class="flex items-center gap-1.5">
                                        <button
                                            type="button"
                                            x-on:click.stop="toggleHidden(index)"
                                            :title="col.isHidden ? 'Mostrar esta columna en el ERP' : 'Ocultar completamente esta columna en el ERP'"
                                            :class="col.isHidden ? 'text-danger-500 hover:text-danger-400' : 'text-gray-400 hover:text-gray-700 dark:text-gray-500 dark:hover:text-gray-200'"
                                            class="rounded p-0.5 transition"
                                        >
                                            <template x-if="!col.isHidden">
                                                <svg class="h-4 w-4" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="1.8">
                                                    <path stroke-linecap="round" stroke-linejoin="round" d="M2.036 12.322a1.012 1.012 0 010-.639C3.423 7.51 7.36 4.5 12 4.5c4.638 0 8.573 3.007 9.963 7.178.07.207.07.431 0 .639C20.577 16.49 16.64 19.5 12 19.5c-4.638 0-8.573-3.007-9.963-7.178z" />
                                                    <path stroke-linecap="round" stroke-linejoin="round" d="M15 12a3 3 0 11-6 0 3 3 0 016 0z" />
                                                </svg>
                                            </template>
                                            <template x-if="col.isHidden">
                                                <svg class="h-4 w-4" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="1.8">
                                                    <path stroke-linecap="round" stroke-linejoin="round" d="M3.98 8.223A10.477 10.477 0 001.934 12C3.226 16.338 7.244 19.5 12 19.5c.993 0 1.953-.138 2.863-.395M6.228 6.228A10.45 10.45 0 0112 4.5c4.756 0 8.773 3.162 10.065 7.498a10.523 10.523 0 01-4.293 5.774M6.228 6.228L3 3m3.228 3.228l3.65 3.65m7.894 7.894L21 21m-3.228-3.228l-3.65-3.65m0 0a3 3 0 10-4.243-4.243m4.242 4.242L9.88 9.88" />
                                                </svg>
                                            </template>
                                        </button>

                                        <span class="text-gray-400 dark:text-gray-500" title="Arrastrar para reordenar">
                                            <svg class="h-4 w-4" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2">
                                                <path stroke-linecap="round" stroke-linejoin="round" d="M4 9h16M4 15h16" />
                                            </svg>
                                        </span>
                                    </div>
                                </div>
                            </template>
                        </div>

                        <div class="tcd-footer">
                            <span
                                x-show="dirty"
                                x-cloak
                                class="text-xs font-medium text-warning-600 dark:text-warning-400"
                            >Sin guardar</span>
                            <span x-show="!dirty" class="text-xs text-gray-400 dark:text-gray-500">Guardado</span>

                            <button
                                type="button"
                                x-on:click="save()"
                                :disabled="!dirty || saving"
                                :class="dirty
                                    ? 'bg-primary-600 text-white hover:bg-primary-500 shadow-sm cursor-pointer'
                                    : 'bg-gray-100 text-gray-400 cursor-not-allowed dark:bg-white/5 dark:text-gray-500'"
                                class="tcd-save-btn inline-flex items-center gap-1.5"
                            >
                                <span x-show="!saving">Guardar</span>
                                <span x-show="saving" x-cloak>Guardando...</span>
                            </button>
                        </div>
                    @endif
                </div>
            @endforeach
        </div>
    </div>
</x-filament-panels::page>
