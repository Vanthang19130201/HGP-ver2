<?php
if (PHP_SAPI !== 'cli') exit;
require __DIR__.'/bootstrap.php';
foreach (['pdo_mysql','fileinfo','mbstring','gd'] as $ext) {
    if (!extension_loaded($ext)) throw new RuntimeException("Missing $ext");
}
$expected=array_merge(array_keys(require __DIR__.'/schema.php'),['new_settings','new_media','new_contact_files']);
$tables=query('SHOW TABLES')->fetchAll(PDO::FETCH_COLUMN);
if (array_diff($expected,$tables) || query('SELECT DATABASE()')->fetchColumn()!=='hgp_local') throw new RuntimeException('Unexpected local schema');
// An owner may have changed the initial password through the admin interface.
if(!query("SELECT 1 FROM new_admins WHERE role='owner' AND enabled=1 LIMIT 1")->fetchColumn())
    throw new RuntimeException('No active local owner');
echo 'PHP ',PHP_VERSION,', ',query('SELECT VERSION()')->fetchColumn(),', ',count($expected),' tables, ',query('SELECT COUNT(*) FROM new_content')->fetchColumn()," content records, active owner present.\n";
