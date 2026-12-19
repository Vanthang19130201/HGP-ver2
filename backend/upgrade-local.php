<?php
declare(strict_types=1);
if (PHP_SAPI !== 'cli') exit;
require_once __DIR__.'/bootstrap.php';
// A separate, local-only DDL connection. The web user has no schema privileges.
$pdo = new PDO('mysql:host=127.0.0.1;port=33317;dbname=hgp_local;charset=utf8mb4',
    'root',trim(file_get_contents(PRIVATE_DIR.'.env.root')));
if ($pdo->query('SELECT DATABASE()')->fetchColumn()!=='hgp_local') throw new RuntimeException();
$ddl = [
    "CREATE TABLE IF NOT EXISTS new_contact_files (contact_id BIGINT UNSIGNED PRIMARY KEY,
      image MEDIUMBLOB NOT NULL, FOREIGN KEY(contact_id) REFERENCES new_contacts(id) ON DELETE CASCADE) ENGINE=InnoDB",
    "GRANT SELECT,INSERT ON hgp_local.new_contact_files TO 'hgp_app'@'localhost'",
    "ALTER TABLE new_admins ADD COLUMN IF NOT EXISTS display_name VARCHAR(100) NOT NULL DEFAULT '',
      ADD COLUMN IF NOT EXISTS session_version INT NOT NULL DEFAULT 1",
    "ALTER TABLE new_contacts ADD COLUMN IF NOT EXISTS assigned_to INT NULL,
      ADD COLUMN IF NOT EXISTS appointment_at DATETIME NULL",
    "ALTER TABLE new_content ADD COLUMN IF NOT EXISTS status ENUM('published','draft','hidden','trash') NOT NULL DEFAULT 'published',
      ADD COLUMN IF NOT EXISTS sort_order INT NOT NULL DEFAULT 0,
      ADD COLUMN IF NOT EXISTS cover_id INT NULL,
      ADD COLUMN IF NOT EXISTS seo_title VARCHAR(200) NOT NULL DEFAULT '',
      ADD COLUMN IF NOT EXISTS seo_description VARCHAR(320) NOT NULL DEFAULT ''",
    "CREATE TABLE IF NOT EXISTS new_media (id INT AUTO_INCREMENT PRIMARY KEY, filename VARCHAR(80) UNIQUE NOT NULL,
      original_name VARCHAR(200) NOT NULL, mime VARCHAR(50) NOT NULL, bytes BIGINT NOT NULL, alt VARCHAR(200) NOT NULL DEFAULT '',
      hidden TINYINT NOT NULL DEFAULT 0, created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4",
    "CREATE TABLE IF NOT EXISTS new_settings (setting_key VARCHAR(80) PRIMARY KEY, setting_value TEXT NOT NULL) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4",
    "GRANT SELECT, INSERT, UPDATE(display_name,role,enabled,password_hash,session_version) ON hgp_local.new_admins TO 'hgp_app'@'localhost'",
    "GRANT INSERT ON hgp_local.new_content TO 'hgp_app'@'localhost'",
    "GRANT SELECT, INSERT, UPDATE ON hgp_local.new_media TO 'hgp_app'@'localhost'",
    "GRANT SELECT, INSERT, UPDATE ON hgp_local.new_settings TO 'hgp_app'@'localhost'"
];
foreach($ddl as $sql) $pdo->exec($sql);
$company=json_decode($pdo->query("SELECT metadata FROM new_content WHERE kind='company'")->fetchColumn(),true)['fields'];
$defaults=['brand'=>'Hoàng Gia Phát','home_title'=>'','featured'=>'','seo_title'=>'','seo_description'=>'']
    +array_intersect_key($company,array_flip(['phone','email','address','facebook','zalo']));
$stmt=$pdo->prepare('INSERT INTO new_settings VALUES (?,?) ON DUPLICATE KEY UPDATE setting_key=setting_key');
foreach($defaults as $k=>$v) $stmt->execute([$k,$v]);
if(!is_dir(MEDIA_DIR)) mkdir(MEDIA_DIR,0700,true);
echo "Local admin schema ready.\n";
