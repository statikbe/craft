<?php
/**
 * Yii Application Config
 *
 * Edit this file at your own risk!
 *
 * The array returned by this file will get merged with
 * vendor/craftcms/cms/src/config/app/main.php and [web|console].php, when
 * Craft's bootstrap script is defining the configuration for the entire
 * application.
 *
 * You can define custom modules and system components, and even override the
 * built-in system components.
 */

use craft\helpers\App;
use craft\mail\transportadapters\Smtp;
use Psr\Log\LogLevel;
use craft\log\MonologTarget;

return [

    // All environments
    '*' => [
        'modules' => [
            'statik' => [
                'class' => \modules\statik\Statik::class,
            ],
        ],
        'components' => [
            'i18n' => [
                'translations' => [
                    // Dot-based keys used in templates/_site, e.g. 'contentBuilder.columns.table.swipe'|t("website name")
                    'website_name' => [
                        'class' => craft\i18n\PhpMessageSource::class,
                        'sourceLanguage' => 'en-US',
                        'basePath' => '@translations',
                        'forceTranslation' => true,
                    ],
                ],
            ],

            'path' => [
                'class' => \modules\statik\services\CompliledPath::class,
            ],
            'log' => [
                'monologTargetConfig' => [
                    'logContext' => false,
                ],
                'targets' => [
                    'statik' => [
                        'class' => MonologTarget::class,
                        'name' => 'statik',
                        'extractExceptionTrace' => !App::devMode(),
                        'allowLineBreaks' => App::devMode(),
                        'level' => App::devMode() ? LogLevel::DEBUG : LogLevel::INFO,
                        'categories' => ['statik', 'STATIK', 'Statik'],
                        'logContext' => App::devMode(),
                    ],
                ],
            ],
        ],
        'bootstrap' => ['statik'],
    ],


    'production' => [
        'components' => [
            'redis' => [
                'class' => \yii\redis\Connection::class,
                'hostname' => App::env('REDIS_HOSTNAME'),
                'port' => App::env('REDIS_PORT'),
                'password' => App::env('REDIS_PASSWORD'),
                'database' => 0,
            ],
            'cache' => [
                'class' => \yii\redis\Cache::class,
                'redis' => 'redis',
                // Give every cache entry a TTL by default so the 64MB instance
                // doesn't fill up with keys that never expire on their own
                'defaultDuration' => 86400,
            ],
            'session' => function () {
                // Store sessions in redis instead of the database, so session
                // reads/writes don't hold up a DB connection on every request
                $config = App::sessionConfig();
                $config['class'] = \yii\redis\Session::class;
                // Use a separate redis database, since yii\redis\Cache::flush()
                // runs FLUSHDB and would otherwise log everyone out on clear-caches
                $config['redis'] = [
                    'class' => \yii\redis\Connection::class,
                    'hostname' => App::env('REDIS_HOSTNAME'),
                    'port' => App::env('REDIS_PORT'),
                    'password' => App::env('REDIS_PASSWORD'),
                    'database' => 1,
                ];
                return Craft::createObject($config);
            },
            'mailer' => function () {
                $settings = App::mailSettings();
                $settings->transportType = \craftcms\postmark\Adapter::class;
                $settings->transportSettings = [
                    'token' => App::env("POSTMARK_API_KEY"),
                ];
                return Craft::createObject(App::mailerConfig($settings));
            },
            'db' => function () {
                $config = craft\helpers\App::dbConfig();
                // Enable profiling for the debug toolbar
                $config['enableProfiling'] = App::parseBooleanEnv('$DB_PROFILING') ?: false;
                // Reuse the DB connection across requests on the same PHP-FPM worker, since the DB host is remote
                $config['attributes'] = [
                    \PDO::ATTR_PERSISTENT => true,
                ];
                return Craft::createObject($config);
            },
        ],
    ],

    'staging' => [
        'components' => [
            'mailer' => function () {
                $settings = App::mailSettings();
                $settings->transportType = \craftcms\postmark\Adapter::class;
                $settings->transportSettings = [
                    'token' => App::env("POSTMARK_API_KEY"),
                ];
                return Craft::createObject(App::mailerConfig($settings));
            },
        ],
    ],

    'dev' => [
        'components' => [
            'mailer' => function () {
                $settings = App::mailSettings();
                $settings->transportType = Smtp::class;
                $settings->transportSettings = [
                    'host' => '127.0.0.1',
                    'port' => '1025',
                    'useAuthentication' => false,
                ];
                return Craft::createObject(App::mailerConfig($settings));
            }
        ]
    ],
];
