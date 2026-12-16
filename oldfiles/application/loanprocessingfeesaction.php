<?php include "../config/session.php"; ?>
<!DOCTYPE html>
<html>
<head>

    <style>
        .loader {
            border: 16px solid #f3f3f3;
            border-radius: 50%;
            border-top: 16px solid orange;
            border-right: 16px solid green;
            border-bottom: 16px solid orange;
            border-left: 16px solid green;
            width: 120px;
            height: 120px;
            -webkit-animation: spin 2s linear infinite;
            animation: spin 2s linear infinite;
            margin: auto;

        }

        @-webkit-keyframes spin {
            0% {
                -webkit-transform: rotate(0deg);
            }
            100% {
                -webkit-transform: rotate(360deg);
            }
        }

        @keyframes spin {
            0% {
                transform: rotate(0deg);
            }
            100% {
                transform: rotate(360deg);
            }
        }
    </style>
</head>
<body style="background:#EDEEF0;">
<br><br><br><br><br><br><br><br><br>
<div style="width:100%;text-align:center;vertical-align:bottom">
    <!--<div class="loader"></div>-->
	<a href="index.php"><img src="../assets/sysimages/lime.gif" width="220px" height="270px" alt="Spinner Image"></a><br/>
   
<?php
if(isset($_POST['addlnprocfees']))
{
	try{
		$account =  mysqli_real_escape_string($link, $_POST['account']);
		$amount = mysqli_real_escape_string($link, $_POST['amount']);
		$txid = 'TRX-'.rand(2000000,100000000);
		$paymentRef = mysqli_real_escape_string($link, $_POST['paymentRef']);
		$Lno = mysqli_real_escape_string($link, $_POST['Lno']);

		$google_details = mysqli_query($link, "SELECT * FROM borrowers WHERE account = '$account'");
		while($get_details = mysqli_fetch_array($google_details))
		{
			$fn = $get_details['fname'];
			$ln = $get_details['lname'];
			$em = $get_details['email'];
			$ph = $get_details['phone'];
			$bal = $get_details['balance'];
			$total = number_format($amount + $bal,2,'.','');
			if($amount < 0){
				throw new UnexpectedValueException();
			}
			else{
				
			//Select loan_fees Details 
			$lnf_details = mysqli_query($link, "SELECT * FROM loan_fees ORDER BY loan_fees_id DESC LIMIT 0,1");
			while($get_lnf_details = mysqli_fetch_array($lnf_details))
			{
				$Lnfeesid = $get_lnf_details['loan_fees_id'];
				$Lnfeesamt = $get_lnf_details['fee_amount'];
			}
				
			//Select Loan Details 
			$ln_details = mysqli_query($link, "SELECT * FROM loan_info WHERE baccount = '$Lno'");
			while($get_ln_details = mysqli_fetch_array($ln_details))
			{
				$Lnid = $get_ln_details['id'];
			}
				
			//Select Check if theres any previous loan fees payments for this loan account.
			$ln_fees_payment = mysqli_query($link, "SELECT IFNULL(SUM(amount),0) as TotalLnfeespaid FROM loan_feespayments WHERE loan_fees_id = '$Lnfeesid'");
			while($get_ln_fees_payment = mysqli_fetch_array($ln_fees_payment))
			{
				$TotalLnfeespaid = $get_ln_fees_payment['TotalLnfeespaid'];
			}
			if(($TotalLnfeespaid + $amount) - $Lnfeesamt > 0)
			{
				$Lnfeesstatus = 'PARTIALY PAID';
			}
			if(($TotalLnfeespaid + $amount) - $Lnfeesamt <= 0)
			{
				$Lnfeesstatus = 'FULLY PAID';
			}
			//$update = mysqli_query($link, "UPDATE borrowers SET balance = '$total' WHERE account = '$account'") or die (mysqli_error($link));
			//$insert = mysqli_query($link, "INSERT INTO transaction VALUES('','$txid','Biashara Loan Processing Fees','$account','$fn','$ln','$em','$ph','$amount',NOW())") or die (mysqli_error($link));
			$date_added = date('Y-m-d H:i:s');
			$insert1 = mysqli_query($link, "INSERT INTO loan_feespayments (`loan_fees_id`,`loan_id`,`loanaccount`,`trxno`,`paymentref`,`amount`,`date_added`,`added_by`,`gl_code`) 
			VALUES('$Lnfeesid','$Lnid','$Lno','$txid','$paymentRef','$amount','$date_added','".$_SESSION['tid']."','12007')") or die (mysqli_error($link).' Code Line:99');
			
			$insert2 = mysqli_query($link, "INSERT INTO transaction (`txid`,`t_type`,`acctno`,`fn`,`ln`,`email`,`phone`,`amount`,`date_time`) 
			VALUES('$txid','Biashara Loan Processing Fees','$account','$fn','$ln','$em','$ph','$amount',NOW())") or die (mysqli_error($link).' Code Line:118');
			
			$update = mysqli_query($link, "UPDATE loan_fees SET status = '$Lnfeesstatus' WHERE loan_fees_id = '$Lnfeesid'") or die (mysqli_error($link).' Code Line:120');
			if(!($update && $insert2 && $insert1))
			{
			        echo "<div class='alert alert-info'>Unable to Process Transaction.....Please try again later</div>";
			}
			else{
					$sql_alert = mysqli_query($link, "SELECT * FROM sms") or die (mysqli_error($link));
					$find_alert = mysqli_fetch_array($sql_alert);
					$status = $find_alert['status'];
					if($status == "NotActivated")
					{
						echo "";
					}
					else{echo "";
					//include("alert_sender/deposit_alert.php");
					}
					    //echo "<div class='alert alert-success'>Loan Processing Fees Deposited Successfully!</div>";
					    unset($_SESSION['loanprocfeespending']);
					    $_SESSION['isloanprocfeespaid'] = 1;
					    echo '<meta http-equiv="refresh" content="2;url=newloansuccesful.php?id=' . $_SESSION['tid'] . '&&mid='.base64_encode("405").'">';
						echo '<br>';
						echo '<span class="itext" style="color: #000"> Processing Loan process fees payment</span>';
			    }
			}
		}
	}catch(UnexpectedValueException $ex)
	{
		echo "<div class='alert alert-danger'>Invalid Amount Entered!</div>";
	}
}
?>			  
</div>
</body>
</html>
