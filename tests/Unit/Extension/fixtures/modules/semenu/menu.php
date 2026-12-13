<?php

declare(strict_types=1);

// A module menu file that, like the system module's, uses constants from the module's language
// files: _MI_* from modinfo.php and _AM_* from admin.php.
$adminmenu[] = ['title' => _MI_SETESTMENU_HOME, 'link' => 'admin/index.php'];
$adminmenu[] = ['title' => _AM_SETESTMENU_ITEMS, 'link' => 'admin/items.php'];
