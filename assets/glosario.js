/* Glosario Animatek: filtro por categoria, buscador, indice A-Z y modal.
   Las definiciones ya estan en el HTML; esto solo las muestra enteras. */
(function () {
    'use strict';

    var raiz = document.querySelector('[data-agl]');
    if (!raiz) { return; }

    var items    = Array.prototype.slice.call(raiz.querySelectorAll('[data-agl-item]'));
    var buscar   = raiz.querySelector('[data-agl-buscar]');
    var filtros  = Array.prototype.slice.call(raiz.querySelectorAll('[data-agl-cat]'));
    var contador = raiz.querySelector('[data-agl-contador]');
    var vacio    = raiz.querySelector('[data-agl-vacio]');
    var catActiva = '';

    function normaliza(t) {
        return (t || '').toLowerCase().normalize('NFD').replace(/[\u0300-\u036f]/g, '');
    }

    function aplicar() {
        var q = normaliza(buscar ? buscar.value : '').trim();
        var visibles = 0;

        items.forEach(function (item) {
            var cats = (item.getAttribute('data-cats') || '').split(' ');
            var okCat = catActiva === '' || cats.indexOf(catActiva) !== -1;
            var okTexto = q === '' ||
                item.getAttribute('data-nombre').indexOf(q) !== -1 ||
                normaliza(item.textContent).indexOf(q) !== -1;
            var ok = okCat && okTexto;
            item.hidden = !ok;
            if (ok) { visibles++; }
        });

        // Ocultar los grupos de letra que se queden sin nada visible.
        Array.prototype.forEach.call(raiz.querySelectorAll('.agl-rejilla'), function (rejilla) {
            var algo = rejilla.querySelector('[data-agl-item]:not([hidden])');
            rejilla.hidden = !algo;
            var titulo = rejilla.previousElementSibling;
            if (titulo && titulo.classList.contains('agl-grupo')) { titulo.hidden = !algo; }
        });

        if (contador) {
            contador.textContent = visibles + (visibles === 1 ? ' término' : ' términos');
        }
        if (vacio) { vacio.hidden = visibles !== 0; }
    }

    if (buscar) { buscar.addEventListener('input', aplicar); }

    filtros.forEach(function (boton) {
        boton.addEventListener('click', function () {
            catActiva = boton.getAttribute('data-agl-cat') || '';
            filtros.forEach(function (b) { b.classList.toggle('is-activo', b === boton); });
            aplicar();
        });
    });

    // Modal
    var modal   = raiz.querySelector('[data-agl-modal]');
    var mTitulo = raiz.querySelector('[data-agl-modal-titulo]');
    var mTexto  = raiz.querySelector('[data-agl-modal-texto]');
    var mEnlace = raiz.querySelector('[data-agl-modal-enlace]');
    var ultimoFoco = null;

    function abrir(boton) {
        var ficha = boton.closest('[data-agl-item]');
        var def   = ficha ? ficha.querySelector('.agl-definicion') : null;
        ultimoFoco = boton;
        mTitulo.textContent = boton.getAttribute('data-titulo') || '';
        mTexto.textContent  = def ? def.textContent : '';
        mEnlace.href        = boton.getAttribute('data-url') || '#';
        modal.hidden = false;
        document.body.style.overflow = 'hidden';
        mEnlace.focus();
    }

    function cerrar() {
        modal.hidden = true;
        document.body.style.overflow = '';
        if (ultimoFoco) { ultimoFoco.focus(); }
    }

    raiz.addEventListener('click', function (e) {
        var abrirBtn = e.target.closest('[data-agl-abrir]');
        if (abrirBtn) { abrir(abrirBtn); return; }
        if (e.target.closest('[data-agl-cerrar]')) { cerrar(); }
    });

    document.addEventListener('keydown', function (e) {
        if (e.key === 'Escape' && modal && !modal.hidden) { cerrar(); }
    });

    aplicar();
}());
