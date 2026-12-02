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
// Password show/hide.
document.querySelectorAll('.pw-toggle').forEach(b=>b.addEventListener('click',()=>{const i=b.previousElementSibling;i.type=i.type==='password'?'text':'password';b.setAttribute('aria-pressed',i.type==='text');}));
// Close the menu drawer after choosing a link.
document.querySelectorAll('.sidebar a,.more-sheet a').forEach(a=>a.addEventListener('click',()=>{['nav-toggle','more-toggle'].forEach(id=>{const n=document.getElementById(id);if(n)n.checked=false;});}));
// Exam page: answered count, question navigator, saved answers, countdown with auto-submit.
const exam=document.getElementById('exam-form');
if(exam){
  const key='revio-attempt-'+exam.dataset.attempt,count=document.getElementById('answered'),saved=JSON.parse(localStorage.getItem(key)||'{}');
  const mark=i=>{const n=document.getElementById('nav-'+i.closest('fieldset').id);if(n)n.classList.add('done');};
  const update=()=>{count.textContent=exam.querySelectorAll('input[type=radio]:checked').length;};
  Object.entries(saved).forEach(([n,v])=>{const i=exam.querySelector(`input[name="${n}"][value="${v}"]`);if(i){i.checked=true;mark(i);}});
  exam.addEventListener('change',e=>{if(e.target.type==='radio'){saved[e.target.name]=e.target.value;localStorage.setItem(key,JSON.stringify(saved));mark(e.target);update();}});
  exam.addEventListener('submit',e=>{if(e.defaultPrevented)return;exam.dataset.done=1;localStorage.removeItem(key);const ov=document.getElementById('busy-overlay');if(ov)ov.hidden=false;});
  window.addEventListener('beforeunload',e=>{if(!exam.dataset.done&&Object.keys(saved).length){e.preventDefault();e.returnValue='';}});
  update();
  // Clock: ring empties, seconds hand ticks, amber under 20%, red and pulsing in the last minute.
  let left=parseInt(exam.dataset.remaining||'-1',10);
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
  const finish=()=>{exam.dataset.done=1;exam.dataset.ok=1;localStorage.removeItem(key);exam.querySelectorAll('input:disabled').forEach(i=>i.disabled=false);
    const ov=document.getElementById('busy-overlay');if(ov)ov.hidden=false;exam.submit();};
  const timeUp=()=>{exam.classList.add('locked');exam.querySelectorAll('input[type=radio]').forEach(i=>i.disabled=true);alarm();
    const box=document.getElementById('timeup');box.hidden=false;let n=15;const c=document.getElementById('timeup-count');
    document.getElementById('timeup-go').onclick=finish;const cd=()=>{c.textContent='('+n+')';if(n--<=0){finish();return;}setTimeout(cd,1000);};cd();};
  // Anti-cheat: switching tabs, going back, or leaving resets the exam (new questions, fresh clock) and sounds the alarm.
  let violated=false,resetReq=null;
  const violate=()=>{if(exam.dataset.done||violated||exam.classList.contains('locked'))return;violated=true;
    localStorage.removeItem(key);Object.keys(saved).forEach(k=>delete saved[k]);
    exam.classList.add('locked');exam.querySelectorAll('input[type=radio]').forEach(i=>{i.checked=false;i.disabled=true;});
    const fd=new FormData();fd.append('_csrf',exam.querySelector('[name=_csrf]').value);fd.append('action','reset');
    resetReq=fetch(location.href,{method:'POST',body:fd,keepalive:true,credentials:'same-origin'}).catch(()=>{});
    document.getElementById('reset-box').hidden=false;
    document.getElementById('reset-go').onclick=async()=>{const b=document.getElementById('reset-go');b.disabled=true;await resetReq;exam.dataset.done=1;location.reload();};};
  document.addEventListener('visibilitychange',()=>{if(document.hidden)violate();else if(violated)alarm();});
  history.pushState({revioExam:1},'',location.href);
  window.addEventListener('popstate',()=>{history.pushState({revioExam:1},'',location.href);if(!violated){violate();alarm();}});
  if(left>=0&&clocks.length){const tick=()=>{if(violated)return;const h=Math.floor(left/3600),m=Math.floor(left%3600/60),s=left%60;
    const txt=(h?h+':'+String(m).padStart(2,'0'):String(m).padStart(2,'0'))+':'+String(s).padStart(2,'0');
    clocks.forEach(k=>{const total=+k.dataset.total||1,p=Math.max(0,left/total);k.style.setProperty('--p',p);k.style.setProperty('--sec',(60-s)%60);k.style.setProperty('--sdeg',left*6);k.style.setProperty('--mdeg',left*0.1);k.style.setProperty('--hdeg',left/120);
      k.querySelector('[data-clock-text]').textContent=txt;k.classList.toggle('warn',p<0.2&&left>60);k.classList.toggle('danger',left<=60);});
    if(left<=0){timeUp();return;}left--;setTimeout(tick,1000);};tick();}
}
// Reviewer reader: tapping a choice checks it and opens the explanation; the switch shows every answer.
document.addEventListener('click',e=>{const b=e.target.closest('.rq-choice');if(!b)return;const w=b.closest('.rq').querySelector('.why');if(w.open)return;
  b.closest('.rq').querySelectorAll('[data-picked]').forEach(x=>delete x.dataset.picked);b.dataset.picked='';w.open=true;});
const reveal=document.getElementById('reveal-all');
if(reveal)reveal.addEventListener('change',()=>document.querySelectorAll('.rq .why').forEach(d=>d.open=reveal.checked));
// Print button.
document.querySelectorAll('[data-print]').forEach(b=>b.addEventListener('click',()=>window.print()));
// Revi chatbot. History stays in sessionStorage per account, so it survives page changes until the tab closes.
const chat=document.getElementById('chat');
if(chat){
  const panel=chat.querySelector('.chat-panel'),launch=chat.querySelector('.chat-launch'),log=chat.querySelector('.chat-log'),chips=chat.querySelector('.chat-chips'),
    form=chat.querySelector('.chat-form'),input=form.querySelector('textarea'),send=form.querySelector('.chat-send'),store='revio-chat-'+chat.dataset.key;
  let hist=[],busy=false;try{hist=JSON.parse(sessionStorage.getItem(store)||'[]');}catch(_){}
  const save=()=>{try{sessionStorage.setItem(store,JSON.stringify(hist.slice(-30)));}catch(_){}};
  const esc=s=>String(s).replace(/[&<>"']/g,c=>({'&':'&amp;','<':'&lt;','>':'&gt;','"':'&quot;',"'":'&#39;'}[c]));
  // Markdown subset from the bot: **bold**, *italic*, lists, and links to REVIO paths only (no // or /\ hosts).
  const inline=t=>esc(t).replace(/\*\*(.+?)\*\*/g,'<strong>$1</strong>').replace(/(^|[^*])\*([^*\s][^*]*)\*/g,'$1<em>$2</em>')
    .replace(/\[([^\]]+)\]\((\/(?![\/\x5c])[^)\s\x5c]*)\)/g,'<a href="$2">$1</a>');
  const md=s=>{let h='',list='';
    for(const line of String(s).split('\n')){const m=line.match(/^\s*(?:([-*•])|\d+[.)])\s+(.*)/),type=m?(m[1]?'ul':'ol'):'';
      if(list&&type!==list){h+='</'+list+'>';list='';}
      if(type){if(!list){h+='<'+type+'>';list=type;}h+='<li>'+inline(m[2])+'</li>';}else if(line.trim())h+='<p>'+inline(line)+'</p>';}
    return h+(list?'</'+list+'>':'');};
  const add=(who,text,sources)=>{const el=document.createElement('div');el.className='chat-msg chat-'+who;
    el.innerHTML=(who==='bot'?chat.dataset.avatar:'')+'<div class="chat-bubble">'+(who==='bot'?md(text):esc(text).replace(/\n/g,'<br>'))
      +(sources&&sources.length?'<div class="chat-src"><small>From the lessons</small>'+sources.map(s=>s.url?'<a href="'+esc(s.url)+'">'+esc(s.title)+'</a>':'<span>'+esc(s.title)+'</span>').join('')+'</div>':'')+'</div>';
    log.appendChild(el);log.scrollTop=log.scrollHeight;return el;};
  const render=()=>{log.innerHTML='';add('bot',chat.dataset.hello);hist.forEach(m=>add(m.role==='user'?'user':'bot',m.text,m.sources));chips.hidden=hist.length>0;};
  const grow=()=>{input.style.height='auto';input.style.height=Math.min(input.scrollHeight,120)+'px';};
  const open=on=>{panel.hidden=!on;chat.classList.toggle('open',on);chat.classList.remove('tip');launch.setAttribute('aria-expanded',on);
    if(on){sessionStorage.setItem('revio-chat-seen','1');log.scrollTop=log.scrollHeight;if(matchMedia('(pointer:fine)').matches)input.focus();}else launch.focus();};
  const ask=async text=>{text=text.trim();if(!text||busy)return;busy=true;send.disabled=true;chips.hidden=true;
    const prior=hist.slice(-10).map(m=>({role:m.role,text:m.text}));add('user',text);hist.push({role:'user',text});save();input.value='';grow();
    const wait=add('bot','');wait.classList.add('typing');wait.querySelector('.chat-bubble').innerHTML='<i></i><i></i><i></i>';
    const fd=new FormData();fd.append('_csrf',chat.dataset.csrf);fd.append('message',text);fd.append('history',JSON.stringify(prior));
    let reply,sources=[];
    try{const r=await fetch('/chat',{method:'POST',body:fd,credentials:'same-origin'}),d=await r.json().catch(()=>({}));
      if(d.reply){reply=d.reply;sources=d.sources||[];hist.push({role:'model',text:reply,sources});}
      else{reply=d.error||(r.status===419?'Your session expired. Refresh the page and try again.':'Sorry, I could not answer just now. Please try again.');hist.pop();}
    }catch(_){reply='You seem to be offline. Check your connection and try again.';hist.pop();}
    save();wait.remove();add('bot',reply,sources);busy=false;send.disabled=false;};
  render();
  launch.addEventListener('click',()=>open(panel.hidden));
  chat.querySelector('[data-chat-close]').addEventListener('click',()=>open(false));
  chat.querySelector('[data-chat-clear]').addEventListener('click',()=>{if(busy)return;hist=[];save();render();input.focus();});
  chips.addEventListener('click',e=>{const b=e.target.closest('button');if(b)ask(b.textContent);});
  form.addEventListener('submit',e=>{e.preventDefault();ask(input.value);});
  input.addEventListener('input',grow);
  input.addEventListener('keydown',e=>{if(e.key==='Enter'&&!e.shiftKey&&!e.isComposing){e.preventDefault();ask(input.value);}});
  panel.addEventListener('keydown',e=>{if(e.key==='Escape')open(false);});
  document.querySelectorAll('[data-chat-open]').forEach(b=>b.addEventListener('click',()=>open(true)));
  // First visit this session: Revi says hi next to the button for a few seconds.
  if(!sessionStorage.getItem('revio-chat-seen')){setTimeout(()=>chat.classList.add('tip'),1500);setTimeout(()=>chat.classList.remove('tip'),9000);}
}
})();
