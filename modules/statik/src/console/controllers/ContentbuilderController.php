<?php

namespace modules\statik\console\controllers;

use Craft;
use craft\base\FieldInterface;
use craft\console\Controller;
use craft\elements\Asset;
use craft\elements\conditions\ElementConditionRuleInterface;
use craft\elements\Entry;
use craft\elements\User;
use craft\fields\Assets as AssetsField;
use craft\fields\conditions\RelationalFieldConditionRule;
use craft\fields\ContentBlock;
use craft\fields\Entries as EntriesField;
use craft\fields\Lightswitch;
use craft\fields\Link;
use craft\fields\Matrix;
use craft\fields\PlainText;
use craft\fields\Url;
use craft\helpers\Console;
use craft\helpers\FileHelper;
use craft\helpers\Json;
use craft\helpers\StringHelper;
use craft\models\EntryType;
use craft\models\Section;
use modules\statik\helpers\ContentbuilderShowcase;
use statikbe\entryanchors\fields\AnchorLink;
use statikbe\trinity\conditions\ColumnWidthConditionRule;
use statikbe\trinity\layout\Layout;
use statikbe\trinity\models\Settings;
use statikbe\trinity\Trinity;
use yii\console\ExitCode;

/**
 * Generates the content row showcase ("gridbuilder"): a page tree that shows every column type of the content row (Trinity)
 * in every layout, next to every other column type, see planGrid().
 *
 * Cell types and their fields are read from Craft at runtime (the content row's cells field and its entry types), so adding,
 * removing or changing column types does not require changes here. The content that gets filled in lives in
 * config/contentbuilder-showcase/content.json (see the `updating-contentbuilder-showcase` Claude skill to refresh it).
 *
 * Which fields of a cell vary, and over which values, is decided by ContentbuilderShowcase::dimensionValues() (shared with the
 * _contentBuilder template, which labels each row).
 *
 * Usage:
 *   ddev craft statik/contentbuilder              Generate or update the showcase pages
 *   ddev craft statik/contentbuilder --dry-run    Only report the pages and rows, and missing content
 *
 * Remove the showcase again with `ddev craft statik/contentbuilder-cleanup` (ContentbuilderCleanupController).
 */
class ContentbuilderController extends Controller
{
    private const FIELD_HANDLE = 'contentBuilder';
    private const INTRO_FIELD_HANDLE = 'intro';
    private const CKEDITOR_FIELD_TYPE = 'craft\ckeditor\Field';
    /** Key of the grid showcase parent page in the grid plan, see planGrid() */
    private const GRID_ROOT = '@root';
    /** Above this many combinations of a cell type's field values, its variants change one field at a time */
    private const MAX_CELL_VARIANTS = 32;

    /** Defaults for content.json "richText", the sample content used to show off CKEditor features */
    private const RICH_TEXT_DEFAULTS = [
        'link' => 'https://www.thekindkids.be',
        'bold' => 'bold text',
        'italic' => 'italic text',
        'linkText' => 'a link',
        'headings' => ['A heading', 'A smaller heading', 'An even smaller heading'],
        'listItems' => ['First item', 'Second item', 'Third item'],
        'paragraph' => '<p>Lorem ipsum dolor sit amet, consectetur adipiscing elit.</p>',
    ];
    private const LONG_TITLE_DEFAULT = 'An excessively long title that keeps on going to test how this block handles titles wrapping over several lines, including an unbreakable Supercalifragilisticexpialidociouslylongcompoundword';
    /** HTML tag => CKEditor toolbar item that allows it */
    private const RICH_TEXT_FEATURES = [
        'strong' => 'bold', 'b' => 'bold', 'em' => 'italic', 'i' => 'italic', 'a' => 'link',
        'ul' => 'bulletedList', 'ol' => 'numberedList', 'table' => 'insertTable',
    ];

    public $defaultAction = 'generate';

    /** @var string|null Path to the content JSON file (defaults to config/contentbuilder-showcase/content.json) */
    public ?string $content = null;

    /** @var bool Only report what would be generated */
    public bool $dryRun = false;

    /** @var bool Re-download images that were already imported */
    public bool $refreshImages = false;

    private array $contentData = [];
    private string $contentDir = '';
    /** @var array<string, int> image key => asset id */
    private array $imageIds = [];
    /** @var array<string, array> Cell type handle => its variants (gridCellVariants()) */
    private array $cellVariants = [];

    /** @var array<string, int> Per showcase page and section: how many times "@section:<handle>" was used, to rotate its entries */
    private array $sectionCursors = [];

    /** @var int[] The column type pages, for Entries fields ("@showcase" in content.json) */
    private array $showcasePageIds = [];
    /** @var string[] */
    private array $warnings = [];

    public function options($actionID): array
    {
        $options = parent::options($actionID);
        if ($actionID === 'generate') {
            array_push($options, 'content', 'dryRun', 'refreshImages');
        }
        return $options;
    }

    // Actions
    // =========================================================================

    public function actionGenerate(): int
    {
        if (!$this->loadContent()) {
            return ExitCode::CONFIG;
        }

        $section = Craft::$app->getEntries()->getSectionByHandle(ContentbuilderShowcase::SECTION_HANDLE);
        $field = Craft::$app->getFields()->getFieldByHandle(self::FIELD_HANDLE);
        if (!$section || !$field instanceof Matrix) {
            $this->stderr('Section "' . ContentbuilderShowcase::SECTION_HANDLE . '" or Matrix field "' . self::FIELD_HANDLE . '" not found.' . PHP_EOL, Console::FG_RED);
            return ExitCode::CONFIG;
        }
        $pageType = $this->getPageEntryType($section);
        if (!$pageType) {
            $this->stderr('No entry type in "' . ContentbuilderShowcase::SECTION_HANDLE . '" has the "' . self::FIELD_HANDLE . '" field.' . PHP_EOL, Console::FG_RED);
            return ExitCode::CONFIG;
        }

        $rowType = null;
        foreach ($field->getEntryTypes() as $blockType) {
            if ($blockType->handle === $this->trinitySettings()->rowEntryType) {
                $rowType = $blockType;
            }
        }
        if (!$rowType) {
            $this->stderr('The content row entry type "' . $this->trinitySettings()->rowEntryType . '" is not in the "' . self::FIELD_HANDLE . '" field.' . PHP_EOL, Console::FG_RED);
            return ExitCode::CONFIG;
        }

        $gridPlans = $this->planGrid($rowType);
        $this->printGridPlan($gridPlans);

        if ($this->dryRun) {
            $this->printWarnings();
            return ExitCode::OK;
        }

        $author = User::find()->admin()->status(null)->one();
        $gridPages = $this->ensureGridPages($section, $pageType, $author, $gridPlans);
        if (!$gridPages) {
            return ExitCode::UNSPECIFIED_ERROR;
        }
        // Cards and other Entries fields link to the column type pages
        $this->showcasePageIds = array_values(array_map(
            fn(string $key) => $gridPages[$key]->id,
            array_filter(array_keys($gridPages), fn(string $key) => ($gridPlans[$key]['parent'] ?? null) === self::GRID_ROOT && isset($gridPlans[$key]['links']))
        ));

        $this->importImages();

        foreach ($gridPlans as $key => $gridPlan) {
            if (!isset($gridPages[$key])) {
                continue;
            }
            isset($gridPlan['links'])
                ? $this->fillOverviewPage($gridPages[$key], $field, $gridPlan, $gridPages)
                : $this->fillGridPage($gridPages[$key], $gridPlan);
        }

        // Remove pages of column types or combinations that no longer exist
        $this->removeStaleGridPages($gridPages[self::GRID_ROOT], $gridPages);

        $this->printWarnings();
        $this->stdout(PHP_EOL . 'Done! ' . $gridPages[self::GRID_ROOT]->getUrl() . PHP_EOL, Console::FG_GREEN);

        return ExitCode::OK;
    }

    // Variations
    // =========================================================================

    /**
     * The value a dimension has when it is not varied: the field's default option when it has one, else the first value.
     */
    private function baseValue(FieldInterface $field, array $values): mixed
    {
        $default = property_exists($field, 'default') ? $field->default : null;
        return in_array($default, $values, true) ? $default : $values[0];
    }

    /**
     * Whether the fields a variant changes (compared to the base variant) are shown in a column of this width on the page, following
     * the "Column width" rules in their field conditions. Other rules (e.g. on another field's value) aren't checked.
     */
    private function variantShownAt(EntryType $cellType, array $variant, float $width): bool
    {
        $base = $this->gridCellVariants($cellType)[0];
        $key = (string)round($width * 100);
        foreach ($variant as $handle => $value) {
            if (($base[$handle] ?? null) === $value) {
                continue;
            }
            // A Content Block's field ("<block field>.<field>") is shown where its block field is
            try {
                $condition = $cellType->getFieldLayout()->getField(explode('.', $handle)[0])->getElementCondition();
            } catch (\InvalidArgumentException) {
                continue;
            }
            foreach ($condition?->getConditionRules() ?? [] as $rule) {
                if ($rule instanceof ColumnWidthConditionRule && in_array($key, $rule->getValues(), true) !== ($rule->operator === 'in')) {
                    return false;
                }
            }
        }
        return true;
    }

    /**
     * The base values with one field changed at a time, for each of its other values.
     */
    private function singleChanges(array $base, array $dimensions): array
    {
        $variants = [];
        foreach ($dimensions as $handle => $values) {
            foreach ($values as $value) {
                if ($value !== $base[$handle]) {
                    $variants[] = [$handle => $value] + $base;
                }
            }
        }
        return $variants;
    }

    private function combinations(array $dimensions): array
    {
        $combinations = [[]];
        foreach ($dimensions as $handle => $values) {
            $next = [];
            foreach ($combinations as $combination) {
                foreach ($values as $value) {
                    $next[] = $combination + [$handle => $value];
                }
            }
            $combinations = $next;
        }
        return $combinations;
    }

    // Filling pages
    // =========================================================================

    /**
     * Blocks linking to the given pages, the first that the content builder allows:
     *  - a block with an Entries field (e.g. "Overview", shown as cards);
     *  - content rows: preferably one full row with a column whose Entries field takes all pages (e.g. "Overview", cards three per
     *    row), with `$showTitle` the title in its own blockTitle; else columns that take fewer pages (e.g. a single "Card"),
     *    repeated as many per row as their width rules allow, below a full row with the title in a column with a blockTitle field
     *    (e.g. "Text");
     *  - a list of links in the first block with a rich text field.
     * With `$showTitle`, the title is shown above the links (in a blockTitle field).
     *
     * @param Entry[] $pages
     */
    private function overviewBlocks(Matrix $field, Entry $page, string $title, array $pages, bool $showTitle = false): array
    {
        $titleValue = $showTitle ? ['blockTitle' => $title] : [];
        $ids = array_map(fn(Entry $page) => $page->id, $pages);
        foreach ($field->getEntryTypes() as $blockType) {
            foreach ($blockType->getFieldLayout()->getCustomFields() as $blockField) {
                if ($blockField instanceof EntriesField) {
                    return [['type' => $blockType->handle, 'enabled' => true, 'title' => $title, 'fields' => $titleValue + [$blockField->handle => $ids]]];
                }
            }
        }

        $rows = $this->overviewRows($field, $page, $title, $ids, $showTitle);
        if ($rows) {
            return $rows;
        }

        foreach ($field->getEntryTypes() as $blockType) {
            foreach ($blockType->getFieldLayout()->getCustomFields() as $blockField) {
                if ($blockField::class === self::CKEDITOR_FIELD_TYPE) {
                    $links = array_map(fn(Entry $page) => '<li><a href="{entry:' . $page->id . ':url||' . $page->getUrl() . '}">' . htmlspecialchars($page->title) . '</a></li>', $pages);
                    return [['type' => $blockType->handle, 'enabled' => true, 'title' => $title, 'fields' => $titleValue + [$blockField->handle => '<ul>' . implode('', $links) . '</ul>']]];
                }
            }
        }

        $this->warnings[] = 'No block or column with an Entries or rich text field found to link the showcase pages from their parent page.';
        return [];
    }

    /**
     * The overview as content rows (see overviewBlocks()), or [] when the content builder has no rows or no column with an Entries field.
     *
     * @param int[] $ids
     */
    private function overviewRows(Matrix $field, Entry $page, string $title, array $ids, bool $showTitle): array
    {
        $settings = $this->trinitySettings();
        $rowTypes = array_map(fn(EntryType $type) => $type->handle, $field->getEntryTypes());
        if (!in_array($settings->rowEntryType, $rowTypes, true)) {
            return [];
        }

        // A column that takes all pages at once in a full row (an Entries field without a lower maximum, e.g. "Overview"), else one
        // that takes fewer (e.g. a single "Card"); and a column for the title
        $listType = $listField = $cardType = $entriesField = $headingType = null;
        foreach ($this->gridCellTypes() as $cellType) {
            foreach ($cellType->getFieldLayout()->getCustomFields() as $cellField) {
                if ($cellField instanceof EntriesField) {
                    $takesAll = !$cellField->maxRelations || $cellField->maxRelations >= count($ids);
                    if (!$listType && $takesAll && $this->gridFits('full', [$cellType->handle])) {
                        [$listType, $listField] = [$cellType, $cellField];
                    } elseif (!$cardType) {
                        [$cardType, $entriesField] = [$cellType, $cellField];
                    }
                }
                if (!$headingType && $cellField->handle === 'blockTitle') {
                    $headingType = $cellType;
                }
            }
        }
        if (!$listType && !$cardType) {
            return [];
        }

        $row = fn(string $layout, array $cells) => ['type' => $settings->rowEntryType, 'enabled' => true, 'title' => $title, 'fields' => [
            $settings->layoutField => $layout,
            $settings->cellsField => array_combine(array_map(fn(int $i) => 'new' . ($i + 1), array_keys($cells)), $cells),
        ]];

        if ($listType) {
            // Its other fields as in its base variant (e.g. "Overview options" Entries, a grid), without links
            $variant = [$listField->handle => $ids];
            foreach ($listType->getFieldLayout()->getCustomFields() as $cellField) {
                if ($cellField instanceof Link) {
                    $variant[$cellField->handle] = false;
                }
            }
            $cell = $this->gridCellBlock($listType, $this->applyConditions($listType, $variant + $this->gridCellVariants($listType)[0]), $page, 0);
            $hasTitle = $listType->getFieldLayout()->getFieldByHandle('blockTitle') !== null;
            if ($hasTitle) {
                $cell['fields']['blockTitle'] = $showTitle ? $title : null;
            }
            $heading = $showTitle && !$hasTitle && $headingType
                ? [$row('full', [['type' => $headingType->handle, 'enabled' => true, 'fields' => ['blockTitle' => $title]]])]
                : [];
            return [...$heading, $row('full', [$cell])];
        }

        $rows = $showTitle && $headingType ? [$row('full', [['type' => $headingType->handle, 'enabled' => true, 'fields' => ['blockTitle' => $title]]])] : [];

        // The column's other fields as in its base variant (e.g. "Card type" Entry), the Entries field with these pages
        $base = $this->gridCellVariants($cardType)[0];
        $cell = fn(array $cellIds) => $this->gridCellBlock($cardType, $this->applyConditions($cardType, [$entriesField->handle => $cellIds] + $base), $page, 0);

        // All pages in one column (a full row), or as many columns per row as fit, each with as many pages as it takes
        $perCell = $entriesField->maxRelations ?: count($ids);
        $layout = 'full';
        $perRow = 1;
        foreach (['thirds' => 3, 'halves' => 2, 'full' => 1] as $candidate => $count) {
            if ($this->gridFits($candidate, array_fill(0, $count, $cardType->handle))) {
                [$layout, $perRow] = [$candidate, $count];
                break;
            }
        }
        if ($perCell >= count($ids) || !$this->gridFits($layout, array_fill(0, $perRow, $cardType->handle))) {
            return [...$rows, $row('full', [$cell($ids)])];
        }

        foreach (array_chunk(array_chunk($ids, $perCell), $perRow) as $chunk) {
            $cells = array_map($cell, $chunk);
            // An incomplete last row: the empty columns get an empty heading column (e.g. an empty "Text")
            while (count($cells) < $perRow && $headingType) {
                $cells[] = ['type' => $headingType->handle, 'enabled' => true, 'fields' => []];
            }
            if (count($cells) === $perRow) {
                $rows[] = $row($layout, $cells);
            }
        }
        return $rows;
    }

    /**
     * Content Builder content is translated per site, so the same content is written to every site.
     */
    private function saveOnAllSites(Entry $page, array $fieldValues, string $label, string $summary): void
    {
        foreach ($page->getSupportedSites() as $siteInfo) {
            $siteId = is_array($siteInfo) ? $siteInfo['siteId'] : $siteInfo;
            $sitePage = Entry::find()->id($page->id)->siteId($siteId)->status(null)->one();
            if (!$sitePage) {
                continue;
            }
            $sitePage->setFieldValues($fieldValues);
            if (!Craft::$app->getElements()->saveElement($sitePage)) {
                $this->stderr("✗ {$label} ({$sitePage->getSite()->handle}): " . implode(' ', $sitePage->getFirstErrors()) . PHP_EOL, Console::FG_RED);
                return;
            }
        }
        $this->stdout("✓ {$label}: {$summary}" . PHP_EOL, Console::FG_GREEN);
    }

    // Content rows
    // =========================================================================

    /**
     * The content row showcase, a page tree of its own under the "gridbuilder" page (ContentbuilderShowcase::gridParentSlug()):
     *  - level 1: the parent page, with cards to every column type, the "Layouts" page, the "2/3 page" and the "3/4 page";
     *  - level 2: a page per column type, with cards to its combination with every column type (itself included);
     *  - level 3: a page per combination of two column types, under the type that comes first in the gridCells field
     *    (the "Image" page links to "Text + Image" under "Text"). Two different types: every layout they fit in, both ways round,
     *    and each one first on mobile. The same type twice: the type alone, in every layout it fits in, and its own variants
     *    (filled/empty fields, options) at 1/2 next to the base variant;
     *  - "Layouts": every layout with neutral cells, every vertical alignment and a row with a mobile order;
     *  - "2/3 page" / "3/4 page": every cell type in the layouts allowed when the content builder is that wide, like a page with a sidebar
     *    (see ContentbuilderShowcase::pageWidth()).
     * Backgrounds rotate over the rows; on a page with "subject" rows (the type at 1/2), every background shows at least once on one.
     *
     * A row is ['layout' => …, 'cells' => [[cell type handle, [field handle => variant]], …], 'alignment' => …, 'background' => …].
     * A page is ['title' => …, 'slug' => …, 'parent' => page key|null, 'intro' => …] with 'rows' (content rows) or 'links' (overview title => page keys).
     *
     * @return array<string, array> page key => page, parents before their children
     */
    private function planGrid(EntryType $rowType): array
    {
        $content = $this->blockContent($this->trinitySettings()->rowEntryType);
        $parentContent = $this->contentData['gridParent'] ?? [];
        $cellTypes = $this->gridCellTypes();
        $handles = array_keys($cellTypes);
        $partner = $content['partner'] ?? 'cellText';
        $visual = $content['visualPartner'] ?? 'cellImage';

        $rowFields = $rowType->getFieldLayout()->getCustomFields();
        $backgroundField = $this->fieldByHandle($rowFields, 'backgroundColor');
        $backgrounds = $backgroundField ? ContentbuilderShowcase::dimensionValues($backgroundField) : [null];
        $alignmentField = $this->fieldByHandle($rowFields, 'gridAlignment');
        $alignments = $alignmentField ? ContentbuilderShowcase::dimensionValues($alignmentField) : [];

        $plans = [self::GRID_ROOT => [
            'title' => $parentContent['title'] ?? 'Gridbuilder',
            'slug' => ContentbuilderShowcase::gridParentSlug(),
            'parent' => null,
            'intro' => $parentContent['intro'] ?? '<p>An overview of every column type of the “Content row” block. Each column type links to its combination with every other column type.</p>',
            'links' => ['Column types' => $handles, 'Layouts' => ['layouts', ...array_map(fn(string $slug) => "pageWidth:{$slug}", array_keys(ContentbuilderShowcase::GRID_PAGE_WIDTH_SLUGS))]],
        ]];

        // A page per pair of column types; pairs without rows (blockedCombinations in config/trinity.php, or a type that only fits
        // full rows) get no page. The type's own page always exists.
        $pairs = [];
        foreach ($handles as $i => $a) {
            foreach (array_slice($handles, $i) as $b) {
                if ($a !== $b && !$this->layouts()->isCombinationAllowed($a, $b)) {
                    continue;
                }
                $rows = $a === $b ? $this->gridSingleTypeRows($cellTypes[$a]) : $this->gridPairRows($a, $b);
                if ($a !== $b && !$rows) {
                    continue;
                }
                $nameA = $cellTypes[$a]->name;
                $nameB = $cellTypes[$b]->name;
                $pairs[$this->gridPairKey($a, $b)] = [
                    'title' => "{$nameA} + {$nameB}",
                    'slug' => $this->gridTypeSlug($a) . '-' . $this->gridTypeSlug($b),
                    'parent' => $a,
                    'intro' => $a === $b
                        ? ($this->gridFits('halves', [$a, $a]) || $this->gridFits('thirdTwoThirds', [$a, $a]) || $this->gridFits('twoThirdsThird', [$a, $a])
                            ? "The “{$nameA}” column on its own, next to itself in every layout it fits in, and its variations at 1/2."
                            : "The “{$nameA}” column only fits full rows: the column on its own and its variations.")
                        : "The “{$nameA}” and “{$nameB}” columns in every layout they fit in, both ways round, and each one first on mobile.",
                    'rows' => $this->gridBackgrounds($rows, $backgrounds),
                ];
            }
        }

        foreach ($handles as $i => $handle) {
            $combinations = array_values(array_filter(
                array_map(fn(int $j) => $this->gridPairKey($handles[min($i, $j)], $handles[max($i, $j)]), array_keys($handles)),
                fn(string $key) => isset($pairs[$key]),
            ));
            $plans[$handle] = [
                'title' => $cellTypes[$handle]->name,
                'slug' => $this->gridTypeSlug($handle),
                'parent' => self::GRID_ROOT,
                'intro' => '<p>The “' . htmlspecialchars($cellTypes[$handle]->name) . '” column next to every column type.</p>',
                'links' => ['Combinations' => $combinations],
            ];
        }
        $plans += $pairs;

        $rows = [];
        foreach ([
            'full' => [$partner],
            'halves' => [$partner, $visual],
            'thirds' => [$partner, $visual, $partner],
            'thirdTwoThirds' => [$visual, $partner],
            'twoThirdsThird' => [$partner, $visual],
        ] as $layout => $cellHandles) {
            if (!$this->gridFits($layout, $cellHandles)) {
                $this->warnings[] = "Layouts page: no \"{$layout}\" row, the partner types (content.json blocks.gridRow) don't fit its columns.";
                continue;
            }
            $rows[] = $this->gridRow($layout, array_map(fn($handle) => [$handle, []], $cellHandles));
        }
        // Mobile order 3 – Auto – 1: stacked, the right column comes first and the middle one fills position 2
        if ($this->gridFits('thirds', [$partner, $visual, $partner])) {
            $rows[] = $this->gridRow('thirds', [
                [$partner, [$this->trinitySettings()->mobileOrderField => '3']],
                [$visual, []],
                [$partner, [$this->trinitySettings()->mobileOrderField => '1']],
            ]);
        }
        $baseAlignment = $alignmentField ? $this->baseValue($alignmentField, $alignments) : null;
        foreach ($alignments as $alignment) {
            if ($alignment !== $baseAlignment) {
                $rows[] = $this->gridRow('halves', [[$partner, []], [$visual, []]], ['alignment' => $alignment]);
            }
        }
        $plans['layouts'] = [
            'title' => 'Layouts',
            'slug' => 'layouts',
            'parent' => self::GRID_ROOT,
            'intro' => 'Every layout of the content row, every vertical alignment, and three columns that stack in another order on mobile (right, middle, left).',
            'rows' => $this->gridBackgrounds($rows, $backgrounds),
        ];

        foreach (ContentbuilderShowcase::GRID_PAGE_WIDTH_SLUGS as $slug => $pageWidth) {
            $rows = [];
            foreach ($cellTypes as $handle => $cellType) {
                foreach ($this->layouts()->allowedLayouts($pageWidth) as $layout) {
                    $widths = $this->layouts()->columnWidths($layout, $pageWidth);
                    if (!$this->layouts()->isTypeAllowed($handle, $widths[0])) {
                        continue;
                    }
                    $partnerMisfits = array_filter(array_slice($widths, 1), fn(float $width) => !$this->layouts()->isTypeAllowed($partner, $width));
                    $handles = array_merge([$handle], array_fill(0, count($widths) - 1, $partner));
                    if ($partnerMisfits || !$this->layouts()->areCombinationsAllowed($handles)) {
                        continue;
                    }
                    $cells = array_fill(0, count($widths), [$partner, []]);
                    $cells[0] = [$handle, []];
                    $rows[] = $this->gridRow($layout, $cells);
                }
            }
            $width = $this->layouts()->formatWidth($pageWidth);
            $plans["pageWidth:{$slug}"] = [
                'title' => "{$width} page",
                'slug' => $slug,
                'parent' => self::GRID_ROOT,
                'intro' => "The content builder at {$width} of the page width, like a page with a sidebar: only layouts whose columns are at least 1/4 of the page, and every column type checked against its width on the page.",
                'rows' => $this->gridBackgrounds($rows, $backgrounds),
            ];
        }

        return $plans;
    }

    /**
     * Two different column types: every layout they fit in, both ways round (in thirds: a, b, a and b, a, b),
     * then each one on the right and first on mobile.
     */
    private function gridPairRows(string $a, string $b): array
    {
        $rows = [];
        foreach (['halves', 'thirdTwoThirds', 'twoThirdsThird', 'thirds'] as $layout) {
            foreach ([[$a, $b], [$b, $a]] as [$first, $second]) {
                $handles = $layout === 'thirds' ? [$first, $second, $first] : [$first, $second];
                if ($this->gridFits($layout, $handles)) {
                    $rows[] = $this->gridRow($layout, array_map(fn($handle) => [$handle, []], $handles));
                }
            }
        }
        foreach ([[$a, $b], [$b, $a]] as [$left, $right]) {
            $layout = $this->gridFirstFit(['halves', 'thirdTwoThirds', 'twoThirdsThird'], [$left, $right]);
            if ($layout) {
                $rows[] = $this->gridRow($layout, [[$left, []], [$right, [$this->trinitySettings()->mobileOrderField => '1']]]);
            }
        }
        return $rows;
    }

    /**
     * One column type: on its own, next to itself in every layout it fits in, its own variants at 1/2 next to the base variant,
     * and the right one first on mobile.
     */
    private function gridSingleTypeRows(EntryType $cellType): array
    {
        $handle = $cellType->handle;
        // On its own only when it may be full width (config/trinity.php → maxWidthPerType)
        $rows = $this->gridFits('full', [$handle]) ? [$this->gridRow('full', [[$handle, []]])] : [];
        foreach (['halves', 'thirds', 'thirdTwoThirds', 'twoThirdsThird'] as $layout) {
            $handles = array_fill(0, count(Layout::LAYOUTS[$layout]), $handle);
            if ($this->gridFits($layout, $handles)) {
                $rows[] = $this->gridRow($layout, array_map(fn($handle) => [$handle, []], $handles), ['subject' => $layout === 'halves']);
            }
        }

        $layout = $this->layouts()->isCombinationAllowed($handle, $handle)
            ? $this->gridFirstFit(['halves', 'thirdTwoThirds', 'twoThirdsThird'], [$handle, $handle])
            : null;
        if (!$layout) {
            // Not next to itself (config/trinity.php → blockedCombinations, or a minimum width above 1/2): its variants on their
            // own, if it may be full width
            if ($this->gridFits('full', [$handle])) {
                foreach (array_slice($this->gridCellVariants($cellType), 1) as $variant) {
                    $rows[] = $this->gridRow('full', [[$handle, $variant]]);
                }
            }
            return $rows;
        }
        $width = Layout::LAYOUTS[$layout][0];
        foreach (array_slice($this->gridCellVariants($cellType), 1) as $variant) {
            // A variant of a field that its field condition hides at that width (e.g. only for full width columns) gets a full row
            if (!$this->variantShownAt($cellType, $variant, $width) && $this->gridFits('full', [$handle])) {
                $rows[] = $this->gridRow('full', [[$handle, $variant]]);
                continue;
            }
            $rows[] = $this->gridRow($layout, [[$handle, $variant], [$handle, []]], ['subject' => $layout === 'halves']);
        }
        $rows[] = $this->gridRow($layout, [[$handle, []], [$handle, [$this->trinitySettings()->mobileOrderField => '1']]]);
        return $rows;
    }

    private function gridRow(string $layout, array $cells, array $extra = []): array
    {
        return $extra + [
            'layout' => $layout,
            'cells' => $cells,
            'alignment' => null,
            'background' => null,
            'subject' => false,
        ];
    }

    /**
     * Whether these column types (left to right) are all allowed in their column of the layout, and in the same row.
     */
    private function gridFits(string $layout, array $handles): bool
    {
        if (!$this->layouts()->areCombinationsAllowed(array_slice($handles, 0, count(Layout::LAYOUTS[$layout])))) {
            return false;
        }
        foreach (Layout::LAYOUTS[$layout] as $i => $width) {
            if (!isset($handles[$i]) || !$this->layouts()->isTypeAllowed($handles[$i], $width)) {
                return false;
            }
        }
        return true;
    }

    private function gridFirstFit(array $layouts, array $handles): ?string
    {
        foreach ($layouts as $layout) {
            if ($this->gridFits($layout, $handles)) {
                return $layout;
            }
        }
        return null;
    }

    /**
     * Variants of a cell's own fields (filled/empty, options, item counts), the base variant (all filled, default options) first.
     * The options of a Content Block field's fields (Lightswitch and option fields) vary too, as "<block field>.<field>"; its other
     * fields are filled when the block is. Fields hidden by a condition on another field's value (e.g. only for "Card type"
     * Custom) are null in the variant (see applyConditions()); variants that are the same after that are shown once.
     * Variants without content (every content field empty) are skipped; pin fields with blocks.<cell type>.fixed in content.json.
     *
     * @return array<array<string, mixed>>
     */
    private function gridCellVariants(EntryType $cellType): array
    {
        return $this->cellVariants[$cellType->handle] ??= $this->buildCellVariants($cellType);
    }

    private function buildCellVariants(EntryType $cellType): array
    {
        $fixed = $this->blockContent($cellType->handle)['fixed'] ?? [];
        $dimensions = [];
        $base = [];
        // Fields with a single value (e.g. always filled): in every variant, so their conditions are applied too
        $constants = [];
        // Fields that hold content (not options or switches): a variant with all of them empty or hidden is skipped
        $contentHandles = [];
        foreach ($cellType->getFieldLayout()->getCustomFields() as $field) {
            // The mobile order gets a row of its own instead of multiplying every variant
            if ($field->handle === $this->trinitySettings()->mobileOrderField) {
                continue;
            }
            // An Entries field with explicit "counts" in content.json ({"section": …, "counts": [10, 3, 0]}): those item counts
            $counts = $this->entriesCounts($field, $cellType->handle);
            $values = array_key_exists($field->handle, $fixed) ? [$fixed[$field->handle]] : ($counts ?? ContentbuilderShowcase::dimensionValues($field));
            if (count($values) > 1) {
                $dimensions[$field->handle] = $values;
                $base[$field->handle] = $this->baseValue($field, $values);
            } else {
                $constants[$field->handle] = $values[0];
            }
            // With explicit counts that include 0, empty is a variant of its own (e.g. "no partners chosen" shows them all)
            $emptyMeansSomething = $counts !== null && in_array(0, $counts, true);
            if (!$emptyMeansSomething && (!$field instanceof Lightswitch && in_array(true, $values, true) || ContentbuilderShowcase::isCountField($field))) {
                $contentHandles[] = $field->handle;
            }

            foreach ($field instanceof ContentBlock ? $field->getFieldLayout()->getCustomFields() : [] as $blockField) {
                $key = "{$field->handle}.{$blockField->handle}";
                $blockValues = array_key_exists($key, $fixed) ? [$fixed[$key]] : ContentbuilderShowcase::dimensionValues($blockField);
                if (count($blockValues) > 1 && !in_array(true, $blockValues, true) || $blockField instanceof Lightswitch) {
                    $dimensions[$key] = $blockValues;
                    $base[$key] = $this->baseValue($blockField, $blockValues);
                }
            }
        }

        // Every combination of the fields' values, or, when that gets too many (a cell type with many option fields), each value
        // of each field on its own next to the base values
        $combinations = array_product(array_map('count', $dimensions)) <= self::MAX_CELL_VARIANTS
            ? $this->combinations($dimensions)
            : $this->singleChanges($base, $dimensions);

        $base = $this->applyConditions($cellType, $base + $constants);
        $variants = [serialize($base) => $base];
        foreach ($combinations as $variant) {
            $variant = $this->applyConditions($cellType, $variant + $constants);
            $content = array_intersect_key($variant, array_flip($contentHandles));
            // (no content fields to check, e.g. only an Entries field whose empty value is a variant itself: nothing is empty)
            $isEmpty = $contentHandles && !array_filter($content, fn($value) => !in_array($value, [false, 0, null], true));
            if (!$isEmpty) {
                $variants[serialize($variant)] ??= $variant;
            }
        }
        return array_values($variants);
    }

    /**
     * The variant with null for the fields that a condition on another field's value hides (Craft's Options and Lightswitch field
     * rules; Trinity's column width rules are checked per row, see variantShownAt()), and for the fields of a hidden or empty
     * Content Block field.
     */
    private function applyConditions(EntryType $cellType, array $variant): array
    {
        // An unsaved cell with the variant's options and switches, to match the conditions against
        // (in the cells field: an entry only has its type, and so its field layout, in a section or field that allows that type)
        $cell = new Entry([
            'fieldId' => Craft::$app->getFields()->getFieldByHandle($this->trinitySettings()->cellsField)?->id,
            'typeId' => $cellType->id,
        ]);
        foreach ($cellType->getFieldLayout()->getCustomFields() as $field) {
            if (isset($variant[$field->handle]) && ($field instanceof Lightswitch || is_string($variant[$field->handle]))) {
                $cell->setFieldValue($field->handle, $variant[$field->handle]);
            }
        }

        foreach ($cellType->getFieldLayout()->getCustomFields() as $field) {
            if (!array_key_exists($field->handle, $variant)) {
                continue;
            }
            foreach ($field->layoutElement?->getElementCondition()?->getConditionRules() ?? [] as $rule) {
                // "has a value" / "is empty" on a relational field (e.g. an image): the variant only says filled (true) or not, the
                // unsaved cell has no related elements, so match against the variant itself
                if ($rule instanceof RelationalFieldConditionRule && in_array($rule->operator, ['notempty', 'empty'], true)) {
                    $related = Craft::$app->getFields()->getFieldByUid($rule->getFieldUid())?->handle;
                    $filled = !in_array($variant[$related] ?? null, [null, false, 0], true);
                    if ($filled !== ($rule->operator === 'notempty')) {
                        $variant[$field->handle] = null;
                        break;
                    }
                    continue;
                }
                if ($rule instanceof ElementConditionRuleInterface && !$rule instanceof ColumnWidthConditionRule && !$rule->matchElement($cell)) {
                    $variant[$field->handle] = null;
                    break;
                }
            }
            if ($field instanceof ContentBlock && in_array($variant[$field->handle], [null, false], true)) {
                foreach ($variant as $key => $value) {
                    if (str_starts_with($key, "{$field->handle}.")) {
                        $variant[$key] = null;
                    }
                }
            }
        }
        return $variant;
    }

    /**
     * Rotates the backgrounds over the rows, and makes sure every background shows at least once on a "subject" row (the cell at 1/2).
     */
    private function gridBackgrounds(array $rows, array $backgrounds): array
    {
        foreach ($rows as $i => &$row) {
            $row['background'] = $backgrounds[$i % count($backgrounds)];
        }
        unset($row);

        $subjectRows = array_values(array_filter($rows, fn(array $row) => $row['subject']));
        if ($subjectRows) {
            foreach (array_diff($backgrounds, array_column($subjectRows, 'background')) as $background) {
                $rows[] = ['background' => $background] + $subjectRows[0];
            }
        }
        return $rows;
    }

    private function fillGridPage(Entry $page, array $plan): void
    {
        $cellTypes = $this->gridCellTypes();
        $seen = [];
        $blocks = [];
        foreach ($plan['rows'] as $i => $row) {
            $cells = [];
            foreach ($row['cells'] as $j => [$handle, $variant]) {
                if (!isset($cellTypes[$handle])) {
                    $this->warnings[] = "Cell type \"{$handle}\" (content.json blocks.gridRow) is not available in the grid.";
                    continue;
                }
                // Per cell type on this page: the first instance shows every rich text feature, the second one gets a long title
                $nth = $seen[$handle] = ($seen[$handle] ?? -1) + 1;
                $cells['new' . ($j + 1)] = $this->gridCellBlock($cellTypes[$handle], $variant, $page, $nth);
            }

            $fields = array_filter([
                $this->trinitySettings()->layoutField => $row['layout'],
                'gridAlignment' => $row['alignment'],
                'backgroundColor' => $row['background'],
            ], fn($value) => $value !== null) + [$this->trinitySettings()->cellsField => $cells];

            $blocks['new' . ($i + 1)] = ['type' => $this->trinitySettings()->rowEntryType, 'enabled' => true, 'fields' => $fields];
        }

        $this->saveOnAllSites($page, [
            self::FIELD_HANDLE => $blocks,
            self::INTRO_FIELD_HANDLE => '<p>' . count($blocks) . ' rows. ' . htmlspecialchars($plan['intro']) . '</p>',
        ], $plan['title'], count($blocks) . ' rows');
    }

    private function gridCellBlock(EntryType $cellType, array $variant, Entry $page, int $nth): array
    {
        // The fields the variant doesn't set as in the base variant, without the ones their conditions hide
        $variant = $this->applyConditions($cellType, $variant + $this->gridCellVariants($cellType)[0]);
        $values = [];
        foreach ($cellType->getFieldLayout()->getCustomFields() as $field) {
            // "Auto" unless the row sets it (the dropdown has no default value to fall back on)
            if ($field->handle === $this->trinitySettings()->mobileOrderField && !array_key_exists($field->handle, $variant)) {
                continue;
            }
            $fieldVariant = array_key_exists($field->handle, $variant)
                ? $variant[$field->handle]
                : $this->baseValue($field, ContentbuilderShowcase::dimensionValues($field));
            // Hidden by a condition (applyConditions())
            if ($fieldVariant === null) {
                continue;
            }
            $value = $field instanceof ContentBlock && $fieldVariant === true
                ? $this->contentBlockValue($field, $variant, $cellType->handle, $page, $nth)
                : $this->fieldValue($field, $fieldVariant, $cellType->handle, $page, $nth === 0, $nth === 1, $nth);
            if ($value !== null) {
                $values[$field->handle] = $value;
            }
        }
        return ['type' => $cellType->handle, 'enabled' => true, 'fields' => $values];
    }

    /**
     * A filled Content Block field: its fields as in the variant ("<block field>.<field>"), the others filled. Content is looked up
     * like for the cell's own fields (blocks.<cell type>.fields.<field> → fields.<field> → a fallback per field type).
     */
    private function contentBlockValue(ContentBlock $field, array $variant, string $blockHandle, Entry $page, int $nth): array
    {
        $values = [];
        foreach ($field->getFieldLayout()->getCustomFields() as $blockField) {
            $key = "{$field->handle}.{$blockField->handle}";
            $blockVariant = array_key_exists($key, $variant)
                ? $variant[$key]
                : (in_array(true, ContentbuilderShowcase::dimensionValues($blockField), true) ? true : $this->baseValue($blockField, ContentbuilderShowcase::dimensionValues($blockField)));
            $value = $this->fieldValue($blockField, $blockVariant, $blockHandle, $page, $nth === 0, $nth === 1, $nth);
            if ($value !== null) {
                $values[$blockField->handle] = $value;
            }
        }
        return ['fields' => $values];
    }

    /**
     * @return array<string, EntryType> cell type handle => entry type, with the name it has in the grid
     */
    private function gridCellTypes(): array
    {
        $field = Craft::$app->getFields()->getFieldByHandle($this->trinitySettings()->cellsField);
        $cellTypes = [];
        foreach ($field instanceof Matrix ? $field->getEntryTypes() : [] as $entryType) {
            $cellTypes[$entryType->handle] = $entryType;
        }
        return $cellTypes;
    }

    private function gridPairKey(string $a, string $b): string
    {
        return "{$a}+{$b}";
    }

    /** E.g. cellText → text */
    private function gridTypeSlug(string $cellTypeHandle): string
    {
        return $this->pageSlug((string)preg_replace('/^cell/', '', $cellTypeHandle));
    }

    /**
     * Finds or creates every grid showcase page (the parent page first, then the pages below it).
     *
     * @return array<string, Entry> page key => page
     */
    private function ensureGridPages(Section $section, EntryType $pageType, ?User $author, array $plans): array
    {
        $pages = [];
        foreach ($plans as $key => $plan) {
            if ($plan['parent'] === null) {
                $page = ContentbuilderShowcase::findGridParentPage()
                    ?? $this->createPage($section, $pageType, $author, $plan['title'], $plan['slug']);
            } else {
                $parent = $pages[$plan['parent']] ?? null;
                $page = $parent
                    ? ($this->findChildPage($parent, $plan['slug']) ?? $this->createPage($section, $pageType, $author, $plan['title'], $plan['slug'], $parent))
                    : null;
            }
            if (!$page && $plan['parent'] === null) {
                return [];
            }
            if ($page) {
                $pages[$key] = $page;
            }
        }
        return $pages;
    }

    /**
     * A grid showcase page that links to other grid showcase pages: an overview block per group of links.
     *
     * @param array<string, Entry> $gridPages
     */
    private function fillOverviewPage(Entry $page, Matrix $field, array $plan, array $gridPages): void
    {
        $blocks = [];
        $count = 0;
        foreach ($plan['links'] as $title => $keys) {
            $linked = array_values(array_filter(array_map(fn(string $key) => $gridPages[$key] ?? null, $keys)));
            $overview = $linked ? $this->overviewBlocks($field, $page, $title, $linked, true) : [];
            foreach ($overview as $block) {
                $blocks['new' . (count($blocks) + 1)] = $block;
            }
            if ($overview) {
                $count += count($linked);
            }
        }

        $this->saveOnAllSites($page, [
            self::FIELD_HANDLE => $blocks,
            self::INTRO_FIELD_HANDLE => $plan['intro'],
        ], $plan['title'], $count . ' pages linked');
    }

    /**
     * Removes grid showcase pages that are no longer planned (a column type was removed or renamed), deepest first.
     *
     * @param array<string, Entry> $gridPages
     */
    private function removeStaleGridPages(Entry $root, array $gridPages): void
    {
        $ids = array_map(fn(Entry $page) => $page->id, $gridPages);
        $descendants = Entry::find()->section(ContentbuilderShowcase::SECTION_HANDLE)->descendantOf($root->id)->id(array_merge(['not'], $ids))->status(null)->all();
        foreach (array_reverse($descendants) as $page) {
            Craft::$app->getElements()->deleteElement($page);
            $this->stdout("✓ Removed \"{$page->title}\" (no longer part of the grid showcase)" . PHP_EOL, Console::FG_YELLOW);
        }
    }

    // Field values
    // =========================================================================

    /**
     * Returns the value to store for a field. `$variant` is a literal option value, or true/false for filled/empty.
     * Content is looked up in content.json: blocks.<block>.fields.<field> → fields.<field> → a fallback per field type.
     * Extend `fallbackValue()` / `normalizeContent()` when blocks get new field types.
     */
    private function fieldValue(FieldInterface $field, mixed $variant, string $blockHandle, Entry $page, bool $full = false, bool $long = false, int $nth = 0): mixed
    {
        if ($field instanceof Lightswitch) {
            return (bool)$variant;
        }
        if (ContentbuilderShowcase::isCountMatrix($field) && is_int($variant)) {
            // Item count variant: the first N items from content.json, padded with fallback items
            $items = array_slice(array_values((array)($this->contentFor($blockHandle, $field->handle) ?? [])), 0, $variant);
            $items = array_pad($items, $variant, []);
            return $this->nestedEntries($field, $items, $page, $blockHandle, $full, $long);
        }
        if ($field instanceof EntriesField && is_int($variant) && ContentbuilderShowcase::isCountField($field)) {
            // Item count variant: the first N related entries
            $content = $this->contentFor($blockHandle, $field->handle);
            $ids = $content === null ? $this->fallbackValue($field, $page) : $this->normalizeContent($field, $content, $page, $blockHandle);
            if (count($ids) < $variant) {
                $this->warnings[] = "Only " . count($ids) . " of {$variant} entries available for {$blockHandle}.{$field->handle}.";
            }
            return array_slice($ids, 0, $variant);
        }
        if (!is_bool($variant)) {
            return $variant;
        }
        if ($variant === false) {
            return $this->emptyValue($field);
        }
        if ($long && ContentbuilderShowcase::isTitleField($field)) {
            return $this->longTitle();
        }

        $content = $this->contentFor($blockHandle, $field->handle);
        if ($content === null) {
            $value = $this->fallbackValue($field, $page, $full, "{$blockHandle}.{$field->handle}", $long);
            if ($value === null) {
                $this->warnings[] = "No content for {$blockHandle}.{$field->handle} (" . $field::displayName() . ') — add it to content.json.';
            }
            return $value;
        }

        return $this->normalizeContent($field, $content, $page, $blockHandle, $full, $long, $nth);
    }

    private function normalizeContent(FieldInterface $field, mixed $content, Entry $page, string $blockHandle, bool $full = false, bool $long = false, int $nth = 0): mixed
    {
        if ($field::class === self::CKEDITOR_FIELD_TYPE) {
            // A list of texts is cycled over the filled instances
            if (is_array($content) && array_is_list($content)) {
                $content = $content[$nth % count($content)];
            }
            return $this->richText($field, (string)$content, $full, "{$blockHandle}.{$field->handle}");
        }

        // Plain text too: with lists of the same length, values of different fields stay paired (a number and its description)
        if ($field instanceof PlainText && is_array($content) && array_is_list($content)) {
            return (string)$content[$nth % count($content)];
        }

        if ($field instanceof AssetsField) {
            $keys = $content === '*' ? array_keys($this->imageIds) : (array)$content;
            $ids = [];
            foreach ($keys as $key) {
                if (isset($this->imageIds[$key])) {
                    $ids[] = $this->imageIds[$key];
                } else {
                    $this->warnings[] = "Image \"{$key}\" used by {$blockHandle}.{$field->handle} is not defined in content.json images.";
                }
            }
            return $field->maxRelations ? array_slice($ids, 0, $field->maxRelations) : $ids;
        }

        if ($field instanceof EntriesField) {
            // "@showcase" = other showcase pages; "@section:<handle>" = entries of that section in its order (e.g. people, which have
            // no URI), starting one further every time on the same page so the columns show different entries (with and without a
            // photo, …); otherwise a list of entry URIs (on the primary site).
            if ($content === '@showcase') {
                return $this->fallbackValue($field, $page);
            }
            if (is_array($content) && isset($content['section'])) {
                $content = '@section:' . $content['section'];
            }
            if (is_string($content) && str_starts_with($content, '@section:')) {
                $sectionHandle = substr($content, strlen('@section:'));
                $ids = Entry::find()->section($sectionHandle)->ids();
                if (!$ids) {
                    $this->warnings[] = "No entries in section \"{$sectionHandle}\" for {$blockHandle}.{$field->handle} (e.g. run statik/dummy-content first).";
                    return [];
                }
                $cursorKey = $page->id . ':' . $sectionHandle;
                $offset = ($this->sectionCursors[$cursorKey] = ($this->sectionCursors[$cursorKey] ?? -1) + 1) % count($ids);
                $ids = array_merge(array_slice($ids, $offset), array_slice($ids, 0, $offset));
                return $field->maxRelations ? array_slice($ids, 0, $field->maxRelations) : $ids;
            }
            $ids = [];
            foreach ((array)$content as $uri) {
                $entry = Entry::find()->uri($uri)->status(null)->one();
                $entry ? $ids[] = $entry->id : $this->warnings[] = "Entry with URI \"{$uri}\" not found for {$blockHandle}.{$field->handle}.";
            }
            return $ids;
        }

        if ($field instanceof Matrix && $this->ctaLinkField($field)) {
            // A list of link sets ([[link, …], [link, …]]) is cycled over the filled instances
            $content = (array)$content;
            if (is_array($content[0] ?? null) && array_is_list($content[0])) {
                $content = $content[$nth % count($content)];
            }
            return $this->ctaEntries($field, (array)$content, $blockHandle);
        }

        if ($field::class === 'verbb\formie\fields\Forms') {
            $form = \verbb\formie\elements\Form::find()->handle($content)->one();
            if (!$form) {
                $this->warnings[] = "Form \"{$content}\" not found for {$blockHandle}.{$field->handle}; using the first form.";
                return $this->fallbackValue($field, $page);
            }
            return [$form->id];
        }

        if ($field instanceof Matrix) {
            return $this->nestedEntries($field, (array)$content, $page, $blockHandle, $full, $long);
        }

        return $content;
    }

    private function fallbackValue(FieldInterface $field, Entry $page, bool $full = false, string $context = '', bool $long = false): mixed
    {
        return match (true) {
            $field::class === self::CKEDITOR_FIELD_TYPE => $this->richText($field, null, $full, $context),
            $field instanceof PlainText, $field instanceof AnchorLink => 'Lorem ipsum dolor sit amet',
            $field instanceof Url => 'https://www.statik.be',
            $field instanceof AssetsField => $field->maxRelations ? array_slice(array_values($this->imageIds), 0, $field->maxRelations) : array_slice(array_values($this->imageIds), 0, 4),
            $field instanceof EntriesField => array_slice(array_values(array_diff($this->showcasePageIds, [$page->id])), 0, min(3, $field->maxRelations ?: 3)),
            $field instanceof Matrix && $this->ctaLinkField($field) => $this->ctaEntries($field, [['type' => 'url', 'value' => 'https://www.statik.be', 'text' => 'Read more']], $context),
            $field instanceof Link => $this->linkValue(['type' => 'url', 'value' => 'https://www.statik.be', 'text' => 'Read more'], $context),
            $field::class === 'verbb\formie\fields\Forms' => array_filter([\verbb\formie\elements\Form::find()->one()?->id]),
            $field instanceof Matrix => $this->nestedEntries($field, [[], [], []], $page, $context, $full, $long),
            default => null,
        };
    }

    private function emptyValue(FieldInterface $field): mixed
    {
        return match (true) {
            $field instanceof AssetsField, $field instanceof EntriesField, $field instanceof Matrix => [],
            default => null,
        };
    }

    /**
     * The Link field of a CTA field's entries (e.g. cta/ctas: Matrix fields of "Link" entries), or null for other Matrix fields.
     */
    private function ctaLinkField(Matrix $field): ?Link
    {
        foreach ($field->getEntryTypes()[0]?->getFieldLayout()->getCustomFields() ?? [] as $nestedField) {
            if ($nestedField instanceof Link) {
                return $nestedField;
            }
        }
        return null;
    }

    /**
     * CTA fields get a Link entry per link. Links in content.json:
     * { "type": "url"|"email"|"tel"|"entry"|"asset", "value": "...", "text": "...", "newWindow": false, "anchor": "...",
     *   "fields": { "linkStyle": "btn btn--primary" } }
     * "fields" are the other fields of the Link entry (the link style). For "entry" links, value is the entry URI on the
     * primary site ("__home__" for the homepage); for "asset" links, an image key.
     */
    private function ctaEntries(Matrix $field, array $links, string $context): array
    {
        $entryType = $field->getEntryTypes()[0];
        $linkField = $this->ctaLinkField($field);
        $layout = $entryType->getFieldLayout();

        $result = [];
        foreach ($links as $link) {
            $value = $this->linkValue((array)$link, "{$context}.{$field->handle}");
            if ($value === null) {
                continue;
            }
            $fields = [$linkField->handle => $value];
            foreach ($link['fields'] ?? [] as $handle => $fieldValue) {
                if ($layout->getFieldByHandle($handle)) {
                    $fields[$handle] = $fieldValue;
                } else {
                    $this->warnings[] = "{$context}.{$field->handle}: the \"{$entryType->name}\" entries have no \"{$handle}\" field.";
                }
            }
            $number = count($result) + 1;
            $result['new' . $number] = ['type' => $entryType->handle, 'enabled' => true, 'fields' => $fields];
            if ($field->maxEntries && $number >= $field->maxEntries) {
                break;
            }
        }
        return $result;
    }

    /**
     * A content.json link as a Link field value.
     */
    private function linkValue(array $link, string $context): ?array
    {
        $type = $link['type'] ?? 'url';
        $value = $link['value'] ?? '';
        $siteId = Craft::$app->getSites()->getPrimarySite()->id;

        if ($type === 'entry') {
            $entryId = Entry::find()->uri($value)->status(null)->one()?->id;
            if (!$entryId) {
                $this->warnings[] = "{$context}: entry with URI \"{$value}\" not found; link skipped.";
                return null;
            }
            $value = "{entry:{$entryId}@{$siteId}:url}";
        } elseif ($type === 'asset') {
            if (!isset($this->imageIds[$value])) {
                $this->warnings[] = "{$context}: image \"{$value}\" is not defined in content.json images; link skipped.";
                return null;
            }
            $value = "{asset:{$this->imageIds[$value]}@{$siteId}:url}";
        } elseif (!in_array($type, ['url', 'email', 'tel'], true)) {
            $this->warnings[] = "{$context}: link type \"{$type}\" is not supported; link skipped.";
            return null;
        }

        return array_filter([
            'type' => $type,
            'value' => $value,
            'label' => $link['text'] ?? null,
            'target' => !empty($link['newWindow']) ? '_blank' : null,
            'urlSuffix' => !empty($link['anchor']) ? '#' . ltrim($link['anchor'], '#') : null,
        ]);
    }

    /**
     * Nested Matrix items in content.json: a list of objects keyed by field handle, with an optional "type"
     * (nested entry type handle, defaults to the first one). Missing fields get fallback content.
     */
    private function nestedEntries(Matrix $field, array $items, Entry $page, string $blockHandle, bool $full = false, bool $long = false): array
    {
        $entryTypes = $field->getEntryTypes();
        $result = [];
        foreach (array_values($items) as $i => $item) {
            $type = $item['type'] ?? $entryTypes[0]->handle;
            $entryType = collect($entryTypes)->firstWhere('handle', $type);
            if (!$entryType) {
                $this->warnings[] = "Nested entry type \"{$type}\" does not exist in {$blockHandle}.{$field->handle}.";
                continue;
            }
            // Only the first nested item of the "full" / "long" instance gets the stress content
            $itemFull = $full && $i === 0;
            $itemLong = $long && $i === 0;
            $context = "{$blockHandle}.{$field->handle}";
            $values = [];
            foreach ($entryType->getFieldLayout()->getCustomFields() as $nestedField) {
                if ($itemLong && ContentbuilderShowcase::isTitleField($nestedField)) {
                    $values[$nestedField->handle] = $this->longTitle();
                    continue;
                }
                $values[$nestedField->handle] = array_key_exists($nestedField->handle, $item)
                    ? $this->normalizeContent($nestedField, $item[$nestedField->handle], $page, $context, $itemFull)
                    : $this->fallbackValue($nestedField, $page, $itemFull, "{$context}.{$nestedField->handle}");
            }
            $result['new' . ($i + 1)] = ['type' => $type, 'enabled' => true, 'fields' => array_filter($values, fn($value) => $value !== null)];
        }
        return $result;
    }

    // Rich text (CKEditor)
    // =========================================================================

    /**
     * CKEditor content, adapted to what the field's toolbar offers:
     *  - every instance has bold, italic and linked text; when the content lacks one, a sample sentence is added;
     *  - the "full" instance (the first one where the field is filled) also gets a heading for every allowed
     *    heading level, a bulleted list and a numbered list.
     * Sample texts come from content.json "richText" (see RICH_TEXT_DEFAULTS).
     */
    private function richText(FieldInterface $field, ?string $html, bool $full, string $context): string
    {
        /** @var \craft\ckeditor\Field $field */
        $settings = ($this->contentData['richText'] ?? []) + self::RICH_TEXT_DEFAULTS;
        $toolbar = $field->toolbar;
        $isGiven = $html !== null;
        $html ??= '<p>Lorem ipsum dolor sit amet, consectetur adipiscing elit. Integer posuere erat a ante venenatis dapibus posuere velit aliquet.</p>';

        foreach ($this->unsupportedTags($field, $html) as $tag) {
            $this->warnings[] = "{$context}: <{$tag}> is not available in this field's editor; remove it from content.json.";
        }

        $missing = [];
        if (in_array('bold', $toolbar, true) && !preg_match('/<(strong|b)[\s>]/i', $html)) {
            $missing['bold'] = '<strong>' . $settings['bold'] . '</strong>';
        }
        if (in_array('italic', $toolbar, true) && !preg_match('/<(em|i)[\s>]/i', $html)) {
            $missing['italic'] = '<em>' . $settings['italic'] . '</em>';
        }
        if (in_array('link', $toolbar, true) && !preg_match('/<a\s/i', $html)) {
            $missing['link'] = '<a href="' . htmlspecialchars($settings['link']) . '">' . $settings['linkText'] . '</a>';
        }
        if ($missing) {
            if ($isGiven) {
                $this->warnings[] = "{$context}: content has no " . implode('/', array_keys($missing)) . ' text; a sample sentence was added.';
            }
            $html .= '<p>' . implode(', ', $missing) . '.</p>';
        }

        if ($full) {
            $levels = in_array('heading', $toolbar, true) && $field->headingLevels ? array_map('intval', array_values($field->headingLevels)) : [];
            $lists = array_values(array_filter([
                in_array('bulletedList', $toolbar, true) ? 'ul' : null,
                in_array('numberedList', $toolbar, true) ? 'ol' : null,
            ]));
            $items = '<li>' . implode('</li><li>', $settings['listItems']) . '</li>';
            $headings = array_values($settings['headings']);

            // Alternate headings with lists (or a paragraph once the lists are used up)
            for ($i = 0; $i < max(count($levels), count($lists)); $i++) {
                if (isset($levels[$i])) {
                    $html .= "<h{$levels[$i]}>" . $headings[$i % count($headings)] . "</h{$levels[$i]}>";
                }
                $html .= isset($lists[$i]) ? "<{$lists[$i]}>{$items}</{$lists[$i]}>" : $settings['paragraph'];
            }
        }

        return $html;
    }

    /**
     * An excessively long title (content.json "longTitle"), to test wrapping, hyphenation and overflow.
     */
    private function longTitle(): string
    {
        return $this->contentData['longTitle'] ?? self::LONG_TITLE_DEFAULT;
    }

    /**
     * Tags in the content that this field's editor can't produce. Skipped for editors with source editing.
     */
    private function unsupportedTags(FieldInterface $field, string $html): array
    {
        /** @var \craft\ckeditor\Field $field */
        $toolbar = $field->toolbar;
        if (in_array('sourceEditing', $toolbar, true)) {
            return [];
        }
        $levels = in_array('heading', $toolbar, true) && $field->headingLevels ? array_map('intval', $field->headingLevels) : [];

        preg_match_all('/<([a-z][a-z0-9]*)[\s>\/]/i', $html, $matches);
        $unsupported = [];
        foreach (array_unique(array_map('strtolower', $matches[1])) as $tag) {
            $feature = self::RICH_TEXT_FEATURES[$tag] ?? null;
            if (($feature && !in_array($feature, $toolbar, true)) || (preg_match('/^h([1-6])$/', $tag, $h) && !in_array((int)$h[1], $levels, true))) {
                $unsupported[] = $tag;
            }
        }
        return $unsupported;
    }

    // Images
    // =========================================================================

    /**
     * Imports the images from content.json into the showcase folder. Each image has a key and either a
     * "url" or a "file" (relative to the content.json folder), plus optional "alt", "caption", "copyright" and "filename".
     */
    private function importImages(): void
    {
        $images = $this->contentData['images'] ?? [];
        if (!$images) {
            return;
        }

        $folder = $this->getImageFolder();
        if (!$folder) {
            return;
        }

        foreach ($images as $key => $image) {
            $source = $image['file'] ?? $image['url'] ?? null;
            if (!$source) {
                $this->warnings[] = "Image \"{$key}\" has no url or file.";
                continue;
            }
            $extension = strtolower(pathinfo(parse_url($source, PHP_URL_PATH) ?? '', PATHINFO_EXTENSION)) ?: 'jpg';
            $filename = $image['filename'] ?? StringHelper::toKebabCase($key) . '.' . $extension;

            $asset = Asset::find()->folderId($folder->id)->filename($filename)->one();
            $needsFile = !$asset || $this->refreshImages;
            $tempPath = null;

            if ($needsFile) {
                $tempPath = $this->fetchImage($source);
                if (!$tempPath) {
                    $this->warnings[] = "Could not fetch image \"{$key}\" from {$source}.";
                    continue;
                }
            }

            if ($asset && $tempPath) {
                Craft::$app->getAssets()->replaceAssetFile($asset, $tempPath, $filename);
            } elseif (!$asset) {
                $asset = new Asset();
                $asset->tempFilePath = $tempPath;
                $asset->filename = $filename;
                $asset->newFolderId = $folder->id;
                $asset->volumeId = $folder->volumeId;
                $asset->avoidFilenameConflicts = true;
                $asset->setScenario(Asset::SCENARIO_CREATE);
            }

            $asset->alt = $image['alt'] ?? null;
            $layout = $asset->getFieldLayout();
            foreach (['imageCaption' => 'caption', 'imageCopyright' => 'copyright'] as $fieldHandle => $property) {
                if (isset($image[$property]) && $layout?->getFieldByHandle($fieldHandle)) {
                    $asset->setFieldValue($fieldHandle, $image[$property]);
                }
            }

            if (Craft::$app->getElements()->saveElement($asset)) {
                $this->imageIds[$key] = $asset->id;
            } else {
                $this->warnings[] = "Could not save image \"{$key}\": " . implode(' ', $asset->getFirstErrors());
            }
        }

        $this->stdout('✓ Images: ' . count($this->imageIds) . ' of ' . count($images) . ' available' . PHP_EOL, Console::FG_GREEN);
    }

    private function fetchImage(string $source): ?string
    {
        $tempPath = Craft::$app->getPath()->getTempPath() . '/contentbuilder-showcase-' . StringHelper::randomString(8);

        if (!preg_match('/^https?:\/\//', $source)) {
            $path = str_starts_with($source, '/') ? $source : $this->contentDir . '/' . $source;
            return is_file($path) && copy($path, $tempPath) ? $tempPath : null;
        }

        try {
            Craft::createGuzzleClient()->get($source, ['sink' => $tempPath, 'timeout' => 30]);
            return $tempPath;
        } catch (\Throwable $e) {
            return null;
        }
    }

    private function getImageFolder(): ?\craft\models\VolumeFolder
    {
        $settings = $this->contentData['assets'] ?? [];
        $volume = Craft::$app->getVolumes()->getVolumeByHandle($settings['volume'] ?? 'publicFiles');
        if (!$volume) {
            $this->warnings[] = 'Asset volume "' . ($settings['volume'] ?? 'publicFiles') . '" not found; no images imported.';
            return null;
        }
        $path = trim($settings['folder'] ?? 'contentbuilder-showcase', '/') . '/';
        return Craft::$app->getAssets()->ensureFolderByFullPathAndVolume($path, $volume);
    }

    // Pages
    // =========================================================================

    private function findChildPage(Entry $parent, string $slug): ?Entry
    {
        // By ID, so Craft reads the parent's current position in the structure: creating a page moves the pages after it
        return Entry::find()->section(ContentbuilderShowcase::SECTION_HANDLE)->descendantOf($parent->id)->descendantDist(1)->slug($slug)->status(null)->one();
    }

    private function createPage(Section $section, EntryType $pageType, ?User $author, string $title, string $slug, ?Entry $parent = null): ?Entry
    {
        $page = new Entry();
        $page->sectionId = $section->id;
        $page->typeId = $pageType->id;
        $page->title = $title;
        $page->slug = $slug;
        $page->setAuthorIds($author ? [$author->id] : []);
        if ($parent) {
            $page->setParentId($parent->id);
        }
        if (!Craft::$app->getElements()->saveElement($page)) {
            $this->stderr("✗ Could not create page \"{$title}\": " . implode(' ', $page->getFirstErrors()) . PHP_EOL, Console::FG_RED);
            return null;
        }
        return $page;
    }

    private function getPageEntryType(Section $section): ?EntryType
    {
        foreach ($section->getEntryTypes() as $entryType) {
            if ($entryType->getFieldLayout()->getFieldByHandle(self::FIELD_HANDLE)) {
                return $entryType;
            }
        }
        return null;
    }

    private function pageSlug(string $blockHandle): string
    {
        return StringHelper::toKebabCase($blockHandle);
    }

    // Helpers
    // =========================================================================

    private function loadContent(): bool
    {
        $path = $this->content ? FileHelper::normalizePath($this->content) : ContentbuilderShowcase::CONTENT_PATH;
        if (!is_file($path)) {
            $this->stderr("Content file not found: {$path}" . PHP_EOL, Console::FG_RED);
            return false;
        }
        try {
            $this->contentData = Json::decode(file_get_contents($path)) ?? [];
        } catch (\Throwable $e) {
            $this->stderr("Invalid JSON in {$path}: {$e->getMessage()}" . PHP_EOL, Console::FG_RED);
            return false;
        }
        $this->contentDir = dirname($path);
        return true;
    }

    private function blockContent(string $blockHandle): array
    {
        return $this->contentData['blocks'][$blockHandle] ?? [];
    }

    /**
     * Content for a block field: blocks.<block>.fields.<field>, falling back to the shared fields.<field>.
     */
    /**
     * The item counts set for an Entries field in content.json ({"section": "<handle>", "counts": [10, 6, 3, 1, 0]}), largest
     * first, or null to use the default variations (3, 2, 1, 0).
     *
     * @return int[]|null
     */
    private function entriesCounts(FieldInterface $field, string $blockHandle): ?array
    {
        $content = $field instanceof EntriesField ? $this->contentFor($blockHandle, $field->handle) : null;
        if (!is_array($content) || !isset($content['counts']) || !is_array($content['counts'])) {
            return null;
        }
        $counts = array_values(array_unique(array_map('intval', $content['counts'])));
        rsort($counts);
        return $counts ?: null;
    }

    private function contentFor(string $blockHandle, string $fieldHandle): mixed
    {
        return $this->blockContent($blockHandle)['fields'][$fieldHandle] ?? $this->contentData['fields'][$fieldHandle] ?? null;
    }

    private function fieldByHandle(array $fields, string $handle): ?FieldInterface
    {
        foreach ($fields as $field) {
            if ($field->handle === $handle) {
                return $field;
            }
        }
        return null;
    }

    private function printGridPlan(array $gridPlans): void
    {
        foreach ($gridPlans as $key => $plan) {
            if (isset($plan['links'])) {
                $this->stdout(str_pad("{$plan['title']} ({$key})", 46) . count(array_merge(...array_values($plan['links']))) . ' pages linked' . PHP_EOL, Console::FG_CYAN);
                continue;
            }
            $layouts = array_unique(array_column($plan['rows'], 'layout'));
            $this->stdout(str_pad("  {$plan['title']} ({$key})", 46) . str_pad(count($plan['rows']) . ' rows', 16), Console::FG_CYAN);
            $this->stdout(implode(', ', $layouts) . PHP_EOL);
        }
        if ($gridPlans) {
            $this->stdout(PHP_EOL);
        }
    }

    private function printWarnings(): void
    {
        foreach (array_unique($this->warnings) as $warning) {
            $this->stdout('! ' . $warning . PHP_EOL, Console::FG_YELLOW);
        }
    }

    /** Trinity's layout maths with this project's settings (config/trinity.php) */
    private function layouts(): Layout
    {
        return Trinity::getInstance()->getLayouts();
    }

    /** Trinity's settings: the row entry type and field handles */
    private function trinitySettings(): Settings
    {
        return Trinity::getInstance()->getSettings();
    }
}
