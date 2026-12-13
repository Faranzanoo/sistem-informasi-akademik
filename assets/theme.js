// Dijalankan lebih awal agar tema/menu tersimpan langsung terpasang (tanpa kedip)
(function () {
    try {
        var t = localStorage.getItem('siak-theme');
        if (!t) { t = window.matchMedia && window.matchMedia('(prefers-color-scheme: dark)').matches ? 'dark' : 'light'; }
        document.documentElement.setAttribute('data-theme', t);
        if (localStorage.getItem('siak-side') === '1') { document.documentElement.classList.add('side-collapsed'); }
    } catch (e) { /* localStorage tidak tersedia: abaikan */ }
})();
