<?php include("include/header.php"); ?>
<div class="wrapper">

<?php include("include/top_bar.php"); ?>
  <!-- Left side column. contains the logo and sidebar -->
<?php include("include/side_bar.php"); ?>
  <!-- Content Wrapper. Contains page content -->
<div class="content-wrapper">

	<!-- Content Header (Page header) -->
    <section class="content-header">
      <ol class="breadcrumb">
        <li><a href="dashboard.php?id=<?php echo $_SESSION['tid']; ?>"><i class="fa fa-dashcube"></i> Overview </a></li>
        <li class="active"> <a href="listborrowers.php?id=<?php echo $_SESSION['tid']; ?>"> Customers Master </a></li>
        <li class="active"> Customer File </li>
      </ol>
    </section>
    <section class="content">
		<?php include("include/viewborrowers_data.php"); ?>
        <?php include("modal/listloans_modal_single.php"); ?>
	</section>
</div>
<?php include("include/footer.php"); ?>
