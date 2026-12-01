<?php
/**
 * Site configuration — edit these values for your server.
 */
return [
    'db_host' => '127.0.0.1',
    'db_port' => 3306,
    'db_name' => 'bisoft_cms',
    'db_user' => 'nario',
    'db_pass' => 'nariokotome',

    // Leave empty to auto-detect (works in a sub-folder such as /bisoft-web).
    // Or set explicitly, e.g. 'https://bisoftsystems.co.ke'
    'base_url' => 'https://bisoftlive.duckdns.org/bisoft/',

    // Max upload size in MB for images added through the CMS.
    'max_upload_mb' => 5,

    // Show detailed PHP errors (turn OFF in production).
    'debug' => false,
];
