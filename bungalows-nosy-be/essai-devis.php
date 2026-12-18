<?php
declare(strict_types=1);

require __DIR__ . '/vendor/autoload.php';

use Bungalows\Base;
use Bungalows\Devis;

$db = Base::ouvrir();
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
        echo "ERREUR  $nom\n   obtenu  " . json_encode($obtenu, JSON_UNESCAPED_UNICODE)
            . "\n   attendu " . json_encode($attendu, JSON_UNESCAPED_UNICODE) . "\n";
    }
}

/** Devis résumé : nuits, sous-total, type et % de remise, remise, net, taxe, acompte. */
function resume(PDO $db, int $bungalow, string $arrivee, string $depart, string $courriel, int $adultes, int $enfants, string $jour = '2026-12-18'): array
{
    $q = Devis::calculer($db, [
        'id_bungalow' => $bungalow, 'arrivee' => $arrivee, 'depart' => $depart,
        'email' => $courriel, 'adultes' => $adultes, 'enfants' => $enfants,
    ], $jour);
    return [$q['nuits'], $q['sous_total'], $q['remise']['type'], $q['remise']['pourcentage'],
        $q['remise']['remise'], $q['net'], $q['taxe'], $q['acompte']];
}

$ids = $db->query('SELECT nom, id FROM bungalow')->fetchAll(PDO::FETCH_KEY_PAIR);
$vanille = (int) $ids['Vanille'];
$baobab = (int) $ids['Baobab'];

//                                                nuits  sous-total  type            %   remise   net      taxe   acompte
verifier('A  3 nuits, inconnu',      resume($db, $vanille, '2027-02-04', '2027-02-07', 'inconnu@exemple.mg', 2, 0),
    [3, 612000, 'aucune', 0, 0, 612000, 12000, 184000]);
verifier('B  7 nuits, inconnu',      resume($db, $vanille, '2027-02-08', '2027-02-15', 'inconnu@exemple.mg', 2, 0),
    [7, 1332000, 'longue durée', 10, 133200, 1198800, 28000, 360000]);
verifier('C  7 nuits, Faly',         resume($db, $vanille, '2027-02-08', '2027-02-15', 'faly@exemple.mg', 2, 0),
    [7, 1332000, 'longue durée', 10, 133200, 1198800, 28000, 360000]);
verifier('D  5 nuits, Faly, 3+1',    resume($db, $vanille, '2027-02-08', '2027-02-13', 'faly@exemple.mg', 3, 1),
    [5, 936000, 'fidélité', 8, 74880, 861120, 30000, 259000]);
verifier('D2 5 nuits, Rakoto',       resume($db, $vanille, '2027-02-08', '2027-02-13', 'rakoto@exemple.mg', 2, 0),
    [5, 936000, 'fidélité', 5, 46800, 889200, 20000, 267000]);
verifier('E  haute saison, Faly',    resume($db, $vanille, '2027-07-13', '2027-07-18', 'faly@exemple.mg', 2, 0),
    [5, 1350000, 'aucune', 0, 0, 1350000, 20000, 405000]);
verifier('F  14 nuits, Baobab',      resume($db, $baobab, '2027-03-01', '2027-03-15', 'inconnu@exemple.mg', 2, 0),
    [14, 3700000, 'longue durée', 15, 555000, 3145000, 28000, 944000]);
verifier('G  arrivée dans moins de 7 jours', resume($db, $baobab, '2027-03-01', '2027-03-11', 'inconnu@exemple.mg', 2, 0, '2027-02-26'),
    [10, 2600000, 'longue durée', 10, 260000, 2340000, 28000, 2340000]);
verifier('H  fêtes, 2 adultes + 2 enfants', resume($db, $vanille, '2027-12-28', '2028-01-03', 'inconnu@exemple.mg', 2, 2),
    [6, 1728000, 'aucune', 0, 0, 1728000, 24000, 519000]);

// Séjour minimal (R7) : nombre de refus
verifier('R7 24 -> 27 déc 2027 : refus (5 nuits)', count(Devis::verifierSejourMinimal('2027-12-24', '2027-12-27')), 1);
verifier('R7 14 -> 16 juil 2027 : refus (3 nuits)', count(Devis::verifierSejourMinimal('2027-07-14', '2027-07-16')), 1);
verifier('R7 20 -> 23 déc 2027 : accepté', count(Devis::verifierSejourMinimal('2027-12-20', '2027-12-23')), 0);

echo "\n$ok OK, $ko ERREUR\n";