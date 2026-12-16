<?php
// ── Pre-flight: must have a valid session and either POST data or an active
//    loan-form session key. If not, redirect to applynewloan.php cleanly.
// header.php starts output, so this check MUST come first.
session_start();

$hasPost    = isset($_POST['tab_1']) || isset($_POST['continue']) || isset($_POST['continuetoloanform']) || isset($_POST['affordabilityCheck']);
$hasSession = isset($_SESSION['tab_1']) || isset($_SESSION['continue']) || isset($_SESSION['loanprocfeespending']);
$hasBorrower= isset($_SESSION['id']) && isset($_SESSION['name']);

if (!$hasPost && !$hasSession && !$hasBorrower) {
    // Nothing to show — send the user back to the search page with a message
    $_SESSION['newloan_redirect_msg'] = 'Please search for a customer first before opening the New Loan form.';
    header('Location: applynewloan.php');
    exit;
}

// Store affordability data from POST into session before header outputs anything
if (isset($_POST['affordabilityCheck'])) {
    $_SESSION['affordabilityCheck'] = $_POST['affordabilityCheck'];
}
if (!isset($_SESSION['name']) && isset($_POST['name'])) {
    $_SESSION['name']    = $_POST['name'];
    $_SESSION['surname'] = $_POST['surname'];
    $_SESSION['identity']= $_POST['identity'];
}
?>
<?php include("include/header.php"); ?>
<div class="wrapper">

<?php include("include/top_bar.php"); ?>
  <!-- Left side column. contains the logo and sidebar -->
<?php include("include/side_bar.php"); ?>
  <!-- Content Wrapper. Contains page content -->
<div class="content-wrapper">
    
	<!-- Content Header (Page header) -->
    <section class="content-header">
      <h1>
        New Loan Form
      </h1>
      <ol class="breadcrumb">
        <li><a href="dashboard.php?id=<?php echo $_SESSION['tid']; ?>"><i class="fa fa-dashcube"></i> Home</a> </li>
        <li class="active"> <a href="listloans.php?id=<?php echo $_SESSION['tid']; ?>&&mid=<?php echo base64_encode("405"); ?>">Loans</a> </li>
        <li class="active">New Loan Form </li>
      </ol>
    </section>

    <section class="content">
        <?php include("include/newloans_data.php"); ?>
    </section>
</div>	

<?php include("include/footer.php"); ?>

