// Scolaris — animations légères : compteurs des statistiques et onde au clic
(function () {
    'use strict';

    var mouvementReduit = window.matchMedia && window.matchMedia('(prefers-reduced-motion: reduce)').matches;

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
