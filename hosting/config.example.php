<?php
// Copy only to hgp-app/private/config.php outside the document root.
return [
    'db_host'=>'localhost','db_port'=>3306,'db_name'=>'','db_user'=>'','db_password'=>'',
    'app_key'=>'', // 64 hex characters generated once with bin2hex(random_bytes(32))
    'mail_from'=>'','mail_to'=>'',
    'web_enabled'=>false,
    'allow_indexing'=>false,
    'search_console'=>'',
    'legacy_paths'=>[], // verified old path => local path with trailing slash
    'metrics'=>false,
];
