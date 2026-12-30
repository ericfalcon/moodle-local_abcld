# ABC Learning Design pour Moodle (`local_abcld`)

Storyboard de cours selon la méthode ABC Learning Design, et création de la structure du cours à partir de ce storyboard.

## Fonctions

- Les colonnes du storyboard sont les sections existantes du cours (ou semaines, selon le format). Cartes d'activité réparties dans ces colonnes, avec les six types d'apprentissage, la modalité, la durée et l'objectif.
- Glisser-déposer, analyse et conseils d'équilibre, graphique des types dans le temps.
- « Générer le cours » : une section par colonne et une activité masquée par carte (Page, Forum ou Devoir).
- Import et export compatibles [ABC Scéno](https://abc-sceno.forge.apps.education.fr/) (JSON, CSV), export PDF.

## Installation

Testé avec Moodle 4.3.12 et 5.3.1. Le dossier doit s'appeler `abcld`. Depuis la racine de Moodle :

Moodle 5.1 ou plus récent :

```bash
git clone https://github.com/ericfalcon/moodle_local_abcld.git public/local/abcld
```

Moodle 4.3 à 5.0 :

```bash
git clone https://github.com/ericfalcon/moodle_local_abcld.git local/abcld
```

Puis, dans les deux cas :

```bash
php admin/cli/upgrade.php
```

Le plugin se trouve ensuite dans chaque cours, menu « Plus » > « ABC Learning Design ».

## État

Version alpha. La sauvegarde et la restauration de cours n'incluent pas encore le storyboard.

## Licence

GNU GPL v3 ou ultérieure.
