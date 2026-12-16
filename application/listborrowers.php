<?php include("include/header.php"); ?>
<div class="wrapper">

<?php include("include/top_bar.php"); ?>
  <!-- Left side column. contains the logo and sidebar -->
<?php include("include/side_bar.php"); ?>
  <!-- Content Wrapper. Contains page content -->
<div class="content-wrapper">
	<!-- Content Header (Page header) -->
    <section class="content-header">
      <h1><img src="../assets/icons/customer.png" width="32px" height="32px" alt="Customers Image"> &nbsp;&nbsp;
        <strong> Customers Master </strong> &raquo; <small> All Customer Accounts </small>
      </h1>
      <ol class="breadcrumb">
        <li><a href="dashboard.php?id=<?php echo $_SESSION['tid']; ?>"><i class="fa fa-dashcube"></i> Overview </a></li>
        <li class="active">List</li>
      </ol>
    </section>
    <section class="content">
		<?php include("include/listborrowers_data.php"); ?>
	</section>
</div>	
<?php include("include/footer.php"); ?>