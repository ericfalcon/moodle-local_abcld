# ABC Learning Design pour Moodle (`local_abcld`)

Storyboard de cours selon la méthode ABC Learning Design, et création de la structure du cours à partir de ce storyboard.

## Fonctions

- Les colonnes du storyboard sont les sections existantes du cours (ou semaines, selon le format). Cartes d'activité réparties dans ces colonnes, avec les six types d'apprentissage, la modalité, la durée et l'objectif.
- Glisser-déposer, analyse et conseils d'équilibre, graphique des types dans le temps.
- « Générer le cours » : les sections manquantes et une activité masquée par carte, au choix parmi les activités disponibles sur le site, plugins tiers compris. Celles qui demandent un fichier ou une adresse sont à ajouter à la main.
- Les cartes suivent les sections réordonnées.
- Le storyboard est inclus dans les sauvegardes, restaurations, duplications et imports de cours.
- Activités proposées selon le type d'apprentissage, réglables par type dans l'administration du plugin.
- Verbes de la taxonomie de Bloom révisée (2001) proposés pour rédiger les objectifs, ceux adaptés au type d'apprentissage en premier (listes réglables).
- Si les objectifs (outcomes) sont activés sur le site, les objectifs sont synchronisés dans les deux sens : ceux des cartes sont ajoutés au cours et reliés aux activités générées ; un objectif reformulé dans Moodle met à jour sa carte ; les objectifs existants sont proposés dans les cartes. Rien n'est supprimé automatiquement.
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

Le plugin se trouve ensuite dans chaque cours, menu « Plus » > « ABC Learning Design », et en mode édition sous forme de bouton en haut de la page du cours.

## État

Version alpha.

## Licence

GNU GPL v3 ou ultérieure.
