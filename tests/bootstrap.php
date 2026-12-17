<?php

require dirname(__DIR__).'/vendor/autoload.php';
require __DIR__.'/stubs.php';

foreach (glob(__DIR__.'/fixtures/plugin-*/src/*.php') as $file) {
    require $file;
}

foreach (glob(__DIR__.'/fixtures/plugin-*/bootstrap.php') as $file) {
    require $file;
}

wpjs_reset_wordpress_state();
