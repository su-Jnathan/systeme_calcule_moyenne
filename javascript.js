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

    // Délégation d'événements pour les boutons des matières (y compris celles ajoutées ensuite)
    liste.addEventListener('click', function (evt) {
        const bouton = evt.target.closest('button');
        if (!bouton) return;
        const matiere = bouton.closest('.matiere');

        if (bouton.classList.contains('btn-ajouter-note')) {
            ajouterNote(matiere);
        } else if (bouton.classList.contains('btn-supprimer-note')) {
            const notes = matiere.querySelectorAll('.note');
            if (notes.length > 1) {
                bouton.closest('.note').remove();
            } else {
                notes[0].querySelector('input').value = '';
            }
        } else if (bouton.classList.contains('btn-supprimer-matiere')) {
            if (liste.querySelectorAll('.matiere').length > 1) {
                matiere.remove();
            } else {
                matiere.querySelectorAll('input').forEach(function (i) { i.value = ''; });
                matiere.querySelectorAll('.note').forEach(function (n, i) { if (i > 0) n.remove(); });
            }
        }
    });

    // Touche Entrée dans une note : ajoute une nouvelle note au lieu d'envoyer le formulaire
    liste.addEventListener('keydown', function (evt) {
        if (evt.key === 'Enter' && evt.target.matches('.note input')) {
            evt.preventDefault();
            ajouterNote(evt.target.closest('.matiere'));
        }
    });
})();