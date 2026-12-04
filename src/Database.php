<?php
require_once __DIR__.'/../config/config.php';
final class Database {
    private static ?PDO $pdo=null;
    public static function pdo(): PDO {
        if(self::$pdo) return self::$pdo;
        self::$pdo=new PDO(DB_DSN,DB_USER,DB_PASS,[PDO::ATTR_ERRMODE=>PDO::ERRMODE_EXCEPTION,PDO::ATTR_DEFAULT_FETCH_MODE=>PDO::FETCH_ASSOC]);
        return self::$pdo;
    }
    public static function init(): void {
        $sql=file_get_contents(SIRIUS_ROOT.'/sql/schema.sql');
        foreach(array_filter(array_map('trim',preg_split('/;\s*\n/',$sql))) as $stmt) if($stmt!=='') self::pdo()->exec($stmt);
    }
}
