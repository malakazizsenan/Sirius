<?php require __DIR__.'/bootstrap.php';
if($_SERVER['REQUEST_METHOD']!=='POST'){http_response_code(405);echo json_encode(['error'=>'Method not allowed']);exit;}
$b=body();$name=trim((string)($b['student_name']??''));if($name===''){http_response_code(422);echo json_encode(['error'=>'الاسم مطلوب.']);exit;}
$id=bin2hex(random_bytes(16));$id=substr($id,0,8).'-'.substr($id,8,4).'-'.substr($id,12,4).'-'.substr($id,16,4).'-'.substr($id,20,12);$state=AssessmentEngine::newState();$context=$b['context']??[];SessionRepository::create($id,$name,($b['student_email']??null),$context,$state);$_SESSION['sirius_session_id']=$id;$_SESSION['student_name']=$name;echo json_encode(['ok'=>true,'session_id'=>$id]);
