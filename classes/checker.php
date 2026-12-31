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
 * Balance checker: pedagogical advice computed from the storyboard.
 *
 * Advice never blocks anything. Each item is either a warning (something to fix)
 * or a tip, and may point to the card concerned.
 *
 * @package    local_abcld
 * @copyright  2026 Eric Falcon
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
class checker {
    /** @var int Default share (%) above which one learning type is considered dominant. */
    const DEFAULT_DOMINANT = 60;

    /**
     * Compute advice.
     *
     * @param \stdClass[] $cards
     * @param int $dominant Dominance threshold in percent.
     * @param string[] $titles Column titles by number, used in the messages.
     * @param int[] $divided Columns whose activities are in their subsections.
     * @return array[] Each: ['level' => 'warning'|'tip', 'message' => string, 'cardid' => int|null]
     */
    public static function check(
        array $cards,
        int $dominant = self::DEFAULT_DOMINANT,
        array $titles = [],
        array $divided = []
    ): array {
        if (!$cards) {
            return [];
        }
        $names = types::get_names();
        $stats = manager::compute_stats($cards);
        $advice = [];

        foreach ($cards as $card) {
            if ((int) $card->duration === 0) {
                $advice[] = self::item(
                    'warning',
                    get_string('advice_noduration', 'local_abcld', format_string($card->title)),
                    $card->id
                );
            }
        }

        // A course is expected to check learning on the way and at the end.
        if (count($cards) >= 3) {
            $assessments = array_filter(array_map(function ($card) {
                return $card->assessment ?? 'none';
            }, $cards), function ($assessment) {
                return $assessment !== 'none';
            });
            if (!$assessments) {
                $advice[] = self::item('warning', get_string('advice_noassessment', 'local_abcld'));
            } else if (!in_array('formative', $assessments, true)) {
                $advice[] = self::item('tip', get_string('advice_noformative', 'local_abcld'));
            }
        }

        if ($stats['total'] > 0) {
            foreach (types::ALL as $type) {
                $share = round(100 * $stats['types'][$type] / $stats['total']);
                if ($share > $dominant) {
                    $advice[] = self::item('warning', get_string(
                        'advice_dominant',
                        'local_abcld',
                        (object) ['type' => $names[$type], 'percent' => $share]
                    ));
                }
            }
            if (count($cards) >= 4) {
                $missing = [];
                foreach (types::ALL as $type) {
                    if ($stats['types'][$type] == 0) {
                        $missing[] = $names[$type];
                    }
                }
                if ($missing) {
                    $advice[] = self::item('tip', get_string('advice_missing', 'local_abcld', implode(', ', $missing)));
                }
            }

            $active = array_filter($stats['weeks'], function ($w) {
                return $w['total'] > 0;
            });
            if (count($active) >= 3) {
                $average = $stats['total'] / count($active);
                foreach ($active as $week => $w) {
                    if ($w['total'] > 1.5 * $average) {
                        $advice[] = self::item('tip', get_string(
                            'advice_heavyweek',
                            'local_abcld',
                            (object) ['week' => $titles[$week] ?? $week, 'minutes' => $w['total'], 'average' => round($average)]
                        ));
                    }
                }
            }
            // Only gaps between two columns that have activities.
            $weeks = $active ? array_keys($active) : [1];
            for ($week = min($weeks) + 1; $week < max($weeks); $week++) {
                if (empty($stats['weeks'][$week]['total']) && !in_array($week, $divided)) {
                    $advice[] = self::item('tip', get_string('advice_emptyweek', 'local_abcld', $titles[$week] ?? $week));
                }
            }
        }

        foreach ($cards as $card) {
            if (trim((string) $card->objective) === '') {
                $advice[] = self::item(
                    'tip',
                    get_string('advice_noobjective', 'local_abcld', format_string($card->title)),
                    $card->id
                );
            }
        }
        return $advice;
    }

    /**
     * Build an advice item.
     *
     * @param string $level
     * @param string $message
     * @param int|null $cardid
     * @return array
     */
    protected static function item(string $level, string $message, ?int $cardid = null): array {
        return ['level' => $level, 'message' => $message, 'cardid' => $cardid];
    }
}
