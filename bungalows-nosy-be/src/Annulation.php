<?php
declare(strict_types=1);

namespace Bungalows;

/** Calcul des montants d'une annulation (R13), avec seuils saisonniers (R14). */
final class Annulation
{
    /**
     * Calcule le pourcentage, la pénalité, le remboursement et le reste dû.
     * La saison dépend uniquement de la nuit d'arrivée.
     *
     * @return array{joursAvant:int, hauteSaison:bool, pourcentage:int, penalite:int, remboursement:int, resteDu:int}
     */
    public static function calculer(int $net, int $verse, string $arrivee, string $dateAnnulation): array
    {
        if ($net < 0 || $verse < 0) {
            throw new \InvalidArgumentException('Le net et le montant versé doivent être positifs ou nuls.');
        }

        if (Dates::lire($arrivee) === null || Dates::lire($dateAnnulation) === null) {
            throw new \InvalidArgumentException('Les dates doivent être valides au format AAAA-MM-JJ.');
        }

        // Positif avant l'arrivée, zéro le jour même, négatif après l'arrivée.
        $joursAvant = Dates::ecartJours($dateAnnulation, $arrivee);
        $hauteSaison = Tarif::estHauteSaison($arrivee);

        if ($joursAvant < 0) {
            $pourcentage = 100;
        } elseif ($hauteSaison) {
            $pourcentage = match (true) {
                $joursAvant >= 28 => 0,
                $joursAvant >= 14 => 30,
                $joursAvant >= 4 => 70,
                default => 100,
            };
        } else {
            $pourcentage = match (true) {
                $joursAvant >= 14 => 0,
                $joursAvant >= 7 => 30,
                $joursAvant >= 2 => 70,
                default => 100,
            };
        }

        // Arrondi au plus proche, 0,5 vers le haut, avec des entiers uniquement.
        $penalite = intdiv($net * $pourcentage + 50, 100);

        return [
            'joursAvant' => $joursAvant,
            'hauteSaison' => $hauteSaison,
            'pourcentage' => $pourcentage,
            'penalite' => $penalite,
            'remboursement' => max(0, $verse - $penalite),
            'resteDu' => max(0, $penalite - $verse),
        ];
    }
}
