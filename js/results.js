async function loadResults(){
 const r=await fetch('api/results.php');const j=await r.json();if(!r.ok){location.href='student.php';return;}
 document.getElementById('resultName').textContent=`${j.name||'مرحبًا'}، هذه مساراتك الأقرب`;
 const summary=j.recommendations?.student_summary_ar||'تقدم لك هذه النتائج مسارات تستحق الاستكشاف والتجربة.';
 document.getElementById('studentSummary').textContent=summary;
 const ranked=j.recommendations?.ranked||[];
 document.getElementById('recommendations').innerHTML=ranked.map((x,i)=>`
 <article class="rec-card ${i===0?'featured':''}">
  <div class="rank">${['الأول','الثاني','الثالث'][i]}</div>
  <div class="rec-body">
   <div class="rec-title"><h3>${esc(x.name_ar)}</h3><span class="evidence-pill">درجة التوافق ${Math.round(x.compatibility_score)}٪</span></div>
   <p class="rec-intro">${esc(x.student_friendly_intro_ar||x.description_ar||'')}</p>
   <div class="score-track" role="img" aria-label="درجة التوافق ${Math.round(x.compatibility_score)} بالمئة"><i style="width:${Math.min(100,Math.max(0,x.compatibility_score))}%"></i></div>
   <h4>لماذا قد يكون قريبًا منك؟</h4><p>${esc(x.why_ar||'هذا المجال يستحق أن تتعرف إليه أكثر.')}</p>
   <h4>خطوة ممتعة لتجربته</h4><p>${esc(x.explore_ar||'ابدأ بنشاط تعريفي بسيط ولاحظ مدى استمتاعك به.')}</p>
   <details class="rec-more"><summary>تعرف على طبيعة التخصص</summary>
    <h4>ما الذي يهتم به؟</h4><p>${esc(x.main_focus_ar||x.description_ar||'')}</p>
    <h4>ماذا يمكن أن تعمل فيه؟</h4><p>${esc(x.typical_task_ar||'')}</p>
    <h4>أمثلة لمشروعاته</h4><p>${esc(x.example_projects_ar||'')}</p>
   </details>
   <p class="confidence-note">هذه نتيجة استكشافية مبنية على المعلومات المتاحة، وقد تتغير مع تجاربك وتعلمك.</p>
   <a class="text-link" href="specialization.php?id=${encodeURIComponent(x.id)}">استكشف التخصص أكثر ←</a>
  </div>
 </article>`).join('')||'<p>لم تتوفر معلومات كافية لترشيح مسارات في الوقت الحالي.</p>';
}
function esc(s){return String(s??'').replace(/[&<>"']/g,c=>({'&':'&amp;','<':'&lt;','>':'&gt;','"':'&quot;',"'":'&#039;'}[c]));}
loadResults();
