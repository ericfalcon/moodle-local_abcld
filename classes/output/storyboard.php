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

namespace local_abcld\output;

use local_abcld\checker;
use local_abcld\manager;
use local_abcld\types;

/**
 * Renderable storyboard: cards by week, type legend and type-timeline chart.
 *
 * @package    local_abcld
 * @copyright  2026 Eric Falcon
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
class storyboard implements \renderable, \templatable {
    /** @var \stdClass */
    protected $course;
    /** @var \stdClass[] */
    protected $cards;
    /** @var bool */
    protected $canmanage;
    /** @var string[] Sequence names by column number. */
    protected $unitnames;

    /**
     * Constructor.
     *
     * @param \stdClass $course
     * @param \stdClass[] $cards
     * @param bool $canmanage
     * @param string[] $unitnames
     */
    public function __construct(\stdClass $course, array $cards, bool $canmanage, array $unitnames = []) {
        $this->course = $course;
        $this->cards = $cards;
        $this->canmanage = $canmanage;
        $this->unitnames = $unitnames;
    }

    /**
     * Export data for the mustache template.
     *
     * @param \renderer_base $output
     * @return array
     */
    public function export_for_template(\renderer_base $output): array {
        $names = types::get_names();
        $options = \local_abcld\activities::options($this->course);
        $modalitynames = types::get_modality_names();
        $assessmentnames = types::get_assessment_names();
        $stats = manager::compute_stats($this->cards);
        $courseid = $this->course->id;

        $legend = [];
        foreach (types::ALL as $type) {
            $minutes = $stats['types'][$type];
            $legend[] = [
                'key' => $type,
                'name' => $names[$type],
                'description' => get_string('type_' . $type . '_desc', 'local_abcld'),
                'minutes' => $minutes,
                'percent' => $stats['total'] ? round(100 * $minutes / $stats['total']) : 0,
            ];
        }

        $modalities = [];
        foreach (types::MODALITIES as $modality) {
            $minutes = $stats['modalities'][$modality];
            $modalities[] = [
                'name' => $modalitynames[$modality],
                'minutes' => $minutes,
                'percent' => $stats['total'] ? round(100 * $minutes / $stats['total']) : 0,
            ];
        }

        $threshold = (int) get_config('local_abcld', 'dominantthreshold') ?: checker::DEFAULT_DOMINANT;
        $advice = [];
        $sections = manager::get_course_sections($this->course);
        $lastsection = $sections ? max(array_keys($sections)) : 1;
        $maxweek = max($lastsection, $stats['weeks'] ? max(array_keys($stats['weeks'])) : 1);
        $titles = [];
        for ($number = 1; $number <= $maxweek; $number++) {
            $titles[$number] = manager::column_title($this->course, $number);
        }
        foreach (
            checker::check(
                $this->cards,
                $threshold,
                $titles,
                manager::get_divided_columns($this->course)
            ) as $item
        ) {
            $advice[] = [
                'warning' => $item['level'] === 'warning',
                'message' => $item['message'],
                'editurl' => $item['cardid'] ? (new \moodle_url(
                    '/local/abcld/card.php',
                    ['courseid' => $courseid, 'id' => $item['cardid']]
                ))->out(false) : '',
            ];
        }

        // Course outcomes that no activity works towards yet.
        foreach ($this->cards ? \local_abcld\outcomes::uncovered($this->course, $this->cards) : [] as $name) {
            $advice[] = ['warning' => false, 'editurl' => '',
                'message' => get_string('advice_uncovered', 'local_abcld', format_string($name))];
        }

        $maxweektotal = 0;
        foreach ($stats['weeks'] as $w) {
            $maxweektotal = max($maxweektotal, $w['total']);
        }

        $bycards = [];
        foreach ($this->cards as $card) {
            $bycards[(int) $card->week][] = $card;
        }

        $weeks = [];
        $chart = [];
        for ($week = 1; $week <= $maxweek; $week++) {
            $cards = [];
            foreach ($bycards[$week] ?? [] as $card) {
                $plain = format_string($card->title, true, ['escape' => false]);
                $cards[] = [
                    'editlabel' => get_string('editnamed', 'local_abcld', $plain),
                    'deletelabel' => get_string('deletenamed', 'local_abcld', $plain),
                    'moveup' => get_string('moveup', 'local_abcld', $plain),
                    'movedown' => get_string('movedown', 'local_abcld', $plain),
                    'moveprevious' => get_string('moveprevious', 'local_abcld', $plain),
                    'movenext' => get_string('movenext', 'local_abcld', $plain),
                    'id' => $card->id,
                    'title' => format_string($card->title),
                    'description' => s($card->description),
                    'hasdescription' => trim((string) $card->description) !== '',
                    'type' => $card->type,
                    'typename' => $names[$card->type],
                    'activityname' => $options[\local_abcld\activities::for_card($card, $options)] ?? '',
                    'modalityname' => $modalitynames[$card->modality] ?? '',
                    'assessed' => $card->assessment !== 'none',
                    'assessmentname' => $assessmentnames[$card->assessment] ?? '',
                    'objective' => s($card->objective),
                    'hasobjective' => trim((string) $card->objective) !== '',
                    'duration' => $card->duration,
                    'editurl' => (new \moodle_url(
                        '/local/abcld/card.php',
                        ['courseid' => $courseid, 'id' => $card->id]
                    ))->out(false),
                    'deleteurl' => (new \moodle_url(
                        '/local/abcld/index.php',
                        ['courseid' => $courseid, 'action' => 'delete', 'id' => $card->id]
                    ))->out(false),
                ];
            }
            $weektotal = $stats['weeks'][$week]['total'] ?? 0;
            $title = $titles[$week];
            // An imported sequence name is only shown when it adds something to the section title.
            $name = $this->unitnames[$week] ?? '';
            $weeks[] = [
                'number' => $week,
                'label' => $title,
                'name' => $name !== '' && !isset($sections[$week]) ? s($name) : '',
                'cards' => $cards,
                'hascards' => !empty($cards),
                'totalminutes' => $weektotal,
                'addurl' => (new \moodle_url(
                    '/local/abcld/card.php',
                    ['courseid' => $courseid, 'week' => $week]
                ))->out(false),
            ];

            $segments = [];
            foreach (types::ALL as $type) {
                $minutes = $stats['weeks'][$week]['types'][$type] ?? 0;
                if ($minutes > 0) {
                    $segments[] = [
                        'type' => $type,
                        'title' => $names[$type] . ': ' . $minutes . ' min',
                        'grow' => $minutes,
                    ];
                }
            }
            $chart[] = [
                'label' => $title,
                'totalminutes' => $weektotal,
                'width' => $maxweektotal ? round(100 * $weektotal / $maxweektotal, 1) : 0,
                'segments' => $segments,
                'detail' => implode(' · ', array_column($segments, 'title')),
            ];
        }

        return [
            'courseid' => $courseid,
            'importurl' => (new \moodle_url('/local/abcld/import.php', ['courseid' => $courseid]))->out(false),
            'exports' => array_map(function ($format) use ($courseid) {
                return [
                    'label' => get_string('export' . $format, 'local_abcld'),
                    'url' => (new \moodle_url(
                        '/local/abcld/export.php',
                        ['courseid' => $courseid, 'format' => $format]
                    ))->out(false),
                ];
            }, ['pdf', 'csv', 'json']),
            'canmanage' => $this->canmanage,
            'cangenerate' => $this->canmanage && manager::uses_sections($this->course),
            'pullurl' => (new \moodle_url(
                '/local/abcld/index.php',
                ['courseid' => $courseid, 'action' => 'pull', 'sesskey' => sesskey()]
            ))->out(false),
            'addunitlabel' => get_string(manager::uses_weeks($this->course) ? 'addweek' : 'addsection', 'local_abcld'),
            'hascards' => !empty($this->cards),
            'totalminutes' => $stats['total'],
            'totalhours' => round($stats['total'] / 60, 1),
            'legend' => $legend,
            'modalities' => $modalities,
            'advice' => $advice,
            'hasadvice' => !empty($advice),
            'weeks' => $weeks,
            'chart' => $chart,
            'addweekurl' => (new \moodle_url(
                '/local/abcld/card.php',
                ['courseid' => $courseid, 'week' => $maxweek + 1]
            ))->out(false),
            'addurl' => (new \moodle_url('/local/abcld/card.php', ['courseid' => $courseid]))->out(false),
            'generateurl' => (new \moodle_url(
                '/local/abcld/index.php',
                ['courseid' => $courseid, 'action' => 'generate']
            ))->out(false),
        ];
    }
}
