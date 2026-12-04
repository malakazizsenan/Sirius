<?php
require_once __DIR__.'/Database.php';
final class SessionRepository {
    public static function create(string $id,string $name,?string $email,array $context,array $state): void { $st=Database::pdo()->prepare('INSERT INTO assessment_sessions(id,student_name,student_email,context_json,state_json,created_at,updated_at) VALUES(?,?,?,?,?,NOW(),NOW())');$st->execute([$id,$name,$email,json_encode($context,JSON_UNESCAPED_UNICODE),json_encode($state,JSON_UNESCAPED_UNICODE)]); }
    public static function get(string $id): ?array { $st=Database::pdo()->prepare('SELECT * FROM assessment_sessions WHERE id=?');$st->execute([$id]);$r=$st->fetch();if(!$r)return null;$r['context_json']=json_decode($r['context_json'],true);$r['state_json']=json_decode($r['state_json'],true);return $r; }
    public static function saveState(string $id,array $state,string $status='in_progress'): void { $st=Database::pdo()->prepare('UPDATE assessment_sessions SET state_json=?,status=?,updated_at=NOW() WHERE id=?');$st->execute([json_encode($state,JSON_UNESCAPED_UNICODE),$status,$id]); }
    public static function addMessage(string $id,string $role,string $content): void { $st=Database::pdo()->prepare('INSERT INTO ai_messages(session_id,role,content,created_at) VALUES(?,?,?,NOW())');$st->execute([$id,$role,$content]); }
    public static function messages(string $id): array { $st=Database::pdo()->prepare('SELECT role,content,created_at FROM ai_messages WHERE session_id=? ORDER BY id ASC');$st->execute([$id]);return $st->fetchAll(); }
}
