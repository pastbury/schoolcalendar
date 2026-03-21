<?php
require_once __DIR__ . '/../includes/helpers.php';
require_once __DIR__ . '/../includes/auth.php';
send_security_headers();
require_admin();
$csrf = htmlspecialchars($_SESSION['csrf_token'], ENT_QUOTES, 'UTF-8');
?><!doctype html>
<html lang="en" class="h-full">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1.0">
  <title>Admin Dashboard · School Calendar</title>
  <script src="https://cdn.tailwindcss.com/3.4.17"></script>
  <script src="https://cdn.jsdelivr.net/npm/lucide@0.263.0/dist/umd/lucide.min.js"></script>
  <link rel="preconnect" href="https://fonts.googleapis.com">
  <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
  <link href="https://fonts.googleapis.com/css2?family=Plus+Jakarta+Sans:wght@400;500;600;700&display=swap" rel="stylesheet">
  <link href="https://cdn.jsdelivr.net/npm/quill@2.0.3/dist/quill.snow.css" rel="stylesheet">
  <style>
    body { font-family: 'Plus Jakarta Sans', sans-serif; }
    .tab-btn.active { border-color: #4f46e5; color: #4f46e5; }
    .tab-btn { border-bottom: 2px solid transparent; }
    .section { display: none; }
    .section.active { display: block; }
    /* Quill editor styling */
    .ql-toolbar.ql-snow { border: 1px solid #e2e8f0; border-bottom: none; border-radius: .75rem .75rem 0 0; background: #f8fafc; padding: 6px 8px; }
    .ql-container.ql-snow { border: 1px solid #e2e8f0; border-radius: 0 0 .75rem .75rem; background: #f8fafc; font-size: .875rem; font-family: 'Plus Jakarta Sans', sans-serif; }
    .ql-editor { min-height: 100px; padding: .75rem 1rem; }
    .ql-editor.ql-blank::before { color: #94a3b8; font-style: normal; }
    .ql-toolbar .ql-stroke { stroke: #475569; }
    .ql-toolbar .ql-fill { fill: #475569; }
    .ql-toolbar button:hover .ql-stroke, .ql-toolbar button.ql-active .ql-stroke { stroke: #4f46e5; }
    .ql-toolbar button:hover .ql-fill, .ql-toolbar button.ql-active .ql-fill { fill: #4f46e5; }
  </style>
</head>
<body class="h-full bg-slate-50 text-slate-900">

<!-- Header -->
<header class="bg-white border-b border-slate-200 px-6 py-4 flex items-center justify-between sticky top-0 z-10">
  <div class="flex items-center gap-3">
    <div class="w-8 h-8 bg-indigo-600 rounded-lg flex items-center justify-center">
      <i data-lucide="calendar" class="w-4 h-4 text-white"></i>
    </div>
    <div>
      <h1 class="text-base font-bold text-slate-900 leading-none">School Calendar</h1>
      <p class="text-xs text-slate-400 mt-0.5">Admin Dashboard</p>
    </div>
  </div>
  <div class="flex items-center gap-2">
    <a href="/index.php" class="flex items-center gap-1.5 px-3 py-2 text-sm font-medium text-slate-600 hover:text-indigo-600 hover:bg-slate-50 rounded-lg transition-colors">
      <i data-lucide="external-link" class="w-4 h-4"></i> View Calendar
    </a>
    <a href="/admin/logout.php" class="flex items-center gap-1.5 px-3 py-2 text-sm font-medium text-slate-600 hover:text-red-600 hover:bg-red-50 rounded-lg transition-colors">
      <i data-lucide="log-out" class="w-4 h-4"></i> Logout
    </a>
  </div>
</header>

<!-- Main -->
<div class="max-w-5xl mx-auto px-6 py-8">

  <!-- Tabs -->
  <div class="flex gap-6 border-b border-slate-200 mb-8">
    <button class="tab-btn active pb-4 text-sm font-semibold transition-colors" data-tab="events">Events</button>
    <button class="tab-btn pb-4 text-sm font-medium text-slate-500 hover:text-slate-700 transition-colors" data-tab="categories">Categories</button>
    <button class="tab-btn pb-4 text-sm font-medium text-slate-500 hover:text-slate-700 transition-colors" data-tab="tools">Import / Export</button>
    <button class="tab-btn pb-4 text-sm font-medium text-slate-500 hover:text-slate-700 transition-colors" data-tab="account">Account</button>
  </div>

  <!-- Events tab -->
  <div id="section-events" class="section active">
    <div class="flex items-center justify-between mb-6">
      <h2 class="text-lg font-bold">Events</h2>
      <button id="btn-add-event" class="flex items-center gap-2 px-4 py-2 bg-indigo-600 hover:bg-indigo-700 text-white text-sm font-semibold rounded-xl shadow-sm transition-colors">
        <i data-lucide="plus" class="w-4 h-4"></i> Add Event
      </button>
    </div>
    <div id="event-list" class="space-y-3"></div>
  </div>

  <!-- Categories tab -->
  <div id="section-categories" class="section">
    <div class="flex items-center justify-between mb-6">
      <h2 class="text-lg font-bold">Categories</h2>
      <button id="btn-add-cat" class="flex items-center gap-2 px-4 py-2 bg-indigo-600 hover:bg-indigo-700 text-white text-sm font-semibold rounded-xl shadow-sm transition-colors">
        <i data-lucide="plus" class="w-4 h-4"></i> Add Category
      </button>
    </div>
    <div id="cat-list" class="grid grid-cols-1 md:grid-cols-2 lg:grid-cols-3 gap-4"></div>
  </div>

  <!-- Tools tab -->
  <div id="section-tools" class="section">
    <h2 class="text-lg font-bold mb-6">Import / Export</h2>
    <div class="grid grid-cols-1 md:grid-cols-2 gap-6">
      <div class="bg-white rounded-2xl border border-slate-200 p-6">
        <div class="flex items-center gap-3 mb-4">
          <div class="w-9 h-9 bg-indigo-50 rounded-xl flex items-center justify-center">
            <i data-lucide="upload" class="w-5 h-5 text-indigo-600"></i>
          </div>
          <h3 class="font-bold">Import CSV</h3>
        </div>
        <p class="text-sm text-slate-500 mb-4">Upload a CSV file to bulk-import events. Download the template for the correct column format.</p>
        <a href="/csv-template.csv" class="text-xs text-indigo-600 hover:underline font-medium block mb-4">Download CSV template →</a>
        <input type="file" id="csv-input" accept=".csv"
          class="block w-full text-sm text-slate-500 mb-4 file:mr-4 file:py-2 file:px-4 file:rounded-full file:border-0 file:text-sm file:font-semibold file:bg-indigo-50 file:text-indigo-700 hover:file:bg-indigo-100 cursor-pointer">
        <button id="btn-import" class="w-full py-2.5 bg-slate-900 hover:bg-slate-700 text-white text-sm font-semibold rounded-xl transition-colors">
          Process Import
        </button>
        <div id="import-result" class="hidden mt-3 text-sm rounded-xl px-4 py-3"></div>
      </div>
      <div class="bg-white rounded-2xl border border-slate-200 p-6">
        <div class="flex items-center gap-3 mb-4">
          <div class="w-9 h-9 bg-emerald-50 rounded-xl flex items-center justify-center">
            <i data-lucide="download" class="w-5 h-5 text-emerald-600"></i>
          </div>
          <h3 class="font-bold">Export CSV</h3>
        </div>
        <p class="text-sm text-slate-500 mb-6">Download all events as a CSV file for backup or bulk editing.</p>
        <button id="btn-export" class="w-full py-2.5 bg-white hover:bg-slate-50 border border-slate-300 text-slate-700 text-sm font-semibold rounded-xl transition-colors">
          Download CSV
        </button>
      </div>
    </div>
  </div>

  <!-- Account tab -->
  <div id="section-account" class="section">
    <h2 class="text-lg font-bold mb-6">Account</h2>
    <div class="max-w-md">
      <div class="bg-white rounded-2xl border border-slate-200 p-6">
        <div class="flex items-center gap-3 mb-6">
          <div class="w-9 h-9 bg-indigo-50 rounded-xl flex items-center justify-center">
            <i data-lucide="lock" class="w-5 h-5 text-indigo-600"></i>
          </div>
          <h3 class="font-bold">Change Password</h3>
        </div>
        <div class="space-y-4">
          <div>
            <label class="block text-xs font-bold text-slate-400 uppercase tracking-wider mb-2">Current Password</label>
            <input id="pw-current" type="password" autocomplete="current-password"
              class="w-full px-4 py-3 bg-slate-50 border border-slate-200 rounded-xl text-sm focus:outline-none focus:ring-2 focus:ring-indigo-500">
          </div>
          <div>
            <label class="block text-xs font-bold text-slate-400 uppercase tracking-wider mb-2">New Password</label>
            <input id="pw-new" type="password" autocomplete="new-password"
              class="w-full px-4 py-3 bg-slate-50 border border-slate-200 rounded-xl text-sm focus:outline-none focus:ring-2 focus:ring-indigo-500">
          </div>
          <div>
            <label class="block text-xs font-bold text-slate-400 uppercase tracking-wider mb-2">Confirm New Password</label>
            <input id="pw-confirm" type="password" autocomplete="new-password"
              class="w-full px-4 py-3 bg-slate-50 border border-slate-200 rounded-xl text-sm focus:outline-none focus:ring-2 focus:ring-indigo-500">
          </div>
          <div id="pw-error" class="hidden text-sm text-red-600 bg-red-50 border border-red-200 rounded-xl px-4 py-3"></div>
          <button id="btn-change-pw" class="w-full py-3 bg-indigo-600 hover:bg-indigo-700 text-white font-bold rounded-xl shadow-md transition-colors">
            Update Password
          </button>
        </div>
      </div>
    </div>
  </div>

</div>

<!-- Event modal -->
<div id="event-modal" class="fixed inset-0 z-50 hidden flex items-center justify-center p-4">
  <div class="absolute inset-0 bg-black/40 backdrop-blur-sm" id="event-modal-overlay"></div>
  <div class="relative bg-white w-full max-w-lg rounded-2xl shadow-2xl flex flex-col overflow-hidden max-h-[90vh]">
    <div class="p-6 border-b border-slate-100 flex items-center justify-between sticky top-0 bg-white">
      <h3 id="event-modal-title" class="text-lg font-bold">Add Event</h3>
      <button id="close-event-modal" class="p-2 hover:bg-slate-100 rounded-full transition-colors">
        <i data-lucide="x" class="w-5 h-5"></i>
      </button>
    </div>
    <div class="overflow-y-auto p-6 space-y-5">
      <input type="hidden" id="ev-id">
      <div>
        <label class="block text-xs font-bold text-slate-400 uppercase tracking-wider mb-2">Title *</label>
        <input id="ev-title" type="text" class="w-full px-4 py-3 bg-slate-50 border border-slate-200 rounded-xl text-sm focus:outline-none focus:ring-2 focus:ring-indigo-500">
      </div>
      <div>
        <label class="block text-xs font-bold text-slate-400 uppercase tracking-wider mb-2">Short Title</label>
        <input id="ev-short" type="text" class="w-full px-4 py-3 bg-slate-50 border border-slate-200 rounded-xl text-sm focus:outline-none focus:ring-2 focus:ring-indigo-500" placeholder="For compact calendar display">
      </div>
      <div class="grid grid-cols-2 gap-4">
        <div>
          <label class="block text-xs font-bold text-slate-400 uppercase tracking-wider mb-2">Start Date *</label>
          <input id="ev-start" type="date" class="w-full px-4 py-3 bg-slate-50 border border-slate-200 rounded-xl text-sm focus:outline-none focus:ring-2 focus:ring-indigo-500">
        </div>
        <div>
          <label class="block text-xs font-bold text-slate-400 uppercase tracking-wider mb-2">End Date *</label>
          <input id="ev-end" type="date" class="w-full px-4 py-3 bg-slate-50 border border-slate-200 rounded-xl text-sm focus:outline-none focus:ring-2 focus:ring-indigo-500">
        </div>
      </div>
      <div>
        <label class="block text-xs font-bold text-slate-400 uppercase tracking-wider mb-2">Category *</label>
        <select id="ev-cat" class="w-full px-4 py-3 bg-slate-50 border border-slate-200 rounded-xl text-sm focus:outline-none focus:ring-2 focus:ring-indigo-500"></select>
      </div>
      <div class="grid grid-cols-2 gap-4">
        <div>
          <label class="block text-xs font-bold text-slate-400 uppercase tracking-wider mb-2">Display Type</label>
          <select id="ev-display" class="w-full px-4 py-3 bg-slate-50 border border-slate-200 rounded-xl text-sm focus:outline-none focus:ring-2 focus:ring-indigo-500">
            <option value="single_day">Single Day</option>
            <option value="date_range">Date Range</option>
            <option value="recurring_annual">Recurring Annual</option>
          </select>
        </div>
        <div>
          <label class="block text-xs font-bold text-slate-400 uppercase tracking-wider mb-2">Visibility</label>
          <select id="ev-vis" class="w-full px-4 py-3 bg-slate-50 border border-slate-200 rounded-xl text-sm focus:outline-none focus:ring-2 focus:ring-indigo-500">
            <option value="public">Public</option>
            <option value="private">Private</option>
          </select>
        </div>
      </div>
      <div>
        <label class="block text-xs font-bold text-slate-400 uppercase tracking-wider mb-2">Description</label>
        <div id="ev-desc-editor"></div>
      </div>
      <div class="flex items-center gap-6">
        <label class="flex items-center gap-2 text-sm font-medium cursor-pointer">
          <input id="ev-featured" type="checkbox" class="w-4 h-4 accent-indigo-600"> Featured
        </label>
        <label class="flex items-center gap-2 text-sm font-medium cursor-pointer">
          <input id="ev-active" type="checkbox" class="w-4 h-4 accent-indigo-600" checked> Active
        </label>
      </div>
    </div>
    <div class="p-6 bg-slate-50 border-t border-slate-100 flex gap-3">
      <button id="btn-save-event" class="flex-1 py-3 bg-indigo-600 hover:bg-indigo-700 text-white font-bold rounded-xl shadow-md transition-colors">Save Event</button>
      <button id="btn-delete-event" class="hidden px-6 py-3 bg-red-50 hover:bg-red-100 text-red-600 font-bold rounded-xl border border-red-200 transition-colors">Delete</button>
    </div>
  </div>
</div>

<!-- Category modal -->
<div id="cat-modal" class="fixed inset-0 z-50 hidden flex items-center justify-center p-4">
  <div class="absolute inset-0 bg-black/40 backdrop-blur-sm" id="cat-modal-overlay"></div>
  <div class="relative bg-white w-full max-w-md rounded-2xl shadow-2xl flex flex-col overflow-hidden">
    <div class="p-6 border-b border-slate-100 flex items-center justify-between">
      <h3 id="cat-modal-title" class="text-lg font-bold">Add Category</h3>
      <button id="close-cat-modal" class="p-2 hover:bg-slate-100 rounded-full transition-colors">
        <i data-lucide="x" class="w-5 h-5"></i>
      </button>
    </div>
    <div class="p-6 space-y-5">
      <input type="hidden" id="cat-id">
      <div>
        <label class="block text-xs font-bold text-slate-400 uppercase tracking-wider mb-2">Name *</label>
        <input id="cat-name" type="text" class="w-full px-4 py-3 bg-slate-50 border border-slate-200 rounded-xl text-sm focus:outline-none focus:ring-2 focus:ring-indigo-500">
      </div>
      <div>
        <label class="block text-xs font-bold text-slate-400 uppercase tracking-wider mb-2">Slug *</label>
        <input id="cat-slug" type="text" class="w-full px-4 py-3 bg-slate-50 border border-slate-200 rounded-xl text-sm focus:outline-none focus:ring-2 focus:ring-indigo-500 font-mono" placeholder="e.g. school-holidays">
      </div>
      <div>
        <label class="block text-xs font-bold text-slate-400 uppercase tracking-wider mb-2">Colour</label>
        <div class="flex gap-3">
          <input id="cat-colour-pick" type="color" value="#6366f1" class="w-14 h-12 rounded-xl border border-slate-200 cursor-pointer p-1">
          <input id="cat-colour-hex" type="text" value="#6366f1" class="flex-1 px-4 py-3 bg-slate-50 border border-slate-200 rounded-xl text-sm font-mono focus:outline-none focus:ring-2 focus:ring-indigo-500">
        </div>
      </div>
      <div>
        <label class="block text-xs font-bold text-slate-400 uppercase tracking-wider mb-2">Description</label>
        <textarea id="cat-desc" rows="2" class="w-full px-4 py-3 bg-slate-50 border border-slate-200 rounded-xl text-sm focus:outline-none focus:ring-2 focus:ring-indigo-500 resize-none"></textarea>
      </div>
      <div class="flex items-center gap-6">
        <label class="flex items-center gap-2 text-sm font-medium cursor-pointer">
          <input id="cat-visible" type="checkbox" class="w-4 h-4 accent-indigo-600"> Visible by default
        </label>
        <label class="flex items-center gap-2 text-sm font-medium cursor-pointer">
          <input id="cat-active" type="checkbox" class="w-4 h-4 accent-indigo-600" checked> Active
        </label>
      </div>
    </div>
    <div class="p-6 bg-slate-50 border-t border-slate-100 flex gap-3">
      <button id="btn-save-cat" class="flex-1 py-3 bg-indigo-600 hover:bg-indigo-700 text-white font-bold rounded-xl shadow-md transition-colors">Save Category</button>
      <button id="btn-delete-cat" class="hidden px-6 py-3 bg-red-50 hover:bg-red-100 text-red-600 font-bold rounded-xl border border-red-200 transition-colors">Delete</button>
    </div>
  </div>
</div>

<!-- Toast -->
<div id="toast" class="fixed bottom-8 left-1/2 -translate-x-1/2 z-[200] px-6 py-3 bg-slate-900 text-white text-sm font-medium rounded-full shadow-2xl flex items-center gap-3 transform transition-all translate-y-24 opacity-0 pointer-events-none">
  <i data-lucide="check-circle" class="w-4 h-4 text-emerald-400"></i>
  <span id="toast-msg"></span>
</div>

<script src="https://cdn.jsdelivr.net/npm/quill@2.0.3/dist/quill.js"></script>
<script>const CSRF_TOKEN = '<?= $csrf ?>';</script>
<script>
// Issue #2: XSS helper
function esc(s){const d=document.createElement('div');d.textContent=s??'';return d.innerHTML;}

let categories=[], events=[];

// ── API ──────────────────────────────────────────────────────────────────────
const api={
  get: url=>fetch(url,{headers:{'X-CSRF-Token':CSRF_TOKEN}}).then(r=>r.json()),
  post: (url,body)=>fetch(url,{method:'POST',headers:{'Content-Type':'application/json','X-CSRF-Token':CSRF_TOKEN},body:JSON.stringify(body)}).then(r=>r.json()),
  put: (url,body)=>fetch(url,{method:'PUT',headers:{'Content-Type':'application/json','X-CSRF-Token':CSRF_TOKEN},body:JSON.stringify(body)}).then(r=>r.json()),
  del: url=>fetch(url,{method:'DELETE',headers:{'X-CSRF-Token':CSRF_TOKEN}}).then(r=>r.json()),
};

// ── Toast ────────────────────────────────────────────────────────────────────
let toastTimer;
function toast(msg, error=false){
  const el=document.getElementById('toast');
  const ico=el.querySelector('i');
  document.getElementById('toast-msg').textContent=msg;
  ico.setAttribute('data-lucide', error?'alert-circle':'check-circle');
  ico.className='w-4 h-4 '+(error?'text-red-400':'text-emerald-400');
  lucide.createIcons();
  el.classList.remove('translate-y-24','opacity-0');
  clearTimeout(toastTimer);
  toastTimer=setTimeout(()=>el.classList.add('translate-y-24','opacity-0'),3000);
}

// ── Tabs ─────────────────────────────────────────────────────────────────────
document.querySelectorAll('.tab-btn').forEach(btn=>{
  btn.addEventListener('click',()=>{
    document.querySelectorAll('.tab-btn').forEach(b=>{b.classList.remove('active'); b.classList.add('text-slate-500');});
    document.querySelectorAll('.section').forEach(s=>s.classList.remove('active'));
    btn.classList.add('active'); btn.classList.remove('text-slate-500');
    document.getElementById('section-'+btn.dataset.tab).classList.add('active');
  });
});

// ── Load data ────────────────────────────────────────────────────────────────
async function loadAll(){
  const [cr,er]=await Promise.all([api.get('/api/admin/categories.php'),api.get('/api/admin/events.php')]);
  if(cr.success) categories=cr.data;
  if(er.success) events=er.data;
  renderEvents(); renderCategories();
}

// ── Events list ──────────────────────────────────────────────────────────────
function renderEvents(){
  const el=document.getElementById('event-list');
  if(!events.length){el.innerHTML='<p class="text-slate-400 text-sm">No events yet.</p>'; return;}
  el.innerHTML=events.map(e=>{
    const cat=categories.find(c=>c.id==e.category_id);
    const dot=cat?`<span style="background:${esc(cat.colour)}" class="inline-block w-2.5 h-2.5 rounded-full flex-shrink-0"></span>`:'';
    const vis=e.visibility==='private'?'<span class="text-xs bg-amber-100 text-amber-700 font-semibold px-2 py-0.5 rounded-full">Private</span>':'';
    return `<div class="bg-white border border-slate-200 rounded-xl px-5 py-4 flex items-center gap-4">
      ${dot}
      <div class="flex-1 min-w-0">
        <div class="flex items-center gap-2 flex-wrap">
          <span class="font-semibold text-sm text-slate-900">${esc(e.title)}</span>
          ${vis}
          ${e.is_active==0?'<span class="text-xs bg-slate-100 text-slate-500 font-semibold px-2 py-0.5 rounded-full">Inactive</span>':''}
        </div>
        <div class="text-xs text-slate-400 mt-0.5">${esc(e.start_date)}${e.end_date!==e.start_date?' → '+esc(e.end_date):''} ${cat?'· '+esc(cat.name):''}</div>
      </div>
      <button class="p-2 text-slate-400 hover:text-indigo-600 hover:bg-indigo-50 rounded-lg transition-colors" data-edit-event="${esc(String(e.id))}">
        <svg xmlns="http://www.w3.org/2000/svg" class="w-4 h-4 pointer-events-none" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2"><path d="M11 4H4a2 2 0 00-2 2v14a2 2 0 002 2h14a2 2 0 002-2v-7"/><path d="M18.5 2.5a2.121 2.121 0 013 3L12 15l-4 1 1-4 9.5-9.5z"/></svg>
      </button>
    </div>`;
  }).join('');
}

// ── Categories list ──────────────────────────────────────────────────────────
function renderCategories(){
  const el=document.getElementById('cat-list');
  if(!categories.length){el.innerHTML='<p class="text-slate-400 text-sm">No categories yet.</p>'; return;}
  el.innerHTML=categories.map(c=>{
    const inactive = c.is_active==0 ? '<span class="text-xs bg-slate-100 text-slate-500 font-semibold px-2 py-0.5 rounded-full">Inactive</span>' : '';
    const visible  = c.visible_by_default==1 ? '<span class="text-xs bg-indigo-50 text-indigo-600 font-semibold px-2 py-0.5 rounded-full">Visible by default</span>' : '';
    return `<div class="bg-white border border-slate-200 rounded-xl p-5 flex items-start gap-4">
      <div class="w-10 h-10 rounded-xl flex-shrink-0" style="background:${esc(c.colour)}"></div>
      <div class="flex-1 min-w-0">
        <div class="font-semibold text-sm text-slate-900">${esc(c.name)}</div>
        <div class="text-xs text-slate-400 font-mono mt-0.5">${esc(c.slug)}</div>
        ${c.description?`<div class="text-xs text-slate-500 mt-1 truncate">${esc(c.description)}</div>`:''}
        ${(inactive||visible)?`<div class="flex flex-wrap gap-1.5 mt-2">${inactive}${visible}</div>`:''}
      </div>
      <button class="p-2 text-slate-400 hover:text-indigo-600 hover:bg-indigo-50 rounded-lg transition-colors flex-shrink-0" data-edit-cat="${esc(String(c.id))}">
        <svg xmlns="http://www.w3.org/2000/svg" class="w-4 h-4 pointer-events-none" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2"><path d="M11 4H4a2 2 0 00-2 2v14a2 2 0 002 2h14a2 2 0 002-2v-7"/><path d="M18.5 2.5a2.121 2.121 0 013 3L12 15l-4 1 1-4 9.5-9.5z"/></svg>
      </button>
    </div>`;
  }).join('');
}

// ── Event modal ──────────────────────────────────────────────────────────────
function populateCatSelect(selectedId){
  const sel=document.getElementById('ev-cat');
  sel.innerHTML=categories.map(c=>`<option value="${esc(String(c.id))}" ${c.id==selectedId?'selected':''}>${esc(c.name)}</option>`).join('');
}

function openEventModal(ev=null){
  document.getElementById('ev-id').value=ev?ev.id:'';
  document.getElementById('ev-title').value=ev?ev.title:'';
  document.getElementById('ev-short').value=ev?ev.short_title||'':'';
  document.getElementById('ev-start').value=ev?ev.start_date:'';
  document.getElementById('ev-end').value=ev?ev.end_date:'';
  quill.root.innerHTML=ev?ev.description||'':'';
  document.getElementById('ev-display').value=ev?ev.display_type:'single_day';
  document.getElementById('ev-vis').value=ev?ev.visibility:'public';
  document.getElementById('ev-featured').checked=ev?ev.is_featured==1:false;
  document.getElementById('ev-active').checked=ev?ev.is_active==1:true;
  document.getElementById('event-modal-title').textContent=ev?'Edit Event':'Add Event';
  document.getElementById('btn-delete-event').classList.toggle('hidden',!ev);
  populateCatSelect(ev?ev.category_id:null);
  document.getElementById('event-modal').classList.remove('hidden');
}

function closeEventModal(){document.getElementById('event-modal').classList.add('hidden');}

document.getElementById('btn-add-event').addEventListener('click',()=>openEventModal());
document.getElementById('close-event-modal').addEventListener('click',closeEventModal);
document.getElementById('event-modal-overlay').addEventListener('click',closeEventModal);

document.getElementById('event-list').addEventListener('click',e=>{
  const id=e.target.closest('[data-edit-event]')?.dataset.editEvent;
  if(id){const ev=events.find(x=>x.id==id); if(ev) openEventModal(ev);}
});

document.getElementById('btn-save-event').addEventListener('click',async()=>{
  const id=document.getElementById('ev-id').value;
  const body={
    title:document.getElementById('ev-title').value.trim(),
    short_title:document.getElementById('ev-short').value.trim(),
    start_date:document.getElementById('ev-start').value,
    end_date:document.getElementById('ev-end').value,
    category_id:document.getElementById('ev-cat').value,
    display_type:document.getElementById('ev-display').value,
    visibility:document.getElementById('ev-vis').value,
    description:(quill.root.innerHTML==='<p><br></p>'?'':quill.root.innerHTML),
    is_featured:document.getElementById('ev-featured').checked?1:0,
    is_active:document.getElementById('ev-active').checked?1:0,
    all_day:1,
  };
  if(!body.title||!body.start_date||!body.end_date){toast('Title and dates are required',true); return;}
  const res=id?await api.put('/api/admin/events.php?id='+encodeURIComponent(id),body):await api.post('/api/admin/events.php',body);
  if(res.success){closeEventModal(); await loadAll(); toast(id?'Event updated':'Event created');}
  else toast(res.error||'Save failed',true);
});

document.getElementById('btn-delete-event').addEventListener('click',async()=>{
  const id=document.getElementById('ev-id').value;
  if(!id||!confirm('Delete this event? This cannot be undone.')) return;
  const res=await api.del('/api/admin/events.php?id='+encodeURIComponent(id));
  if(res.success){closeEventModal(); await loadAll(); toast('Event deleted');}
  else toast(res.error||'Delete failed',true);
});

// ── Category modal ───────────────────────────────────────────────────────────
function openCatModal(cat=null){
  document.getElementById('cat-id').value=cat?cat.id:'';
  document.getElementById('cat-name').value=cat?cat.name:'';
  document.getElementById('cat-slug').value=cat?cat.slug:'';
  const colour=cat?cat.colour:'#6366f1';
  document.getElementById('cat-colour-pick').value=colour;
  document.getElementById('cat-colour-hex').value=colour;
  document.getElementById('cat-desc').value=cat?cat.description||'':'';
  document.getElementById('cat-visible').checked=cat?cat.visible_by_default==1:false;
  document.getElementById('cat-active').checked=cat?cat.is_active==1:true;
  document.getElementById('cat-modal-title').textContent=cat?'Edit Category':'Add Category';
  document.getElementById('btn-delete-cat').classList.toggle('hidden',!cat);
  document.getElementById('cat-modal').classList.remove('hidden');
}

function closeCatModal(){document.getElementById('cat-modal').classList.add('hidden');}

document.getElementById('btn-add-cat').addEventListener('click',()=>openCatModal());
document.getElementById('close-cat-modal').addEventListener('click',closeCatModal);
document.getElementById('cat-modal-overlay').addEventListener('click',closeCatModal);

document.getElementById('cat-list').addEventListener('click',e=>{
  const id=e.target.closest('[data-edit-cat]')?.dataset.editCat;
  if(id){const cat=categories.find(x=>x.id==id); if(cat) openCatModal(cat);}
});

// Auto-generate slug from name
document.getElementById('cat-name').addEventListener('input',e=>{
  if(!document.getElementById('cat-id').value){
    document.getElementById('cat-slug').value=e.target.value.toLowerCase().trim().replace(/[^a-z0-9]+/g,'-').replace(/^-|-$/g,'');
  }
});

// Sync colour picker ↔ hex input
document.getElementById('cat-colour-pick').addEventListener('input',e=>{document.getElementById('cat-colour-hex').value=e.target.value;});
document.getElementById('cat-colour-hex').addEventListener('input',e=>{
  if(/^#[0-9A-Fa-f]{6}$/.test(e.target.value)) document.getElementById('cat-colour-pick').value=e.target.value;
});

document.getElementById('btn-save-cat').addEventListener('click',async()=>{
  const id=document.getElementById('cat-id').value;
  const body={
    name:document.getElementById('cat-name').value.trim(),
    slug:document.getElementById('cat-slug').value.trim(),
    colour:document.getElementById('cat-colour-hex').value.trim(),
    description:document.getElementById('cat-desc').value.trim(),
    visible_by_default:document.getElementById('cat-visible').checked?1:0,
    is_active:document.getElementById('cat-active').checked?1:0,
  };
  if(!body.name||!body.slug){toast('Name and slug are required',true); return;}
  const res=id?await api.put('/api/admin/categories.php?id='+encodeURIComponent(id),body):await api.post('/api/admin/categories.php',body);
  if(res.success){closeCatModal(); await loadAll(); toast(id?'Category updated':'Category created');}
  else toast(res.error||'Save failed',true);
});

document.getElementById('btn-delete-cat').addEventListener('click',async()=>{
  const id=document.getElementById('cat-id').value;
  if(!id||!confirm('Delete this category? All its events will also be deleted.')) return;
  const res=await api.del('/api/admin/categories.php?id='+encodeURIComponent(id));
  if(res.success){closeCatModal(); await loadAll(); toast('Category deleted');}
  else toast(res.error||'Delete failed',true);
});

// ── Import / Export ──────────────────────────────────────────────────────────
document.getElementById('btn-export').addEventListener('click',()=>{location.href='/api/admin/export.php';});

document.getElementById('btn-import').addEventListener('click',async()=>{
  const file=document.getElementById('csv-input').files[0];
  const res=document.getElementById('import-result');
  if(!file){toast('Please select a CSV file first',true); return;}
  const fd=new FormData(); fd.append('csv_file',file);
  const r=await fetch('/api/admin/import.php',{method:'POST',headers:{'X-CSRF-Token':CSRF_TOKEN},body:fd});
  const data=await r.json();
  res.classList.remove('hidden','bg-emerald-50','text-emerald-700','bg-red-50','text-red-700','border-emerald-200','border-red-200','border');
  if(data.success){
    res.classList.add('bg-emerald-50','text-emerald-700','border','border-emerald-200');
    res.textContent='Imported '+data.inserted+' row'+(data.inserted!==1?'s':'')+(data.errors?.length?' ('+data.errors.length+' skipped)':'');
    await loadAll();
  } else {
    res.classList.add('bg-red-50','text-red-700','border','border-red-200');
    let msg=data.error||'Import failed';
    if(data.errors?.length) msg+='\n'+data.errors.slice(0,5).join('\n')+(data.errors.length>5?'\n... and '+(data.errors.length-5)+' more':'');
    res.style.whiteSpace='pre-line';
    res.textContent=msg;
  }
});

// ── Change password ──────────────────────────────────────────────────────────
document.getElementById('btn-change-pw').addEventListener('click', async () => {
  const errEl = document.getElementById('pw-error');
  errEl.classList.add('hidden');
  const current  = document.getElementById('pw-current').value;
  const newPw    = document.getElementById('pw-new').value;
  const confirm  = document.getElementById('pw-confirm').value;
  if (!current || !newPw || !confirm) { errEl.textContent='All fields are required'; errEl.classList.remove('hidden'); return; }
  if (newPw !== confirm) { errEl.textContent='New passwords do not match'; errEl.classList.remove('hidden'); return; }
  if (newPw.length < 8) { errEl.textContent='New password must be at least 8 characters'; errEl.classList.remove('hidden'); return; }
  const btn = document.getElementById('btn-change-pw');
  btn.disabled = true; btn.textContent = 'Updating…';
  const res = await api.post('/api/admin/change-password.php', {current_password:current, new_password:newPw, confirm_password:confirm});
  btn.disabled = false; btn.textContent = 'Update Password';
  if (res.success) {
    document.getElementById('pw-current').value = '';
    document.getElementById('pw-new').value = '';
    document.getElementById('pw-confirm').value = '';
    toast('Password updated successfully');
  } else {
    errEl.textContent = res.error || 'Failed to update password';
    errEl.classList.remove('hidden');
  }
});

// ── Init ─────────────────────────────────────────────────────────────────────
const quill = new Quill('#ev-desc-editor', {
  theme: 'snow',
  placeholder: 'Add a description…',
  modules: { toolbar: [['bold','italic'],['link'],[{list:'ordered'},{list:'bullet'}],['clean']] }
});
lucide.createIcons();
loadAll();
</script>
</body>
</html>
