/** Keep panels mounted so switching tabs preserves selections, sorting and remote pages. */
export function initializeTabs(tablist, load) {
    const tabs = [...tablist.querySelectorAll('[role=tab]')];
    const panels = tabs.map(tab => document.getElementById(tab.getAttribute('aria-controls')));
    const loaded = new Set();

    function select(index, focus = false) {
        tabs.forEach((tab, i) => {
            tab.setAttribute('aria-selected', String(i === index));
            tab.tabIndex = i === index ? 0 : -1;
            panels[i].hidden = i !== index;
        });
        if (focus) {
            tabs[index].focus();
            history.replaceState(history.state, '', '#' + panels[index].id);
        }
        if (loaded.has(index)) return;
        loaded.add(index);
        return load(panels[index]);
    }
    tabs.forEach((tab, index) => {
        tab.onclick = () => select(index, true);
        tab.onkeydown = event => {
            const next = { ArrowRight: index + 1, ArrowLeft: index - 1, Home: 0, End: tabs.length - 1 }[event.key];
            if (next === undefined) return;
            event.preventDefault();
            select((next + tabs.length) % tabs.length, true);
        };
    });
    const requested = panels.findIndex(panel => '#' + panel.id === location.hash);
    return select(requested < 0 ? 0 : requested);
}
