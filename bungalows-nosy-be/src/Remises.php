<?php
declare(strict_types=1);

namespace Bungalows;

use PDO;

/** Remises du devis : longue durée (R8), fidélité (R9), choix de la plus forte (R10). Tout en entiers. */
final class Remises
{
    /** R8 : pourcentage de remise selon le nombre de nuits. */
    public static function pourcentageDuree(int $nuits): int
    {
        if ($nuits >= 14) {
            return 15;
        }
        if ($nuits >= 7) {
            return 10;
        }
        return 0;
    }

    /** R9 : pourcentage de fidélité. Ne s'applique pas si une nuit au moins est de haute saison. */
    public static function pourcentageFidelite(int $sejoursTermines, bool $hauteSaison): int
    {
        if ($hauteSaison) {
            return 0;
        }
        if ($sejoursTermines >= 5) {
            return 8;
        }
        if ($sejoursTermines >= 2) {
            return 5;
        }
        return 0;
    }

    /** R10 : on garde la plus forte. En cas d'égalité, la longue durée gagne. */
    public static function choisir(int $duree, int $fidelite): array
    {
        if ($fidelite > $duree) {
            return ['type' => 'fidélité', 'pourcentage' => $fidelite];
        }
        if ($duree > 0) {
            return ['type' => 'longue durée', 'pourcentage' => $duree];
        }
        return ['type' => 'aucune', 'pourcentage' => 0];
    }

    /** Montant de la remise en ariary, arrondi à l'ariary le plus proche (0,5 vers le haut). */
    public static function montant(int $sousTotal, int $pourcentage): int
    {
        return intdiv($sousTotal * $pourcentage + 50, 100);
    }

    /** R9 : nombre de séjours terminés du client (courriel sans majuscules ni espaces autour). */
    public static function sejoursTermines(PDO $db, string $email, string $jour): int
    {
        $requete = $db->prepare(
            "SELECT COUNT(*) FROM reservation
             WHERE lower(trim(email)) = :email
               AND statut = 'CONFIRMEE'
               AND depart <= :jour"
        );
        $requete->execute([':email' => strtolower(trim($email)), ':jour' => $jour]);
        return (int) $requete->fetchColumn();
    }

    /** Remise complète : type, pourcentage, montant et net. */
    public static function calculer(PDO $db, string $email, string $jour, int $sousTotal, int $nuits, bool $hauteSaison): array
    {
        $duree = self::pourcentageDuree($nuits);
        $fidelite = self::pourcentageFidelite(self::sejoursTermines($db, $email, $jour), $hauteSaison);
        $choix = self::choisir($duree, $fidelite);
        $remise = self::montant($sousTotal, $choix['pourcentage']);

        return [
            'type' => $choix['type'],
            'pourcentage' => $choix['pourcentage'],
            'remise' => $remise,
            'net' => $sousTotal - $remise,
        ];
    }
}