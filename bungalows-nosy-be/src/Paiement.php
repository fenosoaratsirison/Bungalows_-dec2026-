<?php
declare(strict_types=1);

namespace Bungalows;

/** Taxe de séjour (R11) et acompte (R12). Tout en entiers. */
final class Paiement
{
    private const TAXE_PAR_ADULTE_ET_PAR_NUIT = 2000;
    private const NUITS_TAXEES_MAX = 7;

    /** R11 : 2 000 Ar par adulte et par nuit, sur les 7 premières nuits seulement. Les enfants sont exonérés. */
    public static function taxe(int $adultes, int $nuits): int
    {
        return self::TAXE_PAR_ADULTE_ET_PAR_NUIT * $adultes * min($nuits, self::NUITS_TAXEES_MAX);
    }

    /**
     * R12 : 30 % du net, arrondi au millier supérieur, sans dépasser le net.
     * Si l'arrivée est dans moins de 7 jours (à la date du jour), on exige le net entier.
     */
    public static function acompte(int $net, string $jour, string $arrivee): int
    {
        if (Dates::ecartJours($jour, $arrivee) < 7) {
            return $net;
        }
        $trenteIcent = intdiv($net * 30 + 99999, 100000) * 1000;   // 30 % du net, arrondi au millier supérieur
        return min($trenteIcent, $net);
    }
}