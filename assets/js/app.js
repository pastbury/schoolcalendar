// Issue #1: XSS helper - HTML-encode any user-supplied string before inserting into innerHTML
function esc(s){const d=document.createElement('div');d.textContent=s??'';return d.innerHTML;}

const state = {view:'year', categories:[], selectedCategories:new Set(), events:[], search:'', displayDate:new Date()};
const elements={categoryFilters:document.getElementById('filter-scroll'),contentArea:document.getElementById('view-container'),searchInput:document.getElementById('global-search'),todayBtn:document.getElementById('btn-today'),detailModal:document.getElementById('detail-modal'),detailPanel:document.getElementById('detail-content'),modalDetails:document.getElementById('detail-content-area'),closeModal:document.getElementById('close-detail')};
function clamp(n,min,max){return Math.max(min,Math.min(max,n));}
async function loadData(){const c=await fetch('/api/public/categories.php').then(r=>r.json()); if(c.success){state.categories=c.data; state.selectedCategories=new Set(c.data.filter(x=>x.visible_by_default==1).map(x=>x.id)); renderCategoryFilters();}
const ev=await fetch('/api/public/events.php?include_past=1').then(r=>r.json()); if(ev.success){state.events=ev.data; render();}}
function renderCategoryFilters(){elements.categoryFilters.innerHTML=''; state.categories.forEach(cat=>{const b=document.createElement('button');b.className='chip'+(state.selectedCategories.has(cat.id)?' active':'');b.textContent=cat.name; b.style.borderColor=cat.colour; b.onclick=()=>{if(state.selectedCategories.has(cat.id)){state.selectedCategories.delete(cat.id);} else state.selectedCategories.add(cat.id); render(); renderCategoryFilters();}; elements.categoryFilters.appendChild(b);});}
function filterEvents(){return state.events.filter(e=>state.selectedCategories.has(e.category_id) && (state.search==='' || e.title.toLowerCase().includes(state.search)||e.description.toLowerCase().includes(state.search)));}
function render(){const view=state.view; let html=''; const filtered=filterEvents(); if(view==='year'){html=renderYear(filtered);} else if(view==='month'){html=renderMonth(filtered);} else {html=renderAgenda(filtered);} elements.contentArea.innerHTML=html; attachEventHandlers();}

function renderYear(events){
    const year=state.displayDate.getFullYear();
    const months=['Jan','Feb','Mar','Apr','May','Jun','Jul','Aug','Sep','Oct','Nov','Dec'];

    // Issue #14: Pre-build a Map of date -> first matching event for O(1) day lookups
    const dateMap = new Map();
    events.forEach(e => {
        // Iterate each day in the event's range and record the first event found for that day
        const start = new Date(e.start_date + 'T00:00:00');
        const end = new Date(e.end_date + 'T00:00:00');
        for (let d = new Date(start); d <= end; d.setDate(d.getDate() + 1)) {
            const key = d.getFullYear() + '-' + String(d.getMonth()+1).padStart(2,'0') + '-' + String(d.getDate()).padStart(2,'0');
            if (!dateMap.has(key)) {
                dateMap.set(key, e);
            }
        }
    });

    let out='<div class="grid-year">';
    for(let m=0;m<12;m++){
        const daysInMonth=new Date(year,m+1,0).getDate();
        let markers='';
        for(let d=1;d<=daysInMonth;d++){
            const key=year+'-'+String(m+1).padStart(2,'0')+'-'+String(d).padStart(2,'0');
            // Issue #14: O(1) lookup using the pre-built Map
            const ev=dateMap.get(key);
            if(ev){
                // Issue #1: Use esc() for category_colour (comes from DB) - colour is validated server-side but esc for safety
                markers += `<div class="chip-mini" style="background:${esc(ev.category_colour)};color:#fff">${d}</div>`;
            }
        }
        out += `<div class="cell"><div class="date"><strong>${esc(months[m])}</strong></div>${markers || '<small>No key dates</small>'}</div>`;
    }
    out += '</div>';
    return out;
}

function renderMonth(events){
    const year=state.displayDate.getFullYear();
    const month=state.displayDate.getMonth();
    const firstDay=new Date(year,month,1).getDay();
    const daysInMonth=new Date(year,month+1,0).getDate();
    let out=`<div style="margin-bottom:10px;"><button class="btn" data-nav="prev">Prev</button><button class="btn" data-nav="next">Next</button></div>`;
    out += '<div class="grid-year" style="grid-template-columns:repeat(7,1fr);">';
    for(let i=0;i<firstDay;i++) out += '<div class="cell" style="background:#f9fafb"></div>';
    for(let d=1;d<=daysInMonth;d++){
        const day=year+'-'+String(month+1).padStart(2,'0')+'-'+String(d).padStart(2,'0');
        const evDay=events.filter(e=>e.start_date<=day && e.end_date>=day);
        let m='';
        // Issue #1: Use esc() for short_title/title and category_colour
        evDay.slice(0,2).forEach(x=>{m += `<div class="chip-mini" style="background:${esc(x.category_colour)};color:#fff">${esc(x.short_title||x.title)}</div>`;});
        out += `<div class="cell" data-day="${esc(day)}"><div class="date">${d}</div>${m}</div>`;
    }
    out += '</div>';
    return out;
}

function renderAgenda(events){
    const now=new Date().toISOString().slice(0,10);
    const upcoming=events.filter(e=>e.end_date>=now).sort((a,b)=>a.start_date.localeCompare(b.start_date));
    if(!upcoming.length) return '<p>No upcoming events</p>';
    // Issue #1: Use esc() for all user data: title, start_date, end_date, category_name, description
    return upcoming.map(e=>`<div class="agenda-item" data-id="${esc(String(e.id))}"><div><strong>${esc(e.title)}</strong><div><small>${esc(e.start_date)} &rarr; ${esc(e.end_date)}</small> <span style="background:${esc(e.category_colour)};color:#fff;border-radius:5px;padding:2px 6px;font-size:.75rem;">${esc(e.category_name)}</span></div><p>${esc(e.description)}</p></div></div>`).join('');
}

function attachEventHandlers(){document.querySelectorAll('[data-nav]').forEach(b=>b.onclick=()=>{ if(b.dataset.nav==='prev') state.displayDate.setMonth(state.displayDate.getMonth()-1); else state.displayDate.setMonth(state.displayDate.getMonth()+1); render(); }); document.querySelectorAll('[data-day]').forEach(c=>{c.onclick=()=>{const day=c.dataset.day; const ev=filterEvents().filter(e=>e.start_date<=day && e.end_date>=day); showModal(day,ev);};}); document.querySelectorAll('[data-id]').forEach(c=>{c.onclick=()=>{const e=state.events.find(x=>x.id==c.dataset.id); showModal(e.title,[e]);};}); }

function showModal(title,events){
    // Issue #1: Use esc() for title and all event data in modal
    elements.modalDetails.innerHTML=`<h3>${esc(title)}</h3>` + events.map(e=>`<div><strong>${esc(e.title)}</strong><div>${esc(e.start_date)} - ${esc(e.end_date)}</div><div>${esc(e.description)}</div></div>`).join('');
    elements.detailModal.classList.remove('hidden');
    // Slide the panel in from the right
    requestAnimationFrame(()=>elements.detailPanel.classList.remove('translate-x-full'));
}

state.search=''; elements.searchInput.addEventListener('input', ()=>{state.search=elements.searchInput.value.toLowerCase(); render();}); elements.todayBtn.addEventListener('click', ()=>{state.displayDate=new Date(); render();}); elements.closeModal.addEventListener('click', ()=>{elements.detailPanel.classList.add('translate-x-full'); elements.detailModal.classList.add('hidden');});
[...document.querySelectorAll('[data-view]')].forEach(btn=>btn.addEventListener('click',(e)=>{state.view=e.target.dataset.view; document.querySelectorAll('[data-view]').forEach(b=>b.classList.remove('active')); e.target.classList.add('active'); render();}));
loadData();
