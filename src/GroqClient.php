<?php
require_once __DIR__.'/../config/config.php';
final class GroqClient {
    public static function chat(string $system,array $messages,int $maxTokens=500): ?string {
        if(GROQ_API_KEY==='') return null;
        $payload=['model'=>GROQ_MODEL,'messages'=>array_merge([['role'=>'system','content'=>$system]],$messages),'temperature'=>0.35,'max_tokens'=>$maxTokens];
        $ch=curl_init(GROQ_BASE_URL); curl_setopt_array($ch,[CURLOPT_POST=>true,CURLOPT_RETURNTRANSFER=>true,CURLOPT_HTTPHEADER=>['Content-Type: application/json','Authorization: Bearer '.GROQ_API_KEY],CURLOPT_POSTFIELDS=>json_encode($payload,JSON_UNESCAPED_UNICODE),CURLOPT_TIMEOUT=>25]);
        $raw=curl_exec($ch); $code=curl_getinfo($ch,CURLINFO_HTTP_CODE); curl_close($ch); if($raw===false||$code<200||$code>=300)return null; $j=json_decode($raw,true); $content=$j['choices'][0]['message']['content']??null; return is_string($content)&&trim($content)!==''?trim($content):null;
    }
}
