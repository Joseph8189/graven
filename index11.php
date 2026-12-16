<?php
$install = file_exists(__DIR__ . '/config/connect.php');

if ($install == false) {

    header("location:application/install/index.php");

} else {
    session_start();
    error_reporting(E_ALL);
    $day = date("d");
    $month = date("m");
    $year = date("Y");
    $datein = cal_days_in_month(CAL_GREGORIAN, $month, $year);
    /*if ($day == $datein) {
        include("application/alert_sender/sms_charges.php");
    } else {
        //empty action
    }*/
    include "config/connect.php";
    ?>
    <html>
    <head>
        <meta charset="utf-8">
        <meta http-equiv="X-UA-Compatible" content="IE=edge">


        <?php
        $call = mysqli_query($link, "SELECT * FROM systemset");
        if (mysqli_num_rows($call) == 0) {
            echo "<script>alert('Data Not Found!'); </script>";
        } else {
            while ($row = mysqli_fetch_assoc($call)) {
                ?>
                <title> Lime360 | Login </title>
            <?php }
        } ?>

        <?php
        $call = mysqli_query($link, "SELECT * FROM systemset");
        if (mysqli_num_rows($call) == 0) {
            echo "<script>alert('Data Not Found!'); </script>";
        } else {
            while ($row = mysqli_fetch_assoc($call)) {
                ?>

                <link href="assets/sysimages/limefavi1.png" rel="icon" type="dist/img">
            <?php }
        } ?>

        <meta content="width=device-width, initial-scale=1, maximum-scale=1, user-scalable=no" name="viewport">
        <!-- Bootstrap 3.3.6 -->
        <link rel="stylesheet" href="bootstrap/css/bootstrap.min.css">
        <!-- Font Awesome -->
        <link rel="stylesheet"
              href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/4.5.0/css/font-awesome.min.css">
        <!-- Ionicons -->
        <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/ionicons/2.0.1/css/ionicons.min.css">
        <!-- Theme style -->
        <link rel="stylesheet" href="dist/css/AdminLTE.min.css">
        <!-- iCheck -->
        <link rel="stylesheet" href="plugins/iCheck/square/blue.css">
        <!-- HTML5 Shim and Respond.js IE8 support of HTML5 elements and media queries -->
        <!-- WARNING: Respond.js doesn't work if you view the page via file:// -->
        <!--[if lt IE 9]>
        <script src="https://oss.maxcdn.com/html5shiv/3.7.3/html5shiv.min.js"></script>
        <script src="https://oss.maxcdn.com/respond/1.4.2/respond.min.js"></script>
        <![endif]-->
        <style type="text/css">
            <!--
            .style1 {
                color: #FF0000;
                font-weight: bold;
            }

            -->
        </style>
    </head>
    <body class="hold-transition login-page">
    <div class="login-box"><!-- 
        <div class="login-logo">
            <?php
            $call = mysqli_query($link, "SELECT * FROM systemset");
            if (mysqli_num_rows($call) == 0) {
                echo "<script>alert('Data Not Found!'); </script>";
            } else {
                while ($row = mysqli_fetch_assoc($call)) {
                    $_SESSION['systemId']=$row['sysid'];
                    ?>
                    <a href="index.php"> <img src="img/<?php echo $row ['image']; ?>"
                                              alt="User Image"></a>
                <?php }
            } ?>
        </div>
        /.login-logo -->
        <div class="login-box-body">
		    <div class="row">
				<div class="col-md-6">
				    <img src="image/GRAZURI2.jpg" width="100%" height="100%" alt="logo" id="login-bg-img">
			    </div>&nbsp; 
							<span align="right">
								   <a href="index.php"> <img src="assets/sysimages/limelogo.PNG"  width="70px" height="30px" alt="Logo Image"></a>
							</span>&nbsp;<span style="border-left: 2px dotted #000;
														   height: 30px;
														   left: 10%;
														   top: 0;">
													</span>&nbsp;
							<span style="align: left;>
								   <a href="index.php"> <img src="assets/sysimages/grazlogo1.jpg"  width="70px" height="30px" alt="Logo Image"></a>
							</span>
				<div class="col-md-5">

						<p class="login-box-msg"><br/><br/>
						<br/><strong> <span style="font-size:28px;"> Welcome Back </span></strong>
						<br/> Sign in to your Lime360 account </p>

						<form class="form" method="post" enctype="multipart/form-data">

							<?php
							//include("emailfunc.php");
								if (isset($_POST['submit'])) {
									$username = mysqli_real_escape_string($link, $_POST['username']);
									$pass = mysqli_real_escape_string($link, $_POST['pass']);
									$encrypt = base64_encode($pass);

									//$query = mysqli_query($link, "SELECT * FROM user WHERE username = '$username' AND password = '$encrypt'") or die(mysqli_error($link));
									$query = mysqli_query($link, "SELECT * FROM user WHERE username = '$username'") or die(mysqli_error($link));
									$numberOfRows = mysqli_num_rows($query);
									$user_row = mysqli_fetch_array($query);
									$userid = $user_row['id'];
									$branch = $user_row['branch'];
									$role = $user_row['role'];
									//$email = $user_row['email'];
									//echo $numberOfRows;
									//exit();
									
									//$numberOfRows = mysqli_num_rows($query);
									//$passkey =  $encrypt;
									//echo $name;
									//exit()
									$numberOfRows = mysqli_num_rows($query);
									if ($numberOfRows == 0) {
										//echo '<hr>';
										echo '<p style="color:RED;"> Invalid Username or Password. Please try again. </p>';
										//echo '<hr>';
									} else {
									//$sql = mysqli_query($link,"UPDATE user SET Signal='On' WHERE Email = '$email'") or die(mysqli_error($link));
										echo '<hr>';
										echo '<div class="alert alert-success"> You have Successfully Login </div>';
										$_SESSION['tid'] = $userid;
										$_SESSION['branch'] = $branch;
										$_SESSION['userrole'] = $role;
										echo "<script>window.location='loader.php?tid=" . $_SESSION['tid'] . "';</script>";
									}
								}

							?>
							<div class="form-group has-feedback">
								<input name="org" type="text" class="form-control" value="COMPANY : HAVEN GRAZURI INVESTMENT LTD" DISABLED>
								<span class="glyphicon glyphicon-cog form-control-feedback"></span>
							</div>

							<div class="form-group has-feedback">
								<input name="username" type="text" class="form-control" placeholder="User ID Or Email Address"
									   required>
								<span class="glyphicon glyphicon-envelope form-control-feedback"></span>
							</div>
							<div class="form-group has-feedback">
								<input name="pass" type="password" class="form-control" placeholder="Password" required>
								<span class="glyphicon glyphicon-lock form-control-feedback"></span>
							</div>
							<div align="left">
								<button name="submit" type="submit" class="btn btn-success btn-flat">&nbsp;LogOn &raquo;</button>
								<a href="forgetpassword.php">
									<button type="button" class="btn btn-warning btn-flat">&nbsp;Reset Password&nbsp;</button>
								</a>
							</div>

							<p class="login-box-msg"><br/><small>
							<br/> Product Of : Mottus Technology |
							+254 720 246 513 <br/> Licensed to : GRAZURI INVESTMENT LTD  &copy; <?=date('Y');?> </small></p>
						</form>
						<!-- /.social-auth-links -->
				</div>
				<div class="col-md-1">
					&nbsp;
				</div>
            </div>
        </div>
        <!-- /.login-box-body -->
    </div>
    <!-- /.login-box -->

    <!-- jQuery 2.2.3 -->
    <script src="plugins/jQuery/jquery-2.2.3.min.js"></script>
    <!-- Bootstrap 3.3.6 -->
    <script src="plugins/bootstrap/js/bootstrap.min.js"></script>
    <!-- iCheck -->
    <script src="plugins/iCheck/icheck.min.js"></script>
    <script>
        $(function () {
            $('input').iCheck({
                checkboxClass: 'icheckbox_square-blue',
                radioClass: 'iradio_square-blue',
                increaseArea: '20%' // optional
            });
        });
    </script>
    </body>
    </html>
<?php } ?>
