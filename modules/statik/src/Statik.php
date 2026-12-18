<?php

namespace modules\statik;

use Craft;
use craft\base\conditions\BaseCondition;
use craft\console\Application as ConsoleApplication;
use craft\elements\conditions\entries\EntryCondition;
use craft\elements\Entry;
use craft\elements\User;
use craft\events\DefineEntryTypesForFieldEvent;
use craft\events\RegisterConditionRulesEvent;
use craft\events\RegisterCpNavItemsEvent;
use craft\events\RegisterTemplateRootsEvent;
use craft\events\SetAssetFilenameEvent;
use craft\events\TemplateEvent;
use craft\fields\Matrix;
use craft\helpers\Assets;
use craft\helpers\Cp as CpHelper;
use craft\helpers\Queue;
use craft\helpers\UrlHelper;
use craft\i18n\PhpMessageSource;
use craft\models\EntryType;
use craft\queue\jobs\ResaveElements;
use craft\services\ElementSources;
use craft\web\Application;
use craft\web\Response;
use craft\web\twig\variables\Cp;
use craft\web\twig\variables\CraftVariable;
use craft\web\View;
use modules\statik\assetbundles\Statik\StatikAsset;
use modules\statik\conditions\PageSectionConditionRule;
use modules\statik\helpers\ContentbuilderShowcase;
use modules\statik\services\LanguageService;
use modules\statik\variables\StatikVariable;
use modules\statik\web\twig\CtaExtension;
use modules\statik\web\twig\EmailExtension;
use modules\statik\web\twig\HyphenateExtension;
use modules\statik\web\twig\IconExtension;
use modules\statik\web\twig\ImageExtension;
use modules\statik\web\twig\PaginateExtension;
use modules\statik\web\twig\PhoneExtension;
use modules\statik\web\twig\StatikExtension;
use modules\statik\web\twig\ValidateInputExtension;
use statikbe\trinity\events\DefinePageWidthEvent;
use statikbe\trinity\events\RegisterPageWidthsEvent;
use statikbe\trinity\services\Rows;
use verbb\formie\events\ModifyFieldSlotTagEvent;
use yii\base\Event;
use yii\base\Module;
use yii\web\HttpException;

/**
 * Class Statik
 *
 * @author    Statik
 * @package   Statik
 * @since     1.0.0
 *
 */
class Statik extends Module
{
    // Static Properties
    // =========================================================================

    /**
     * @var Self
     */
    public static $instance;

    public const LANGUAGE_COOKIE = '__language';

    /**
     * Overview single => the section of its items. The items' URIs start with the overview's slug in the same site (their
     * uriFormat), so the items are resaved when that slug changes.
     */
    public const OVERVIEW_ITEM_SECTIONS = [
        'newsOverview' => 'news',
        'calendarOverview' => 'calendar',
        'knowledgeBaseOverview' => 'knowledgeBase',
    ];

    // Public Methods
    // =========================================================================

    public function __construct($id, $parent = null, array $config = [])
    {
        Craft::setAlias('@modules/statik', $this->getBasePath());

        // Translation category
        $i18n = Craft::$app->getI18n();
        /** @noinspection UnSafeIsSetOverArrayInspection */
        if (!isset($i18n->translations[$id]) && !isset($i18n->translations[$id . '*'])) {
            $i18n->translations[$id] = [
                'class' => PhpMessageSource::class,
                'sourceLanguage' => 'nl-BE',
                'basePath' => '@modules/statik/translations',
                'forceTranslation' => true,
                'allowOverrides' => true,
            ];
        }

        // Base template directory
        Event::on(View::class, View::EVENT_REGISTER_CP_TEMPLATE_ROOTS, function(RegisterTemplateRootsEvent $e) {
            if (is_dir($baseDir = $this->getBasePath() . DIRECTORY_SEPARATOR . 'templates')) {
                $e->roots[$this->id] = $baseDir;
            }
        });

        // Set this as the global instance of this module class
        static::setInstance($this);

        parent::__construct($id, $parent, $config);
    }

    public function init(): void
    {
        parent::init();
        self::$instance = $this;

        Event::on(User::class, User::EVENT_BEFORE_AUTHENTICATE, function($event) {
            if (Craft::$app->request->getIsCpRequest() && Craft::$app->config->custom->maintenanceMode) {
                throw new HttpException(503, 'The control panel is temporarily locked for maintenance.');
            }
        });

        Event::on(
            Application::class,
            Application::EVENT_BEFORE_REQUEST,
            function() {
                $request = Craft::$app->getRequest();
                if ($request->getIsCpRequest() && Craft::$app->config->custom->maintenanceMode) {
                    $path = $request->getPathInfo();

                    // INFO: Allow the login page and the action that actually processes login, logout. This way we can show a clear error message to the user.
                    $allowedPaths = [
                        'login',          // GET login page
                        'logout',
                        'actions/users/login', // POST login action
                    ];

                    $path = trim($path, '/');
                    $isAllowed = in_array($path, $allowedPaths, true);

                    if (!$isAllowed) {
                        /** @var Response $response */
                        $response = Craft::$app->getResponse();
                        $response->redirect('/admin/logout');
                        $response->send();
                        exit;
                    }
                }
            }
        );

        Event::on(Application::class, Application::EVENT_BEFORE_REQUEST, function() {
            $this->openOnlySingle();
        });

        // Add in our console commands
        if (Craft::$app instanceof ConsoleApplication) {
            $this->controllerNamespace = 'modules\statik\console\controllers';
        } else {
            $this->controllerNamespace = 'modules\statik\controllers';

            if (!Craft::$app->getRequest()->getIsCpRequest()) {
                $languageService = LanguageService::instance();
                $languageService->checkIfUserChangedLanguage();

                Event::on(
                    Application::class,
                    Application::EVENT_BEFORE_REQUEST,
                    function() use ($languageService) {
                        // INFO: this function will check if a redirect is needed and will do nothing if not
                        $languageService->redirect();
                    }
                );
            }
        }

        // Register our variables
        Event::on(CraftVariable::class, CraftVariable::EVENT_INIT, function(Event $event) {
            /** @var CraftVariable $variable */
            $variable = $event->sender;
            $variable->set('statik', StatikVariable::class);
        });

        // Register our Twig extensions
        Craft::$app->view->registerTwigExtension(new IconExtension());
        Craft::$app->view->registerTwigExtension(new ImageExtension());
        Craft::$app->view->registerTwigExtension(new CtaExtension());
        Craft::$app->view->registerTwigExtension(new EmailExtension());
        Craft::$app->view->registerTwigExtension(new ValidateInputExtension());
        Craft::$app->view->registerTwigExtension(new HyphenateExtension());
        Craft::$app->view->registerTwigExtension(new StatikExtension());
        Craft::$app->view->registerTwigExtension(new PaginateExtension());
        Craft::$app->view->registerTwigExtension(new PhoneExtension());

        Event::on(Assets::class, Assets::EVENT_SET_FILENAME, function(SetAssetFilenameEvent $event) {
            $event->extension = mb_strtolower($event->extension);
        });

        if (Craft::$app->getRequest()->getIsCpRequest()) {
            Event::on(View::class, View::EVENT_BEFORE_RENDER_TEMPLATE, function(TemplateEvent $event) {
                Craft::$app->getView()->registerAssetBundle(StatikAsset::class);
            });

            // Plugin JavaScript (Craft.t('formie', …) on Formie's Reports screen, Craft.t('seo-fields', …) in the redirects list, …)
            // only gets the translations a plugin registers, and these plugins don't: pass it the keys of our override files
            Event::on(View::class, View::EVENT_BEFORE_RENDER_PAGE_TEMPLATE, function(TemplateEvent $event) {
                $this->registerPluginJsTranslations();
            });

            // Matrix fields in cards view pass their entry type groups ("General", "Dynamic data") to the "Add" menu
            // untranslated (only the entry type names go through Craft::t('site')): give the menu copies with a translated group
            Event::on(Matrix::class, Matrix::EVENT_DEFINE_ENTRY_TYPES, function(DefineEntryTypesForFieldEvent $event) {
                $event->entryTypes = array_map(function(EntryType $entryType) {
                    if ($entryType->group === null) {
                        return $entryType;
                    }
                    $copy = clone $entryType;
                    $copy->group = Craft::t('site', $entryType->group);
                    return $copy;
                }, $event->entryTypes);
            });
        }

        // Formie multi-select dropdowns use our autocomplete component (frontend/js/components-core/autocomplete.component.ts)
        Event::on(\verbb\formie\fields\Dropdown::class, \verbb\formie\fields\Dropdown::EVENT_MODIFY_SLOT_TAG, function(ModifyFieldSlotTagEvent $event) {
            if ($event->key === 'fieldInput' && $event->tag && $event->field instanceof \verbb\formie\fields\Dropdown && $event->field->multi) {
                $event->tag->attributes['data-autocomplete'] = true;
            }
        });

        // clear cache after save for our global site settings (the layout keeps them under layout-siteSettings-<site id>)
        // TODO: if we have other global sections add them to clear their cache after save.
        Event::on(Entry::class, Entry::EVENT_AFTER_SAVE, function(Event $event) {
            /** @var Entry $entry */
            $entry = $event->sender;

            // Only the entries of a section: not the entries nested in a field (Matrix, content blocks), nor drafts and revisions
            if ($entry->fieldId !== null || $entry->getIsDraft() || $entry->getIsRevision()) {
                return;
            }

            $section = $entry->getSection();
            if ($section === null) {
                return;
            }

            if ($section->handle === 'siteSettings') {
                Craft::$app->getCache()->delete('layout-siteSettings-' . $entry->siteId);
            }

            // An overview's slug changed: its items' URIs (overview slug/item slug) follow, in that site
            $itemSection = self::OVERVIEW_ITEM_SECTIONS[$section->handle] ?? null;
            if ($itemSection && $entry->isAttributeDirty('slug')) {
                Queue::push(new ResaveElements([
                    'description' => "Updating the URLs of the {$itemSection} items",
                    'elementType' => Entry::class,
                    'criteria' => ['section' => $itemSection, 'siteId' => $entry->siteId, 'status' => null],
                ]));
            }
        });

        // "Page section" condition rule: for field conditions of nested entry types (e.g. a content row cell), the section of the
        // page the entry is on. Not offered elsewhere: it doesn't filter element queries
        Event::on(EntryCondition::class, BaseCondition::EVENT_REGISTER_CONDITION_RULES, function(RegisterConditionRulesEvent $event) {
            $fieldLayouts = $event->sender->getFieldLayouts();
            if (count($fieldLayouts) === 1 && self::isNestedEntryTypeLayout($fieldLayouts[0])) {
                $event->conditionRules[] = PageSectionConditionRule::class;
            }
        });

        // contentbuilder-showcase: the 2/3 and 3/4 content row showcase pages render the content builder narrower than the page
        Event::on(Rows::class, Rows::EVENT_DEFINE_PAGE_WIDTH, function(DefinePageWidthEvent $event) {
            $event->width = ContentbuilderShowcase::pageWidth($event->page) ?? $event->width;
        });
        Event::on(Rows::class, Rows::EVENT_REGISTER_PAGE_WIDTHS, function(RegisterPageWidthsEvent $event) {
            array_push($event->widths, ...array_values(ContentbuilderShowcase::GRID_PAGE_WIDTH_SLUGS));
        });

        Event::on(Cp::class, Cp::EVENT_REGISTER_CP_NAV_ITEMS, function(RegisterCpNavItemsEvent $event) {
            // Plugin labels that aren't translated: Navigate's sidebar label is a plain setting ("Navigations"), and SEO Fields
            // hardcodes its sub-items ("404's", "Redirects")
            foreach ($event->navItems as &$item) {
                if (($item['url'] ?? null) === 'navigate') {
                    $item['label'] = Craft::t('site', $item['label']);
                }
                if (($item['url'] ?? null) === 'seo-fields') {
                    foreach ($item['subnav'] ?? [] as $key => $subnav) {
                        $item['subnav'][$key]['label'] = Craft::t('seo-fields', $subnav['label']);
                    }
                }
            }
            unset($item);

            // Shortcuts to the settings screens: only for admins (content managers would get a 403)
            if (Craft::$app->getConfig()->getGeneral()->allowAdminChanges && Craft::$app->getUser()->getIsAdmin()) {
                $event->navItems[] = [
                    'url' => 'settings/fields',
                    'label' => 'Fields',
                    'icon' => '@appicons/field.svg',
                ];
                $event->navItems[] = [
                    'url' => 'settings/entry-types',
                    'label' => 'Entry types',
                    'icon' => '@appicons/files.svg',
                ];
                $event->navItems[] = [
                    'url' => 'settings/sections',
                    'label' => 'Sections',
                    'icon' => '@appicons/newspaper.svg',
                ];
            }
        });

        $this->setComponents([
            'language' => LanguageService::class,
        ]);

        $this->setHttpHeaders();
    }

    /**
     * An entries page in the CP menu (content/<page>) with only one single in it opens that single instead of a list with one
     * entry, e.g. Site settings. The page stays in the URL, so its menu item stays selected.
     */
    private function openOnlySingle(): void
    {
        $request = Craft::$app->getRequest();
        if (!$request->getIsCpRequest() || $request->getIsActionRequest() || !$request->getIsGet()) {
            return;
        }
        if (!preg_match('#^content/([^/]+)$#', $request->getPathInfo(), $matches)) {
            return;
        }

        // Only the sources the user can see. Disabled ones are filtered here and not by getSources(): without them it ignores the
        // page when the very first source is disabled. The single:<uid> keys come from the Expanded Singles plugin
        $sources = array_filter(
            Craft::$app->getElementSources()->getSources(Entry::class, withDisabled: true, page: $matches[1]),
            fn(array $source): bool => $source['type'] !== ElementSources::TYPE_HEADING && !($source['disabled'] ?? false),
        );
        $key = count($sources) === 1 ? (string)reset($sources)['key'] : '';
        if (!str_starts_with($key, 'single:')) {
            return;
        }

        $section = Craft::$app->getEntries()->getSectionByUid(substr($key, strlen('single:')));
        $site = CpHelper::requestedSite();
        if (!$section || !$site) {
            return;
        }

        // In the requested site, or else in another site the user can edit: for any other site Craft redirects to the single's own
        // URL, under Entries
        $entry = Entry::find()
            ->sectionId($section->id)
            ->siteId(Craft::$app->getSites()->getEditableSiteIds())
            ->preferSites([$site->id])
            ->unique()
            ->status(null)
            ->one();
        if (!$entry) {
            return;
        }

        $url = UrlHelper::cpUrl("content/{$matches[1]}/singles/{$entry->id}", ['site' => $entry->getSite()->handle]);
        Craft::$app->getResponse()->redirect($url)->send();
        exit;
    }

    /**
     * Whether a field layout is the layout of an entry type that no section uses (an entry type for Matrix fields only).
     */
    private static function isNestedEntryTypeLayout(\craft\models\FieldLayout $fieldLayout): bool
    {
        $entries = Craft::$app->getEntries();
        $entryType = $fieldLayout->provider instanceof EntryType ? $fieldLayout->provider : null;
        if (!$entryType && $fieldLayout->id) {
            foreach ($entries->getAllEntryTypes() as $type) {
                if ($type->fieldLayoutId === $fieldLayout->id) {
                    $entryType = $type;
                    break;
                }
            }
        }
        if (!$entryType) {
            return false;
        }
        foreach ($entries->getAllSections() as $section) {
            foreach ($section->getEntryTypes() as $sectionType) {
                if ($sectionType->id === $entryType->id) {
                    return false;
                }
            }
        }
        return true;
    }

    /**
     * Makes the keys of translations/<language>/<plugin>.php (overrides of a plugin's own translations) available to Craft.t()
     * in the control panel, for the plugins whose JavaScript translates strings without registering them.
     */
    private function registerPluginJsTranslations(): void
    {
        $language = Craft::$app->language;
        $base = Craft::$app->getPath()->getSiteTranslationsPath();
        $view = Craft::$app->getView();

        foreach (['formie', 'seo-fields', 'navigate'] as $category) {
            $keys = [];
            foreach (array_unique([substr($language, 0, 2), $language]) as $folder) {
                $file = "$base/$folder/$category.php";
                if (is_file($file)) {
                    $keys += (array)require $file;
                }
            }
            if ($keys) {
                $view->registerTranslations($category, array_map('strval', array_keys($keys)));
            }
        }
    }

    private function setHttpHeaders(): void
    {
        if (!Craft::$app->getRequest()->isConsoleRequest) {
            //Craft::$app->getResponse()->headers->add('Strict-Transport-Security', "max-age=31536000; includeSubDomains; preload");
            Craft::$app->getResponse()->headers->add('X-Frame-Options', 'SAMEORIGIN');
            Craft::$app->getResponse()->headers->add('X-XSS-Protection', '1; mode=block'); // Already deprecated
            Craft::$app->getResponse()->headers->add('X-Content-Type-Options', 'nosniff'); // Already deprecated
        }
    }
}
