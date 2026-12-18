<?php
declare(strict_types=1);

require __DIR__ . '/vendor/autoload.php';

use Bungalows\Paiement;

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
        echo "ERREUR  $nom : obtenu " . json_encode($obtenu) . ", attendu " . json_encode($attendu) . "\n";
    }
}

// Taxe de séjour (R11) : taxe(adultes, nuits)
verifier('A  2 adultes, 3 nuits', Paiement::taxe(2, 3), 12000);
verifier('B  2 adultes, 7 nuits', Paiement::taxe(2, 7), 28000);
verifier('D  3 adultes, 5 nuits (1 enfant exonéré)', Paiement::taxe(3, 5), 30000);
verifier('F  2 adultes, 14 nuits : 7 nuits taxées', Paiement::taxe(2, 14), 28000);
verifier('H  2 adultes, 6 nuits (2 enfants exonérés)', Paiement::taxe(2, 6), 24000);

// Acompte (R12) : acompte(net, jour, arrivée)
$jour = '2026-12-18';
verifier('A  acompte', Paiement::acompte(612000, $jour, '2027-02-04'), 184000);
verifier('B  acompte', Paiement::acompte(1198800, $jour, '2027-02-08'), 360000);
verifier('D  acompte', Paiement::acompte(861120, $jour, '2027-02-08'), 259000);
verifier('D2 acompte', Paiement::acompte(889200, $jour, '2027-02-08'), 267000);
verifier('E  30 % pile, pas d\'arrondi en plus', Paiement::acompte(1350000, $jour, '2027-07-13'), 405000);
verifier('F  acompte', Paiement::acompte(3145000, $jour, '2027-03-01'), 944000);
verifier('G  arrivée dans moins de 7 jours : net entier', Paiement::acompte(2340000, '2027-02-26', '2027-03-01'), 2340000);
verifier('H  acompte', Paiement::acompte(1728000, $jour, '2027-12-28'), 519000);
verifier('Arrivée dans exactement 7 jours : 30 %', Paiement::acompte(1000000, '2027-02-22', '2027-03-01'), 300000);
verifier('Arrivée dans 6 jours : net entier', Paiement::acompte(1000000, '2027-02-23', '2027-03-01'), 1000000);
verifier('Petit net : acompte jamais au-dessus du net', Paiement::acompte(500, $jour, '2027-06-01'), 500);

echo "\n$ok OK, $ko ERREUR\n";