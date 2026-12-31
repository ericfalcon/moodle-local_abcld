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

namespace local_abcld;

/**
 * Files for other ABC Learning Design tools (ABC Scéno is handled by interchange).
 *
 * Keys and labels belong to the file formats of those tools, so they are
 * deliberately in French whatever the language of the site.
 *
 * @package    local_abcld
 * @copyright  2026 Eric Falcon
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
class exporter {
    /** @var string[] Download targets, in the order of the menu. */
    const TARGETS = ['pdf', 'sceno', 'scenar', 'd2i', 'grid', 'ldj', 'shape', 'csv'];

    /** @var string[] Our learning type => Scenar label. */
    const SCENAR_TYPES = [
        'acquisition' => 'Acquisition', 'collaboration' => 'Collaboration', 'discussion' => 'Discussion',
        'investigation' => 'Enquête', 'practice' => 'Pratique', 'production' => 'Production',
    ];

    /** @var string[] Our learning type => key of abc.d2i.show. */
    const D2I_TYPES = [
        'acquisition' => 'acquisition', 'collaboration' => 'collaboration', 'discussion' => 'discussion',
        'investigation' => 'enquete', 'practice' => 'entrainement', 'production' => 'production',
    ];

    /** @var string[] Our learning type => label of the scenario grid. */
    const GRID_TYPES = [
        'acquisition' => 'Acquisition', 'collaboration' => 'Collaboration', 'discussion' => 'Discussion',
        'investigation' => 'Enquête', 'practice' => 'Pratique - Entrainement', 'production' => 'Production',
    ];

    /** @var string[] Our modality => label of the scenario grid. */
    const GRID_MODALITIES = [
        'inperson' => 'Présentiel', 'synchronous' => 'Distanciel Synchrone', 'asynchronous' => 'Distanciel Asynchrone',
    ];

    /** @var string[] Learning types in the order of the cells of the UCL "ABC shape tool". */
    const SHAPE_ORDER = ['acquisition', 'production', 'practice', 'investigation', 'discussion', 'collaboration'];

    /**
     * Planned hours per learning type, ready to paste in the "actual planned" cells of the UCL "ABC shape tool".
     *
     * @param \stdClass[] $cards
     * @return array[]
     */
    public static function shape_rows(array $cards): array {
        $minutes = array_fill_keys(self::SHAPE_ORDER, 0);
        foreach ($cards as $card) {
            $minutes[$card->type] += (int) $card->duration;
        }
        $rows = [['learning type', 'hrs']];
        foreach ($minutes as $type => $total) {
            $rows[] = [$type, round($total / 60, 2)];
        }
        return $rows;
    }

    /** @var string[] Our learning type => key of UCL Learning Designer. */
    const LDJ_TYPES = [
        'acquisition' => 'Read', 'collaboration' => 'Collaborate', 'discussion' => 'Discuss',
        'investigation' => 'Investigate', 'practice' => 'Practice', 'production' => 'Produce',
    ];

    /**
     * Design file of the UCL Learning Designer: one teaching-learning activity per column.
     *
     * Learning Designer only records assessment on "Produce" activities: elsewhere it is written in the description.
     *
     * @param string $title
     * @param \stdClass[] $cards
     * @param string[] $units Column names indexed by number.
     * @return string
     */
    public static function ldj(string $title, array $cards, array $units): string {
        $activities = [];
        $objectives = [];
        $total = 0;
        $online = 0;
        foreach ($cards as $card) {
            $number = (int) $card->week;
            $type = self::LDJ_TYPES[$card->type];
            $description = trim($card->title . "\n" . $card->description);
            $sla = [
                'type' => $type,
                'duration' => (string) (int) $card->duration,
                'tutorAvailable' => $card->modality === 'asynchronous' ? 'false' : 'true',
                'onlineActivity' => $card->modality === 'inperson' ? 'false' : 'true',
                'syncActivity' => $card->modality === 'asynchronous' ? 'false' : 'true',
                'resources' => [],
            ];
            if ($card->assessment !== 'none') {
                if ($type === 'Produce') {
                    $sla['assessmentType'] = $card->assessment;
                } else {
                    $description .= "\n" . get_string('assessment_' . $card->assessment, 'local_abcld');
                }
            }
            $sla['description'] = $description;
            if (!isset($activities[$number])) {
                $activities[$number] = ['title' => $units[$number] ?? 'Séquence ' . $number, 'resources' => [],
                    'notes' => '', 'teachingMethod' => '', 'slas' => [], 'isCustom' => true];
            }
            $activities[$number]['slas'][] = $sla;
            if (trim((string) $card->objective) !== '') {
                $objectives[trim($card->objective)] = true;
            }
            $total += (int) $card->duration;
            $online += $card->modality === 'inperson' ? 0 : 1;
        }
        ksort($activities);
        $session = [
            'name' => $title,
            'type' => 'session',
            'author' => '',
            'exportedOn' => time() * 1000,
            'topic' => $title,
            'learningTime' => (string) $total,
            'designedTime' => (string) $total,
            'description' => '',
            'aims' => '',
            // A plain text is read back as one uncategorised outcome.
            'outcomes' => implode("\n", array_keys($objectives)),
            'activities' => array_values($activities),
        ];
        // The value used when everything is in person is not known, so the choice is then left to the author.
        if ($online) {
            $session['modeOfDelivery'] = $online === count($cards) ? 'Wholly online' : 'Blended';
        }
        return self::encode($session);
    }

    /**
     * Rows of the spreadsheet imported by Scenar, header first. The columns are fixed by Scenar.
     *
     * @param \stdClass[] $cards
     * @param string[] $units Column names indexed by number.
     * @return array[]
     */
    public static function scenar_rows(array $cards, array $units): array {
        $rows = [['Étape', 'N°', 'Titre', 'Description', 'Type d\'apprentissage', 'Durée (min)',
            'Objectifs d\'apprentissage', 'Activité Moodle', 'Ressources', 'Assigné']];
        foreach (array_values($cards) as $index => $card) {
            $rows[] = [
                $units[(int) $card->week] ?? 'Séquence ' . $card->week,
                $index + 1,
                (string) $card->title,
                (string) $card->description,
                self::SCENAR_TYPES[$card->type],
                (int) $card->duration,
                (string) $card->objective,
                (string) $card->activity,
                '',
                '',
            ];
        }
        return $rows;
    }

    /**
     * Scenario file of abc.d2i.show (schema version 5): one line per card.
     *
     * @param string $title
     * @param \stdClass[] $cards
     * @param string[] $units Column names indexed by number.
     * @return string
     */
    public static function d2i(string $title, array $cards, array $units): string {
        $now = gmdate('Y-m-d\TH:i:s.000\Z');
        $sequences = [];
        $lines = [];
        foreach ($cards as $card) {
            $number = (int) $card->week;
            $sequences[$number] = ['id' => 's' . $number, 'libelle' => $units[$number] ?? 'Séquence ' . $number,
                'objectifs' => []];
            $assessment = $card->assessment === 'none' ? null
                : ($card->assessment === 'summative' ? 'sommative' : 'formative');
            $lines[] = [
                'id' => 'l' . $card->id,
                'sequenceId' => 's' . $number,
                'objectifIds' => [],
                'competences' => [],
                'travaux' => [[
                    'type' => self::D2I_TYPES[$card->type],
                    'activites' => [[
                        'id' => 'a' . $card->id,
                        'catalogRef' => null,
                        'nom' => (string) $card->title,
                        'consigne' => (string) $card->description,
                        'dureeMin' => (int) $card->duration,
                        'modalite' => $card->modality === 'inperson' ? 'presentiel' : 'distanciel',
                        'organisation' => null,
                    ]],
                ]],
                'theme' => '',
                'nature' => 'activite',
                'phase' => null,
                'materiel' => '',
                'evaluation' => ['type' => $assessment, 'note' => ''],
                'formateurReferent' => '',
                'remarques' => (string) $card->objective,
            ];
        }
        ksort($sequences);
        usort($lines, function ($a, $b) {
            return (int) substr($a['sequenceId'], 1) <=> (int) substr($b['sequenceId'], 1);
        });
        return self::encode([
            'schemaVersion' => 5,
            'kind' => 'abcld-scenario',
            'meta' => ['id' => \core\uuid::generate(), 'titre' => $title, 'createdAt' => $now, 'updatedAt' => $now,
                'appVersion' => '1.0.0', 'plateforme' => 'moodle', 'niveau' => 'novice', 'auteur' => ''],
            'cadrage' => ['titreFormation' => $title, 'publicCible' => '', 'contexteGeneral' => '',
                'connaissancesCompetences' => '', 'modalitesTransmission' => '', 'sequencageInitial' => '',
                'outilsTechnologies' => '', 'strategieEvaluation' => ''],
            'referentiel' => null,
            'echeances' => (object) [],
            'arbre' => ['competence' => ['id' => 'competence', 'libelle' => ''], 'sequences' => array_values($sequences)],
            'lignes' => $lines,
            'presentation' => ['nomScenario' => $title, 'dureeEstimeeMin' => null, 'objectifPedagogique' => '',
                'resume' => '', 'sequencageModule' => []],
            'revisions' => [['version' => '1', 'date' => substr($now, 0, 10), 'auteur' => '', 'commentaire' => 'Moodle']],
            'extensions' => (object) [],
        ]);
    }

    /**
     * File of the "ABC Learning Design" scenario grid (cestpassicomplexe).
     *
     * @param string $title
     * @param \stdClass[] $cards
     * @return string
     */
    public static function grid(string $title, array $cards): string {
        $activities = [];
        foreach ($cards as $card) {
            // The grid requires a group size, which we do not record.
            $group = in_array($card->type, ['collaboration', 'discussion']) ? 'En groupe' : 'Individuel';
            $activities[] = [
                'typeApprentissage' => self::GRID_TYPES[$card->type],
                'keyword' => (string) $card->title,
                'objectifs' => (string) $card->objective,
                'outil' => (string) $card->activity,
                'consignes' => (string) $card->description,
                'duree' => (string) $card->duration,
                'modalite' => self::GRID_MODALITIES[$card->modality] . ' / ' . $group,
                'evaluation' => ['none' => 'Aucune', 'formative' => 'Formative', 'summative' => 'Sommative'][$card->assessment],
                'ressources' => '',
            ];
        }
        return self::encode(['sequenceInfo' => ['name' => $title], 'activites' => $activities]);
    }

    /**
     * Readable JSON.
     *
     * @param array $data
     * @return string
     */
    protected static function encode(array $data): string {
        return json_encode($data, JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
    }
}
