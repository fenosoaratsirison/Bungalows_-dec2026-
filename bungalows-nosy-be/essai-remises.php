<?php
declare(strict_types=1);

require __DIR__ . '/vendor/autoload.php';

use Bungalows\Base;
use Bungalows\Remises;

$db = Base::ouvrir();
$jour = '2026-12-18';
$ok = 0;
$ko = 0;

function verifier(string $nom, mixed $obtenu, mixed $attendu): void
{
    global $ok, $ko;
    if ($obtenu === $attendu) {
        $ok++;
        echo "OK      $nom\n";
    } else {
        $ko++;
        echo "ERREUR  $nom : obtenu " . json_encode($obtenu, JSON_UNESCAPED_UNICODE)
            . ", attendu " . json_encode($attendu, JSON_UNESCAPED_UNICODE) . "\n";
    }
}

// Séjours terminés (R9)
verifier('Rakoto : 2 séjours terminés', Remises::sejoursTermines($db, 'rakoto@exemple.mg', $jour), 2);
verifier('Courriel avec majuscules et espaces', Remises::sejoursTermines($db, '  RAKOTO@Exemple.mg ', $jour), 2);
verifier('Faly : 5 séjours terminés', Remises::sejoursTermines($db, 'faly@exemple.mg', $jour), 5);
verifier('Inconnu : 0', Remises::sejoursTermines($db, 'inconnu@exemple.mg', $jour), 0);

// Exemples du TP : calculer(db, courriel, jour, sous-total, nuits, haute saison ?)
verifier('A  3 nuits, inconnu', Remises::calculer($db, 'inconnu@exemple.mg', $jour, 612000, 3, false),
    ['type' => 'aucune', 'pourcentage' => 0, 'remise' => 0, 'net' => 612000]);
verifier('B  7 nuits, inconnu', Remises::calculer($db, 'inconnu@exemple.mg', $jour, 1332000, 7, false),
    ['type' => 'longue durée', 'pourcentage' => 10, 'remise' => 133200, 'net' => 1198800]);
verifier('C  7 nuits, Faly (10 % bat 8 %)', Remises::calculer($db, 'faly@exemple.mg', $jour, 1332000, 7, false),
    ['type' => 'longue durée', 'pourcentage' => 10, 'remise' => 133200, 'net' => 1198800]);
verifier('D  5 nuits, Faly', Remises::calculer($db, 'faly@exemple.mg', $jour, 936000, 5, false),
    ['type' => 'fidélité', 'pourcentage' => 8, 'remise' => 74880, 'net' => 861120]);
verifier('D2 5 nuits, Rakoto', Remises::calculer($db, 'rakoto@exemple.mg', $jour, 936000, 5, false),
    ['type' => 'fidélité', 'pourcentage' => 5, 'remise' => 46800, 'net' => 889200]);
verifier('E  haute saison, Faly', Remises::calculer($db, 'faly@exemple.mg', $jour, 1350000, 5, true),
    ['type' => 'aucune', 'pourcentage' => 0, 'remise' => 0, 'net' => 1350000]);
verifier('F  14 nuits, inconnu', Remises::calculer($db, 'inconnu@exemple.mg', $jour, 3700000, 14, false),
    ['type' => 'longue durée', 'pourcentage' => 15, 'remise' => 555000, 'net' => 3145000]);

// Arrondi
verifier('Arrondi : 0,5 monte à 1', Remises::montant(10, 5), 1);
verifier('Arrondi : 0,45 descend à 0', Remises::montant(9, 5), 0);

echo "\n$ok OK, $ko ERREUR\n";