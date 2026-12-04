<?php
require_once __DIR__.'/QuestionRepository.php';
require_once __DIR__.'/RecommendationEngine.php';
final class AssessmentEngine {
    public const BASE_TOTAL = 28;
    private const PLAN = [
      'discovery'=>['label'=>'استكشاف التخصصات','count'=>6],
      'validation'=>['label'=>'تأكيد الاتجاهات','count'=>null],
      'interests'=>['label'=>'الميول والاهتمامات','count'=>6],
      'cognitive'=>['label'=>'القدرات المعرفية','count'=>9],
      'career_values'=>['label'=>'القيم والطموحات المهنية','count'=>7],
    ];
    public static function stagePlan(): array { return self::PLAN; }
    public static function newState(): array { return ['stage'=>'discovery','answers'=>[],'evidence'=>[],'candidate_specializations'=>[],'validation_target'=>0,'created_at'=>date('c'),'updated_at'=>date('c'),'status'=>'in_progress']; }
    public static function answered(array $state): array { return array_column($state['answers']??[],'question_id'); }
    private static function sourceCount(array $state,string $source): int { $n=0; foreach($state['answers']??[] as $a){$q=self::findQuestion($a['question_id']);if($q && ($q['source']??'')===$source)$n++;}return $n; }
    public static function nextQuestion(array $state): ?array {
        $served=self::answered($state); $stage=$state['stage']??'discovery';
        if($stage==='discovery') return self::discoveryNext($served);
        if($stage==='validation') return self::validationNext($state);
        if($stage==='interests') return self::indicatorNext('interests',$served,'indicator_code');
        if($stage==='cognitive') return self::cognitiveNext($served);
        if($stage==='career_values') return self::indicatorNext('career_values',$served,'indicator_code');
        return null;
    }
    private static function pick(array $arr,int $n,string $seed): array {
        usort($arr,fn($a,$b)=>strcmp(hash('sha256',$seed.$a['id']),hash('sha256',$seed.$b['id'])));
        return array_slice($arr,0,$n);
    }
    private static function discoveryNext(array $served): ?array {
        $counts=['A'=>0,'B'=>0,'C'=>0];
        foreach(self::discoveryAnswers($served) as $q){$p=$q['pool']??'';if(isset($counts[$p]))$counts[$p]++;}
        $eligible=array_values(array_filter(['A','B','C'],fn($pool)=>$counts[$pool]<2));
        if(!$eligible)return null;
        $min=min(array_map(fn($pool)=>$counts[$pool],$eligible));
        $balanced=array_values(array_filter($eligible,fn($pool)=>$counts[$pool]===$min));
        usort($balanced,fn($a,$b)=>strcmp(hash('sha256',session_id().'discovery-order-'.$a),hash('sha256',session_id().'discovery-order-'.$b)));
        $pool=$balanced[0];
        $qs=array_values(array_filter(QuestionRepository::questions('discovery'),fn($q)=>($q['pool']??'')===$pool&&!in_array($q['id'],$served,true)));
        return self::pick($qs,1,session_id().'discovery-'.$pool.'-'.$counts[$pool])[0]??null;
    }
    private static function discoveryAnswers(array $served): array { return array_values(array_filter(QuestionRepository::questions('discovery'),fn($q)=>in_array($q['id'],$served,true)&&in_array($q['pool']??'', ['A','B','C'],true))); }
    private static function indicatorNext(string $source,array $served,string $field): ?array {
        $qs=QuestionRepository::questions($source);$used=array_flip($served);$done=[];
        foreach($qs as $q)if(isset($used[$q['id']]))$done[$q[$field]??'']=true;
        $codes=[];foreach($qs as $q)$codes[$q[$field]??'']=true;
        foreach(array_keys($codes) as $code){if($code!==''&&empty($done[$code])){$cand=array_values(array_filter($qs,fn($q)=>($q[$field]??'')===$code&&!isset($used[$q['id']])));return self::pick($cand,1,session_id().$code)[0]??null;}}
        return null;
    }
    private static function cognitiveNext(array $served): ?array {
        $qs=QuestionRepository::questions('cognitive');$counts=[];
        foreach($qs as $q)$counts[$q['indicator_code']]=($counts[$q['indicator_code']]??0)+(in_array($q['id'],$served,true)?1:0);
        $targets=['COG_LOGICAL'=>2,'COG_ANALYTICAL'=>2,'COG_PATTERN'=>2,'COG_ABSTRACT'=>2,'COG_SPATIAL'=>1];
        $core=array_keys(array_filter($targets,fn($target,$code)=>$code!=='COG_SPATIAL'&&($counts[$code]??0)<$target,ARRAY_FILTER_USE_BOTH));
        if($core){
            $min=min(array_map(fn($code)=>$counts[$code]??0,$core));
            $eligible=array_values(array_filter($core,fn($code)=>($counts[$code]??0)===$min));
            usort($eligible,fn($a,$b)=>strcmp(hash('sha256',session_id().'cognitive-order-'.$a.'-'.$min),hash('sha256',session_id().'cognitive-order-'.$b.'-'.$min)));
            $code=$eligible[0];
        } elseif(($counts['COG_SPATIAL']??0)<1) $code='COG_SPATIAL';
        else return null;
        $cand=array_values(array_filter($qs,fn($q)=>$q['indicator_code']===$code&&!in_array($q['id'],$served,true)));
        return self::pick($cand,1,session_id().'cognitive-'.$code.'-'.($counts[$code]??0))[0]??null;
    }
    public static function validationCandidates(array $state): array {
        $used=self::answered($state);$maps=QuestionRepository::validationMappings();$candidates=$state['candidate_specializations']??[];$ranked=[];
        foreach($maps as $m){$qid=$m['question_id']??'';if(in_array($qid,$used,true))continue;$score=0.0;
            foreach($m['distinguishable_pairs']??[] as $pair){$ids=$pair['specialization_ids']??[];if(count(array_intersect($ids,$candidates))===2)$score+=2;elseif(count(array_intersect($ids,$candidates))===1)$score+=0.25;}
            if($score>0)foreach(QuestionRepository::validationQuestions() as $q)if($q['id']===$qid){$q['selection_score']=$score;$ranked[]=$q;break;}
        }
        usort($ranked,fn($a,$b)=>($b['selection_score']??0)<=>($a['selection_score']??0));return $ranked;
    }
    private static function validationNext(array $state): ?array {
        $pending=$state['pending_question_id']??'';if($pending!==''){foreach(QuestionRepository::validationQuestions() as $q)if($q['id']===$pending)return $q;}
        return self::validationCandidates($state)[0]??null;
    }
    private static function determineValidationPlan(array $state): array {
        $byPool=RecommendationEngine::poolCandidates($state);$possible=[];$ambiguous=0;$lowSignal=0;
        $cfg=json_decode(file_get_contents(SIRIUS_DATA.'/scoring_config.json'),true)?:[];
        $lowThreshold=(float)($cfg['validation']['low_signal_threshold']??30);
        $clearMargin=(float)($cfg['validation']['clear_margin']??12);
        foreach($byPool as $pool=>$items){if(!$items)continue;$top=$items[0]['score']??0;$second=$items[1]['score']??0;$margin=$top-$second;if($top<$lowThreshold)$lowSignal++;if($margin<$clearMargin){$ambiguous++;foreach(array_slice($items,0,2) as $x)$possible[]=$x['id'];}else $possible[]=$items[0]['id'];}
        $possible=array_values(array_unique($possible));
        // If signals are diffuse across all three pools, retain the leading alternatives from each pool.
        if($lowSignal>=2){$possible=[];foreach($byPool as $items)foreach(array_slice($items,0,2) as $x)$possible[]=$x['id'];$possible=array_values(array_unique($possible));}
        $state['candidate_specializations']=$possible;
        $available=[];foreach(QuestionRepository::validationMappings() as $m){foreach($m['distinguishable_pairs']??[] as $pair){if(count(array_intersect($pair['specialization_ids']??[],$possible))===2){$available[$m['question_id']]=true;break;}}}
        $count=0;
        if($lowSignal>=2)$count=min(3,count($available));
        elseif($ambiguous>0)$count=min(2,max(1,count($available)));
        $state['validation_target']=$count;
        return $state;
    }
    public static function addAnswer(array $state,array $q,string $optionId): array {
        if(in_array($q['id'],self::answered($state),true))throw new RuntimeException('هذا السؤال تمت الإجابة عنه بالفعل.');
        $opt=null;foreach($q['options'] as $o)if($o['id']===$optionId){$opt=$o;break;}if(!$opt)throw new RuntimeException('الخيار غير صالح.');
        unset($state['pending_question_id']);
        $state['answers'][]=['question_id'=>$q['id'],'option_id'=>$optionId,'source'=>$q['source']??'','pool'=>$q['pool']??null,'indicator_code'=>$q['indicator_code']??null,'at'=>date('c')];$state['updated_at']=date('c');
        foreach($opt['indicator_map']??[] as $m){$id=$m['indicator_id'];$w=(float)$m['weight'];if(!isset($state['evidence'][$id]))$state['evidence'][$id]=['sum'=>0,'weight'=>0,'count'=>0,'question_ids'=>[],'score'=>0];$state['evidence'][$id]['sum']+=$w;$state['evidence'][$id]['weight']+=1;$state['evidence'][$id]['count']++;$state['evidence'][$id]['question_ids'][]=$q['id'];$state['evidence'][$id]['score']=round(100*$state['evidence'][$id]['sum']/max(1,$state['evidence'][$id]['weight']),1);}
        if(($q['source']??'')==='cognitive'){$correct=false;foreach($q['options'] as $o)if($o['id']===$optionId&&!empty($o['is_correct']))$correct=true;$id=$q['indicator_code'];if(!isset($state['evidence'][$id]))$state['evidence'][$id]=['sum'=>0,'weight'=>0,'count'=>0,'question_ids'=>[],'score'=>0];$state['evidence'][$id]['sum']+=$correct?1:0;$state['evidence'][$id]['weight']++;$state['evidence'][$id]['count']++;$state['evidence'][$id]['question_ids'][]=$q['id'];$state['evidence'][$id]['score']=round(100*$state['evidence'][$id]['sum']/$state['evidence'][$id]['weight'],1);}
        $state=self::advanceStage($state);return $state;
    }
    public static function replaceAnswer(array $state,array $q,string $optionId): array {
        $idx=null;foreach($state['answers']??[] as $i=>$a)if(($a['question_id']??'')===$q['id']){$idx=$i;break;}
        if($idx===null)return self::addAnswer($state,$q,$optionId);
        // Editing an earlier response invalidates all later adaptive evidence and choices.
        $kept=array_slice($state['answers'],0,$idx);$rebuilt=self::newState();
        foreach($kept as $a){$old=self::findQuestion($a['question_id']);if($old)$rebuilt=self::addAnswer($rebuilt,$old,$a['option_id']);}
        return self::addAnswer($rebuilt,$q,$optionId);
    }
    public static function findQuestion(string $id): ?array {foreach(QuestionRepository::validationQuestions() as $q)if($q['id']===$id)return $q;foreach(['discovery','interests','cognitive','career_values'] as $source)foreach(QuestionRepository::questions($source) as $q)if($q['id']===$id)return $q;return null;}
    private static function advanceStage(array $s): array {
        $d=self::sourceCount($s,'discovery');$v=self::sourceCount($s,'validation');$i=self::sourceCount($s,'interests');$c=self::sourceCount($s,'cognitive');$cv=self::sourceCount($s,'career_values');
        if($d<6){$s['stage']='discovery';return $s;}
        if(!isset($s['validation_planned'])){$s=self::determineValidationPlan($s);$s['validation_planned']=true;}
        if($v<(int)($s['validation_target']??0)){if(self::validationNext($s)){$s['stage']='validation';return $s;}$s['validation_target']=$v;}
        if($i<6){$s['stage']='interests';return $s;}
        if($c<9){$s['stage']='cognitive';return $s;}
        if($cv<7){$s['stage']='career_values';return $s;}
        $s['stage']='done';return $s;
    }
    public static function progress(array $state): array {
        $answered=count(self::answered($state));$total=self::BASE_TOTAL+(int)($state['validation_target']??0);$stage=$state['stage']??'discovery';
        return ['answered'=>$answered,'total'=>$total,'percent'=>round(min(100,$answered/max(1,$total)*100),1),'stage'=>$stage,'stage_label'=>self::PLAN[$stage]['label']??'اكتمل','validation_questions'=>(int)($state['validation_target']??0)];
    }
}
