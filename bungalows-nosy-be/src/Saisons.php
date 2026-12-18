<?php
declare(strict_types=1);

namespace Bungalows;

/** Règle R5 : coefficient saisonnier applicable à la nuit d'une date donnée. */
final class Saisons
{
    /**
     * Retourne le coefficient 150 (haute saison), 120 (moyenne) ou 100 (basse).
     * La date doit être une vraie date au format AAAA-MM-JJ.
     */
    public static function coefficient(string $date): int
    {
        $nuit = Dates::lire($date);
        if ($nuit === null) {
            throw new \InvalidArgumentException('La date de nuit doit respecter le format AAAA-MM-JJ et exister.');
        }

        // MMJJ permet de comparer les périodes sans dépendre de l'année.
        $mmjj = (int) $nuit->format('md');

        // Haute saison : 15 juillet au 15 septembre, puis 15 décembre au 5 janvier.
        if (($mmjj >= 715 && $mmjj <= 915) || $mmjj >= 1215 || $mmjj <= 105) {
            return 150;
        }

        // Saison moyenne : 1er mai au 14 juillet et 16 septembre au 30 novembre.
        if (($mmjj >= 501 && $mmjj <= 714) || ($mmjj >= 916 && $mmjj <= 1130)) {
            return 120;
        }

        // Les autres dates sont en basse saison.
        return 100;
    }
}
