<?php 
session_start();
include "config/connect.php";
?>

<!DOCTYPE html>
<html>
<head>

<style>
.loader {
  border: 16px solid #f3f3f3;
  border-radius: 50%;
  border-top: 16px solid #750e7a;
  border-right: 16px solid #750e7a;
  border-bottom: 16px solid #750e7a;
  border-left: 16px solid #fff;
  width: 70px;
  height: 70px;
  -webkit-animation: spin 2s linear infinite;
  animation: spin 2s linear infinite;
  margin:auto;

}

@-webkit-keyframes spin {
  0% { -webkit-transform: rotate(0deg); }
  100% { -webkit-transform: rotate(360deg); }
}

@keyframes spin {
  0% { transform: rotate(0deg); }
  100% { transform: rotate(360deg); }
}
</style>
</head>
<body style="background:#EDEEF0;">
<br><br><br>
<div style="width:100%;text-align:center;vertical-align:bottom">
		<!--<div class="loader"></div>-->
		<a href="index.php"><img src="assets/sysimages/lime.gif" width="220px" height="270px" alt="Spinner Image"></a>
<?php
echo '<meta http-equiv="refresh" content="7;url=application/dashboard.php?tid='.$_SESSION['tid'].'">';
echo '<br>';
echo'<span class="itext" style="color: #000"><Strong> Please wait. <br/> We are loading your profile!</Strong></span>';
?>
</div>
</body>
</html>
