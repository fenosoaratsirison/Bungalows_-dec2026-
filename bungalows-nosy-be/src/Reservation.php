<?php
declare(strict_types=1);

namespace Bungalows;

use PDO;
use PDOException;

/** Réservation sûre (R15) : contrôle de disponibilité et insertion dans une même transaction verrouillée. */
final class Reservation
{
    /**
     * Refait les contrôles et le devis, puis enregistre la réservation.
     * Retourne ['erreurs' => [...], 'id' => int|null, 'devis' => array|null].
     */
    public static function enregistrer(PDO $db, array $saisie, string $jour): array
    {
        // Contrôles qui ne dépendent pas des autres clients : R1, R3, R4.
        $erreurs = ValidationDates::verifier($saisie['arrivee'], $saisie['depart'], $jour);
        if ($erreurs === []) {
            $erreurs = array_merge(
                ValidationCapacite::verifier($db, $saisie['id_bungalow'], $saisie['adultes'], $saisie['enfants']),
                ValidationSejour::verifier($saisie['arrivee'], $saisie['depart'], $saisie['adultes'])
            );
        }
        if ($erreurs !== []) {
            return self::refus($erreurs);
        }

        // Verrou d'écriture dès le début : un autre client qui réserve en même temps est refusé.
        try {
            $db->exec('BEGIN IMMEDIATE');
        } catch (PDOException $e) {
            if (self::estVerrouille($e)) {
                return self::refus(['Une autre réservation est en cours, réessayez dans un instant.']);
            }
            throw $e;
        }

        $termine = false;
        try {
            // R2 et R7, puis le devis et l'insertion : tout dans la transaction.
            if (!Disponibilite::estLibre($db, $saisie['id_bungalow'], $saisie['arrivee'], $saisie['depart'])) {
                $erreurs[] = "Ce bungalow n'est pas disponible à ces dates.";
            }
            $erreurs = array_merge($erreurs, Devis::verifierSejourMinimal($saisie['arrivee'], $saisie['depart']));
            if ($erreurs !== []) {
                return self::refus($erreurs);
            }

            $devis = Devis::calculer($db, $saisie, $jour);
            $id = self::inserer($db, $saisie, $devis, $jour);
            $db->exec('COMMIT');
            $termine = true;

            return ['erreurs' => [], 'id' => $id, 'devis' => $devis];
        } finally {
            // Refus ou exception : on libère toujours le verrou.
            if (!$termine) {
                $db->exec('ROLLBACK');
            }
        }
    }

    /** Insère la réservation confirmée. L'acompte est enregistré comme somme versée. */
    public static function inserer(PDO $db, array $saisie, array $devis, string $jour): int
    {
        $requete = $db->prepare(
            "INSERT INTO reservation
                (id_bungalow, nom_client, email, arrivee, depart, adultes, enfants, statut, net, taxe, verse, penalite, remboursement, cree_le)
             VALUES
                (:bungalow, :nom, :email, :arrivee, :depart, :adultes, :enfants, 'CONFIRMEE', :net, :taxe, :verse, 0, 0, :cree)"
        );
        $requete->execute([
            ':bungalow' => $saisie['id_bungalow'],
            ':nom' => $saisie['nom_client'],
            ':email' => $saisie['email'],
            ':arrivee' => $saisie['arrivee'],
            ':depart' => $saisie['depart'],
            ':adultes' => $saisie['adultes'],
            ':enfants' => $saisie['enfants'],
            ':net' => $devis['net'],
            ':taxe' => $devis['taxe'],
            ':verse' => $devis['acompte'],
            ':cree' => $jour,
        ]);

        return (int) $db->lastInsertId();
    }

    private static function refus(array $erreurs): array
    {
        return ['erreurs' => $erreurs, 'id' => null, 'devis' => null];
    }

    /** Vrai si SQLite répond « database is locked » (code 5, SQLITE_BUSY). */
    private static function estVerrouille(PDOException $e): bool
    {
        return (int) ($e->errorInfo[1] ?? 0) === 5 || stripos($e->getMessage(), 'locked') !== false;
    }
}