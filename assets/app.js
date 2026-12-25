(()=>{
// Toast: success closes after 2 s, error after 6 s.
const t=document.querySelector('.toast');
if(t){const hide=()=>t.remove();t.querySelector('.toast-close').onclick=hide;setTimeout(hide,t.classList.contains('toast-error')?6000:2000);}
// Styled confirm dialog for forms with data-confirm.
const dlg=document.getElementById('confirm-dialog');
document.querySelectorAll('form[data-confirm]').forEach(f=>f.addEventListener('submit',ev=>{
  if(f.dataset.ok)return;ev.preventDefault();dlg.querySelector('p').textContent=f.dataset.confirm;dlg.showModal();
  dlg.querySelectorAll('button').forEach(b=>b.onclick=()=>{dlg.close();if(b.value==='ok'){f.dataset.ok=1;f.requestSubmit?f.requestSubmit():f.submit();}});
}));
// Slow actions (sending email): disable the button and show progress so it is not clicked twice.
document.querySelectorAll('form[data-busy]').forEach(f=>f.addEventListener('submit',e=>{if(e.defaultPrevented)return;const b=f.querySelector('button:not([type=button])');if(b){setTimeout(()=>{b.disabled=true;b.textContent=f.dataset.busy;},0);}}));
// Instant feedback when changing pages: highlight the clicked tab and show a top progress bar.
const bar=document.createElement('div');bar.className='nav-progress';document.body.appendChild(bar);
const busy=()=>bar.classList.add('on');
document.addEventListener('click',e=>{const a=e.target.closest('a[href]');
  if(!a||a.target||e.ctrlKey||e.metaKey||e.shiftKey||e.button||a.origin!==location.origin||a.hash&&a.pathname===location.pathname||a.hasAttribute('download')||a.pathname.startsWith('/admin/export'))return;
  const nav=a.closest('.sidebar-nav,.tabbar,.subnav');if(nav){nav.querySelectorAll('a.active').forEach(x=>x.classList.remove('active'));a.classList.add('active');}
  busy();});
document.addEventListener('submit',e=>{if(!e.defaultPrevented&&!e.target.closest('[data-confirm]:not([data-ok])'))busy();});
window.addEventListener('pageshow',()=>bar.classList.remove('on'));
// Exam level wizard: Continue unlocks only after a level is picked; Escape cannot close it.
const wz=document.getElementById('level-wizard');
if(wz){const steps=wz.querySelectorAll('.wizard-step'),dots=wz.querySelectorAll('[data-dot]'),next=wz.querySelector('[data-next]'),h=wz.querySelector('#wizard-title'),first=h.textContent;
  const show=n=>{steps.forEach(st=>st.hidden=st.dataset.step!=n);dots.forEach(d=>d.classList.toggle('on',+d.dataset.dot<=n));h.textContent=n==2?'Great choice! One last thing.':first;};
  const sync=()=>{next.disabled=!wz.querySelector('input[name=level]:checked');};
  wz.addEventListener('change',sync);sync();show(1);
  next.addEventListener('click',()=>show(2));wz.querySelector('[data-back]').addEventListener('click',()=>show(1));
  document.addEventListener('keydown',e=>{if(e.key==='Escape')e.preventDefault();});}
// Sidebar fox: a new short message every 10 seconds.
const bub=document.querySelector('.sidebar-bubble[data-msgs]');
if(bub){const msgs=JSON.parse(bub.dataset.msgs),t=bub.querySelector('.bubble-text');let i=0;
  setInterval(()=>{if(document.hidden)return;t.classList.add('out');setTimeout(()=>{i=(i+1+Math.floor(Math.random()*(msgs.length-1)))%msgs.length;t.textContent=msgs[i];t.classList.remove('out');},350);},10000);}
// Images: if one fails to load (busy local server, flaky Wi-Fi), retry it once.
const retryImg=img=>{if(img.dataset.retried||!img.src)return;img.dataset.retried=1;const u=new URL(img.src);u.searchParams.set('r',Date.now());setTimeout(()=>{img.src=u.href;},800);};
document.querySelectorAll('img').forEach(img=>{if(img.complete&&img.naturalWidth===0&&img.getAttribute('loading')!=='lazy')retryImg(img);});
document.addEventListener('error',e=>{if(e.target.tagName==='IMG')retryImg(e.target);},true);
// Password strength meter.
document.querySelectorAll('input[data-strength]').forEach(i=>{const m=document.querySelector('.pw-meter');if(!m)return;const bar=m.querySelector('span'),lab=m.querySelector('small');
  i.addEventListener('input',()=>{const v=i.value;let sc=0;if(v.length>=8)sc++;if(v.length>=12)sc++;if(/[a-z]/i.test(v)&&/\d/.test(v))sc++;if(/[^a-z0-9]/i.test(v))sc++;
    const lv=[['',0,'Password strength'],['weak',25,'Weak'],['fair',50,'Fair'],['good',75,'Good'],['strong',100,'Strong']][v?Math.max(1,sc):0];
    m.className='pw-meter '+lv[0];bar.style.width=lv[1]+'%';lab.textContent=lv[2];});});
// Location form: the city list follows the chosen province.
const province=document.getElementById('loc-province');
if(province){const city=document.getElementById('loc-city');let places=null;
  const load=()=>places??=fetch(province.dataset.places).then(r=>{if(!r.ok)throw new Error(r.status);return r.json();});
  province.addEventListener('change',async()=>{city.replaceChildren(new Option('Loading…',''));
    try{const p=(await load())[province.value]||{};city.replaceChildren(new Option('Choose your city',''),...Object.keys(p).map(n=>new Option(n,n)));}
    catch(_){places=null;city.replaceChildren(new Option('Could not load the list. Choose the province again.',''));}});}
// Password show/hide.
document.querySelectorAll('.pw-toggle').forEach(b=>b.addEventListener('click',()=>{const i=b.previousElementSibling;i.type=i.type==='password'?'text':'password';b.setAttribute('aria-pressed',i.type==='text');}));
// Close the menu drawer after choosing a link.
document.querySelectorAll('.sidebar a,.more-sheet a').forEach(a=>a.addEventListener('click',()=>{['nav-toggle','more-toggle'].forEach(id=>{const n=document.getElementById(id);if(n)n.checked=false;});}));
// Exam page: answered count, question navigator, saved answers, countdown with auto-submit.
const exam=document.getElementById('exam-form');
if(exam){
  const key='revio-attempt-'+exam.dataset.attempt,count=document.getElementById('answered'),saved=JSON.parse(localStorage.getItem(key)||'{}');
  // Warnings used in this run. A reset gives the exam a new start time, so the count starts over with it.
  // shortcut: counted in this browser only; move the count to the attempts table if scores ever become official.
  const warnKey=key+'-warn',allowed=+exam.dataset.warnings||0;
  const warned=()=>{const [run,n]=(localStorage.getItem(warnKey)||'').split(':');return run===exam.dataset.started?+n:0;};
  const forget=()=>{localStorage.removeItem(key);localStorage.removeItem(warnKey);};
  const mark=i=>{const n=document.getElementById('nav-'+i.closest('fieldset').id);if(n)n.classList.add('done');};
  const update=()=>{count.textContent=exam.querySelectorAll('input[type=radio]:checked').length;};
  Object.entries(saved).forEach(([n,v])=>{const i=exam.querySelector(`input[name="${n}"][value="${v}"]`);if(i){i.checked=true;mark(i);}});
  exam.addEventListener('change',e=>{if(e.target.type==='radio'){saved[e.target.name]=e.target.value;localStorage.setItem(key,JSON.stringify(saved));mark(e.target);update();}});
  exam.addEventListener('submit',e=>{if(e.defaultPrevented)return;exam.dataset.done=1;forget();const ov=document.getElementById('busy-overlay');if(ov)ov.hidden=false;});
  window.addEventListener('beforeunload',e=>{if(!exam.dataset.done&&Object.keys(saved).length){e.preventDefault();e.returnValue='';}});
  update();
  // Clock: ring empties, seconds hand ticks, amber under 20%, red and pulsing in the last minute.
  // It counts to a fixed end time: browsers slow down timers in hidden tabs, so counting seconds would run late.
  let left=parseInt(exam.dataset.remaining||'-1',10),timer=0;const end=Date.now()+left*1000;
  const clocks=[...document.querySelectorAll('[data-clock]')];
  // Sound: start audio on page load (browsers allow it after the click that opened the exam),
  // and retry on any tap, click, or key, so the alarm works even if the user never tapped the page.
  let actx=null;
  const unlock=()=>{try{actx=actx||new (window.AudioContext||window.webkitAudioContext)();if(actx.state!=='running')actx.resume().catch(()=>{});}catch(_){}};
  unlock();
  ['pointerdown','touchstart','keydown','click'].forEach(t=>document.addEventListener(t,unlock,{passive:true,capture:true}));
  // Alarm: a loud wolf-pack howl (three wails that rise, hold with a wobble, then fall), pushed loud through a compressor.
  const alarm=()=>{navigator.vibrate&&navigator.vibrate([700,200,700,200,1000]);unlock();if(!actx)return;const t0=actx.currentTime+0.05;
    const comp=actx.createDynamicsCompressor(),vol=actx.createGain();comp.threshold.value=-24;comp.ratio.value=12;vol.gain.value=0.85;comp.connect(vol).connect(actx.destination);
    const howl=(at,top,len)=>{const tri=actx.createOscillator(),saw=actx.createOscillator(),grit=actx.createGain(),lfo=actx.createOscillator(),wob=actx.createGain(),lp=actx.createBiquadFilter(),env=actx.createGain();
      tri.type='triangle';saw.type='sawtooth';saw.detune.value=8;grit.gain.value=0.35;
      [tri,saw].forEach(o=>{const f=o.frequency;f.setValueAtTime(top*0.5,at);f.exponentialRampToValueAtTime(top,at+len*0.3);f.setValueAtTime(top,at+len*0.65);f.exponentialRampToValueAtTime(top*0.62,at+len);wob.connect(f);});
      lfo.frequency.value=5.5;wob.gain.value=top*0.03;lfo.connect(wob);
      lp.type='lowpass';lp.frequency.value=1700;lp.Q.value=5;   // round "ooo" vowel instead of a buzz
      env.gain.setValueAtTime(0.0001,at);env.gain.exponentialRampToValueAtTime(1,at+len*0.25);env.gain.setValueAtTime(1,at+len*0.7);env.gain.exponentialRampToValueAtTime(0.0001,at+len);
      tri.connect(lp);saw.connect(grit).connect(lp);lp.connect(env).connect(comp);
      [tri,saw,lfo].forEach(o=>{o.start(at);o.stop(at+len+0.05);});};
    howl(t0,640,2.6);howl(t0+0.9,780,2.4);howl(t0+2.9,600,2.8);};
  const finish=()=>{exam.dataset.done=1;exam.dataset.ok=1;forget();exam.querySelectorAll('input:disabled').forEach(i=>i.disabled=false);
    const ov=document.getElementById('busy-overlay');if(ov)ov.hidden=false;exam.submit();};
  const timeUp=()=>{exam.classList.add('locked');exam.querySelectorAll('input[type=radio]').forEach(i=>i.disabled=true);alarm();
    const box=document.getElementById('timeup');box.hidden=false;let n=15;const c=document.getElementById('timeup-count');
    document.getElementById('timeup-go').onclick=finish;const cd=()=>{c.textContent='('+n+')';if(n--<=0){finish();return;}setTimeout(cd,1000);};cd();};
  // Anti-cheat: switching tabs, going back, or leaving uses a warning. After the last one the exam resets
  // (new questions, fresh clock) and the alarm sounds.
  let violated=false,resetReq=null;
  const violate=()=>{if(exam.dataset.done||violated||exam.classList.contains('locked'))return;violated=true;document.getElementById('warn-box').hidden=true;
    forget();Object.keys(saved).forEach(k=>delete saved[k]);
    exam.classList.add('locked');exam.querySelectorAll('input[type=radio]').forEach(i=>{i.checked=false;i.disabled=true;});
    const fd=new FormData();fd.append('_csrf',exam.querySelector('[name=_csrf]').value);fd.append('action','reset');
    resetReq=fetch(location.href,{method:'POST',body:fd,keepalive:true,credentials:'same-origin'}).catch(()=>{});
    document.getElementById('reset-box').hidden=false;
    document.getElementById('reset-go').onclick=async()=>{const b=document.getElementById('reset-go');b.disabled=true;await resetReq;exam.dataset.done=1;location.reload();};};
  const chip=()=>{const n=warned();if(n)document.getElementById('stay-text').textContent='Warning '+n+' of '+allowed;};
  const leave=()=>{if(exam.dataset.done||violated||exam.classList.contains('locked'))return;
    const n=warned()+1;if(n>allowed){violate();return;}
    localStorage.setItem(warnKey,exam.dataset.started+':'+n);chip();
    document.getElementById('warn-count').textContent='Warning '+n+' of '+allowed;
    document.getElementById('warn-next').textContent=n<allowed?'Leave '+(allowed-n+1)+' more times and the exam resets.':'If you leave again, the exam resets.';
    document.getElementById('warn-box').hidden=false;};
  document.getElementById('warn-go').onclick=()=>{document.getElementById('warn-box').hidden=true;};
  chip();
  document.addEventListener('visibilitychange',()=>{if(document.hidden)leave();else if(violated)alarm();else if(timer){clearTimeout(timer);tick();}});
  history.pushState({revioExam:1},'',location.href);
  window.addEventListener('popstate',()=>{history.pushState({revioExam:1},'',location.href);if(!violated){leave();if(violated)alarm();}});
  const tick=()=>{if(violated||exam.classList.contains('locked'))return;left=Math.max(0,Math.round((end-Date.now())/1000));const h=Math.floor(left/3600),m=Math.floor(left%3600/60),s=left%60;
    const txt=(h?h+':'+String(m).padStart(2,'0'):String(m).padStart(2,'0'))+':'+String(s).padStart(2,'0');
    clocks.forEach(k=>{const total=+k.dataset.total||1,p=Math.max(0,left/total);k.style.setProperty('--p',p);k.style.setProperty('--sec',(60-s)%60);k.style.setProperty('--sdeg',left*6);k.style.setProperty('--mdeg',left*0.1);k.style.setProperty('--hdeg',left/120);
      k.querySelector('[data-clock-text]').textContent=txt;k.classList.toggle('warn',p<0.2&&left>60);k.classList.toggle('danger',left<=60);});
    if(left<=0){document.getElementById('warn-box').hidden=true;timeUp();return;}timer=setTimeout(tick,1000);};
  if(left>=0&&clocks.length)tick();
}
// Reviewer reader: tapping a choice checks it and opens the explanation; the switch shows every answer.
document.addEventListener('click',e=>{const b=e.target.closest('.rq-choice');if(!b)return;const w=b.closest('.rq').querySelector('.why');if(w.open)return;
  b.closest('.rq').querySelectorAll('[data-picked]').forEach(x=>delete x.dataset.picked);b.dataset.picked='';w.open=true;});
const reader=document.querySelector('.reader');
if(reader){const count=(el,q)=>el.querySelectorAll(q).length,total=count(reader,'.rq');
  const score=()=>{const done=count(reader,'[data-picked]'),right=count(reader,'[data-picked][data-correct]');
    document.getElementById('reader-score').textContent=done?done+'/'+total+' · '+right+' correct':'Tap a choice to check your answer';
    reader.querySelector('.reader-bar .bar span').style.width=100*done/total+'%';
    reader.querySelectorAll('.reader-group').forEach(g=>{g.querySelector('.reader-done').textContent=count(g,'[data-picked]')+' of '+count(g,'.rq')+' done';});};
  reader.addEventListener('click',e=>{if(e.target.closest('.rq-choice'))setTimeout(score);});}
const reveal=document.getElementById('reveal-all');
if(reveal)reveal.addEventListener('change',()=>document.querySelectorAll('.rq .why').forEach(d=>d.open=reveal.checked));
// Abstract Reasoning page: the cards and the Start button show how many items the picked size and difficulty give.
const setup=document.querySelector('.logic-setup');
if(setup){const f=setup.closest('form'),show=()=>f.querySelectorAll('[data-have]').forEach(b=>{b.textContent=Math.min(f.elements.count.value,JSON.parse(b.dataset.have)[f.elements.difficulty.value||'all']||0)+' items';});
  f.addEventListener('change',show);window.addEventListener('pageshow',show);show();}
// Print button.
document.querySelectorAll('[data-print]').forEach(b=>b.addEventListener('click',()=>window.print()));
// Revi chatbot. History stays in sessionStorage per account, so it survives page changes until the tab closes.
const chat=document.getElementById('chat');
if(chat){
  const panel=chat.querySelector('.chat-panel'),launch=chat.querySelector('.chat-launch'),log=chat.querySelector('.chat-log'),welcome=document.getElementById('chat-welcome'),
    form=chat.querySelector('.chat-form'),input=form.querySelector('textarea'),send=form.querySelector('.chat-send'),store='revio-chat-'+chat.dataset.key;
  let hist=[],busy=false;try{hist=JSON.parse(sessionStorage.getItem(store)||'[]');}catch(_){}
  const save=()=>{try{sessionStorage.setItem(store,JSON.stringify(hist.slice(-30)));}catch(_){}};
  const esc=s=>String(s).replace(/[&<>"']/g,c=>({'&':'&amp;','<':'&lt;','>':'&gt;','"':'&quot;',"'":'&#39;'}[c]));
  // Score colours follow REVIO's mastery bands: Weak below 60%, Developing below 80%, Strong from 80%.
  const tone=p=>p==null?'gray':p<60?'red':p<80?'amber':'green';
  const bandTone={'Not Ready':'red','Weak':'red','Almost Ready':'amber','Developing':'amber','Strong':'green'};
  // Bot Markdown: ==highlight==, **bold**, *italic*, coloured percentages and mastery words, links to REVIO paths only (no // or /\ hosts).
  const inline=t=>esc(t).replace(/==([^=]+)==/g,'<mark>$1</mark>').replace(/\*\*(.+?)\*\*/g,'<strong>$1</strong>').replace(/(^|[^*])\*([^*\s][^*]*)\*/g,'$1<em>$2</em>')
    .replace(/(\d{1,3}(?:\.\d+)?)%/g,(m,n)=>'<span class="chat-pct t-'+tone(+n)+'">'+m+'</span>')
    .replace(/\b(Not Ready|Almost Ready|Weak|Developing|Strong)\b/g,m=>'<span class="chat-band t-'+bandTone[m]+'">'+m+'</span>')
    .replace(/\[([^\]]+)\]\((\/(?![\/\x5c])[^)\s\x5c]*)\)/g,'<a href="$2">$1</a>');
  const tipIcon='<svg width="12" height="12" viewBox="0 0 24 24" fill="currentColor" aria-hidden="true"><path d="M12 3c.6 4.2 2.8 6.4 7 7-4.2.6-6.4 2.8-7 7-.6-4.2-2.8-6.4-7-7 4.2-.6 6.4-2.8 7-7z"/></svg>';
  const md=s=>{let h='',list='';
    for(const line of String(s).split('\n')){const m=line.match(/^\s*(?:([-*•])|\d+[.)])\s+(.*)/),type=m?(m[1]?'ul':'ol'):'',t=line.trim();
      if(list&&type!==list){h+='</'+list+'>';list='';}
      if(type){if(!list){h+='<'+type+'>';list=type;}h+='<li>'+inline(m[2])+'</li>';}
      else if(t==='[[progress]]')h+='<div class="chat-chart-slot"></div>';
      else if(/^#{1,4}\s/.test(t))h+='<h4>'+inline(t.replace(/^#+\s*/,''))+'</h4>';
      else if(/^(tip|tandaan|note|paalala)\s*:/i.test(t))h+='<div class="chat-callout"><span>'+tipIcon+'Tip</span><p>'+inline(t.replace(/^[^:]+:\s*/,''))+'</p></div>';
      else if(t)h+='<p>'+inline(t)+'</p>';}
    return h+(list?'</'+list+'>':'');};
  // Recent scores as columns (single series, so no legend): goal line, value on the newest column, every column has a hover title.
  const trend=(rec,goal)=>{const W=320,H=112,top=16,base=H-18,step=W/rec.length,bw=Math.min(24,step-8),y=p=>base-(base-top)*Math.min(Math.max(p,0),100)/100;
    let s='<svg class="cc-trend" viewBox="0 0 '+W+' '+H+'" role="img" aria-label="Recent test scores"><line class="cc-base" x1="0" x2="'+W+'" y1="'+base+'" y2="'+base+'"/>'
      +'<line class="cc-goal" x1="0" x2="'+W+'" y1="'+y(goal)+'" y2="'+y(goal)+'"/><text class="cc-goal-t" x="0" y="'+(y(goal)-4)+'">Goal '+goal+'%</text>';
    rec.forEach((a,i)=>{const x=i*step+(step-bw)/2,h=Math.max(base-y(a.pct),6),last=i===rec.length-1;
      s+='<g class="cc-col'+(last?' last':'')+'"><title>'+esc(a.date+' · '+a.kind+': '+a.pct+'%')+'</title><rect class="cc-hit" x="'+i*step+'" y="0" width="'+step+'" height="'+H+'"/>'
        +'<path d="M'+x+' '+base+'V'+(base-h+4)+'q0-4 4-4h'+(bw-8)+'q4 0 4 4V'+base+'z"/>'
        +(last||i===0?'<text x="'+(x+bw/2)+'" y="'+(H-4)+'" text-anchor="middle">'+esc(a.date)+'</text>':'')
        +(last?'<text class="cc-v" x="'+(x+bw/2)+'" y="'+(base-h-5)+'" text-anchor="middle">'+a.pct+'%</text>':'')+'</g>';});
    return s+'</svg>';};
  const chartHtml=c=>{const r=c.readiness||{index:0,label:''},goal=c.goal||80;
    const bars=(c.subjects||[]).map(s=>'<li><span class="cc-name">'+esc(s.name)+'</span><span class="cc-track"><i class="t-'+tone(s.pct)+'" style="--w:'+Math.max(s.pct||0,1.5)+'%"></i></span>'
      +'<span class="cc-val">'+(s.pct==null?'—':Math.round(s.pct)+'%')+'<small>'+esc(s.band)+'</small></span></li>').join('');
    return '<figure class="chat-chart"><div class="cc-top"><div class="cc-ring t-'+(bandTone[r.label]||'green')+'" style="--p:'+(+r.index||0)+'"><b>'+(+r.index||0)+'<small>%</small></b></div>'
      +'<div><small>Exam readiness</small><strong>'+esc(r.label)+'</strong><span>Ready means '+goal+'%+ on your mock exams and 70%+ in every subject.</span></div></div>'
      +'<p class="cc-title">Mastery by subject</p><ul class="cc-bars">'+bars+'</ul>'
      +((c.recent||[]).length?'<p class="cc-title">Recent test scores</p>'+trend(c.recent,goal):'')
      +'<a class="cc-link" href="/analytics">See full progress →</a></figure>';};
  const add=(who,text,extra={})=>{const el=document.createElement('div');el.className='chat-msg chat-'+who;
    if(who==='user')el.innerHTML='<div class="chat-bubble">'+esc(text).replace(/\n/g,'<br>')+'</div>';
    else{el.innerHTML=chat.dataset.avatar+'<div class="chat-bubble">'+md(text)+'</div>';const b=el.querySelector('.chat-bubble'),slot=b.querySelector('.chat-chart-slot');
      if(extra.chart){const t=document.createElement('template');t.innerHTML=chartHtml(extra.chart);const fig=t.content.firstChild,p=b.querySelector('p');
        if(slot)slot.replaceWith(fig);else if(p)p.after(fig);else b.prepend(fig);}
      else if(slot)slot.remove();
      const src=(extra.sources||[]).filter(s=>s.url);
      if(src.length)b.insertAdjacentHTML('beforeend','<div class="chat-src"><small>Read the lessons</small>'+src.map(s=>'<a href="'+esc(s.url)+'">'+esc(s.title)+'</a>').join('')+'</div>');}
    log.appendChild(el);log.scrollTop=log.scrollHeight;return el;};
  const render=()=>{log.innerHTML='';log.appendChild(welcome.content.cloneNode(true));hist.forEach(m=>add(m.role==='user'?'user':'bot',m.text,m));log.scrollTop=log.scrollHeight;};
  const grow=()=>{input.style.height='auto';input.style.height=Math.min(input.scrollHeight,120)+'px';};
  const open=on=>{panel.hidden=!on;chat.classList.toggle('open',on);chat.classList.remove('tip');launch.setAttribute('aria-expanded',on);
    if(on){sessionStorage.setItem('revio-chat-seen','1');log.scrollTop=log.scrollHeight;if(matchMedia('(pointer:fine)').matches)input.focus();}else(launch.offsetParent?launch:document.querySelector('.chat-top')||launch).focus();};
  const ask=async text=>{text=text.trim();if(!text||busy)return;busy=true;send.disabled=true;
    const prior=hist.slice(-10).map(m=>({role:m.role,text:m.text}));add('user',text);hist.push({role:'user',text});save();input.value='';grow();
    const wait=add('bot','');wait.classList.add('typing');wait.querySelector('.chat-bubble').innerHTML='<span class="chat-think">Revi is thinking</span><i></i><i></i><i></i>';
    const fd=new FormData();fd.append('_csrf',chat.dataset.csrf);fd.append('message',text);fd.append('history',JSON.stringify(prior));
    let reply,extra={};
    try{const r=await fetch('/chat',{method:'POST',body:fd,credentials:'same-origin'}),d=await r.json().catch(()=>({}));
      if(d.reply){reply=d.reply;extra={sources:d.sources||[],chart:d.chart||null};hist.push({role:'model',text:reply,...extra});}
      else{reply=d.error||(r.status===419?'Your session expired. Refresh the page and try again.':'Sorry, I could not answer just now. Please try again.');hist.pop();}
    }catch(_){reply='You seem to be offline. Check your connection and try again.';hist.pop();}
    save();wait.remove();const el=add('bot',reply,extra);
    if(el.offsetHeight>log.clientHeight-40)log.scrollTop=el.offsetTop-12;   // long answer: show its start, not its end
    busy=false;send.disabled=false;};
  render();
  launch.addEventListener('click',()=>open(panel.hidden));
  chat.querySelector('[data-chat-close]').addEventListener('click',()=>open(false));
  chat.querySelector('[data-chat-clear]').addEventListener('click',()=>{if(busy)return;hist=[];save();render();input.focus();});
  log.addEventListener('click',e=>{const b=e.target.closest('.chat-chips button');if(b)ask(b.querySelector('span').textContent);});
  form.addEventListener('submit',e=>{e.preventDefault();ask(input.value);});
  input.addEventListener('input',grow);
  input.addEventListener('keydown',e=>{if(e.key==='Enter'&&!e.shiftKey&&!e.isComposing){e.preventDefault();ask(input.value);}});
  panel.addEventListener('keydown',e=>{if(e.key==='Escape')open(false);});
  document.querySelectorAll('[data-chat-open]').forEach(b=>b.addEventListener('click',()=>open(true)));
  // First visit this session: Revi says hi next to the button for a few seconds.
  if(!sessionStorage.getItem('revio-chat-seen')){setTimeout(()=>chat.classList.add('tip'),1500);setTimeout(()=>chat.classList.remove('tip'),9000);}
}
// Filter lists apply as soon as a choice is picked (the button still works without scripts).
document.querySelectorAll('[data-autosubmit] select').forEach(s=>s.addEventListener('change',()=>s.form.requestSubmit()));
// Phones: Revi's chat button waits until the visitor scrolls, so it does not cover the first screen's buttons.
const onScroll=()=>document.body.classList.toggle('scrolled',scrollY>160);addEventListener('scroll',onScroll,{passive:true});onScroll();
// Home page: sections slide in once, and the mini quiz checks answers in the browser.
const rise=document.querySelectorAll('.rise');
if(rise.length&&!matchMedia('(prefers-reduced-motion:reduce)').matches){const io=new IntersectionObserver(all=>all.forEach(e=>{if(e.isIntersecting){e.target.classList.remove('wait');e.target.classList.add('in');io.unobserve(e.target);}}),{rootMargin:'0px 0px -10% 0px'});
  rise.forEach(el=>{el.classList.add('wait');io.observe(el);});}
const quiz=document.querySelector('[data-quiz]');
if(quiz){const cards=[...quiz.querySelectorAll('.quiz-q')],end=quiz.querySelector('.quiz-end');let score=0;
  cards.forEach((card,i)=>{const choices=[...card.querySelectorAll('.quiz-choices button')],why=card.querySelector('[data-why]'),next=card.querySelector('.quiz-next');
    choices.forEach((b,n)=>b.onclick=()=>{const right=+card.dataset.right,ok=n===right;if(ok)score++;else b.classList.add('bad');
      choices[right].classList.add('good');choices.forEach(c=>c.disabled=true);
      why.textContent=(ok?'Correct! ':'Not quite. ')+why.dataset.why;next.hidden=false;next.focus({preventScroll:true});});
    next.onclick=()=>{card.hidden=true;const to=cards[i+1]||end;to.hidden=false;
      if(to===end){end.querySelector('strong').textContent=score+' / '+cards.length;end.querySelector('a').focus({preventScroll:true});}
      else to.querySelector('button').focus({preventScroll:true});};});}
// Phones: the section tabs scroll sideways, so bring the open one into view.
const tab=document.querySelector('.subnav a.active');if(tab)tab.parentElement.scrollLeft=tab.offsetLeft-(tab.parentElement.clientWidth-tab.offsetWidth)/2;
})();
