<?php
require_once __DIR__.'/GroqClient.php';
require_once __DIR__.'/QuestionRepository.php';
require_once __DIR__.'/AssessmentEngine.php';
final class SpecializationNarrator {
    private static function cut(string $v,int $max): string {
        if(function_exists('mb_substr')) return mb_substr($v,0,$max,'UTF-8');
        $chars=preg_split('//u',$v,-1,PREG_SPLIT_NO_EMPTY);
        return implode('',array_slice(is_array($chars)?$chars:[],0,$max));
    }
    private static function cleanText($v,int $max=900): string {
        if(!is_string($v)) return '';
        $v=trim(strip_tags($v));
        $v=preg_replace('/[\x00-\x08\x0B\x0C\x0E-\x1F]/u','',$v);
        return self::cut($v,$max);
    }
    private static function signals(array $state): array {
        $out=['اختيارات من الأنشطة التقنية'=>[],'تفضيلات بيئة العمل'=>[],'أداء تحديات التفكير'=>[]];
        $labels=[];
        foreach(QuestionRepository::data()['cognitive_indicators']??[] as $x)$labels[$x['indicator_code']]=$x['indicator_name_ar']??'';
        foreach($state['answers']??[] as $a){
            $q=AssessmentEngine::findQuestion((string)($a['question_id']??''));if(!$q)continue;
            foreach($q['options']??[] as $o){
                if(($o['id']??'')!==($a['option_id']??''))continue;
                $src=$q['source']??'';
                if(in_array($src,['discovery','validation','interests'],true))$out['اختيارات من الأنشطة التقنية'][]=$o['text_ar']??'';
                elseif($src==='career_values')$out['تفضيلات بيئة العمل'][]=$o['text_ar']??'';
                break;
            }
        }
        foreach($state['evidence']??[] as $code=>$e){
            if(str_starts_with((string)$code,'COG_'))$out['أداء تحديات التفكير'][]=['الجانب'=>$labels[$code]??'','النتيجة'=>round((float)($e['score']??0)).'٪','عدد التحديات'=>(int)($e['count']??0)];
        }
        foreach($out as $k=>$v)if(is_array($v)&&$k!=='أداء تحديات التفكير')$out[$k]=array_values(array_filter($v));
        return $out;
    }
    private static function fallback(array $summary,array $signals): array {
        $ranked=$summary['ranked']??[];
        $allActivities=array_slice($signals['اختيارات من الأنشطة التقنية']??[],0,5);
        $first=array_slice($allActivities,0,2);
        $overview=$first
            ? 'من خلال اختياراتك، يبدو أنك تنجذب إلى فهم طريقة عمل الخدمات والأجهزة، ثم تحسينها أو جعلها أكثر فائدة للناس. كما تظهر لديك رغبة في التعامل مع تحديات متنوعة بدل الاكتفاء باسم التخصص. هذه ملامح أولية تساعدك على اختيار ما يستحق التجربة والتعمق فيه.'
            : 'تكشف رحلتك عن مجموعة من الاتجاهات التي تستحق الاستكشاف. جرّب المجالات المقترحة عمليًا لتعرف أيها يمنحك أكبر قدر من الفضول والمتعة.';
        foreach($ranked as &$x){
            $evidence=$x['supporting_evidence']??[];
            $chosen=[];
            foreach($evidence as $e)if(!empty($e['answer']))$chosen[]=$e['answer'];
            $x['student_friendly_intro_ar']=$x['description_ar']??'';
            $examples=array_slice(array_unique($chosen),0,2);
            $examples=array_map(fn($v)=>self::cut($v,95),$examples);
            $x['why_ar']=$examples
                ? 'ظهر هذا المجال ضمن خياراتك لأنك انجذبت إلى أنشطة قريبة من طبيعة العمل فيه، مثل «'.implode('» و«',$examples).'». وقد يكون من الممتع لك أن تكتشف كيف تتحول هذه الاهتمامات إلى أعمال ومهام حقيقية.'
                : 'هذا المجال يستحق أن تتعرف إليه أكثر؛ فالمعلومات المتاحة تشير إلى نقاط تقاطع أولية، لكنها لا تكفي وحدها للحسم.';
            $x['explore_ar']='يمكنك البدء بتجربة نشاط تعريفي صغير في هذا المجال، ثم لاحظ هل تستمتع بخطواته ومشكلاته اليومية، لا باسمه فقط.';
            unset($x['supporting_evidence'],$x['supporting_indicators']);
        }unset($x);
        return ['student_summary_ar'=>$overview,'ranked'=>$ranked,'narrative_source'=>'fallback'];
    }
    public static function enrich(array $summary,array $state): array {
        $signals=self::signals($state);
        if(!defined('GROQ_API_KEY')||GROQ_API_KEY==='')return self::fallback($summary,$signals);
        $items=[];
        foreach($summary['ranked']??[] as $x){
            $items[]=['id'=>$x['id'],'name'=>$x['name_ar'],'description'=>$x['description_ar']??'','main_focus'=>$x['main_focus_ar']??'','typical_work'=>$x['typical_task_ar']??'','examples'=>$x['example_projects_ar']??''];
        }
        $payload=['student_signals'=>$signals,'top_specializations'=>$items];
        $system='أنت كاتب إرشادي تربوي في منصة Sirius. اكتب بالعربية فقط وبأسلوب ودود ومشجع ومحدد لطالب في المرحلة الثانوية أو بداية الجامعة. مهمتك تفسير المسارات الثلاثة الموجودة في البيانات، لا إعادة تقييمها ولا تغيير ترتيبها أو درجاتها.
لكل تخصص اكتب:
- intro_ar: وصفًا جذابًا ومبسطًا لما يجعل هذا التخصص ممتعًا وما الذي يهتم به.
- why_ar: تفسيرًا شخصيًا يربط اختيارات الطالب الفعلية وميوله وأسلوب عمله وتفضيلاته المهنية بطبيعة هذا التخصص. استخدم صياغة احتمالية لطيفة مثل «يبدو أنك...» ولا تسرد نصوص الأسئلة أو أسماء المؤشرات أو الدرجات.
- explore_ar: اقتراحًا عمليًا صغيرًا ومحددًا يمكن للطالب تجربته لاستكشاف المجال.
واكتب student_summary_ar فقرة قصيرة تلخص الملامح العامة دون تعداد مؤشرات أو كشف تفاصيل القياس.
لا تذكر أوزانًا أو معادلات أو نسب ثقة. لا تخترع خبرات أو صفات لم تظهر في بيانات الطالب. يمكنك شرح جوانب عامة ممتعة للتخصص اعتمادًا على وصفه ومهامه وأمثلته. لا تستخدم لغة تقنية معقدة، ولا تستخدم الإنجليزية.
أعد JSON صالحًا فقط بالشكل:
{"student_summary_ar":"...","specializations":[{"id":"SP01","intro_ar":"...","why_ar":"...","explore_ar":"..."}]}
يجب أن تكون IDs مطابقة تمامًا للتخصصات الثلاثة المرسلة. لا تضف تخصصًا رابعًا.';
        $raw=GroqClient::chat($system,[['role'=>'user','content'=>json_encode($payload,JSON_UNESCAPED_UNICODE)]],1800);
        if(!$raw)return self::fallback($summary,$signals);
        $raw=trim(preg_replace('/^```(?:json)?\s*|\s*```$/m','',$raw));
        $parsed=json_decode($raw,true);
        if(!is_array($parsed)||!is_array($parsed['specializations']??null))return self::fallback($summary,$signals);
        $byId=[];
        foreach($parsed['specializations'] as $n)if(is_array($n)&&isset($n['id']))$byId[(string)$n['id']]=$n;
        $validIds=array_column($items,'id');
        if(array_diff($validIds,array_keys($byId)))return self::fallback($summary,$signals);
        foreach($summary['ranked'] as &$x){
            $n=$byId[$x['id']];
            $intro=self::cleanText($n['intro_ar']??'');
            $why=self::cleanText($n['why_ar']??'');
            $explore=self::cleanText($n['explore_ar']??'');
            if($intro===''||$why===''||$explore==='')return self::fallback($summary,$signals);
            $x['student_friendly_intro_ar']=$intro;$x['why_ar']=$why;$x['explore_ar']=$explore;
            unset($x['supporting_evidence'],$x['supporting_indicators']);
        }unset($x);
        return ['student_summary_ar'=>self::cleanText($parsed['student_summary_ar']??'',1200)?:'هذه بداية جيدة لفهم المجالات التي قد تستمتع باستكشافها.','ranked'=>$summary['ranked'],'narrative_source'=>'groq'];
    }
}
