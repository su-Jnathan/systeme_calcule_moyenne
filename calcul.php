<?php
declare(strict_types=1);

/**
 * Logique de calcul (sans base de données) :
 * - validation des données envoyées par le formulaire
 * - moyenne de chaque matière (moyenne simple de ses notes)
 * - moyenne générale annuelle (moyenne des matières pondérée par les coefficients)
 */

const SEUIL_REUSSITE   = 10.0;
const SEUIL_EXCELLENCE = 15.0;

/** Échappe une valeur pour l'afficher dans le HTML. */
function e($valeur): string
{
    return htmlspecialchars((string) $valeur, ENT_QUOTES, 'UTF-8');
}

/** Convertit une saisie ("12,5", "12.5") en nombre, ou null si invalide. */
function lireNombre($valeur): ?float
{
    if (!is_scalar($valeur)) {
        return null;
    }
    $texte = str_replace(',', '.', trim((string) $valeur));
    if ($texte === '' || !is_numeric($texte)) {
        return null;
    }
    return (float) $texte;
}

/** Formate un nombre à la française : 12.5 -> "12,50". */
function formaterNote(float $valeur): string
{
    return number_format($valeur, 2, ',', ' ');
}

/** Appréciation courte selon la moyenne. */
function appreciation(float $moyenne): string
{
    return match (true) {
        $moyenne >= 16 => 'Très bien',
        $moyenne >= 14 => 'Bien',
        $moyenne >= 12 => 'Assez bien',
        $moyenne >= 10 => 'Passable',
        default        => 'Insuffisant',
    };
}

/**
 * Lit et valide le formulaire.
 *
 * @return array{0: ?array, 1: string[], 2: string, 3: string, 4: array}
 *         [résultat ou null, erreurs, nom, prénom, matières saisies (pour réafficher le formulaire)]
 */
function traiterFormulaire(array $post): array
{
    $erreurs = [];

    $nom    = trim(is_string($post['nom'] ?? null) ? $post['nom'] : '');
    $prenom = trim(is_string($post['prenom'] ?? null) ? $post['prenom'] : '');
    $motifNom = "/^[\p{L}][\p{L}\s'\-]{0,49}$/u";

    if ($nom === '' || !preg_match($motifNom, $nom)) {
        $erreurs[] = 'Le nom est obligatoire (lettres, espaces, tirets et apostrophes uniquement, 50 caractères max).';
    }
    if ($prenom === '' || !preg_match($motifNom, $prenom)) {
        $erreurs[] = 'Le prénom est obligatoire (lettres, espaces, tirets et apostrophes uniquement, 50 caractères max).';
    }

    $brutes = is_array($post['matieres'] ?? null) ? $post['matieres'] : [];
    $saisies = [];   // valeurs brutes, pour réafficher le formulaire
    $calculees = []; // matières valides, pour le calcul

    foreach ($brutes as $m) {
        if (!is_array($m)) {
            continue;
        }
        $intitule    = trim(is_string($m['nom'] ?? null) ? $m['nom'] : '');
        $coefTexte   = is_scalar($m['coef'] ?? null) ? trim((string) $m['coef']) : '';
        $notesTextes = [];
        foreach ((is_array($m['notes'] ?? null) ? $m['notes'] : []) as $n) {
            if (is_scalar($n) && trim((string) $n) !== '') {
                $notesTextes[] = trim((string) $n);
            }
        }

        // Ligne totalement vide : on l'ignore.
        if ($intitule === '' && $coefTexte === '' && $notesTextes === []) {
            continue;
        }

        $saisies[] = ['nom' => $intitule, 'coef' => $coefTexte, 'notes' => $notesTextes];
        $libelle   = $intitule !== '' ? "« $intitule »" : 'n°' . count($saisies);

        if ($intitule === '' || mb_strlen($intitule) > 60) {
            $erreurs[] = "Matière $libelle : l'intitulé est obligatoire (60 caractères max).";
        }

        $coef = lireNombre($coefTexte);
        if ($coef === null || $coef <= 0 || $coef > 20) {
            $erreurs[] = "Matière $libelle : le coefficient doit être un nombre compris entre 0 (exclu) et 20.";
        }

        if ($notesTextes === []) {
            $erreurs[] = "Matière $libelle : saisissez au moins une note.";
        }
        $notes = [];
        foreach ($notesTextes as $texte) {
            $note = lireNombre($texte);
            if ($note === null || $note < 0 || $note > 20) {
                $erreurs[] = "Matière $libelle : la note « $texte » doit être comprise entre 0 et 20.";
                continue;
            }
            $notes[] = $note;
        }

        if ($coef !== null && $notes !== []) {
            $calculees[] = ['nom' => $intitule, 'coef' => $coef, 'notes' => $notes];
        }
    }

    if ($saisies === []) {
        $erreurs[] = 'Ajoutez au moins une matière.';
    }

    if ($erreurs !== []) {
        return [null, $erreurs, $nom, $prenom, $saisies];
    }

    return [calculerResultat($calculees), [], $nom, $prenom, $saisies];
}

/** Calcule les moyennes à partir de matières déjà validées. */
function calculerResultat(array $matieres): array
{
    $lignes      = [];
    $sommePoints = 0.0;
    $sommeCoefs  = 0.0;

    foreach ($matieres as $m) {
        $moyenne = array_sum($m['notes']) / count($m['notes']);
        $points  = $moyenne * $m['coef'];

        $sommePoints += $points;
        $sommeCoefs  += $m['coef'];

        $lignes[] = [
            'nom'          => $m['nom'],
            'coef'         => $m['coef'],
            'notes'        => $m['notes'],
            'moyenne'      => $moyenne,
            'points'       => $points,
            'appreciation' => appreciation($moyenne),
        ];
    }

    $generale = $sommePoints / $sommeCoefs;

    if ($generale < SEUIL_REUSSITE) {
        $niveau  = 'encouragement';
        $titre   = 'Ne lâche rien ! ';
        $message = 'Ta moyenne est en dessous de 10, mais rien n\'est perdu. Repère les matières où tu peux progresser, '
                 . 'organise tes révisions et n\'hésite pas à demander de l\'aide : chaque effort compte !';
    } elseif ($generale <= SEUIL_EXCELLENCE) {
        $niveau  = 'felicitations';
        $titre   = 'Félicitations ! ';
        $message = 'Tu as la moyenne, bravo pour ton travail ! Continue sur cette lancée pour aller encore plus loin.';
    } else {
        $niveau  = 'excellence';
        $titre   = 'Excellent travail ! ';
        $message = 'Plus de 15 de moyenne, c\'est remarquable ! Tes efforts paient, félicitations !';
    }

    return [
        'matieres'     => $lignes,
        'generale'     => $generale,
        'sommeCoefs'   => $sommeCoefs,
        'sommePoints'  => $sommePoints,
        'appreciation' => appreciation($generale),
        'niveau'       => $niveau,
        'titre'        => $titre,
        'message'      => $message,
        'confetti'     => $generale >= SEUIL_REUSSITE,
    ];
}
