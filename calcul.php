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