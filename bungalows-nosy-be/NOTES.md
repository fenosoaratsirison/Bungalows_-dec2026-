# Notes du binôme

**Binôme :** RATSIRISON Misaniaina Fenosoa Mickael (A) et RANARISON Antsa Rary Hanitriniaina (B)
**Groupe / classe :** S5 Prom 18

## Répartition du travail

| Niveau | Personne A | Personne B |
|---|---|---|
| 1 | Validation de la demande (R1, R3, R4) | Disponibilité (R2) |
| 2 | Saisons, week-end, séjour minimal (R5 à R7) | Remises, taxe, acompte (R8 à R12) |
| 3 | Annulation (R13, R14) | Réservation sûre (R9, R15) |

## Architecture choisie

Classes créées dans `src/` et rôle de chacune (une ligne par classe).
- `Base` (fournie) : connexion à SQLite.
- `Dates` (fournie) : lecture, écart en jours, ajout de jours et liste des nuits.
- `ValidationDates` (A) : règle R1, validité des dates du séjour.
- `Disponibilite` (B) : règle R2, compte en SQL les réservations confirmées et les fermetures qui chevauchent le séjour demandé.
- `Remises` (B) : règles R8 à R10, calcule la remise de longue durée et la remise de fidélité (compte en SQL les séjours terminés du client), et garde la plus forte.
- `Paiement` (B) : règles R11 et R12, calcule la taxe de séjour (7 premières nuits) et l'acompte (30 % arrondi au millier supérieur, jamais plus que le net).
- `Devis` (B) : assemble le devis (prix nuit par nuit, remise, net, taxe, total, acompte) et contrôle le séjour minimal (R7).
- `Reservation` (B) : règle R15, refait les contrôles puis enregistre la réservation dans une transaction `BEGIN IMMEDIATE`, avec `COMMIT` ou `ROLLBACK` dans tous les cas.

## Cas limites repérés (au moins 5)

| N° | Exigence | Cas limite | Décision prise | Comment vérifié |
|---|---|---|---|---|
| 1 | R2 | Arrivée le jour d'un départ (Ylang, 16 → 18 janvier 2027) | Accepté : le jour du départ n'est pas une nuit | `essai-disponibilite.php` et formulaire |
| 2 | R2 | Départ le jour du début de la fermeture (Vanille, 27 février → 1er mars 2027) | Accepté | `essai-disponibilite.php` |
| 3 | R2 | Arrivée le jour de la réouverture (Vanille, 8 → 10 mars 2027) | Accepté | `essai-disponibilite.php` |
| 4 | R2 | Réservation annulée | Ne bloque plus le bungalow | `essai-disponibilite.php` (base en mémoire) |
| 5 | R2 | Réservation à ignorer (modification d'un séjour) | Elle ne compte pas dans les conflits | `essai-disponibilite.php` |
| 6 | R9 | Une nuit du séjour est en haute saison (exemple E) | La remise de fidélité ne s'applique pas, même avec 5 séjours terminés | `essai-devis.php` |
| 7 | R11 | Séjour de plus de 7 nuits | La taxe ne compte que les 7 premières nuits (28 000 Ar pour 2 adultes) | `essai-paiement.php` |
| 8 | R12 | Arrivée dans moins de 7 jours | L'acompte est le net entier | `essai-paiement.php` |
| 9 | R15 | Deux clients réservent le même bungalow en même temps | `BEGIN IMMEDIATE` : le second est refusé, il n'y a qu'une réservation | `concurrence.php` et `essai-reservation.php` |
| 10 | R2 / R15 | Même séjour redemandé après une annulation | Accepté, car une réservation annulée ne bloque plus | `essai-reservation.php` |

## Table de décision de l'annulation

| Jours avant l'arrivée | Hors haute saison | Haute saison |
|---|---|---|
| 14 jours ou plus / 28 jours ou plus | 0 % | 0 % |
| 7 à 13 jours / 14 à 27 jours | 30 % | 30 % |
| 2 à 6 jours / 4 à 13 jours | 70 % | 70 % |
| 0 à 1 jour, arrivée dépassée / 0 à 3 jours, arrivée dépassée | 100 % | 100 % |

## Réponses aux questions

1. La condition est `arrivee < :depart AND :arrivee < depart`. En clair : deux séjours se chevauchent quand chacun commence avant que l'autre finisse. On utilise `<` et pas `<=`, car le jour du départ n'est pas une nuit.
   - 10 → 14 et 14 → 16 : pas de chevauchement (le 14 est un départ, pas une nuit).
   - 10 → 14 et 13 → 15 : chevauchement (nuit du 13).
   - 10 → 20 et 12 → 13 : chevauchement (nuit du 12).
   - 10 → 12 et 10 → 12 : chevauchement (mêmes nuits).

2. Parce que le jour du départ n'est pas une nuit : le client part le matin, donc le bungalow est libre le soir pour le suivant. Exemple : dans un hôtel, un client part à 10 h et un autre arrive à 15 h le même jour.

3. « Non applicable » (R9) : la remise n'existe pas du tout, parce qu'une condition manque. Dans l'exemple E, une nuit est en haute saison, donc la fidélité ne s'applique pas, même avec 5 séjours terminés.
   « Non cumulable » (R10) : les deux remises existent, mais on n'en garde qu'une, la plus forte. Dans l'exemple C, Faly a droit à 8 % de fidélité et à 10 % de longue durée. On garde 10 %.

4. La taxe ne compte que les 7 premières nuits (R11). Le calcul est 2 adultes × 2 000 Ar × 7 nuits = 28 000 Ar. Les 7 autres nuits ne sont pas taxées, donc la taxe est la même que pour un séjour de 7 nuits.

7. Séquence qui produit une double réservation :
   1. Alice vérifie que le bungalow est libre : c'est vrai.
   2. Bob vérifie aussi : c'est encore vrai, car Alice n'a rien enregistré.
   3. Alice insère sa réservation.
   4. Bob insère la sienne.

   Résultat : le même bungalow est réservé deux fois.
   `BEGIN IMMEDIATE` l'empêche : cette commande prend le verrou d'écriture dès le début de la transaction. Bob ne peut pas commencer tant qu'Alice n'a pas fini (`COMMIT` ou `ROLLBACK`). Quand il peut enfin commencer, il vérifie la disponibilité après l'insertion d'Alice, voit que le bungalow est pris, et il est refusé.
   Preuve : `php concurrence.php` montre 2 réservations sans verrou, et 1 seule avec `BEGIN IMMEDIATE`.

## Bogue le plus instructif

- Symptôme : une demande refusée pour capacité dépassée affichait aussi « Ce bungalow n'est pas disponible à ces dates ».
- Cause : le contrôle de disponibilité (R2) s'exécutait même quand R3 ou R4 avaient déjà refusé la demande. Il manquait la condition `$erreurs === []`, alors que le TP ne veut R2 que si la demande est valide.
- Correction : R2 n'est vérifiée que si aucune erreur n'a été trouvée (commit `95bf405`). Ensuite, R2 et R7 ont été regroupées dans un seul bloc, exécuté seulement si R1, R3 et R4 ont réussi.
- Vérification : `php essai-niveau1.php` (15 OK) et le formulaire, où seul le message de capacité s'affiche.