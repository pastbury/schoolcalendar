<?php
require_once __DIR__ . '/includes/helpers.php';
// Issue #17: Security headers
send_security_headers();
?><!doctype html>
<html lang="en">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1.0">
  <title>School Calendar</title>
  <link rel="stylesheet" href="/assets/css/style.css">
</head>
<body>
  <div class="app-shell">
    <header class="topbar"><div><strong>School Calendar</strong> <span class="muted">(Public)</span></div></header>
    <main class="main-content">
      <section class="controls-row">
        <div class="view-switcher">
          <button data-view="year" class="active">Year</button>
          <button data-view="month">Month</button>
          <button data-view="agenda">Agenda</button>
        </div>
        <div class="search-wrap"><input id="searchInput" placeholder="Search events..." /></div>
        <button id="todayBtn" class="btn">Today</button>
      </section>
      <section class="filters">
        <div id="categoryFilters" class="chip-row"></div>
      </section>
      <section id="contentArea" class="content-area"></section>
    </main>
  </div>
  <div id="detailModal" class="modal hidden"><div class="modal-content"><button id="closeModal">Close</button><div id="modalDetails"></div></div></div>
  <script src="/assets/js/app.js"></script>
</body>
</html>
