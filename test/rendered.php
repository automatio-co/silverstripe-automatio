<?php

// Prints the content of the newest draft as a template would show it: php test/rendered.php <project folder>
use SilverStripe\CMS\Model\SiteTree;
use SilverStripe\Core\CoreKernel;
use SilverStripe\Versioned\Versioned;

require $argv[1] . '/vendor/autoload.php';

$kernel = new CoreKernel($argv[1]);
$kernel->boot();
Versioned::set_stage(Versioned::DRAFT);

echo SiteTree::get()->sort('ID', 'DESC')->first()->obj('Content')->forTemplate();
