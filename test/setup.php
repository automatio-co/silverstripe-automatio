<?php

// Makes an editor without the permission for the research section: php test/setup.php <project folder>
use SilverStripe\Core\CoreKernel;
use SilverStripe\Security\Group;
use SilverStripe\Security\Member;
use SilverStripe\Security\Permission;

require $argv[1] . '/vendor/autoload.php';

$kernel = new CoreKernel($argv[1]);
$kernel->boot();

$group = Group::create(['Title' => 'Readers', 'Code' => 'readers']);
$group->write();
Permission::grant($group->ID, 'CMS_ACCESS_CMSMain');
$member = Member::create(['FirstName' => 'Reader', 'Email' => 'reader@example.com']);
$member->write();
$member->changePassword('Test-password-1');
$member->write();
$group->Members()->add($member);
echo "ready\n";
