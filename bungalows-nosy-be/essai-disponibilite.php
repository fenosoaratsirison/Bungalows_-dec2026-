<?php
// À lancer avec : php essai-disponibilite.php
require __DIR__ . '/vendor/autoload.php';

use Bungalows\Base;
use Bungalows\Disponibilite;

$db = Base::ouvrir();

function idBungalow(PDO $db, string $nom): int
{
    $r = $db->prepare('SELECT id FROM bungalow WHERE nom = ?');
    $r->execute([$nom]);
    return (int) $r->fetchColumn();
}

// [bungalow, arrivée, départ, libre attendu ?]
$cas = [
    ['Ylang',   '2027-01-14', '2027-01-16', false], // séjour de Rasoa
    ['Ylang',   '2027-01-13', '2027-01-15', false], // une nuit en commun
    ['Ylang',   '2027-01-12', '2027-01-16', false],
    ['Ylang',   '2027-01-16', '2027-01-18', true],  // arrivée le jour d'un départ
    ['Vanille', '2027-03-02', '2027-03-04', false], // fermeture
    ['Vanille', '2027-02-27', '2027-03-01', true],  // départ le jour de la fermeture
    ['Vanille', '2027-03-08', '2027-03-10', true],  // arrivée le jour de la réouverture
];

foreach ($cas as [$nom, $a, $d, $attendu]) {
    $obtenu = Disponibilite::estLibre($db, idBungalow($db, $nom), $a, $d);
    echo ($obtenu === $attendu ? 'OK     ' : 'ERREUR ') . "$nom $a -> $d\n";
}

// Ignorer une réservation précise (Rakoto, Ylang du 10 au 14 janvier)
$r = $db->prepare("SELECT id FROM reservation WHERE email = 'rakoto@exemple.mg' AND arrivee = '2027-01-10'");
$r->execute();
$idRakoto = (int) $r->fetchColumn();
$ylang = idBungalow($db, 'Ylang');
$sans = Disponibilite::estLibre($db, $ylang, '2027-01-10', '2027-01-14');
$avec = Disponibilite::estLibre($db, $ylang, '2027-01-10', '2027-01-14', $idRakoto);
echo (($sans === false && $avec === true) ? 'OK     ' : 'ERREUR ') . "ignorer une réservation\n";

// Une réservation annulée ne bloque pas (base vide en mémoire)
$m = Base::enMemoire();
$m->exec("INSERT INTO bungalow (id, nom, capacite, prix_base) VALUES (1, 'Test', 2, 100000)");
$m->exec("INSERT INTO reservation (id_bungalow, nom_client, email, arrivee, depart, adultes, statut, net, taxe, verse, cree_le)
          VALUES (1, 'Test', 'test@exemple.mg', '2027-05-10', '2027-05-14', 2, 'ANNULEE', 0, 0, 0, '2026-12-18')");
echo (Disponibilite::estLibre($m, 1, '2027-05-10', '2027-05-14') ? 'OK     ' : 'ERREUR ') . "réservation annulée ne bloque pas\n";