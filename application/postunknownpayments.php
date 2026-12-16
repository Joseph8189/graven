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
        New Payments
      </h1>
      <ol class="breadcrumb">
        <li><a href="dashboard.php?id=<?php echo $_SESSION['tid']; ?>"><i class="fa fa-dashboard"></i> Home</a></li>
        <li class="active"> <a href="unknownpayments.php?id=<?php echo $_SESSION['tid']; ?>">Unknown Payments</a></li>
        <li class="active">Post Payment</li>
      </ol>
    </section>
	
	
    <section class="content">
		<?php include("include/newunknwonpayments_data.php"); ?>
	</section>
</div>	

<?php include("include/footer.php"); ?>