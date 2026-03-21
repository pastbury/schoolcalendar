// Issue #1: XSS helper - HTML-encode any user-supplied string before inserting into innerHTML
function esc(s){const d=document.createElement('div');d.textContent=s??'';return d.innerHTML;}
// Safely render stored HTML descriptions: allow only basic inline tags + <a href>
function sanitizeHtml(html){
  if(!html) return '';
  const tmp=document.createElement('div');
  tmp.innerHTML=html;
  tmp.querySelectorAll('*').forEach(el=>{
    const allowed=['B','STRONG','I','EM','U','S','BR','P','UL','OL','LI','A'];
    if(!allowed.includes(el.tagName)){el.replaceWith(document.createTextNode(el.textContent));return;}
    if(el.tagName==='A'){
      const href=(el.getAttribute('href')||'').trim();
      // Strip non-http(s) protocols (javascript:, data:, etc.)
      if(!/^https?:\/\//i.test(href)){el.removeAttribute('href');}
      el.setAttribute('target','_blank');
      el.setAttribute('rel','noopener noreferrer');
      // Remove all other attributes
      [...el.attributes].forEach(a=>{if(!['href','target','rel'].includes(a.name)) el.removeAttribute(a.name);});
    } else {
      [...el.attributes].forEach(a=>el.removeAttribute(a.name));
    }
  });
  return tmp.innerHTML;
}

const _now=new Date();
const state = {view:'year', categories:[], selectedCategories:new Set(), events:[], search:'', displayDate:new Date(), academicYear: _now.getMonth()>=7 ? _now.getFullYear() : _now.getFullYear()-1};
const elements={categoryFilters:document.getElementById('filter-scroll'),contentArea:document.getElementById('view-container'),searchInput:document.getElementById('global-search'),todayBtn:document.getElementById('btn-today'),detailModal:document.getElementById('detail-modal'),detailOverlay:document.getElementById('detail-overlay'),detailPanel:document.getElementById('detail-content'),modalDetails:document.getElementById('detail-content-area'),closeModal:document.getElementById('close-detail')};
function clamp(n,min,max){return Math.max(min,Math.min(max,n));}
async function loadData(){const c=await fetch('/api/public/categories.php').then(r=>r.json()); if(c.success){state.categories=c.data; state.selectedCategories=new Set(c.data.filter(x=>x.visible_by_default==1).map(x=>x.id)); renderCategoryFilters();}
const ev=await fetch('/api/public/events.php?include_past=1').then(r=>r.json()); if(ev.success){state.events=ev.data; render();}}
function renderCategoryFilters(){
  elements.categoryFilters.innerHTML='';
  state.categories.forEach(cat=>{
    const active=state.selectedCategories.has(cat.id);
    const b=document.createElement('button');
    b.className='chip'+(active?' active':'');
    if(active){b.style.borderColor=cat.colour;b.style.background=cat.colour+'22';b.style.color=cat.colour;}
    const dot=document.createElement('span');
    dot.className='dot-indicator';
    dot.style.background=cat.colour;
    const label=document.createElement('span');
    label.textContent=cat.name;
    b.appendChild(dot);b.appendChild(label);
    b.onclick=()=>{if(active){state.selectedCategories.delete(cat.id);}else{state.selectedCategories.add(cat.id);} render();renderCategoryFilters();};
    elements.categoryFilters.appendChild(b);
  });
}
function filterEvents(){return state.events.filter(e=>state.selectedCategories.has(e.category_id) && (state.search==='' || e.title.toLowerCase().includes(state.search)||e.description.toLowerCase().includes(state.search)));}
function renderPrintLegend(events){
    // Collect unique categories that appear in the current filtered events
    const seen=new Map();
    events.forEach(e=>{if(!seen.has(e.category_id)) seen.set(e.category_id,{name:e.category_name,colour:e.category_colour});});
    if(!seen.size) return '';
    let items='';
    seen.forEach(c=>{items+=`<div style="display:inline-flex;align-items:center;gap:.35rem;margin-right:1rem;"><span style="display:inline-block;width:8px;height:8px;border-radius:50%;background:${esc(c.colour)};"></span><span>${esc(c.name)}</span></div>`;});
    return `<div class="print-legend" style="display:none;margin-bottom:1rem;padding:.75rem 1rem;border:1px solid #e2e8f0;border-radius:.5rem;font-size:.75rem;color:#374151;"><strong style="margin-right:.5rem;">Key:</strong>${items}</div>`;
}
function render(){const view=state.view; let html=''; const filtered=filterEvents(); if(view==='year'){html=renderYear(filtered);} else if(view==='month'){html=renderMonth(filtered);} else {html=renderAgenda(filtered);} html=renderPrintLegend(filtered)+html; elements.contentArea.innerHTML=html; attachEventHandlers();}

function renderYear(events){
    const sy=state.academicYear;   // e.g. 2025
    const ey=sy+1;                 // e.g. 2026

    // Build a Map of date -> array of unique category colours for that day
    const dateMap=new Map();
    events.forEach(e=>{
        const start=new Date(e.start_date+'T00:00:00');
        const end=new Date(e.end_date+'T00:00:00');
        for(let d=new Date(start);d<=end;d.setDate(d.getDate()+1)){
            const key=d.getFullYear()+'-'+String(d.getMonth()+1).padStart(2,'0')+'-'+String(d.getDate()).padStart(2,'0');
            if(!dateMap.has(key)) dateMap.set(key,[]);
            const arr=dateMap.get(key);
            if(!arr.find(x=>x.colour===e.category_colour)) arr.push({colour:e.category_colour,id:e.id});
        }
    });

    const monthNames=['January','February','March','April','May','June','July','August','September','October','November','December'];
    const dayLetters=['S','M','T','W','T','F','S'];
    const today=new Date().toISOString().slice(0,10);
    // Academic year: Aug–Dec of sy, then Jan–Jul of ey
    const months=[];
    for(let i=7;i<=11;i++) months.push({m:i,y:sy});
    for(let i=0;i<=6;i++)  months.push({m:i,y:ey});

    let out=`<div style="display:flex;align-items:center;justify-content:space-between;margin-bottom:1.5rem;">`;
    out+=`<button class="btn" data-year-nav="prev" style="padding:0.4rem 1rem;">\u2190 ${sy-1}\u2013${String(sy).slice(2)}</button>`;
    out+=`<span style="font-size:1.2rem;font-weight:700;color:#1e293b;">Academic Year ${sy}\u2013${String(ey).slice(2)}</span>`;
    out+=`<button class="btn" data-year-nav="next" style="padding:0.4rem 1rem;">${ey}\u2013${String(ey+1).slice(2)} \u2192</button>`;
    out+='</div>';
    out+='<div class="year-grid">';
    months.forEach(({m,y})=>{
        const daysInMonth=new Date(y,m+1,0).getDate();
        const firstDay=new Date(y,m,1).getDay(); // 0=Sun
        // Mini calendar header
        let mini=`<div style="font-weight:700;font-size:.85rem;color:#1e293b;margin-bottom:.4rem;">${esc(monthNames[m])} ${y}</div>`;
        // Day-of-week letters
        mini+=`<div style="display:grid;grid-template-columns:repeat(7,1fr);gap:1px;margin-bottom:2px;">`;
        dayLetters.forEach(l=>{mini+=`<div style="text-align:center;font-size:.6rem;font-weight:600;color:#94a3b8;">${l}</div>`;});
        mini+='</div>';
        // Date grid — each day is a small card with number + coloured dots
        mini+=`<div style="display:grid;grid-template-columns:repeat(7,1fr);gap:2px;">`;
        for(let i=0;i<firstDay;i++) mini+=`<div></div>`;
        for(let d=1;d<=daysInMonth;d++){
            const key=y+'-'+String(m+1).padStart(2,'0')+'-'+String(d).padStart(2,'0');
            const cats=dateMap.get(key)||[];
            const isToday=key===today;
            const hasEvents=cats.length>0;
            const cardBg=isToday?'background:#eef2ff;':'background:#f8fafc;';
            const numStyle=isToday?'background:#4f46e5;color:#fff;border-radius:50%;width:16px;height:16px;display:flex;align-items:center;justify-content:center;margin:0 auto;':'color:#374151;';
            const todayCls=isToday?' today-marker':'';
            // Up to 3 dots; show +N if more
            const dots=cats.slice(0,3).map(c=>`<span style="display:inline-block;width:5px;height:5px;border-radius:50%;background:${esc(c.colour)};flex-shrink:0;"></span>`).join('');
            const extra=cats.length>3?`<span style="font-size:.5rem;color:#64748b;">+${cats.length-3}</span>`:'';
            const dotsRow=hasEvents?`<div style="display:flex;gap:1px;justify-content:center;align-items:center;flex-wrap:wrap;margin-top:1px;">${dots}${extra}</div>`:'<div style="height:7px;"></div>';
            const dayAttr=hasEvents?` data-day="${esc(key)}" class="${todayCls}" style="cursor:pointer;${cardBg}border:1px solid #e2e8f0;border-radius:4px;padding:2px 1px;font-size:.65rem;"`
                                   :` class="${todayCls}" style="${cardBg}border:1px solid #f1f5f9;border-radius:4px;padding:2px 1px;font-size:.65rem;"`;
            mini+=`<div${dayAttr}><div class="${todayCls}" style="${numStyle}">${d}</div>${dotsRow}</div>`;
        }
        mini+='</div>';
        out+=`<div class="cell" style="padding:.75rem;">${mini}</div>`;
    });
    out+='</div>';
    return out;
}

function renderMonth(events){
    const year=state.displayDate.getFullYear();
    const month=state.displayDate.getMonth();
    const monthNames=['January','February','March','April','May','June','July','August','September','October','November','December'];
    const dayNames=['Sun','Mon','Tue','Wed','Thu','Fri','Sat'];
    const firstDay=new Date(year,month,1).getDay();
    const daysInMonth=new Date(year,month+1,0).getDate();
    const today=new Date().toISOString().slice(0,10);

    let out=`<div style="display:flex;align-items:center;justify-content:space-between;margin-bottom:1.5rem;">`;
    out+=`<button class="btn" data-nav="prev" style="padding:0.4rem 1rem;">\u2190</button>`;
    out+=`<span style="font-size:1.2rem;font-weight:700;color:#1e293b;">${esc(monthNames[month])} ${year}</span>`;
    out+=`<button class="btn" data-nav="next" style="padding:0.4rem 1rem;">\u2192</button>`;
    out+='</div>';
    out+='<div class="calendar-grid">';
    // Day-of-week headers
    dayNames.forEach(d=>{out+=`<div style="text-align:center;font-size:.7rem;font-weight:600;color:#94a3b8;padding:0.4rem 0;">${d}</div>`;});
    for(let i=0;i<firstDay;i++) out+='<div class="cell" style="background:#f9fafb;min-height:80px;"></div>';
    for(let d=1;d<=daysInMonth;d++){
        const day=year+'-'+String(month+1).padStart(2,'0')+'-'+String(d).padStart(2,'0');
        const evDay=events.filter(e=>e.start_date<=day&&e.end_date>=day);
        const isToday=day===today;
        let m='';
        evDay.slice(0,3).forEach(x=>{m+=`<div class="event-pill" style="background:${esc(x.category_colour)};color:#fff;margin-top:2px;">${esc(x.short_title||x.title)}</div>`;});
        if(evDay.length>3) m+=`<div style="font-size:.6rem;color:#64748b;padding:.1rem .3rem;">+${evDay.length-3} more</div>`;
        const todayStyle=isToday?'background:#eef2ff;':'';
        const todayNumStyle=isToday?'background:#4f46e5;color:#fff;border-radius:50%;width:24px;height:24px;display:flex;align-items:center;justify-content:center;':'';
        out+=`<div class="cell${isToday?' today-marker':''}" data-day="${esc(day)}" style="min-height:80px;${todayStyle}"><div class="date${isToday?' today-marker':''}" style="${todayNumStyle}">${d}</div>${m}</div>`;
    }
    out+='</div>';
    return out;
}

function renderAgenda(events){
    const now=new Date().toISOString().slice(0,10);
    const upcoming=events.filter(e=>e.end_date>=now).sort((a,b)=>a.start_date.localeCompare(b.start_date)).slice(0,20);
    if(!upcoming.length) return '<p style="color:#64748b;padding:1rem 0;">No upcoming events</p>';
    const fmt=d=>{const [y,m,day]=d.split('-'); return new Date(y,m-1,day).toLocaleDateString('en-GB',{day:'numeric',month:'short',year:'numeric'});};
    return '<div style="display:flex;flex-direction:column;gap:.75rem;">' +
        upcoming.map(e=>{
            const sameDay=e.start_date===e.end_date;
            const dateStr=sameDay?fmt(e.start_date):fmt(e.start_date)+' \u2013 '+fmt(e.end_date);
            const desc=sanitizeHtml(e.description);
            return `<div data-id="${esc(String(e.id))}" style="background:#fff;border:1px solid #e2e8f0;border-radius:1rem;padding:1.25rem 1.5rem;cursor:pointer;transition:box-shadow .15s;" onmouseover="this.style.boxShadow='0 4px 12px rgba(0,0,0,.08)'" onmouseout="this.style.boxShadow='none'">
  <div style="display:flex;align-items:flex-start;justify-content:space-between;gap:1rem;">
    <div style="min-width:0;">
      <div style="font-weight:700;font-size:.95rem;color:#0f172a;margin-bottom:.25rem;">${esc(e.title)}</div>
      <div style="font-size:.8rem;color:#64748b;margin-bottom:.5rem;">${esc(dateStr)}</div>
      ${desc?`<div style="font-size:.85rem;color:#374151;line-height:1.5;">${desc}</div>`:''}
    </div>
    <span class="event-pill" style="background:${esc(e.category_colour)};color:#fff;flex-shrink:0;">${esc(e.category_name)}</span>
  </div>
</div>`;
        }).join('') + '</div>';
}

function attachEventHandlers(){
    document.querySelectorAll('[data-nav]').forEach(b=>b.onclick=()=>{if(b.dataset.nav==='prev') state.displayDate.setMonth(state.displayDate.getMonth()-1); else state.displayDate.setMonth(state.displayDate.getMonth()+1); render();});
    document.querySelectorAll('[data-year-nav]').forEach(b=>b.onclick=()=>{if(b.dataset.yearNav==='prev') state.academicYear--; else state.academicYear++; render();});
    document.querySelectorAll('[data-day]').forEach(c=>{c.onclick=()=>{const day=c.dataset.day; const ev=filterEvents().filter(e=>e.start_date<=day && e.end_date>=day); showModal(day,ev);};});
    document.querySelectorAll('[data-id]').forEach(c=>{c.onclick=()=>{const e=state.events.find(x=>x.id==c.dataset.id); showModal(e.title,[e]);};});
}

function showModal(title,events){
    // Issue #1: Use esc() for title and all event data in modal
    const fmt=d=>{const [y,m,day]=d.split('-');return new Date(y,m-1,day).toLocaleDateString('en-GB',{day:'numeric',month:'short',year:'numeric'});};
    const cards=events.map(e=>{
        const sameDay=e.start_date===e.end_date;
        const dateStr=sameDay?fmt(e.start_date):fmt(e.start_date)+' \u2013 '+fmt(e.end_date);
        const desc=sanitizeHtml(e.description);
        return `<div style="background:#fff;border:1px solid #e2e8f0;border-radius:.75rem;padding:1rem 1.25rem;">
  <div style="font-weight:700;font-size:.95rem;color:#0f172a;margin-bottom:.25rem;">${esc(e.title)}</div>
  <div style="font-size:.78rem;color:#64748b;margin-bottom:${desc?'.6rem':'0'};">${esc(dateStr)}</div>
  ${e.category_name?`<span class="event-pill" style="background:${esc(e.category_colour)};color:#fff;margin-bottom:${desc?'.6rem':'0'};">${esc(e.category_name)}</span>`:''}
  ${desc?`<div style="font-size:.85rem;color:#374151;line-height:1.5;margin-top:.5rem;">${desc}</div>`:''}
</div>`;
    }).join('');
    elements.modalDetails.innerHTML=`<h3 style="font-size:1rem;font-weight:700;color:#0f172a;margin:0 0 1rem;">${esc(title)}</h3><div style="display:flex;flex-direction:column;gap:.75rem;">${cards}</div>`;
    elements.detailModal.classList.remove('hidden');
    // Slide the panel in from the right
    requestAnimationFrame(()=>elements.detailPanel.classList.remove('translate-x-full'));
}

state.search=''; elements.searchInput.addEventListener('input', ()=>{state.search=elements.searchInput.value.toLowerCase(); render();}); elements.todayBtn.addEventListener('click', ()=>{const n=new Date(); state.displayDate=n; state.academicYear=n.getMonth()>=7?n.getFullYear():n.getFullYear()-1; render();}); function closeDetailModal(){elements.detailPanel.classList.add('translate-x-full'); setTimeout(()=>elements.detailModal.classList.add('hidden'),300);}
elements.closeModal.addEventListener('click', closeDetailModal);
elements.detailOverlay.addEventListener('click', closeDetailModal);
document.getElementById('btn-print').addEventListener('click',()=>window.print());
[...document.querySelectorAll('[data-view]')].forEach(btn=>btn.addEventListener('click',(e)=>{state.view=e.target.dataset.view; document.querySelectorAll('[data-view]').forEach(b=>b.classList.remove('active')); e.target.classList.add('active'); render();}));
loadData();
