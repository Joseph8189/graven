<?php include "../../config/session.php"; ?>
<!DOCTYPE html>
<html>
<head>
</head>
<body style="background:#EDEEF0;">
<br><br><br><br><br><br><br><br><br>
<div style="width:100%;text-align:center;vertical-align:bottom">
    <!--<div class="loader"></div>-->
	<a href="index.php"><img src="../../assets/sysimages/lime.gif" width="220px" height="270px" alt="Spinner Image"></a><br/>
<?php

//Processing C2B Request... 
$LnRef = $_GET['Lno'];
$Bid = $_GET['Bid'];
$Bloan = $_GET['Bloan'];

//Check if transaction was succesfful or not..
		$TRX = mysqli_query($link, "SELECT * FROM stkpushresults WHERE MerchantLoanRef='$LnRef' ORDER BY id DESC LIMIT 0,1");
		$TRXquery = mysqli_fetch_array($TRX);
		$ResultCode = $TRXquery['ResultCode'];
		$ResultDesc = $TRXquery['ResultDesc'];
		
		if($ResultCode == 0)
		{
					    unset($_SESSION['loanprocfeespending']);
					    $_SESSION['isloanprocfeespaid'] = 1;
					    echo '<meta http-equiv="refresh" content="3;url=../../application/newloansuccesful.php?id=' . $_SESSION['tid'] . '&&mid='.base64_encode("405").'">';
						echo '<br>';
						echo '<span class="itext" style="color: #000"> <strong> Payment Succesful ... </strong></span>';
			
		}else{
					    $_SESSION['isnotloanprocfeespaid'] = 1;
						$_SESSION['paymenterror'] = $ResultDesc;
						unset($_SESSION['isloanprocfeesconfpending']);
                        echo '<meta http-equiv="refresh" content="2;url=../../application/newloans.php?id=' . $_SESSION['tid'] . '&mid='.base64_encode("405").'&Bid='.$Bid.'Bloan='.$Bloan.'&Lno='.$LnRef.'">';
						echo '<br>';
						echo '<span class="itext" style="color: #000">  <strong> Payment Not Succesful ... </strong></span>';
		}

?> 
</div>
</body>
</html>