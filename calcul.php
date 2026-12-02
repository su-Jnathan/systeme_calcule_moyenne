<?php
declare(strict_types=1);

const SEUIL_REUSSITE   = 10.0;
const SEUIL_EXCELLENCE = 15.0;

function e($valeur): string
{
    return htmlspecialchars((string) $valeur, ENT_QUOTES, 'UTF-8');
}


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


function formaterNote(float $valeur): string
{
    return number_format($valeur, 2, ',', ' ');
}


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
