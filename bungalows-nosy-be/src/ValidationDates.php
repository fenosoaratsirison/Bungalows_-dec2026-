<?php
declare(strict_types=1);

namespace Bungalows;

/** Validation de la règle R1 pour les dates d'un séjour. */
final class ValidationDates
{
    /**
     * Retourne au plus un message d'erreur. Un tableau vide signifie que R1 est respectée.
     * Le jour même est accepté comme date d'arrivée.
     *
     * @return list<string>
     */
    public static function verifier(string $arrivee, string $depart, string $jour): array
    {
        $dateArrivee = Dates::lire($arrivee);
        $dateDepart = Dates::lire($depart);
        $dateDuJour = Dates::lire($jour);

        // Une date invalide bloque R1 à elle seule : ne pas cumuler avec les autres erreurs.
        if ($dateArrivee === null || $dateDepart === null || $dateDuJour === null) {
            return ['Les dates doivent exister et respecter le format AAAA-MM-JJ.'];
        }

        if ($dateArrivee < $dateDuJour) {
            return ["La date d'arrivée ne peut pas être dans le passé."];
        }

        if ($dateDepart <= $dateArrivee) {
            return ["La date de départ doit être strictement après la date d'arrivée."];
        }

        return [];
    }
}
