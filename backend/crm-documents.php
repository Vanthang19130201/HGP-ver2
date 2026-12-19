<?php
declare(strict_types=1);

// Private documents stay in the same transaction as the contact update. Keep
// each base64 chunk below TEXT's 65,535 byte limit. No public media or disk URL.
function crmPrepareDocument(string $path):array {
    $size=filesize($path);
    ensureAdmin($size>0 && $size<=4194304,'Tệp phải có dữ liệu và không vượt quá 4 MB.');
    $mime=(new finfo(FILEINFO_MIME_TYPE))->file($path);
    if ($mime==='text/plain') {
        $data=file_get_contents($path);
        ensureAdmin(mb_check_encoding($data,'UTF-8') && !preg_match('/[\x00-\x08\x0B\x0C\x0E-\x1F]/',$data),'Chỉ nhận văn bản UTF-8.');
        return ['txt',$data];
    }
    $info=@getimagesize($path);
    ensureAdmin($info && $info['mime']===$mime && $info[0]*$info[1]<=12000000 && max($info[0],$info[1])<=8000,'Chọn ảnh tĩnh tối đa 12 triệu điểm ảnh hoặc văn bản TXT.');
    $image=match($mime){
        'image/jpeg'=>@imagecreatefromjpeg($path),'image/png'=>@imagecreatefrompng($path),
        'image/webp'=>@imagecreatefromwebp($path),default=>false
    };
    ensureAdmin((bool)$image,'Chỉ nhận JPG, PNG, WebP hoặc TXT.');
    if (!imageistruecolor($image)) imagepalettetotruecolor($image);
    imagesavealpha($image,true);
    ob_start();
    try {$ok=imagewebp($image,null,88);$data=ob_get_contents();} finally {ob_end_clean();}
    ensureAdmin($ok && $data!=='' && strlen($data)<=4194304,'Không thể xử lý ảnh. Hãy thử ảnh nhỏ hơn.');
    return ['webp',$data];
}
function crmUpload():?array {
    $file=$_FILES['document']??null;
    if (!$file || ($file['error']??null)===UPLOAD_ERR_NO_FILE) return null;
    ensureAdmin(($file['error']??null)===UPLOAD_ERR_OK && is_uploaded_file($file['tmp_name']),'Tải tệp không thành công.');
    return crmPrepareDocument($file['tmp_name']);
}
function crmStoreDocument(int $contact,int $actor,array $document):int {
    [$extension,$bytes]=$document;
    if (!db()->inTransaction()) throw new LogicException('Transaction required');
    $token=bin2hex(random_bytes(16));
    $prefix=CRM_PREFIX.'data:'.$token.':';
    foreach (str_split($bytes,45000) as $chunk) crmNote($contact,$actor,$prefix.base64_encode($chunk));
    crmNote($contact,$actor,CRM_PREFIX.'file:'.$token.':'.$extension.':'.strlen($bytes));
    return (int)db()->lastInsertId();
}
function crmFileMeta(string $body):?array {
    return preg_match('/^@crm1:file:([a-f0-9]{32}):(txt|webp):([0-9]{1,7})$/D',$body,$m)?$m:null;
}
function crmReadDocument(int $contact,int $note,string $scope):array {
    $body=query("SELECT n.body FROM new_notes n JOIN new_contacts c ON c.id=n.contact_id
        WHERE $scope AND c.id=? AND n.id=?",[$contact,$note])->fetchColumn();
    $meta=$body?crmFileMeta($body):null;
    if (!$meta) return [];
    $prefix=CRM_PREFIX.'data:'.$meta[1].':';
    $parts=query("SELECT n.body FROM new_notes n JOIN new_contacts c ON c.id=n.contact_id
        WHERE $scope AND c.id=? AND LEFT(n.body,44)=? ORDER BY n.id LIMIT 94",[$contact,$prefix]);
    $data='';
    foreach ($parts as $row) $data.=base64_decode(substr($row['body'],strlen($prefix)),true);
    if (strlen($data)!==(int)$meta[3]) return [];
    return [$meta[2],$data];
}
function crmDownload(int $contact,int $note,string $scope):never {
    $doc=crmReadDocument($contact,$note,$scope);
    if (!$doc) fail(404);
    [$ext,$data]=$doc;
    header('Cache-Control: private, no-store');
    header('X-Content-Type-Options: nosniff');
    header('Content-Type: application/octet-stream');
    header('Content-Disposition: attachment; filename="tai-lieu-'.$note.'.'.$ext.'"');
    header('Content-Length: '.strlen($data));
    exit($data);
}
