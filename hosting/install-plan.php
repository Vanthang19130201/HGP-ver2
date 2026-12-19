<?php
declare(strict_types=1);
if (PHP_SAPI!=='cli') exit;

// Fresh installations only. DDL commits implicitly, so never repair or drop collisions.
function hgpInstallSchema(): array {
    $schema=require dirname(__DIR__).'/backend/schema.php';
    $schema['new_admins'].=", display_name VARCHAR(100) NOT NULL DEFAULT '', session_version INT NOT NULL DEFAULT 1";
    $schema['new_contacts'].=', assigned_to INT NULL, appointment_at DATETIME NULL';
    $schema['new_content'].=", status ENUM('published','draft','hidden','trash') NOT NULL DEFAULT 'published',
        sort_order INT NOT NULL DEFAULT 0, cover_id INT NULL, seo_title VARCHAR(200) NOT NULL DEFAULT '',
        seo_description VARCHAR(320) NOT NULL DEFAULT ''";
    $schema['new_contact_files']='contact_id BIGINT UNSIGNED PRIMARY KEY,
        image MEDIUMBLOB NOT NULL, FOREIGN KEY(contact_id) REFERENCES new_contacts(id) ON DELETE CASCADE';
    $schema['new_media']="id INT AUTO_INCREMENT PRIMARY KEY, filename VARCHAR(80) UNIQUE NOT NULL,
        original_name VARCHAR(200) NOT NULL, mime VARCHAR(50) NOT NULL, bytes BIGINT NOT NULL,
        alt VARCHAR(200) NOT NULL DEFAULT '', hidden TINYINT NOT NULL DEFAULT 0, created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP";
    $schema['new_settings']='setting_key VARCHAR(80) PRIMARY KEY, setting_value TEXT NOT NULL';
    $expected=['new_admins','new_contacts','new_notes','new_content','new_activity','new_limits','new_contact_files','new_media','new_settings'];
    if(array_keys($schema)!==$expected) throw new LogicException('Unexpected schema');
    // The local schema uses double-quoted strings. Stay compatible with ANSI_QUOTES.
    return array_map(static fn($columns)=>str_replace('"',"'",$columns),$schema);
}

function hgpInstallSeeds(): array {
    $records=json_decode(file_get_contents(dirname(__DIR__).'/site/assets/data/design21.json'),true,512,JSON_THROW_ON_ERROR);
    $rows=[];
    $settings=['brand'=>'Hoàng Gia Phát','home_title'=>'','featured'=>'','seo_title'=>'','seo_description'=>''];
    foreach($records as $record){
        foreach(['code'=>80,'kind'=>30,'title'=>200,'body'=>16777215] as $key=>$max){
            if(!is_string($record[$key]??null)||mb_strlen($record[$key])>$max) throw new LogicException('Invalid content');
        }
        $id=strtolower($record['code']);
        if(!$id||isset($rows[$id])) throw new LogicException('Invalid code');
        $meta=array_diff_key($record,array_flip(['code','kind','title','body']));
        $rows[$id]=[$record['code'],$record['kind'],$record['title'],$record['body'],json_encode($meta,JSON_THROW_ON_ERROR|JSON_UNESCAPED_UNICODE)];
        if($record['kind']==='company'){
            $settings+=array_intersect_key($record['fields'],array_flip(['phone','email','address','facebook','zalo']));
        }
    }
    if(count($rows)<60||count($settings)!==10) throw new LogicException('Incomplete seed');
    return [$rows,$settings];
}

function hgpCheckInstallTarget(string $name,string $actual,array $existing): void {
    if($name!==$actual || in_array(strtolower($name),['','hgp_local','mysql','performance_schema','information_schema','sys'],true)){
        throw new DomainException('Unexpected database. Stopped.');
    }
    if(array_intersect(array_keys(hgpInstallSchema()),array_map('strtolower',$existing))){
        throw new DomainException('Target table or view already exists. No migration or overwrite allowed.');
    }
}

function hgpInstallNew(PDO $pdo,string $name,string $owner,string $password): void {
    if(!preg_match('/^[a-zA-Z0-9._-]{3,64}$/D',$owner)||trim($password)!==$password||!mb_check_encoding($password,'UTF-8')||
        mb_strlen($password)<12||strlen($password)>72||str_contains($password,"\0")){
        throw new DomainException('Check login and secret. Use at least 12 characters and at most 72 bytes.');
    }
    $hash=password_hash($password,PASSWORD_DEFAULT);
    [$rows,$settings]=hgpInstallSeeds();
    hgpCheckInstallTarget($name,$pdo->query('SELECT DATABASE()')->fetchColumn(),$pdo->query('SHOW TABLES')->fetchAll(PDO::FETCH_COLUMN));
    foreach(hgpInstallSchema() as $table=>$columns){
        $pdo->exec("CREATE TABLE $table ($columns) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci");
    }
    $pdo->beginTransaction();
    try {
        $insert=$pdo->prepare('INSERT INTO new_content(code,kind,title,body,metadata) VALUES (?,?,?,?,?)');
        foreach($rows as $row) $insert->execute($row);
        $insert=$pdo->prepare('INSERT INTO new_settings(setting_key,setting_value) VALUES (?,?)');
        foreach($settings as $key=>$value) $insert->execute([$key,$value]);
        $pdo->prepare("INSERT INTO new_admins(username,password_hash,role) VALUES (?,?,'owner')")->execute([$owner,$hash]);
        $pdo->commit();
    } catch(Throwable $e) {
        if($pdo->inTransaction()) $pdo->rollBack();
        throw $e;
    }
}
