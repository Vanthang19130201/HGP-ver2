<?php
if(PHP_SAPI!=='cli')exit;
require 'backend/bootstrap.php';
$name=trim(stream_get_contents(STDIN));
if(!preg_match('/^QA HGP [0-9a-f]{18}$/D',$name))exit(1);
$scope="name=? AND phone='0900000000' AND message IN ('Kiểm tra tư vấn nội thất consult','Kiểm tra tư vấn nội thất estimate')";
if($argv[1]==='read'){
    echo json_encode(query("SELECT id,status,category,context_code,brief FROM new_contacts WHERE $scope",[$name])->fetchAll());
    exit;
}
if($argv[1]!=='clean')exit(1);
$pdo=new PDO('mysql:host=127.0.0.1;port=33317;dbname=hgp_local;charset=utf8mb4','root',trim(file_get_contents(PRIVATE_DIR.'.env.root')));
$pdo->beginTransaction();
$s=$pdo->prepare("SELECT id FROM new_contacts WHERE $scope FOR UPDATE");
$s->execute([$name]);
foreach($s->fetchAll(PDO::FETCH_COLUMN) as $id){
    $pdo->prepare('DELETE FROM new_notes WHERE contact_id=?')->execute([$id]);
    $pdo->prepare("DELETE FROM new_contacts WHERE id=? AND $scope")->execute([$id,$name]);
}
$pdo->commit();
echo query("SELECT COUNT(*) FROM new_contacts WHERE $scope",[$name])->fetchColumn();
