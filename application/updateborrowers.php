<?php include("include/header.php"); ?>
<div class="wrapper">

<?php include("include/top_bar.php"); ?>
  <!-- Left side column. contains the logo and sidebar -->
<?php include("include/side_bar.php"); ?>
  <!-- Content Wrapper. Contains page content -->
  <div class="content-wrapper">
    
	<!-- Content Header (Page header) -->
    <section class="content-header">
      <h1><img src="../assets/icons/edit.png" width="32px" height="32px" alt="Customers Image"> &nbsp;&nbsp;
        <strong> Update Customer Data </strong>
      </h1>
      <ol class="breadcrumb">
        <li><a href="dashboard.php?id=<?php echo $_SESSION['tid']; ?>"><i class="fa fa-dashcube"></i> Home</a></li>
        <li class="active"> <a href="listborrowers.php?id=<?php echo $_SESSION['tid']; ?>"> Customers Master</a></li>
        <li class="active">Update Customer Info </li>
      </ol>
    </section>
	
	
    <section class="content">
		<?php include("include/updateborrowers_data.php"); ?>
	</section>
</div>	

<?php include("include/footer.php"); ?>