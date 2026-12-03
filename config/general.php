<?php

/**
 * General Configuration
 *
 * All of your system's general configuration settings go in here. You can see a
 * list of the available settings in vendor/craftcms/cms/src/config/GeneralConfig.php.
 */

use craft\helpers\App;

$settings = [
    // Global settings
    '*' => [
        'enableGql' => false,
        // Singles as global Twig variables by handle (searchResults, cookiePolicy, …): no query per template
        'preloadSingles' => true,
        'defaultWeekStartDay' => 1,
        'defaultTokenDuration' => 'P10D',
        'defaultCpLocale' => 'nl-BE',
        'addTrailingSlashesToUrls' => true,
        'useEmailAsUsername' => true,
        'enableCsrfProtection' => true,
        'omitScriptNameInUrls' => true,
        'postCpLoginRedirect' => 'entries',
        'maxRevisions' => 10,
        'defaultCpLanguage' => 'nl',
        // CRAFT_SECURITY_KEY (.env.example, craft setup/security-key); SECURITY_KEY for older .env files
        'securityKey' => App::env('CRAFT_SECURITY_KEY') ?: App::env('SECURITY_KEY'),
        'elevatedSessionDuration' => 360000,
        'verificationCodeDuration' => 'P3W',
        'transformGifs' => false,
        'preserveImageColorProfiles' => true,
        'preserveCmykColorspace' => true,
        'upscaleImages' => true,
        'revAssetUrls' => true,
        'defaultSearchTermOptions' => array(
            'subLeft' => true,
            'subRight' => true,
        ),
        'asyncCsrfInputs' => true,
        // The SVGs in config/icons as the "Custom" icon set (custom:<file name>), e.g. for Button Group options
        'customIconPath' => '@config/icons',
    ],

    // Production environment settings
    'production' => [
        'enableTemplateCaching' => true,
        'backupOnUpdate' => true,
        'allowAdminChanges' => (php_sapi_name() === 'cli'),
        'allowUpdates' => false,
        'aliases' => [
            'baseUrl' => App::env('BASE_URL'),
        ],
    ],
    // Staging environment settings
    'staging' => [
        'testToEmailAddress' => App::env("DEBUG_EMAIL"),
        'enableTemplateCaching' => true,
        'backupOnUpdate' => false,
        'allowAdminChanges' => (php_sapi_name() === 'cli'),
        'allowUpdates' => false,
        'aliases' => [
            'baseUrl' => App::env('BASE_URL'),
        ],
    ],

    // Dev environment settings
    'dev' => [
        'enableTemplateCaching' => false,
        'backupOnUpdate' => false,
        'devMode' => true,
        'aliases' => [
            'baseUrl' => App::env('BASE_URL'),
        ],
    ],
];

if (App::env('PUBLIC_ACCOUNT_FLOW')) {
    $settings['*']['loginPath'] = [
        'nl' => '/aanmelden',
        'fr' => '/inscrivez-vous',
        'en' => '/login'
    ];

    $settings['*']['setPasswordPath'] = [
        'nl' => '/wachtwoord-vernieuwen',
        'fr' => '/renouveler-mot-de-passe',
        'en' => '/renew-password'
    ];

    $settings['*']['activateAccountSuccessPath'] = [
        'nl' => '/registratie-voltooid',
        'fr' => '/inscription-terminee',
        'en' => '/registration-completed'
    ];

    $settings['*']['setPasswordSuccessPath'] = [
        'nl' => '/wachtwoord-ingesteld',
        'fr' => '/mot-de-passe-ensemble',
        'en' => '/password-set'
    ];
}

return $settings;
