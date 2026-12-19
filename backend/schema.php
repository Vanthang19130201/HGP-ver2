<?php
// New installation only. No changes to pre-existing tables.
return [
    'new_admins' => 'id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY, username VARCHAR(64) UNIQUE NOT NULL,
        password_hash VARCHAR(255) NOT NULL, role ENUM("owner","editor","sales") NOT NULL,
        enabled TINYINT NOT NULL DEFAULT 1',
    'new_contacts' => 'id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY, request_key CHAR(64) UNIQUE NOT NULL,
        name VARCHAR(100) NOT NULL, phone VARCHAR(20) NOT NULL, message TEXT NOT NULL, brief TEXT NOT NULL,
        category ENUM("consult","estimate") NOT NULL, context_code VARCHAR(80) NOT NULL,
        status VARCHAR(24) NOT NULL DEFAULT "new", created_at DATETIME DEFAULT CURRENT_TIMESTAMP,
        INDEX(status,created_at)',
    'new_notes' => 'id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY, contact_id BIGINT UNSIGNED NOT NULL,
        admin_id INT UNSIGNED NOT NULL, body TEXT NOT NULL, created_at DATETIME DEFAULT CURRENT_TIMESTAMP,
        FOREIGN KEY(contact_id) REFERENCES new_contacts(id), FOREIGN KEY(admin_id) REFERENCES new_admins(id)',
    'new_content' => 'code VARCHAR(80) PRIMARY KEY, kind VARCHAR(30) NOT NULL, title VARCHAR(200) NOT NULL,
        body MEDIUMTEXT NOT NULL, metadata MEDIUMTEXT NOT NULL, revision INT UNSIGNED NOT NULL DEFAULT 1,
        updated_at DATETIME DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP, INDEX(kind)',
    'new_activity' => 'id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY, admin_id INT UNSIGNED NOT NULL,
        action VARCHAR(64) NOT NULL, target VARCHAR(80) NOT NULL, created_at DATETIME DEFAULT CURRENT_TIMESTAMP,
        FOREIGN KEY(admin_id) REFERENCES new_admins(id)',
    'new_limits' => 'bucket CHAR(64) PRIMARY KEY, hits INT UNSIGNED NOT NULL, expires INT UNSIGNED NOT NULL, INDEX(expires)'
];
