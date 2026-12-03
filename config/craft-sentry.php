<?php

use craft\helpers\App;

return [
    'enabled'       => App::env('CRAFT_ENVIRONMENT') === 'production',
    'anonymous'     => true,
    'clientDsn'     => "",
    'excludedCodes' => ['400', '404', '429'],
    'excludedExceptions' => [
        \craft\errors\ImageTransformException::class,
        \yii\web\ForbiddenHttpException::class,
        \craft\errors\AssetDisallowedExtensionException::class,
        \craft\errors\FsObjectNotFoundException::class,
        \Imagine\Exception\RuntimeException::class,
        \craft\errors\ImageException::class,
    ],
    'release'       => App::env('SENTRY_RELEASE') ?: null,
];

