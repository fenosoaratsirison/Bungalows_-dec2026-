<?php
declare(strict_types=1);

/**
 * Preuve de concurrence : deux connexions SQLite sur le même fichier.
 *   (a) vérification puis insertion SANS verrou : double réservation ;
 *   (b) méthode protégée (BEGIN IMMEDIATE) : la seconde demande est refusée.
 * Utilise une base temporaire : la vraie base n'est jamais touchée.
 */

require __DIR__ . '/vendor/autoload.php';

use Bungalows\Devis;
use Bungalows\Disponibilite;
use Bungalows\Reservation;

function connexion(string $fichier, bool $creer = false): PDO
{
    $db = new PDO('sqlite:' . $fichier);
    $db->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);
    $db->setAttribute(PDO::ATTR_DEFAULT_FETCH_MODE, PDO::FETCH_ASSOC);
    $db->setAttribute(PDO::ATTR_TIMEOUT, 1); // attendre un verrou 1 seconde au plus, pas 60
    if ($creer) {
        $db->exec(file_get_contents(__DIR__ . '/schema.sql'));
        $db->exec(file_get_contents(__DIR__ . '/seed.sql'));
    }
    return $db;
}

function nouvelleBase(string $fichier): PDO
{
    @unlink($fichier);
    return connexion($fichier, true);
}

function demande(int $bungalow, string $nom): array
{
    return [
        'id_bungalow' => $bungalow, 'nom_client' => $nom, 'email' => strtolower($nom) . '@exemple.mg',
        'arrivee' => '2027-05-10', 'depart' => '2027-05-12', 'adultes' => 2, 'enfants' => 0,
    ];
}

function reservationsConfirmees(PDO $db, int $bungalow): int
{
    return (int) $db->query("SELECT COUNT(*) FROM reservation WHERE id_bungalow = $bungalow AND statut = 'CONFIRMEE' AND arrivee = '2027-05-10'")->fetchColumn();
}

$jour = '2026-12-18';
$fichier = sys_get_temp_dir() . DIRECTORY_SEPARATOR . 'concurrence-' . getmypid() . '.sqlite';

// ---------------------------------------------------------------------------------------------
echo "=== (a) SANS verrou : vérifier, puis insérer ===\n";
$base = nouvelleBase($fichier);
$vanille = (int) $base->query("SELECT id FROM bungalow WHERE nom = 'Vanille'")->fetchColumn();
$clientA = connexion($fichier);
$clientB = connexion($fichier);

$demandeA = demande($vanille, 'Alice');
$demandeB = demande($vanille, 'Bob');

// Les deux clients vérifient la disponibilité AVANT que l'un des deux insère.
$libreA = Disponibilite::estLibre($clientA, $vanille, $demandeA['arrivee'], $demandeA['depart']);
$libreB = Disponibilite::estLibre($clientB, $vanille, $demandeB['arrivee'], $demandeB['depart']);
echo 'Alice : bungalow libre ? ' . ($libreA ? 'oui' : 'non') . "\n";
echo 'Bob   : bungalow libre ? ' . ($libreB ? 'oui' : 'non') . "\n";

// Chacun insère, convaincu que le bungalow est libre.
if ($libreA) {
    Reservation::inserer($clientA, $demandeA, Devis::calculer($clientA, $demandeA, $jour), $jour);
}
if ($libreB) {
    Reservation::inserer($clientB, $demandeB, Devis::calculer($clientB, $demandeB, $jour), $jour);
}
$nb = reservationsConfirmees($base, $vanille);
echo "Réservations confirmées pour Vanille du 10 au 12 mai 2027 : $nb\n";
echo $nb > 1 ? "=> DOUBLE RÉSERVATION : le même bungalow est vendu deux fois.\n" : "=> pas de double réservation.\n";
$base = $clientA = $clientB = null;

// ---------------------------------------------------------------------------------------------
echo "\n=== (b) AVEC BEGIN IMMEDIATE : méthode protégée ===\n";
$base = nouvelleBase($fichier);
$clientA = connexion($fichier);
$clientB = connexion($fichier);

// Alice commence sa réservation : elle prend le verrou d'écriture.
$clientA->exec('BEGIN IMMEDIATE');
echo "Alice : BEGIN IMMEDIATE (réservation en cours, pas encore terminée)\n";

// Bob essaie pendant ce temps : sa demande est refusée.
$r = Reservation::enregistrer($clientB, demande($vanille, 'Bob'), $jour);
echo 'Bob   : ' . ($r['erreurs'] === [] ? 'accepté (anormal)' : 'refusé : ' . implode(' ', $r['erreurs'])) . "\n";

// Alice termine : vérification, insertion, COMMIT.
$demandeA = demande($vanille, 'Alice');
if (Disponibilite::estLibre($clientA, $vanille, $demandeA['arrivee'], $demandeA['depart'])) {
    Reservation::inserer($clientA, $demandeA, Devis::calculer($clientA, $demandeA, $jour), $jour);
}
$clientA->exec('COMMIT');
echo "Alice : COMMIT (réservation enregistrée)\n";

// Bob réessaie : le bungalow est maintenant pris.
$r = Reservation::enregistrer($clientB, demande($vanille, 'Bob'), $jour);
echo 'Bob   : ' . ($r['erreurs'] === [] ? 'accepté (anormal)' : 'refusé : ' . implode(' ', $r['erreurs'])) . "\n";

$nb = reservationsConfirmees($base, $vanille);
echo "Réservations confirmées pour Vanille du 10 au 12 mai 2027 : $nb\n";
echo $nb === 1 ? "=> UNE SEULE réservation : la double réservation est impossible.\n" : "=> problème : $nb réservations.\n";

$base = $clientA = $clientB = null;
@unlink($fichier);