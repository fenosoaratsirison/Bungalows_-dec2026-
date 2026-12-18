<?php
declare(strict_types=1);

namespace Bungalows;

use PDO;

/** Disponibilité d'un bungalow (R2). */
final class Disponibilite
{
    /** Nombre de réservations et de fermetures qui chevauchent le séjour demandé. */
    public static function conflits(
        PDO $db,
        int $idBungalow,
        string $arrivee,
        string $depart,
        ?int $ignorerReservation = null
    ): int {
        $reservations = $db->prepare("
            SELECT COUNT(*) FROM reservation
            WHERE id_bungalow = :id
              AND statut = 'CONFIRMEE'
              AND arrivee < :depart AND :arrivee < depart
              AND id <> :ignorer");
        $reservations->execute([
            'id' => $idBungalow,
            'arrivee' => $arrivee,
            'depart' => $depart,
            'ignorer' => $ignorerReservation ?? 0,
        ]);

        $fermetures = $db->prepare("
            SELECT COUNT(*) FROM fermeture
            WHERE id_bungalow = :id
              AND debut < :depart AND :arrivee < fin");
        $fermetures->execute([
            'id' => $idBungalow,
            'arrivee' => $arrivee,
            'depart' => $depart,
        ]);

        return (int) $reservations->fetchColumn() + (int) $fermetures->fetchColumn();
    }

    public static function estLibre(
        PDO $db,
        int $idBungalow,
        string $arrivee,
        string $depart,
        ?int $ignorerReservation = null
    ): bool {
        return self::conflits($db, $idBungalow, $arrivee, $depart, $ignorerReservation) === 0;
    }
}