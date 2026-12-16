<?php
$company = mysqli_fetch_assoc(mysqli_query($link, "SELECT * FROM systemset")) or die(mysqli_error($link));
$companyName = explode($company['name'])[0];

$result = mysqli_query($link, "SELECT * FROM affordability_check") or die(mysqli_error($link));

$query = mysqli_query($link, "SELECT (scoring) FROM systemset") or die(mysqli_error($link));
$scoring = mysqli_fetch_array($query, MYSQLI_ASSOC);


$affordability = 0.0;
$otherInstalments = 0.0;
$borrower = "";
$borrower = "";

unset($_SESSION['identity']);
unset($_SESSION['dateofbirth']);
unset($_SESSION['employer']);
unset($_SESSION['member']);
unset($_SESSION['status']);
unset($_SESSION['member']);
unset($_SESSION['gender']);
unset($_SESSION['addrs1']);
unset($_SESSION['addrs2']);
unset($_SESSION['name']);  
unset($_SESSION['surname']);
unset($_SESSION['NonewSearch']);

unset($_SESSION['tab_1']); 
unset($_SESSION['continue']);
unset($_SESSION['Lnprocfees']);
unset($_SESSION['loanprocfeespaid']);
unset($_SESSION['continuetoloanform']);
unset($_SESSION['loanprocfeespending']); 
unset($_SESSION['isloanprocfeespaid']);
unset($_SESSION['isnotloanprocfeespaid']);
unset($_SESSION['paymenterror']);
unset($_SESSION['isloanprocfeesconfpending']);

unset($_SESSION['affordabilityCheck']);

if (isset($_POST['affordability']) && $_POST['newSearch']!=="") {
    $newSearch = mysqli_real_escape_string($link, $_POST['newSearch']);
    if (strpos("$newSearch", "@") !== false) {
        $memberQuery = mysqli_query($link, "SELECT * FROM borrowers WHERE '$newSearch' IN(email)") or mysqli_error($link);
        $borrower = mysqli_fetch_array($memberQuery);
        $id = $borrower['id'];
        $_SESSION['name'] = $borrower['fname'];
        $_SESSION['surname'] = $borrower['lname'];

        //Get Borrowers Affordability
        $afford = mysqli_fetch_assoc(mysqli_query($link, "select * from borrowers_salaries where borrower='$id'"));
        $max_available = $afford['max_available'];
        $basic_pay = $afford['basic_pay'];
        $additional_fixed_allowance = $afford['additional_fixed_allowance'];
        $gross_pay = $afford['gross_pay'];
        $statutory_deductions = $afford['statutory_deductions'];
        $net_pay = $afford['net_pay'];
        $loan_instalments = $afford['loan_instalments'];
        $other_bank_loans = $afford['other_bank_loans'];
        $monthly_living_expenses = $afford['monthly_living_expenses'];

        //echo "$max_available";

        $_SESSION['identity'] = "";
        if ($borrower['id_number'] !== "") {
            $_SESSION['identity'] = $borrower['id_number'];
        } else if ($borrower['passport'] !== "") {
            $_SESSION['identity'] = $borrower['passport'];
        }

        $_SESSION['dateofbirth'] = $borrower['date_of_birth'];
        $_SESSION['employer'] = $borrower['employer'];
        $_SESSION['member'] = $borrower['member'];
        $_SESSION['status'] = $borrower['status'];
        $_SESSION['member'] = $borrower['member'];
        $_SESSION['gender'] = $borrower['gender'];
        $_SESSION['postal'] = $borrower['postal'];
        $_SESSION['addrs1'] = $borrower['addrs1'];
        $_SESSION['addrs2'] = $borrower['addrs2'];
        $_SESSION['id'] = $borrower['id'];
        $status = $borrower['status'];
        switch ($status) {
            case "Active":
                $status = "<i class=\"fa fa-check-square text-green\"></i> $status";
                break;
            case "Partial":
                $status = "<i class=\"fa fa-user-plus text-orange\"></i> $status";
                break;
            case "Inactive":
                $status = "<i class=\"fa fa-user-times text-red\"></i> $status";
                break;
            default:
                $status = "<i class=\"fa fa-exclamation-triangle text-orange\"></i> $status";
                break;
        }

    } else {
        $memberQuery = mysqli_query($link, "SELECT * FROM borrowers WHERE '$newSearch' IN(id_number, phone)");
        $borrower = mysqli_fetch_array($memberQuery);
        $id = $borrower['id'];
		
		//Check if borrower has outstanding loans
        $LnBalQuery = mysqli_query($link, "SELECT
												IFNULL(SUM(LnInf.balance),0.00) AS TotalLnAmt,
												IFNULL(SUM(Pymnts.amount_to_pay),0.00) AS TotalPymnts
												FROM
												loan_info AS LnInf, payments AS Pymnts
												WHERE
												LnInf.borrower=Pymnts.customer
												AND
												LnInf.borrower='$id'");
        $ResLnBalQuery = mysqli_fetch_array($LnBalQuery);
        $TotalLnBal = $ResLnBalQuery['TotalLnAmt'] - $ResLnBalQuery['TotalPymnts'];
        //Get Borrowers Affordability
        $afford = mysqli_fetch_assoc(mysqli_query($link, "select * from borrowers_salaries where borrower='$id'"));
        $max_available = $afford['max_available'];
        $basic_pay = $afford['basic_pay'];
        $additional_fixed_allowance = $afford['additional_fixed_allowance'];
        $gross_pay = $afford['gross_pay'];
        $statutory_deductions = $afford['statutory_deductions'];
        $net_pay = $afford['net_pay'];
        $loan_instalments = $afford['loan_instalments'];
        $other_bank_loans = $afford['other_bank_loans'];
        $monthly_living_expenses = $afford['monthly_living_expenses'];

        $_SESSION['name'] = $borrower['fname'];
        $_SESSION['surname'] = $borrower['lname'];

        $_SESSION['identity'] = "";
        if ($borrower['id_number'] !== "") {
            $_SESSION['identity'] = $borrower['id_number'];
        } else if ($borrower['passport'] !== "") {
            $_SESSION['identity'] = $borrower['passport'];
        }

        $_SESSION['dateofbirth'] = $borrower['date_of_birth'];
        $_SESSION['employer'] = $borrower['employer'];
        $_SESSION['member'] = $borrower['member'];
        $_SESSION['status'] = $borrower['status'];
        $_SESSION['member'] = $borrower['member'];
        $_SESSION['postal'] = $borrower['postal'];
        $_SESSION['gender'] = $borrower['gender'];
        $_SESSION['addrs1'] = $borrower['addrs1'];
        $_SESSION['addrs2'] = $borrower['addrs2'];
        $_SESSION['id'] = $borrower['id'];
        $status = $_SESSION['status'];
    }
}else{
        $_SESSION['NonewSearch'] = TRUE;
}

$bureau = "";
if (isset($_GET['affordability'])) {
    $bureau = $_GET['affordability'];
}
if (isset($_POST['affordability'])) {
    $bureau = $_POST['affordability'];
}

if ($scoring['scoring'] == 1) {
    if (isset($bureau)) {
        $newSearch = mysqli_real_escape_string($link, $_GET['newSearch']);
        switch (strtolower($bureau)) {
            // including the cdas module to check affordability
            case 'cdas':
                include "include/final.php";
                $cdas = $cdas = new cdasIntegration($_GET['newSearch']);
                $cdas->login();
                $borrower = $cdas->getEmployeeDetails();
                $cdasAffordability = $cdas->getAffordability();     // user affordability as outlined by cdas

                $_SESSION['name'] = $borrower['Name'];
                $_SESSION['surname'] = $borrower['Surname'];
                $_SESSION['employer'] = $borrower['Department'];
                $_SESSION['identity'] = $_GET['newSearch'];
                $_SESSION['dateofbirth'] = $borrower['DOB'];

                break;

            case 'Compuscan':
                //include "include/compuscanApi.php";
                //making a class instance;

                $borrower = $compuscan->getBorrowerInfo();
                $_SESSION['name'] = $borrower['CRIT_NAME'];
                $_SESSION['surname'] = $borrower['CRIT_SURNAME'];
                $_SESSION['employer'] = $compuscan->getEmpoyer();
                $_SESSION['identity'] = $_GET['CRIT_IDNUMBER'];
                $_SESSION['dateofbirth'] = $borrower['DOB'];
                break;

        }
    }
}

?>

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

<div class="box">
    <div class="box-body">
        <div class="panel panel-success">
            <div class="panel-heading">
                <h3 class="panel-title"><i class="fa fa-file-text "></i> <strong> New Loan Application </strong></h3>
            </div>
            <div class="box-body">
                <p class="inline text-center" style="color:RED; margin: 0 auto"> 
				 <strong> Loan applications are done for customers with ACTIVE Accounts </strong> 
				</p><br/><br/>
                        <form class="form-horizontal" id="dbForm" method="post" enctype="multipart/form-data">
                                <label for="newSearch" class="col-sm-3 control-label"> Find Customer &raquo; </label>
                                <input type="hidden" name="affordability[provider]" value="local"/>
                                <div class="col-sm-6">
                                    <div class="input-group">
                                        <input type="text"
                                               maxlength="50"
                                               class="form-control"
                                               placeholder="Enter... National ID No Or Phone No"
                                               name="newSearch"
                                               value="<?php if (isset($_GET['affordability'])) {
                                                   echo $_POST['newSearch'];
                                               } ?>"
                                               required>
                                        <div class="input-group-addon">
                                            <a form="myForm" id="searchDb" class="submit"><i
                                                        class="fa fa-search"></i> Fetch </a>
                                        </div>
                                    </div>
                                </div>
                        </form>

                <div class="row" id="searchField">
                    <div class="col-sm-10 col-lg-offset-1">
                        <?php
                        if ($_GET['affordability'] == "Compuscan") {
                            $instalment = explode("/", $_GET['id'])[4];
                            $name = explode("/", $_GET['id'])[1];
                            $identity = explode("/", $_GET['id'])[2];
                            $surname = explode("/", $_GET['id'])[3];
                            $DOB = explode("/", $_GET['id'])[6];
                            $accounts = explode("/", $_GET['id'])[5];
                            $allAccounts = explode("/", $_GET['id'])[0];
                            $allAccounts = json_decode(base64_decode($allAccounts), true);

                            $_SESSION['name'] = $name;
                            $_SESSION['surname'] = $surname;
                            $_SESSION['identity'] = $identity;
                            $_SESSION['dateofbirth'] = $DOB;
                        }
                        ?>

                        <br/><strong>
                        <?php
                        $member = "";
                        if (isset($_SESSION['identity']) || isset($_SESSION['name'])) {
                            echo "<h4>Search Results</h4><hr><h4 style=\"color: #1b7e5a\">";
                            if (isset($_SESSION['member'])) {
                                if (mysqli_num_rows($memberQuery) > 0)
                                    $member = "<br><br><p style=\"color: green\"><i class=\"fa fa-check-circle text-green\"></i> Regular | $status</p><hr>";
                            } else {
                                if (mysqli_num_rows($memberQuery) > 0)
                                    $member = "<br><br><p style=\"color: orange\"><i class=\"fa fa-check-circle text-orange\"></i> Non-Regular</p> | $status<hr>";
                            }

                            if ($_SESSION['identity'] !== "") {
                                echo '<strong>'.$_SESSION['identity'] . ", " . $_SESSION['name'] . "&nbsp;" . $_SESSION['surname'] . "&nbsp;" . $member . "</strong></h4>";
								if($TotalLnBal > 0)
									{
										
										echo "<i class=\"fa fa-frown-o text-red\"></i><i style=\"font-family: inherit; color: red;\"> Loan application not allowed.Customer has existing loan balance.</i> ";
									}
                            } else {
                                echo '<strong>'.$_SESSION['name'] . "&nbsp;" . $_SESSION['surname'] . "&nbsp;" . $member . "</strong></h4>";
                            }
                        } else {
                            if (!isset($borrower))
                                echo "<i class=\"fa fa-user-times text-red\"></i><i style=\"font-family: inherit; color: red;\"> No Customer found with the specified details, please try again.</i> ";

                        }
                            if ($_SESSION['NonewSearch'])
                                echo "<i class=\"fa fa-user-times text-red\"></i><i style=\"font-family: inherit; color: red;\"> No value posted to get customer , please try again.</i> ";
                        ?>

                    </div>
                </div>

                <br/> <br/>
				
                <div class="panel panel-default">
                    <div class="panel-heading"><strong> Affordablity Assessment</strong></div>
                        <div class="panel-body">

							<form action="newloans.php?search=true&id=<?php echo $_SESSION['tid']; ?>&mid=<?php echo base64_encode("405"); ?>"
								  class="form-horizontal" method="post">


								<div class="form-group">
									<label for="membership" class="col-sm-3 control-label">Basic Earnings *</label>
									<div class="col-sm-6">
									 
                                       <input type="hidden" name="tab_1" value="1">
										<input type="number"
											   name="affordabilityCheck[basicPay]"
											   class="form-control"
											   style="text-align:right; font-weight: bold;"
											   step="0.01"
											   id="basicPay"
											   required
											   onkeyup="updateMaximumAvailable()"
											   placeholder="Basic Earnings"
											   value="<?php echo $basic_pay; ?>"/>
									</div>
								</div>


								<div class="form-group">
									<label for="membership" class="col-sm-3 control-label">Additional Fixed Allowance / Earnings </label>
									<div class="col-sm-6">
										<input type="number"
											   name="affordabilityCheck[additionalFixed]"
											   class="form-control"
											   style="text-align:right;"
											   step="0.01"
											   onkeyup="updateMaximumAvailable()"
											   id="additionalFixed"
											   placeholder="Additional Fixed Allowance / Earnings"
											   value="<?php if (isset($additional_fixed_allowance)) {
												   echo $additional_fixed_allowance;
											   } ?>"/></td>
									</div>
								</div>


								<div class="form-group">
									<label for="membership" class="col-sm-3 control-label">Gross Earnings</label>
									<div class="col-sm-6">
										<input type="number"
											   readonly
											   name="affordabilityCheck[grossPay]"
											   class="form-control"
											   style="text-align:right; font-weight: bold;"
											   id="grossPay"
											   onkeyup="updateMaximumAvailable()"
											   step="0.01"
											   placeholder="Gross Earnings"
											   value="<?php if (isset($gross_pay)) {
												   echo $gross_pay;
											   } ?>"/>
									</div>
								</div>


								<div class="form-group">
									<label for="membership" class="col-sm-3 control-label">Expenses &
										Deductions</label>
									<div class="col-sm-6">
										<input type="number"
											   name="affordabilityCheck[statutory]"
											   class="form-control"
											   id="statutory"
											   onkeyup="updateMaximumAvailable()"
											   style="text-align:right;"
											   step="0.01"
											   placeholder="Expenses & Deductions"
											   value="<?php if (isset($statutory_deductions)) {
												   echo $statutory_deductions;
											   } ?>"/>
									</div>
								</div>

								<div class="form-group">
									<label for="membership" class="col-sm-3 control-label"> Loan Instalments to be
										consolidated</label>
									<div class="col-sm-6">
										<input type="number"
											   name="affordabilityCheck[loanInstalments]"
											   class="form-control"
											   id="loanInstalments"
											   onkeyup="updateMaximumAvailable()"
											   style="text-align:right;"
											   step="0.01"
											   placeholder="Loan Instalments to be consolidated"
											   value="<?php if (isset($otherInstalments)) {
												   echo $otherInstalments;
											   } ?>"/>
									</div>
								</div>

								<div class="form-group">
									<label for="membership" class="col-sm-3 control-label"> Net Earnings </label>
									<div class="col-sm-6">
										<input type="number"
											   name="affordabilityCheck[netPay]"
											   readonly
											   style="text-align:right; font-weight: bold;"
											   id="netPay"
											   onkeyup="updateMaximumAvailable()"
											   step="0.01"
											   class="form-control"
											   placeholder="Net Earnings"
											   value="<?php if (isset($net_pay)) {
												   echo $net_pay;
											   } ?>"/>
									</div>
								</div>


								<div class="form-group">
									<label for="membership" class="col-sm-3 control-label">Other Bank loan instalments</label>
									<div class="col-sm-6">
										<input type="number"
											   name="affordabilityCheck[otherBankLoans]"
											   class="form-control"
											   style="text-align:right;"
											   step="0.01"
											   id="otherBankInstalments"
											   onkeyup="updateMaximumAvailable()"
											   placeholder="Other Bank loan instalments"
											   value="<?php if (isset($other_bank_loans)) {
												   echo $other_bank_loans;
											   } ?>"/>
									</div>
								</div>

								<div class="form-group <?php
											if (!isset($instalment)) {
												echo 'hide';
											}
											?>" id="compuscan">
												<label for="membership" class="col-sm-3 control-label">Other loan instalments from
													Compuscan</label>
												<div class="col-sm-6">
													<input type="number"
														   style="text-align:right; font-weight: bold;"
														   name="affordabilityCheck[compuscan]"
														   class="form-control"
														   id="compuscanInstalments"
														   onkeyup="updateMaximumAvailable()"
														   readonly
														   placeholder="0"
														   value="<?php echo round($instalment, 2); ?>"/>
												</div>
								</div>

								<div class="form-group">
									<label for="membership" class="col-sm-3 control-label">Monthly Living Expenses</label>
									<div class="col-sm-6">
										<input type="number"
											   name="affordabilityCheck[monthly_living_expenses]"
											   class="form-control"
											   id="monthlyLivingExpenses"
											   onkeyup="updateMaximumAvailable()"
											   style="text-align:right;"
											   step="0.01"
											   placeholder="Monthly Living Expenses"
											   value="<?php if (isset($monthly_living_expenses)) {
												   echo $monthly_living_expenses;
											   } ?>"/>
									</div>
								</div>

								<div class="form-group <?php if ((!isset($_GET['newSearch'])) && (strtoupper($_GET['affordability']) != "cdas")) {
									echo "hide";
								} ?>" id="cdas">
									<label for="membership" class="col-sm-3 control-label">Affordability from cdas</label>
									<div class="col-sm-6">
										<input type="number"
											   style="text-align:right; font-weight: bold;"
											   name="affordabilityCheck[cdas]"
											   class="form-control"
											   id="cdasaffordability"
											   readonly
											   step="0.01"
											   placeholder="0"
											   value="<?php if (isset($cdasAffordability)) {
												   echo (float)$cdasAffordability;
											   } ?>"/>
									</div>
								</div>


								<div class="form-group">
									<label for="membership" class="col-sm-3 control-label">Maximum available
										for <?php echo $companyName; ?> Loan repayment</label>
									<div class="col-sm-6">
										<input type="text"
											   style="text-align:right; font-weight: bold;"
											   name="affordabilityCheck[max_available]"
											   class="form-control"
											   id="maxAvailable"
											   value="<?php if (isset($max_available)) {
												   echo $max_available;
											   } ?>" onkeyup="updateMaximumAvailable()"
											   readonly
											   step="0.01"
											   placeholder="Maximum available for Loan repayment"
										/>
									</div>
								</div>
                             <?php //if(isset($_POST['affordability']) && $TotalLnBal=="0.00")
                                   if(isset($_POST['affordability']))
							 {?>
								<div align="center">
									<div class="box-footer">
										<button type="reset" class="btn btn-primary"><i
													class="fa fa-times">&nbsp;Reset</i>
										</button>
										<button name="save_borrowers_salary" type="submit"
												class="btn btn-success "><i
													class="fa fa-save">&nbsp;Create New Loan</i>
										</button>

									</div>
								</div>
							 <?php }?>
							</form>
                    </div>
              </div>
            </div>
        </div>
    </div>
</div>




<!--// dealing with affordability criteria-->
<script>
    $(document).ready(function () {
        $("input[type='radio']").change(function () {
            if ($(this).attr("name") === "affordability") {
                if ($(this).val().toLowerCase() === 'cdas') {
                    $('#cdas').removeClass('hide');
                    $("#search").removeClass('hide');
                    $('#searchCompuScan').addClass('hide');
                    $('#local').addClass('hide');

                }
                if ($(this).val().toLowerCase() === 'compuscan') {
                    $('#searchCompuScan').removeClass('hide');
                    $('#cdas').addClass('hide');
                    $('#search').addClass('hide');
                    $('#local').addClass('hide');
                    $('#myaffordability').val($(this.val()));
                }

                if ($(this).val().toLowerCase() === 'local') {
                    $('#local').removeClass('hide');
                    $('#searchCompuScan').addClass('hide');
                    $('#cdas').addClass('hide');
                    $('#search').addClass('hide');
                    $('#myaffordability').val($(this.val()));
                }
            }
        });
    });
</script>

<script type="text/javascript">
    $(document).ready(() => {
        var cdas = $('#cdas').val()
        var current = $('#cdasaffordability').val();
        var maxAvailable = parseFloat(current) + parseFloat(cdas);
        $('#cdasaffordability').val(cdasaffordability);

        $('#searchButton').click(() => {
            $('#myForm').submit();
        })

        $('#searchDb').click(() => {
            $('#dbForm').submit();
        })
    })
</script>
<script type="text/javascript">
    function updateMaximumAvailable() {
        var grossPay = document.getElementById("grossPay").value;
        if (grossPay == "")
            grossPay = 0;
        var basicPay = document.getElementById("basicPay").value;
        if (basicPay == "")
            basicPay = 0;
        var netPay = document.getElementById("netPay").value;
        if (netPay == "")
            netPay = 0;
        var additionalFixed = document.getElementById("additionalFixed").value;
        if (additionalFixed == "")
            additionalFixed = 0;
        var statutory = document.getElementById("statutory").value;
        if (statutory == "")
            statutory = 0;
        var loanInstalments = document.getElementById("loanInstalments").value;
        if (loanInstalments == "")
            loanInstalments = 0;
        var otherBankInstalments = document.getElementById("otherBankInstalments").value;
        if (otherBankInstalments == "")
            otherBankInstalments = 0;
        var monthlyLivingExpenses = document.getElementById("monthlyLivingExpenses").value;
        if (monthlyLivingExpenses == "")
            monthlyLivingExpenses = 0;//compuscanInstalments

        var compuscanInstalments = document.getElementById("compuscanInstalments").value;
        if (compuscanInstalments == "")
            compuscanInstalments = 0;

        var cdasAffordability = document.getElementById("cdasaffordability").value;
        ;
        if (cdasAffordability == "")
            cdasAffordability = 0;
        var deductions = parseFloat(statutory) + parseFloat(loanInstalments);
        grossPay = parseFloat(basicPay) + parseFloat(additionalFixed);
        netPay = (parseFloat(grossPay) - deductions).toFixed(2);
        var maximumAvailable = ((parseFloat(netPay) -
            (parseFloat(otherBankInstalments) + parseFloat(monthlyLivingExpenses) + parseFloat(compuscanInstalments)))
            + parseFloat(cdasAffordability)).toFixed(2);
        $("#grossPay").val(grossPay);
        $("#netPay").val(netPay);
        if(maximumAvailable=="") {
            $("#maxAvailable").val(0);
        }
        if(maximumAvailable!=="") {
            $("#maxAvailable").val(maximumAvailable);
        }
    }

</script>