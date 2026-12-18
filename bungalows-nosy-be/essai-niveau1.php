<?php
declare(strict_types=1);

require __DIR__ . '/vendor/autoload.php';

use Bungalows\Base;

// Prérequis : le serveur tourne (php -S localhost:8080 -t public) dans une autre fenêtre.
$adresse = 'http://localhost:8080/devis';
$jour = '2026-12-18';

$db = Base::ouvrir();
$ids = $db->query('SELECT nom, id FROM bungalow')->fetchAll(PDO::FETCH_KEY_PAIR);

// Messages reconnus dans la page : clé => texte cherché.
$messages = [
    'date'       => 'Les dates doivent exister',
    'passe'      => 'ne peut pas être dans le passé',
    'depart'     => 'strictement après',
    'capacite'   => 'Capacité dépassée',
    'adulte'     => 'au moins un adulte',
    'duree'      => 'dépasser 30 nuits',
    'occupe'     => "n'est pas disponible",
    'acceptable' => 'demande acceptable',
];

function envoyer(string $adresse, array $champs): string
{
    $contexte = stream_context_create(['http' => [
        'method' => 'POST',
        'header' => 'Content-Type: application/x-www-form-urlencoded',
        'content' => http_build_query($champs),
        'ignore_errors' => true,
        'timeout' => 10,
    ]]);
    $page = @file_get_contents($adresse, false, $contexte);
    if ($page === false) {
        exit("Serveur injoignable : lance d'abord  php -S localhost:8080 -t public  dans une autre fenêtre.\n");
    }
    return html_entity_decode($page, ENT_QUOTES | ENT_HTML5, 'UTF-8');
}

// [bungalow, arrivée, départ, adultes, enfants, messages attendus]
$cas = [
    ['Ylang',   '2027-02-10', '2027-02-13', 2, 1, ['capacite']],
    ['Vanille', '2027-02-10', '2027-02-13', 2, 4, ['acceptable']],
    ['Vanille', '2027-02-10', '2027-02-13', 2, 5, ['capacite']],
    ['Vanille', '2027-02-10', '2027-02-13', 0, 1, ['adulte']],
    ['Vanille', '2027-02-30', '2027-03-04', 2, 0, ['date']],
    ['Vanille', '2027-02-10', '2027-02-10', 2, 0, ['depart']],
    ['Vanille', '2027-02-10', '2027-03-13', 2, 0, ['duree']],
    ['Ylang',   '2026-12-10', '2026-12-12', 2, 0, ['passe']],
    ['Ylang',   '2027-01-14', '2027-01-16', 2, 0, ['occupe']],
    ['Ylang',   '2027-01-13', '2027-01-15', 2, 0, ['occupe']],
    ['Ylang',   '2027-01-12', '2027-01-16', 2, 0, ['occupe']],
    ['Ylang',   '2027-01-16', '2027-01-18', 2, 0, ['acceptable']],
    ['Vanille', '2027-03-02', '2027-03-04', 2, 0, ['occupe']],
    ['Vanille', '2027-02-27', '2027-03-01', 2, 0, ['acceptable']],
    ['Vanille', '2027-03-08', '2027-03-10', 2, 0, ['acceptable']],
];

$ok = 0;
$ko = 0;
foreach ($cas as $n => [$nom, $arrivee, $depart, $adultes, $enfants, $attendu]) {
    $page = envoyer($adresse, [
        'id_bungalow' => $ids[$nom],
        'nom_client' => 'Test',
        'email' => 'test@exemple.mg',
        'arrivee' => $arrivee,
        'depart' => $depart,
        'adultes' => $adultes,
        'enfants' => $enfants,
        'jour' => $jour,
    ]);

    $trouves = [];
    foreach ($messages as $cle => $texte) {
        if (stripos($page, $texte) !== false) {
            $trouves[] = $cle;
        }
    }
    sort($trouves);
    sort($attendu);

    $titre = sprintf('%2d  %-7s %s -> %s  %d/%d', $n + 1, $nom, $arrivee, $depart, $adultes, $enfants);
    if (stripos($page, 'Fatal error') !== false || stripos($page, 'Stack trace') !== false) {
        $ko++;
        echo "ERREUR  $titre : erreur PHP dans la page\n";
    } elseif ($trouves === $attendu) {
        $ok++;
        echo "OK      $titre\n";
    } else {
        $ko++;
        echo "ERREUR  $titre : attendu [" . implode(', ', $attendu) . '], obtenu [' . implode(', ', $trouves) . "]\n";
    }
}

echo "\n$ok OK, $ko ERREUR\n";