<?php
function load_env(string $file): void {
    if (!is_file($file)) return;
    foreach (file($file, FILE_IGNORE_NEW_LINES | FILE_SKIP_EMPTY_LINES) as $line) {
        $line=trim($line); if($line==='' || str_starts_with($line,'#') || !str_contains($line,'=')) continue;
        [$k,$v]=explode('=',$line,2); $k=trim($k); $v=trim($v);
        if((str_starts_with($v,'"')&&str_ends_with($v,'"'))||(str_starts_with($v,"'")&&str_ends_with($v,"'"))) $v=substr($v,1,-1);
        if(getenv($k)===false) putenv($k.'='.$v);
    }
}
load_env(dirname(__DIR__).'/.env');
function envv(string $k, ?string $d=null): ?string { $v=getenv($k); return ($v===false||$v==='')?$d:$v; }
define('SIRIUS_ROOT',dirname(__DIR__));
define('SIRIUS_DATA',SIRIUS_ROOT.'/data');
define('SIRIUS_STORAGE',SIRIUS_ROOT.'/storage');
define('DB_DSN',envv('DB_DSN','mysql:host=127.0.0.1;dbname=sirius;charset=utf8mb4'));
define('DB_USER',envv('DB_USER','root'));
define('DB_PASS',envv('DB_PASS',''));
define('GROQ_API_KEY',envv('GROQ_API_KEY',''));
define('GROQ_BASE_URL',rtrim(envv('GROQ_BASE_URL','https://api.groq.com/openai/v1/chat/completions'),'/'));
define('GROQ_MODEL',envv('GROQ_MODEL','openai/gpt-oss-20b'));
define('APP_URL',rtrim(envv('APP_URL','http://localhost/sirius'),'/'));
define('APP_NAME','Sirius');
