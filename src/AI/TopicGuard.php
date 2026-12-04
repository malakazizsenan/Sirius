<?php
final class TopicGuard {
    public static function allowed(string $message,array $context=[]): bool {
        $m=mb_strtolower(trim($message)); if($m==='') return false;
        $allowed=['sirius','التقييم','الاختبار','السؤال','الاستبيان','النتيجة','النتائج','التخصص','التخصصات','علوم الحاسوب','هندسة البرمجيات','الذكاء الاصطناعي','علم البيانات','الأمن السيبراني','تقنية المعلومات','نظم المعلومات','نظم المعلومات الإدارية','هندسة الحاسوب','الجرافيكس','الوسائط','ذكاء الأعمال','الأعمال الإلكترونية','الميول','القدرات','القيم','الطموحات','التقييمات','لم أفهم','اشرح','وضح','ماذا يعني','كيف يعمل sirius','كيف أجيب'];
        foreach($allowed as $x) if(mb_strpos($m,$x)!==false) return true;
        return !empty($context['in_assessment']) && mb_strlen($m)<=120;
    }
    public static function refusal(): string { return 'عذرًا، أنا مساعد Sirius. أستطيع مساعدتك فقط في فهم تقييم Sirius، أسئلته، التخصصات التقنية الموجودة فيه، ونتائجك. لا أستطيع تنفيذ مهام عامة أو خارج نطاق Sirius.'; }
}
