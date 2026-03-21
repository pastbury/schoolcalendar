<?php
require_once __DIR__ . '/includes/helpers.php';
// Issue #17: Security headers
send_security_headers();
?><!doctype html>
<html lang="en" class="h-full">
 <head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1.0">
  <title>School Calendar</title>
  <script src="https://cdn.tailwindcss.com/3.4.17"></script>
  <script src="https://cdn.jsdelivr.net/npm/lucide@0.263.0/dist/umd/lucide.min.js"></script>
  <link rel="preconnect" href="https://fonts.googleapis.com">
  <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
  <link href="https://fonts.googleapis.com/css2?family=Plus+Jakarta+Sans:wght@400;500;600;700&display=swap" rel="stylesheet">
  <link rel="stylesheet" href="/assets/css/style.css">
  <style>
    body { font-family: 'Plus Jakarta Sans', sans-serif; }
    .no-scrollbar::-webkit-scrollbar { display: none; }
    .no-scrollbar { -ms-overflow-style: none; scrollbar-width: none; }
    .calendar-grid { display: grid; grid-template-columns: repeat(7, 1fr); }
    .year-grid { display: grid; grid-template-columns: repeat(auto-fill, minmax(280px, 1fr)); gap: 1.5rem; }
    .dot-indicator { width: 6px; height: 6px; border-radius: 50%; display: inline-block; }
    ::-webkit-scrollbar { width: 6px; }
    ::-webkit-scrollbar-track { background: transparent; }
    ::-webkit-scrollbar-thumb { background: #e2e8f0; border-radius: 10px; }
    ::-webkit-scrollbar-thumb:hover { background: #cbd5e1; }
    .modal-overlay { background-color: rgba(0, 0, 0, 0.4); backdrop-filter: blur(2px); }
    body { box-sizing: border-box; }
  </style>
 </head>
 <body class="h-full bg-white text-slate-900 m-0 p-0 overflow-hidden">
  <div id="app-wrapper" class="h-full w-full flex flex-col relative overflow-hidden">
   <header id="main-header" class="border-b border-slate-100 px-6 py-4 flex flex-wrap items-center justify-between gap-4">
    <div>
     <h1 id="school-name-display" class="text-xl font-bold tracking-tight text-slate-900">School Calendar</h1>
     <p id="sub-header-display" class="text-sm text-slate-500">Academic Year Overview</p>
    </div>
    <div class="flex items-center gap-2">
     <div class="relative">
      <i data-lucide="search" class="absolute left-3 top-1/2 -translate-y-1/2 text-slate-400 w-4 h-4"></i>
      <input type="text" id="global-search" placeholder="Search events..." class="pl-9 pr-4 py-2 bg-slate-50 border border-slate-200 rounded-full text-sm focus:outline-none focus:ring-2 focus:ring-indigo-500 w-48 md:w-64 transition-all">
     </div>
     <button id="admin-toggle-btn" class="p-2 text-slate-400 hover:text-indigo-600 transition-colors" title="Admin Access">
      <i data-lucide="settings"></i>
     </button>
    </div>
   </header>
   <nav class="px-6 bg-white border-b border-slate-100">
    <div class="flex items-center justify-between gap-4 py-3">
     <div class="flex bg-slate-100 p-1 rounded-lg">
      <button data-view="year" class="view-tab active">Year</button>
      <button data-view="month" class="view-tab">Month</button>
      <button data-view="agenda" class="view-tab">Agenda</button>
     </div>
     <div class="flex items-center gap-2">
      <button id="btn-today" class="px-3 py-1.5 text-sm font-medium text-slate-700 bg-white border border-slate-200 rounded-md hover:bg-slate-50">Today</button>
      <button id="btn-print" class="px-3 py-1.5 text-sm font-medium text-slate-700 bg-white border border-slate-200 rounded-md hover:bg-slate-50 flex items-center gap-1.5" title="Export to PDF / Print">
       <svg xmlns="http://www.w3.org/2000/svg" width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><polyline points="6 9 6 2 18 2 18 9"/><path d="M6 18H4a2 2 0 0 1-2-2v-5a2 2 0 0 1 2-2h16a2 2 0 0 1 2 2v5a2 2 0 0 1-2 2h-2"/><rect x="6" y="14" width="12" height="8"/></svg>
       <span>Print</span>
      </button>
     </div>
    </div>
    <div class="flex items-center gap-2 pb-3">
     <div id="filter-scroll" class="flex flex-wrap gap-2 flex-1 min-w-0"></div>
     <button id="reset-filters" class="text-xs font-medium text-indigo-600 hover:underline whitespace-nowrap flex-shrink-0">Reset</button>
    </div>
   </nav>
   <main id="view-container" class="flex-1 overflow-auto bg-white p-6"></main>
   <div id="loading-overlay" class="absolute inset-0 bg-white/80 z-50 flex items-center justify-center hidden">
    <div class="flex flex-col items-center">
     <div class="w-10 h-10 border-4 border-indigo-600 border-t-transparent rounded-full animate-spin"></div>
     <p class="mt-4 text-sm font-medium text-slate-600">Updating calendar...</p>
    </div>
   </div>
   <div id="detail-modal" class="fixed inset-0 z-[60] hidden">
    <div class="modal-overlay absolute inset-0" id="detail-overlay"></div>
    <div class="absolute right-0 top-0 bottom-0 w-full max-w-md bg-white shadow-2xl flex flex-col transform transition-transform translate-x-full z-10" id="detail-content">
     <div class="p-6 flex items-center justify-between border-b border-slate-100">
      <h3 id="detail-category" class="text-xs font-bold uppercase tracking-widest text-indigo-600">Event Detail</h3>
      <button id="close-detail" class="p-2 hover:bg-slate-100 rounded-full transition-colors"><i data-lucide="x"></i></button>
     </div>
     <div class="flex-1 overflow-auto p-8" id="detail-content-area"></div>
    </div>
   </div>
   <div id="admin-panel" class="fixed inset-0 z-[70] bg-slate-50 hidden flex flex-col">
    <header class="bg-white border-b border-slate-200 px-6 py-4 flex items-center justify-between">
     <div class="flex items-center gap-4"><button id="close-admin" class="p-2 hover:bg-slate-100 rounded-full"><i data-lucide="arrow-left"></i></button><h2 class="text-lg font-bold">Admin Dashboard</h2></div>
     <div class="flex gap-2"><button id="btn-seed-data" class="px-4 py-2 text-xs font-semibold bg-emerald-50 text-emerald-700 rounded-md hover:bg-emerald-100 border border-emerald-200">Load Template Data</button><button id="btn-add-event" class="px-4 py-2 text-xs font-semibold bg-indigo-600 text-white rounded-md hover:bg-indigo-700 shadow-sm flex items-center gap-1"><i data-lucide="plus" class="w-3 h-3"></i>Add Event</button></div>
    </header>
    <div class="flex-1 overflow-auto p-8">
     <div id="admin-tabs" class="flex gap-6 border-b border-slate-200 mb-8"><button class="admin-tab-btn pb-4 text-sm font-semibold border-b-2 border-indigo-600 text-indigo-600" data-tab="events">Manage Events</button><button class="admin-tab-btn pb-4 text-sm font-medium text-slate-500 border-b-2 border-transparent hover:text-slate-700" data-tab="categories">Categories</button><button class="admin-tab-btn pb-4 text-sm font-medium text-slate-500 border-b-2 border-transparent hover:text-slate-700" data-tab="tools">Import/Export</button></div>
     <div id="admin-content-events" class="admin-section"><div id="admin-events-list" class="space-y-3"></div></div>
     <div id="admin-content-categories" class="admin-section hidden">
      <div class="flex justify-between items-center mb-6"><h3 class="font-bold text-slate-900">Manage Categories</h3><button id="btn-add-cat" class="text-sm text-indigo-600 font-medium">+ Add New Category</button></div>
      <div id="admin-categories-list" class="grid grid-cols-1 md:grid-cols-2 lg:grid-cols-3 gap-4"></div>
     </div>
     <div id="admin-content-tools" class="admin-section hidden">
      <div class="grid grid-cols-1 md:grid-cols-2 gap-8">
       <div class="bg-white p-6 rounded-xl border border-slate-200">
        <h3 class="font-bold mb-4 flex items-center gap-2"><i data-lucide="upload" class="w-5 h-5 text-indigo-600"></i>Import CSV</h3>
        <p class="text-sm text-slate-500 mb-4">Upload a CSV file with headers: Title, Short Title, Start, End, Category, Description, Location</p>
        <input type="file" id="csv-import" class="block w-full text-sm text-slate-500 file:mr-4 file:py-2 file:px-4 file:rounded-full file:border-0 file:text-sm file:font-semibold file:bg-indigo-50 file:text-indigo-700 hover:file:bg-indigo-100 mb-4" accept=".csv">
        <button id="btn-process-csv" class="w-full py-2 bg-slate-900 text-white rounded-lg text-sm font-medium">Process Upload</button>
       </div>
       <div class="bg-white p-6 rounded-xl border border-slate-200">
        <h3 class="font-bold mb-4 flex items-center gap-2"><i data-lucide="download" class="w-5 h-5 text-indigo-600"></i>Export Events</h3>
        <p class="text-sm text-slate-500 mb-4">Download all your calendar events into a single CSV file for backup or editing.</p>
        <button id="btn-export-csv" class="w-full py-2 bg-white border border-slate-300 text-slate-700 rounded-lg text-sm font-medium hover:bg-slate-50">Download CSV</button>
       </div>
      </div>
     </div>
    </div>
   </div>
   <div id="event-form-modal" class="fixed inset-0 z-[80] hidden flex items-center justify-center p-4">
    <div class="modal-overlay absolute inset-0"></div>
    <div class="relative bg-white w-full max-w-lg rounded-2xl shadow-2xl flex flex-col overflow-hidden max-h-[90%]">
     <div class="p-6 border-b border-slate-100 flex justify-between items-center bg-white sticky top-0"><h3 id="form-title" class="text-lg font-bold">Add Event</h3><button id="close-event-form" class="p-2 hover:bg-slate-100 rounded-full"><i data-lucide="x"></i></button></div>
     <div class="p-8 overflow-y-auto space-y-6">
      <div><label class="block text-xs font-bold text-slate-400 uppercase tracking-wider mb-2">Event Title</label><input type="text" id="event-title" class="w-full px-4 py-3 bg-slate-50 border border-slate-200 rounded-xl focus:outline-none focus:ring-2 focus:ring-indigo-500"></div>
      <div class="grid grid-cols-2 gap-4"><div><label class="block text-xs font-bold text-slate-400 uppercase tracking-wider mb-2">Start Date</label><input type="date" id="event-start" class="w-full px-4 py-3 bg-slate-50 border border-slate-200 rounded-xl focus:outline-none focus:ring-2 focus:ring-indigo-500"></div><div><label class="block text-xs font-bold text-slate-400 uppercase tracking-wider mb-2">End Date</label><input type="date" id="event-end" class="w-full px-4 py-3 bg-slate-50 border border-slate-200 rounded-xl focus:outline-none focus:ring-2 focus:ring-indigo-500"></div></div>
      <div><label class="block text-xs font-bold text-slate-400 uppercase tracking-wider mb-2">Category</label><select id="event-category" class="w-full px-4 py-3 bg-slate-50 border border-slate-200 rounded-xl focus:outline-none focus:ring-2 focus:ring-indigo-500"></select></div>
      <div><label class="block text-xs font-bold text-slate-400 uppercase tracking-wider mb-2">Description</label><textarea id="event-desc" rows="3" class="w-full px-4 py-3 bg-slate-50 border border-slate-200 rounded-xl focus:outline-none focus:ring-2 focus:ring-indigo-500 resize-none"></textarea></div>
     </div>
     <div class="p-6 bg-slate-50 flex gap-3"><button id="btn-save-event" class="flex-1 py-3 bg-indigo-600 text-white font-bold rounded-xl hover:bg-indigo-700 shadow-md">Save Event</button><button id="btn-delete-event" class="hidden px-6 py-3 bg-red-50 text-red-600 font-bold rounded-xl hover:bg-red-100 border border-red-200">Delete</button></div>
    </div>
   </div>
   <div id="category-form-modal" class="fixed inset-0 z-[80] hidden flex items-center justify-center p-4">
    <div class="modal-overlay absolute inset-0"></div>
    <div class="relative bg-white w-full max-w-sm rounded-2xl shadow-2xl flex flex-col overflow-hidden">
     <div class="p-6 border-b border-slate-100 flex justify-between items-center bg-white"><h3 class="text-lg font-bold">Add Category</h3><button id="close-category-form" class="p-2 hover:bg-slate-100 rounded-full"><i data-lucide="x"></i></button></div>
     <div class="p-8 space-y-6">
      <div><label class="block text-xs font-bold text-slate-400 uppercase tracking-wider mb-2">Category Name</label><input type="text" id="category-name" class="w-full px-4 py-3 bg-slate-50 border border-slate-200 rounded-xl focus:outline-none focus:ring-2 focus:ring-indigo-500" placeholder="e.g. School holidays"></div>
      <div><label class="block text-xs font-bold text-slate-400 uppercase tracking-wider mb-2">Color</label><div class="flex gap-2"><input type="color" id="category-color" value="#6366f1" class="w-16 h-12 rounded-xl cursor-pointer border border-slate-200"><input type="text" id="category-color-hex" value="#6366f1" class="flex-1 px-4 py-3 bg-slate-50 border border-slate-200 rounded-xl focus:outline-none focus:ring-2 focus:ring-indigo-500 text-sm font-mono"></div></div>
     </div>
     <div class="p-6 bg-slate-50 flex gap-3"><button id="btn-save-category" class="flex-1 py-3 bg-indigo-600 text-white font-bold rounded-xl hover:bg-indigo-700 shadow-md">Create Category</button></div>
    </div>
   </div>
   <div id="password-prompt" class="fixed inset-0 z-[100] hidden flex items-center justify-center p-4">
    <div class="modal-overlay absolute inset-0"></div>
    <div class="relative bg-white p-8 rounded-2xl shadow-2xl w-full max-w-sm">
     <h3 class="text-xl font-bold mb-2">Admin Access</h3>
     <p class="text-sm text-slate-500 mb-6">Please enter admin credentials to continue.</p>
     <input type="text" id="admin-user-input" placeholder="Username" class="w-full px-4 py-3 bg-slate-50 border border-slate-200 rounded-xl mb-3 focus:outline-none focus:ring-2 focus:ring-indigo-500">
     <input type="password" id="admin-pass-input" placeholder="Password" class="w-full px-4 py-3 bg-slate-50 border border-slate-200 rounded-xl mb-4 focus:outline-none focus:ring-2 focus:ring-indigo-500">
     <div class="flex gap-3"><button id="btn-auth" class="flex-1 py-3 bg-slate-900 text-white font-bold rounded-xl hover:bg-slate-800">Login</button><button id="btn-auth-cancel" class="px-6 py-3 text-slate-500 font-bold rounded-xl">Cancel</button></div>
    </div>
   </div>
   <div id="toast" class="fixed bottom-8 left-1/2 -translate-x-1/2 z-[200] px-6 py-3 bg-slate-900 text-white text-sm font-medium rounded-full shadow-2xl flex items-center gap-3 transform transition-all translate-y-24 opacity-0 pointer-events-none"><i data-lucide="info" class="w-4 h-4 text-indigo-400"></i><span id="toast-msg">Success</span></div>
  </div>
  <script src="/assets/js/app.js"></script>
 </body>
</html>
