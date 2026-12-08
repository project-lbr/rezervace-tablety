/*
 * Drobnosti pro pohodlí. Aplikace funguje i bez JavaScriptu a nic z toho
 * nenahrazuje kontrolu na serveru.
 */

document.addEventListener('DOMContentLoaded', () => {
    // Datum a čas pro <input type="datetime-local"> v místním čase
    const formatCas = (d) => {
        const dvaZnaky = (n) => String(n).padStart(2, '0');
        return `${d.getFullYear()}-${dvaZnaky(d.getMonth() + 1)}-${dvaZnaky(d.getDate())}T${dvaZnaky(d.getHours())}:${dvaZnaky(d.getMinutes())}`;
    };

    // V kalendáři nejde vybrat minulost
    document.querySelectorAll('input[data-min-ted]').forEach((pole) => {
        pole.min = formatCas(new Date());
    });

    // Po zadání začátku se předvyplní konec o 45 minut později,
    // pokud je konec prázdný nebo dřív než začátek
    const zacatek = document.getElementById('zacatek');
    const konec = document.getElementById('konec');

    if (zacatek && konec) {
        zacatek.addEventListener('change', () => {
            if (!zacatek.value) {
                return;
            }
            const od = new Date(zacatek.value);
            if (!konec.value || new Date(konec.value) <= od) {
                konec.value = formatCas(new Date(od.getTime() + 45 * 60 * 1000));
            }
        });
    }

    // Tlačítko „Vybrat vše“ je v HTML skryté, ukáže se jen s JavaScriptem
    document.querySelectorAll('[data-vybrat-vse]').forEach((tlacitko) => {
        tlacitko.hidden = false;
        tlacitko.addEventListener('click', () => {
            const policka = document.querySelectorAll(tlacitko.dataset.vybratVse);
            const vseVybrane = Array.from(policka).every((p) => p.checked);
            policka.forEach((p) => { p.checked = !vseVybrane; });
        });
    });

    // Potvrzení před zrušením rezervace
    document.querySelectorAll('form[data-potvrdit]').forEach((formular) => {
        formular.addEventListener('submit', (udalost) => {
            if (!window.confirm(formular.dataset.potvrdit)) {
                udalost.preventDefault();
            }
        });
    });
});
