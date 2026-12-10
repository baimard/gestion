// Local SVG icons use the same 24px geometry and theme colour as Nextcloud.
// No font downloads or external requests are required.
const paths = {
    close: 'M6 6l12 12M18 6 6 18',
    lock: 'M6 10h12v11H6zM8 10V6a4 4 0 0 1 8 0v4M12 14v3',
    lock_open: 'M6 10h12v11H6zM8 10V6a4 4 0 0 1 8 0M12 14v3',
    more_horiz: 'M5 12h1M11 12h1M17 12h1',
    folder: 'M3 5h6l2 3h10v12H3z',
    home: 'M3 10 12 3l9 7v11h-6v-7H9v7H3z',
    menu_open: 'M3 6h18M3 12h12M3 18h18m-1-9-3 3 3 3',
    chevron_right: 'm9 5 7 7-7 7',
    question_mark: 'M8 7a4 4 0 1 1 6 3.5c-2 1-2 2-2 3.5M12 18v1',
    delete: 'M3 6h18M9 6V3h6v3M6 6l1 15h10l1-15M10 10v7M14 10v7',
    content_copy: 'M8 8h13v13H8zM16 3H3v13',
    download: 'M12 3v12m-5-5 5 5 5-5M4 17v4h16v-4',
    mail: 'M3 5h18v14H3zm0 0 9 7 9-7',
    link: 'M10 13a4 4 0 0 0 6 1l4-4a4 4 0 0 0-6-6l-2 2M14 11a4 4 0 0 0-6-1l-4 4a4 4 0 0 0 6 6l2-2',
    open_in_new: 'M14 3h7v7M21 3 10 14M10 3H3v18h18v-7',
    receipt_long: 'M5 3h14v18l-3-2-4 2-4-2-3 2zM8 8h8M8 12h8M8 16h5',
    data_object: 'M8 3H5v6l-2 3 2 3v6h3M16 3h3v6l2 3-2 3v6h-3',
    check: 'm4 12 5 5L20 6',
    gavel: 'm14 3 7 7-4 4-7-7zM3 20l10-10M2 22h12',
    drag_indicator: 'M9 5v1M15 5v1M9 11v1M15 11v1M9 17v1M15 17v1',
    person_add: 'M9 3a4 4 0 1 1 0 8 4 4 0 0 1 0-8M2 21v-3c0-6 14-6 14 0v3M20 6v8M16 10h8',
    tune: 'M3 6h7m4 0h7M3 12h3m4 0h11M3 18h11m4 0h3M10 3v6M6 9v6M14 15v6',
    history: 'M3 4v5h5M3 9a9 9 0 1 1 0 7M12 7v5l3 2',
    bar_chart: 'M4 20V10h4v10M10 20V4h4v16M16 20V7h4v13',
    store: 'M3 10h18v11H3zM2 10l2-7h16l2 7M9 21v-7h6v7',
    verified_user: 'M12 2 20 5v6c0 5-3.4 9.4-8 11-4.6-1.6-8-6-8-11V5zM8 12l2.5 2.5L16 9',
    description: 'M6 2h8l4 4v16H6zM14 2v5h4M9 12h6M9 16h6',
    public: 'M12 2a10 10 0 1 0 0 20 10 10 0 0 0 0-20zM2 12h20M12 2c-5 5-5 15 0 20 5-5 5-15 0-20z',
    calculate: 'M5 2h14v20H5zM8 6h8v3H8zM8 13h1m5 0h1m-7 4h1m5 0h1',
    arrow_forward: 'M4 12h16m-7-7 7 7-7 7',
    arrow_back: 'M20 12H4m7-7-7 7 7 7',
    arrow_upward: 'M12 20V5m-6 6 6-6 6 6',
    arrow_downward: 'M12 4v15m-6-6 6 6 6-6',
    image: 'M4 4h16v16H4zM7 16l3-3 2 2 3-4 3 5M9 9h.01',
};
function replaceIcons(root) {
    const nodes = root.matches?.('.material-symbols,.material-symbols-outlined') ? [root] : [];
    nodes.push(...root.querySelectorAll?.('.material-symbols,.material-symbols-outlined') || []);
    for (const node of nodes) {
        const pathData = paths[node.textContent.trim()];
        if (!pathData || node.dataset.localIcon) continue;
        node.dataset.localIcon = 'true';
        const svg = document.createElementNS('http://www.w3.org/2000/svg', 'svg');
        svg.setAttribute('viewBox','0 0 24 24');
        svg.setAttribute('width','20'); svg.setAttribute('height','20'); svg.setAttribute('aria-hidden','true');
        const path = document.createElementNS(svg.namespaceURI, 'path');
        path.setAttribute('d',pathData); path.setAttribute('fill','none'); path.setAttribute('stroke','currentColor');
        path.setAttribute('stroke-width','1.7'); path.setAttribute('stroke-linecap','round'); path.setAttribute('stroke-linejoin','round');
        svg.append(path); node.replaceChildren(svg);
    }
}
document.addEventListener('DOMContentLoaded', () => {
    replaceIcons(document.body);
    const observer = new MutationObserver(records => records.forEach(record => record.addedNodes.forEach(node => {
        if (node.nodeType === Node.ELEMENT_NODE) replaceIcons(node);
    })));
    observer.observe(document.body, {subtree:true,childList:true});
});
