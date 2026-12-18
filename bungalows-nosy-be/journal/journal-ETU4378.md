# Journal de bord individuel

**Nom et prénom :** RANARISON Antsa Rary Hanitriniaina
**Numéro étudiant :** ETU4378
**Binôme avec :** RATSIRISON Misaniaina Fenosoa Mickael (ETU4091)

## Mode d'emploi

1. Copiez ce modèle sous le nom `journal-ETU` suivi de **votre** numéro, par exemple `journal/journal-ETU1234.md`. Chaque personne du binôme tient **son propre** journal : deux fichiers, aucun conflit à la fusion.
2. Remplissez-le **au fil du travail**, une ligne par commit important (au moins un par tâche, et un par relecture croisée).
3. Le hash s'obtient avec `git log --oneline` : recopiez les 7 premiers caractères du commit qui contient le travail décrit. Il n'est connu qu'après le commit : ajoutez-le au journal, puis validez le journal dans le commit suivant.
4. Validez et poussez le fichier avec le reste (`git push`) : il fait partie du dépôt public.

Messages de commit : une phrase courte en français, à l'infinitif ou au nom. Exemple : `Ajout du contrôle de capacité`.

## Journal

| N° | Date et heure | Niveau | Tâche réalisée | Hash du commit | Jeu d'essai vérifié | Remarque |
|---|---|---|---|---|---|---|
| 0 | *(exemple)* 18/12 10h50 | 1 | Contrôle de capacité (R3) | `a1b2c3d` | Vanille 2/5 : refus | Oubli de l'arrondi supérieur, corrigé |
| 1 | 18/12 12h05 |1 |Disponibilité (R2) : chevauchement des séjours et fermetures |b0c7d58 |9 cas OK (`essai-disponibilite.php`) | `<` strict : départ et arrivée le même jour acceptés | |
| 2 | 18/12 12h50 |1 |Branchement de R2 dans la route POST /devis  | `ab39825`|Ylang 14 → 16 janvier : refus ; Vanille 2 → 4 mars : refus ; Ylang 16 → 18 : accepté  | Contrôle R2 seulement si la demande est valide  | |
| 3 |18/12 13h45  |2 |Remises : longue durée, fidélité, plus forte (R8 à R10)  | `fec7923`| Exemples A à F et arrondi : 13 OK | Fidélité absente en haute saison (exemple E) |
|4|18/12 13h49|2|Taxe de séjour et acompte (R11, R12) |`d9c8f51`|Exemples A, B, D, D2, E, F, G, H : 16 OK| Taxe limitée à 7 nuits ; net entier si arrivée dans moins de 7 jours 
| 5 | 18/12 12h50 | 2 | Prix d'une nuit, week-end, arrondi entier (R6) | `18f7a5d` | Vanille vendredi 5 février : 216 000 | Calcul en entiers, plus de `float` |
6| 18/12 14h20 |1|Script des 15 jeux d'essai du niveau 1, lancé après la fusion de `main` | `eff459c` |15 jeux d'essai du TP : 15 OK | Avant la fusion : 11 OK, le message « demande acceptable » manquait
| 7 | 18/12 14h50 | 2 | Devis complet : séjour minimal, prix des nuits, remises, taxe, acompte dans `POST /devis` | `48d6dca` | Exemples A à H : 12 OK, et exemple B dans la page | Message « demande acceptable » conservé, `reservable` à false jusqu'au niveau 3 |


## Relectures croisées

À la fin de chaque niveau, relisez le code de votre binôme et notez ici une remarque.




| Niveau | Hash relu | Remarque faite à l'autre | Suite donnée (hash) |
|---|---|---|---|
| 1 |`92954a1` |R3 correcte, bungalow inconnu géré. R2 s'exécute même si R3 refuse (section 2.4) : Ylang 14 → 16 janvier, 2 adultes, 1 enfant. Message de commit peu clair. | |
| 2 |`6a65f80` |R4 correct : 30 nuits acceptées, 31 refusées, 0 adulte refusé. Il manque le message « demande acceptable » dans la route. | |
| 3 |  | `Tarif.php` (R5 à R7) : bornes des saisons (15 juil. – 15 sept., 15 déc. – 5 janv., 1 mai – 14 juil., 16 sept. – 30 nov.), supplément vendredi/samedi, séjour minimal 5/3/1 nuits. Valeurs du TP retrouvées.|Aucun bogue. La condition « haute saison » est écrite deux fois (dans `estHauteSaison` et dans `prixNuit`) : `prixNuit` pourrait appeler `estHauteSaison` |

## Étiquettes de fin de niveau posées par moi

| Niveau | Étiquette Git | Hash |
|---|---|---|
| 1 | `niveau-1` |`185a4e8`|
| 2 | `niveau-2` | |
| 3 | `niveau-3` | |
