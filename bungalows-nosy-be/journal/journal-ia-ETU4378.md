# Journal d'usage de l'IA individuel

**Nom et prénom :** RANARISON Antsa Rary Hanitriniaina
**Numéro étudiant :** ETU4378
**Binôme avec :** RATSIRISON Misaniaina Fenosoa Mickael (ETU4091)

## Règle

L'usage d'un assistant IA est **autorisé, à condition de le déclarer** dans ce journal. Vous restez responsable du code livré : vous devez pouvoir l'expliquer et le modifier en séance.

À déclarer : chaque échange qui a influencé le code, les jeux d'essai, la table de décision, les notes ou les réponses aux questions. Une ligne par échange important (pas par message). Si vous n'avez pas utilisé d'IA, écrivez-le en une phrase dans la section « Journal ».

## Journal

| N° | Heure | Outil et modèle | Demande (résumé en une phrase) | Réponse : gardée, modifiée ou rejetée | Vos modifications | Vérification faite (jeu d'essai, relecture) | Hash du commit |
|---|---|---|---|---|---|---|---|
| 1 | 10h47 | Claude | Explication de l'énoncé et des exemples de journaux | Gardée | Aucune | Énoncé relu, modèles comparés | `e230d5a` |
| 2 | 10h50 à 11h37 | idem | Mise en route du projet et de Git (serveur, clone, branche DEV) | Gardée | Port 8080, branche DEV en majuscules | Page affichée, `git branch` | `e230d5a` |
| 3 | 11h29 | idem | QCM sur le chevauchement des séjours | Gardée | Aucune | Corrigé relu | `e230d5a` |
| 4 | 12h05 | idem | Écrire `Disponibilite.php` (R2) : chevauchement des séjours et fermetures | Gardée | Aucune | `essai-disponibilite.php` : 9 cas OK | `b0c7d58` |
| 5 | 12h50 | idem | Brancher R2 dans la route `POST /devis` | Gardée | Aucune | Ylang 14 → 16 janvier : refus ; Ylang 16 → 18 : accepté | `ab39825` |
| 6 | 13h25| idem | Rédiger les réponses 1 et 2 de `NOTES.md` | Gardée | | Réponses comparées aux cas du TP | `80b951b` |
| 7 | 13h38 | idem | QCM pour vérifier les règles de remise (R8 à R10) | Gardée (explication) | Aucune | Question 4 ratée : relu la définition d'un séjour terminé dans R9 | `fec7923` |
| 8 | 13h45 | idem | Écrire `Remises.php` (R8 à R10) et `essai-remises.php` | Gardée | Aucune | `essai-remises.php` : 13 OK | `fec7923` |
| 9 | 13h49 | idem | Écrire `Paiement.php` (R11, R12) et `essai-paiement.php` | Gardée| Aucune | `essai-paiement.php` : 16 OK | `d9c8f51` |
| 10 | 14h06 | idem | Rédiger les réponses 3 et 4 de `NOTES.md` (R9, R10, taxe sur 7 nuits) | Gardée |  | Exemples C, E et B du TP | `656493e` |
| 11 | 14h17 | idem | Écrire le script `essai-niveau1.php` qui lance les 15 jeux d'essai | Gardée | Aucune | Lancé : 11 OK, puis 15 OK après la fusion de `main` | `eff459c` |
| 12 | 14h18 | idem | Comprendre l'étiquette `niveau-1` de mon binôme et fusionner `main` dans `DEV` | Gardée (explication) | Aucune | `git log` : fusion `90947c9`, puis 15 OK au script | `90947c9` |
| 13 | 14h48 | idem | Relire `Tarif.php` de mon binôme (R5 à R7) ; corriger une valeur de test fausse donnée par l'IA pour R7 | Gardée (relecture), valeur de test **rejetée** | Aucune | Valeurs de l'énoncé et bornes des saisons testées : OK | `5dc4449` |
| 14 | 14h51 | idem | Écrire `Devis.php` : séjour minimal, prix des nuits, remises, taxe, acompte | Gardée | Aucune | `essai-devis.php` : 12 OK ; exemple B affiché dans la page | `48d6dca` |
| 15 | 15h05 | idem | Écrire la réservation sûre (R15) : `Reservation.php`, transaction `BEGIN IMMEDIATE`, route `POST /reserver` | Gardée, code fourni par l'IA | Branchement dans `index.php` (use, `reservable` à true, route) ; commentaire devenu faux supprimé | `essai-reservation.php` : 14 OK ; réservation n° 11 enregistrée dans la page ; même demande refusée ensuite | `c18d1e2` |
| 16 | 15h24 | idem | Script de preuve de concurrence `concurrence.php` | Gardée, code fourni par l'IA | Aucune ; exécuté sur ma machine | `php concurrence.php` : 2 réservations sans verrou, 1 seule avec `BEGIN IMMEDIATE` | `bc3d12b` |
| 17 | 15h31 | idem | Comprendre `git ls-remote` : branche et étiquette `niveau-2`, suppression de la branche en trop | Modifiée | Première commande refusée (nom ambigu), refaite avec `refs/heads/niveau-2` | `git ls-remote origin` : l'étiquette est conservée, la branche a disparu | — |
| 18 | 15h35 | idem | Compléter `NOTES.md` : architecture, cas limites 6 à 10, réponse à la question 7, bogue instructif | Modifiée | Texte du bogue vérifié avec `git show 95bf405` : la cause a été corrigée | Relecture du fichier ; `findstr "BEGIN IMMEDIATE" NOTES.md` ; réponse Q7 comparée à la sortie de `concurrence.php` | `a5bc4f8` |
| 19 | 15h51 | idem | Relectures croisées : `Tarif.php`, route `95bf405` et journaux de mon binôme | Gardée | Constats reportés dans mon journal ; tableau remis dans les bonnes colonnes | `essai-niveau1.php` : 15 OK ; `findstr` et `git cat-file -t` sur les hashs d'exemple | `fe4c95f` |
| 20 | 15h52 | idem | Relire mon journal de bord : lignes d'exemple, tableau mal formé, heures | Gardée | Lignes 0 et 5 supprimées ; heures vérifiées avec `git log` | `git log --format="%h %ad %s"` sur chaque commit du tableau | `fe4c95f` |

## Bilan personnel (trois à cinq lignes)

1. Un cas où l'IA s'est trompée, et comment vous l'avez repéré : l'IA m'a donné une valeur de test fausse pour R7 : elle annonçait 1 nuit de séjour minimal pour le 20 → 23 décembre, alors que la bonne valeur est 3 (les nuits du 20 au 22 décembre sont en haute saison). Je l'ai repéré en relisant `Tarif.php` de mon binôme avec les valeurs de l'énoncé : son code était correct, c'est la valeur de test qui était fausse.
2. Une chose comprise grâce à elle : pourquoi une double réservation arrive quand on vérifie la disponibilité puis qu'on insère sans verrou, et comment `BEGIN IMMEDIATE` l'empêche. `concurrence.php` me l'a montré : 2 réservations sans verrou, 1 seule avec le verrou.
3. Une règle (R1 à R15) que je sais expliquer sans elle : R9 et R10. La fidélité demande 2 séjours terminés (5 %) ou 5 (8 %), et ne s'applique pas si une nuit est en haute saison. On ne cumule jamais les remises : on garde la plus forte (exemple C : 10 % de longue durée plutôt que 8 % de fidélité).
4. Ce qui a été difficile : R9, compter les séjours terminés (confirmés, avec un départ avant ou le jour de la date du jour). J'ai raté cette question au QCM. Et Git : la différence entre une branche et une étiquette (la branche `niveau-2` en trop), et la fusion de `main` dans `DEV`.
5. Ce qui a été compliqué à comprendre : la transaction. Il faut un `ROLLBACK` dans tous les cas, même après une exception, sinon le verrou reste pris et plus personne ne peut réserver.

## Déclaration

- [ ] Ce journal est complet : tous les usages de l'IA qui ont influencé mon travail y figurent.
- [ ] Je peux expliquer l'ensemble du code livré.