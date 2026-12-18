# Journal de bord individuel

**Nom et prénom :** RANARISON Antsa Rary Hanitriniaina
**Numéro étudiant :** ETU4378
**Binôme avec :** RATSIRISON Misaniaina Fenosoa Mickael (ETU4091)

## Journal

| N° | Date et heure | Niveau | Tâche réalisée | Hash du commit | Jeu d'essai vérifié | Remarque |
|---|---|---|---|---|---|---|
| 1 | 18/12 12h05 | 1 | Disponibilité (R2) : chevauchement des séjours et fermetures | `b0c7d58` | 9 cas OK (`essai-disponibilite.php`) | `<` strict : départ et arrivée le même jour acceptés |
| 2 | 18/12 12h50 | 1 | Branchement de R2 dans la route POST /devis | `ab39825` | Ylang 14 → 16 janvier : refus ; Vanille 2 → 4 mars : refus ; Ylang 16 → 18 : accepté | Contrôle R2 seulement si la demande est valide |
| 3 | 18/12 13h45 | 2 | Remises : longue durée, fidélité, plus forte (R8 à R10) | `fec7923` | Exemples A à F et arrondi : 13 OK | Fidélité absente en haute saison (exemple E) |
| 4 | 18/12 13h49 | 2 | Taxe de séjour et acompte (R11, R12) | `d9c8f51` | Exemples A, B, D, D2, E, F, G, H : 16 OK | Taxe limitée à 7 nuits ; net entier si arrivée dans moins de 7 jours |
| 5 | 18/12 14h17 | 1 | Script des 15 jeux d'essai du niveau 1, lancé après la fusion de `main` | `eff459c` | 15 jeux d'essai du TP : 15 OK | Avant la fusion : 11 OK, le message « demande acceptable » manquait |
| 6 | 18/12 14h51 | 2 | Devis complet : séjour minimal, prix des nuits, remises, taxe, acompte dans `POST /devis` | `48d6dca` | Exemples A à H : 12 OK, et exemple B dans la page | Message « demande acceptable » conservé, `reservable` à false jusqu'au niveau 3 |
| 7 | 18/12 15h28 | 3 | Réservation sûre : transaction `BEGIN IMMEDIATE`, route `POST /reserver` (R15) | `c18d1e2` | 14 OK (`essai-reservation.php`) ; réservation n° 11 enregistrée dans la page | Verrou pris dès le début ; `ROLLBACK` dans tous les cas, même après une exception |
| 8 | 18/12 15h29 | 3 | Script de preuve de concurrence | `bc3d12b` | `concurrence.php` : 2 réservations sans verrou, 1 seule avec `BEGIN IMMEDIATE` | Le second client est refusé pendant que le premier réserve, puis refusé « pas disponible » |

## Relectures croisées

À la fin de chaque niveau, relisez le code de votre binôme et notez ici une remarque.

| Niveau | Hash relu | Remarque faite à l'autre | Suite donnée (hash) |
|---|---|---|---|
| 1 | `92954a1` | R3 correcte, bungalow inconnu géré. R2 s'exécute même si R3 refuse (section 2.4) : Ylang 14 → 16 janvier, 2 adultes, 1 enfant. Message de commit peu clair. | `95bf405` |
| 1 | `6a65f80` | R4 correct : 30 nuits acceptées, 31 refusées, 0 adulte refusé. Il manque le message « demande acceptable » dans la route. | `3934b5f`, `185a4e8` |
| 2 | `5dc4449` | `Tarif.php` (R5 à R7) correct : bornes des saisons, supplément vendredi/samedi, séjour minimal 5/3/1 nuits, valeurs du TP retrouvées. La condition « haute saison » est écrite deux fois (`estHauteSaison` et `prixNuit`) : `prixNuit` pourrait appeler `estHauteSaison`. | |
| 2 | `95bf405` | `public/index.php` correct : R2 n'est contrôlée que si `$erreurs === []`. Le journal IA ajouté dans ce commit contenait du texte d'exemple (titre, nom, numéro, hashs inexistants comme `2a6b9c0`). | |

## Étiquettes de fin de niveau posées par moi

| Niveau | Étiquette Git | Hash |
|---|---|---|
| 1 | `niveau-1` (posée par mon binôme) | `185a4e8` |
| 2 | `niveau-2` (posée par mon binôme) | `2e5fe40` |
| 3 | `niveau-3` | |