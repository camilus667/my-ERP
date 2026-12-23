@php
    $record = $getRecord();
    $count = (int) ($record->variants_count ?? $record->variants()->count());
    $endpoint = route('inventories-custom.products.variants', ['product' => $record->id]);
@endphp

@once
    <style>
        .inv-var-row {
            background: rgba(15, 23, 42, 0.045);
            transition: background 0.12s ease;
        }
        .dark .inv-var-row {
            background: rgba(148, 163, 184, 0.075);
        }
        .inv-var-row:hover {
            background: rgba(15, 23, 42, 0.075);
        }
        .dark .inv-var-row:hover {
            background: rgba(148, 163, 184, 0.12);
        }
        .inv-var-row > td {
            padding: 0.29rem 6px !important;
            border-top: 1px solid rgba(15, 23, 42, 0.09);
            font-size: 0.84rem;
            color: #0f172a;
            white-space: nowrap;
            vertical-align: middle;
        }
        .dark .inv-var-row > td {
            border-top: 1px solid rgba(255, 255, 255, 0.09);
            color: #f1f5f9;
        }
        .inv-var-row > td:first-child {
            border-left: 3px solid rgb(var(--primary-500, 59 130 246) / 0.65);
        }
        .inv-var-row > td.is-center {
            text-align: center;
            font-variant-numeric: tabular-nums;
        }
        .inv-var-row > td.is-money {
            text-align: center;
            font-variant-numeric: tabular-nums;
            padding-left: 14px !important;
            padding-right: 14px !important;
            min-width: 118px;
        }
        .inv-var-row > td.is-code {
            color: #475569;
            text-align: center;
        }
        .dark .inv-var-row > td.is-code {
            color: #cbd5e1;
        }
        .inv-var-row > td.is-label {
            padding-left: 14px !important;
            font-weight: 500;
            max-width: 280px;
            overflow: hidden;
            text-overflow: ellipsis;
        }
        .inv-var-branch {
            color: rgb(var(--primary-500, 59 130 246) / 0.85);
            margin-right: 5px;
            font-weight: 600;
        }
        .inv-var-badge {
            display: inline-flex;
            align-items: center;
            justify-content: center;
            min-width: 1.75rem;
            padding: 0.1rem 0.45rem;
            border-radius: 0.375rem;
            font-size: 0.75rem;
            font-weight: 600;
            line-height: 1.15rem;
            font-variant-numeric: tabular-nums;
        }
        .inv-var-badge.is-ok {
            color: #059669;
            background: rgba(16, 185, 129, 0.12);
        }
        .dark .inv-var-badge.is-ok {
            color: #4ade80;
            background: rgba(34, 197, 94, 0.15);
        }
        .inv-var-badge.is-low {
            color: #d97706;
            background: rgba(245, 158, 11, 0.14);
        }
        .dark .inv-var-badge.is-low {
            color: #fbbf24;
            background: rgba(245, 158, 11, 0.16);
        }
        .inv-var-badge.is-zero {
            color: #dc2626;
            background: rgba(239, 68, 68, 0.12);
        }
        .dark .inv-var-badge.is-zero {
            color: #f87171;
            background: rgba(239, 68, 68, 0.16);
        }
        .inv-var-msg-row > td {
            padding: 0.45rem 12px !important;
            font-size: 0.8rem;
            color: #64748b;
            border-top: 1px solid rgba(15, 23, 42, 0.06);
        }
        .dark .inv-var-msg-row > td {
            color: #94a3b8;
            border-top: 1px solid rgba(255, 255, 255, 0.055);
        }
        .inv-var-msg-row.is-err > td {
            color: #f87171;
        }
    </style>
@endonce

@if ($count > 0)
    <div
        x-data="{
            open: false,
            loading: false,
            rows: null,
            error: '',
            subRows: [],
            async toggle() {
                const tr = this.$el.closest('tr');
                if (!tr) return;

                if (this.open) {
                    this.closeRows();
                    return;
                }

                tr.parentElement?.querySelectorAll(`tr[data-variants-for='{{ $record->id }}']`).forEach((el) => el.remove());

                this.open = true;
                this.error = '';

                if (this.rows === null) {
                    this.loading = true;
                    try {
                        const res = await fetch('{{ $endpoint }}', {
                            headers: { 'Accept': 'application/json', 'X-Requested-With': 'XMLHttpRequest' },
                            credentials: 'same-origin',
                            cache: 'no-store',
                        });
                        if (!res.ok) throw new Error('HTTP ' + res.status);
                        const json = await res.json();
                        this.rows = json.data || [];
                    } catch (e) {
                        this.error = 'No se pudieron cargar las variantes.';
                        this.rows = [];
                    } finally {
                        this.loading = false;
                    }
                }

                this.renderSubRows(tr);
            },
            closeRows() {
                this.open = false;
                this.subRows.forEach((el) => {
                    if (el && el.parentElement) el.remove();
                });
                this.subRows = [];
            },
            escapeHtml(str) {
                return String(str ?? '')
                    .replace(/&/g, '&amp;')
                    .replace(/</g, '&lt;')
                    .replace(/>/g, '&gt;')
                    .replace(/&quot;/g, '&quot;');
            },
            fmtNum(val) {
                const num = Number(val ?? 0);
                return num.toLocaleString('en-US', { minimumFractionDigits: 2, maximumFractionDigits: 2 });
            },
            detectColumns(table) {
                const ths = Array.from(table?.querySelectorAll('thead th') || []);
                return ths.map((th) => {
                    const t = (th.textContent || '').trim().toUpperCase();
                    if (t === 'COD' || t === 'CÓDIGO' || t === 'CODIGO') return 'code';
                    if (t.includes('BARRAS') || t.includes('BARCODE')) return 'barcode';
                    if (t.includes('PRODUCTO') || t.includes('NOMBRE')) return 'label';
                    if (t.includes('DISP')) return 'stock';
                    if (t.includes('TOTAL COSTO')) return 'total_cost';
                    if (t.includes('TOTAL VENTA')) return 'total_price';
                    if (t.includes('COSTO')) return 'cost';
                    if (t.includes('PRECIO')) return 'price';
                    return 'empty';
                });
            },
            renderSubRows(tr) {
                if (!this.open || !tr.parentElement) return;
                const table = tr.closest('table');
                const colTypes = this.detectColumns(table);
                const colCount = colTypes.length || tr.children.length || 9;

                this.subRows = [];

                if (this.error || !this.rows || this.rows.length === 0) {
                    const msgTr = document.createElement('tr');
                    msgTr.setAttribute('data-variants-for', '{{ $record->id }}');
                    msgTr.className = 'inv-var-row inv-var-msg-row' + (this.error ? ' is-err' : '');
                    msgTr.innerHTML = `<td colspan='${colCount}'>${this.escapeHtml(this.error || 'Sin variantes registradas.')}</td>`;
                    tr.after(msgTr);
                    this.subRows.push(msgTr);
                    return;
                }

                let anchor = tr;
                for (const r of this.rows) {
                    const vTr = document.createElement('tr');
                    vTr.setAttribute('data-variants-for', '{{ $record->id }}');
                    vTr.className = 'inv-var-row';

                    const stockNum = Number(r.stock_num ?? 0);
                    const costNum = Number(r.cost_num ?? String(r.cost ?? '0').replace(/,/g, ''));
                    const priceNum = Number(r.price_num ?? String(r.price ?? '0').replace(/,/g, ''));
                    const badgeClass = stockNum <= 0 ? 'is-zero' : (stockNum <= 5 ? 'is-low' : 'is-ok');

                    vTr.innerHTML = colTypes.map((type) => {
                        switch (type) {
                            case 'code':
                                return `<td class='is-code' title='${this.escapeHtml(r.reference)}'>${this.escapeHtml(r.reference)}</td>`;
                            case 'barcode':
                                return `<td class='is-code' title='${this.escapeHtml(r.barcode ?? '—')}'>${this.escapeHtml(r.barcode ?? '—')}</td>`;
                            case 'label':
                                return `<td class='is-label' title='${this.escapeHtml(r.label)}'><span class='inv-var-branch'>↳</span>${this.escapeHtml(r.label)}</td>`;
                            case 'stock':
                                return `<td class='is-center'><span class='inv-var-badge ${badgeClass}'>${this.escapeHtml(r.stock)}</span></td>`;
                            case 'cost':
                                return `<td class='is-money'>${this.escapeHtml(r.cost ?? '0.00')}</td>`;
                            case 'total_cost':
                                return `<td class='is-money'>${this.escapeHtml(this.fmtNum(stockNum * costNum))}</td>`;
                            case 'price':
                                return `<td class='is-money'>${this.escapeHtml(r.price ?? '0.00')}</td>`;
                            case 'total_price':
                                return `<td class='is-money'>${this.escapeHtml(this.fmtNum(stockNum * priceNum))}</td>`;
                            default:
                                return `<td class='is-center'></td>`;
                        }
                    }).join('');

                    anchor.after(vTr);
                    anchor = vTr;
                    this.subRows.push(vTr);
                }
            }
        }"
        x-on:click.prevent.stop
        x-init="() => () => closeRows()"
        class="flex w-full items-center justify-center"
    >
        <button
            type="button"
            x-on:click.prevent.stop="toggle()"
            class="inline-flex items-center gap-1 whitespace-nowrap rounded-md px-1.5 py-0.5 text-xs font-semibold text-primary-600 transition hover:bg-primary-500/10 dark:text-primary-400"
            :title="open ? 'Ocultar variantes' : 'Ver variantes'"
        >
            <span>{{ $count }}</span>
            <svg
                class="h-3.5 w-3.5 transition-transform duration-150"
                :class="open ? 'rotate-180' : ''"
                xmlns="http://www.w3.org/2000/svg"
                viewBox="0 0 20 20"
                fill="currentColor"
            >
                <path fill-rule="evenodd" d="M5.22 8.22a.75.75 0 0 1 1.06 0L10 11.94l3.72-3.72a.75.75 0 1 1 1.06 1.06l-4.25 4.25a.75.75 0 0 1-1.06 0L5.22 9.28a.75.75 0 0 1 0-1.06Z" clip-rule="evenodd" />
            </svg>
        </button>
    </div>
@else
    <div class="w-full text-center text-xs text-gray-400 dark:text-gray-500">—</div>
@endif
