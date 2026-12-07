<?php
use SiAkad\Core\Auth;
$authUser = Auth::user();
$page = $_GET['page'] ?? 'dashboard';
$flashes = take_flashes();
if (($layout ?? '') === 'auth') { require $viewFile; return; }
$activeSemester = '2026/2027 Ganjil';
$workspaceName = 'Program Studi';
$institutionName = 'SiAkad Academic Management System';
try { $st = \SiAkad\Core\Database::connection()->query('SELECT setting_key,setting_value FROM app_settings'); foreach($st->fetchAll(PDO::FETCH_KEY_PAIR) as $key=>$value){ if($key==='active_semester')$activeSemester=$value; if($key==='study_program')$workspaceName=$value; if($key==='institution_name')$institutionName=$value; } } catch (Throwable $e) {}
$nav = [
 ['label'=>'Overview','items'=>[['page'=>'dashboard','label'=>'Dashboard','icon'=>'bi-grid-1x2-fill','roles'=>['admin','dosen','pimpinan']]]],
 ['label'=>'Academic Management','items'=>[
  ['page'=>'students','label'=>'Mahasiswa','icon'=>'bi-people','roles'=>['admin']],
  ['page'=>'lecturers','label'=>'Dosen','icon'=>'bi-person-badge','roles'=>['admin']],
  ['page'=>'courses','label'=>'Mata Kuliah','icon'=>'bi-journal-bookmark','roles'=>['admin']],
  ['page'=>'krs','label'=>'KRS Mahasiswa','icon'=>'bi-clipboard2-check','roles'=>['admin','dosen']],
  ['page'=>'grades','label'=>'Pengelolaan Nilai','icon'=>'bi-award','roles'=>['admin','dosen']],
 ]],
 ['label'=>'Insights','items'=>[
  ['page'=>'reports','label'=>'Statistik & Laporan','icon'=>'bi-bar-chart-line','roles'=>['admin','pimpinan']],
  ['page'=>'academic','label'=>'Akademik Mahasiswa','icon'=>'bi-mortarboard','roles'=>['admin','dosen','pimpinan']],
 ]],
 ['label'=>'System','items'=>[['page'=>'settings','label'=>'Pengaturan','icon'=>'bi-gear','roles'=>['admin']]]],
];
?>
<!doctype html>
<html lang="id">
<head>
<meta charset="utf-8"><meta name="viewport" content="width=device-width, initial-scale=1">
<meta name="theme-color" content="#25245b"><title><?= e(($title ?? 'Dashboard') . ' · SiAkad') ?></title>
<link rel="preconnect" href="https://fonts.googleapis.com"><link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
<link href="https://fonts.googleapis.com/css2?family=DM+Sans:wght@400;500;600;700&family=Plus+Jakarta+Sans:wght@500;600;700;800&display=swap" rel="stylesheet">
<link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
<link href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.min.css" rel="stylesheet">
<link href="<?= e(base_url('assets/css/app.css')) ?>" rel="stylesheet">
</head>
<body>
<div class="app-shell">
 <aside class="sidebar" id="sidebar">
  <a class="brand" href="<?= route_url('dashboard') ?>"><span class="brand-mark"><i class="bi bi-mortarboard-fill"></i></span><span><b>SiAkad</b><small>ACADEMIC PORTAL</small></span></a>
  <div class="workspace"><span class="workspace-dot"></span><span><?= e($workspaceName) ?></span><i class="bi bi-chevron-down ms-auto"></i></div>
  <nav class="side-nav">
   <?php foreach($nav as $group): $visible=array_filter($group['items'],fn($item)=>in_array($authUser['role']??'', $item['roles'],true)); if(!$visible)continue; ?>
    <div class="nav-caption"><?= e($group['label']) ?></div>
    <?php foreach($visible as $item): $active=($page===$item['page']) || ($item['page']==='academic' && $page==='academic'); ?>
     <a class="nav-link <?= $active?'active':'' ?>" href="<?= route_url($item['page']) ?>"><i class="bi <?= e($item['icon']) ?>"></i><span><?= e($item['label']) ?></span><?php if($item['page']==='krs'): ?><span class="nav-pill">KRS</span><?php endif; ?></a>
    <?php endforeach; ?>
   <?php endforeach; ?>
  </nav>
  <div class="sidebar-bottom"><div class="help-card"><span class="help-icon"><i class="bi bi-lightbulb"></i></span><b>Academic workspace</b><p>Kelola data akademik dalam satu tempat.</p><span class="help-version">SiAkad v1.0 · 2026/27</span></div></div>
 </aside>
 <div class="main-area">
  <header class="topbar">
   <button class="icon-button mobile-menu" id="menuToggle" aria-label="Buka navigasi"><i class="bi bi-list"></i></button>
   <div class="topbar-context"><span class="context-label">ACADEMIC MANAGEMENT</span><span class="context-page"><?= e($title ?? 'Dashboard') ?></span></div>
   <div class="topbar-actions">
    <span class="semester-chip"><i class="bi bi-calendar3"></i> <?= e($activeSemester) ?></span>
    <button class="icon-button" id="themeToggle" title="Ganti tema"><i class="bi bi-moon-stars"></i></button>
    <div class="top-divider"></div>
    <div class="profile-menu"><span class="avatar avatar-sm"><?= e(strtoupper(substr($authUser['nama_tampil']??'A',0,1))) ?></span><span class="profile-meta"><b><?= e($authUser['nama_tampil']??'Pengguna') ?></b><small><?= e(ucfirst($authUser['role']??'')) ?></small></span></div>
    <form method="post" action="<?= route_url('logout') ?>" class="m-0"><?= csrf_field() ?><button class="icon-button logout-button" title="Keluar"><i class="bi bi-box-arrow-right"></i></button></form>
   </div>
  </header>
  <main class="content-area">
   <?php foreach($flashes as $flash): ?><div class="alert alert-<?= e($flash['type']) ?> alert-dismissible fade show app-alert" role="alert"><i class="bi bi-info-circle me-2"></i><?= e($flash['message']) ?><button type="button" class="btn-close" data-bs-dismiss="alert"></button></div><?php endforeach; ?>
   <?php require $viewFile; ?>
   <footer class="app-footer"><span>© <?= date('Y') ?> <?= e($institutionName) ?> · SiAkad</span><span>Designed for academic administration <i class="bi bi-heart-fill"></i></span></footer>
  </main>
 </div>
</div>
<div class="sidebar-backdrop" id="sidebarBackdrop"></div>
<script>window.SIAKAD_BASE = <?= json_encode(rtrim(base_url(),'/'), JSON_UNESCAPED_SLASHES) ?>;</script>
<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js"></script>
<script src="https://cdn.jsdelivr.net/npm/chart.js@4.4.7/dist/chart.umd.min.js"></script>
<script src="<?= e(base_url('assets/js/app.js')) ?>"></script>
<?php if(in_array($page,['dashboard','reports'],true)): ?><script src="<?= e(base_url('assets/js/charts.js')) ?>"></script><?php endif; ?>
</body></html>
