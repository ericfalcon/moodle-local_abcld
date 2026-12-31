<?php
// This file is part of Moodle - http://moodle.org/
//
// Moodle is free software: you can redistribute it and/or modify
// it under the terms of the GNU General Public License as published by
// the Free Software Foundation, either version 3 of the License, or
// (at your option) any later version.
//
// Moodle is distributed in the hope that it will be useful,
// but WITHOUT ANY WARRANTY; without even the implied warranty of
// MERCHANTABILITY or FITNESS FOR A PARTICULAR PURPOSE.  See the
// GNU General Public License for more details.
//
// You should have received a copy of the GNU General Public License
// along with Moodle.  If not, see <http://www.gnu.org/licenses/>.

/**
 * French strings for local_abcld.
 *
 * @package    local_abcld
 * @copyright  2026 Eric Falcon
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */

defined('MOODLE_INTERNAL') || die();

$string['abcld:manage'] = 'Modifier le storyboard ABC Learning Design';
$string['abcld:view'] = 'Voir le storyboard ABC Learning Design';
$string['activityauto'] = 'Automatique (selon le type d’apprentissage)';
$string['activityother'] = 'Autres activités';
$string['activitysuited'] = 'Adaptées à ce type d’apprentissage';
$string['addcard'] = 'Ajouter une activité d’apprentissage';
$string['addsection'] = 'Ajouter une section';
$string['addweek'] = 'Ajouter une semaine';
$string['advice_dominant'] = '{$a->type} représente {$a->percent} % du temps d’apprentissage : pensez à varier les types d’apprentissage.';
$string['advice_emptyweek'] = '« {$a} » est vide, entre des colonnes qui comportent des activités.';
$string['advice_heavyweek'] = '« {$a->week} » est chargée : {$a->minutes} min pour une moyenne de {$a->average} min.';
$string['advice_missing'] = 'Aucune activité de type : {$a}. Est-ce voulu ?';
$string['advice_noassessment'] = 'Aucune activité n\'est évaluée. Prévoyez comment les apprenants sauront ce qu\'ils ont appris.';
$string['advice_noduration'] = '« {$a} » n’a pas de temps d’apprentissage.';
$string['advice_noformative'] = 'Aucune évaluation formative : les apprenants n\'ont pas de retour avant d\'être notés.';
$string['advice_none'] = 'Aucun conseil : le storyboard semble équilibré.';
$string['advice_noobjective'] = '« {$a} » n’a pas d’objectif d’apprentissage.';
$string['advice_uncovered'] = 'Aucune activité ne vise l’objectif du cours « {$a} ».';
$string['analysis'] = 'Analyse et conseils';
$string['assessment'] = 'Évaluation';
$string['assessment_formative'] = 'Évaluation formative';
$string['assessment_help'] = 'Formative : aide à progresser, avec un retour. Sommative : compte dans le résultat du cours.';
$string['assessment_none'] = 'Non évaluée';
$string['assessment_summative'] = 'Évaluation sommative';
$string['bloom_analyse'] = 'Analyser';
$string['bloom_analyse_verbs'] = 'Analyser, Différencier, Organiser, Attribuer, Distinguer, Examiner, Structurer, Décomposer';
$string['bloom_apply'] = 'Appliquer';
$string['bloom_apply_verbs'] = 'Appliquer, Exécuter, Mettre en œuvre, Utiliser, Réaliser, Résoudre, Démontrer, Calculer';
$string['bloom_create'] = 'Créer';
$string['bloom_create_verbs'] = 'Créer, Générer, Planifier, Produire, Concevoir, Construire, Formuler, Élaborer, Développer, Rédiger';
$string['bloom_evaluate'] = 'Évaluer';
$string['bloom_evaluate_verbs'] = 'Évaluer, Vérifier, Critiquer, Juger, Justifier, Argumenter, Apprécier, Défendre';
$string['bloom_remember'] = 'Mémoriser';
$string['bloom_remember_verbs'] = 'Reconnaître, Rappeler, Identifier, Lister, Nommer, Définir, Décrire, Localiser';
$string['bloom_understand'] = 'Comprendre';
$string['bloom_understand_verbs'] = 'Expliquer, Interpréter, Résumer, Classer, Comparer, Déduire, Illustrer, Reformuler';
$string['bloomchoose'] = 'Taxonomie de Bloom (2001)';
$string['bloomnone'] = 'Choisir un verbe…';
$string['bloomverb'] = 'Verbe d’action';
$string['bloomverb_help'] = 'Verbes de la taxonomie de Bloom révisée (Anderson et Krathwohl, 2001). Les verbes adaptés au type d’apprentissage sont listés en premier, avec leur niveau. Le verbe choisi est placé au début de l’objectif d’apprentissage, qu’il reste à compléter.';
$string['boardlabel'] = 'Colonnes du storyboard';
$string['cardactivity'] = 'Activité Moodle';
$string['cardactivity_help'] = 'L’activité que « Générer le cours » créera. Les activités adaptées au type d’apprentissage sont listées en premier, puis les autres autorisées dans ce cours. « Automatique » en choisit une habituelle.';
$string['carddeleted'] = 'Activité d’apprentissage supprimée.';
$string['carddescription'] = 'Description';
$string['cardduration'] = 'Temps d’apprentissage de l’étudiant (minutes)';
$string['cardduration_help'] = 'Temps estimé que l’étudiant consacre à cette activité, en minutes.';
$string['cardmodality'] = 'Modalité';
$string['cardobjective'] = 'Objectif d’apprentissage';
$string['cardobjective_help'] = 'Ce que l’étudiant doit être capable de faire après cette activité. Si les objectifs sont activés sur le site, il est aussi ajouté aux objectifs du cours et relié à l’activité générée.';
$string['cardsaved'] = 'Activité d’apprentissage enregistrée.';
$string['cardsection'] = 'Section';
$string['cardtitle'] = 'Titre';
$string['cardtype'] = 'Type d’apprentissage';
$string['cardtype_help'] = 'Choisissez le type d’apprentissage ABC Learning Design qui décrit le mieux ce que fait l’étudiant : acquisition, collaboration, discussion, investigation, pratique ou production.';
$string['cardweek'] = 'Semaine';
$string['chart'] = 'Profil des types d’apprentissage';
$string['charthelp'] = 'Temps d’apprentissage par semaine ou section, réparti par type d’apprentissage';
$string['confirmdelete'] = 'Supprimer l’activité d’apprentissage « {$a} » ?';
$string['courseoutcome'] = 'Objectif existant du cours';
$string['courseoutcomenone'] = 'Aucun : utiliser l’objectif saisi ci-dessous';
$string['credit'] = 'La méthode ABC Learning Design de Clive Young et Nataša Perović, UCL (2015), est sous licence <a href="https://creativecommons.org/licenses/by-nc-sa/4.0/">CC BY-NC-SA 4.0</a>. Types d\'apprentissage : Laurillard, D. (2012). Ressources originales sur <a href="https://abc-ld.org">abc-ld.org</a>. Ce plugin est une réalisation indépendante, non cautionnée par UCL.';
$string['deletenamed'] = 'Supprimer : {$a}';
$string['dominantthreshold'] = 'Seuil de type d’apprentissage dominant (%)';
$string['dominantthreshold_desc'] = 'Le vérificateur d’équilibre alerte quand un type d’apprentissage dépasse cette part du temps total.';
$string['draghelp'] = 'Glissez-déposez les cartes, ou utilisez leurs boutons fléchés, pour les réordonner ou les changer de semaine ou de section.';
$string['editcard'] = 'Modifier l’activité d’apprentissage';
$string['editnamed'] = 'Modifier : {$a}';
$string['emptyweek'] = 'Aucune activité pour le moment.';
$string['exportcsv'] = 'Tableur (.csv)';
$string['exportd2i'] = 'ABC Learning Design, abc.d2i.show (.json)';
$string['exportfor'] = 'Exporter pour';
$string['exportgrid'] = 'Grille de scénarisation ABC Learning Design, cestpassicomplexe (.json)';
$string['exportldj'] = 'Learning Designer, UCL (.ldj, expérimental)';
$string['exportpdf'] = 'PDF (à imprimer ou partager)';
$string['exportscenar'] = 'Scenar (.ods)';
$string['exportsceno'] = 'ABC Scéno (.json)';
$string['exportshape'] = 'ABC shape tool d\'UCL, heures par type (.ods)';
$string['formatnosections'] = 'Ce format de cours n’a pas de sections : le cours ne peut pas être généré depuis le storyboard.';
$string['generate'] = 'Générer le cours';
$string['generateconfirm'] = 'Générer les sections et les activités masquées du cours à partir de ce storyboard ?';
$string['generated'] = '{$a->created} activités créées, {$a->skipped} ignorées, {$a->failed} en échec.';
$string['generatefailed'] = 'Impossible de créer « {$a->title} » : {$a->error}';
$string['generatehelp'] = 'Crée les sections manquantes et une activité masquée par carte (celle choisie sur la carte, ou suggérée par son type d’apprentissage). Les cartes déjà générées sont ignorées : vous pouvez relancer la génération.';
$string['generatemanual'] = '« {$a->title} » : {$a->module} demande des réglages que vous seul pouvez fournir (fichier, adresse, contenu…). <a href="{$a->url}">L’ajouter à la main</a>.';
$string['generateunavailable'] = '« {$a} » : aucune activité adaptée n’est disponible dans ce cours.';
$string['import'] = 'Importer';
$string['importbadfile'] = 'Ce fichier n’est pas un scénario ABC Scéno.';
$string['imported'] = '{$a->added} activités importées, {$a->skipped} doublons ignorés, {$a->replaced} valeurs non reconnues remplacées par défaut. Les niveaux ICAP, restrictions, liens et données tutorales ne sont pas importés.';
$string['importfile'] = 'Fichier JSON ou CSV';
$string['importfile_help'] = 'Un scénario enregistré par ABC Scéno (.json), ou un tableur enregistré en CSV avec au moins une colonne « Activité » (ou « Titre »). Un classeur Excel doit d’abord être enregistré en CSV.';
$string['importinstructions'] = 'Consignes';
$string['importnocards'] = 'Aucune activité trouvée dans ce fichier.';
$string['importnotitlecolumn'] = 'Aucune colonne « Activité » ou « Titre » sur la première ligne du fichier.';
$string['importprod'] = 'Production attendue';
$string['importreplace'] = 'Remplacer le storyboard';
$string['importreplacedesc'] = 'Supprimer d’abord les cartes actuelles (les activités déjà créées dans le cours sont conservées)';
$string['importtitle'] = 'Importer depuis ABC Scéno';
$string['importtoomany'] = 'Le fichier contient plus de {$a} activités.';
$string['importuntitled'] = 'Activité sans titre';
$string['intro'] = 'Concevez votre cours avec la méthode ABC Learning Design : placez les activités d’apprentissage sur les semaines ou sections du cours, à l’aide des six types d’apprentissage.';
$string['invalidduration'] = 'Saisissez une durée comprise entre 0 et 10080 minutes.';
$string['invalidtype'] = 'Type d’apprentissage invalide.';
$string['invalidweek'] = 'Saisissez un nombre compris entre 1 et 100.';
$string['minutes'] = 'min';
$string['modality_asynchronous'] = 'Distanciel asynchrone';
$string['modality_inperson'] = 'Présentiel';
$string['modality_synchronous'] = 'Distanciel synchrone';
$string['movedown'] = 'Descendre : {$a}';
$string['movenext'] = 'Déplacer dans la colonne suivante : {$a}';
$string['moveprevious'] = 'Déplacer dans la colonne précédente : {$a}';
$string['moveup'] = 'Monter : {$a}';
$string['nocards'] = 'Ce storyboard est vide. Commencez par ajouter les activités d’apprentissage de votre cours.';
$string['outcomescale'] = 'Objectif d’apprentissage atteint';
$string['outcomescaleitems'] = 'Pas encore atteint,Atteint';
$string['pluginname'] = 'ABC Learning Design';
$string['privacy:metadata'] = 'Le plugin ABC Learning Design ne stocke que des données de conception de cours, aucune donnée personnelle.';
$string['pull'] = 'Récupérer les activités du cours';
$string['pulled'] = '{$a} cartes ajoutées depuis le cours. Vérifiez leur type d\'apprentissage et saisissez leur durée.';
$string['pullednone'] = 'Toutes les activités des sections du cours ont déjà leur carte.';
$string['sectionnumber'] = 'Section {$a}';
$string['type_acquisition'] = 'Acquisition';
$string['type_acquisition_desc'] = 'Apprendre en lisant, regardant et écoutant.';
$string['type_collaboration'] = 'Collaboration';
$string['type_collaboration_desc'] = 'Apprendre en travaillant avec d’autres pour produire ensemble.';
$string['type_discussion'] = 'Discussion';
$string['type_discussion_desc'] = 'Apprendre en questionnant, débattant et échangeant des idées.';
$string['type_investigation'] = 'Investigation';
$string['type_investigation_desc'] = 'Apprendre en explorant, analysant et évaluant des ressources.';
$string['type_practice'] = 'Pratique';
$string['type_practice_desc'] = 'Apprendre en faisant, en appliquant ses connaissances dans un contexte précis.';
$string['type_production'] = 'Production';
$string['type_production_desc'] = 'Apprendre en créant un livrable : rapport, conception, présentation.';
$string['typeactivities'] = 'Activités pour « {$a} »';
$string['typeactivities_desc'] = 'Activités proposées en premier pour ce type d’apprentissage. Les plugins installés par la suite sont proposés selon la finalité qu’ils déclarent à Moodle, jusqu’au prochain enregistrement de ces réglages.';
$string['typeverbs'] = 'Verbes pour « {$a} »';
$string['typeverbs_desc'] = 'Verbes proposés en premier pour ce type d’apprentissage, séparés par des virgules. Laisser vide pour utiliser la liste par défaut : {$a}';
$string['verbs_acquisition'] = 'Identifier, Définir, Décrire, Rappeler, Expliquer, Résumer';
$string['verbs_collaboration'] = 'Organiser, Structurer, Planifier, Construire, Élaborer, Justifier';
$string['verbs_discussion'] = 'Argumenter, Justifier, Défendre, Critiquer, Reformuler, Interpréter';
$string['verbs_investigation'] = 'Comparer, Examiner, Différencier, Analyser, Interpréter, Vérifier';
$string['verbs_practice'] = 'Appliquer, Utiliser, Résoudre, Calculer, Réaliser, Démontrer';
$string['verbs_production'] = 'Concevoir, Créer, Produire, Formuler, Développer, Rédiger';
$string['verbssuited'] = '★ Adaptés à ce type d’apprentissage';
$string['weeknumber'] = 'Semaine {$a}';
