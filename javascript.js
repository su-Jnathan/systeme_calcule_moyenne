/* ==========================================================
   Gestion dynamique du formulaire + animation de confettis
   ========================================================== */
(function () {
    'use strict';

    const liste = document.getElementById('liste-matieres');
    const modele = document.getElementById('modele-matiere');
    const boutonAjouter = document.getElementById('ajouter-matiere');

    // Index unique pour chaque nouvelle matière (évite les collisions de noms de champs)
    let prochainIndex = liste.querySelectorAll('.matiere').length;

    function ajouterMatiere() {
        const html = modele.innerHTML.replaceAll('__INDEX__', String(prochainIndex++));
        liste.insertAdjacentHTML('beforeend', html);
        const nouvelle = liste.lastElementChild;
        nouvelle.classList.add('apparition');
        nouvelle.querySelector('input').focus();
    }

    function ajouterNote(matiere) {
        const notesListe = matiere.querySelector('.notes-liste');
        const premiere = notesListe.querySelector('.note');
        const copie = premiere.cloneNode(true);
        copie.querySelector('input').value = '';
        notesListe.insertBefore(copie, notesListe.querySelector('.btn-ajouter-note'));
        copie.querySelector('input').focus();
    }

    boutonAjouter.addEventListener('click', ajouterMatiere);
})();