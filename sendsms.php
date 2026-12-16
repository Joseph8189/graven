<?php include "config/session.php";?>
<!DOCTYPE html>
<html>
<head>
</head>
<body>

    <?php 
	     include "notifs/notifs.php";					
		  
		       //SEND NOTIFICATIONS TO CUSTOMER(SMS) 
			   if(isset($_POST['sendMessage']))
			   {
					$CustDetails = $_POST['cust'];
					$CustNum = $_POST['phoneNumber'];
					//$recipients ='+254112941830,+254114457516,'.$CustNum;
					$recipients = '+254720246513';
                    $message    = 'Dear '.$CustDetails.' '.$_POST['message'];
                    $from       = 'HavGrazuri';
                    $result   = $sms->send([
                                            'to'      => $recipients,
                                            'message' => $message,
                                            'from' => $from
                                           ]);
					unset($_POST['sendMessage']);
					header('location:application/viewborrowers.php?smssent=1&id='.$_POST['custid'].'&&mid='. base64_encode("403"));
			   }
	
	?>
</body>
</html>	