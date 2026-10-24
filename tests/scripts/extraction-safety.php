<?php

require_once dirname(__DIR__) . '/strict-diagnostics.php';
$archive = $argv[1];
$case = $argv[2];
if ($case !== 'http-sibling') {
    require $archive;
    stream_wrapper_unregister('phar');
    Extract_low_title::go(true);
    echo $case === 'root-link' ? 'SAFE_RETURN' : 'UNSAFE_RETURN';
}
if ($case === 'http-sibling') {
    stream_wrapper_unregister('phar');
    $_SERVER['REQUEST_METHOD'] = 'GET';
    $_SERVER['REQUEST_URI'] = '/low_title.phar/../low_title-outside/sentinel.txt';
    require $archive;
    echo 'UNSAFE_RETURN';
}
