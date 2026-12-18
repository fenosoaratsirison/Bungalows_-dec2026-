# Notes du binôme

**Binôme :** RATSIRISON Misaniaina Fenosoa Mickael (A) et RANARISON Antsa Rary Hanitriniaina (B)
**Groupe / classe :** S5 Prom 18

## Répartition du travail

| Niveau | Personne A | Personne B |
|---|---|---|
| 1 | Validation de la demande (R1, R3, R4)|Disponibilité (R2) |
| 2 | Saisons, week-end, séjour minimal (R5 à R7) | Remises, taxe, acompte (R8 à R12) |
| 3 | Annulation (R13, R14) |  Réservation sûre (R9, R15)|

## Architecture choisie

Classes créées dans `src/` et rôle de chacune (une ligne par classe).
- `Base` (fournie) : connexion à SQLite.
- `Dates` (fournie) : lecture, écart en jours, ajout de jours et liste des nuits.
- `ValidationDates` (A) : règle R1, validité des dates du séjour.
- `Disponibilite` (B) : règle R2, compte en SQL les réservations confirmées et les fermetures qui chevauchent le séjour demandé.

## Cas limites repérés (au moins 5)

| N° | Exigence | Cas limite | Décision prise | Comment vérifié |
|---|---|---|---|---|
| 1 | R2|Arrivée le jour d'un départ (Ylang, 16 → 18 janvier 2027) |Accepté : le jour du départ n'est pas une nuit  | `essai-disponibilite.php` et formulaire |
|2 | R2 |Départ le jour du début de la fermeture (Vanille, 27 février → 1er mars 2027)|Accepté|`essai-disponibilite.php`
|3| R2 |Arrivée le jour de la réouverture (Vanille, 8 → 10 mars 2027)| Accepté | `essai-disponibilite.php`
|4| R2|Réservation annulée|Ne bloque plus le bungalow | `essai-disponibilite.php` (base en mémoire)
|5|R2|Réservation à ignorer (modification d'un séjour)| Elle ne compte pas dans les conflits |`essai-disponibilite.php`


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

 



   

## Bogue le plus instructif

Cinq lignes : le symptôme, la cause, la correction.
