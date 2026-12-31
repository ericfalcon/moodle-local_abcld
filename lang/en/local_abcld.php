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
 * English strings for local_abcld.
 *
 * @package    local_abcld
 * @copyright  2026 Eric Falcon
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */

defined('MOODLE_INTERNAL') || die();

$string['abcld:manage'] = 'Edit the ABC Learning Design storyboard';
$string['abcld:view'] = 'View the ABC Learning Design storyboard';
$string['activityauto'] = 'Automatic (from the learning type)';
$string['activityother'] = 'Other activities';
$string['activitysuited'] = 'Suited to this learning type';
$string['addcard'] = 'Add a learning activity';
$string['addsection'] = 'Add a section';
$string['addweek'] = 'Add a week';
$string['advice_dominant'] = '{$a->type} represents {$a->percent}% of the learning time: consider varying the learning types.';
$string['advice_emptyweek'] = '"{$a}" is empty, between columns that have activities.';
$string['advice_heavyweek'] = '"{$a->week}" is heavy: {$a->minutes} min against an average of {$a->average} min.';
$string['advice_missing'] = 'No activity of type: {$a}. Is that intended?';
$string['advice_noassessment'] = 'No activity is assessed. Plan how learners will know what they have learnt.';
$string['advice_noduration'] = '"{$a}" has no learning time.';
$string['advice_noformative'] = 'No formative assessment: learners get no feedback before being graded.';
$string['advice_none'] = 'No advice: the storyboard looks balanced.';
$string['advice_noobjective'] = '"{$a}" has no learning objective.';
$string['advice_uncovered'] = 'No activity works towards the course outcome "{$a}".';
$string['analysis'] = 'Analysis and advice';
$string['assessment'] = 'Assessment';
$string['assessment_formative'] = 'Formative assessment';
$string['assessment_help'] = 'Formative: helps learners to progress, with feedback. Summative: counts towards the result of the course.';
$string['assessment_none'] = 'Not assessed';
$string['assessment_summative'] = 'Summative assessment';
$string['bloom_analyse'] = 'Analyse';
$string['bloom_analyse_verbs'] = 'Analyse, Differentiate, Organise, Attribute, Distinguish, Examine, Structure, Deconstruct';
$string['bloom_apply'] = 'Apply';
$string['bloom_apply_verbs'] = 'Apply, Execute, Implement, Use, Carry out, Solve, Demonstrate, Calculate';
$string['bloom_create'] = 'Create';
$string['bloom_create_verbs'] = 'Create, Generate, Plan, Produce, Design, Construct, Formulate, Develop, Write';
$string['bloom_evaluate'] = 'Evaluate';
$string['bloom_evaluate_verbs'] = 'Evaluate, Check, Critique, Judge, Justify, Argue, Assess, Defend';
$string['bloom_remember'] = 'Remember';
$string['bloom_remember_verbs'] = 'Recognise, Recall, Identify, List, Name, Define, Describe, Locate';
$string['bloom_understand'] = 'Understand';
$string['bloom_understand_verbs'] = 'Explain, Interpret, Summarise, Classify, Compare, Infer, Exemplify, Paraphrase';
$string['bloomchoose'] = 'Bloom taxonomy (2001)';
$string['bloomnone'] = 'Choose a verb…';
$string['bloomverb'] = 'Action verb';
$string['bloomverb_help'] = 'Verbs of the revised Bloom taxonomy (Anderson and Krathwohl, 2001). The verbs suited to the learning type are listed first, with their level. The chosen verb is placed at the start of the learning objective, which you then complete.';
$string['boardlabel'] = 'Storyboard columns';
$string['cardactivity'] = 'Moodle activity';
$string['cardactivity_help'] = 'The activity that "Generate the course" will create. The activities suited to the learning type are listed first, then the others allowed in this course. "Automatic" picks a usual one.';
$string['carddeleted'] = 'Learning activity deleted.';
$string['carddescription'] = 'Description';
$string['cardduration'] = 'Student learning time (minutes)';
$string['cardduration_help'] = 'Estimated time a student spends on this activity, in minutes.';
$string['cardmodality'] = 'Modality';
$string['cardobjective'] = 'Learning objective';
$string['cardobjective_help'] = 'What the student should be able to do after this activity. If outcomes are enabled on the site, it is also added to the course outcomes, and linked to the generated activity.';
$string['cardsaved'] = 'Learning activity saved.';
$string['cardsection'] = 'Section';
$string['cardtitle'] = 'Title';
$string['cardtype'] = 'Learning type';
$string['cardtype_help'] = 'Choose the ABC Learning Design learning type that best describes what the student does: acquisition, collaboration, discussion, investigation, practice or production.';
$string['cardweek'] = 'Week';
$string['chart'] = 'Type-timeline';
$string['charthelp'] = 'Student learning time per week or section, split by learning type';
$string['confirmdelete'] = 'Delete the learning activity "{$a}"?';
$string['courseoutcome'] = 'Existing course outcome';
$string['courseoutcomenone'] = 'None: use the objective typed below';
$string['credit'] = 'ABC Learning Design method by Clive Young and Nataša Perović, UCL (2015), is licensed under <a href="https://creativecommons.org/licenses/by-nc-sa/4.0/">CC BY-NC-SA 4.0</a>. Learning types: Laurillard, D. (2012). Original resources at <a href="https://abc-ld.org">abc-ld.org</a>. This plugin is an independent implementation, not endorsed by UCL.';
$string['deletenamed'] = 'Delete: {$a}';
$string['dominantthreshold'] = 'Dominant learning type threshold (%)';
$string['dominantthreshold_desc'] = 'The balance checker warns when one learning type exceeds this share of the total learning time.';
$string['draghelp'] = 'Drag and drop the cards, or use their arrow buttons, to reorder them or move them to another week or section.';
$string['editcard'] = 'Edit learning activity';
$string['editnamed'] = 'Edit: {$a}';
$string['emptyweek'] = 'No activity yet.';
$string['exportcsv'] = 'Spreadsheet (.csv)';
$string['exportd2i'] = 'ABC Learning Design, abc.d2i.show (.json)';
$string['exportfor'] = 'Export for';
$string['exportgrid'] = 'ABC Learning Design scenario grid, cestpassicomplexe (.json)';
$string['exportldj'] = 'Learning Designer, UCL (.ldj, experimental)';
$string['exportpdf'] = 'PDF (to print or share)';
$string['exportscenar'] = 'Scenar (.ods)';
$string['exportsceno'] = 'ABC Scéno (.json)';
$string['exportshape'] = 'UCL ABC shape tool, hours per type (.ods)';
$string['formatnosections'] = 'This course format has no sections, so the course cannot be generated from the storyboard.';
$string['generate'] = 'Generate the course';
$string['generateconfirm'] = 'Generate the course sections and hidden activities from this storyboard?';
$string['generated'] = '{$a->created} activities created, {$a->skipped} skipped, {$a->failed} failed.';
$string['generatefailed'] = 'Could not create "{$a->title}": {$a->error}';
$string['generatehelp'] = 'Create the missing sections and one hidden activity per card (the one chosen on the card, or suggested by its learning type). Cards already generated are skipped, so you can run this again.';
$string['generatemanual'] = '"{$a->title}": {$a->module} needs settings only you can give (file, address, content…). <a href="{$a->url}">Add it manually</a>.';
$string['generateunavailable'] = '"{$a}": no suitable activity is available in this course.';
$string['import'] = 'Import';
$string['importbadfile'] = 'This file is not an ABC Scéno scenario.';
$string['imported'] = '{$a->added} activities imported, {$a->skipped} duplicates skipped, {$a->replaced} unrecognised values replaced by a default. ICAP levels, restrictions, links and tutoring data are not imported.';
$string['importfile'] = 'JSON or CSV file';
$string['importfile_help'] = 'A scenario saved by ABC Scéno (.json), or a spreadsheet saved as CSV with at least an "Activité" (or "Titre") column. Excel workbooks must be saved as CSV first.';
$string['importinstructions'] = 'Instructions';
$string['importnocards'] = 'No activity found in this file.';
$string['importnotitlecolumn'] = 'No "Activité" or "Titre" column found in the first line of the file.';
$string['importprod'] = 'Expected production';
$string['importreplace'] = 'Replace the storyboard';
$string['importreplacedesc'] = 'Delete the current cards first (activities already in the course are kept)';
$string['importtitle'] = 'Import from ABC Scéno';
$string['importtoomany'] = 'The file has more than {$a} activities.';
$string['importuntitled'] = 'Untitled activity';
$string['intro'] = 'Storyboard your course with the ABC Learning Design method: place learning activities on the weeks or sections of your course, using the six learning types.';
$string['invalidduration'] = 'Enter a duration between 0 and 10080 minutes.';
$string['invalidtype'] = 'Invalid learning type.';
$string['invalidweek'] = 'Enter a number between 1 and 100.';
$string['minutes'] = 'min';
$string['modality_asynchronous'] = 'Asynchronous distance';
$string['modality_inperson'] = 'In person';
$string['modality_synchronous'] = 'Synchronous distance';
$string['movedown'] = 'Move down: {$a}';
$string['movenext'] = 'Move to the next column: {$a}';
$string['moveprevious'] = 'Move to the previous column: {$a}';
$string['moveup'] = 'Move up: {$a}';
$string['nocards'] = 'This storyboard is empty. Start by adding the learning activities of your course.';
$string['outcomescale'] = 'Learning objective reached';
$string['outcomescaleitems'] = 'Not yet reached,Reached';
$string['pluginname'] = 'ABC Learning Design';
$string['privacy:metadata'] = 'The ABC Learning Design plugin stores course design data only and no personal data.';
$string['pull'] = 'Get the course activities';
$string['pulled'] = '{$a} cards added from the course. Check their learning type and enter their duration.';
$string['pullednone'] = 'Every activity of the course sections already has its card.';
$string['sectionnumber'] = 'Section {$a}';
$string['type_acquisition'] = 'Acquisition';
$string['type_acquisition_desc'] = 'Learning by reading, watching and listening.';
$string['type_collaboration'] = 'Collaboration';
$string['type_collaboration_desc'] = 'Learning by working with others to produce something together.';
$string['type_discussion'] = 'Discussion';
$string['type_discussion_desc'] = 'Learning through questioning, debating and exchanging ideas.';
$string['type_investigation'] = 'Investigation';
$string['type_investigation_desc'] = 'Learning by exploring, analysing and evaluating resources.';
$string['type_practice'] = 'Practice';
$string['type_practice_desc'] = 'Learning by doing, applying knowledge in a specific context.';
$string['type_production'] = 'Production';
$string['type_production_desc'] = 'Learning by creating an artefact such as a report, design or presentation.';
$string['typeactivities'] = 'Activities for “{$a}”';
$string['typeactivities_desc'] = 'Activities proposed first for this learning type. Plugins installed later are proposed according to the purpose they declare to Moodle, until these settings are saved again.';
$string['typeverbs'] = 'Verbs for “{$a}”';
$string['typeverbs_desc'] = 'Verbs proposed first for this learning type, separated by commas. Leave empty to use the default list: {$a}';
$string['verbs_acquisition'] = 'Identify, Define, Describe, Recall, Explain, Summarise';
$string['verbs_collaboration'] = 'Organise, Structure, Plan, Construct, Develop, Justify';
$string['verbs_discussion'] = 'Argue, Justify, Defend, Critique, Paraphrase, Interpret';
$string['verbs_investigation'] = 'Compare, Examine, Differentiate, Analyse, Interpret, Check';
$string['verbs_practice'] = 'Apply, Use, Solve, Calculate, Carry out, Demonstrate';
$string['verbs_production'] = 'Design, Create, Produce, Formulate, Develop, Write';
$string['verbssuited'] = '★ Suited to this learning type';
$string['weeknumber'] = 'Week {$a}';
