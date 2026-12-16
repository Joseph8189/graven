<?php
include_once "systemFee.php";
$Bid = $_GET['Bid'];
$Bloan = $_GET['Bloan'];
$loanProcessingFees1 = loanProcessingFees(roundToPartial($Bloan, 10));
// loanprocessingfeesaction.php
?>
   <div class="row">
	<div class="col-sm-7">       
		<form class="form-horizontal" method="post"  action="../application/loanprocessingfeesaction.php" enctype="multipart/form-data">
			<div class="box-body">
				<div class="form-group">
					  <label for="" class="col-sm-4 control-label" > Loan No. </label>
					  <div class="col-sm-8">
					  <input type="text" class="form-control" value="<?=$_GET['Lno']?>" disabled>
					   <input type="hidden" name="Lno" value="<?=$_GET['Lno']?>">
					  </div>
				</div>
				
				<div class="form-group">
					  <label for="" class="col-sm-4 control-label"> Account Number </label>
					  <div class="col-sm-8">
					<select name="account"  class="form-control select2" required>
					<?php
					  $search = mysqli_query($link, "SELECT * FROM borrowers WHERE id='$Bid'");
					  while($get_search = mysqli_fetch_array($search))
						{
					?>
						<option value="<?php echo $get_search['account']; ?>"><?php echo $get_search['account']; ?>&nbsp; [<?php echo $get_search['fname']; ?>&nbsp;<?php echo $get_search['lname']; ?>]</option>
					<?php } ?>
					</select>
					</div>
				</div>
				
				<div class="form-group">
					  <label for="" class="col-sm-4 control-label" > Amount to Pay (KES)</label>
					  <div class="col-sm-8">
					  <input name="amount" type="number" class="form-control" placeholder="Enter Amount Here" value="<?php echo $loanProcessingFees1; ?>">
					  </div>
				</div>
				
				<div class="form-group">
					  <label for="" class="col-sm-4 control-label" > Payment Ref / No. * </label>
					  <div class="col-sm-8">
					  <input name="paymentRef" type="text" class="form-control" placeholder="Enter Payment Transaction No. Here ....." required>
					<small>** Use MPesa transaction code / Payment Reference No **</small>
					  </div>
				</div>

			</div>
				 
			<div align="center">
				  <div class="box-footer">
									<button type="reset" class="btn btn-primary btn-flat"><i class="fa fa-times">&nbsp;Reset</i></button>
									<button name="addlnprocfees" type="submit" class="btn btn-success btn-flat"><i class="fa fa-save">&nbsp;Post & Save Payment</i></button>

				  </div>
			</div>
		</form>
	</div>
    <div class="col-sm-5" style="  border-radius: 10px;
																	    background: #f6f4f5;
																		color:#000;
																		padding: 10px; 
																		width: 540px;
																		height: 280px; ">
																		<?php if (isset($_SESSION['isloanprocfeesconfpending']))
																		{?>
																	
																			<div align="center">
																				<div class="box-footerX"><br/><br/><br/><br/><br/><br/><br/>
													<a href="../../application/include/sapapaystkpush2.php?Laccno=<?=$_GET['Lno']?>&Bid=<?=$_GET['Bid']?>&Bloan=<?=$_GET['Bloan']?>">
																									<button name="addlnprocfeesreq00" type="button" class="btn btn-primary btn-flat"><i class="fa fa-eye">&nbsp; Confirm Payment </i></button>
																					</a>
																				</div>
																			</div>
																			
		                                                                <?php }else{?>
																		<p style="font-size:22px;"><strong> &nbsp; Request customer to pay...</strong></p><br/>
																		<form class="form-horizontal" method="post"  action="../application/include/sapapaystkpush.php"
																		enctype="multipart/form-data">
	                                                                    <?php
																			  $bphone = mysqli_query($link, "SELECT * FROM borrowers WHERE id='$Bid'");
																			  while($get_bphone = mysqli_fetch_array($bphone))
																				{
																					$Custphone = mysqli_real_escape_string($link,   '254' . ltrim($get_bphone['phone'], '0'));
																				}
																		?>
				
																			<div class="form-group">
																				  <label for="" class="col-sm-4 control-label" > Phone No. * </label>
																				  <div class="col-sm-8">
																				  <input name="paymentdevice" type="text" class="form-control" value="<?=$Custphone?>" required>
					                                                              <input type="hidden" name="Laccno" value="<?=$_GET['Lno']?>">
					                                                              <input type="hidden" name="Bid" value="<?=$_GET['Bid']?>">
					                                                              <input type="hidden" name="Bloan" value="<?=$_GET['Bloan']?>">
																				  <p style="font-size:14px; color:RED;" >** You can change phone no as directed by customer.
																				         Use this format 254xxxxxxxxx **</p>
																				  </div>
																			</div>
				
																			<div class="form-group">
																				  <label for="" class="col-sm-4 control-label" > Amount to Pay (KES)</label>
																				  <div class="col-sm-8">
																				  <input name="feesamt" type="number" class="form-control" placeholder="Enter Amount Here" value="<?php echo $loanProcessingFees1; ?>">
																				  </div>
																			</div>
				 
																			<div align="center">
																				  <div class="box-footerX">
																									<button name="addlnprocfeesreq" type="submit" class="btn btn-success btn-flat"><i class="fa fa-twitter">&nbsp;Send Request</i></button>

																				  </div>
																			</div>
																	
		</form>
		<?php }?>
    </div>
</div>