<?php
require_once __DIR__.'/../config/config.php';
final class QuestionRepository {
    private static ?array $data=null;
    public static function data(): array { return self::$data ??= json_decode(file_get_contents(SIRIUS_DATA.'/banks.json'),true); }
    public static function questions(string $source): array { return array_values(array_filter(self::data()['questions'],fn($q)=>$q['source']===$source)); }
    public static function validationQuestions(): array { return self::data()['validation_questions']; }
    public static function adaptiveQuestions(): array { return self::data()['adaptive_questions']; }
    public static function specializations(): array { return self::data()['specializations']; }
    public static function specializationIndicators(): array { return self::data()['specialization_indicators']; }
    public static function relationships(): array { return self::data()['relationships']; }
    public static function validationMappings(): array { return json_decode(file_get_contents(SIRIUS_DATA.'/validation_question_mappings.json'),true)['mappings']??[]; }
}
