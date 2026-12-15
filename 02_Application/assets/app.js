// Scolaris — thème clair/sombre, menu replié, toasts, compteurs et onde au clic
(function () {
    'use strict';

    var racine = document.documentElement;
    var mouvementReduit = window.matchMedia && window.matchMedia('(prefers-reduced-motion: reduce)').matches;
    var CLE_THEME = 'scolaris-theme';
    var CLE_BARRE = 'scolaris-barre';

    var ICONE_LUNE = '<svg class="icone" xmlns="http://www.w3.org/2000/svg" width="17" height="17" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M21 12.79A9 9 0 1 1 11.21 3 7 7 0 0 0 21 12.79z"/></svg>';
    var ICONE_SOLEIL = '<svg class="icone" xmlns="http://www.w3.org/2000/svg" width="17" height="17" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><circle cx="12" cy="12" r="4"/><path d="M12 2v2M12 20v2M4.93 4.93l1.41 1.41M17.66 17.66l1.41 1.41M2 12h2M20 12h2M6.34 17.66l-1.41 1.41M19.07 4.93l-1.41 1.41"/></svg>';

    function stocker(cle, valeur) {
        try { localStorage.setItem(cle, valeur); } catch (e) { /* stockage indisponible */ }
    }

    // ---------- Thème clair / sombre ----------
    function themeSombre() {
        return racine.getAttribute('data-theme') === 'sombre';
    }

    function majLibellesTheme() {
        var sombre = themeSombre();
        var boutons = document.querySelectorAll('.bascule-theme');
        for (var i = 0; i < boutons.length; i++) {
            var texte = sombre ? 'Passer au thème clair' : 'Passer au thème sombre';
            boutons[i].setAttribute('aria-label', texte);
            boutons[i].setAttribute('title', texte);
        }
    }

    function basculerTheme() {
        if (themeSombre()) {
            racine.removeAttribute('data-theme');
            stocker(CLE_THEME, 'clair');
        } else {
            racine.setAttribute('data-theme', 'sombre');
            stocker(CLE_THEME, 'sombre');
        }
        majLibellesTheme();
    }

    function preparerTheme() {
        var boutons = document.querySelectorAll('.bascule-theme');
        if (!boutons.length) {
            var bouton = document.createElement('button');
            bouton.type = 'button';
            bouton.className = 'bascule-theme bascule-theme-flottant';
            bouton.innerHTML = '<span class="bascule-icone bascule-lune">' + ICONE_LUNE + '</span>'
                + '<span class="bascule-icone bascule-soleil">' + ICONE_SOLEIL + '</span>';
            document.body.appendChild(bouton);
            boutons = document.querySelectorAll('.bascule-theme');
        }
        for (var i = 0; i < boutons.length; i++) {
            boutons[i].addEventListener('click', basculerTheme);
        }
        majLibellesTheme();
    }

    // ---------- Menu latéral repliable ----------
    function preparerBarre() {
        var bouton = document.querySelector('.bascule-barre');
        if (!bouton) return;
        bouton.addEventListener('click', function () {
            if (racine.getAttribute('data-barre') === 'reduite') {
                racine.removeAttribute('data-barre');
                stocker(CLE_BARRE, 'large');
            } else {
                racine.setAttribute('data-barre', 'reduite');
                stocker(CLE_BARRE, 'reduite');
            }
        });
    }

    // ---------- Messages flash en notifications ----------
    function retirerToast(toast) {
        if (!toast.parentNode) return;
        toast.classList.add('toast-sortie');
        if (mouvementReduit) {
            toast.parentNode.removeChild(toast);
            return;
        }
        setTimeout(function () {
            if (toast.parentNode) toast.parentNode.removeChild(toast);
        }, 340);
    }

    function preparerToasts() {
        var toasts = document.querySelectorAll('.toasts .alerte-flash');
        for (var i = 0; i < toasts.length; i++) {
            (function (toast) {
                var fermer = document.createElement('button');
                fermer.type = 'button';
                fermer.className = 'toast-fermer';
                fermer.setAttribute('aria-label', 'Fermer le message');
                fermer.innerHTML = '&times;';
                fermer.addEventListener('click', function () { retirerToast(toast); });
                toast.appendChild(fermer);

                var minuterie = setTimeout(function () { retirerToast(toast); }, 6500);
                toast.addEventListener('mouseenter', function () { clearTimeout(minuterie); });
                toast.addEventListener('mouseleave', function () {
                    minuterie = setTimeout(function () { retirerToast(toast); }, 2500);
                });
            })(toasts[i]);
        }
    }

    // ---------- Compteurs animés des statistiques ----------
    function animerCompteur(element) {
        var texte = element.textContent.trim();
        var morceaux = texte.match(/^([\d\s\u00A0]+)(.*)$/);
        if (!morceaux) return;
        var cible = parseInt(morceaux[1].replace(/[\s\u00A0]/g, ''), 10);
        if (isNaN(cible) || cible <= 0) return;
        var suffixe = morceaux[2];
        var debut = null;
        var duree = 900;

        function etape(instant) {
            if (debut === null) debut = instant;
            var t = Math.min(1, (instant - debut) / duree);
            var progression = 1 - Math.pow(1 - t, 3);
            var valeur = Math.round(cible * progression);
            element.textContent = String(valeur).replace(/\B(?=(\d{3})+(?!\d))/g, ' ') + suffixe;
            if (t < 1) {
                requestAnimationFrame(etape);
            } else {
                element.textContent = texte;
            }
        }

        element.textContent = '0' + suffixe;
        requestAnimationFrame(etape);
    }

    function demarrer() {
        preparerTheme();
        preparerBarre();
        preparerToasts();

        if (mouvementReduit) return;

        var compteurs = document.querySelectorAll('.valeur-stat');
        for (var i = 0; i < compteurs.length; i++) {
            animerCompteur(compteurs[i]);
        }

        document.addEventListener('click', function (evenement) {
            var bouton = evenement.target.closest ? evenement.target.closest('.bouton') : null;
            if (!bouton) return;
            var rect = bouton.getBoundingClientRect();
            var taille = Math.max(rect.width, rect.height);
            var onde = document.createElement('span');
            onde.className = 'onde';
            onde.style.width = taille + 'px';
            onde.style.height = taille + 'px';
            onde.style.left = (evenement.clientX - rect.left - taille / 2) + 'px';
            onde.style.top = (evenement.clientY - rect.top - taille / 2) + 'px';
            bouton.appendChild(onde);
            setTimeout(function () { onde.remove(); }, 600);
        });
    }

    if (document.readyState === 'loading') {
        document.addEventListener('DOMContentLoaded', demarrer);
    } else {
        demarrer();
    }
})();
