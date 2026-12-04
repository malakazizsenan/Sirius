<?php
require_once __DIR__.'/GroqClient.php';
require_once __DIR__.'/QuestionRepository.php';
require_once __DIR__.'/AssessmentEngine.php';
require_once __DIR__.'/RecommendationEngine.php';
final class AdaptiveQuestionSelector {
    /**
     * Groq may select only one ID from the backend-approved shortlist.
     * Backend remains the authority and falls back to the deterministic top-ranked item.
     */
    public static function chooseValidation(array $state,array $eligible): ?array {
        if(!$eligible)return null;
        $fallback=$eligible[0];$ids=array_column($eligible,'id');
        if(!defined('GROQ_API_KEY')||GROQ_API_KEY==='')return $fallback;
        $specs=[];foreach(QuestionRepository::specializations() as $s){if(in_array($s['ID'],$state['candidate_specializations']??[],true))$specs[]=['id'=>$s['ID'],'name'=>$s['Name_AR']];}
        $evidence=[];foreach($state['answers']??[] as $a){$q=AssessmentEngine::findQuestion($a['question_id']);if(!$q||!in_array($q['source']??'', ['discovery','validation'],true))continue;foreach($q['options']??[] as $o)if($o['id']===$a['option_id']){$evidence[]=['question_id'=>$q['id'],'pool'=>$q['pool']??'تحقق','selected_option'=>$o['text_ar'],'indicator_evidence'=>$o['indicator_map']??[]];break;}}
        $payload=['candidate_specializations'=>$specs,'prior_discovery_evidence'=>$evidence,'answered_validation_ids'=>array_values(array_filter(AssessmentEngine::answered($state),fn($id)=>str_starts_with($id,'V'))),'eligible_questions'=>array_map(fn($q)=>['question_id'=>$q['id'],'text'=>$q['text_ar'],'backend_priority'=>$q['selection_score']??0,'selection_weight_pct'=>round(20/max(1,(int)($state['validation_target']??1)),2),'options'=>array_map(fn($o)=>$o['text_ar'],$q['options']??[])],$eligible)];
        $system='أنت وحدة اختيار تكيفي داخل منصة إرشاد تخصصات تقنية. مهمتك الوحيدة اختيار سؤال تحقق واحد من القائمة المسموح بها. لا تنشئ سؤالًا ولا تعدل نصًا ولا تخترع معرفًا أو تخصصًا. قارن التخصصات المرشحة وحدد السؤال الذي يميز بينها أكثر اعتمادًا على الخيارات ومؤشرات السؤال. أعد JSON صالحًا فقط بالشكل: {"question_id":"V01"}. إذا لم يوجد سؤال مفيد فاختر أول معرف في القائمة، ولا تضف أي شرح.';
        $raw=GroqClient::chat($system,[['role'=>'user','content'=>json_encode($payload,JSON_UNESCAPED_UNICODE)]]);
        if(!$raw)return $fallback;
        $clean=trim(preg_replace('/^```(?:json)?|```$/m','',$raw));$parsed=json_decode($clean,true);$id=is_array($parsed)?(string)($parsed['question_id']??''):'';
        if(!in_array($id,$ids,true))return $fallback;
        foreach($eligible as $q)if($q['id']===$id)return $q;
        return $fallback;
    }
}
