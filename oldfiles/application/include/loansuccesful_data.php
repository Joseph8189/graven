<style type="text/css">
    .form-group {
        border: none;
    }

    #searchField {
        padding-top: 30px;
    }

    .hide {
        display: none;
    }
</style>

<div class="box-body">
    
        <div class="panel panel-success">
            <div class="panel-heading">
                <h3 class="panel-title"><i class="fa fa-file"></i>&nbsp;&nbsp; New Loan Application </h3>
            </div>
            <div class="box-body" style="width:100%;text-align:center;vertical-align:bottom">
			    <br/><br/><br/><br/><br>
	            <a href="index.php"><img src="../assets/sysimages/loanok.gif" width="70px" height="70px" alt="Spinner Image"></a><br/>
				<?php echo '<meta http-equiv="refresh" content="2;url=applynewloan.php?id=' . $_SESSION['tid'] . '&&mid='.base64_encode("405").'">';?>
				<br/><br><br><strong> Loan request submitted for appraisal. </strong>
				<br><br><br><br><br><br><br><br><br>
            </div>
        </div>
    
</div>

<script src="https://ajax.googleapis.com/ajax/libs/jquery/3.4.1/jquery.min.js"></script>