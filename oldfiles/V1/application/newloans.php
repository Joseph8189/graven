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
		<?php
        if(isset($_POST['affordabilityCheck'])) {
            $_SESSION['affordabilityCheck'] = $_POST['affordabilityCheck'];
        }
        if(!isset($_SESSION['name'])){
            $_SESSION['name']=$_POST['name'];
            $_SESSION['surname']=$_POST['surname'];
            $_SESSION['identity']=$_POST['identity'];
        }
        include("include/newloans_data.php");
        ?>
	</section>
</div>	

<?php include("include/footer.php"); ?>

