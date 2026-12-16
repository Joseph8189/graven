<?php
if (!isset($today)) { $today = date('Y-m-d'); }
$currency = isset($_SESSION['currency']) && $_SESSION['currency'] ? $_SESSION['currency'] : 'KES';

$_openRow = mysqli_fetch_assoc(mysqli_query($link,
    "SELECT SUM(amount) AS sa, count(*) AS cnt, SUM(interest_value) AS si,
            SUM(fees) AS sf, SUM(balance) AS sb FROM loan_info WHERE status=''"));
$_dashLoans    = (float)($_openRow['sa']  ?? 0);
$_dashAllLoans = (int)  ($_openRow['cnt'] ?? 0);
$_dashInterest = (float)($_openRow['si']  ?? 0);
$_dashFees     = (float)($_openRow['sf']  ?? 0);
$_dashBalance  = (float)($_openRow['sb']  ?? 0);

$total_principal = $currency.' '.number_format($_dashLoans,    2,'.', ',');
$total_loans     = $currency.' '.number_format($_dashBalance,  2,'.', ',');
$interest_loans  = $currency.' '.number_format($_dashInterest, 2,'.', ',');
$fees_loans      = $currency.' '.number_format($_dashFees,     2,'.', ',');
$allLoans        = $_dashAllLoans;

$missedPayments = mysqli_query($link,
    "SELECT * FROM pay_schedule WHERE schedule<'$today' AND payment<>balance
     AND get_id IN(SELECT id FROM loan_info WHERE status='')");
$_sr = mysqli_fetch_assoc(mysqli_query($link,
    "SELECT count(distinct get_id) AS cnt FROM pay_schedule
     WHERE schedule>'$today' AND payment<>balance
     AND get_id IN(SELECT id FROM loan_info WHERE status='')"));
$loansOnSchedule = (int)($_sr['cnt'] ?? 0);
$_missedCount    = (int)mysqli_num_rows($missedPayments);

$_pr  = mysqli_fetch_assoc(mysqli_query($link,"SELECT SUM(amount_to_pay) AS t FROM payments"));
$_totalPaid = (float)($_pr['t'] ?? 0);
$collections = $currency.' '.number_format($_totalPaid, 2,'.', ',');

$_opr = mysqli_fetch_assoc(mysqli_query($link,
    "SELECT SUM(amount_to_pay) AS t FROM payments
     WHERE account IN(SELECT baccount FROM loan_info WHERE status='')"));
$_openPayments = (float)($_opr['t'] ?? 0);
$totalOutstanding = $currency.' '.number_format(max(0,$_dashBalance-$_openPayments),2,'.', ',');

$_rr = mysqli_fetch_assoc(mysqli_query($link,
    "SELECT SUM(amount) AS t FROM loan_info
     WHERE status NOT IN('DECLINED','Pending','Pending Disbursement')"));
$allPrincipal = $currency.' '.number_format((float)($_rr['t'] ?? 0),2,'.', ',');

$_totalBorrowers  = (int)mysqli_num_rows(mysqli_query($link,"SELECT id FROM borrowers"));
$_activeBorrowers = (int)mysqli_num_rows(mysqli_query($link,
    "SELECT id FROM borrowers WHERE status='Active' AND gender!=''"));

$_fpr = mysqli_fetch_assoc(mysqli_query($link,"SELECT count(*) AS c FROM loan_info WHERE status='P'"));
$_fullyPaidCount = (int)($_fpr['c'] ?? 0);

$_mr = mysqli_fetch_assoc(mysqli_query($link,"SELECT count(*) AS c FROM borrowers WHERE status='Active' AND gender='Male'"));
$_fr = mysqli_fetch_assoc(mysqli_query($link,"SELECT count(*) AS c FROM borrowers WHERE status='Active' AND gender='Female'"));
$maleCount   = (int)($_mr['c'] ?? 0);
$femaleCount = (int)($_fr['c'] ?? 0);
$genderTotal = $maleCount + $femaleCount;
$malePer     = $genderTotal > 0 ? round(($maleCount   / $genderTotal)*100,1) : 0;
$femalePer   = $genderTotal > 0 ? round(($femaleCount / $genderTotal)*100,1) : 0;
?>

<style>
.dash-card { border-radius:4px; margin-bottom:16px; }
.dash-card .box-header { padding:10px 14px; }
.dash-card .box-title  { font-size:13px; font-weight:600; }
.dash-card .box-body   { padding:10px 14px; }
.kpi-box { border-radius:4px; padding:16px 18px; color:#fff; margin-bottom:16px; position:relative; overflow:hidden; }
.kpi-box .kpi-icon { position:absolute; right:14px; top:10px; font-size:52px; opacity:.18; }
.kpi-box h3 { margin:0 0 4px; font-size:22px; font-weight:700; }
.kpi-box p  { margin:0; font-size:12px; opacity:.9; }
.kpi-box a.kpi-footer { display:block; background:rgba(0,0,0,.12); margin:-16px -18px; margin-top:12px; padding:6px 18px; font-size:12px; color:#fff; text-decoration:none; }
.kpi-box a.kpi-footer:hover { background:rgba(0,0,0,.22); }
.alert-btn { border-radius:4px; padding:10px 8px; text-align:center; display:block; color:#555; border:1px solid #ddd; background:#fff; transition:box-shadow .15s; }
.alert-btn:hover { box-shadow:0 2px 8px rgba(0,0,0,.12); color:#333; text-decoration:none; }
.alert-btn i { display:block; margin-bottom:4px; }
.alert-btn .badge { font-size:12px; }
.stat-strip { background:#fff; border-radius:4px; padding:12px 16px; margin-bottom:16px; border:1px solid #e8e8e8; }
.stat-strip .stat-item { text-align:center; }
.stat-strip .stat-num  { font-size:24px; font-weight:700; line-height:1; }
.stat-strip .stat-lbl  { font-size:11px; color:#888; margin-top:3px; }
</style>

<section class="content" style="padding-top:8px;">

<?php
$_hasAlerts = ($borrowers['count(*)']>0 || $pendingLoans['count(*)']>0 ||
               $loansPendingCashout['count(*)']>0 || $reversedPayments['count(*)']>0 ||
               $paymentsDue['count(*)']>0 || $countOverPayments>0);
if ($_hasAlerts): ?>
<div class="row" style="margin-bottom:4px;">
  <div class="col-md-12">
    <div class="box box-warning dash-card" style="border-top:3px solid #f39c12;">
      <div class="box-header with-border">
        <h3 class="box-title"><i class="fa fa-exclamation-triangle text-warning"></i> &nbsp;Action Required</h3>
        <div class="box-tools pull-right"><button class="btn btn-box-tool" data-widget="collapse"><i class="fa fa-minus"></i></button></div>
      </div>
      <div class="box-body">
        <div class="row">
          <?php if($borrowers['count(*)']>0): ?>
          <div class="col-md-2 col-sm-4 col-xs-6" style="padding:6px;">
            <a href="listborrowers.php?id=<?php echo $_SESSION['tid'];?>&mid=<?php echo base64_encode('405');?>&act=pendingBorrowers" class="alert-btn" style="border-left:4px solid #00c0ef;">
              <i class="fa fa-user-plus fa-2x text-info"></i>
              <span class="badge bg-light-blue"><?php echo $borrowers['count(*)'];?></span><br><small>Incomplete Profiles</small>
            </a>
          </div>
          <?php endif; if($pendingLoans['count(*)']>0): ?>
          <div class="col-md-2 col-sm-4 col-xs-6" style="padding:6px;">
            <a href="list_pending_loans.php?id=<?php echo $_SESSION['tid'];?>&mid=<?php echo base64_encode('405');?>" class="alert-btn" style="border-left:4px solid #00a65a;">
              <i class="fa fa-check-square fa-2x text-green"></i>
              <span class="badge bg-green"><?php echo $pendingLoans['count(*)'];?></span><br><small>Pending Approval</small>
            </a>
          </div>
          <?php endif; if($loansPendingCashout['count(*)']>0): ?>
          <div class="col-md-2 col-sm-4 col-xs-6" style="padding:6px;">
            <a href="list_pending_disbursements.php?id=<?php echo $_SESSION['tid'];?>&mid=<?php echo base64_encode('405');?>" class="alert-btn" style="border-left:4px solid #f39c12;">
              <i class="fa fa-money fa-2x text-orange"></i>
              <span class="badge bg-yellow"><?php echo $loansPendingCashout['count(*)'];?></span><br><small>Pending Disbursement</small>
            </a>
          </div>
          <?php endif; if($paymentsDue['count(*)']>0): ?>
          <div class="col-md-2 col-sm-4 col-xs-6" style="padding:6px;">
            <a href="listpayment.php?id=<?php echo $_SESSION['tid'];?>&mid=<?php echo base64_encode('408');?>&act=duePayments" class="alert-btn" style="border-left:4px solid #00c0ef;">
              <i class="fa fa-calendar fa-2x text-info"></i>
              <span class="badge bg-light-blue"><?php echo $paymentsDue['count(*)'];?></span><br><small>Due Today</small>
            </a>
          </div>
          <?php endif; if($reversedPayments['count(*)']>0): ?>
          <div class="col-md-2 col-sm-4 col-xs-6" style="padding:6px;">
            <a href="listpayment.php?id=<?php echo $_SESSION['tid'];?>&mid=<?php echo base64_encode('408');?>&act=reversedPayments" class="alert-btn" style="border-left:4px solid #dd4b39;">
              <i class="fa fa-refresh fa-2x text-red"></i>
              <span class="badge bg-red"><?php echo $reversedPayments['count(*)'];?></span><br><small>Pending Reversal</small>
            </a>
          </div>
          <?php endif; if($countOverPayments>0): ?>
          <div class="col-md-2 col-sm-4 col-xs-6" style="padding:6px;">
            <a href="listpayment.php?id=<?php echo $_SESSION['tid'];?>&mid=<?php echo base64_encode('408');?>&act=overPayments" class="alert-btn" style="border-left:4px solid #605ca8;">
              <i class="fa fa-credit-card fa-2x text-purple"></i>
              <span class="badge bg-purple"><?php echo $countOverPayments;?></span><br><small>Overpaid Loans</small>
            </a>
          </div>
          <?php endif; ?>
        </div>
      </div>
    </div>
  </div>
</div>
<?php endif; ?>

<!-- ===== KPI BOXES ===== -->
<div class="row">
  <div class="col-md-3 col-sm-6 col-xs-12">
    <div class="kpi-box" style="background:linear-gradient(135deg,#00c0ef,#0097bc);">
      <i class="fa fa-users kpi-icon"></i>
      <h3><?php echo $_activeBorrowers;?></h3>
      <p>Active Borrowers &nbsp;<small>(<?php echo $_totalBorrowers;?> total)</small></p>
      <a href="listborrowers.php?tid=<?php echo $_SESSION['tid'];?>&mid=<?php echo base64_encode('403');?>" class="kpi-footer">View All &nbsp;<i class="fa fa-arrow-circle-right"></i></a>
    </div>
  </div>
  <div class="col-md-3 col-sm-6 col-xs-12">
    <div class="kpi-box" style="background:linear-gradient(135deg,#00a65a,#007a42);">
      <i class="fa fa-files-o kpi-icon"></i>
      <h3 style="font-size:18px;"><?php echo $allPrincipal;?></h3>
      <p>Total Principal Released</p>
      <a href="listloans.php?tid=<?php echo $_SESSION['tid'];?>&mid=<?php echo base64_encode('405');?>" class="kpi-footer">View Loans &nbsp;<i class="fa fa-arrow-circle-right"></i></a>
    </div>
  </div>
  <div class="col-md-3 col-sm-6 col-xs-12">
    <div class="kpi-box" style="background:linear-gradient(135deg,#f39c12,#c07d0e);">
      <i class="fa fa-dollar kpi-icon"></i>
      <h3 style="font-size:18px;"><?php echo $collections;?></h3>
      <p>Total Collections <small>(incl. fees)</small></p>
      <a href="listpayment.php?tid=<?php echo $_SESSION['tid'];?>&mid=<?php echo base64_encode('408');?>" class="kpi-footer">View Payments &nbsp;<i class="fa fa-arrow-circle-right"></i></a>
    </div>
  </div>
  <div class="col-md-3 col-sm-6 col-xs-12">
    <div class="kpi-box" style="background:linear-gradient(135deg,#dd4b39,#a8321f);">
      <i class="fa fa-balance-scale kpi-icon"></i>
      <h3 style="font-size:18px;"><?php echo $totalOutstanding;?></h3>
      <p>Total Outstanding (Open)</p>
      <a href="listloans.php?tid=<?php echo $_SESSION['tid'];?>&mid=<?php echo base64_encode('405');?>" class="kpi-footer">View Loans &nbsp;<i class="fa fa-arrow-circle-right"></i></a>
    </div>
  </div>
</div>

<!-- ===== OPEN LOAN BREAKDOWN STRIP ===== -->
<div class="row">
  <div class="col-md-3 col-sm-6 col-xs-12">
    <div class="stat-strip" style="border-left:4px solid #00c0ef;">
      <div class="stat-item">
        <div class="stat-num text-aqua"><?php echo $allLoans;?></div>
        <div class="stat-lbl">Open Loans &nbsp;<small><?php echo $total_loans;?></small></div>
      </div>
    </div>
  </div>
  <div class="col-md-3 col-sm-6 col-xs-12">
    <div class="stat-strip" style="border-left:4px solid #00a65a;">
      <div class="stat-item">
        <div class="stat-num text-green" style="font-size:16px;"><?php echo $total_principal;?></div>
        <div class="stat-lbl">Principal (Open Loans)</div>
      </div>
    </div>
  </div>
  <div class="col-md-3 col-sm-6 col-xs-12">
    <div class="stat-strip" style="border-left:4px solid #f39c12;">
      <div class="stat-item">
        <div class="stat-num text-orange" style="font-size:16px;"><?php echo $interest_loans;?></div>
        <div class="stat-lbl">Interest (Open Loans)</div>
      </div>
    </div>
  </div>
  <div class="col-md-3 col-sm-6 col-xs-12">
    <div class="stat-strip" style="border-left:4px solid #605ca8;">
      <div class="stat-item">
        <div class="stat-num" style="font-size:16px;color:#605ca8;"><?php echo $fees_loans;?></div>
        <div class="stat-lbl">Fees (Open Loans)</div>
      </div>
    </div>
  </div>
</div>

<!-- ===== PORTFOLIO STATUS BAR ===== -->
<div class="row">
  <div class="col-md-12">
    <div class="box dash-card" style="border-top:3px solid #3c8dbc;">
      <div class="box-header with-border">
        <h3 class="box-title"><i class="fa fa-bar-chart text-blue"></i> &nbsp;Loan Portfolio Status</h3>
        <div class="box-tools pull-right"><button class="btn btn-box-tool" data-widget="collapse"><i class="fa fa-minus"></i></button></div>
      </div>
      <div class="box-body" style="padding:10px 16px;">
        <div class="row">
          <div class="col-md-3 col-sm-6" style="text-align:center;padding:8px;">
            <div style="font-size:28px;font-weight:700;color:#00a65a;"><?php echo $loansOnSchedule;?></div>
            <div style="font-size:11px;color:#888;"><i class="fa fa-check-circle text-green"></i> On Schedule</div>
          </div>
          <div class="col-md-3 col-sm-6" style="text-align:center;padding:8px;border-left:1px solid #f0f0f0;">
            <div style="font-size:28px;font-weight:700;color:#00c0ef;"><?php echo $paymentsDue['count(*)'];?></div>
            <div style="font-size:11px;color:#888;"><i class="fa fa-calendar text-aqua"></i> Due Today</div>
          </div>
          <div class="col-md-3 col-sm-6" style="text-align:center;padding:8px;border-left:1px solid #f0f0f0;">
            <div style="font-size:28px;font-weight:700;color:#f39c12;"><?php echo $_missedCount;?></div>
            <div style="font-size:11px;color:#888;"><i class="fa fa-exclamation-circle text-yellow"></i> Missed Repayments</div>
          </div>
          <div class="col-md-3 col-sm-6" style="text-align:center;padding:8px;border-left:1px solid #f0f0f0;">
            <div style="font-size:28px;font-weight:700;color:#00a65a;"><?php echo $_fullyPaidCount;?></div>
            <div style="font-size:11px;color:#888;"><i class="fa fa-check text-green"></i> Fully Paid Loans</div>
          </div>
        </div>
      </div>
    </div>
  </div>
</div>

<small class="text-muted">* Total Collections includes deductible fees — may differ from <a href="#">View Repayments</a>.</small>
<br><br>

</section>

<!-- ===== ROW 1: Loans Released | Collections | Outstanding (3 across) ===== -->
<div class="row">
  <div class="col-md-4">
    <div class="box dash-card" style="border-top:3px solid #D72828;">
      <div class="box-header with-border">
        <h3 class="box-title"><i class="fa fa-bar-chart text-red"></i> Loans Released <small class="text-muted">Monthly</small></h3>
        <div class="box-tools pull-right"><button class="btn btn-box-tool" data-widget="collapse"><i class="fa fa-minus"></i></button></div>
      </div>
      <div class="box-body"><canvas id="loanReleasedChart" height="180"></canvas></div>
    </div>
  </div>
  <div class="col-md-4">
    <div class="box dash-card" style="border-top:3px solid #3C8DBC;">
      <div class="box-header with-border">
        <h3 class="box-title"><i class="fa fa-line-chart text-blue"></i> Collections <small class="text-muted">Monthly</small></h3>
        <div class="box-tools pull-right"><button class="btn btn-box-tool" data-widget="collapse"><i class="fa fa-minus"></i></button></div>
      </div>
      <div class="box-body"><canvas id="loanCollectedChart" height="180"></canvas></div>
    </div>
  </div>
  <div class="col-md-4">
    <div class="box dash-card" style="border-top:3px solid #f39c12;">
      <div class="box-header with-border">
        <h3 class="box-title"><i class="fa fa-area-chart text-orange"></i> Outstanding <small class="text-muted">Monthly</small></h3>
        <div class="box-tools pull-right"><button class="btn btn-box-tool" data-widget="collapse"><i class="fa fa-minus"></i></button></div>
      </div>
      <div class="box-body"><canvas id="loanOutstandingBalanceChart" height="180"></canvas></div>
    </div>
  </div>
</div>

<!-- ===== ROW 2: Principal Outstanding | Interest Outstanding ===== -->
<div class="row">
  <div class="col-md-6">
    <div class="box dash-card" style="border-top:3px solid #00a65a;">
      <div class="box-header with-border">
        <h3 class="box-title"><i class="fa fa-area-chart text-green"></i> Principal Outstanding <small class="text-muted">Monthly</small></h3>
        <div class="box-tools pull-right"><button class="btn btn-box-tool" data-widget="collapse"><i class="fa fa-minus"></i></button></div>
      </div>
      <div class="box-body"><canvas id="loanPrincipalOutstandingBalanceChart" height="160"></canvas></div>
    </div>
  </div>
  <div class="col-md-6">
    <div class="box dash-card" style="border-top:3px solid #f39c12;">
      <div class="box-header with-border">
        <h3 class="box-title"><i class="fa fa-area-chart text-orange"></i> Interest Outstanding <small class="text-muted">Monthly</small></h3>
        <div class="box-tools pull-right"><button class="btn btn-box-tool" data-widget="collapse"><i class="fa fa-minus"></i></button></div>
      </div>
      <div class="box-body"><canvas id="loanInterestOutstandingBalanceChart" height="160"></canvas></div>
    </div>
  </div>
</div>

<!-- ===== ROW 3: Fees Outstanding | Cumulative Open Loans ===== -->
<div class="row">
  <div class="col-md-6">
    <div class="box dash-card" style="border-top:3px solid #605ca8;">
      <div class="box-header with-border">
        <h3 class="box-title"><i class="fa fa-bar-chart" style="color:#605ca8;"></i> Fees Outstanding <small class="text-muted">Monthly</small></h3>
        <div class="box-tools pull-right"><button class="btn btn-box-tool" data-widget="collapse"><i class="fa fa-minus"></i></button></div>
      </div>
      <div class="box-body"><canvas id="loanFeesPrincipalDueChart" height="160"></canvas></div>
    </div>
  </div>
  <div class="col-md-6">
    <div class="box dash-card" style="border-top:3px solid #3C8DBC;">
      <div class="box-header with-border">
        <h3 class="box-title"><i class="fa fa-line-chart text-blue"></i> Open Loans Cumulative <small class="text-muted">Monthly</small></h3>
        <div class="box-tools pull-right"><button class="btn btn-box-tool" data-widget="collapse"><i class="fa fa-minus"></i></button></div>
      </div>
      <div class="box-body"><canvas id="loanOpenChart" height="160"></canvas></div>
    </div>
  </div>
</div>

<!-- ===== ROW 4: Released vs Declined (bar) | Repayments Collected (bar) ===== -->
<div class="row">
  <div class="col-md-6">
    <div class="box dash-card" style="border-top:3px solid #D72828;">
      <div class="box-header with-border">
        <h3 class="box-title"><i class="fa fa-bar-chart text-red"></i> Released vs Declined <small class="text-muted">Monthly Count</small></h3>
        <div class="box-tools pull-right"><button class="btn btn-box-tool" data-widget="collapse"><i class="fa fa-minus"></i></button></div>
      </div>
      <div class="box-body"><canvas id="numLoansReleasedChart" height="200"></canvas></div>
    </div>
  </div>
  <div class="col-md-6">
    <div class="box dash-card" style="border-top:3px solid #3C8DBC;">
      <div class="box-header with-border">
        <h3 class="box-title"><i class="fa fa-bar-chart text-blue"></i> Repayments Collected <small class="text-muted">Monthly Total</small></h3>
        <div class="box-tools pull-right"><button class="btn btn-box-tool" data-widget="collapse"><i class="fa fa-minus"></i></button></div>
      </div>
      <div class="box-body"><canvas id="numRepaymentsCollectedChart" height="200"></canvas></div>
    </div>
  </div>
</div>

<!-- ===== ROW 5: Fully Paid (bar) | Open Loans Status (pie) ===== -->
<div class="row">
  <div class="col-md-6">
    <div class="box dash-card" style="border-top:3px solid #00a65a;">
      <div class="box-header with-border">
        <h3 class="box-title"><i class="fa fa-bar-chart text-green"></i> Fully Paid Loans <small class="text-muted">Monthly</small></h3>
        <div class="box-tools pull-right"><button class="btn btn-box-tool" data-widget="collapse"><i class="fa fa-minus"></i></button></div>
      </div>
      <div class="box-body"><canvas id="numLoansFullyPaidCollectedChart" height="200"></canvas></div>
    </div>
  </div>
  <div class="col-md-6">
    <div class="box dash-card" style="border-top:3px solid #00c0ef;">
      <div class="box-header with-border">
        <h3 class="box-title"><i class="fa fa-pie-chart text-aqua"></i> Open Loans Status <small class="text-muted">To Date</small></h3>
        <div class="box-tools pull-right"><button class="btn btn-box-tool" data-widget="collapse"><i class="fa fa-minus"></i></button></div>
      </div>
      <div class="box-body" style="text-align:center;">
        <canvas id="openLoansStatusChart" height="200"></canvas>
        <ul class="list-inline" style="margin-top:8px;font-size:12px;">
          <li><i class="fa fa-circle text-green"></i> On Schedule (<?php echo $loansOnSchedule;?>)</li>
          <li><i class="fa fa-circle text-aqua"></i> Due Today (<?php echo $paymentsDue['count(*)'];?>)</li>
          <li><i class="fa fa-circle text-yellow"></i> Missed (<?php echo $_missedCount;?>)</li>
          <li><i class="fa fa-circle text-red"></i> Past Maturity (0)</li>
        </ul>
      </div>
    </div>
  </div>
</div>

<!-- ===== ROW 6: Rate of Return | Gender Doughnut ===== -->
<div class="row">
  <div class="col-md-6">
    <div class="box dash-card" style="border-top:3px solid #dd4b39;">
      <div class="box-header with-border">
        <h3 class="box-title"><i class="fa fa-percent text-red"></i> Rate of Return % <small class="text-muted">All Time</small></h3>
        <div class="box-tools pull-right"><button class="btn btn-box-tool" data-widget="collapse"><i class="fa fa-minus"></i></button></div>
      </div>
      <div class="box-body">
        <?php
        $_rp1 = (float)(mysqli_fetch_assoc(mysqli_query($link,"SELECT SUM(amount) AS v FROM loan_info WHERE status NOT IN('DECLINED','Pending','Pending Disbursement')"))['v'] ?? 0);
        $_rc1 = $_totalPaid;
        $_rp1pct = $_rp1>0 ? min(100,round(($_rc1/$_rp1)*100,1)) : 0;
        $_rp2pct = $_dashLoans>0 ? min(100,round(($_openPayments/$_dashLoans)*100,1)) : 0;
        $_rp3 = (float)(mysqli_fetch_assoc(mysqli_query($link,"SELECT SUM(amount) AS v FROM loan_info WHERE status='P'"))['v'] ?? 0);
        $_rc3 = (float)(mysqli_fetch_assoc(mysqli_query($link,"SELECT SUM(amount_to_pay) AS v FROM payments WHERE account IN(SELECT baccount FROM loan_info WHERE status='P')"))['v'] ?? 0);
        $_rp3pct = $_rp3>0 ? min(100,round(($_rc3/$_rp3)*100,1)) : 0;
        ?>
        <p class="text-muted" style="font-size:12px;margin-bottom:10px;">Collections ÷ Principal Released</p>
        <div class="progress-group">
          <span class="progress-text">All Loans</span><span class="progress-number"><b><?php echo $_rp1pct;?>%</b></span>
          <div class="progress sm"><div class="progress-bar progress-bar-aqua" style="width:<?php echo $_rp1pct;?>%"></div></div>
        </div>
        <div class="progress-group">
          <span class="progress-text">Open Loans</span><span class="progress-number"><b><?php echo $_rp2pct;?>%</b></span>
          <div class="progress sm"><div class="progress-bar progress-bar-yellow" style="width:<?php echo $_rp2pct;?>%"></div></div>
        </div>
        <div class="progress-group">
          <span class="progress-text">Fully Paid</span><span class="progress-number"><b><?php echo $_rp3pct;?>%</b></span>
          <div class="progress sm"><div class="progress-bar progress-bar-green" style="width:<?php echo $_rp3pct;?>%"></div></div>
        </div>
        <div class="progress-group">
          <span class="progress-text">Default</span><span class="progress-number"><b>0%</b></span>
          <div class="progress sm"><div class="progress-bar progress-bar-red" style="width:0%"></div></div>
        </div>
      </div>
    </div>
  </div>
  <div class="col-md-6">
    <div class="box dash-card" style="border-top:3px solid #dd4b39;">
      <div class="box-header with-border">
        <h3 class="box-title"><i class="fa fa-pie-chart text-red"></i> Active Borrowers by Gender <small class="text-muted">All Time</small></h3>
        <div class="box-tools pull-right"><button class="btn btn-box-tool" data-widget="collapse"><i class="fa fa-minus"></i></button></div>
      </div>
      <div class="box-body" style="text-align:center;">
        <canvas id="genderChart" height="220"></canvas>
        <ul class="list-inline" style="margin-top:8px;font-size:12px;">
          <li><i class="fa fa-circle" style="color:#00B4F0;"></i> Male (<?php echo $maleCount;?> &mdash; <?php echo $malePer;?>%)</li>
          <li><i class="fa fa-circle" style="color:#FF17E4;"></i> Female (<?php echo $femaleCount;?> &mdash; <?php echo $femalePer;?>%)</li>
        </ul>
      </div>
    </div>
  </div>
</div>

<script>
$(function(){
    Chart.defaults.global.scaleLabel = function(l){ return l.value.toString().replace(/\B(?=(\d{3})+(?!\d))/g,","); };
    Chart.defaults.global.multiTooltipTemplate = function(l){ return l.datasetLabel+': '+l.value.toString().replace(/\B(?=(\d{3})+(?!\d))/g,","); };

    var lineOpts = {
        showScale:true, scaleShowGridLines:true, scaleGridLineColor:"rgba(0,0,0,.05)",
        scaleGridLineWidth:1, scaleShowHorizontalLines:true, scaleShowVerticalLines:true,
        bezierCurve:true, bezierCurveTension:0.3, pointDot:true, pointDotRadius:4,
        pointDotStrokeWidth:1, pointHitDetectionRadius:20, datasetStroke:true,
        datasetStrokeWidth:3, datasetFill:true, maintainAspectRatio:false, responsive:true,
        tooltipTemplate:"<%= datasetLabel %> - <%= value.toLocaleString() %>"
    };
    var barOpts = {
        scaleBeginAtZero:true, scaleShowGridLines:true, scaleGridLineColor:"rgba(0,0,0,.05)",
        scaleGridLineWidth:1, scaleShowHorizontalLines:true, scaleShowVerticalLines:true,
        barShowStroke:true, barStrokeWidth:2, barValueSpacing:4, barDatasetSpacing:1,
        maintainAspectRatio:false, responsive:true
    };
    var pieOpts = {
        segmentShowStroke:true, segmentStrokeColor:"#fff", segmentStrokeWidth:2,
        percentageInnerCutout:50, animationSteps:60, animationEasing:"easeOutBounce",
        animateRotate:true, animateScale:false, responsive:true, maintainAspectRatio:false
    };

    <?php
    $_cm=$_cl=$_cpc=$_clob=$_cliob=$_clpob=$_clfd=$_cnl=$_cnld=$_ccl=$_clpu=$_cpt=[];
    for($i=0;$i<12;$i++){
        $_cm[]  = date('M Y',strtotime("-$i month"));
        $_cmo   = date('Y-m', strtotime("-$i month"));
        $_cld   = date('Y-m-t',strtotime("-$i month"))." 23:59:59";
        $_r=mysqli_fetch_assoc(mysqli_query($link,"SELECT count(*) AS v FROM loan_info WHERE id IN(SELECT loan FROM loan_statuses WHERE status='' AND added_date<='$_cld')"));
        $_ccl[]=(int)($_r['v']??0);
        $_r=mysqli_fetch_assoc(mysqli_query($link,"SELECT sum(amount) AS v FROM loan_info WHERE id IN(SELECT loan FROM loan_statuses WHERE status='' AND added_date LIKE '$_cmo%')"));
        $_cl[]=(float)($_r['v']??0);
        $_r=mysqli_fetch_assoc(mysqli_query($link,"SELECT count(*) AS v FROM loan_info WHERE id IN(SELECT loan FROM loan_statuses WHERE status='P' AND added_date LIKE '$_cmo%')"));
        $_clpu[]=(int)($_r['v']??0);
        $_r=mysqli_fetch_assoc(mysqli_query($link,"SELECT count(*) AS v FROM loan_info WHERE id IN(SELECT loan FROM loan_statuses WHERE status='' AND added_date LIKE '$_cmo%')"));
        $_cnl[]=(int)($_r['v']??0);
        $_r=mysqli_fetch_assoc(mysqli_query($link,"SELECT count(*) AS v FROM loan_info WHERE id IN(SELECT loan FROM loan_statuses WHERE status='DECLINED' AND added_date LIKE '$_cmo%')"));
        $_cnld[]=(int)($_r['v']??0);
        $_r=mysqli_fetch_assoc(mysqli_query($link,"SELECT count(distinct account) AS v FROM payments WHERE pay_date LIKE '$_cmo%'"));
        $_cpc[]=(int)($_r['v']??0);
        $_r=mysqli_fetch_assoc(mysqli_query($link,"SELECT sum(amount_to_pay) AS v FROM payments WHERE pay_date LIKE '$_cmo%'"));
        $_cpt[]=(float)($_r['v']??0);
        $_r=mysqli_fetch_assoc(mysqli_query($link,"SELECT sum(balance)-sum(payment) AS v FROM pay_schedule WHERE schedule LIKE '$_cmo%' AND get_id IN(SELECT id FROM loan_info WHERE status='')"));
        $_clob[]=(float)($_r['v']??0);
        $_r=mysqli_fetch_assoc(mysqli_query($link,"SELECT sum(principal_due)-sum(principal_payment) AS v FROM pay_schedule WHERE schedule LIKE '$_cmo%' AND get_id IN(SELECT id FROM loan_info WHERE status='')"));
        $_clpob[]=(float)($_r['v']??0);
        $_r=mysqli_fetch_assoc(mysqli_query($link,"SELECT sum(interest)-sum(interest_payment) AS v FROM pay_schedule WHERE schedule LIKE '$_cmo%' AND get_id IN(SELECT id FROM loan_info WHERE status='')"));
        $_cliob[]=(float)($_r['v']??0);
        $_r=mysqli_fetch_assoc(mysqli_query($link,"SELECT sum(fees)-sum(fees_payment) AS v FROM pay_schedule WHERE schedule LIKE '$_cmo%' AND get_id IN(SELECT id FROM loan_info WHERE status='')"));
        $_clfd[]=(float)($_r['v']??0);
    }
    $loanMonths   = json_encode(array_reverse($_cm));
    $loanAmounts  = json_encode(array_reverse($_cl));
    $paymentCount = json_encode(array_reverse($_cpc));
    $loanOutstandingBalanceChart         = json_encode(array_reverse($_clob));
    $loanPrincipalOutstandingBalanceChart= json_encode(array_reverse($_clpob));
    $loanInterestOutstandingBalanceChart = json_encode(array_reverse($_cliob));
    $loanFeesDueChart                   = json_encode(array_reverse($_clfd));
    $numLoans         = json_encode(array_reverse($_cnl));
    $numLoansDeclined = json_encode(array_reverse($_cnld));
    $cumulativeLoans  = json_encode(array_reverse($_ccl));
    $fullyPaidUpLoans = json_encode(array_reverse($_clpu));
    $totalPaymentsReceived = json_encode(array_reverse($_cpt));
    ?>

    var months = <?php echo $loanMonths; ?>;

    /* ---- Loans Released (Bar) ---- */
    new Chart($("#loanReleasedChart").get(0).getContext("2d")).Bar({
        labels: months,
        datasets:[{
            label:"Loans Released", fillColor:"rgba(215,40,40,0.7)",
            strokeColor:"rgba(215,40,40,0.9)", highlightFill:"rgba(215,40,40,0.9)",
            highlightStroke:"rgba(215,40,40,1)", data:<?php echo $loanAmounts;?>
        }]
    }, barOpts);

    /* ---- Collections (Line) ---- */
    new Chart($("#loanCollectedChart").get(0).getContext("2d")).Line({
        labels: months,
        datasets:[{
            label:"Collections", fillColor:"rgba(60,141,188,0.15)",
            strokeColor:"rgba(60,141,188,0.9)", pointColor:"#3C8DBC",
            pointStrokeColor:"#fff", pointHighlightFill:"#fff",
            pointHighlightStroke:"rgba(60,141,188,1)", data:<?php echo $paymentCount;?>
        }]
    }, lineOpts);

    /* ---- Outstanding (Area) ---- */
    new Chart($("#loanOutstandingBalanceChart").get(0).getContext("2d")).Line({
        labels: months,
        datasets:[{
            label:"Outstanding", fillColor:"rgba(243,156,18,0.2)",
            strokeColor:"rgba(243,156,18,0.9)", pointColor:"#f39c12",
            pointStrokeColor:"#fff", pointHighlightFill:"#fff",
            pointHighlightStroke:"rgba(243,156,18,1)", data:<?php echo $loanOutstandingBalanceChart;?>
        }]
    }, lineOpts);

    /* ---- Principal Outstanding (Area) ---- */
    new Chart($("#loanPrincipalOutstandingBalanceChart").get(0).getContext("2d")).Line({
        labels: months,
        datasets:[{
            label:"Principal Outstanding", fillColor:"rgba(0,166,90,0.15)",
            strokeColor:"rgba(0,166,90,0.9)", pointColor:"#00a65a",
            pointStrokeColor:"#fff", pointHighlightFill:"#fff",
            pointHighlightStroke:"rgba(0,166,90,1)", data:<?php echo $loanPrincipalOutstandingBalanceChart;?>
        }]
    }, lineOpts);

    /* ---- Interest Outstanding (Area) ---- */
    new Chart($("#loanInterestOutstandingBalanceChart").get(0).getContext("2d")).Line({
        labels: months,
        datasets:[{
            label:"Interest Outstanding", fillColor:"rgba(243,156,18,0.15)",
            strokeColor:"rgba(243,156,18,0.9)", pointColor:"#f39c12",
            pointStrokeColor:"#fff", pointHighlightFill:"#fff",
            pointHighlightStroke:"rgba(243,156,18,1)", data:<?php echo $loanInterestOutstandingBalanceChart;?>
        }]
    }, lineOpts);

    /* ---- Fees Outstanding (Bar) ---- */
    new Chart($("#loanFeesPrincipalDueChart").get(0).getContext("2d")).Bar({
        labels: months,
        datasets:[{
            label:"Fees Outstanding", fillColor:"rgba(96,92,168,0.7)",
            strokeColor:"rgba(96,92,168,0.9)", highlightFill:"rgba(96,92,168,0.9)",
            highlightStroke:"rgba(96,92,168,1)", data:<?php echo $loanFeesDueChart;?>
        }]
    }, barOpts);

    /* ---- Cumulative Open Loans (Line) ---- */
    new Chart($("#loanOpenChart").get(0).getContext("2d")).Line({
        labels: months,
        datasets:[{
            label:"Open Loans", fillColor:"rgba(60,141,188,0.1)",
            strokeColor:"rgba(60,141,188,0.9)", pointColor:"#3C8DBC",
            pointStrokeColor:"#fff", pointHighlightFill:"#fff",
            pointHighlightStroke:"rgba(60,141,188,1)", data:<?php echo $cumulativeLoans;?>
        }]
    }, lineOpts);

    /* ---- Released vs Declined (Grouped Bar) ---- */
    new Chart($("#numLoansReleasedChart").get(0).getContext("2d")).Bar({
        labels: months,
        datasets:[
            { label:"Released", fillColor:"rgba(215,40,40,0.7)", strokeColor:"rgba(215,40,40,0.9)",
              highlightFill:"rgba(215,40,40,0.9)", highlightStroke:"rgba(215,40,40,1)", data:<?php echo $numLoans;?> },
            { label:"Declined", fillColor:"rgba(212,219,0,0.7)", strokeColor:"rgba(212,219,0,0.9)",
              highlightFill:"rgba(212,219,0,0.9)", highlightStroke:"rgba(212,219,0,1)", data:<?php echo $numLoansDeclined;?> }
        ]
    }, barOpts);

    /* ---- Repayments Collected (Bar) ---- */
    new Chart($("#numRepaymentsCollectedChart").get(0).getContext("2d")).Bar({
        labels: months,
        datasets:[{
            label:"Repayments", fillColor:"rgba(60,141,188,0.7)",
            strokeColor:"rgba(60,141,188,0.9)", highlightFill:"rgba(60,141,188,0.9)",
            highlightStroke:"rgba(60,141,188,1)", data:<?php echo $totalPaymentsReceived;?>
        }]
    }, barOpts);

    /* ---- Fully Paid Loans (Bar) ---- */
    new Chart($("#numLoansFullyPaidCollectedChart").get(0).getContext("2d")).Bar({
        labels: months,
        datasets:[{
            label:"Fully Paid", fillColor:"rgba(0,166,90,0.7)",
            strokeColor:"rgba(0,166,90,0.9)", highlightFill:"rgba(0,166,90,0.9)",
            highlightStroke:"rgba(0,166,90,1)", data:<?php echo $fullyPaidUpLoans;?>
        }]
    }, barOpts);

    /* ---- Open Loans Status (Pie) ---- */
    new Chart($("#openLoansStatusChart").get(0).getContext("2d")).Pie([
        { value:<?php echo $loansOnSchedule;?>,  color:"#00DB1A", highlight:"#00DB1A", label:"On Schedule" },
        { value:<?php echo $paymentsDue['count(*)'];?>, color:"#00c0ef", highlight:"#00c0ef", label:"Due Today" },
        { value:<?php echo $_missedCount;?>,      color:"#D4DB00", highlight:"#D4DB00", label:"Missed" },
        { value:0, color:"#C390D4", highlight:"#C390D4", label:"In Arrears" },
        { value:0, color:"#DB0000", highlight:"#DB0000", label:"Past Maturity" }
    ], pieOpts);

    /* ---- Gender Doughnut ---- */
    new Chart($("#genderChart").get(0).getContext("2d")).Doughnut([
        { value:<?php echo $malePer;?>,   color:"#00B4F0", highlight:"#00B4F0", label:"Male %" },
        { value:<?php echo $femalePer;?>, color:"#FF17E4", highlight:"#FF17E4", label:"Female %" }
    ], pieOpts);

});
</script>
<script type="text/javascript">
    $(".numeric").numeric();
    $(".positive").numeric({negative:false});
    $(".positive-integer").numeric({decimal:false,negative:false});
    $(".negative-integer").numeric({decimal:false,negative:true});
    $(".decimal-2-places").numeric({decimalPlaces:2});
    $(".decimal-4-places").numeric({decimalPlaces:4});
    $("#remove").click(function(e){ e.preventDefault(); $(".numeric,.positive,.positive-integer,.decimal-2-places,.decimal-4-places").removeNumeric(); });
</script>
<script type="text/javascript">
    $('#form').on('submit',function(e){
        $('.submit-button').prop('disabled',true);
        $('.submit-button').html('<i class="fa fa-spinner fa-spin"></i> Please wait..');
        return true;
    });
</script>
