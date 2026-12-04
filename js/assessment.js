let current=null,selected=null,reviewing=false,originalSelected=null,sessionKey='';
const intros={
 discovery:{title:'لنبدأ رحلة اكتشاف التخصصات ✦',desc:'سنستكشف ثلاثة اتجاهات تقنية مختلفة. ستجيب عن سؤالين في كل مجموعة، لتظهر لنا المجالات التي تستحق أن نتعرف إليها أكثر.',tag:'استكشاف التخصصات',icon:'✧'},
 validation:{title:'لنتأكد من الاتجاهات التي ظهرت ✦',desc:'سنطرح عليك بعض المواقف الإضافية القصيرة عندما نحتاج إلى فهم الفروق بين المجالات التي جذبتك. اختر ما تفضله فعلًا؛ لا توجد إجابة نموذجية.',tag:'تأكيد الاتجاهات',icon:'✧'},
 interests:{title:'الآن نقترب مما تحب فعلًا',desc:'في هذه المرحلة سنستكشف ميولك واهتماماتك من زوايا مختلفة. لا توجد إجابات صحيحة أو خاطئة؛ الأهم أن تختار ما يعبر عنك.',tag:'الميول والاهتمامات',icon:'♡'},
 cognitive:{title:'حان وقت تحديات التفكير!',desc:'سننتقل إلى مجموعة قصيرة من التحديات الذهنية التي تقيس طرقًا مختلفة في التفكير. خذ وقتك واقرأ المعطيات بهدوء، ولا تحتاج إلى أي خبرة برمجية.',tag:'القدرات المعرفية',icon:'◇'},
 career_values:{title:'ما الذي يهمك في مستقبلك المهني؟',desc:'سنستكشف القيم والبيئة المهنية التي تفضلها، مثل طبيعة العمل وما يمنحك الدافع. اختر ما يناسبك بصدق.',tag:'القيم والطموحات المهنية',icon:'☆'}
};
async function loadQuestion(){const r=await fetch('api/state.php');const j=await r.json();if(!r.ok){location.href='student.php';return;}sessionKey=j.session_key||'sirius';document.getElementById('stageLabel').textContent=j.progress.stage_label;document.getElementById('progressText').textContent=`${j.progress.answered} / ${j.progress.total}`;document.getElementById('progressFill').style.width=j.progress.percent+'%';if(!j.question){if(j.progress.stage==='done'||j.status==='completed'){location.href='results.php';return;}document.getElementById('questionCard').innerHTML='<div class="empty">لا يوجد سؤال متاح حاليًا.</div>';return;}current=j.question;selected=null;reviewing=false;const intro=intros[j.progress.stage];const seen=localStorage.getItem(`sirius_intro_${sessionKey}_${j.progress.stage}`);if(intro&&!seen){showIntro(j.progress.stage,intro);return;}renderQuestion(current,null,false);}
function showIntro(stage,intro){document.querySelector('.assessment-actions').style.display='none';document.getElementById('nextBtn').disabled=true;document.getElementById('backBtn').disabled=true;document.getElementById('choiceHint').textContent='';document.getElementById('questionCard').innerHTML=`<div class="stage-intro"><div class="intro-icon">${intro.icon}</div><span class="intro-tag">${intro.tag}</span><h1>${intro.title}</h1><p>${intro.desc}</p><div class="intro-foot"><span>✦ خطوة جديدة في رحلتك</span><button id="beginStage" class="btn btn-primary">لنبدأ ←</button></div></div>`;document.getElementById('beginStage').onclick=()=>{localStorage.setItem(`sirius_intro_${sessionKey}_${stage}`,'1');renderQuestion(current,null,false);};}
function renderQuestion(q,selectedId=null,isReview=false){document.querySelector('.assessment-actions').style.display='flex';current=q;window.SiriusCurrentQuestionId=q.id;selected=selectedId;reviewing=isReview;originalSelected=isReview?selectedId:null;document.getElementById('nextBtn').disabled=!selected;document.getElementById('backBtn').disabled=false;updateNextButton();document.getElementById('choiceHint').textContent=isReview?'إجابتك السابقة محفوظة. يمكنك تركها كما هي أو تغييرها.':'اختر إجابة واحدة.';document.getElementById('answerError').textContent='';const display=q.display_text_ar||q.text_ar;document.getElementById('questionCard').innerHTML=`<div class="question-meta"><span>${esc(q.source_label||document.getElementById('stageLabel').textContent)}</span><span>${esc(q.style||'سؤال')}</span></div><div class="question-content">${formatQuestionContent(display)}</div><div class="options">${q.options.map(o=>`<button class="option ${o.id===selected?'selected':''}" data-id="${esc(o.id)}"><span class="option-code">${esc(o.code)}</span><span>${esc(o.text_ar)}</span></button>`).join('')}</div>`;document.querySelectorAll('.option').forEach(b=>b.onclick=()=>{selected=b.dataset.id;document.querySelectorAll('.option').forEach(x=>x.classList.remove('selected'));b.classList.add('selected');document.getElementById('nextBtn').disabled=false;updateNextButton();});}
document.getElementById('nextBtn').onclick=async()=>{if(!current||!selected)return;const btn=document.getElementById('nextBtn');btn.disabled=true;
 if(reviewing&&selected===originalSelected){
  const r=await fetch('api/forward.php',{method:'POST',headers:{'Content-Type':'application/json'},body:JSON.stringify({current_question_id:current.id})});const j=await r.json();
  if(!r.ok){document.getElementById('answerError').textContent=j.error||'تعذر الانتقال للسؤال التالي.';btn.disabled=false;return;}
  if(j.resume){loadQuestion();return;}renderQuestion(j.question,j.selected_option_id,true);return;
 }
 const r=await fetch('api/answer.php',{method:'POST',headers:{'Content-Type':'application/json'},body:JSON.stringify({question_id:current.id,option_id:selected})});const j=await r.json();if(!r.ok){document.getElementById('answerError').textContent=j.error||'تعذر حفظ الإجابة.';btn.disabled=false;return;}if(j.completed){location.href='results.php';return;}loadQuestion();};
document.getElementById('backBtn').onclick=async()=>{const r=await fetch('api/back.php',{method:'POST',headers:{'Content-Type':'application/json'},body:JSON.stringify({before_question_id:reviewing?current.id:''})});const j=await r.json();if(!r.ok){document.getElementById('answerError').textContent=j.error||'لا يوجد سؤال سابق.';return;}renderQuestion(j.question,j.selected_option_id,true);};
function updateNextButton(){const changed=reviewing&&selected!==originalSelected;document.getElementById('nextBtn').textContent=changed?'حفظ التعديل والمتابعة ←':'التالي ←';}
function esc(s){return String(s??'').replace(/[&<>"']/g,c=>({'&':'&amp;','<':'&lt;','>':'&gt;','"':'&quot;',"'":'&#039;'}[c]));}loadQuestion();

// Format question content without changing its wording or removing any source data.
// Consecutive pipe-delimited lines become an accessible, responsive HTML table.
function formatQuestionContent(value){
 const lines=String(value??'').replace(/\r/g,'').split('\n');
 const out=[];let i=0;
 const parseRow=line=>{
  if(!line.includes('|'))return null;
  const cells=line.split('|').map(x=>x.trim());
  return cells.length>=2&&cells.every(x=>x.length>0)?cells:null;
 };
 while(i<lines.length){
  const row=parseRow(lines[i]);
  if(row){
   const rows=[];let width=row.length;
   while(i<lines.length){const candidate=parseRow(lines[i]);if(!candidate||candidate.length!==width)break;rows.push(candidate);i++;}
   if(rows.length>=2){
    out.push(`<div class="question-table-wrap" role="region" aria-label="جدول بيانات السؤال" tabindex="0"><table class="question-table"><thead><tr>${rows[0].map(c=>`<th scope="col">${esc(c)}</th>`).join('')}</tr></thead><tbody>${rows.slice(1).map(r=>`<tr>${r.map(c=>`<td>${esc(c)}</td>`).join('')}</tr>`).join('')}</tbody></table></div>`);
   }else{out.push(`<p class="question-paragraph">${rows[0].map(esc).join(' | ')}</p>`);}
   continue;
  }
  const line=lines[i].trim();i++;
  if(!line){out.push('<div class="question-spacer" aria-hidden="true"></div>');continue;}
  if(/^[-•]\s*/.test(line)){out.push(`<div class="question-list-item"><span aria-hidden="true">•</span><span>${esc(line.replace(/^[-•]\s*/,''))}</span></div>`);continue;}
  out.push(`<p class="question-paragraph">${esc(line)}</p>`);
 }
 return `<div class="question-content-inner">${out.join('')}</div>`;
}
