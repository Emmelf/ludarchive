# Modèle de données

## Dictionnaire des données

Type : A alphabétique, N numérique, AN alphanumérique, D date.

### JEU

| Nom             | Description                                  | Type | Taille     | Contrainte          |
|-----------------|----------------------------------------------|------|------------|---------------------|
| id_jeu          | identifiant interne                          | N    |            | identifiant         |
| id_igdb_jeu     | identifiant du jeu chez IGDB                 | N    |            | unique, obligatoire |
| titre_jeu       | titre du jeu                                 | AN   | 255        | obligatoire         |
| slug_jeu        | titre au format URL (ex. cyberpunk-2077)     | AN   | 255        | unique, obligatoire |
| description_jeu | résumé du jeu, en anglais                    | AN   | texte long | facultative         |
| date_sortie_jeu | date de première sortie                      | D    |            | facultative         |
| type_jeu        | jeu principal, remake, remaster ou extension | A    | 20         | obligatoire         |
| jaquette_jeu    | code de l'image chez IGDB                    | AN   | 50         | facultative         |
| donnees_igdb    | réponse brute d'IGDB pour ce jeu             | JSON |            | obligatoire         |

### PLATEFORME

| Nom                | Description                              | Type | Taille | Contrainte          |
|--------------------|------------------------------------------|------|--------|---------------------|
| id_plateforme      | identifiant interne                      | N    |        | identifiant         |
| id_igdb_plateforme | identifiant de la plateforme chez IGDB   | N    |        | unique, obligatoire |
| nom_plateforme     | nom de la plateforme (ex. PlayStation 5) | AN   | 100    | obligatoire         |

### GENRE

| Nom           | Description                     | Type | Taille | Contrainte          |
|---------------|---------------------------------|------|--------|---------------------|
| id_genre      | identifiant interne             | N    |        | identifiant         |
| id_igdb_genre | identifiant du genre chez IGDB  | N    |        | unique, obligatoire |
| nom_genre     | nom du genre (ex. Role-playing) | AN   | 100    | obligatoire         |

### SOCIETE

| Nom             | Description                            | Type | Taille | Contrainte          |
|-----------------|----------------------------------------|------|--------|---------------------|
| id_societe      | identifiant interne                    | N    |        | identifiant         |
| id_igdb_societe | identifiant de la société chez IGDB    | N    |        | unique, obligatoire |
| nom_societe     | nom de la société (ex. CD Projekt RED) | AN   | 255    | obligatoire         |

## MCD

![MCD](mcd.jpg)

| Association | Lecture                                                                                       |
|-------------|-----------------------------------------------------------------------------------------------|
| SORTIR_SUR  | un jeu sort sur 0 à n plateformes ; une plateforme a 1 à n jeux                               |
| APPARTENIR  | un jeu appartient à 0 à n genres ; un genre a 1 à n jeux                                      |
| DEVELOPPER  | un jeu est développé par 0 à n sociétés ; une société développe 0 à n jeux                    |
| EDITER      | un jeu est édité par 0 à n sociétés ; une société édite 0 à n jeux                            |
| ETENDRE     | un jeu, en tant qu'extension, étend 0 ou 1 jeu ; un jeu, en tant que base, a 0 à n extensions |

## MLD

![MLD](mld.jpg)

Clé primaire soulignée sur le schéma, clé étrangère précédée de `#`.

- JEU (id_jeu, id_igdb_jeu, titre_jeu, slug_jeu, description_jeu, date_sortie_jeu, type_jeu, jaquette_jeu, #id_jeu_base)
- PLATEFORME (id_plateforme, id_igdb_plateforme, nom_plateforme)
- GENRE (id_genre, id_igdb_genre, nom_genre)
- SOCIETE (id_societe, id_igdb_societe, nom_societe)
- SORTIR_SUR (#id_jeu, #id_plateforme)
- APPARTENIR (#id_jeu, #id_genre)
- DEVELOPPER (#id_jeu, #id_societe)
- EDITER (#id_jeu, #id_societe)

Contraintes : les `id_igdb_*` et `slug_jeu` sont uniques ; `id_jeu_base` est facultatif (un jeu qui n'est pas une
extension n'a pas de jeu de base).

- **donnees_igdb en JSON.** La réponse d'IGDB est conservée telle quelle (colonne JSONB) : un jeu peut être relu sans
  rappeler IGDB, et de nouveaux champs deviennent exploitables sans modifier le schéma.
