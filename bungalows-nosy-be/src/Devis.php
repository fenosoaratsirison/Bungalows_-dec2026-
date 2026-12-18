<?php
declare(strict_types=1);

namespace Bungalows;

use PDO;

/** Devis d'un séjour : séjour minimal (R7), prix des nuits, remises, taxe, total et acompte (R5 à R12). */
final class Devis
{
    /** R7 : refuse un séjour plus court que le minimum exigé. Retourne une liste de messages (vide si tout va bien). */
    public static function verifierSejourMinimal(string $arrivee, string $depart): array
    {
        $nuits = Dates::nuits($arrivee, $depart);
        $minimum = Tarif::sejourMinimal($nuits);
        if (count($nuits) < $minimum) {
            return ["Séjour minimal de $minimum nuits pour ces dates (" . count($nuits) . ' nuit(s) demandée(s)).'];
        }
        return [];
    }

    /** Calcule le devis d'une demande déjà validée. Tous les montants sont des entiers en ariary. */
    public static function calculer(PDO $db, array $saisie, string $jour): array
    {
        $requete = $db->prepare('SELECT prix_base FROM bungalow WHERE id = :id');
        $requete->execute([':id' => $saisie['id_bungalow']]);
        $prixBase = (int) $requete->fetchColumn();

        $nuits = Dates::nuits($saisie['arrivee'], $saisie['depart']);
        $detail = [];
        $sousTotal = 0;
        $hauteSaison = false;
        foreach ($nuits as $nuit) {
            $prix = Tarif::prixNuit($prixBase, $nuit);
            $detail[] = [$nuit, $prix];
            $sousTotal += $prix;
            if (Tarif::estHauteSaison($nuit)) {
                $hauteSaison = true;
            }
        }

        $remise = Remises::calculer($db, $saisie['email'], $jour, $sousTotal, count($nuits), $hauteSaison);
        $taxe = Paiement::taxe($saisie['adultes'], count($nuits));

        return [
            'nuits' => count($nuits),
            'sous_total' => $sousTotal,
            'remise' => $remise,
            'net' => $remise['net'],
            'taxe' => $taxe,
            'total' => $remise['net'] + $taxe,
            'acompte' => Paiement::acompte($remise['net'], $jour, $saisie['arrivee']),
            'detail' => $detail,
        ];
    }

    /** Lignes du devis pour la page : [libellé, valeur]. Un entier est affiché en ariary, un texte tel quel. */
    public static function lignes(array $devis): array
    {
        $remise = $devis['remise'];
        $nomRemise = $remise['type'] === 'aucune' ? 'aucune' : $remise['type'] . ' ' . $remise['pourcentage'] . ' %';

        return [
            ['Nombre de nuits', (string) $devis['nuits']],
            ['Sous-total', $devis['sous_total']],
            ['Remise (' . $nomRemise . ')', $remise['remise']],
            ['Net', $devis['net']],
            ['Taxe de séjour (à payer sur place)', $devis['taxe']],
            ['Total', $devis['total']],
            ['Acompte à verser en ligne', $devis['acompte']],
        ];
    }
}