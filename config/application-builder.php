<?php

return [
    /*
    |--------------------------------------------------------------------------
    | Application Builder Paths
    |--------------------------------------------------------------------------
    |
    | Konfigurasi path untuk integrasi Xoose–LoveYou:
    | - template : Path template asli LoveYou (harus read-only)
    | - engine   : Path Python build engine
    | - workspace: Direktori kerja terisolasi per proyek/build
    | - builds   : Direktori artefak hasil build (.exe / distribusi)
    | - cache    : Direktori persistent cache workpath PyInstaller
    | - specs    : Direktori managed .spec file deterministik PyInstaller
    | - logs     : Direktori penyimpanan log proses build
    | - temp     : Direktori file sementara
    |
    */
    'paths' => [
        'template' => env(
            'APP_BUILDER_TEMPLATE_PATH',
            'D:/KULIAH/KODINGAN/screenshotusingpy'
        ),
        'engine' => env(
            'APP_BUILDER_ENGINE_PATH',
            'D:/KULIAH/KODINGAN/xoose-loveyou/builder'
        ),
        'workspace' => env(
            'APP_BUILDER_WORKSPACE_PATH',
            'D:/KULIAH/KODINGAN/xoose-loveyou/workspace'
        ),
        'builds' => env(
            'APP_BUILDER_OUTPUT_PATH',
            'D:/KULIAH/KODINGAN/xoose-loveyou/builds'
        ),
        'cache' => env(
            'APP_BUILDER_CACHE_PATH',
            'D:/KULIAH/KODINGAN/xoose-loveyou/cache'
        ),
        'specs' => env(
            'APP_BUILDER_SPEC_PATH',
            'D:/KULIAH/KODINGAN/xoose-loveyou/specs'
        ),
        'logs' => env(
            'APP_BUILDER_LOG_PATH',
            'D:/KULIAH/KODINGAN/xoose-loveyou/logs'
        ),
        'temp' => env(
            'APP_BUILDER_TEMP_PATH',
            'D:/KULIAH/KODINGAN/xoose-loveyou/temp'
        ),
    ],

    /*
    |--------------------------------------------------------------------------
    | Python Binary, Queue & Timeout
    |--------------------------------------------------------------------------
    */
    'python' => env('APP_BUILDER_PYTHON', 'python'),
    'build_timeout' => (int) env('APP_BUILDER_TIMEOUT', 3600),
    'queue_name' => env('APP_BUILDER_QUEUE', 'builds'),
];
