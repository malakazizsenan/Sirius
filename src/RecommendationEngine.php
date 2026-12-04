<?php
require_once __DIR__.'/QuestionRepository.php';
final class RecommendationEngine {
    private static ?array $config=null;
    private static function config(): array {return self::$config??=json_decode(file_get_contents(SIRIUS_DATA.'/scoring_config.json'),true)?:[];}
    private const POOLS=['A'=>['SP01','SP02','SP03','SP04'],'B'=>['SP05','SP08','SP07','SP12'],'C'=>['SP06','SP09','SP10','SP11']];
    private static function specMap(): array {$m=[];foreach(QuestionRepository::specializationIndicators() as $r)$m[$r['specialization_id']][$r['indicator_code']]=true;return $m;}
    private static function optionFor(array $q,string $oid): ?array {foreach($q['options']??[] as $o)if($o['id']===$oid)return $o;return null;}
    private static function mapHit(array $option,array $specIndicators,string $field='indicator_map'): float {
        $hit=0.0;foreach($option[$field]??[] as $m)if(isset($specIndicators[$m['indicator_id']]))$hit+=(float)$m['weight'];return $hit;
    }
    private static function discoveryFit(string $sid,array $state,array $specIndicators): ?float {
        $pool=null;foreach(self::POOLS as $p=>$ids)if(in_array($sid,$ids,true)){$pool=$p;break;}
        $generalHit=0.0;$generalMax=0.0;$validationHit=0.0;$validationMax=0.0;
        foreach($state['answers']??[] as $a){$q=AssessmentEngine::findQuestion($a['question_id']);if(!$q)continue;$source=$q['source']??'';
            if($source==='discovery'&&($q['pool']??'')===$pool){$selected=self::optionFor($q,$a['option_id']);if(!$selected)continue;$max=0.0;foreach($q['options']??[] as $o)$max=max($max,self::mapHit($o,$specIndicators));if($max>0){$generalHit+=self::mapHit($selected,$specIndicators);$generalMax+=$max;}}
            elseif($source==='validation'){$selected=self::optionFor($q,$a['option_id']);if(!$selected)continue;$max=0.0;foreach($q['options']??[] as $o)$max=max($max,self::mapHit($o,$specIndicators));if($max>0){$validationHit+=self::mapHit($selected,$specIndicators);$validationMax+=$max;}}
        }
        if($generalMax<=0&&$validationMax<=0)return null;$general=$generalMax>0?100*$generalHit/$generalMax:0.0;$cfg=self::config();$sub=$cfg['discovery_subweights']??['general'=>.8,'validation'=>.2];
        if($validationMax>0&&$generalMax>0)$fit=($general*(float)$sub['general'])+((100*$validationHit/$validationMax)*(float)$sub['validation']);
        elseif($generalMax>0)$fit=$general;else $fit=100*$validationHit/$validationMax;
        return round(max(0,min(100,$fit)),1);
    }
    private static function interestFit(string $sid,array $state,array $specIndicators): ?float {
        $hit=0.0;$possible=0.0;
        foreach($state['answers']??[] as $a){$q=AssessmentEngine::findQuestion($a['question_id']);if(!$q||($q['source']??'')!=='interests')continue;$selected=self::optionFor($q,$a['option_id']);if(!$selected)continue;$max=0.0;foreach($q['options']??[] as $o)$max=max($max,self::mapHit($o,$specIndicators,'specialization_indicator_map'));if($max>0){$hit+=self::mapHit($selected,$specIndicators,'specialization_indicator_map');$possible+=$max;}}
        return $possible>0?round(max(0,min(100,100*$hit/$possible)),1):null;
    }
    private static function cognitiveFit(string $sid,array $state,array $specIndicators): ?float {
        $cfg=self::config();$cross=$cfg['cognitive_crosswalk']??[];$reliability=$cfg['cognitive_reliability_by_question_count']??['1'=>.30,'2'=>.55];$vals=[];
        foreach($cross as $code=>$indicators){$matched=false;foreach($indicators as $ind)if(isset($specIndicators[$ind])){$matched=true;break;}if($matched&&isset($state['evidence'][$code])){$raw=(float)$state['evidence'][$code]['score'];$count=(int)($state['evidence'][$code]['count']??1);$rel=(float)($reliability[(string)$count]??.30);$vals[]=50+(($raw-50)*$rel);}}
        return $vals?round(array_sum($vals)/count($vals),1):null;
    }
    private static function poolFit(string $pool,string $sid,array $state,array $specIndicators): float {
        $hit=0.0;$possible=0.0;
        foreach($state['answers']??[] as $a){$q=self::questionForAnswer($a);if(!$q||($q['source']??'')!=='discovery'||($q['pool']??'')!==$pool)continue;$selected=self::optionFor($q,$a['option_id']);if(!$selected)continue;$max=0.0;foreach($q['options']??[] as $o)$max=max($max,self::mapHit($o,$specIndicators));if($max>0){$hit+=self::mapHit($selected,$specIndicators);$possible+=$max;}}
        return $possible>0?round(100*$hit/$possible,1):0.0;
    }
    private static function questionForAnswer(array $a): ?array {return class_exists('AssessmentEngine')?AssessmentEngine::findQuestion($a['question_id']):null;}
    public static function poolCandidates(array $state): array {
        $map=self::specMap();$out=[];
        foreach(self::POOLS as $pool=>$ids){$items=[];foreach($ids as $sid){$score=self::poolFit($pool,$sid,$state,$map[$sid]??[]);$items[]=['id'=>$sid,'score'=>$score];}usort($items,fn($a,$b)=>$b['score']<=>$a['score']);$out[$pool]=$items;}
        return $out;
    }
    public static function candidates(array $state): array {$out=[];foreach(self::poolCandidates($state) as $pool=>$items){if($items)$out[]=['specialization_id'=>$items[0]['id'],'pool'=>$pool,'discovery_score'=>$items[0]['score']];}return $out;}
    public static function ranked(array $state): array {
        $weights=self::config()['weights']??['discovery'=>.60,'interests'=>.25,'cognitive'=>.15];$map=self::specMap();$specs=[];
        $names=[];foreach(QuestionRepository::data()['indicators']??[] as $x)$names[$x['indicator_code']]=$x['indicator_name_ar'];
        foreach(QuestionRepository::data()['interests_indicators']??[] as $x)$names[$x['indicator_code']]=$x['indicator_name_ar']??$x['indicator_code'];
        foreach(QuestionRepository::data()['cognitive_indicators']??[] as $x)$names[$x['indicator_code']]=$x['indicator_name_ar']??$x['indicator_code'];
        foreach(QuestionRepository::specializations() as $s){$sid=$s['ID'];$di=self::discoveryFit($sid,$state,$map[$sid]??[]);$ii=self::interestFit($sid,$state,$map[$sid]??[]);$ci=self::cognitiveFit($sid,$state,$map[$sid]??[]);
            $available=[];foreach(['discovery'=>$di,'interests'=>$ii,'cognitive'=>$ci] as $k=>$v)if($v!==null&&isset($weights[$k]))$available[$k]=$weights[$k];$den=array_sum($available)?:1;$score=0;foreach(['discovery'=>$di,'interests'=>$ii,'cognitive'=>$ci] as $k=>$v)if($v!==null)$score+=($v/100)*(($weights[$k]??0)/$den);$score=round($score*100,1);
            $support=[];foreach($map[$sid]??[] as $ind)if(isset($state['evidence'][$ind]))$support[]=$names[$ind]??$ind;
            $supportingEvidence=[];foreach($state['answers']??[] as $a){$q=AssessmentEngine::findQuestion($a['question_id']);if(!$q||!in_array($q['source']??'', ['discovery','validation'],true))continue;$o=self::optionFor($q,$a['option_id']);if(!$o)continue;$hit=false;foreach($o['indicator_map']??[] as $m)if(isset($map[$sid][$m['indicator_id']])){$hit=true;break;}if($hit)$supportingEvidence[]=['question'=>$q['text_ar']??'','answer'=>$o['text_ar']??''];}
            $specs[]=['id'=>$sid,'name_ar'=>$s['Name_AR'],'description_ar'=>$s['Description'],'main_focus_ar'=>$s['Main_focus']??'','what_student_study_ar'=>$s['What_student_Study']??'','typical_task_ar'=>$s['Typical_Task']??'','example_projects_ar'=>$s['Example_Projects']??'','prerequisites_ar'=>$s['Prerequisites']??'','compatibility_score'=>$score,'dimension_scores'=>['discovery'=>$di,'interests'=>$ii,'cognitive'=>$ci],'supporting_indicators'=>$support,'supporting_evidence'=>array_slice($supportingEvidence,0,5),'evidence_count'=>count($support),'confidence'=>self::confidence($state,$sid,$map[$sid]??[])];
        }
        usort($specs,fn($a,$b)=>$b['compatibility_score']<=>$a['compatibility_score']);return array_slice($specs,0,3);
    }
    private static function confidence(array $state,string $sid,array $specIndicators): string {$d=0;$i=0;$c=0;foreach($state['answers']??[] as $a){$q=AssessmentEngine::findQuestion($a['question_id']);if(!$q)continue;$o=self::optionFor($q,$a['option_id']);if(!$o)continue;if(in_array($q['source']??'', ['discovery','validation'],true)){foreach($o['indicator_map']??[] as $m)if(isset($specIndicators[$m['indicator_id']])){$d++;break;}}elseif(($q['source']??'')==='interests'){foreach($o['specialization_indicator_map']??[] as $m)if(isset($specIndicators[$m['indicator_id']])){$i++;break;}}}foreach(self::config()['cognitive_crosswalk']??[] as $code=>$inds){$match=false;foreach($inds as $ind)if(isset($specIndicators[$ind]))$match=true;if($match&&isset($state['evidence'][$code]))$c++;}if($d>=4&&($i>=2||$c>=1))return 'أدلة متعددة من أكثر من مرحلة';if($d>=3)return 'أدلة متوسطة';return 'أدلة أولية؛ تستحق مزيدًا من الاستكشاف';}
    public static function summary(array $state): array {
        $labels=[];foreach(QuestionRepository::data()['indicators']??[] as $x)$labels[$x['indicator_code']]=$x['indicator_name_ar'];
        foreach(QuestionRepository::data()['interests_indicators']??[] as $x)$labels[$x['indicator_code']]=$x['indicator_name_ar']??$x['indicator_code'];
        foreach(QuestionRepository::data()['cognitive_indicators']??[] as $x)$labels[$x['indicator_code']]=$x['indicator_name_ar']??$x['indicator_code'];
        $profile=['interests'=>[],'cognitive'=>[],'career_values'=>[],'discovery'=>[]];
        foreach($state['answers']??[] as $a){$q=AssessmentEngine::findQuestion($a['question_id']);if(!$q)continue;$o=self::optionFor($q,$a['option_id']);if(!$o)continue;$item=['question'=>$q['text_ar']??'','answer'=>$o['text_ar']??''];$src=$q['source']??'';if($src==='interests')$profile['interests'][]=$item;elseif($src==='cognitive')$profile['cognitive'][]=['indicator'=>$labels[$q['indicator_code']]??'','score'=>$state['evidence'][$q['indicator_code']]['score']??0];elseif($src==='career_values')$profile['career_values'][]=$item;elseif(in_array($src,['discovery','validation'],true))$profile['discovery'][]=['question'=>'الموقف التقني الذي اخترت فيه هذا النشاط','answer'=>$o['text_ar']??''];}
        $ranked=self::ranked($state);foreach($ranked as &$item){unset($item['dimension_scores']);$item['why_ar']=$item['supporting_indicators']?'ظهرت في اختياراتك مؤشرات تتقاطع مع طبيعة هذا التخصص، وتوضح الأدلة أدناه المواقف التي دعمت هذا الترشيح.':'توجد إشارات أولية تستحق الاستكشاف، لكن الأدلة المباشرة ما زالت محدودة.';}unset($item);return ['ranked'=>$ranked,'profile'=>$profile,'career_values_note'=>'تُعرض القيم المهنية لفهم بيئة العمل المفضلة، ولا تدخل في درجة التوافق الرقمية.'];
    }
}
