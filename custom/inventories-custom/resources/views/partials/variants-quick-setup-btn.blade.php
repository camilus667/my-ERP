<script>
    (function () {
        function placeVariantsQuickSetup() {
            const page = document.querySelector('.inv-variants-page');
            if (!page) return;

            const btn = page.querySelector('.fi-header .fi-quick-setup-btn');
            const tabs = page.querySelector('.fi-sc-tabs .fi-tabs, nav.fi-tabs, .fi-page-content .fi-tabs');
            if (!btn || !tabs) return;

            let row = page.querySelector('.inv-tabs-row');
            if (!row) {
                row = document.createElement('div');
                row.className = 'inv-tabs-row';
                tabs.parentNode.insertBefore(row, tabs);
                row.appendChild(tabs);
            }

            let slot = row.querySelector('.inv-subnav-action-slot');
            if (!slot) {
                slot = document.createElement('div');
                slot.className = 'inv-subnav-action-slot';
                row.appendChild(slot);
            }

            if (btn.parentNode !== slot) {
                slot.appendChild(btn);
            }
        }

        document.addEventListener('DOMContentLoaded', placeVariantsQuickSetup);
        document.addEventListener('livewire:navigated', placeVariantsQuickSetup);
        document.addEventListener('livewire:initialized', function () {
            if (window.Livewire && Livewire.hook) {
                Livewire.hook('morph.updated', () => setTimeout(placeVariantsQuickSetup, 20));
            }
        });
        setTimeout(placeVariantsQuickSetup, 60);
    })();
</script>
