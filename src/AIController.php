<?php
require_once __DIR__.'/GroqClient.php'; require_once __DIR__.'/AI/TopicGuard.php'; require_once __DIR__.'/RecommendationEngine.php';
final class AIController {
    public static function answer(string $message,array $state,?array $question=null,array $history=[]): string {
        if(!TopicGuard::allowed($message,['in_assessment'=>false])) return TopicGuard::refusal();
        $specs=QuestionRepository::specializations(); $specText=[]; foreach($specs as $s)$specText[]=$s['Name_AR'].' — '.$s['Description'];
        $progress=AssessmentEngine::progress($state);
        $qctx=$question?['id'=>$question['id']??null,'stage'=>$question['source']??$state['stage'],'text'=>$question['display_text_ar']??$question['text_ar'],'options'=>array_map(fn($o)=>['code'=>$o['code'],'text'=>$o['text_ar']],$question['options']??[])]:null;
        $ctx=['stage'=>$state['stage']??'','stage_label'=>$progress['stage_label'],'answered'=>$progress['answered'],'total'=>$progress['total'],'current_question'=>$qctx,'previous_answered_question_id'=>end($state['answers'])['question_id']??null,'specializations'=>$specText,'results'=>RecommendationEngine::summary($state)];
        $system='أنت Sirius Assistant، مساعد إرشادي مدمج داخل منصة Sirius. نطاقك حصري: شرح سؤال Sirius الحالي، شرح طريقة التقييم، توضيح التخصصات التقنية الموجودة في بيانات المنصة، وشرح نتائج الطالب بعد اكتمال التقييم. ارفض باختصار أي طلب لا يتعلق بهذه المهام.

تكيّف مع السياق الحالي في كل رسالة: اقرأ المرحلة ورقم التقدم ونص السؤال الحالي وخياراته. أجب عن السؤال الذي يراه الطالب الآن تحديدًا، ولا تكرر ترحيبًا عامًا. إذا انتقل الطالب إلى سؤال جديد فاعتمد السؤال الجديد فورًا ولا تتحدث عن السؤال السابق إلا إذا سألك. استخدم سجل المحادثة لفهم الضمائر والمتابعات مثل «لم أفهم» و«وماذا عن الخيار الثاني؟».

يمكنك شرح المطلوب والمفردات والمعطيات وتوضيح طريقة التفكير العامة، لكن لا تكشف الإجابة الصحيحة ولا ترجح خيارًا بعينه ولا تحل سؤال القدرات نيابة عن الطالب. لا تخترع نص سؤال أو خيار أو مؤشر أو تخصص أو نتيجة. لا تخترع درجات توافق أو نسب ثقة. أجب بالعربية وبأسلوب مختصر ودافئ، واذكر عند الحاجة أنك تشرح السؤال دون اختيار الإجابة.';
        $messages=[]; foreach(array_slice($history,-10) as $h) if(in_array($h['role']??'',['user','assistant'],true)) $messages[]=['role'=>$h['role'],'content'=>$h['content']];
        $messages[]=['role'=>'user','content'=>json_encode(['message'=>$message,'live_context'=>$ctx],JSON_UNESCAPED_UNICODE)];
        $r=GroqClient::chat($system,$messages); return $r?:self::fallback($message,$question,$state,$progress);
    }
    private static function fallback(string $m,?array $q,array $state,array $progress): string {
        if(!$q) return 'اكتمل هذا الجزء من التقييم. يمكنك متابعة التعليمات الظاهرة على الصفحة، وسأساعدك في فهم النتائج والتخصصات بعد اكتمال التقييم.';
        $text=$q['display_text_ar']??$q['text_ar'];
        if(preg_match('/(اشرح|وضح|لم أفهم|مش فاهم|ماذا يعني|ما المقصود)/u',$m)) return 'بالنسبة إلى السؤال الحالي ('.($q['id']??'').'):
'.mb_substr($text,0,500).'

المطلوب هو فهم المعطيات أو النمط ثم اختيار الخيار الذي تراه مناسبًا. أستطيع توضيح صياغة السؤال، لكن لن أحدد لك الإجابة الصحيحة.';
        if(preg_match('/(انتهيت|خلصت|انتهى|السؤال التالي|التالي)/u',$m)) return 'أنت الآن في مرحلة «'.$progress['stage_label'].'»، وقد أجبت عن '.$progress['answered'].' من '.$progress['total'].' سؤالًا. بعد حفظ إجابتك الحالية سينقلك Sirius تلقائيًا إلى السؤال أو المرحلة التالية.';
        if(preg_match('/(الخيار|اختيار|أجيب|اجابة|إجابة)/u',$m)) return 'اقرأ نص السؤال الحالي أولًا، ثم قارن كل خيار بالمعطيات الموجودة فيه. لا تحتاج إلى معرفة خارجية؛ اعتمد على ما يطلبه السؤال فقط. لن أختار الإجابة بدلًا منك.';
        return 'أنا معك في السؤال الحالي «'.($q['id']??'').'». يمكنني شرح صياغته أو توضيح معنى أحد أجزائه دون كشف الإجابة. ما الجزء الذي تريد توضيحه؟';
    }
}
