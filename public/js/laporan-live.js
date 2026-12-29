// Gunakan URL dan sesi halaman aktif agar filter, paginasi dan izin tetap berlaku.
function pantauLaporan(refresh) {
    let busy = false;
    let timer;

    async function poll() {
        if (document.hidden || busy) return;
        busy = true;
        try {
            await refresh(AbortSignal.timeout(15000));
        } catch (error) {
            console.warn('Pembaruan laporan tertunda, mencoba kembali.', error);
        } finally {
            busy = false;
            if (!document.hidden) timer = setTimeout(poll, 5000);
        }
    }

    document.addEventListener('visibilitychange', () => {
        clearTimeout(timer);
        if (!document.hidden) poll();
    });
    timer = setTimeout(poll, 5000);
}

if (document.querySelector('[data-live-laporan]')) {
    const regions = [...document.querySelectorAll('[data-live-laporan]')];
    const snapshots = regions.map(region => region.innerHTML);

    function editing(region) {
        return region.contains(document.activeElement) ||
            region.querySelector('#quick-reject-form:not(.hidden)') ||
            [...region.querySelectorAll('textarea, select, input[type=file]')].some(field => {
                if (field.type === 'file') return field.files.length > 0;
                if (field.tagName === 'SELECT') {
                    const initial = [...field.options].findIndex(option => option.defaultSelected);
                    return field.selectedIndex !== Math.max(0, initial);
                }
                return field.value !== field.defaultValue;
            });
    }

    pantauLaporan(async signal => {
        const modal = '[id^="modal-"]:not(.hidden).fixed';
        if (document.querySelector(modal)) return;
        const response = await fetch(location.href, {
            signal, cache: 'no-store', headers: { 'X-Laporan-Live': '1' }
        });
        if (response.redirected || [401, 403, 404].includes(response.status)) {
            location.reload();
            return;
        }
        if (!response.ok) throw new Error(response.status);
        const page = document.createElement('template');
        page.innerHTML = await response.text();
        if (document.hidden) return;
        const updates = page.content.querySelectorAll('[data-live-laporan]');
        if (updates.length !== regions.length || document.querySelector(modal)) return;

        regions.forEach((region, index) => {
            const next = updates[index];
            const html = next.innerHTML;
            if (html === snapshots[index] || editing(region)) return;
            region.querySelectorAll('canvas').forEach(canvas => window.Chart?.getChart?.(canvas)?.destroy());
            // Pertahankan instance Leaflet beserta zoom dan posisi peta.
            const map = region.querySelector('#mini-map, #lacak-map');
            if (map) next.querySelector('#' + map.id)?.replaceWith(map);
            region.replaceChildren(...next.childNodes);
            snapshots[index] = html;
            region.dispatchEvent(new Event('laporan:updated'));
        });
    });
}
