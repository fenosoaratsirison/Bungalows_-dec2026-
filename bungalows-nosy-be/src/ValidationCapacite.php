<?php
declare(strict_types=1);

namespace Bungalows;

use PDO;

/** Validation de la règle R3 : capacité du bungalow. */
final class ValidationCapacite
{
    /**
     * Retourne un refus si le nombre de places occupées dépasse la capacité.
     * Deux enfants comptent pour une place ; un enfant isolé compte donc aussi pour une place.
     *
     * @return list<string>
     */
    public static function verifier(PDO $db, int $idBungalow, int $adultes, int $enfants): array
    {
        $requete = $db->prepare('SELECT nom, capacite FROM bungalow WHERE id = :id');
        $requete->execute(['id' => $idBungalow]);
        $bungalow = $requete->fetch();

        // L'identifiant du bungalow doit exister pour pouvoir vérifier sa capacité.
        if ($bungalow === false) {
            return ['Le bungalow choisi est invalide.'];
        }

        $placesOccupees = $adultes + (int) ceil($enfants / 2);
        if ($placesOccupees > (int) $bungalow['capacite']) {
            return [sprintf(
                'Capacité dépassée : %d place(s) demandée(s) pour %s (capacité : %d).',
                $placesOccupees,
                $bungalow['nom'],
                $bungalow['capacite']
            )];
        }

        return [];
    }
}
