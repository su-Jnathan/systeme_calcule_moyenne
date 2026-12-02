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

    /* ---------------- Confettis ---------------- */
    const resultat = document.getElementById('resultat');
    if (resultat && resultat.dataset.confetti === '1') {
        lancerConfettis();
    }

    function lancerConfettis() {
        if (window.matchMedia('(prefers-reduced-motion: reduce)').matches) return;

        const canvas = document.getElementById('confetti');
        const ctx = canvas.getContext('2d');
        const couleurs = ['#f94144', '#f3722c', '#f9c74f', '#90be6d', '#43aa8b', '#577590', '#9b5de5', '#f15bb5'];
        const duree = 4500;      // ms pendant lesquelles de nouveaux confettis apparaissent
        const debut = performance.now();
        let particules = [];

        function redimensionner() {
            const ratio = window.devicePixelRatio || 1;
            canvas.width = window.innerWidth * ratio;
            canvas.height = window.innerHeight * ratio;
            ctx.setTransform(ratio, 0, 0, ratio, 0, 0);
        }
        redimensionner();
        window.addEventListener('resize', redimensionner);

        function creerParticule(x, y, angle, vitesse) {
            return {
                x: x, y: y,
                vx: Math.cos(angle) * vitesse,
                vy: Math.sin(angle) * vitesse,
                largeur: 6 + Math.random() * 6,
                hauteur: 8 + Math.random() * 8,
                rotation: Math.random() * Math.PI * 2,
                vRotation: (Math.random() - 0.5) * 0.3,
                oscillation: Math.random() * Math.PI * 2,
                couleur: couleurs[Math.floor(Math.random() * couleurs.length)],
                rond: Math.random() < 0.3
            };
        }

        // Deux canons dans les coins inférieurs
        function salve(nombre) {
            const w = window.innerWidth, h = window.innerHeight;
            for (let i = 0; i < nombre; i++) {
                particules.push(creerParticule(0, h, -Math.PI / 3 + (Math.random() - 0.5) * 0.6, 12 + Math.random() * 10));
                particules.push(creerParticule(w, h, -2 * Math.PI / 3 + (Math.random() - 0.5) * 0.6, 12 + Math.random() * 10));
            }
        }

        // Pluie depuis le haut
        function pluie(nombre) {
            for (let i = 0; i < nombre; i++) {
                particules.push(creerParticule(Math.random() * window.innerWidth, -20, Math.PI / 2, 2 + Math.random() * 3));
            }
        }

        salve(80);

        function animer(maintenant) {
            const ecoule = maintenant - debut;
            if (ecoule < duree) pluie(3);

            ctx.clearRect(0, 0, window.innerWidth, window.innerHeight);

            particules.forEach(function (p) {
                p.vy += 0.25;              // gravité
                p.vx *= 0.99;              // résistance de l'air
                p.vy = Math.min(p.vy, 6);  // vitesse de chute max
                p.oscillation += 0.08;
                p.x += p.vx + Math.sin(p.oscillation) * 0.8;
                p.y += p.vy;
                p.rotation += p.vRotation;

                ctx.save();
                ctx.translate(p.x, p.y);
                ctx.rotate(p.rotation);
                ctx.fillStyle = p.couleur;
                if (p.rond) {
                    ctx.beginPath();
                    ctx.arc(0, 0, p.largeur / 2, 0, Math.PI * 2);
                    ctx.fill();
                } else {
                    // Effet "retournement" du papier
                    ctx.scale(1, Math.cos(p.oscillation));
                    ctx.fillRect(-p.largeur / 2, -p.hauteur / 2, p.largeur, p.hauteur);
                }
                ctx.restore();
            });

            particules = particules.filter(function (p) { return p.y < window.innerHeight + 40; });

            if (ecoule < duree || particules.length > 0) {
                requestAnimationFrame(animer);
            } else {
                ctx.clearRect(0, 0, window.innerWidth, window.innerHeight);
                window.removeEventListener('resize', redimensionner);
            }
        }
        requestAnimationFrame(animer);
    }
})();