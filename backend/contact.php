<?php
declare(strict_types=1);
function checkInput(bool $ok):void {
    if (!$ok) fail(422,'Kiểm tra lại thông tin và lựa chọn trong yêu cầu.');
}
function requestBrief(array $titles):array {
    $v=json_decode(post('brief'),true,12);
    checkInput(is_array($v));
    $rows=[];
    if(post('surveyDate')!==''||post('surveyTime')!==''||post('surveyArea')!==''){
        $date=post('surveyDate');
        $time=post('surveyTime');
        $area=post('surveyArea');
        $day=DateTimeImmutable::createFromFormat('!Y-m-d',$date);
        checkInput($day && $day->format('Y-m-d')===$date && $date>date('Y-m-d') &&
            in_array($time,['Sáng','Chiều'],true) && mb_strlen($area)>=2 && mb_strlen($area)<=120 &&
            !preg_match('/[\x00-\x1f]/',$area));
        $rows[]='Khảo sát đề nghị (chưa xác nhận) · '.$day->format('d/m/Y').' · '.$time.' · '.$area;
    }
    $preferred=post('preferred');
    checkInput(mb_strlen($preferred)<=100 && !preg_match('/[\x00-\x1f]/',$preferred));
    if($preferred!=='') $rows[]='Mong muốn liên hệ · '.$preferred;
    if(post('context')!==''){
        $rows[]='Quan tâm · '.$titles[post('context')];
        $metadata=query('SELECT metadata FROM new_content WHERE code=?',[post('context')])->fetchColumn();
        foreach(json_decode($metadata,true)['terms']??[] as $term){
            if(str_starts_with($term,'wood') && isset($titles[$term]))$rows[]='Vật liệu mẫu · '.$titles[$term];
        }
    }
    $choices=['building'=>['house'=>'Nhà ở','town'=>'Nhà phố','flat'=>'Căn hộ','office'=>'Văn phòng','other'=>'Khác'],
        'scope'=>['each'=>'Từng hạng mục','all'=>'Trọn gói']];
    foreach ($choices as $key=>$allowed) {
        $value=$v[$key]??'';
        checkInput(is_string($value) && ($value==='' || isset($allowed[$value])));
        if ($value!=='') $rows[]=$allowed[$value];
    }
    $lookup=function($code,string $prefix) use ($titles):string {
        checkInput(is_string($code) && isset($titles[$code]) && preg_match('/^('.$prefix.')\d+$/D',$code)===1);
        return $titles[$code];
    };
    if (($v['service']??'')!=='') $rows[]=$lookup($v['service'],'s');
    foreach (['areas'=>'area','pieces'=>'piece','saved'=>'item'] as $key=>$prefix) {
        $list=$v[$key]??[];
        checkInput(is_array($list) && array_is_list($list) && count($list)<=60);
        foreach ($list as $code) $rows[]=$lookup($code,$prefix);
    }
    $estimate=$v['estimate']??null;
    if ($estimate!==null) {
        $levels=['basic'=>'Cơ bản','complete'=>'Đồng bộ','custom'=>'Theo yêu cầu riêng'];
        $units=['m2'=>'m²','m'=>'m dài','set'=>'bộ'];
        checkInput(is_array($estimate) && is_string($estimate['level']??null) && isset($levels[$estimate['level']]));
        $rows[]=$lookup($estimate['material']??null,'wood').' · '.$levels[$estimate['level']];
        $area=$estimate['area']??null;
        $items=$estimate['measures']??[];
        $valid=fn($q)=>(is_int($q)||is_float($q)) && $q>0 && $q<=100000;
        checkInput(is_array($items) && array_is_list($items) && count($items)<=60 && ($area!==null || count($items)>0));
        if ($area!==null) {
            checkInput($valid($area) && $area>=1);
            $rows[]='Diện tích '.$area.' m²';
        }
        foreach ($items as $item) {
            checkInput(is_array($item) && $valid($item['quantity']??null) && is_string($item['unit']??null) && isset($units[$item['unit']]));
            $label=($item['code']??null)==='general'?'Phạm vi dự kiến':$lookup($item['code']??null,'area|piece');
            $rows[]=$label.' · '.$item['quantity'].' '.$units[$item['unit']];
        }
    }
    if (post('note')!=='') $rows[]='Ghi chú khách hàng · '.post('note');
    $text=implode("\n",$rows);
    checkInput(strlen($text)<60000);
    return [$estimate===null?'consult':'estimate',$text];
}

header('Content-Type: application/json; charset=utf-8');
if ($method==='GET') exit(json_encode(['csrf'=>$_SESSION['csrf']]));
if ($method!=='POST') fail(405);
limitAttempts('contact',12);
checkInput(($_POST['website']??'')==='');
$name=post('name');
$phone=preg_replace('/[\s.()-]/','',post('phone'));
$phone=preg_replace('/^\+84/','0',$phone);
$message=post('message');
$context=post('context');
checkInput(post('consent')==='yes' && mb_check_encoding($_POST,'UTF-8')
    && preg_match('/^[a-f0-9]{32}$/D',post('key'))===1
    && mb_strlen($name)>=2 && mb_strlen($name)<=100 && !preg_match('/[\x00-\x1f]/',$name)
    && strlen(post('phone'))<=20 && preg_match('/^0[35789]\d{8}$/D',$phone)===1
    && mb_strlen($message)>=10 && mb_strlen($message)<=2000 && mb_strlen(post('note'))<=2000);
$titles=array_column(array_filter(query("SELECT code,title,status,metadata FROM new_content WHERE status='published'")->fetchAll(),'isReleased'),'title','code');
checkInput($context==='' || (isset($titles[$context]) && preg_match('/^((item|project|s|post)\d+|source-house)$/D',$context)===1));
[$category,$summary]=requestBrief($titles);
$key=hash('sha256',post('key'));
$values=[$name,$phone,$message,$summary,$category,$context];
$plan=null;
checkInput(!array_diff(array_keys($_FILES),['plan','plan2','plan3']));
if($_FILES){
    checkInput(isset($_FILES['plan']));
    require_once __DIR__.'/admin-model.php';
    require_once __DIR__.'/crm-documents.php';
    require_once __DIR__.'/plan-images.php';
    $images=[];
    foreach(['plan','plan2','plan3'] as $field){
        if(!isset($_FILES[$field]))continue;
        $file=$_FILES[$field];
        checkInput($file['error']===UPLOAD_ERR_OK && is_uploaded_file($file['tmp_name']));
        try{[$ext,$image]=crmPrepareDocument($file['tmp_name']);}
        catch(DomainException){fail(422,'Ảnh mặt bằng không hợp lệ.');}
        checkInput($ext==='webp');
        $images[]=$image;
    }
    $plan=packPlanImages($images);
    unset($images,$image);
}
// Suppress an immediate resubmission from another tab in the same session.
// Keep only a keyed digest here. The unique database key also covers later retries.
$digest=hash_hmac('sha256',json_encode($values,JSON_THROW_ON_ERROR).($plan??''),$_SESSION['csrf']);
$recent=array_filter($_SESSION['recentRequests']??[],fn($v)=>$v['at']>time()-90);
if(isset($recent[$digest])) $key=$recent[$digest]['key'];
db()->beginTransaction();
try {
    query('INSERT INTO new_contacts(request_key,name,phone,message,brief,category,context_code) VALUES (?,?,?,?,?,?,?)',[$key,...$values]);
    if($plan!==null)query('INSERT INTO new_contact_files(contact_id,image) VALUES(?,?)',[db()->lastInsertId(),$plan]);
    if(defined('HGP_HOSTED')){
        // Commit the notification counter in the same transaction as the request.
        query("INSERT INTO new_settings VALUES('ops:pending','1') ON DUPLICATE KEY UPDATE setting_value=CAST(setting_value AS UNSIGNED)+1");
    }
    db()->commit();
} catch (PDOException $e) {
    if(db()->inTransaction())db()->rollBack();
    if (($e->errorInfo[1]??0)!==1062) throw $e;
    $prior=query('SELECT name,phone,message,brief,category,context_code FROM new_contacts WHERE request_key=?',[$key])->fetch(PDO::FETCH_NUM);
    if ($prior!==$values) fail(409);
    $stored=query('SELECT f.image FROM new_contact_files f JOIN new_contacts c ON c.id=f.contact_id WHERE c.request_key=?',[$key])->fetchColumn();
    if(($stored===false?null:$stored)!==$plan)fail(409);
}
$recent[$digest]=['at'=>time(),'key'=>$key];
$_SESSION['recentRequests']=$recent;
echo '{"saved":true}';
