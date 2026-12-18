<?php
declare(strict_types=1);

// Lancer : php -S localhost:8000 -t public   (depuis le dossier du projet)
require __DIR__ . '/../vendor/autoload.php';

use Bungalows\Base;
use Bungalows\ValidationDates;
use Bungalows\Disponibilite;
use Bungalows\ValidationCapacite;
use Bungalows\ValidationSejour;
use Bungalows\Devis;
use Bungalows\Reservation;
use Bungalows\Annulation;
use Bungalows\Dates;


Flight::set('flight.views.path', __DIR__ . '/../app/views');

/**
 * Affiche la page. Variables transmises à la vue (toutes facultatives) :
 *   saisie    : tableau des champs du formulaire, pour les réafficher
 *   resultat  : ['erreurs' => [textes], 'lignes' => [[libellé, valeur], ...],
 *                'detail' => [[nuit, prix], ...], 'reservable' => true|false]
 *   message   : ['type' => 'ok' | 'erreur', 'texte' => '...']
 */
function page(array $extra = []): void
{
    $db = Base::ouvrir();
    Flight::render('accueil', array_merge([
        'bungalows' => $db->query('SELECT * FROM bungalow ORDER BY id')->fetchAll(),
        'reservations' => $db->query('SELECT r.*, b.nom AS bungalow FROM reservation r JOIN bungalow b ON b.id = r.id_bungalow ORDER BY r.arrivee, r.id')->fetchAll(),
        'jour' => jourDuFormulaire(),
        'saisie' => [],
        'resultat' => null,
        'message' => null,
    ], $extra));
}

/** Lit les champs du formulaire de demande de séjour. */
function demande(): array
{
    $d = Flight::request()->data;
    return [
        'id_bungalow' => (int) $d->id_bungalow,
        'nom_client' => trim((string) $d->nom_client),
        'email' => trim((string) $d->email),
        'arrivee' => (string) $d->arrivee,
        'depart' => (string) $d->depart,
        'adultes' => (int) $d->adultes,
        'enfants' => (int) $d->enfants,
    ];
}

/** Date du jour du formulaire (simulation). Par défaut : la vraie date du jour. */
function jourDuFormulaire(): string
{
    $jour = (string) (Flight::request()->data->jour ?: Flight::request()->query->jour);
    return $jour !== '' ? $jour : date('Y-m-d');
}

Flight::route('GET /', fn () => page());
Flight::route('POST /devis', function (): void {
    $saisie = demande();
    $jour = jourDuFormulaire();
    $erreurs = ValidationDates::verifier($saisie['arrivee'], $saisie['depart'], $jour);
    $devis = null;

    // Une date invalide arrête les autres règles, conformément à R1.
    if ($erreurs === []) {
        $db = Base::ouvrir();
        // R3 : capacité du bungalow (les refus de capacité et d'adulte pourront se cumuler).
        $erreurs = array_merge($erreurs, ValidationCapacite::verifier(
            $db,
            $saisie['id_bungalow'],
            $saisie['adultes'],
            $saisie['enfants']
        ));

        // R4 : au moins un adulte et au plus 30 nuits.
        $erreurs = array_merge($erreurs, ValidationSejour::verifier(
            $saisie['arrivee'],
            $saisie['depart'],
            $saisie['adultes']
        ));

        // R2 (disponibilité) et R7 (séjour minimal) : contrôlés seulement si R1, R3 et R4 ont réussi.
        if ($erreurs === []) {
            if (!Disponibilite::estLibre($db, $saisie['id_bungalow'], $saisie['arrivee'], $saisie['depart'])) {
                $erreurs[] = "Ce bungalow n'est pas disponible à ces dates.";
            }
            $erreurs = array_merge($erreurs, Devis::verifierSejourMinimal($saisie['arrivee'], $saisie['depart']));
        }

        // Aucun refus : calcul du devis (R5, R6, R8 à R12).
        if ($erreurs === []) {
            $devis = Devis::calculer($db, $saisie, $jour);
        }
    }

    page([
        'saisie' => $saisie,
        'jour' => $jour,
        'resultat' => $devis === null
            ? ['erreurs' => $erreurs]
            : [
                'erreurs' => [],
                'lignes' => Devis::lignes($devis),
                'detail' => $devis['detail'],
                'reservable' => true, 
            ],
        'message' => $erreurs === []
            ? ['type' => 'ok', 'texte' => 'Demande acceptable.']
            : null,
    ]);
});

Flight::route('POST /reserver', function (): void {
    $saisie = demande();
    $jour = jourDuFormulaire();
    $resultat = Reservation::enregistrer(Base::ouvrir(), $saisie, $jour);

    if ($resultat['erreurs'] !== []) {
        page([
            'saisie' => $saisie,
            'jour' => $jour,
            'resultat' => ['erreurs' => $resultat['erreurs']],
            'message' => ['type' => 'erreur', 'texte' => 'Réservation refusée.'],
        ]);
        return;
    }

    $devis = $resultat['devis'];
    page([
        'saisie' => $saisie,
        'jour' => $jour,
        'resultat' => ['erreurs' => [], 'lignes' => Devis::lignes($devis), 'detail' => $devis['detail']],
        'message' => [
            'type' => 'ok',
            'texte' => 'Réservation n° ' . $resultat['id'] . ' enregistrée. Acompte versé : '
                . number_format($devis['acompte'], 0, ',', ' ') . ' Ar.',
        ],
    ]);
});

Flight::route('POST /annuler/@id', function (string $id): void {
    $id = (int) $id;
    $jour = jourDuFormulaire();
    $db = Base::ouvrir();

    $requete = $db->prepare('SELECT * FROM reservation WHERE id = :id');
    $requete->execute(['id' => $id]);
    $reservation = $requete->fetch();

    if ($reservation === false) {
        page(['jour' => $jour, 'message' => ['type' => 'erreur', 'texte' => 'Réservation inconnue.']]);
        return;
    }
    if ($reservation['statut'] !== 'CONFIRMEE') {
        page(['jour' => $jour, 'message' => ['type' => 'erreur', 'texte' => 'Cette réservation est déjà annulée.']]);
        return;
    }
    if (Dates::lire($jour) === null) {
        page(['jour' => $jour, 'message' => ['type' => 'erreur', 'texte' => 'La date d’annulation doit être une date valide.']]);
        return;
    }
    if ($jour >= $reservation['depart']) {
        page(['jour' => $jour, 'message' => ['type' => 'erreur', 'texte' => 'Annulation refusée : le séjour est terminé ou en cours.']]);
        return;
    }

    $calcul = Annulation::calculer(
        (int) $reservation['net'],
        (int) $reservation['verse'],
        $reservation['arrivee'],
        $jour
    );

    $miseAJour = $db->prepare("UPDATE reservation
        SET statut = 'ANNULEE', penalite = :penalite, remboursement = :remboursement, annulee_le = :jour
        WHERE id = :id AND statut = 'CONFIRMEE'");
    $miseAJour->execute([
        'penalite' => $calcul['penalite'],
        'remboursement' => $calcul['remboursement'],
        'jour' => $jour,
        'id' => $id,
    ]);

    if ($miseAJour->rowCount() !== 1) {
        page(['jour' => $jour, 'message' => ['type' => 'erreur', 'texte' => 'Cette réservation ne peut plus être annulée.']]);
        return;
    }

    page([
        'jour' => $jour,
        'message' => [
            'type' => 'ok',
            'texte' => sprintf(
                'Annulation enregistrée : pénalité %d Ar, remboursement %d Ar, reste dû %d Ar.',
                $calcul['penalite'],
                $calcul['remboursement'],
                $calcul['resteDu']
            ),
        ],
    ]);
});

Flight::start();
