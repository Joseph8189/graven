<?php
// ── Modern Sidebar ──────────────────────────────────────────────────────────
$_sbId     = $_SESSION['tid'];
$_sbCall   = mysqli_query($link, "SELECT * FROM user WHERE userid='$_sbId' OR id='$_sbId' LIMIT 1");
$_sbUser   = ($_sbCall && mysqli_num_rows($_sbCall) > 0) ? mysqli_fetch_assoc($_sbCall) : [];
$_sbMid    = isset($_GET['mid']) ? trim($_GET['mid']) : '';
function _isMid($code){ global $_sbMid; return $_sbMid === base64_encode((string)$code); }
function _tid(){ return $_SESSION['tid']; }
function _murl($page,$code){ return $page.'?id='._tid().'&&mid='.base64_encode((string)$code); }
function _perm($link,$module){
    $m = mysqli_real_escape_string($link,$module);
    $t = mysqli_real_escape_string($link,(string)_tid());
    $q = mysqli_query($link,"SELECT pcreate,pread FROM emp_permission WHERE tid='$t' AND module_name='$m' LIMIT 1");
    return $q ? (mysqli_fetch_assoc($q) ?: ['pcreate'=>0,'pread'=>0]) : ['pcreate'=>0,'pread'=>0];
}
?>
<style>
/* ═══════════════════════════════════════════════════════════════
   MODERN SIDEBAR  –  Themeable, light default
   ═══════════════════════════════════════════════════════════════ */

/* ── Theme tokens ── */
:root {
  --sb-bg:          #ffffff;
  --sb-bg2:         #f8fafc;
  --sb-border:      #e2e8f0;
  --sb-accent:      #6366f1;
  --sb-accent-soft: rgba(99,102,241,.1);
  --sb-accent-bd:   #6366f1;
  --sb-text:        #374151;
  --sb-text-dim:    #94a3b8;
  --sb-text-active: #6366f1;
  --sb-hover-bg:    #f1f5f9;
  --sb-icon:        #94a3b8;
  --sb-icon-active: #6366f1;
  --sb-logout-clr:  #ef4444;
  --sb-logout-bg:   rgba(239,68,68,.08);
  --sb-shadow:      2px 0 20px rgba(0,0,0,.08);
  --sb-radius:      8px;
  --sb-width:       240px;
  --sb-font:        'Inter','Segoe UI',system-ui,sans-serif;
  --sb-transition:  .2s cubic-bezier(.4,0,.2,1);
  --sb-user-border: #6366f1;
  --sb-label-clr:   #94a3b8;
  --sb-topbar-bg:   #ffffff;
  --sb-topbar-border: #e2e8f0;
}

/* ── Dark theme ── */
[data-sb-theme="dark"] {
  --sb-bg:          #0f172a;
  --sb-bg2:         #1e293b;
  --sb-border:      rgba(255,255,255,.07);
  --sb-accent:      #6366f1;
  --sb-accent-soft: rgba(99,102,241,.18);
  --sb-accent-bd:   #818cf8;
  --sb-text:        #cbd5e1;
  --sb-text-dim:    #64748b;
  --sb-text-active: #818cf8;
  --sb-hover-bg:    #1e293b;
  --sb-icon:        #64748b;
  --sb-icon-active: #818cf8;
  --sb-logout-clr:  #f87171;
  --sb-logout-bg:   rgba(248,113,113,.12);
  --sb-shadow:      4px 0 24px rgba(0,0,0,.45);
  --sb-user-border: #6366f1;
  --sb-label-clr:   #475569;
  --sb-topbar-bg:   #0f172a;
  --sb-topbar-border: rgba(255,255,255,.07);
}

/* ── Ocean theme ── */
[data-sb-theme="ocean"] {
  --sb-bg:          #0d2137;
  --sb-bg2:         #0a3d62;
  --sb-border:      rgba(255,255,255,.08);
  --sb-accent:      #00b4d8;
  --sb-accent-soft: rgba(0,180,216,.15);
  --sb-accent-bd:   #00b4d8;
  --sb-text:        #caf0f8;
  --sb-text-dim:    #5e9ab8;
  --sb-text-active: #00b4d8;
  --sb-hover-bg:    #0a3d62;
  --sb-icon:        #5e9ab8;
  --sb-icon-active: #00b4d8;
  --sb-logout-clr:  #f87171;
  --sb-logout-bg:   rgba(248,113,113,.12);
  --sb-shadow:      4px 0 24px rgba(0,0,0,.5);
  --sb-user-border: #00b4d8;
  --sb-label-clr:   #3a7a9c;
  --sb-topbar-bg:   #0d2137;
  --sb-topbar-border: rgba(255,255,255,.08);
}

/* ── Forest theme ── */
[data-sb-theme="forest"] {
  --sb-bg:          #1a2e1a;
  --sb-bg2:         #243824;
  --sb-border:      rgba(255,255,255,.07);
  --sb-accent:      #4ade80;
  --sb-accent-soft: rgba(74,222,128,.15);
  --sb-accent-bd:   #4ade80;
  --sb-text:        #d1fae5;
  --sb-text-dim:    #6b9e7a;
  --sb-text-active: #4ade80;
  --sb-hover-bg:    #243824;
  --sb-icon:        #6b9e7a;
  --sb-icon-active: #4ade80;
  --sb-logout-clr:  #f87171;
  --sb-logout-bg:   rgba(248,113,113,.12);
  --sb-shadow:      4px 0 24px rgba(0,0,0,.45);
  --sb-user-border: #4ade80;
  --sb-label-clr:   #3d6b47;
  --sb-topbar-bg:   #1a2e1a;
  --sb-topbar-border: rgba(255,255,255,.07);
}

/* ── AdminLTE Classic (skin-blue) ── */
[data-sb-theme="classic"] {
  --sb-bg:          #222d32;
  --sb-bg2:         #2c3b41;
  --sb-border:      rgba(255,255,255,.06);
  --sb-accent:      #3c8dbc;
  --sb-accent-soft: rgba(60,141,188,.2);
  --sb-accent-bd:   #3c8dbc;
  --sb-text:        #b8c7ce;
  --sb-text-dim:    #6a8a96;
  --sb-text-active: #ffffff;
  --sb-hover-bg:    #2c3b41;
  --sb-icon:        #6a8a96;
  --sb-icon-active: #3c8dbc;
  --sb-logout-clr:  #f87171;
  --sb-logout-bg:   rgba(248,113,113,.12);
  --sb-shadow:      4px 0 20px rgba(0,0,0,.4);
  --sb-user-border: #3c8dbc;
  --sb-label-clr:   #4a6a78;
  --sb-topbar-bg:   #3c8dbc;
  --sb-topbar-border: #367fa9;
}

/* ── Rose / Red theme ── */
[data-sb-theme="rose"] {
  --sb-bg:          #1f0a0a;
  --sb-bg2:         #2d1010;
  --sb-border:      rgba(255,255,255,.07);
  --sb-accent:      #f43f5e;
  --sb-accent-soft: rgba(244,63,94,.15);
  --sb-accent-bd:   #f43f5e;
  --sb-text:        #fecdd3;
  --sb-text-dim:    #9f6672;
  --sb-text-active: #f43f5e;
  --sb-hover-bg:    #2d1010;
  --sb-icon:        #9f6672;
  --sb-icon-active: #f43f5e;
  --sb-logout-clr:  #f87171;
  --sb-logout-bg:   rgba(248,113,113,.12);
  --sb-shadow:      4px 0 24px rgba(0,0,0,.5);
  --sb-user-border: #f43f5e;
  --sb-label-clr:   #7a3a44;
  --sb-topbar-bg:   #1f0a0a;
  --sb-topbar-border: rgba(255,255,255,.07);
}

/* ── Purple / Violet theme ── */
[data-sb-theme="violet"] {
  --sb-bg:          #13001f;
  --sb-bg2:         #1e0033;
  --sb-border:      rgba(255,255,255,.07);
  --sb-accent:      #a855f7;
  --sb-accent-soft: rgba(168,85,247,.15);
  --sb-accent-bd:   #a855f7;
  --sb-text:        #e9d5ff;
  --sb-text-dim:    #7c5a9e;
  --sb-text-active: #a855f7;
  --sb-hover-bg:    #1e0033;
  --sb-icon:        #7c5a9e;
  --sb-icon-active: #a855f7;
  --sb-logout-clr:  #f87171;
  --sb-logout-bg:   rgba(248,113,113,.12);
  --sb-shadow:      4px 0 24px rgba(0,0,0,.5);
  --sb-user-border: #a855f7;
  --sb-label-clr:   #5a3a7a;
  --sb-topbar-bg:   #13001f;
  --sb-topbar-border: rgba(255,255,255,.07);
}

/* ── Slate / Grey theme ── */
[data-sb-theme="slate"] {
  --sb-bg:          #1e2433;
  --sb-bg2:         #28303f;
  --sb-border:      rgba(255,255,255,.07);
  --sb-accent:      #94a3b8;
  --sb-accent-soft: rgba(148,163,184,.15);
  --sb-accent-bd:   #94a3b8;
  --sb-text:        #cbd5e1;
  --sb-text-dim:    #64748b;
  --sb-text-active: #e2e8f0;
  --sb-hover-bg:    #28303f;
  --sb-icon:        #64748b;
  --sb-icon-active: #94a3b8;
  --sb-logout-clr:  #f87171;
  --sb-logout-bg:   rgba(248,113,113,.12);
  --sb-shadow:      4px 0 24px rgba(0,0,0,.4);
  --sb-user-border: #94a3b8;
  --sb-label-clr:   #475569;
  --sb-topbar-bg:   #1e2433;
  --sb-topbar-border: rgba(255,255,255,.07);
}

/* ── Sidebar shell ── */
.main-sidebar {
  background: var(--sb-bg) !important;
  width: var(--sb-width) !important;
  box-shadow: var(--sb-shadow) !important;
  font-family: var(--sb-font) !important;
  border-right: 1px solid var(--sb-border) !important;
  transition: background var(--sb-transition) !important;
}
.main-sidebar .sidebar {
  padding: 0 !important;
  overflow-y: auto;
  overflow-x: hidden;
  height: calc(100vh - 50px);
}
.main-sidebar .sidebar::-webkit-scrollbar { width: 3px; }
.main-sidebar .sidebar::-webkit-scrollbar-track { background: transparent; }
.main-sidebar .sidebar::-webkit-scrollbar-thumb { background: var(--sb-border); border-radius: 4px; }

/* ── User panel ── */
.sb-user {
  display: flex;
  align-items: center;
  gap: 11px;
  padding: 18px 16px 14px;
  border-bottom: 1px solid var(--sb-border);
  margin-bottom: 6px;
}
.sb-user img {
  width: 38px; height: 38px;
  border-radius: 50%;
  border: 2px solid var(--sb-user-border);
  object-fit: cover;
  flex-shrink: 0;
}
.sb-user-name {
  color: var(--sb-text);
  font-size: 13px; font-weight: 600;
  white-space: nowrap; overflow: hidden; text-overflow: ellipsis;
  max-width: 140px;
}
.sb-user-role {
  color: var(--sb-text-dim);
  font-size: 11px; margin-top: 1px;
}

/* ── Section label ── */
.sb-label {
  color: var(--sb-label-clr);
  font-size: 10px; font-weight: 700;
  letter-spacing: .1em; text-transform: uppercase;
  padding: 12px 16px 4px;
  user-select: none;
}

/* ── Nav list reset ── */
.sidebar-menu,
.sidebar-menu ul {
  list-style: none !important;
  padding: 0 8px !important;
  margin: 0 !important;
}
.sidebar-menu ul { padding: 2px 0 2px 10px !important; }

/* ── Nav links ── */
.sidebar-menu li > a {
  display: flex !important;
  align-items: center !important;
  gap: 9px !important;
  padding: 8px 10px !important;
  border-radius: var(--sb-radius) !important;
  color: var(--sb-text) !important;
  font-size: 13px !important;
  font-weight: 500 !important;
  text-decoration: none !important;
  transition: background var(--sb-transition), color var(--sb-transition) !important;
  white-space: nowrap;
  overflow: hidden;
  margin-bottom: 1px;
}
.sidebar-menu li > a:hover {
  background: var(--sb-hover-bg) !important;
  color: var(--sb-text) !important;
}
.sidebar-menu li.active > a {
  background: var(--sb-accent-soft) !important;
  color: var(--sb-text-active) !important;
  border-left: 3px solid var(--sb-accent-bd) !important;
  padding-left: 7px !important;
  font-weight: 600 !important;
}

/* ── Icons ── */
.sidebar-menu li > a > i {
  font-size: 14px !important;
  width: 18px !important;
  text-align: center !important;
  flex-shrink: 0 !important;
  color: var(--sb-icon) !important;
  transition: color var(--sb-transition) !important;
}
.sidebar-menu li > a:hover > i,
.sidebar-menu li.active > a > i { color: var(--sb-icon-active) !important; }

/* ── Treeview arrow ── */
.sidebar-menu .pull-right-container { margin-left: auto !important; }
.sidebar-menu .pull-right-container .fa-angle-left {
  font-size: 11px !important;
  color: var(--sb-text-dim) !important;
  transition: transform var(--sb-transition) !important;
}
.sidebar-menu .treeview.menu-open > a .fa-angle-left,
.sidebar-menu .treeview.active > a .fa-angle-left {
  transform: rotate(-90deg) !important;
}

/* ── Sub-menu ── */
.sidebar-menu .treeview-menu li > a {
  font-size: 12px !important;
  padding: 6px 10px !important;
  color: var(--sb-text-dim) !important;
}
.sidebar-menu .treeview-menu li > a > i { font-size: 12px !important; }
.sidebar-menu .treeview-menu li > a:hover { color: var(--sb-text) !important; }
.sidebar-menu .treeview-menu li.active > a { color: var(--sb-text-active) !important; }

/* ── Logout ── */
.sb-logout > a { color: var(--sb-logout-clr) !important; }
.sb-logout > a > i { color: var(--sb-logout-clr) !important; }
.sb-logout > a:hover { background: var(--sb-logout-bg) !important; }

/* ── Theme switcher widget ── */
.sb-theme-bar {
  display: flex;
  align-items: center;
  flex-wrap: wrap;
  gap: 6px;
  padding: 10px 16px 14px;
  border-top: 1px solid var(--sb-border);
  margin-top: 4px;
}
.sb-theme-label {
  color: var(--sb-text-dim);
  font-size: 10px; font-weight: 600;
  text-transform: uppercase; letter-spacing: .08em;
  width: 100%; margin-bottom: 2px;
}
.sb-swatch {
  width: 20px; height: 20px;
  border-radius: 50%;
  border: 2px solid transparent;
  cursor: pointer;
  transition: transform .15s, border-color .15s, box-shadow .15s;
  flex-shrink: 0;
  position: relative;
}
.sb-swatch:hover { transform: scale(1.25); }
.sb-swatch.active {
  border-color: #fff;
  box-shadow: 0 0 0 2px var(--sb-accent);
  transform: scale(1.15);
}
.sb-swatch[data-theme="light"]   { background: linear-gradient(135deg,#f8fafc 50%,#6366f1 50%); border-color:#e2e8f0; }
.sb-swatch[data-theme="dark"]    { background: linear-gradient(135deg,#0f172a 50%,#6366f1 50%); }
.sb-swatch[data-theme="classic"] { background: linear-gradient(135deg,#222d32 50%,#3c8dbc 50%); }
.sb-swatch[data-theme="ocean"]   { background: linear-gradient(135deg,#0d2137 50%,#00b4d8 50%); }
.sb-swatch[data-theme="forest"]  { background: linear-gradient(135deg,#1a2e1a 50%,#4ade80 50%); }
.sb-swatch[data-theme="rose"]    { background: linear-gradient(135deg,#1f0a0a 50%,#f43f5e 50%); }
.sb-swatch[data-theme="violet"]  { background: linear-gradient(135deg,#13001f 50%,#a855f7 50%); }
.sb-swatch[data-theme="slate"]   { background: linear-gradient(135deg,#1e2433 50%,#94a3b8 50%); }

/* ── Top-bar: always white, independent of sidebar theme ── */
.main-header .navbar.navbar-static-top {
  background: #ffffff !important;
  border-bottom: 1px solid #e2e8f0 !important;
  box-shadow: 0 1px 8px rgba(0,0,0,.06) !important;
}
.main-header .navbar.navbar-static-top .nav > li > a {
  color: #374151 !important;
}
.main-header .navbar.navbar-static-top .nav > li > a:hover {
  background: #f1f5f9 !important;
  color: #111827 !important;
}
.main-header .navbar.navbar-static-top .nav > li > a i {
  color: #6b7280 !important;
}
.main-header .navbar.navbar-static-top .label {
  font-size: 10px !important;
}
/* Sidebar toggle button */
.main-header .navbar.navbar-static-top .sidebar-toggle {
  color: #6b7280 !important;
}
.main-header .navbar.navbar-static-top .sidebar-toggle:hover {
  background: #f1f5f9 !important;
  color: #374151 !important;
}
/* Dropdown menus in top bar */
.main-header .navbar.navbar-static-top .dropdown-menu {
  border: 1px solid #e2e8f0 !important;
  box-shadow: 0 4px 16px rgba(0,0,0,.1) !important;
}
/* User name text */
.main-header .navbar.navbar-static-top .hidden-xs {
  color: #374151 !important;
}
</style>

<aside class="main-sidebar">
<section class="sidebar">

  <!-- ── User Panel ── -->
  <div class="sb-user">
    <?php
    $sbImg = '';
    if (!empty($_sbUser['image'])) {
        $sbImg = '../' . htmlspecialchars($_sbUser['image']);
    } else {
        $sbImg = '../avtar/user.png';
    }
    ?>
    <img src="<?php echo $sbImg; ?>" alt="User" onerror="this.src='../avtar/user.png'">
    <div>
      <div class="sb-user-name"><?php echo htmlspecialchars($_sbUser['name'] ?? 'User'); ?></div>
      <div class="sb-user-role"><?php echo htmlspecialchars($_sbUser['username'] ?? ''); ?></div>
    </div>
  </div>

  <div class="sb-label">Navigation</div>

  <ul class="sidebar-menu" data-widget="tree">

    <!-- Overview -->
    <li class="<?php echo _isMid(401) ? 'active' : ''; ?>">
      <a href="<?php echo _murl('dashboard.php',401); ?>">
        <i class="fa fa-tachometer"></i> <span>Overview</span>
      </a>
    </li>

    <!-- Customers Master -->
    <?php $p = _perm($link,'Borrower Details'); if($p['pcreate']==1): ?>
    <li class="treeview <?php echo _isMid(403) ? 'active menu-open' : ''; ?>">
      <a href="#"><i class="fa fa-users"></i> <span>Customers Master</span>
        <span class="pull-right-container"><i class="fa fa-angle-left pull-right"></i></span></a>
      <ul class="treeview-menu">
        <li><a href="<?php echo _murl('newborrowers.php',403); ?>"><i class="fa fa-user-plus"></i> Create Customer</a></li>
        <?php if($p['pread']==1): ?>
        <li><a href="<?php echo _murl('listborrowers.php',403); ?>"><i class="fa fa-list"></i> View Customers</a></li>
        <?php endif; ?>
      </ul>
    </li>
    <?php endif; ?>

    <!-- Credit Panel -->
    <?php $p = _perm($link,'Loan Details'); if($p['pcreate']==1): ?>
    <li class="treeview <?php echo _isMid(405) ? 'active menu-open' : ''; ?>">
      <a href="#"><i class="fa fa-credit-card"></i> <span>Credit Panel</span>
        <span class="pull-right-container"><i class="fa fa-angle-left pull-right"></i></span></a>
      <ul class="treeview-menu">
        <!-- Tools -->
        <li class="treeview">
          <a href="#"><i class="fa fa-wrench"></i> <span>Tools</span>
            <span class="pull-right-container"><i class="fa fa-angle-left pull-right"></i></span></a>
          <ul class="treeview-menu">
            <?php if($p['pread']==1): ?>
            <li><a href="<?php echo _murl('affordability_calculator.php',405); ?>"><i class="fa fa-calculator"></i> Affordability Calc</a></li>
            <li><a href="<?php echo _murl('loancalculator.php',405); ?>"><i class="fa fa-percent"></i> Loan Calculator</a></li>
            <?php endif; ?>
          </ul>
        </li>
        <li><a href="<?php echo _murl('applynewloan.php',405); ?>"><i class="fa fa-file-text-o"></i> New Loan Application</a></li>
        <!-- Appraisal -->
        <li class="treeview">
          <a href="#"><i class="fa fa-search"></i> <span>Appraisal &amp; Approval</span>
            <span class="pull-right-container"><i class="fa fa-angle-left pull-right"></i></span></a>
          <ul class="treeview-menu">
            <?php if($p['pread']==1): ?>
            <li><a href="<?php echo _murl('LnPendingDocRevw.php',405); ?>"><i class="fa fa-file-o"></i> Doc Review</a></li>
            <li><a href="<?php echo _murl('LnPendingApproval.php',405); ?>"><i class="fa fa-check-circle-o"></i> Pending Approval</a></li>
            <?php endif; ?>
          </ul>
        </li>
        <!-- Disbursements -->
        <li class="treeview">
          <a href="#"><i class="fa fa-paper-plane-o"></i> <span>Loan Disbursements</span>
            <span class="pull-right-container"><i class="fa fa-angle-left pull-right"></i></span></a>
          <ul class="treeview-menu">
            <?php if($p['pread']==1): ?>
            <li><a href="<?php echo _murl('LnPendingDisbursement.php',405); ?>"><i class="fa fa-clock-o"></i> Pending Disbursements</a></li>
            <li><a href="<?php echo _murl('LnPendingDisbursemnthist.php',405); ?>"><i class="fa fa-history"></i> History</a></li>
            <?php endif; ?>
          </ul>
        </li>
        <?php if($p['pread']==1): ?>
        <li><a href="<?php echo _murl('listloans.php',405); ?>"><i class="fa fa-th-list"></i> Loan Applications History</a></li>
        <?php endif; ?>
      </ul>
    </li>
    <?php endif; ?>

    <!-- Payments -->
    <?php $p = _perm($link,'Payment'); if($p['pcreate']==1): ?>
    <li class="treeview <?php echo _isMid(408) ? 'active menu-open' : ''; ?>">
      <a href="#"><i class="fa fa-money"></i> <span>Payments</span>
        <span class="pull-right-container"><i class="fa fa-angle-left pull-right"></i></span></a>
      <ul class="treeview-menu">
        <li><a href="<?php echo _murl('Querypayments.php',408); ?>"><i class="fa fa-search"></i> Query Pending</a></li>
        <li><a href="<?php echo _murl('newpayments.php',408); ?>"><i class="fa fa-plus-circle"></i> New Payment</a></li>
        <li><a href="<?php echo _murl('internal_transfer.php',408); ?>"><i class="fa fa-exchange"></i> Internal Transfers</a></li>
        <li><a href="<?php echo _murl('banking.php',408); ?>"><i class="fa fa-university"></i> Bank/Mobile Accounts</a></li>
        <?php if($p['pread']==1): ?>
        <li><a href="<?php echo _murl('listpayment.php',408); ?>"><i class="fa fa-list-alt"></i> List Payments</a></li>
        <li><a href="<?php echo _murl('missedpayment.php',408); ?>"><i class="fa fa-exclamation-circle"></i> Missed Payments</a></li>
        <li><a href="<?php echo _murl('duepayment.php',408); ?>"><i class="fa fa-calendar-times-o"></i> Due/Overdue</a></li>
        <li><a href="<?php echo _murl('unknownpayments.php',408); ?>"><i class="fa fa-question-circle"></i> Unknown Payments</a></li>
        <?php endif; ?>
      </ul>
    </li>
    <?php endif; ?>

    <!-- Reports -->
    <?php $p = _perm($link,'Reports'); if($p['pcreate']==1): ?>
    <li class="treeview <?php echo _isMid(414) ? 'active menu-open' : ''; ?>">
      <a href="#"><i class="fa fa-bar-chart"></i> <span>Reports</span>
        <span class="pull-right-container"><i class="fa fa-angle-left pull-right"></i></span></a>
      <ul class="treeview-menu">
        <?php if($p['pread']==1): ?>
        <li><a href="#"><i class="fa fa-line-chart"></i> Arrears Aging Analysis</a></li>
        <li><a href="#"><i class="fa fa-briefcase"></i> Collections</a></li>
        <li><a href="<?php echo _murl('disbursement_report.php',414); ?>"><i class="fa fa-paper-plane-o"></i> Disbursements</a></li>
        <li><a href="<?php echo _murl('fees_report.php',414); ?>"><i class="fa fa-tags"></i> Fees</a></li>
        <li><a href="#"><i class="fa fa-balance-scale"></i> Outstanding</a></li>
        <li><a href="<?php echo _murl('products_report.php',414); ?>"><i class="fa fa-cubes"></i> Products Reports</a></li>
        <?php endif; ?>
      </ul>
    </li>
    <?php endif; ?>

    <!-- Scheduler -->
    <?php $p = _perm($link,'Reports'); if($p['pcreate']==1): ?>
    <li class="treeview <?php echo _isMid(416) ? 'active menu-open' : ''; ?>">
      <a href="#"><i class="fa fa-calendar"></i> <span>Scheduler</span>
        <span class="pull-right-container"><i class="fa fa-angle-left pull-right"></i></span></a>
      <ul class="treeview-menu">
        <li><a href="<?php echo _murl('add_schedule.php',416); ?>"><i class="fa fa-plus"></i> Add New</a></li>
        <?php if($p['pread']==1): ?>
        <li><a href="<?php echo _murl('schedule_list.php',416); ?>"><i class="fa fa-list"></i> View All</a></li>
        <?php endif; ?>
      </ul>
    </li>
    <?php endif; ?>

    <!-- Accounting -->
    <?php $p = _perm($link,'Accounting'); if($p['pcreate']==1): ?>
    <li class="treeview <?php echo _isMid(415) ? 'active menu-open' : ''; ?>">
      <a href="#"><i class="fa fa-book"></i> <span>Accounting</span>
        <span class="pull-right-container"><i class="fa fa-angle-left pull-right"></i></span></a>
      <ul class="treeview-menu">
        <li><a href="<?php echo _murl('banking.php',415); ?>"><i class="fa fa-university"></i> Bank/Mobile Accounts</a></li>
        <li><a href="<?php echo _murl('internal_transfer.php',415); ?>"><i class="fa fa-exchange"></i> Internal Transfers</a></li>
        <li><a href="<?php echo _murl('journals.php',415); ?>"><i class="fa fa-pencil-square-o"></i> Journal Entries</a></li>
        <li><a href="<?php echo _murl('chart_accounts.php',415); ?>"><i class="fa fa-sitemap"></i> Chart of Accounts</a></li>
        <li><a href="<?php echo _murl('income_statement.php',415); ?>"><i class="fa fa-file-text-o"></i> Income Statement</a></li>
        <li><a href="<?php echo _murl('profit_loss.php',415); ?>"><i class="fa fa-line-chart"></i> Profit / Loss</a></li>
        <?php if($p['pread']==1): ?>
        <li><a href="<?php echo _murl('balance_sheet.php',415); ?>"><i class="fa fa-balance-scale"></i> Balance Sheet</a></li>
        <li><a href="<?php echo _murl('cash_flow_monthly.php',415); ?>"><i class="fa fa-area-chart"></i> Cash Flow Monthly</a></li>
        <?php endif; ?>
      </ul>
    </li>
    <?php endif; ?>

    <!-- Savings Account -->
    <?php $p = _perm($link,'Savings Account'); if($p['pcreate']==1): ?>
    <li class="treeview <?php echo _isMid(410) ? 'active menu-open' : ''; ?>">
      <a href="#"><i class="fa fa-money"></i> <span>Savings Account</span>
        <span class="pull-right-container"><i class="fa fa-angle-left pull-right"></i></span></a>
      <ul class="treeview-menu">
        <?php if($p['pread']==1): ?>
        <li><a href="<?php echo _murl('customer.php',410); ?>"><i class="fa fa-users"></i> Customers</a></li>
        <li><a href="<?php echo _murl('deposit.php',410); ?>"><i class="fa fa-arrow-down"></i> Deposit</a></li>
        <li><a href="<?php echo _murl('withdraw.php',410); ?>"><i class="fa fa-arrow-up"></i> Withdraw</a></li>
        <li><a href="<?php echo _murl('account-statement.php',410); ?>"><i class="fa fa-file-text-o"></i> Account Statement</a></li>
        <?php endif; ?>
      </ul>
    </li>
    <?php endif; ?>

    <!-- Employee -->
    <?php $p = _perm($link,'Employee'); if($p['pcreate']==1): ?>
    <li class="treeview <?php echo _isMid(409) ? 'active menu-open' : ''; ?>">
      <a href="#"><i class="fa fa-id-badge"></i> <span>Employee</span>
        <span class="pull-right-container"><i class="fa fa-angle-left pull-right"></i></span></a>
      <ul class="treeview-menu">
        <li><a href="<?php echo _murl('newemployee.php',409); ?>"><i class="fa fa-user-plus"></i> Add Employee</a></li>
        <?php if($p['pread']==1): ?>
        <li><a href="<?php echo _murl('listemployee.php',409); ?>"><i class="fa fa-list"></i> List Employees</a></li>
        <?php endif; ?>
      </ul>
    </li>
    <?php endif; ?>

    <!-- Message -->
    <?php $p = _perm($link,'Internal Message'); if($p['pcreate']==1): ?>
    <li class="treeview <?php echo _isMid(406) ? 'active menu-open' : ''; ?>">
      <a href="#"><i class="fa fa-comments"></i> <span>Message</span>
        <span class="pull-right-container"><i class="fa fa-angle-left pull-right"></i></span></a>
      <ul class="treeview-menu">
        <li><a href="<?php echo _murl('newmessage.php',406); ?>"><i class="fa fa-pencil"></i> New Message</a></li>
        <?php if($p['pread']==1): ?>
        <li><a href="<?php echo _murl('inboxmessage.php',406); ?>"><i class="fa fa-inbox"></i> Inbox</a></li>
        <li><a href="<?php echo _murl('outboxmessage.php',406); ?>"><i class="fa fa-send-o"></i> Outbox</a></li>
        <?php endif; ?>
      </ul>
    </li>
    <?php endif; ?>

    <!-- Email Panel -->
    <?php $p = _perm($link,'Email Panel'); if($p['pcreate']==1): ?>
    <li class="treeview <?php echo _isMid(402) ? 'active menu-open' : ''; ?>">
      <a href="#"><i class="fa fa-envelope-o"></i> <span>Email Panel</span>
        <span class="pull-right-container"><i class="fa fa-angle-left pull-right"></i></span></a>
      <ul class="treeview-menu">
        <li><a href="<?php echo _murl('newemail.php',402); ?>"><i class="fa fa-paper-plane-o"></i> Send Email</a></li>
        <?php if($p['pread']==1): ?>
        <li><a href="<?php echo _murl('listemail.php',402); ?>"><i class="fa fa-list"></i> List Emails</a></li>
        <?php endif; ?>
      </ul>
    </li>
    <?php endif; ?>

    <!-- Module Permission -->
    <?php $p = _perm($link,'Module Permission'); if($p['pcreate']==1): ?>
    <li class="treeview <?php echo _isMid(413) ? 'active menu-open' : ''; ?>">
      <a href="#"><i class="fa fa-shield"></i> <span>Module Permission</span>
        <span class="pull-right-container"><i class="fa fa-angle-left pull-right"></i></span></a>
      <ul class="treeview-menu">
        <li><a href="<?php echo _murl('add_permission.php',413); ?>"><i class="fa fa-plus"></i> Add Permission</a></li>
        <?php if($p['pread']==1): ?>
        <li><a href="<?php echo _murl('permission_list.php',413); ?>"><i class="fa fa-list"></i> Permission List</a></li>
        <?php endif; ?>
      </ul>
    </li>
    <?php endif; ?>

    <!-- Configs / General Settings -->
    <?php $p = _perm($link,'General Settings'); if($p['pcreate']==1): ?>
    <li class="treeview <?php echo _isMid(411) ? 'active menu-open' : ''; ?>">
      <a href="#"><i class="fa fa-cog"></i> <span>Configs</span>
        <span class="pull-right-container"><i class="fa fa-angle-left pull-right"></i></span></a>
      <ul class="treeview-menu">
        <li><a href="<?php echo _murl('system_set.php',411); ?>"><i class="fa fa-building-o"></i> Company Setup</a></li>
        <?php if($p['pread']==1): ?>
        <li><a href="<?php echo _murl('loansettings.php',411); ?>"><i class="fa fa-sliders"></i> Loan Settings</a></li>
        <?php endif; ?>
        <li><a href="<?php echo _murl('sms.php',411); ?>"><i class="fa fa-mobile"></i> SMS Gateway</a></li>
        <?php if(isset($_SESSION['username']) && $_SESSION['username']==='superadmin'): ?>
        <li><a href="<?php echo _murl('backupdatabase.php',411); ?>"><i class="fa fa-database"></i> Backup Database</a></li>
        <?php endif; ?>
      </ul>
    </li>
    <?php endif; ?>

    <!-- Logout -->
    <li class="sb-logout" style="margin-top:8px;padding-top:6px;border-top:1px solid var(--sb-border);">
      <a href="../logout.php">
        <i class="fa fa-sign-out"></i> <span>Logout</span>
      </a>
    </li>

  </ul><!-- /.sidebar-menu -->

  <!-- ── Theme Switcher ── -->
  <div class="sb-theme-bar">
    <span class="sb-theme-label">Theme</span>
    <span class="sb-swatch" data-theme="light"   title="Light"></span>
    <span class="sb-swatch" data-theme="dark"    title="Dark"></span>
    <span class="sb-swatch" data-theme="classic" title="Classic (Original)"></span>
    <span class="sb-swatch" data-theme="ocean"   title="Ocean"></span>
    <span class="sb-swatch" data-theme="forest"  title="Forest"></span>
    <span class="sb-swatch" data-theme="rose"    title="Rose"></span>
    <span class="sb-swatch" data-theme="violet"  title="Violet"></span>
    <span class="sb-swatch" data-theme="slate"   title="Slate"></span>
  </div>

</section>
</aside>

<script>
(function(){
  var ROOT  = document.documentElement;
  var BODY  = document.body;
  var KEY   = 'sb_theme';
  var swatches = document.querySelectorAll('.sb-swatch');

  function applyTheme(t){
    // AdminLTE uses skin-* classes on body — remove them all first
    BODY.className = BODY.className.replace(/\bskin-\S+/g,'').trim();
    ROOT.setAttribute('data-sb-theme', t);
    // also set on body so CSS cascade works if <body> is the root
    BODY.setAttribute('data-sb-theme', t);
    swatches.forEach(function(s){
      s.classList.toggle('active', s.dataset.theme === t);
    });
    localStorage.setItem(KEY, t);
  }

  swatches.forEach(function(s){
    s.addEventListener('click', function(){ applyTheme(s.dataset.theme); });
  });

  // restore saved or default to dark
  applyTheme(localStorage.getItem(KEY) || 'dark');
})();
</script>
