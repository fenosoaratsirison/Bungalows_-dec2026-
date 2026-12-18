<?php
declare(strict_types=1);

require __DIR__ . '/vendor/autoload.php';

use Bungalows\Reservation;

// Base temporaire : la vraie base data/bungalows.sqlite n'est jamais touchée.
$fichier = sys_get_temp_dir() . DIRECTORY_SEPARATOR . 'essai-reservation-' . getmypid() . '.sqlite';

function connexion(string $fichier, bool $creer = false): PDO
{
    $db = new PDO('sqlite:' . $fichier);
    $db->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);
    $db->setAttribute(PDO::ATTR_DEFAULT_FETCH_MODE, PDO::FETCH_ASSOC);
    $db->setAttribute(PDO::ATTR_TIMEOUT, 1); // attendre le verrou 1 seconde au plus
    if ($creer) {
        $db->exec(file_get_contents(__DIR__ . '/schema.sql'));
        $db->exec(file_get_contents(__DIR__ . '/seed.sql'));
    }
    return $db;
}

function demande(int $bungalow, string $arrivee, string $depart, int $adultes = 2, int $enfants = 0, string $courriel = 'inconnu@exemple.mg'): array
{
    return [
        'id_bungalow' => $bungalow, 'nom_client' => 'Test', 'email' => $courriel,
        'arrivee' => $arrivee, 'depart' => $depart, 'adultes' => $adultes, 'enfants' => $enfants,
    ];
}

$ok = 0;
$ko = 0;
function verifier(string $nom, bool $condition, string $detail = ''): void
{
    global $ok, $ko;
    if ($condition) {
        $ok++;
        echo "OK      $nom\n";
    } else {
        $ko++;
        echo "ERREUR  $nom" . ($detail !== '' ? " : $detail" : '') . "\n";
    }
}
function contient(array $messages, string $texte): bool
{
    return stripos(implode(' | ', $messages), $texte) !== false;
}

$jour = '2026-12-18';
$db = connexion($fichier, true);
$ids = $db->query('SELECT nom, id FROM bungalow')->fetchAll(PDO::FETCH_KEY_PAIR);
$vanille = (int) $ids['Vanille'];
$ylang = (int) $ids['Ylang'];
$nbReservations = fn () => (int) $db->query('SELECT COUNT(*) FROM reservation')->fetchColumn();
$avant = $nbReservations();

// 1. Réservation acceptée : l'acompte est enregistré comme somme versée
$r = Reservation::enregistrer($db, demande($vanille, '2027-02-08', '2027-02-15'), $jour);
$ligne = $r['id'] === null ? [] : $db->query('SELECT * FROM reservation WHERE id = ' . (int) $r['id'])->fetch();
verifier('Réservation acceptée (Vanille 8 -> 15 février)', $r['erreurs'] === [] && $r['id'] !== null);
verifier('Net, taxe et versé enregistrés (1 198 800 / 28 000 / 360 000)',
    $ligne !== [] && [(int) $ligne['net'], (int) $ligne['taxe'], (int) $ligne['verse']] === [1198800, 28000, 360000],
    json_encode($ligne));
verifier('Statut CONFIRMEE', $ligne !== [] && $ligne['statut'] === 'CONFIRMEE');

// 2. Même séjour une seconde fois : refusé
$r = Reservation::enregistrer($db, demande($vanille, '2027-02-08', '2027-02-15'), $jour);
verifier('Même séjour une seconde fois : refusé (occupé)', contient($r['erreurs'], "pas disponible") && $nbReservations() === $avant + 1);

// 3. Refus de la demande : rien n'est enregistré
$r = Reservation::enregistrer($db, demande($ylang, '2027-02-10', '2027-02-13', 2, 1), $jour);
verifier('Capacité dépassée : refusé', contient($r['erreurs'], 'Capacité') && !contient($r['erreurs'], 'pas disponible'));
$r = Reservation::enregistrer($db, demande($vanille, '2027-02-30', '2027-03-04'), $jour);
verifier('Date invalide : seul ce refus', count($r['erreurs']) === 1 && contient($r['erreurs'], 'dates doivent exister'));
$r = Reservation::enregistrer($db, demande($vanille, '2027-12-24', '2027-12-27'), $jour);
verifier('Séjour minimal (R7) : refusé', contient($r['erreurs'], 'minimal'));
$r = Reservation::enregistrer($db, demande($vanille, '2027-02-20', '2027-02-22', 0, 1), $jour);
verifier('Aucun adulte : refusé', contient($r['erreurs'], 'adulte'));
verifier('Aucune ligne ajoutée par les refus', $nbReservations() === $avant + 1);

// 4. Après annulation, la même réservation est acceptée (une réservation annulée ne bloque plus)
$db->exec("UPDATE reservation SET statut = 'ANNULEE' WHERE id = " . (int) $ligne['id']);
$r = Reservation::enregistrer($db, demande($vanille, '2027-02-08', '2027-02-15'), $jour);
verifier('Après annulation : même séjour accepté', $r['erreurs'] === [] && $r['id'] !== null);

// 5. Verrou : un premier client est en cours de réservation, le second est refusé
$a = connexion($fichier);
$b = connexion($fichier);
$a->exec('BEGIN IMMEDIATE');
$r = Reservation::enregistrer($b, demande($ylang, '2027-04-10', '2027-04-12'), $jour);
verifier('Pendant qu\'un client réserve : second refusé (en cours)', contient($r['erreurs'], 'en cours') && $r['id'] === null);
$a->exec('ROLLBACK');
$r = Reservation::enregistrer($b, demande($ylang, '2027-04-10', '2027-04-12'), $jour);
verifier('Verrou libéré : la réservation passe', $r['erreurs'] === [] && $r['id'] !== null);

// 6. Exception pendant l'insertion : ROLLBACK, donc aucun verrou ne reste
$db->exec("CREATE TRIGGER echec BEFORE INSERT ON reservation BEGIN SELECT RAISE(ABORT, 'panne simulée'); END");
$exception = false;
try {
    Reservation::enregistrer($db, demande($ylang, '2027-05-10', '2027-05-12'), $jour);
} catch (PDOException $e) {
    $exception = true;
}
verifier('Exception propagée', $exception);
$c = connexion($fichier);
$libre = true;
try {
    $c->exec('BEGIN IMMEDIATE');
    $c->exec('ROLLBACK');
} catch (PDOException $e) {
    $libre = false;
}
verifier('Après l\'exception, le verrou est bien libéré (ROLLBACK)', $libre);

echo "\n$ok OK, $ko ERREUR\n";

// Nettoyage de la base temporaire
$db = $a = $b = $c = null;
@unlink($fichier);