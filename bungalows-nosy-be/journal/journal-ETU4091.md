# Journal de bord individuel

**Nom et prénom :** Ratsirison Misaniaina Fenosoa Mickael
**Numéro étudiant :** ETU4091
**Binôme avec :** RANARISON Antsa Rary Hanitriniaina (ETU4378)

## Journal

| N° | Date et heure | Niveau | Tâche réalisée | Hash du commit | Jeu d'essai vérifié | Remarque |
|---|---|---|---|---|---|---|
| 1 | 18/12 12h07 | 1 | Validation des dates (R1) | `cdc9b18` | Départ = arrivée : refus | `2027-2-5` acceptée à tort, lecture stricte du format |
| 2 | 18/12 13h25 | 1 | Contrôle de capacité  (R3) | `92954a1` | Vanille 2 / 5 enfants : refus | Arrondi supérieur oublié au premier essai |
| 3 | 18/12 13h40 | 1 | Route `POST /devis`, affichage des refus | `ab39825` | 15 essais du niveau 1 | 15 essais réussis ; les dates impossibles sont refusées, les demandes valides et indisponibles donnent le résultat attendu |
| 4 | 18/12 14h47 | 2 | Saison de chaque nuit (R5) | `5dc4449` | 1er mai, 14 juillet, 15 décembre | Haute saison de fin d'année : `ou`, pas `et` |
| 5| 18/12 14h47 | 2 | week end et sejours min R6 R7| `5dc4449` | date special et jours ferier | Haute saison de fin d'année : `ou`, pas `et`, |
| 5| 18/12 16h10 | 3 | annulation et rembourssement et penalite | `2b968ba` | essai :dans le cas ouo on annnule 30 jours avant la date reserve , annulation  10jours avant la date ,2 jours avant la date  | penalite different,la pourcentage de penalite depend de la date d'annulation |

## Relectures croisées

| Niveau | Hash relu | Remarque faite à l'autre | Suite donnée (hash) |
|---|---|---|---|
| 1 | `b73c0d8` | La requête compte deux fois les fermetures qui touchent une réservation | `7d8e3f4` |
| 2 | `3b5a8f1` | Le pourcentage de fidélité est écrit en dur à deux endroits | `f6e07c3` |

## Étiquettes de fin de niveau posées par moi

| Niveau | Étiquette Git | Hash |
|---|---|---|
| 1 | `niveau-1` | `2a6b9c0` |
| 2 |`niveau-2` | `2e5fe40` |
| 3 | `niveau-3`| `ba2427d`|
