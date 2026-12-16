<?php
// ── Admin-visible error reporting ─────────────────────────────────────────────
error_reporting(E_ALL);
ini_set('display_errors', 0);
$_apply_errors = [];
function apply_err($msg) { global $_apply_errors; $_apply_errors[] = $msg; }
function apply_show_errors() {
    global $_apply_errors;
    if (empty($_apply_errors)) return;
    echo '<div class="alert alert-danger" style="margin:15px 0;border-left:5px solid #c0392b;">';
    echo '<h4><i class="fa fa-exclamation-triangle"></i> &nbsp;Apply New Loan — Issues Detected</h4><ul>';
    foreach ($_apply_errors as $e) echo '<li>' . htmlspecialchars($e) . '</li>';
    echo '</ul><p class="text-muted" style="font-size:11px;">Visible to administrators only.</p></div>';
}

$company = mysqli_fetch_assoc(mysqli_query($link, "SELECT * FROM systemset"));
if (!$company) apply_err("systemset table is empty or query failed: " . mysqli_error($link));
$companyName = $company ? explode(' ', $company['name'])[0] : 'Company';

$result = mysqli_query($link, "SELECT * FROM affordability_check");
if (!$result) apply_err("affordability_check query failed: " . mysqli_error($link));

$query   = mysqli_query($link, "SELECT (scoring) FROM systemset");
$scoring = $query ? mysqli_fetch_array($query, MYSQLI_ASSOC) : ['scoring' => 0];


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

		//Check if borrower has outstanding loans — use loan_info.balance directly (status='' means open)
        $LnBalQuery = mysqli_query($link, "SELECT IFNULL(SUM(balance), 0.00) AS TotalLnBal
            FROM loan_info WHERE borrower='$id' AND status=''");
        $ResLnBalQuery = mysqli_fetch_array($LnBalQuery);
        $TotalLnBal = (float)$ResLnBalQuery['TotalLnBal'];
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
    <?php
    // Show redirect message if bounced from newloans.php
    if (!empty($_SESSION['newloan_redirect_msg'])) {
        echo '<div class="alert alert-warning" style="margin:15px 0;">'
           . '<i class="fa fa-arrow-left"></i> &nbsp;'
           . htmlspecialchars($_SESSION['newloan_redirect_msg'])
           . '</div>';
        unset($_SESSION['newloan_redirect_msg']);
    }
    apply_show_errors();
    ?>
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
                                    <div class="input-group"><!--
                                        <input type="text"
                                               maxlength="50"
                                               class="form-control"
                                               placeholder="Enter... National ID No Or Phone No"
                                               name="newSearch"
                                               value="<?php if (isset($_GET['affordability'])) {
                                                   echo $_POST['newSearch'];
                                               } ?>"
                                               required>-->
                                               
                                <select class="customer select2" name="newSearch" style="width: 100%;" required>
                                    <option selected="selected">--Select Customer--</option>
                                    <?php
                                    $get = mysqli_query($link, "SELECT * FROM borrowers order by id") or die (mysqli_error($link));
                                    while ($rows = mysqli_fetch_array($get)) {
                                        echo '<option value="' . $rows['phone'] . '"> [Phone №: '. $rows['phone'] . '] &nbsp; [ID №: '. $rows['id_number'] . '] ' . $rows['fname'] . '&nbsp;' . $rows['lname'] . '</option>';
                                    }
                                    ?>
                                </select>
                                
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
                                if (isset($memberQuery) && mysqli_num_rows($memberQuery) > 0)
                                    $member = "<br><br><p style=\"color: green\"><i class=\"fa fa-check-circle text-green\"></i> Regular | $status</p><hr>";
                            } else {
                                if (isset($memberQuery) && mysqli_num_rows($memberQuery) > 0)
                                    $member = "<br><br><p style=\"color: orange\"><i class=\"fa fa-check-circle text-orange\"></i> Non-Regular</p> | $status<hr>";
                            }

                            if ($_SESSION['identity'] !== "") {
                                echo '<strong>'.$_SESSION['identity'] . ", " . $_SESSION['name'] . "&nbsp;" . $_SESSION['surname'] . "&nbsp;" . $member . "</strong></h4>";
                                if (isset($TotalLnBal) && $TotalLnBal > 0) {
                                    echo "<div id='openLoansWarning' class='alert alert-warning' style='margin-top:10px;'>";
                                    echo "<i class='fa fa-exclamation-triangle'></i> <strong>This customer has open loan(s) with an outstanding balance.</strong><br>";
                                    echo "You must review and clear the open loan(s) before creating a new loan.<br><br>";
                                    echo "<button type='button' id='btnViewOpenLoans'
                                          data-borrower-id='" . (int)$id . "'
                                          data-borrower-name='" . htmlspecialchars(strtoupper($borrower['fname']).' '.strtoupper($borrower['lname']), ENT_QUOTES) . "'
                                          style='margin-top:8px;padding:10px 22px;font-size:15px;font-weight:700;
                                                 background:#c0392b;color:#fff;border:none;border-radius:4px;
                                                 box-shadow:0 3px 8px rgba(192,57,43,.45);cursor:pointer;
                                                 animation:pulseBtn 1.6s infinite;'>
                                          <i class='fa fa-exclamation-circle'></i>&nbsp;&nbsp;View &amp; Manage Open Loans
                                    </button>
                                    <style>
                                    @keyframes pulseBtn{
                                        0%,100%{box-shadow:0 3px 8px rgba(192,57,43,.45);}
                                        50%{box-shadow:0 0 0 6px rgba(192,57,43,.18),0 3px 8px rgba(192,57,43,.45);}
                                    }
                                    #btnViewOpenLoans:hover{background:#a93226;box-shadow:0 4px 14px rgba(192,57,43,.6);}
                                    </style>";
                                    echo "</div>";
                                }
                            } else {
                                echo '<strong>'.$_SESSION['name'] . "&nbsp;" . $_SESSION['surname'] . "&nbsp;" . $member . "</strong></h4>";
                            }
                        } else {
                            if (!isset($borrower) || !$borrower) {
                                echo '<div class="alert alert-warning" style="margin-top:10px;">'
                                   . '<i class="fa fa-search"></i> &nbsp;'
                                   . 'No customer found. Use the dropdown above to select a customer by name, phone, or ID number, then click <strong>Fetch</strong>.'
                                   . '</div>';
                            }
                        }
                        if (!empty($_SESSION['NonewSearch'])) {
                            echo '<div class="alert alert-info" style="margin-top:10px;">'
                               . '<i class="fa fa-info-circle"></i> &nbsp;'
                               . 'Please select a customer from the dropdown and click <strong>Fetch</strong> to begin.'
                               . '</div>';
                        }
                        ?>

                    </div>
                </div>

                <br/> <br/>
				
                <div class="panel panel-default" id="affordabilityPanel" <?php if (isset($TotalLnBal) && $TotalLnBal > 0) echo 'style="display:none;"'; ?>>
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
                             <?php
                             // Always render the submit button — hide it via CSS if balance > 0.
                             // JS will reveal it after loans are marked paid (no page reload needed).
                             $btnHidden = (isset($TotalLnBal) && (float)$TotalLnBal > 0) ? 'style="display:none;"' : '';
                             ?>
								<div align="center" id="affordabilitySubmitRow" <?php echo $btnHidden; ?>>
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


<!-- ═══════════════════════════════════════════════════════════════════════
     OPEN LOANS MODAL — shown when a customer has outstanding loan balances
     ═══════════════════════════════════════════════════════════════════════ -->
<div class="modal fade" id="openLoansModal" tabindex="-1" role="dialog" aria-labelledby="openLoansModalLabel" aria-hidden="true">
    <div class="modal-dialog modal-lg" role="document">
        <div class="modal-content">

            <div class="modal-header" style="background:#f39c12; color:#fff;">
                <button type="button" class="close" data-dismiss="modal" aria-label="Close">
                    <span aria-hidden="true" style="color:#fff;">&times;</span>
                </button>
                <h4 class="modal-title" id="openLoansModalLabel">
                    <i class="fa fa-exclamation-triangle"></i>
                    &nbsp;Open Loans for <span id="modalBorrowerName"></span>
                </h4>
            </div>

            <div class="modal-body">
                <p class="text-muted">
                    The following loan(s) are still open. Select the ones you want to mark as <strong>Paid</strong>,
                    then click <em>"Mark Selected as Paid &amp; Continue"</em> to proceed with the new loan application.
                </p>

                <!-- Loading spinner -->
                <div id="loansLoadingSpinner" style="text-align:center; padding:30px;">
                    <i class="fa fa-spinner fa-spin fa-3x text-warning"></i>
                    <p>Loading open loans&hellip;</p>
                </div>

                <!-- Error message -->
                <div id="loansLoadError" class="alert alert-danger" style="display:none;"></div>

                <!-- Loans table -->
                <div id="loansTableWrapper" style="display:none;">
                    <table class="table table-bordered table-striped table-hover" id="openLoansTable">
                        <thead style="background:#f5f5f5;">
                            <tr>
                                <th style="width:40px;">
                                    <input type="checkbox" id="selectAllLoans" title="Select / deselect all">
                                </th>
                                <th>Loan Account</th>
                                <th>Original Amount (KES)</th>
                                <th>Total Paid (KES)</th>
                                <th>Outstanding Balance (KES)</th>
                                <th>Status</th>
                                <th>Date Created</th>
                            </tr>
                        </thead>
                        <tbody id="openLoansTableBody">
                            <!-- Populated by JS -->
                        </tbody>
                    </table>

                    <div class="alert alert-info" id="noLoansMsg" style="display:none;">
                        <i class="fa fa-check-circle text-green"></i>
                        &nbsp;No open loans found for this customer. You may proceed with the new loan application.
                    </div>
                </div>

                <!-- Result message after marking paid -->
                <div id="markPaidResult" style="display:none;"></div>
            </div>

            <div class="modal-footer">
                <button type="button" class="btn btn-default" data-dismiss="modal">
                    <i class="fa fa-times"></i>&nbsp; Cancel
                </button>
                <button type="button" class="btn btn-success" id="btnMarkPaidAndContinue" style="display:none;">
                    <i class="fa fa-check"></i>&nbsp; Mark Selected as Paid &amp; Continue to New Loan
                </button>
                <a href="#" class="btn btn-primary" id="btnGoToNewLoan" style="display:none;">
                    <i class="fa fa-arrow-right"></i>&nbsp; Proceed to New Loan Application
                </a>
            </div>

        </div><!-- /.modal-content -->
    </div><!-- /.modal-dialog -->
</div><!-- /.modal -->

<script type="text/javascript">
$(document).ready(function () {

    var currentBorrowerId   = null;
    var currentBorrowerName = null;

    /* ── Trigger: "View & Manage Open Loans" button ─────────────────────── */
    $(document).on('click', '#btnViewOpenLoans', function () {
        currentBorrowerId   = $(this).data('borrower-id');
        currentBorrowerName = $(this).data('borrower-name');

        // Reset modal state
        $('#modalBorrowerName').text(currentBorrowerName);
        $('#loansLoadingSpinner').show();
        $('#loansLoadError').hide().text('');
        $('#loansTableWrapper').hide();
        $('#openLoansTableBody').empty();
        $('#markPaidResult').hide().html('');
        $('#btnMarkPaidAndContinue').hide();
        $('#btnGoToNewLoan').hide();
        $('#noLoansMsg').hide();
        $('#selectAllLoans').prop('checked', false);

        $('#openLoansModal').modal('show');

        // Fetch open loans via AJAX
        $.ajax({
            url: 'ajax_check_open_loans.php',
            type: 'GET',
            data: { borrower_id: currentBorrowerId },
            dataType: 'json',
            success: function (response) {
                $('#loansLoadingSpinner').hide();

                if (response.error) {
                    $('#loansLoadError').text('Error: ' + response.error).show();
                    return;
                }

                $('#loansTableWrapper').show();

                if (response.count === 0) {
                    $('#noLoansMsg').show();
                    $('#btnGoToNewLoan').show();
                    return;
                }

                // Build table rows
                var rows = '';
                $.each(response.loans, function (i, loan) {
                    var statusLabel = loan.loan_status || 'Active';
                    rows += '<tr>' +
                        '<td><input type="checkbox" class="loanCheckbox" value="' + loan.loan_id + '"></td>' +
                        '<td><strong>' + escHtml(loan.loan_account) + '</strong></td>' +
                        '<td class="text-right">KES ' + loan.original_amount + '</td>' +
                        '<td class="text-right">KES ' + loan.total_paid + '</td>' +
                        '<td class="text-right"><strong style="color:#c0392b;">KES ' + loan.current_balance + '</strong></td>' +
                        '<td><span class="label label-warning">' + escHtml(statusLabel) + '</span></td>' +
                        '<td>' + escHtml(loan.date_created || '') + '</td>' +
                        '</tr>';
                });
                $('#openLoansTableBody').html(rows);
                $('#btnMarkPaidAndContinue').show();
            },
            error: function (xhr, status, err) {
                $('#loansLoadingSpinner').hide();
                $('#loansLoadError').text('Failed to load loans. Please try again. (' + err + ')').show();
            }
        });
    });

    /* ── Select / deselect all checkboxes ───────────────────────────────── */
    $('#selectAllLoans').on('change', function () {
        $('.loanCheckbox').prop('checked', $(this).is(':checked'));
    });

    /* ── Mark selected loans as paid ────────────────────────────────────── */
    $('#btnMarkPaidAndContinue').on('click', function () {
        var selected = [];
        $('.loanCheckbox:checked').each(function () {
            selected.push($(this).val());
        });

        if (selected.length === 0) {
            alert('Please select at least one loan to mark as paid, or click Cancel to go back.');
            return;
        }

        if (!confirm('Are you sure you want to mark ' + selected.length + ' loan(s) as FULLY PAID?\n\nThis will write off any remaining balance and cannot be undone.')) {
            return;
        }

        // Disable button while processing
        var $btn = $(this);
        $btn.prop('disabled', true).html('<i class="fa fa-spinner fa-spin"></i>&nbsp; Processing&hellip;');

        $.ajax({
            url: 'ajax_mark_loan_paid.php',
            type: 'POST',
            data: { loan_ids: selected },
            dataType: 'json',
            success: function (response) {
                $btn.prop('disabled', false).html('<i class="fa fa-check"></i>&nbsp; Mark Selected as Paid &amp; Continue to New Loan');

                if (response.success) {
                    $('#markPaidResult')
                        .html('<div class="alert alert-success"><i class="fa fa-check-circle"></i>&nbsp; ' +
                              escHtml(response.message) +
                              '<br><br><strong>You can now proceed to create a new loan for this customer.</strong></div>')
                        .show();

                    // Hide the table and mark-paid button; show proceed button
                    $('#loansTableWrapper').hide();
                    $btn.hide();
                    $('#btnGoToNewLoan').show();

                } else {
                    $('#markPaidResult')
                        .html('<div class="alert alert-danger"><i class="fa fa-times-circle"></i>&nbsp; ' +
                              escHtml(response.message) + '</div>')
                        .show();
                }
            },
            error: function (xhr, status, err) {
                $btn.prop('disabled', false).html('<i class="fa fa-check"></i>&nbsp; Mark Selected as Paid &amp; Continue to New Loan');
                $('#markPaidResult')
                    .html('<div class="alert alert-danger">Request failed: ' + escHtml(err) + '. Please try again.</div>')
                    .show();
            }
        });
    });

    /* ── "Proceed to New Loan" — hide warning, reveal affordability form ── */
    $('#btnGoToNewLoan').on('click', function (e) {
        e.preventDefault();
        $('#openLoansModal').modal('hide');
        // Hide the outstanding-balance warning block
        $('#openLoansWarning').fadeOut(300);
        // Show the affordability form panel and its submit button
        $('#affordabilityPanel').fadeIn(400);
        $('#affordabilitySubmitRow').fadeIn(400);
        // Scroll to the affordability form
        setTimeout(function(){
            $('html, body').animate({ scrollTop: $('#affordabilityPanel').offset().top - 60 }, 400);
        }, 350);
    });

    /* ── Helper: escape HTML to prevent XSS in dynamic content ─────────── */
    function escHtml(str) {
        if (!str) return '';
        return String(str)
            .replace(/&/g, '&amp;')
            .replace(/</g, '&lt;')
            .replace(/>/g, '&gt;')
            .replace(/"/g, '&quot;')
            .replace(/'/g, '&#039;');
    }

});
</script>
