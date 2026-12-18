<?php
declare(strict_types=1);

namespace Bungalows;

/** Validation de la règle R4 : adultes requis et durée maximale du séjour. */
final class ValidationSejour
{
    /**
     * @return list<string>
     */
    public static function verifier(string $arrivee, string $depart, int $adultes): array
    {
        $erreurs = [];

        if ($adultes < 1) {
            $erreurs[] = 'Le séjour doit comprendre au moins un adulte.';
        }

        $nuits = Dates::ecartJours($arrivee, $depart);
        if ($nuits > 30) {
            $erreurs[] = 'Le séjour ne peut pas dépasser 30 nuits.';
        }

        return $erreurs;
    }
}
