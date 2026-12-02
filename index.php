<?php
declare(strict_types=1);

require __DIR__ . '/calcul.php';

$resultat = null;
$erreurs  = [];
$nom      = '';
$prenom   = '';
$matieres = [];

if (($_SERVER['REQUEST_METHOD'] ?? 'GET') === 'POST') {
    [$resultat, $erreurs, $nom, $prenom, $matieres] = traiterFormulaire($_POST);
}

// Au premier affichage : une matière vide avec une note vide.
if ($matieres === []) {
    $matieres = [['nom' => '', 'coef' => '', 'notes' => ['']]];
}
