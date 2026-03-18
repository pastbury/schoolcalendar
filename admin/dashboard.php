<?php
require_once __DIR__ . '/../includes/helpers.php';
// Issue #4: Secure cookie params before session_start
session_set_cookie_params(['httponly' => true, 'samesite' => 'Strict']);
session_start();
// Issue #17: Security headers
send_security_headers();
if (empty($_SESSION['admin_user_id'])) { header('Location: /admin/login.php'); exit; }
// Issue #3: Ensure CSRF token exists for this page
if (empty($_SESSION['csrf_token'])) {
    $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
}
$csrf = htmlspecialchars($_SESSION['csrf_token'], ENT_QUOTES, 'UTF-8');
?><!doctype html>
<html lang="en"><head><meta charset="UTF-8"><meta name="viewport" content="width=device-width, initial-scale=1.0"><title>Admin Dashboard</title><link rel="stylesheet" href="/assets/css/style.css"></head><body>
<div class="admin-shell"><header class="topbar"><div><strong>School Calendar Admin</strong></div><div><a href="/index.php" class="btn">Public</a><a href="/admin/logout.php" class="btn">Logout</a></div></header>
<main class="admin-grid"><section><h2>Categories</h2><div id="categoryList"></div><button id="addCategory" class="btn">Add Category</button></section><section><h2>Events</h2><div id="eventList"></div><button id="addEvent" class="btn">Add Event</button><div class="row"><button id="exportCsv" class="btn">Export CSV</button><label class="btn">Import CSV<input id="csvImport" type="file" accept=".csv" style="display:none"></label></div></section></main>
<div id="message" class="info"></div></div>
<?php /* Issue #3: Expose CSRF token as a JS variable */ ?>
<script>const CSRF_TOKEN = '<?= $csrf ?>';</script>
<script>
// Issue #2: XSS - esc() helper to HTML-encode user data before inserting into innerHTML
function esc(s){const d=document.createElement('div');d.textContent=s??'';return d.innerHTML;}
// Issue #3: All mutating API calls include X-CSRF-Token header
const api = {
    getCategories: ()=>fetch('/api/admin/categories.php', {headers:{'X-CSRF-Token':CSRF_TOKEN}}).then(r=>r.json()),
    getEvents: ()=>fetch('/api/admin/events.php', {headers:{'X-CSRF-Token':CSRF_TOKEN}}).then(r=>r.json()),
    deleteCategory: id=>fetch('/api/admin/categories.php?id='+encodeURIComponent(id),{method:'DELETE',headers:{'X-CSRF-Token':CSRF_TOKEN}}).then(r=>r.json()),
    deleteEvent: id=>fetch('/api/admin/events.php?id='+encodeURIComponent(id),{method:'DELETE',headers:{'X-CSRF-Token':CSRF_TOKEN}}).then(r=>r.json())
};
async function refresh(){
    const cat=await api.getCategories();
    const ev=await api.getEvents();
    if(cat.success){
        // Issue #2: Use esc() for c.name and c.slug to prevent XSS
        const html=cat.data.map(c=>`<div class="item"><strong>${esc(c.name)}</strong> (${esc(c.slug)}) <button data-id="${esc(String(c.id))}" data-type="cat-del">Delete</button></div>`).join('');
        document.getElementById('categoryList').innerHTML=html;
    }
    if(ev.success){
        // Issue #2: Use esc() for e.title and e.start_date to prevent XSS
        document.getElementById('eventList').innerHTML=ev.data.map(e=>`<div class="item"><strong>${esc(e.title)}</strong> ${esc(e.start_date)} <button data-id="${esc(String(e.id))}" data-type="event-del">Delete</button></div>`).join('');
    }
}
refresh();
document.getElementById('categoryList').addEventListener('click', async e=>{if(e.target.dataset.type==='cat-del'){await api.deleteCategory(e.target.dataset.id); refresh();}});
document.getElementById('eventList').addEventListener('click', async e=>{if(e.target.dataset.type==='event-del'){await api.deleteEvent(e.target.dataset.id); refresh();}});
document.getElementById('addCategory').addEventListener('click', async ()=>{
    const name=prompt('Name'); if(!name) return;
    const slug=prompt('Slug',name.toLowerCase().replace(/\s+/g,'-'));
    const res=await fetch('/api/admin/categories.php',{method:'POST',headers:{'Content-Type':'application/json','X-CSRF-Token':CSRF_TOKEN},body:JSON.stringify({name,slug})});
    const data=await res.json(); if(data.success){refresh();}
});
document.getElementById('addEvent').addEventListener('click', async ()=>{
    const title=prompt('Event title'); if(!title) return;
    const date=prompt('Start date (YYYY-MM-DD)'); if(!date) return;
    const catId=prompt('Category ID (from categories)'); if(!catId) return;
    const res=await fetch('/api/admin/events.php',{method:'POST',headers:{'Content-Type':'application/json','X-CSRF-Token':CSRF_TOKEN},body:JSON.stringify({title,short_title:title,start_date:date,end_date:date,all_day:1,category_id:catId,display_type:'single_day',visibility:'public'})});
    const data=await res.json(); if(data.success){refresh();}
});
document.getElementById('exportCsv').addEventListener('click', ()=>{location.href='/api/admin/export.php';});
document.getElementById('csvImport').addEventListener('change', async (e)=>{
    const f=e.target.files[0]; if(!f) return;
    const fd=new FormData(); fd.append('csv_file', f);
    const res=await fetch('/api/admin/import.php', {method:'POST', headers:{'X-CSRF-Token':CSRF_TOKEN}, body: fd});
    const data=await res.json();
    // Issue #2: Use textContent rather than innerHTML for user-visible message
    document.getElementById('message').textContent = data.success ? 'Imported '+data.inserted+' rows' : 'Import error: '+(data.error||'');
    refresh();
});
</script>
</body></html>
