# ABC Learning Design for Moodle (`local_abcld`)

[![Moodle Plugin CI](https://github.com/ericfalcon/moodle-local_abcld/actions/workflows/ci.yml/badge.svg)](https://github.com/ericfalcon/moodle-local_abcld/actions/workflows/ci.yml)

Storyboard a course with the ABC Learning Design method, then build the course from the storyboard.

## Features

- **Storyboard**: activity cards placed on the sections or weeks of the course, with the six learning types
  (acquisition, collaboration, discussion, investigation, practice, production), modality, duration and
  learning objective. Drag and drop between columns, or arrow buttons usable with a keyboard or a finger.
- **Assessment**: each activity can be marked as formative or summative assessment; advice when none is planned.
- **Existing courses**: the activities and resources already in the sections become cards, linked to them.
- **Subsections**: each subsection has its own column, after its section (Moodle 4.5 and later).
- **Analysis**: balance of learning types and modalities, advice, chart of types over time.
- **Course generation**: missing sections and one hidden activity per card, chosen among the activities installed
  on the site, third-party plugins included. Activities needing a file or an address are left to add by hand.
- **Suggestions**: activities and verbs of Bloom's revised taxonomy (2001) suited to each learning type,
  both adjustable in the site settings.
- **Outcomes**: when outcomes are enabled, objectives and course outcomes are kept in step in both directions.
  Nothing is deleted automatically.
- **Export for other tools**: choose ABC Scéno (JSON), [Scenar](https://scenar.forge.apps.education.fr/) (ODS),
  [abc.d2i.show](https://abc.d2i.show/) (JSON), the
  [cestpassicomplexe scenario grid](https://cestpassicomplexe.github.io/ABC-Learning-Design/) (JSON), [UCL Learning Designer](https://learning-designer.ucl.ac.uk/) (.ldj, experimental: not yet tried in the tool), the hours per learning type for the UCL "ABC shape tool", PDF or CSV.
  Each tool only keeps the information its format has a place for.
- **Import**: ABC Scéno JSON or CSV.
- **Backup**: the storyboard is part of course backup, restore, duplication and import.

## Requirements

Moodle 4.3 to 5.3, including the dark mode of the Boost theme (5.3). No other plugin, no external service, no subscription. PostgreSQL and MariaDB/MySQL.

## Installation

Install the ZIP file from *Site administration > Plugins > Install plugins*, or clone into the `abcld` folder.

Moodle 5.1 or later, from the Moodle root:

```bash
git clone https://github.com/ericfalcon/moodle-local_abcld.git public/local/abcld
```

Moodle 4.3 to 5.0:

```bash
git clone https://github.com/ericfalcon/moodle-local_abcld.git local/abcld
```

Then complete the upgrade from *Site administration > Notifications* or with `php admin/cli/upgrade.php`.

## Use

In a course, open *More > ABC Learning Design*, or use the button shown at the top of the course page in edit mode.

Capabilities: `local/abcld:view` and `local/abcld:manage` (editing teachers and managers by default).

## Privacy

The plugin stores course design data only. It stores no personal data and sends nothing outside the site.

## Credits

ABC Learning Design method by Clive Young and Nataša Perović, UCL (2015), is licensed under
[CC BY-NC-SA 4.0](https://creativecommons.org/licenses/by-nc-sa/4.0/). Learning types: Laurillard, D. (2012).
Original resources at [abc-ld.org](https://abc-ld.org).

This plugin is an independent implementation of the method. It is not affiliated with or endorsed by UCL.

The file formats belong to the tools named above. This plugin is not part of any of them.

## Support

Report bugs and suggestions in the [issue tracker](https://github.com/ericfalcon/moodle-local_abcld/issues).

## Licence

GNU GPL v3 or later. Copyright 2026 Eric Falcon.
