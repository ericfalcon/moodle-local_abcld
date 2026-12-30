# ABC Learning Design pour Moodle (`local_abcld`)

Storyboard de cours selon la méthode ABC Learning Design, et création de la structure du cours à partir de ce storyboard.

## Fonctions

- Cartes d'activité réparties par semaine ou section (selon le format du cours), avec les six types d'apprentissage, la modalité, la durée et l'objectif.
- Glisser-déposer, analyse et conseils d'équilibre, graphique des types dans le temps.
- « Générer le cours » : une section par colonne et une activité masquée par carte (Page, Forum ou Devoir).
- Import et export compatibles [ABC Scéno](https://abc-sceno.forge.apps.education.fr/) (JSON, CSV), export PDF.

## Installation

Moodle 4.3 ou plus récent. Le dossier doit s'appeler `abcld` :

```bash
git clone https://github.com/ericfalcon/moodle_local_abcld.git local/abcld
```

```bash
php admin/cli/upgrade.php
```

## État

Version alpha. La sauvegarde et la restauration de cours n'incluent pas encore le storyboard.

## Licence

GNU GPL v3 ou ultérieure.
