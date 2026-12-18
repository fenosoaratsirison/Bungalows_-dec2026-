<?php
declare(strict_types=1);

namespace Bungalows;

final class Tarif
{
    /** R5 : la nuit est-elle en haute saison ? $nuit = 'AAAA-MM-JJ' */
    public static function estHauteSaison(string $nuit): bool
    {
        $date = Dates::lire($nuit);
        if ($date === null) {
            throw new \InvalidArgumentException('La nuit doit être une date valide au format AAAA-MM-JJ.');
        }

        $mmjj = (int) $date->format('md');
        return ($mmjj >= 715 && $mmjj <= 915) || $mmjj >= 1215 || $mmjj <= 105;
    }

    /** R5 + R6 : prix d'une nuit en ariary, arrondi au plus proche (0,5 vers le haut). */
    public static function prixNuit(int $prixBase, string $nuit): int
    {
        $date = Dates::lire($nuit);
        if ($date === null) {
            throw new \InvalidArgumentException('La nuit doit être une date valide au format AAAA-MM-JJ.');
        }
        if ($prixBase < 0) {
            throw new \InvalidArgumentException('Le prix de base ne peut pas être négatif.');
        }

        $mmjj = (int) $date->format('md');
        if (($mmjj >= 715 && $mmjj <= 915) || $mmjj >= 1215 || $mmjj <= 105) {
            $saison = 150;
        } elseif (($mmjj >= 501 && $mmjj <= 714) || ($mmjj >= 916 && $mmjj <= 1130)) {
            $saison = 120;
        } else {
            $saison = 100;
        }

        // ISO-8601 : 5 = vendredi, 6 = samedi. Les deux coefficients se multiplient.
        $weekEnd = in_array((int) $date->format('N'), [5, 6], true) ? 120 : 100;
        $numerateur = $prixBase * $saison * $weekEnd;

        // Ajouter la moitié du diviseur réalise l'arrondi entier, 0,5 vers le haut.
        return intdiv($numerateur + 5000, 10000);
    }

    /** R7 : nombre de nuits minimum (5, 3 ou 1). */
    public static function sejourMinimal(array $nuits): int
    {
        $minimum = 1;
        foreach ($nuits as $nuit) {
            if (!is_string($nuit)) {
                throw new \InvalidArgumentException('Chaque nuit doit être une date au format AAAA-MM-JJ.');
            }
            $date = Dates::lire($nuit);
            if ($date === null) {
                throw new \InvalidArgumentException('Chaque nuit doit être une date valide au format AAAA-MM-JJ.');
            }

            $mmjj = (int) $date->format('md');
            if ($mmjj >= 1224 || $mmjj <= 101) {
                return 5;
            }
            if (self::estHauteSaison($nuit)) {
                $minimum = 3;
            }
        }

        return $minimum;
    }
}
