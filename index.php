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
function blocMatiere(string $index, array $m): string
{
    $notes = $m['notes'] !== [] ? $m['notes'] : [''];
    ob_start(); ?>
    <div class="matiere" data-index="<?= e($index) ?>">
        <div class="matiere-entete">
            <label class="champ champ-nom">
                <span>Matière</span>
                <input type="text" name="matieres[<?= e($index) ?>][nom]" value="<?= e($m['nom']) ?>"
                       placeholder="Ex : Mathématiques" maxlength="60" required>
            </label>
            <label class="champ champ-coef">
                <span>Coefficient</span>
                <input type="number" name="matieres[<?= e($index) ?>][coef]" value="<?= e($m['coef']) ?>"
                       placeholder="Ex : 4" min="0.5" max="<?= COEF_MAX ?>" step="0.5" required>
            </label>
            <button type="button" class="btn-icone btn-supprimer-matiere" title="Supprimer la matière"
                    aria-label="Supprimer la matière">✕</button>
        </div>
        <div class="notes">
            <span class="notes-titre">Notes /20</span>
            <div class="notes-liste">
                <?php foreach ($notes as $note): ?>
                    <div class="note">
                        <input type="number" name="matieres[<?= e($index) ?>][notes][]" value="<?= e($note) ?>"
                               placeholder="0 – 20" min="0" max="20" step="0.01" required>
                        <button type="button" class="btn-supprimer-note" title="Supprimer la note"
                                aria-label="Supprimer la note">−</button>
                    </div>
                <?php endforeach; ?>
                <button type="button" class="btn-ajouter-note">+ Note</button>
            </div>
        </div>
    </div>
    <?php
    return (string) ob_get_clean();
}
?>
<!DOCTYPE html>
<html lang="fr">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Calcul de moyenne annuelle</title>
    <link rel="stylesheet" href="style.css">
</head>
<body>
<canvas id="confetti" aria-hidden="true"></canvas>

<main class="conteneur">
    <header class="titre-page">
        <h1> Calcul de moyenne annuelle</h1>
        <p>Saisissez vos matières, leurs coefficients et vos notes : le système calcule la moyenne de chaque matière et votre moyenne générale.</p>
    </header>

    <?php if ($erreurs !== []): ?>
        <div class="alerte alerte-erreur" role="alert">
            <strong>Le formulaire contient des erreurs :</strong>
            <ul>
                <?php foreach ($erreurs as $erreur): ?>
                    <li><?= e($erreur) ?></li>
                <?php endforeach; ?>
            </ul>
        </div>
    <?php endif; ?>
<?php if ($resultat !== null): ?>
        <section class="carte resultat resultat-<?= e($resultat['niveau']) ?>" id="resultat"
                 data-confetti="<?= $resultat['confetti'] ? '1' : '0' ?>">
            <h2>Bulletin de <?= e($prenom) ?> <?= e(mb_strtoupper($nom)) ?></h2>

            <div class="tableau-defilant">
                <table>
                    <thead>
                    <tr>
                        <th>Matière</th>
                        <th>Notes</th>
                        <th class="num">Coef.</th>
                        <th class="num">Moyenne</th>
                        <th class="num">Points</th>
                        <th>Appréciation</th>
                    </tr>
                    </thead>
                    <tbody>
                    <?php foreach ($resultat['matieres'] as $ligne): ?>
                        <tr>
                            <td><?= e($ligne['nom']) ?></td>
                            <td class="liste-notes"><?= e(implode(' · ', array_map(
                                    fn (float $n) => rtrim(rtrim(number_format($n, 2, ',', ''), '0'), ','),
                                    $ligne['notes']
                                ))) ?></td>
                            <td class="num"><?= e(rtrim(rtrim(number_format($ligne['coef'], 2, ',', ''), '0'), ',')) ?></td>
                            <td class="num <?= $ligne['moyenne'] < SEUIL_REUSSITE ? 'rouge' : 'vert' ?>">
                                <?= e(formaterNote($ligne['moyenne'])) ?>
                            </td>
                            <td class="num"><?= e(formaterNote($ligne['points'])) ?></td>
                            <td><?= e($ligne['appreciation']) ?></td>
                        </tr>
                    <?php endforeach; ?>
                    </tbody>
                    <tfoot>
                    <tr>
                        <th colspan="2">Total</th>
                        <th class="num"><?= e(rtrim(rtrim(number_format($resultat['sommeCoefs'], 2, ',', ''), '0'), ',')) ?></th>
                        <th></th>
                        <th class="num"><?= e(formaterNote($resultat['sommePoints'])) ?></th>
                        <th></th>
                    </tr>
                    </tfoot>
                </table>
            </div>

            <div class="moyenne-generale">
                <span>Moyenne générale annuelle</span>
                <strong><?= e(formaterNote($resultat['generale'])) ?> <small>/ 20</small></strong>
                <em><?= e($resultat['appreciation']) ?></em>
            </div>

            <div class="message">
                <h3><?= e($resultat['titre']) ?></h3>
                <p><?= e($resultat['message']) ?></p>
            </div>

            <div class="actions">
                <button type="button" class="btn btn-secondaire" onclick="window.print()">🖨️ Imprimer</button>
                <a class="btn btn-secondaire" href="index.php">↺ Nouveau calcul</a>
            </div>
        </section>
    <?php endif; ?>
<form method="post" action="index.php#resultat" class="carte" id="formulaire">
        <h2>Informations de l'élève</h2>
        <div class="identite">
            <label class="champ">
                <span>Nom</span>
                <input type="text" name="nom" value="<?= e($nom) ?>" placeholder="Ex : Dupont" maxlength="50" required>
            </label>
            <label class="champ">
                <span>Prénom</span>
                <input type="text" name="prenom" value="<?= e($prenom) ?>" placeholder="Ex : Marie" maxlength="50" required>
            </label>
        </div>

        <h2>Matières</h2>
        <div id="liste-matieres">
            <?php foreach (array_values($matieres) as $i => $m): ?>
                <?= blocMatiere((string) $i, $m) ?>
            <?php endforeach; ?>
        </div>

        <button type="button" class="btn btn-secondaire" id="ajouter-matiere">+ Ajouter une matière</button>

        <div class="actions">
            <button type="submit" class="btn btn-principal">Calculer ma moyenne</button>
        </div>
    </form>
</main>

<!-- Modèle d'une matière vide, cloné par le JavaScript -->
<template id="modele-matiere">
    <?= blocMatiere('__INDEX__', ['nom' => '', 'coef' => '', 'notes' => ['']]) ?>
</template>

<script src="javascript.js"></script>
</body>
</html>
