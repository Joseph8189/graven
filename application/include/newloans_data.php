<?php

// Helper available throughout file (also defined inline later)
if (!function_exists('roundToPartial')) {
    function roundToPartial($value, $roundTo) {
        if ($roundTo == 0) return $value;
        return round($value / $roundTo) * $roundTo;
    }
}
// ── Admin-visible error reporting (replaces silent blank page) ────────────────
error_reporting(E_ALL);
ini_set('display_errors', 0); // don't dump raw errors into HTML mid-page
$_newloans_errors = [];

function nl_err($msg) { global $_newloans_errors; $_newloans_errors[] = $msg; }
function nl_show_errors() {
    global $_newloans_errors;
    if (empty($_newloans_errors)) return;
    echo '<div class="alert alert-danger" style="margin:15px;border-left:5px solid #c0392b;">';
    echo '<h4><i class="fa fa-exclamation-triangle"></i> &nbsp;New Loan Form — Setup Issues</h4><ul>';
    foreach ($_newloans_errors as $e) echo '<li>' . htmlspecialchars($e) . '</li>';
    echo '</ul><p class="text-muted" style="font-size:11px;">These errors are only visible to administrators.</p></div>';
}

//FIXME, On product change, get the charges from AJAX using accountType ....

$get = mysqli_query($link, "SELECT * FROM loan_settings order by id");
if (!$get) nl_err("loan_settings query failed: " . mysqli_error($link));

$loan_fees_row = mysqli_fetch_assoc(mysqli_query($link, "select * from loanfees"));
if (!$loan_fees_row) nl_err("loanfees table is empty — run fix_seed_data.php to seed it.");
$fees      = $loan_fees_row ? json_decode($loan_fees_row['loan_fees'], true) : [];
$isInsurance = $loan_fees_row ? $loan_fees_row['insurance_on_total_loan'] : 0;

$query   = mysqli_query($link, "SELECT (scoring) FROM systemset");
$scoring = $query ? mysqli_fetch_array($query, MYSQLI_ASSOC) : ['scoring' => 0];

$settings           = $get ? mysqli_fetch_assoc($get) : [];
$minimumLoan        = $settings['minimum_loan']    ?? 0;
$maximumLoan        = $settings['maximum_loan']    ?? 0;
$defaultDuration    = $_POST['basicInfo']['instalmentsCount'] ?? ($settings['default_duration'] ?? 12);
$defaultInterestRate= $settings['interest_rate']   ?? 0;
$interestMethod     = $settings['interest_method'] ?? 'Flat';

$getFees    = mysqli_query($link, "select * from loan_additional_settings where percentage >0 order by id");
$feesTotal  = 0;
$insuranceFee = 0;
$totalFixed = 0;

// Session checks — tell admin exactly what is missing
if (!isset($_SESSION['tid']))  nl_err("Session expired or not logged in (\$_SESSION['tid'] missing). Please log in again.");
if (!isset($_SESSION['id']))   nl_err("No borrower selected (\$_SESSION['id'] missing). Go to Apply New Loan, search for a customer first.");
if (!isset($_SESSION['name'])) nl_err("Borrower name not in session (\$_SESSION['name'] missing). Go to Apply New Loan and search again.");

////To Control Minimum Input on the Form////
$minLoanAllowed  = 0;
$totalLoan       = $minLoanAllowed + ($minLoanAllowed * $defaultInterestRate / 100) + ($minLoanAllowed * $feesTotal / 100) + $totalFixed;
$insuranceAmount = round($totalLoan * $insuranceFee / 100, 2);
$totalLoanAmount = $totalLoan + $insuranceAmount;
$disposableIncome = $defaultDuration > 0 ? round($totalLoanAmount / $defaultDuration, 2) : 0;

//$_SESSION['tab_1'] = 1;

if(isset($_POST['tab_1'])) {
            $_SESSION['tab_1'] = 1;       
    }
// Also activate tab_1 when arriving via the affordability form redirect (GET search=true)
// and the session already has borrower data set by applynewloan_data.php
if(isset($_GET['search']) && $_GET['search'] === 'true' && isset($_SESSION['id'])) {
    $_SESSION['tab_1'] = 1;
}
if(isset($_POST['continue'])) { 
   unset($_POST['tab_1']);
   unset($_SESSION['tab_1']);
   $_SESSION['continue'] = 1;
   // ── Persist Tab 1 POST data to session so Tab 2 can always access it ──
   if (!empty($_POST['loanProduct']))  $_SESSION['loanProduct']  = $_POST['loanProduct'];
   if (!empty($_POST['loanReason']))   $_SESSION['loanReason']   = $_POST['loanReason'];
   if (!empty($_POST['basicInfo']))    $_SESSION['basicInfo']    = $_POST['basicInfo'];
   if (!empty($_POST['id']))           $_SESSION['tab1_id']      = $_POST['id'];
}
if(isset($_POST['continuetoloanform'])) { 
   unset($_SESSION['tab_1']);
   unset($_SESSION['continue']);
   $_SESSION['Lnprocfees'] = 1;
}

?>
<div class="box">
    <?php nl_show_errors(); ?>
    <link rel="stylesheet"
          href="https://cdnjs.cloudflare.com/ajax/libs/ion-rangeslider/2.3.1/css/ion.rangeSlider.min.css"/>
    <style>
        #panel {
            display: none; 
        }
    </style>
    <style rel="stylesheet" href="style.scss"></style>
    <style>
        .slidecontainer {
            width: 100%;
        }

        .slider {
            -webkit-appearance: none;
            width: 100%;
            height: 25px;
            background: #d3d3d3;
            outline: none;
            opacity: 0.7;
            -webkit-transition: .2s;
            transition: opacity .2s;
        }

        .slider:hover {
            opacity: 1;
        }

        .slider::-webkit-slider-thumb {
            -webkit-appearance: none;
            appearance: none;
            width: 25px;
            height: 25px;
            background: #4CAF50;
            cursor: pointer;
        }

        .slider::-moz-range-thumb {
            width: 25px;
            height: 25px;
            background: #4CAF50;
            cursor: pointer;
        }

    </style>
    <script src="https://code.jquery.com/jquery-1.11.0.min.js"
            integrity="sha256-spTpc4lvj4dOkKjrGokIrHkJgNA0xMS98Pw9N7ir9oI=" crossorigin="anonymous"></script>
    <script>
        $(document).ready(function () {

            $("a.submit[form='myForm']").click(function () {

                document.getElementById("myForm").submit();

            });

        });
    </script>

    <div class="box-body">
        <div class="panel panel-success">
            <div class="panel-heading">
                <h3 class="panel-title"><i class="fa fa-file"></i>&nbsp;&nbsp; New Loan Application </h3>
            </div>
            <div class="box-body">
                <div class="nav-tabs-custom">
                    <ul class="nav nav-tabs"> 

                        <?php if(isset($_SESSION['tab_1'])) { ?>
                            <li class="active"><a href="#tab_1" data-toggle="tab"><strong> Loan Primary Information </strong></a></li> <?php } ?>
						
                        <?php if(isset($_SESSION['continue'])) { ?>
                            <li class="active"><a href="#tab_2" data-toggle="tab"><strong> Loan Details & Terms</strong></a></li> <?php } ?>
							
                        <?php if(isset($_SESSION['loanprocfeespending'])) { ?>
                            <li class="active"><a href="#tab_3" data-toggle="tab"><strong> Loan Processing Fees </strong></a></li> <?php } ?>
                    </ul>

                    <div class="tab-content">
                        <?php if (!isset($_SESSION['tab_1']) && !isset($_SESSION['continue']) && !isset($_SESSION['loanprocfeespending'])): ?>
                        <div class="tab-pane active" id="tab_none">
                            <div class="alert alert-warning" style="margin:20px;">
                                <h4><i class="fa fa-arrow-left"></i> &nbsp;No customer selected</h4>
                                <p>You need to search for a customer before opening the New Loan form.</p>
                                <a href="applynewloan.php" class="btn btn-primary">
                                    <i class="fa fa-search"></i> &nbsp;Go to Apply New Loan
                                </a>
                            </div>
                        </div>
                        <?php endif; ?>
                        <div class="tab-pane <?php if(isset($_SESSION['tab_1'])) {
                            echo "active";
                        } ?>" id="tab_1">

                            <h5 class="text-red text-bold">  Primary Information:  </h5>
                            <form class="form-horizontal" method="post" enctype="multipart/form-data">
                                <input type="hidden" name="id" value="<?php echo $_SESSION['id']; ?>">
                                <input type="hidden" name="priform" value="1">
                                <?php
                                // $userOrigin = 'db' when borrower exists in the borrowers table
                                $userOrigin = (isset($_SESSION['id']) && !empty($_SESSION['id'])) ? 'db' : 'new';
                                ?>
                                <?php if ($_SESSION['member'] == 1) {   // and $member_status=="Active"
                                    ?>

                                    <div class="form-group">
                                        <label for="membership" class="col-sm-3 control-label"> Regular * </label>
                                        <div class="col-sm-6">
                                            <input type="checkbox" id="membership" name="basicInfo[membership]"
                                                   value="1" checked>
                                        </div>
                                    </div>
                                <?php } else { ?>
                                    <div class="form-group">
                                        <label for="membership" class="col-sm-3 control-label">Regular *</label>
                                        <div class="col-sm-6">
                                            <input type="checkbox" id="membership" name="basicInfo[membership]"
                                                   value="0">
                                        </div>
                                    </div>
                                <?php } ?>
                                <div class="form-group">
                                    <label for="" class="col-sm-3 control-label">First Name *</label>
                                    <div class="col-sm-6">
                                        <input type="hidden" name="basicInfo[firstname]" value="<?php if (isset($_SESSION['name'])) {
                                                   echo $_SESSION['name'];
                                               } ?>">
											   
                                        <input name=""
                                               value="<?php if (isset($_SESSION['name'])) {echo $_SESSION['name']; } ?>"
                                               type="text" class="form-control"
                                               placeholder="First Name"
                                               disabled>
                                    </div>
                                </div>

                                <div class="form-group">
                                    <label for="" class="col-sm-3 control-label">Last Name *</label>
                                    <div class="col-sm-6">
                                        <input type="hidden" name="basicInfo[lastname]" value="<?php if (isset($_SESSION['surname'])) {
                                                   echo $_SESSION['surname'];
                                               } ?>">
                                        <input name=""
                                               value="<?php if (isset($_SESSION['surname'])) {echo $_SESSION['surname'];} ?>"
											   type="text" class="form-control"
                                               placeholder="Last Name"
                                               disabled>
                                    </div>
                                </div>
                                <div class="form-group">
                                    <label for="" class="col-sm-3 control-label">Identity No *(ID / Passport No.)</label>
                                    <div class="col-sm-6">
                                        <input type="hidden" name="basicInfo[employeeCode]" value="<?php if (isset($_SESSION['identity'])) {
                                                   echo $_SESSION['identity'];
                                               } ?>">
                                        <input name="basicInfo[employeeCode]" type="text"
                                               value="<?php if (isset($_SESSION['identity'])) { echo $_SESSION['identity'];} ?>"
                                               class="form-control"
                                               placeholder="Identity Code"
                                               disabled>
                                    </div>
                                </div>
                                <div class="form-group">
                                    <label for="inputLoanType" class="col-sm-3 control-label">Loan Type *</label>
                                    <div class="col-sm-6">
                                        <select class="form-control" name="loanProduct" id="accountType" required>
                                            <?php
                                            $select = mysqli_query($link, "SELECT * FROM products") or die (mysqli_error($link));

                                            while ($row = mysqli_fetch_array($select)) {
                                                $productConfig = json_decode($row['product_configuration'], true);
                                                $productMembership = $productConfig['members'];
                                                $glCode = $productConfig['gl_code'];
                                                ?>
                                                <option value="<?php echo $glCode . "-" . $productConfig['productName']; ?>" <?php if ($_SESSION['member'] == '1' and $productMembership == 'Yes' and $_SESSION['status'] == "Active" and $glCode == "11002") {
                                                    echo "selected";
                                                } ?>><?php echo $glCode . "-" . $row['product_name']; ?></option>
                                                <?php
                                            }

                                            ?>

                                        </select>

                                    </div>

                                </div>

                                <div class="form-group">
                                    <label for="" class="col-sm-3 control-label">Reason for Loan *</label>
                                    <div class="col-sm-6">
                                        <select name="loanReason" id="loanReason" class="form-control" required>
                                            <option value="J" SELECTED> SME/MSME Business Loan: A loan to a sole proprietor </option>
                                        </select>
                                    </div>

                                </div>
                                <?php if ($userOrigin == 'db') { ?>
                                    <div class="form-group">
                                        <label for="" class="col-sm-3 control-label">Date Of Birth *</label>
                                        <div class="col-sm-6">
                                            <input name="basicInfo[dateOfBirth]"
                                                   value="<?php if ($dateOfBirth != "0000-00-00") {
                                                       echo "$dateOfBirth";
                                                   } else {
                                                       echo date("Y-m-d", strtotime('-18 years'));
                                                   } ?>"
                                                   type="date" class="form-control"
                                                   max="<?php echo date("Y-m-d", strtotime('-18 years')); ?>"
                                                   placeholder="Date of Birth"
                                                   required>
                                        </div>
                                    </div>

                                    <div class="form-group">
                                        <label for="" class="col-sm-3 control-label">Employer *</label>
                                        <div class="col-sm-6">
                                            <input name="basicInfo[employer]"
                                                   value="<?php echo $employer ?>"
                                                   type="text" class="form-control"
                                                   placeholder="Employer"
                                                   required>
                                        </div>
                                    </div>

                                    <div class="form-group">
                                        <label for="" class="col-sm-3 control-label">Salary *</label>
                                        <div class="col-sm-6">
                                            <input name="basicInfo[salary]"
                                                   type="number"
                                                   class="form-control"
                                                   placeholder="Salary"
                                                   value="<?php echo $salary ?>"
                                                   required>
                                        </div>
                                    </div>
                                    <?php
                                    $strJsonFileContents = file_get_contents('include/packages.json');
                                    $arrayOfTypes = json_decode($strJsonFileContents, true);
                                    ?>
                                    <div class="form-group">
                                        <label for="" class="col-sm-3 control-label"> Income Frequency * </label>
                                        <div class="col-sm-6">
                                            <select name="basicInfo[frequency]" class="form-control" required>
                                                <option value=""> --Select-- </option>
                                                <?php
                                                foreach ($arrayOfTypes['incomeFrequencyCode'] as $key => $value) {
                                                    if ($row['frequency'] == $key) {
                                                        echo "<option value='$key' selected>$value</option>";
                                                    } else {
                                                        echo "<option value='$key'>$value</option>";
                                                    }
                                                }
                                                ?>
                                            </select>
                                        </div>
                                    </div>
                                <?php } ?>
                                <div class="form-group">
                                    <label for="" class="col-sm-3 control-label">Required Loan *</label>
                                    <div class="col-sm-6">
                                        <input name="basicInfo[principalAmount]"
                                               type="number"
                                               class="form-control"
                                               placeholder="Required Loan Amount"
                                               id="requiredLoan"
                                               min="5000"
                                               max="1000000"
                                               step="0.01"
                                               value=""
                                               required>
                                    </div>
                                </div>
                                <div class="form-group">
                                    <label for="" class="col-sm-3 control-label">Number of Weekly Repayments<br/>(Weekly Instalments) *</label>
                                    <div class="col-sm-6">
                                        <input name="basicInfo[instalmentsCount]"
                                               type="number"
                                               class="form-control"
                                               placeholder="Loan to be repaid in xx Instalments"
                                               id="requiredLoan2"
                                               min="1"
                                               max="108"
                                               step="0.01"
                                               value=""
                                               required>
                                    </div>
                                </div>
                                <div class="form-group">
                                    <label for="" class="col-sm-3 control-label"> Chargable Intrest Rate(Upfront) *</label>
                                    <div class="col-sm-6">
                                        <input name="basicInfo[ChargableIntrest]"
                                               type="number"
                                               class="form-control"
                                               placeholder="Chargable Intrest. Lowest 15% & Highest 30%"
                                               id="requiredLoan21"
                                               min="15"
                                               max="30"
                                               step="0.01"
                                               value=""
                                               required>
                                    </div>
                                </div>
                                <div class="form-group">
                                    <label for="" class="col-sm-3 control-label"> Disposable Income *</label>
                                    <div class="col-sm-6">
                                        <input name="basicInfo[disposableIncome]"
                                               type="number"
                                               class="form-control"
                                               placeholder="Disposable"
                                               min="0"
                                               value="<?php echo $_SESSION['affordabilityCheck']['max_available']; ?>"
                                               step="0.01"
                                               readonly
                                               required>
                                    </div>
                                </div>
                                <div align="center">
                                    <div class="box-footer">
                                        <button type="reset" class="btn btn-primary btn-flat"><i
                                                    class="fa fa-times">&nbsp;Reset</i>
                                        </button>
                                        <button name="continue" type="submit" class="btn btn-success"><i
                                                    class="fa fa-save">&nbsp;Continue</i>
                                        </button>

                                    </div>
                                </div>

                            </form>
                        </div>

                        <div class="tab-pane <?php if (isset($_SESSION['loanprocfeespending'])) {
                            echo "active";
                        } ?>" id="tab_3">
						<?php 

							// Loan processing fees payment result message
							if(isset($_SESSION['isnotloanprocfeespaid'])) { 
							echo '<div class="alert alert-error">
                                     <a href = "#" class = "close" data-dismiss= "alert"> &times;</a>
                                    <strong> An error occured while processing loan application fees through Mobile Phone Request. '.$_SESSION['paymenterror'].'<br/>Please send request again or confirm with customer for manual payment processing.</strong></div>';
							}
							
							if(isset($_SESSION['isloanprocfeesconfpending'])) { 
							echo '<div class="alert alert-success">
                                     <a href = "#" class = "close" data-dismiss= "alert"> &times;</a>
                                    <strong> Payment request has been sent to customer on Mobile No '.$_GET['msisdn'].' Ask the customer to enter PIN No & Press OK.</strong></div>';
							}
						
						    include('loanProcessingFeesForm.php');
						?>
						</div>

                        <div class="tab-pane <?php if (isset($_SESSION['continue'])) {
                            echo "active";
                        } ?>" id="tab_2">
                            <?php
                            // ── Tab 2 error collector ─────────────────────────────────────────
                            $tab2_errors = [];

							//EDIT LOAN
                            if (isset($_GET['loanId'])) {
                                $loan_id = mysqli_real_escape_string($link, $_GET['loanId']);
                                $getLoan = mysqli_fetch_assoc(mysqli_query($link, "select * from loan_info where id='$loan_id'"));
                                if (!$getLoan) $tab2_errors[] = "Loan ID {$loan_id} not found in loan_info.";
                                $glCode = $getLoan['gl_code'] ?? '';
                                $productId = $getLoan['loan_product'] ?? '';
                                $borrower = $getLoan['borrower'] ?? '';
                                $getProduct = mysqli_query($link, "SELECT * FROM products where product_id='$productId'");
                                $config = mysqli_fetch_assoc($getProduct);
                                if (!$config) $tab2_errors[] = "Product ID '$productId' not found in products table.";
                                $productConfig = $config ? json_decode($config['product_configuration'], true) : [];
                                if (!$productConfig) $tab2_errors[] = "product_configuration is empty for product '$productId'. Run fix_seed_data.php.";

                                $productId           = $config['product_id'] ?? 0;
                                $maxLoanAllowed      = $productConfig['maxLoanPrincipalAmount'] ?? 500000;
                                $minLoanAllowed      = $productConfig['minLoanPrincipalAmount'] ?? 1000;
                                $defaultDuration     = $getLoan['loan_duration'] ?? 12;
                                $defaultInterestRate = $productConfig['defaultLoanInterest'] ?? 10;
                                $defaultInterestGL   = $productConfig['interestGlCode'] ?? '40001';
                                $maxLoanDuration     = $productConfig['maxLoanDuration'] ?? 24;
                                $minLoanDuration     = $productConfig['minLoanDuration'] ?? 1;
                                $productCode         = $productConfig['productCode'] ?? '';
                                $compuscanAccountType= $productConfig['accountType'] ?? '';
                                $interestPeriod      = $productConfig['interestPeriod'] ?? 'Monthly';
                                $loanDurationPeriod  = $productConfig['loanDurationPeriod'] ?? 'Months';
                                foreach (($productConfig['productPercentageFees'] ?? []) as $key => $value) {
                                    $feesTotal += $value['percentage'];
                                }
                                $interestMethod = $productConfig['loanInterestMethod'] ?? 'Flat';
                                $loan = $getLoan['amount'] ?? 0;
                            } else {
                                // New LOAN — data comes from tab_1 POST, with session fallback
                                // (session was saved when Continue was clicked)
                                $loanProductRaw = $_POST['loanProduct'] ?? $_SESSION['loanProduct'] ?? '';
                                $loanReason     = $_POST['loanReason']  ?? $_SESSION['loanReason']  ?? 'J';

                                if (empty($loanProductRaw)) {
                                    $tab2_errors[] = "Loan product not found. Please go back to Primary Information and click Continue again.";
                                }

                                $parts       = explode("-", $loanProductRaw);
                                $accountType = $parts[1] ?? '';

                                $getProduct = mysqli_query($link, "SELECT * FROM products where product_name='" . mysqli_real_escape_string($link, $accountType) . "'");
                                $config = mysqli_fetch_assoc($getProduct);
                                if (!$config && $accountType !== '') {
                                    $getProduct2 = mysqli_query($link, "SELECT * FROM products LIMIT 1");
                                    $config = mysqli_fetch_assoc($getProduct2);
                                    if ($config) $tab2_errors[] = "Product '$accountType' not found — using first available product '{$config['product_name']}' as fallback.";
                                }
                                if (!$config) $tab2_errors[] = "No products found in the products table. Add at least one product.";

                                $productConfig       = $config ? json_decode($config['product_configuration'], true) : [];
                                if (!$productConfig)  $tab2_errors[] = "product_configuration is empty for '{$config['product_name']}'. Run fix_seed_data.php.";

                                $productId           = $config['product_id']                          ?? 0;
                                $maxLoanAllowed      = $productConfig['maxLoanPrincipalAmount']        ?? 500000;
                                $minLoanAllowed      = $productConfig['minLoanPrincipalAmount']        ?? 1000;

                                // Merge POST and session for basicInfo — POST wins if present
                                $_bi = array_merge($_SESSION['basicInfo'] ?? [], $_POST['basicInfo'] ?? []);

                                $defaultDuration     = $_bi['instalmentsCount']                        ?? ($productConfig['defaultLoanDuration'] ?? 12);
                                $defaultInterestRate = $productConfig['defaultLoanInterest']           ?? 10;
                                $defaultInterestGL   = $productConfig['interestGlCode']                ?? '40001';
                                $maxLoanDuration     = $productConfig['maxLoanDuration']               ?? 24;
                                $minLoanDuration     = $productConfig['minLoanDuration']               ?? 1;
                                $productCode         = $productConfig['productCode']                   ?? '';
                                $compuscanAccountType= $productConfig['accountType']                   ?? '';
                                $interestPeriod      = $productConfig['interestPeriod']                ?? 'Monthly';
                                $loanDurationPeriod  = $productConfig['loanDurationPeriod']            ?? 'Months';
                                foreach (($productConfig['productPercentageFees'] ?? []) as $key => $value) {
                                    $feesTotal += $value['percentage'];
                                }
                                $interestMethod = $productConfig['loanInterestMethod'] ?? 'Flat';

                                $employer   = $_bi['employer']        ?? '';
                                $frequency  = $_bi['frequency']       ?? '';
                                $occupation = $_bi['occupation']      ?? '';
                                $salary     = $_bi['salary']          ?? '0';
                                $loan       = $_bi['principalAmount'] ?? '0';
                                $member     = $_bi['membership']      ?? '0';

                                $id = $_POST['id'] ?? $_SESSION['tab1_id'] ?? $_SESSION['id'] ?? '';
                                if ($id !== '') {
                                    $disposableIncome = $_bi['disposableIncome'] ?? 0;
                                    $employeeCode     = $_bi['employeeCode']     ?? '';
                                    mysqli_query($link, "UPDATE borrowers SET salary='" . mysqli_real_escape_string($link,$salary) . "', disposable_income='" . mysqli_real_escape_string($link,$disposableIncome) . "', income_frequency='" . mysqli_real_escape_string($link,$frequency) . "', occupation='" . mysqli_real_escape_string($link,$occupation) . "', employer='" . mysqli_real_escape_string($link,$employer) . "' WHERE id='" . mysqli_real_escape_string($link,$id) . "'");
                                } else {
                                    $id = '';
                                }
                            }

                            // Show any tab_2 errors before the form
                            if (!empty($tab2_errors)) {
                                echo '<div class="alert alert-danger" style="margin:15px 0; border-left:5px solid #c0392b;">';
                                echo '<h4><i class="fa fa-exclamation-triangle"></i> &nbsp;Loan Details — Issues</h4><ul>';
                                foreach ($tab2_errors as $e) echo '<li>' . htmlspecialchars($e) . '</li>';
                                echo '</ul></div>';
                            }
                            // If no DB borrower id, store temp borrower
                            if (empty($id)) {
                                $bi = $_POST['basicInfo'] ?? [];
                                $_SESSION['basicInfo'] = $bi;
                                $firstName        = $bi['firstname']        ?? '';
                                $lastName         = $bi['lastname']         ?? '';
                                $disposableIncome = $bi['disposableIncome'] ?? 0;
                                $employeeCode     = $bi['employeeCode']     ?? '';
                                $membership       = $bi['membership']       ?? 0;
                                $sessionId        = session_id();
                                if ($employeeCode !== '') {
                                    $get = mysqli_query($link, "SELECT * FROM temp_borrowers WHERE emp_code='" . mysqli_real_escape_string($link,$employeeCode) . "'");
                                    if (mysqli_num_rows($get) == 0) {
                                        mysqli_query($link, "INSERT INTO temp_borrowers VALUES (0,'" . mysqli_real_escape_string($link,$firstName) . "','" . mysqli_real_escape_string($link,$lastName) . "','" . mysqli_real_escape_string($link,$employer) . "','" . mysqli_real_escape_string($link,$salary) . "','" . mysqli_real_escape_string($link,$disposableIncome) . "','$sessionId','$tid','" . mysqli_real_escape_string($link,$employeeCode) . "')");
                                    }
                                    $newId = mysqli_fetch_assoc(mysqli_query($link, "SELECT * FROM temp_borrowers WHERE emp_code='" . mysqli_real_escape_string($link,$employeeCode) . "' AND fname='" . mysqli_real_escape_string($link,$firstName) . "' AND lname='" . mysqli_real_escape_string($link,$lastName) . "'"));
                                }
                            }
							
                            ?>

                            <form class="form-horizontal" method="post" enctype="multipart/form-data"
                                  action="process_loan_info.php">
                                <?php
                                // Use $_bi which already merges session + POST (set in new loan branch above)
                                // For edit branch, fall back to empty array
                                $bi = $_bi ?? array_merge($_SESSION['basicInfo'] ?? [], $_POST['basicInfo'] ?? []);
                                ?>
                                <!--//Information of the New Borrower --> 
                                <input type="hidden" name="loanId"        value="<?php echo htmlspecialchars($_GET['loanId'] ?? ''); ?>">
                                <input type="hidden" name="newName"       value="<?php echo htmlspecialchars($bi['firstname']        ?? $_SESSION['name']    ?? ''); ?>">
                                <input type="hidden" name="newSurname"    value="<?php echo htmlspecialchars($bi['lastname']         ?? $_SESSION['surname'] ?? ''); ?>">
                                <input type="hidden" name="salary"        value="<?php echo htmlspecialchars($bi['salary']           ?? '0'); ?>">
                                <input type="hidden" name="disposableIncome" value="<?php echo htmlspecialchars($bi['disposableIncome'] ?? $_SESSION['affordabilityCheck']['max_available'] ?? '0'); ?>">
                                <input type="hidden" name="id"            value="<?php echo htmlspecialchars($id ?? $_SESSION['id'] ?? ''); ?>">
                                <input type="hidden" name="newCode"       value="<?php echo htmlspecialchars($bi['employeeCode']     ?? $_SESSION['identity'] ?? ''); ?>">
                                <input type="hidden" name="employer"      value="<?php echo htmlspecialchars($bi['employer']         ?? $_SESSION['employer'] ?? ''); ?>">
                                <input type="hidden" name="dateOfBirth"   value="<?php echo htmlspecialchars($bi['dateOfBirth']      ?? $_SESSION['dateofbirth'] ?? ''); ?>">
                                <input type="hidden" name="membership"    value="<?php echo htmlspecialchars($bi['membership']       ?? $_SESSION['member'] ?? '0'); ?>">
                                <input type="hidden" name="ChargableIntrest" value="<?php echo htmlspecialchars($bi['ChargableIntrest'] ?? '0'); ?>">
                                <input type="hidden" name="incomeFrequency"  value="<?php echo htmlspecialchars($bi['frequency']     ?? ''); ?>">
                                <input type="hidden" name="compuscanAccountType" value="<?php echo htmlspecialchars($compuscanAccountType ?? ''); ?>">
                                <input type="hidden" name="loanProduct"   value="<?php echo htmlspecialchars($_SESSION['loanProduct'] ?? $_POST['loanProduct'] ?? ''); ?>">
                                <input type="hidden" name="loanReason"    value="<?php echo htmlspecialchars($_SESSION['loanReason']  ?? $_POST['loanReason']  ?? 'J'); ?>">
                                <div class="box-body">
                                    <h5 class="text-red text-bold"> Borrower Information: </h5>
                                    <div class="form-group">
                                        <label for="" class="col-sm-3 control-label"> Borrower ID </label>
                                        <div class="col-sm-6">
                                            <?php
                                            // Resolve borrower display name — prefer DB, fall back to session/POST
                                            $borrowerDisplayName = '';
                                            $borrowerIdForForm   = $id ?? '';

                                            if (!empty($id)) {
                                                if (isset($_GET['loanId'])) {
                                                    $borrowerIdForForm = $getLoan['borrower'] ?? $id;
                                                }
                                                $getBorrower = mysqli_query($link, "SELECT fname, lname FROM borrowers WHERE id='" . mysqli_real_escape_string($link, $borrowerIdForForm) . "' LIMIT 1");
                                                if ($getBorrower && $brow = mysqli_fetch_assoc($getBorrower)) {
                                                    $borrowerDisplayName = $brow['fname'] . ' ' . $brow['lname'];
                                                }
                                            } else {
                                                // Fall back to session or POST
                                                $borrowerDisplayName = trim(
                                                    ($_SESSION['name']    ?? $_POST['basicInfo']['firstname'] ?? '') . ' ' .
                                                    ($_SESSION['surname'] ?? $_POST['basicInfo']['lastname']  ?? '')
                                                );
                                            }

                                            if ($borrowerDisplayName === '') {
                                                $borrowerDisplayName = $_SESSION['name'] ?? '';
                                                if (isset($_SESSION['surname'])) $borrowerDisplayName .= ' ' . $_SESSION['surname'];
                                            }
                                            ?>
                                            <input type="text" class="form-control" readonly name="borrower_display"
                                                   value="<?php echo htmlspecialchars($borrowerDisplayName); ?>">
                                            <input type="hidden" name="borrower" value="<?php echo htmlspecialchars($borrowerIdForForm); ?>">
                                        </div>
                                    </div>
                                    <?php if(isset($_GET['loanId'])){ ?>
                                    <div class="form-group">
                                        <label for="inputLoanType" class="col-sm-3 control-label">Account Type *</label>
                                        <div class="col-sm-6">
                                            <select class="form-control" name="loanProductUpdate" id="loanProductUpdate">
                                                <option value="">--Select--</option>
                                                <?php
                                                $selectProduct = mysqli_query($link, "SELECT * FROM products") or die (mysqli_error($link));

                                                while ($rowProduct = mysqli_fetch_array($selectProduct)) {
                                                    $product_Config = json_decode($rowProduct['product_configuration'], true);
                                                    $productMembership = $product_Config['members'];
                                                    $glCode = $product_Config['gl_code'];
                                                    $prodId=$rowProduct['product_id'];
                                                    ?>
                                                    <option value="<?php echo $glCode . "-" . $product_Config['productName']; ?>" <?php if ($prodId==$productId) {
                                                        echo "selected";
                                                    } ?>><?php echo $glCode . "-" . $rowProduct['product_name']; ?></option>
                                                    <?php
                                                }

                                                ?>

                                            </select>

                                        </div>

                                    </div>
                                        <div class="form-group">
                                            <label for="" class="col-sm-3 control-label">Reason for Loan *</label>
                                            <div class="col-sm-6">
                                                <select name="loanReasonUpdate" id="loanReasonUpdate" class="form-control" required>
                                                    <option value="">--Select--</option>
                                                    <option <?php if(isset($_GET['loanId'])){if($getLoan['reason']=="R"){echo "selected";}} ?> value="R">Consolidation Loan: A loan resulting from the Debt
                                                        Consolidation
                                                    </option>
                                                    <option <?php if(isset($_GET['loanId'])){if($getLoan['reason']=="J"){echo "selected";}} ?> value="J">SME/MSME Business Loan: A loan to a sole proprietor</option>
                                                </select>
                                            </div>

                                        </div>
                                    <?php } ?>
                                    <input type="hidden" name="loanReason_display" value="<?php echo htmlspecialchars($loanReason ?? 'J'); ?>">
                                    <div class="form-group">
                                        <label for="ownershipType" class="col-sm-3 control-label">Business Ownership Type
                                            *</label>
                                        <div class="col-sm-6">
                                            <select class="form-control" name="ownershipType" id="ownershipType"
                                                    required>
                                                <option <?php if (isset($_GET['loanId'])) {
                                                    if ($getLoan['ownership_type'] == "01") {
                                                        echo "selected";
                                                    }
                                                } ?> value="01">Sole Proprietor
                                                </option>
                                            </select>

                                        </div>

                                    </div>
                                    <div class="form-group">
                                        <label for="" class="col-sm-3 control-label"> Loan Account No.</label>
                                        <div class="col-sm-6">
                                            <?php

                                            $accountNumber = 0;

                                            $getMaxAccount = mysqli_query($link, "select * from loan_info where loan_product='$productId'");

                                            //$count = mysqli_fetch_assoc($getMaxAccount);
                                            $records = mysqli_num_rows($getMaxAccount) + 2;
                                            if (mysqli_num_rows($getMaxAccount) >= 0 && mysqli_num_rows($getMaxAccount) < 10) {
                                                $accountNumber = "0000" . $records;
                                            } else if (mysqli_num_rows($getMaxAccount) >= 9 && mysqli_num_rows($getMaxAccount) < 100) {
                                                $accountNumber = "000" . $records;
                                            } else if (mysqli_num_rows($getMaxAccount) >= 99 && mysqli_num_rows($getMaxAccount) < 1000) {
                                                $accountNumber = "00" . $records;
                                            } else if (mysqli_num_rows($getMaxAccount) >= 999 && mysqli_num_rows($getMaxAccount) < 10000) {
                                                $accountNumber = "0" . $records;
                                            } else {
                                                $accountNumber = "" . $records;
                                            }
                                            if (!isset($_GET['loanId'])) {
                                                $account = date('Ym') . $productCode . "$accountNumber";
                                            } else {
                                                $account = $getLoan['baccount'];
                                            }
                                            ?>
                                            <input name="account" type="text" class="form-control"
                                                   value="<?php echo $account; ?>"
                                                   placeholder="Account Number" readonly>

                                        </div>
                                    </div>
                                    <input type="hidden" name="productCode" value="<?php echo $productCode; ?>">
                                    <input type="hidden" name="productId" value="<?php echo $productId; ?>">
                                    <div class="form-group">
                                        <label for="" class="col-sm-3 control-label">Application Date</label>
                                        <div class="col-sm-6">
                                            <?php
                                            if (!isset($_GET['loanId'])) {
                                                $applicationDate = date('Y-m-d');
                                            } else {
                                                $applicationDate = $getLoan['date_release'];
                                            }
                                            ?>
                                            <input name="date_application" type="text"
                                                   value="<?php echo $applicationDate ?>"
                                                   class="form-control pull-right" readonly>
                                        </div>
                                    </div>

                                    <div class="form-group">
                                        <label for="" class="col-sm-3 control-label">Credit Officer / Agent <br/> Loan Captured By</label>
                                        <div class="col-sm-6">
                                            <?php
                                            $tid = $_SESSION['tid'];
                                            $sele = mysqli_query($link, "SELECT * from user WHERE id = '$tid'") or die (mysqli_error($link));
                                            while ($row = mysqli_fetch_array($sele)) {
                                                ?>
                                                <input name="agent" type="text" class="form-control"
                                                       value="<?php echo $row['name']; ?>" readonly>
                                                <input type="hidden" name="branch"
                                                       value="<?php echo $row['branch']; ?>">
                                            <?php } ?>
                                        </div>
                                    </div>

                                    <div class="panel panel-default">
                                        <div class="panel-body bg-gray-light text-bold"><i class="fa fa-money"></i>
                                            Interest and Terms:
                                            <a href="#" class="show_hide_loan_terms">Show</a></div>
                                    </div>

                                    <div class="slidingDivLoanTerms" style="display: none;">
                                        <h5 class="text-red text-bold">Interest:</h5>
                                        <div class="form-group">
                                            <label for="inputLoanInterestMethod" class="col-sm-3 control-label">Interest
                                                Method</label>
                                            <div class="col-sm-6">
                                                <input type="hidden" name="loan_interest_method"
                                                       value="<?php echo $interestMethod; ?>">
                                                <select class="form-control" disabled="disabled"
                                                        name="loan_interest_method"
                                                        id="inputLoanInterestMethod" required
                                                        onChange="enableDisableMethod();">
                                                    <option value="">--Select Method--</option>
                                                    <option <?php if ($interestMethod == "FLAT_RATE") {
                                                        echo "selected";
                                                    } ?> value="FLAT_RATE"> Flat Rate
                                                    </option>
                                                    <option <?php if ($interestMethod == "INTEREST_ONLY") {
                                                        echo "selected";
                                                    } ?> value="INTEREST_ONLY">Interest-Only
                                                    </option>
                                                    <option <?php if ($interestMethod == "COMPOUND_INTEREST") {
                                                        echo "selected";
                                                    } ?> value="COMPOUND_INTEREST">Compound Interest
                                                    </option>
                                                    <option <?php if ($interestMethod == "REDUCING_RATE_EQUAL_INSTALLMENTS") {
                                                        echo "selected";
                                                    } ?> value="REDUCING_RATE_EQUAL_INSTALLMENTS">Reducing Balance -
                                                        Equal
                                                        Installments
                                                    </option>
                                                    <option <?php if ($interestMethod == "REDUCING_RATE_EQUAL_PRINCIPAL") {
                                                        echo "selected";
                                                    } ?> value="REDUCING_RATE_EQUAL_PRINCIPAL">Reducing Balance - Equal
                                                        Principal
                                                    </option>

                                                </select>
                                            </div>
                                        </div> 

                                        <input type="hidden" name="loan_interest_type" value="percentage">
                                        <div class="form-group">
                                            <label for="inputLoanInterest" id="inputLoanInterestLabel"
                                                   class="col-sm-3 control-label">Loan Interest %</label>
                                            <div class="col-sm-3">
                                                <input type="number" step="0.01" name="loan_interest"
                                                       class="form-control decimal-4-places"
                                                       id="inputLoanInterest"
                                                       value="<?php echo htmlspecialchars($_POST['basicInfo']['ChargableIntrest'] ?? '0'); ?>"
                                                       placeholder="Loan Interest %" required readonly>

                                            </div>
                                            <div class="col-sm-3">
                                                <?php
                                                if ($productConfig['interestPeriod'] == "03") {
                                                    $loan_interest_period = "Per Month";
                                                }
                                                ?>
                                                <input type="hidden" name="loan_interest_period"
                                                       value="<?php echo $loan_interest_period; ?>">
                                                <select class="form-control" name="loan_interest_period" disabled
                                                        id="inputInterestPeriod"
                                                        onChange="check();">

                                                    <option value="Weeks" <?php if ($settings['loanDurationPeriod'] == "01") {
                                                        echo "selected";
                                                    } ?>>UPFRONT BASIS
                                                    </option>

                                                </select>
                                            </div>
                                        </div>
                                        <hr>
                                        <h5 class="text-red text-bold">Duration:</h5>
                                        <div class="form-group">

                                            <label for="inputLoanDuration" class="col-sm-3 control-label">Loan
                                                Duration </label>
                                            <div class="col-sm-3">
                                                <input class="form-control positive-integer" name="loan_duration"
                                                       id="inputLoanDuration"
                                                       value="<?php echo $defaultDuration; ?>"
                                                       type="number"
                                                       min="1"
                                                       max="54"
                                                       required>


                                            </div>
                                            <div class="col-sm-3">
                                                <?php
                                                if ($productConfig['interestPeriod'] == "01") {
                                                    $loan_duration_period = "Weeks";
                                                }
                                                ?>
                                                <input type="hidden" name="loan_duration_period"
                                                       value="<?php echo $loan_duration_period; ?>">
                                                <select class="form-control" name="loan_duration_period" disabled
                                                        id="inputLoanDurationPeriod" required onChange="setNumofRep();">
                                                    <option value="Weeks" <?php if ($productConfig['loanDurationPeriod'] == "01") {
                                                        echo "selected";
                                                    } ?>>Weeks
                                                    </option>
                                                </select>
                                            </div>
                                        </div>
                                        <hr>
                                        <h5 class="text-red text-bold">Repayments:</h5>
                                        <div class="form-group">
                                            <label for="inputLoanPaymentSchemeId" class="col-sm-3 control-label">Repayment
                                                Frequency</label>
                                            <div class="col-sm-6">
                                                <?php
                                                if ($productConfig['loanDurationPeriod'] == "01") {
                                                    $loan_payment_scheme = "Weekly";
                                                }
                                                ?>
                                                <input type="hidden" name="loan_payment_scheme"
                                                       value="<?php echo $loan_payment_scheme; ?>">
                                                <select class="form-control" name="loan_payment_scheme" disabled
                                                        id="inputLoanPaymentSchemeId" required
                                                        onChange=" disableNumRepayments(); setNumofRep();">

                                                    <option value="Weekly" <?php if ($productConfig['loanDurationPeriod'] == "01") {
                                                        echo "selected";
                                                    } ?>>Weekly
                                                    </option>

                                                </select>
                                            </div>

                                        </div>

                                        <div class="form-group">
                                            <label for="inputLoanNumOfRepayments" class="col-sm-3 control-label">Number
                                                of
                                                Repayments</label>
                                            <div class="col-sm-3">
                                                <input class="form-control positive-integer"
                                                       name="loan_num_of_repayments"
                                                       id="inputLoanNumOfRepayments"
                                                       value="<?php echo $defaultDuration ?>"
                                                       type="text" min="1" max="2000"
                                                       required readonly>

                                            </div>

                                            <div class="col-sm-6" id="inputLoanNumOfRepaymentsChanged">
                                            </div>
                                        </div>
                                    </div>
                                    <?php
                                    if ($userOrigin == "cdas") {
                                        if ($affordability == 0.0) {
                                            if (isset($_POST['basicInfo']['disposableIncome'])) {
                                                $disposableIncome = $_POST['basicInfo']['disposableIncome'];
                                            }
                                        } else {
                                            $disposableIncome = $affordability;
                                        }
                                        // echo "<h3 class=\"primary\">running for user in db and cdas</h3>";
                                    } else {
                                        if (isset($_POST['basicInfo']['disposableIncome'])) {
                                            $disposableIncome = $_POST['basicInfo']['disposableIncome'];
                                        }

                                    }
                                    //Define the start of the Slider
                                    $loan=round($loan,0);
                                    if($maxLoanAllowed==$loan){
                                        $fromLoan=$minLoanAllowed;
                                    }else{
                                        $fromLoan=$loan;
                                    }

                                    if(isset($_GET['loanId'])) {
                                        $totalLoanAmount = $loan;        ////Review this formula
                                        $principalAmount = $loan;
                                    }else{
                                        $totalLoanAmount = ($disposableIncome * $defaultDuration) + $totalFixed;        ////Review this formula
                                        $principalAmount = roundToPartial($totalLoanAmount / (1 + ($defaultInterestRate / 100) + ($feesTotal / 100)), 10);
                                        $principalAmountRecommended = roundToPartial($totalLoanAmount / (1 + ($defaultInterestRate / 100) + ($feesTotal / 100)), 10);
                                        $requiredPrincipalAmount = $principalAmount;
                                    }

                                    if ($loan <= $totalLoanAmount) {
                                        $requiredPrincipalAmount = $loan;
                                    }

                                    if ($interestMethod === "COMPOUND_INTEREST" && !isset($_GET['loanId'])) {
                                        //COMPOUND_INTEREST,
                                        $loanAmount = $loan;
                                        $monthlyRate = $defaultInterestRate / 100;
                                        $months = $defaultDuration;
                                        if (!function_exists('calculateInterest')) { function calculateInterest($loanAmount, $monthlyRate, $months)
                                        {
                                            $calInterest = $monthlyRate * $loanAmount;
                                            if ($months > 0) {
                                                $loanAmount = ($calInterest + $loanAmount) * (1 - (1 / $months));
                                                $months = $months - 1;
                                                $calInterest = $calInterest + calculateInterest($loanAmount, $monthlyRate, $months);
                                            }
                                            return $calInterest;
                                        } } // end function_exists guard

                                        $interestValue = calculateInterest($loanAmount, $monthlyRate, $months);
                                    }
                                    else if ($interestMethod === "REDUCING_RATE_EQUAL_INSTALLMENTS" && isset($_GET['loanId'])) {
                                        $totalInterst = 0;
                                        if (!function_exists('PMT')) { function PMT($rate = 0, $nper = 0, $pv = 0, $fv = 0, $type = 0)
                                        {
                                            if ($rate > 0) {
                                                return (-$fv - $pv * pow(1 + $rate, $nper)) / (1 + $rate * $type) / ((pow(1 + $rate, $nper) - 1) / $rate);
                                            } else {
                                                return (-$pv - $fv) / $nper;
                                            }
                                        } } // end PMT guard

                                        $rate = $defaultInterestRate / 100; // rate = 10%
                                        $nper = $defaultDuration; // months
                                        $pv = $requiredPrincipalAmount; //Principal Amount
                                        $fv = 0; //Expected Balance at the end
                                        $payment = round(PMT($rate, $nper, -$pv, $fv), 2);//EMI
                                        for ($i = 0; $i < $defaultDuration; $i++) {
                                            if ($i == 0) {
                                                $interestValue = ($pv * $rate);
                                                $totalInterst += $interestValue;
                                                $principal = $payment - $interestValue;
                                            } else {
                                                //Get the New Principal
                                                $pv = $pv - $principal;
                                                $interestValue = ($pv * $rate);
                                                $totalInterst += $interestValue;
                                                $principal = $payment - $interestValue;
                                            }
                                        }
                                        $interestValue = $totalInterst;
                                    }
                                    else {
                                        $interestValue = $requiredPrincipalAmount * ($defaultInterestRate / 100);
                                    }
                                    $otherFees = ($requiredPrincipalAmount * ($feesTotal / 100)) + $totalFixed;

                                    $insuranceAmount = round(($requiredPrincipalAmount + $interestValue + $otherFees) * $insuranceFee / 100, 2);
                                    $totalLoanAmount = $requiredPrincipalAmount + $interestValue + $otherFees + $insuranceAmount;
                                    $amountToPay = round($totalLoanAmount / $defaultDuration, 2);

                                    $amountToPayPrincipal = round($requiredPrincipalAmount / $defaultDuration, 2);
                                    $principal_due = round($requiredPrincipalAmount / $defaultDuration, 2);
                                    //Get New Values After Calculations, Possibility of Decimal Places
                                    $totalDuePrincipal = $principal_due * $defaultDuration;

                                    //Get the Differences
                                    $totalDuePrincipalDiff = $principalAmount - $totalDuePrincipal;
                                    $dueTotal = $amountToPay * $defaultDuration;
                                    $balance = 0;

                                    if ($principalAmount > $maxLoanAllowed) {

                                        $principalAmount = $maxLoanAllowed;
                                        $requiredPrincipalAmount = $loan;
                                        if ($interestMethod === "COMPOUND_INTEREST") {
                                            $loanAmount = $loan;
                                            $monthlyRate = $defaultInterestRate / 100;
                                            $months = $defaultDuration;
                                            $interestValue = calculateInterest($loanAmount, $monthlyRate, $months);
                                        } else if ($interestMethod === "REDUCING_RATE_EQUAL_INSTALLMENTS") {
                                            $totalInterst = 0;
                                            function PMT($rate = 0, $nper = 0, $pv = 0, $fv = 0, $type = 0)
                                            {
                                                if ($rate > 0) {
                                                    return (-$fv - $pv * pow(1 + $rate, $nper)) / (1 + $rate * $type) / ((pow(1 + $rate, $nper) - 1) / $rate);
                                                } else {
                                                    return (-$pv - $fv) / $nper;
                                                }
                                            }

                                            $rate = $defaultInterestRate / 100; // rate = 10%
                                            $nper = $defaultDuration; // months
                                            $pv = $requiredPrincipalAmount; //Principal Amount
                                            $fv = 0; //Expected Balance at the end
                                            $payment = round(PMT($rate, $nper, -$pv, $fv), 2);//EMI
                                            for ($i = 0; $i < $defaultDuration; $i++) {
                                                if ($i == 0) {
                                                    $interestValue = ($pv * $rate);
                                                    $totalInterst += $interestValue;
                                                    $principal = $payment - $interestValue;
                                                } else {
                                                    //Get the New Principal
                                                    $pv = $pv - $principal;
                                                    $interestValue = ($pv * $rate);
                                                    $totalInterst += $interestValue;
                                                    $principal = $payment - $interestValue;
                                                }
                                            }
                                            $interestValue = $totalInterst;
                                        } else {
                                            $interestValue = $requiredPrincipalAmount * ($defaultInterestRate / 100);
                                        }

                                        $otherFees = ($requiredPrincipalAmount * ($feesTotal / 100)) + $totalFixed;;
                                        $insuranceAmount = round(($requiredPrincipalAmount + $interestValue + $otherFees) * $insuranceFee / 100, 2);
                                        if(isset($_GET['loanId'])) {
                                            $totalLoanAmount = $loan;
                                        }else{
                                            $totalLoanAmount = $requiredPrincipalAmount + $interestValue + $otherFees + $insuranceAmount;
                                        }
                                        $amountToPay = round($totalLoanAmount / $defaultDuration, 2);

                                    }

                                    function roundToPartial($value, $roundTo)
                                    {
                                        return round($value / $roundTo) * $roundTo;
                                    }

                                    // (function defined above — also declared at top of file for early use)
                                    ?>

                                    <div class="panel panel-default">
                                        <div class="panel-body bg-gray-light text-bold"><i class="fa fa-paypal"></i>
                                            Loan Offer
                                            Details
                                            (required fields): <a href="#" class="show_hide_advance_settings">Hide</a>
                                        </div>
                                    </div>

                                    <div class="slidingDivAdvanceSettings" style="display: block;">
                                        <h5 class="text-red text-bold">Principal:</h5>
                                        <div class="col-lg-12">
                                            <div class="form-group">
                                                <input type="text" class="js-range-slider" name="my_range" id="myRange"
                                                       value="<?php echo number_format($requiredPrincipalAmount, 2, ".", ","); ?>"/>


                                                <div class="col-sm-6">
                                                    <div class="slidecontainer">
                                                        <h4><i class="fa fa-info-circle"></i> New Loan Amount: <b><span
                                                                        id="newPrincipal"></span></b></h4>
                                                        <hr>
                                                    </div>
                                                </div>
                                                <div class="col-sm-6">
                                                    <div class="slidecontainer">

                                                        <h4 align="right"><i class="fa fa-info-circle"></i> Maximum
                                                            Affordability:
                                                            <b><?php if (!isset($_GET['loanId'])) { ?><?php echo number_format($principalAmountRecommended, 2, ".", ","); ?><?php } else {
                                                                    echo "N/A";
                                                                } ?></b>
                                                        </h4>

                                                        <hr>
                                                    </div>
                                                </div>
                                                <!--jQuery-->
                                                <script src="https://cdnjs.cloudflare.com/ajax/libs/jquery/3.4.1/jquery.min.js"></script>
                                                <!--Plugin JavaScript file-->
                                                <script src="https://cdnjs.cloudflare.com/ajax/libs/ion-rangeslider/2.3.1/js/ion.rangeSlider.min.js"></script>
                                                <?php if ($principalAmountRecommended >= $loan || isset($_GET['loanId'])) {
                                                    if (isset($_GET['loanId'])) {
                                                        $principalAmountRecommended = $maxLoanAllowed;
                                                    }


                                                    ?>
                                                    <script>
                                                        $(".js-range-slider").ionRangeSlider({
                                                            //Double controls with Max Fixed...
                                                            type: "double",
                                                            min: <?php echo $minLoanAllowed; ?>,
                                                            max: <?php echo $maxLoanAllowed; ?>,
                                                            from: <?php echo $fromLoan; ?>,
                                                            to: <?php echo $maxLoanAllowed; ?>,
                                                            grid: true,
                                                            from_shadow: true,   // highlight restriction for FROM handle
                                                            skin: "round",
                                                            step: 10,
                                                            grid_num: 10,        // default 4 (set number of grid cells)
                                                            grid_snap: false,
                                                            to_fixed: true

                                                        });
                                                    </script>

                                                <?php }else{ ?>
                                                    <script>
                                                        $(".js-range-slider").ionRangeSlider({

                                                            type: "double",
                                                            min: <?php echo $minLoanAllowed; ?>,
                                                            max: <?php echo $maxLoanAllowed; ?>,
                                                            //from: <?php //echo $principalAmount; ?>,
                                                            grid: true,
                                                            from: <?php echo $minLoanAllowed; ?>,      // set min position for FROM handle (replace FROM to TO to change handle)
                                                            to: <?php echo $principalAmount; ?>,      // set max position for FROM handle
                                                            to_fixed: true,
                                                            step: 10,
                                                            skin: "round",
                                                            from_shadow: true   // highlight restriction for FROM handle
                                                        });
                                                    </script>
                                                <?php } ?>
                                                <!-- End Range Slider -->
                                            </div>
                                        </div>
                                        <div class="col-lg-6">
                                            <div class="form-group">

                                                <label for="inputLoanPrincipalAmount" class="col-sm-3 control-label">Principal
                                                    Amount</label>
                                                <div class="col-sm-6">
                                                    <script>
                                                        $(".readonly").keyup(function (e) {
                                                            e.preventDefault();
                                                        });
                                                    </script>
                                                    <input type="number" min="<?php echo $minLoanAllowed; ?>"
                                                           max="<?php echo $principalAmount; ?>" name="principalAmount"
                                                           class="form-control decimal-2-places"
                                                           oninput="setNumofRep()"
                                                           value="<?php echo roundToPartial($requiredPrincipalAmount, 10); ?>"
                                                           id="principalAmount" placeholder="Principal Amount" readonly
                                                           required>

                                                </div>
                                            </div>

                                            <!--   Loan system charge    -->
                                            <?php
                                            include_once "systemFee.php";
                                            $systemLoanfee = loanCharge($minLoanAllowed, 2.8, $loan);
											$loanProcessingFees  = loanProcessingFees(roundToPartial($requiredPrincipalAmount, 10));
											$_chargableIntrest = $_POST['basicInfo']['ChargableIntrest'] ?? 0;
													$loanIntrestPayable  = loanIntrestPayable(roundToPartial($requiredPrincipalAmount, 10), $_chargableIntrest);
											//$loanIntrestPayablePercentage  = loanIntrestPayablePercentage(roundToPartial($requiredPrincipalAmount, 10));
											$loanIntrestPayablePercentage  = $_chargableIntrest;
											$totalLoanAmountToIssue = $requiredPrincipalAmount - $loanIntrestPayable;
                                            ?>

											
                                            <div class="form-group">
                                                <label for="" class="col-sm-3 control-label"> Upfront Loan Intrest Payable <?php echo '( '.$loanIntrestPayablePercentage.' %)';?></label>
                                                <div class="col-sm-6">
                                                    <input type="hidden" name="loanFeesGL[]" value="12001">
                                                    <input type="hidden" name="amount_intrestatuodeducted" value="<?php echo $loanIntrestPayable; ?>">
                                                    <input type="hidden" name="amount_todisburse" value="<?php echo $totalLoanAmountToIssue; ?>">
                                                    <input type="hidden" name="Lnprocfees" value="<?php echo $loanProcessingFees; ?>">
                                                    <input type="number"
                                                           name="loanFees[System Charge on loan]"
                                                           class="form-control decimal-2-places"
                                                           value="<?php echo $loanIntrestPayable; ?>"
                                                           id="loanCharge"
                                                           step="0.01"
                                                           readonly required>
                                                </div>
                                            </div>
											
                                            <div class="form-group">
                                                <div class="col-sm-3">&nbsp;</div>
                                                <div class="col-sm-6" style="  border-radius: 20px;
																			   background: #ba2d44;
																			   color:#fff;
																			   font-size:27px;
																			   padding: 10px; 
																			   width:  340px;
																			   height: 80px; ">
																		<u>  <small> Amount to Disburse: </small></u><br/><strong><?php echo $totalLoanAmountToIssue;?></strong> 
                                                </div>
                                            </div>
                                        <!--
                                            <div class="form-group">

                                                <label for="" class="col-sm-3 control-label">Interest:
                                                    (<?php echo $defaultInterestRate . "%"; ?>)
                                                    <span style="color: red" id="newInterestRate"></span></label>
                                                <div class="col-sm-6">
                                                    <input type="hidden" name="interestRate" id="interestRate"
                                                           value="<?php echo $defaultInterestRate; ?>">
                                                    <input type="hidden" name="loanFeesGL[Interest]" id="interestGlCode"
                                                           value="<?php echo $defaultInterestGL; ?>">
                                                    <input type="number"
                                                           name="loanFees[Interest]"
                                                           step="0.01"
                                                           value="<?php echo round($interestValue, 2); ?>"
                                                           class="form-control"
                                                           id="interestValue"
                                                           readonly>
                                                    Dynamically Create ID's based on saved data... Then Call them here
                                                </div>
                                            </div>
                                            Check if Insurance is calculated the if yes, ignore this part -->
                                            <?php if ($isInsurance == 0) { ?>
                                                <input type="hidden" name="InsuranceRate" id="InsuranceRate" value="0">
                                                <?php
                                            }
                                            $count = 1;
                                            $fixedFees = 0;
                                            $percentageFees = 0;
                                            foreach ($productConfig['fixedFees'] as $key => $value) {

                                                $minLoan = $value['minLoan'];
                                                $maxLoan = $value['maxLoan'];
                                                $gl_code = $value['glCode'];
                                                if ($requiredPrincipalAmount >= $minLoan && $requiredPrincipalAmount <= $maxLoan) {


                                                    if ($value['chargeTerm'] === "FREQUENCY") {
                                                        $fixedFee += $value['feeAmount'];
                                                        $fixedFees = $fixedFee * $defaultDuration;
                                                    } else {
                                                        $fixedFees += $value['feeAmount'];
                                                    }


                                                    ?><!--
                                                    <div class="form-group">

                                                        <label for=""
                                                               class="col-sm-3 control-label"><?php echo $value['feeName']; ?></label>
                                                        <div class="col-sm-6">
                                                            <input type="hidden"
                                                                   name="<?php str_replace(" ", "_", $value['feeName']); ?>Rate"
                                                                   id="<?php echo str_replace(" ", "_", $value['feeName']); ?>Rate"
                                                                   value="<?php echo $fixedFees; ?>">
                                                            <input type="hidden"
                                                                   name="loanFeesGL[<?php echo $value['feeDescription']; ?>]"
                                                                   value="<?php echo $gl_code; ?>">
                                                            <input type="number"
                                                                   name="loanFees[<?php echo $value['feeDescription']; ?>]"
                                                                   step="0.01"
                                                                   value="<?php echo $fixedFees; ?>"
                                                                   class="form-control"
                                                                   id="<?php echo str_replace(" ", "_", $value['feeDescription']); ?>Fee"
                                                                   readonly>
                                                        </div>
                                                    </div>
													-->
                                                <?php }
                                            } ?>
                                           <?php 
                                            //$totalLoanAmountToIssue = $requiredPrincipalAmount + $interestValue + $fixedFees + $allOtherFees + $systemLoanfee;
                                            //echo "$requiredPrincipalAmount + $interestValue + $fixedFees + $allOtherFees";
											$startingBalance =  $requiredPrincipalAmount;
                                            $amountToPay = round($startingBalance / $defaultDuration, 2);
                                            ?>
                                        </div>


                                        <input class="form-control" name="loanStatus" type="hidden" value="Pending"
                                               id="inputStatusId">
                                        <!-- Get the Insurance Fee if Available -->
                                        <div class="col-lg-6">

                                            <div class="form-group">
                                                <label for="" class="col-sm-3 control-label">Starting Balance</label>
                                                <div class="col-sm-6">
                                                    <input name="currentBalance" type="number" class="form-control"
                                                           id="currentBalance"
                                                           step="0.01"
                                                           value="<?php echo round($startingBalance, 2); ?>"
                                                           readonly>
                                                </div>
                                            </div>

                                            <div class="form-group">
                                                <label for="" class="col-sm-3 control-label">Instalments </label>
                                                <div class="col-sm-6">
                                                    <input name="amount_topay" id="initialAmount" type="number"
                                                           step="0.01" readonly
                                                           class="form-control"
                                                           placeholder="Amount to Pay"
                                                           value="<?php echo $amountToPay; ?>">
                                                </div>
                                            </div>
                                            <div class="form-group">
                                                <label for="inputLoanReleasedDate" class="col-sm-3 control-label">Release
                                                    Date
                                                    *</label>
                                                <div class="col-sm-6">
                                                    <input type="date" name="loan_released_date" id="releaseDate"
                                                           onchange="updateLoan()"
                                                           min="<?php if (!isset($_GET['loanId'])) {
                                                               echo date('Y-m-d');
                                                           } else {
                                                               echo $getLoan['date_release'];
                                                           }; ?>"
                                                           value="<?php $thisDay = mysqli_fetch_assoc(mysqli_query($link, 'select curdate() as TODAY'));
                                                           if (!isset($_GET['loanId'])) {
                                                               echo $thisDay['TODAY'];
                                                           } else {
                                                               echo $getLoan['date_release'];
                                                           } ?>"class="form-control date_select"
                                                           placeholder="dd/mm/yyyy" required>
                                                </div>
                                            </div>
                                            <div class="form-group">
                                                <label for="" class="col-sm-3 control-label">Initial Payment Date
                                                    *</label>
                                                <!--Auto Get the initial Dat -->
                                                <div class="col-sm-6">
                                                    <input name="pay_date"
                                                           type="date"
                                                           id="repaymentDate"
                                                           min="<?php if (!isset($_GET['loanId'])) {
                                                               echo date('Y-m-d');
                                                           } else {
                                                               echo $getLoan['pay_date'];
                                                           }; ?>"
                                                           value="<?php
                                                           $today = date("Y-m-d");
                                                           $date = strtotime("$today");

                                                           if ($productConfig['loanDurationPeriod'] == "03") {
                                                               $newDay = mysqli_fetch_assoc(mysqli_query($link, 'select DATE_ADD(curdate(), INTERVAL 1 MONTH) as NEWDAY'));
                                                               $firstDate = $newDay['NEWDAY'];
                                                           } else if ($productConfig['loanDurationPeriod'] == "01") {
                                                               $newDay = mysqli_fetch_assoc(mysqli_query($link, 'select DATE_ADD(curdate(), INTERVAL 1 WEEK) as NEWDAY'));
                                                               $firstDate = $newDay['NEWDAY'];
                                                           } else if ($productConfig['loanDurationPeriod'] == "02") {
                                                               $newDay = mysqli_fetch_assoc(mysqli_query($link, 'select DATE_ADD(curdate(), INTERVAL 2 WEEKS as NEWDAY'));
                                                               $firstDate = $newDay['NEWDAY'];
                                                           }
                                                           if (!isset($_GET['loanId'])) {
                                                               echo $firstDate;
                                                           } else {
                                                               echo $getLoan['pay_date'];
                                                           };
                                                           ?>"
                                                           class="form-control">
                                                </div>
                                            </div>
                                        </div>
                                    </div>
                                </div>

                                <div class="box-body">
                                    <div class="panel panel-default">
                                        <div class="panel-body bg-gray-light text-bold"><i class="fa fa-money"></i>
                                            Payment Information:
                                            <a href="#" class="show_hide_extended_loan">Hide</a></div>
                                    </div>

                                    <div class="slidingDivExtendedLoan" style="display: block;">
                                        <div id="div_banking_details"></div>
                                        <div class="form-group">
										<input type="" name="loan_disbursed_by_id" value="SasaPay EWallet">
                                            <label for="loan_repayment_method" class="col-sm-3 control-label">Repayment
                                                Method
                                                *</label>
                                            <div class="col-sm-6">
                                                <select class="form-control" name="loan_repayment_method"
                                                        id="loan_repayment_method"
                                                        required>
                                                    <option value="00"> SasaPay EWallet </option>
                                                </select>
                                            </div>
                                        </div>
                                        <div class="form-group">
                                            <label for="" class="col-sm-3 control-label"> Loan Officer </label>
                                            <div class="col-sm-6">
                                                <?php
                                                $tid = $_SESSION['tid'];
                                                $sele = mysqli_query($link, "SELECT * from user WHERE id = '$tid'") or die (mysqli_error($link));
                                                while ($row = mysqli_fetch_array($sele)) {
                                                    ?>
                                                    <input name="teller" type="text" class="form-control"
                                                           value="<?php echo $row['name']; ?>" readonly>
                                                <?php } ?>
                                            </div>
                                        </div>


                                        <div class="form-group">
                                            <label for="" class="col-sm-3 control-label">Remarks</label>
                                            <div class="col-sm-6">
                                    <textarea name="repayment_remark" class="form-control" rows="2"
                                              cols="80"></textarea>
                                            </div>
                                        </div>
                                    </div>

                                    <div class="panel panel-default">
                                        <div class="panel-body bg-gray-light text-bold"><i class="fa fa-user"></i>
                                            Guarantor Information:
                                            <a href="#" class="show_hide_automated_payments">Hide</a></div>
                                    </div>
									<div class="col-sm-6">
									<fieldset><legend><strong>1<sup>st</sup> Guarantor</strong></legend>

											<div class="slidingDivAutomatedPayments" style="display: block;">
											<!--
												<div class="form-group">
													<label for="" class="col-sm-3 control-label">Gurantor's
														Passport / ID</label>
													<div class="col-sm-6">
														<input type='file' name="image" class="btn btn-info"
															   onChange="readURL(this);">
													</div>
												</div>
												-->
												<?php
												$loanId = $_GET['loanId'];
												$getGuarantor = mysqli_fetch_assoc(mysqli_query($link, "select * from loan_guarantors where loan_id='$loanId'"));

												?>

												<div class="form-group">
													<label for="" class="col-sm-3 control-label">Guarantor's Name</label>
													<div class="col-sm-9">
														<input name="g_name" value="<?php if (isset($getGuarantor['name'])) {
															echo $getGuarantor['name'];
														} ?>" type="text" class="form-control"
															   placeholder="Guarantor's Name">
													</div>
												</div>
												
												<div class="form-group">
													<label for=""
														   class="col-sm-3 control-label">Relationship <?php echo $getGuarantor['name']; ?></label>
													<div class="col-sm-9">
														<input name="grela" type="text" class="form-control"
															   value="<?php if (isset($getGuarantor['relationship'])) {
																   echo $getGuarantor['relationship'];
															   } ?>"placeholder="Relationship"
														>
													</div>
												</div> 

												<div class="form-group">
													<label for="" class="col-sm-3 control-label">Guarantor's Phone
														Number</label>
													<div class="col-sm-9">
														<input name="g_phone" type="number" class="form-control" maxlength="12"
															   oninput="maxLengthCheck(this)"
															   value="<?php if (isset($getGuarantor['phone'])) {
																   echo $getGuarantor['phone'];
															   } ?>"
															   placeholder="Guarantor's Phone Number">
													</div>
												</div>
												<script>
													// This is an old version, for a more recent version look at
													// https://jsfiddle.net/DRSDavidSoft/zb4ft1qq/2/
													function maxLengthCheck(object) {
														if (object.value.length > object.maxLength)
															object.value = object.value.slice(0, object.maxLength)
													}
												</script>

												<div class="form-group">
													<label for="" class="col-sm-3 control-label">Guarantor's
														Address</label>
													<div class="col-sm-9">
														<textarea name="gaddress" class="form-control" rows="2"
																  cols="80"> <?php if (isset($getGuarantor['address'])) {
																echo $getGuarantor['address'];
															} ?></textarea>
													</div>
												</div>

											</div>
									</fieldset>
									</div>
									<div class="col-sm-6">
									<fieldset><legend><strong>2<sup>nd</sup> Guarantor</strong></legend>

											<div class="slidingDivAutomatedPayments" style="display: block;">
											<!--
												<div class="form-group">
													<label for="" class="col-sm-3 control-label">Gurantor's
														Passport / ID</label>
													<div class="col-sm-6">
														<input type='file' name="image" class="btn btn-info"
															   onChange="readURL(this);">
													</div>
												</div>
												-->
												<?php
												$loanId = $_GET['loanId'];
												$getGuarantor = mysqli_fetch_assoc(mysqli_query($link, "select * from loan_guarantors where loan_id='$loanId'"));

												?>

												<div class="form-group">
													<label for="" class="col-sm-3 control-label">Guarantor's Name</label>
													<div class="col-sm-9">
														<input name="g_name1" value="<?php if (isset($getGuarantor['name'])) {echo $getGuarantor['name'];} ?>" type="text" class="form-control"
														placeholder="Guarantor's Name">
													</div>
												</div>
												
												<div class="form-group">
													<label for=""
														   class="col-sm-3 control-label">Relationship <?php echo $getGuarantor['name']; ?></label>
													<div class="col-sm-9">
														<input name="grela1" type="text" class="form-control"
															   value="<?php if (isset($getGuarantor['relationship'])) {echo $getGuarantor['relationship']; } ?>"
															   placeholder="Relationship">
													</div>
												</div>

												<div class="form-group">
													<label for="" class="col-sm-3 control-label">Guarantor's Phone
														Number</label>
													<div class="col-sm-9">
														<input name="g_phone1" type="number" class="form-control" maxlength="12"
															   oninput="maxLengthCheck(this)"
															   placeholder="Guarantor's Phone Number" 
															   value="<?php if (isset($getGuarantor['phone'])) { echo $getGuarantor['phone'];} ?>">
													</div>
												</div>
												<script>
													// This is an old version, for a more recent version look at
													// https://jsfiddle.net/DRSDavidSoft/zb4ft1qq/2/
													function maxLengthCheck(object) {
														if (object.value.length > object.maxLength)
															object.value = object.value.slice(0, object.maxLength)
													}
												</script>

												<div class="form-group">
													<label for="" class="col-sm-3 control-label">Guarantor's
														Address</label>
													<div class="col-sm-9">
														<textarea name="gaddress1" class="form-control" rows="2"
																  cols="80"> <?php if (isset($getGuarantor['address'])) {
																echo $getGuarantor['address'];
															} ?></textarea>
													</div>
												</div>

											</div>
									</fieldset>
									</div>

                                </div>
                                <div align="center">
                                    <div class="box-footer">
                                        <button type="reset" class="btn btn-primary btn-flat"><i class="fa fa-times">&nbsp;Reset</i>
                                        </button>
                                        <button name="save_loan" type="submit" class="btn btn-success btn-flat"><i
                                                    class="fa fa-save">&nbsp;Save</i></button>

                                    </div>
                                </div>
                            </form>
                        </div>
                        <!-- /.tab-pane -->
                    </div>

                    <!-- /.tab-pane -->
                </div>
            </div>

            <script src="https://code.jquery.com/jquery-1.9.1.js"
                    integrity="sha256-e9gNBsAcA0DBuRWbm0oZfbiCyhjLrI6bmqAl5o+ZjUA="
                    crossorigin="anonymous"></script>
            <script>
                var loanProductByloanReason = {
                    T: ["Study Loan: Loan to fund formal studies at a recognised institution"],
                    H: ["Home Loans: New property acquisition or upgrades to existing property"],
                    P: ["Crisis Loan: Death / Funeral", "Crisis Loan: Income Loss", "Crisis Loan: Theft or Fire", "Crisis Loan: Medical", "Crisis Loan: Other Emergency", "Financing of fixed or moveable asset other than property", "Consolidation Loan: A loan resulting from the Debt Consolidation", "Small Business: A loan to a sole proprietor", "Other: A loan other than the ones stipulated above"],
                    M: ["Crisis Loan: Death / Funeral", "Crisis Loan: Income Loss", "Crisis Loan: Theft or Fire", "Crisis Loan: Medical", "Crisis Loan: Other Emergency", "Financing of fixed or moveable asset other than property", "Consolidation Loan: A loan resulting from the Debt Consolidation", "Small Business: A loan to a sole proprietor", "Other: A loan other than the ones stipulated above"]
                }

                function changeProduct(value) {
                    if (value.length == 0) document.getElementById("loanReason").innerHTML = "<option></option>";

                    else {
                        var catOptions = "";
                        for (loanReasonId in loanProductByloanReason[value]) {
                            catOptions += "<option>" + loanProductByloanReason[value][loanReasonId] + "</option>";
                        }
                        document.getElementById("loanReason").innerHTML = catOptions;
                    }
                }

                var branchNamesByBank = {
                    Standard_Lesotho_Bank: ["BUTHA_BUTHE", 'CATHEDRAL', 'CITY', 'INDUSTRIAL', 'LERIBE', 'LESOTHO_OPC', 'MAFETENG', 'MAPUTSOE_SLB', 'MASERU_MALL', 'MOHALES_HOEK', 'MOKHOTLONG', 'PIONEER', 'QACHA', 'QUTHING', 'TEYATEYANG', 'THABA_TSEKA', 'TOWER'],
                    FNB_Lesotho: ["FNB_UNIVERSAL"],
                    Nedbank_Lesotho: ["BUTHA_BUTHA_NEDBANK", "HLOTSE", "MAPUTSOE", "MASERU_KINGSWAY", "MASERU_MALL_NEDBANK", "MOHALES_HOEK", "NEDBANK_BEREA", "NEDBANK_MAFETENG", "PIONEER_MALL", "ROMA"],
                    Lesotho_Postbank: ["POSTBANK_UNIVERSAL"],
                    ABSA: ["ABSA_UNIVERSAL"],
                    Bank_Of_Athens: ["BANKOFATHENS_UNIVERSAL"],
                    Bidvest_Bank: ["BIDVEST_UNIVERSAL"],
                    Capitec_Bank: ["CAPITEC_UNIVERSAL"],
                    FNB_South_Africa: ["FNB_SOUTH_AFRICA_UNIVERSAL"],
                    Investec_Private_Bank: ["INVESTEC_UNIVERSAL"],
                    Nedbank_South_Africa: ["NEDBANK_SA_UNIVERSAL"],
                    SA_Postbank: ["SA_POSTBANK_UNIVERSAL"],
                    Standard_Bank_South_Africa: ["STANDARD_BANK_SA_UNIVERSAL"],
                }

                function changeBank(value) {
                    if (value.length == 0) document.getElementById("branchName").innerHTML = "<option></option>";

                    else {
                        var catOptions = "<option value='' disabled selected>Select</option>";
                        for (branchNameId in branchNamesByBank[value]) {
                            catOptions += "<option>" + branchNamesByBank[value][branchNameId] + "</option>";
                        }
                        document.getElementById("branchName").innerHTML = catOptions;
                    }
                }

                var codeByBranch = {
                    BUTHA_BUTHE: ["061167"],
                    CATHEDRAL: ["063067"],
                    CITY: ["060667"],
                    INDUSTRIAL: ["062367"],
                    FNB_UNIVERSAL: ["280061"],
                    LERIBE: ["060867"],
                    LESOTHO_OPC: ["062867"],
                    MAFETENG: ["060967"],
                    MAPUTSOE_SLB: ["061067"],
                    MASERU_MALL: ["063167"],
                    MOHALES_HOEK: ["060767"],
                    MOKHOTLONG: ["062567"],
                    PIONEER: ["062967"],
                    QACHA: ["062667"],
                    QUTHING: ["062467"],
                    TEYATEYANG: ["062167"],
                    THABA_TSEKA: ["062767"],
                    TOWER: ["062067"],
                    BUTHA_BUTHA_NEDBANK: ["390561"],
                    HLOTSE: ["390761"],
                    MAPUTSOE: ["390261"],
                    MASERU_KINGSWAY: ["390161"],
                    MASERU_MALL_NEDBANK: ["390961"],
                    MOHALES_HOEK_NEDBANK: ["390361"],
                    NEDBANK_BEREA: ["390061"],
                    NEDBANK_MAFETENG: ["390461"],
                    PIONEER_MALL: ["390861"],
                    ROMA: ["390661"],
                    POSTBANK_UNIVERSAL: ["500100"],
                    ABSA_UNIVERSAL: ["632005"],
                    BANKOFATHENS_UNIVERSAL: ["410506"],
                    BIDVEST_UNIVERSAL: ["462005"],
                    CAPITEC_UNIVERSAL: ["470010"],
                    FNB_SOUTH_AFRICA_UNIVERSAL: ["254005"],
                    INVESTEC_UNIVERSAL: ["580105"],
                    NEDBANK_SA_UNIVERSAL: ["198765"],
                    SA_POSTBANK_UNIVERSAL: ["460005"],
                    STANDARD_BANK_SA_UNIVERSAL: ["051001"],
                }

                function changeBranch(value) {
                    if (value.length == 0) document.getElementById("branchCode").innerHTML = "<option></option>";

                    else {
                        var catOptions = "1";
                        for (branchCodeId in codeByBranch[value]) {
                            catOptions += "<option>" + codeByBranch[value][branchCodeId] + "</option>";
                        }
                        document.getElementById("branchCode").innerHTML = catOptions;
                    }
                }
            </script>

            <script type="text/javascript">
                function loanCharge(min, charge, loan) {
                    let lowerBound = min;
                    let backetRange = 1;
                    var upperBound = 0;

                    while (loan > upperBound) {
                        lowerBound = min * Math.pow(2, (backetRange - 1));
                        backetRange += 1;
                        upperBound = min * Math.pow(2, (backetRange - 1));
                    }

                    return lowerBound * (charge / 100);
                }


                var slider = document.getElementById("myRange");
                var output = document.getElementById("newPrincipal");

                // Guard: these elements only exist when tab_2 is rendered
                if (slider && output) {

                output.innerHTML = slider.value.split(";")[0];

                var interestRate = document.getElementById("interestRate");
                var loanDuration = document.getElementById("inputLoanDuration");
                //var loanDuration = document.getElementById('loan');
                var fee = document.getElementById('loanCharge');

                slider.oninput = function () {
        output.innerHTML = this.value.split(";")[0];
        $("#principalAmount").val(this.value.split(";")[0]);

        var principalAmount = parseInt(document.getElementById("principalAmount").value.split(";")[0]);
        var inputLoanInterestMethod = document.getElementById("inputLoanInterestMethod").value;
        var inputLoanDuration = document.getElementById("inputLoanDuration").value;
        var interestValue = document.getElementById("interestRate").value / 100;
        var interest = 0;
        //console.log(principalAmount + " : " + interestValue + " : " + inputLoanDuration + " : " + inputLoanInterestMethod);
        if (inputLoanInterestMethod === "COMPOUND_INTEREST") {
            function calculateInterest(principalAmount, interestValue, inputLoanDuration) {
                var calInterest = interestValue * principalAmount;
                if (inputLoanDuration > 0) {
                    principalAmount = (calInterest + principalAmount) * (1 - (1 / inputLoanDuration));
                    inputLoanDuration = inputLoanDuration - 1;
                    calInterest = calInterest + calculateInterest(principalAmount, interestValue, inputLoanDuration);
                }
                return calInterest;
            }
			
            interest = calculateInterest(principalAmount, interestValue, inputLoanDuration);
        }
		
        else if(inputLoanInterestMethod === "REDUCING_RATE_EQUAL_INSTALLMENTS"){
            var type = 0;
            var totalInterst =0;
            var principal = 0;

            var rate = interestValue; // rate = 10%
            var nper = inputLoanDuration; // months
            var pv = principalAmount; //Principal Amount
            var fv = 0; //Expected Balance at the end
            var payment = parseFloat((-fv - pv * Math.pow(1 + rate, nper)) / (1 + rate * type) / ((Math.pow(1 + rate, nper) - 1) / rate));//EMI

            for (var i = 0; i < inputLoanDuration; i++) {
                if(i==0) {
                    interest = (pv * rate);
                    totalInterst+=interest;
                    principal = (payment*-1) - interest;
                }else{
                    //Get the New Principal
                    pv = pv-principal;
                    interest = (pv*rate);
                    totalInterst+=interest;
                    principal = (payment*-1) - interest;
                }
            }
            interest=totalInterst;
            console.log(principalAmount);
        }
        else {
            interest = parseFloat(principalAmount * ((document.getElementById("interestRate").value) / 100));
        }

        var otherFees = 0;
        var feesTotal = 0;
        var fixedAmount = 0;
        <?php

        $feesTotal = 0;
        foreach(($productConfig['productPercentageFees'] ?? []) as $key => $value) {
       
        if($value['chargeTerm'] !== "PRINCIPAL_DUE_INTEREST_DUE_FEES_DUE"){
        ?>


        var chargeTerm = "<?php echo $value['chargeTerm']; ?>";
        var percentage = "<?php echo $value['percentage']; ?>";
        console.log(chargeTerm);
        if(chargeTerm=="PRINCIPAL") {
            var <?php echo str_replace(" ", "_", $value['feeDescription']); ?>Rate = parseFloat((principalAmount)
                * ((document.getElementById("<?php echo str_replace(" ", "_", $value['feeDescription']);?>Rate").value) / 100));
        }
        else if(chargeTerm=="FREQUENCY") {
            var <?php echo str_replace(" ", "_", $value['feeDescription']); ?>Rate = parseFloat((principalAmount)
                * (percentage / 100) * inputLoanDuration);
        }
        else{
            var <?php echo str_replace(" ", "_", $value['feeDescription']); ?>Rate = parseFloat((principalAmount)
                * ((document.getElementById("<?php echo str_replace(" ", "_", $value['feeDescription']);?>Rate").value) / 100));
        }

        var rounded<?php echo str_replace(" ", "_", $value['feeDescription']); ?> = (<?php echo str_replace(" ", "_", $value['feeDescription']); ?>Rate).toFixed(2);

        var minFixedAmount = parseInt("<?php echo $value['minFixedAmount']; ?>");
        var maxFixedAmount = parseInt("<?php echo $value['maxFixedAmount']; ?>");
        var minLoanAllowed = parseInt("<?php echo $minLoanAllowed; ?>")
        var controlledCharge = <?php echo str_replace(" ", "_", $value['feeDescription']); ?>Rate;

        var loanChargeFee = loanCharge(minLoanAllowed, 2.8, principalAmount)
        feesTotal += parseFloat(<?php echo str_replace(" ", "_", $value['feeDescription']); ?>Rate);
        $('#loanCharge').prop('readonly',false);
        $('#loanCharge').val(loanChargeFee.toFixed(2));
        $('#loanCharge').prop('readonly',true);

        if (minFixedAmount !== "" && maxFixedAmount !== "") {
            if (controlledCharge < minFixedAmount) {
                $("#<?php echo str_replace(" ", "_", $value['feeDescription']); ?>Fee").val(minFixedAmount);
                controlledCharge = minFixedAmount;
            } else if (controlledCharge > maxFixedAmount) {
                $("#<?php echo str_replace(" ", "_", $value['feeDescription']); ?>Fee").val(maxFixedAmount);
                controlledCharge = maxFixedAmount;
            } else {
                $("#<?php echo str_replace(" ", "_", $value['feeDescription']); ?>Fee").val(rounded<?php echo str_replace(" ", "_", $value['feeDescription']); ?>);
            }
            otherFees += controlledCharge;
        } else {
            $("#<?php echo str_replace(" ", "_", $value['feeDescription']); ?>Fee").val(rounded<?php echo str_replace(" ", "_", $value['feeDescription']); ?>);
            otherFees += controlledCharge;
        }
        <?php }
        }?>
        //For the Charge that PRINCIPAL_DUE_INTEREST_DUE_FEES_DUE
        feesTotal=feesTotal+loanChargeFee+interest;
        console.log(feesTotal);
        <?php 
        foreach(($productConfig['productPercentageFees'] ?? []) as $key => $value) {
            $feesTotal += $value['percentage'];
            if($value['chargeTerm'] == "PRINCIPAL_DUE_INTEREST_DUE_FEES_DUE"){
            ?>
    
    
            var chargeTerm = "<?php echo $value['chargeTerm']; ?>";
            var percentage = "<?php echo $value['percentage']; ?>";
            console.log(chargeTerm);
            if(chargeTerm=="PRINCIPAL") {
                var <?php echo str_replace(" ", "_", $value['feeDescription']); ?>Rate = parseFloat((principalAmount)
                    * ((document.getElementById("<?php echo str_replace(" ", "_", $value['feeDescription']);?>Rate").value) / 100));
            }
        
                var <?php echo str_replace(" ", "_", $value['feeDescription']); ?>Rate = parseFloat((principalAmount+feesTotal)
                    * ((document.getElementById("<?php echo str_replace(" ", "_", $value['feeDescription']);?>Rate").value) / 100));
        
    
            var rounded<?php echo str_replace(" ", "_", $value['feeDescription']); ?> = (<?php echo str_replace(" ", "_", $value['feeDescription']); ?>Rate).toFixed(2);
    
            var minFixedAmount = parseInt("<?php echo $value['minFixedAmount']; ?>");
            var maxFixedAmount = parseInt("<?php echo $value['maxFixedAmount']; ?>");
            var minLoanAllowed = parseInt("<?php echo $minLoanAllowed; ?>")
            var controlledCharge = <?php echo str_replace(" ", "_", $value['feeDescription']); ?>Rate;
    
            var loanChargeFee = loanCharge(minLoanAllowed, 2.8, principalAmount)
            $('#loanCharge').prop('readonly',false);
            $('#loanCharge').val(loanChargeFee.toFixed(2));
            $('#loanCharge').prop('readonly',true);
    
            if (minFixedAmount !== "" && maxFixedAmount !== "") {
                if (controlledCharge < minFixedAmount) {
                    $("#<?php echo str_replace(" ", "_", $value['feeDescription']); ?>Fee").val(minFixedAmount);
                    controlledCharge = minFixedAmount;
                } else if (controlledCharge > maxFixedAmount) {
                    $("#<?php echo str_replace(" ", "_", $value['feeDescription']); ?>Fee").val(maxFixedAmount);
                    controlledCharge = maxFixedAmount;
                } else {
                    $("#<?php echo str_replace(" ", "_", $value['feeDescription']); ?>Fee").val(rounded<?php echo str_replace(" ", "_", $value['feeDescription']); ?>);
                }
                otherFees += controlledCharge;
            } else {
                $("#<?php echo str_replace(" ", "_", $value['feeDescription']); ?>Fee").val(rounded<?php echo str_replace(" ", "_", $value['feeDescription']); ?>);
                otherFees += controlledCharge;
            }
            <?php }
            }

        foreach(($productConfig['fixedFees'] ?? []) as $key => $value) {
        $fixedFee=0;
        if ($value['chargeTerm'] === "FREQUENCY") {
            $fixedFee += $value['feeAmount'];
            $fixedFees = $fixedFee * $defaultDuration;
        }else{
            $fixedFees = $value['feeAmount'];
        }
        ?>
        var minLoan = parseInt("<?php echo $value['minLoan']; ?>");
        var maxLoan = parseInt("<?php echo $value['maxLoan']; ?>");
        var fixedCharge = 0;



        if (principalAmount >= minLoan && principalAmount <= maxLoan) {
            $("#<?php echo str_replace(" ", "_", $value['feeDescription']); ?>Fee").val(<?php echo $fixedFees; ?>);
            otherFees +=<?php echo $fixedFees; ?>;
        }
        <?php } ?>

        var insuranceRate = parseFloat((principalAmount + interest + otherFees) * ((document.getElementById("InsuranceRate").value) / 100));
        //log("Principal: " + principalAmount + " Interest: " + interest + " Other Fees: " + otherFees)
        //futureValue = investment * (Math.pow(1 + monthlyRate, months) - 1) / monthlyRate;
        var currentBalance = (principalAmount + interest + otherFees).toFixed(2);// + insuranceAmount;

        var interestAmount = currentBalance / $("#inputLoanNumOfRepayments").val();
        var initialAmount = interestAmount.toFixed(2);
        var roundedInsurance = insuranceRate.toFixed(2);
        var interestFinalAmount = interest.toFixed(2);

        $("#currentBalance").val(currentBalance);
        $("#initialAmount").val(initialAmount);
        $("#insuranceFee").val(roundedInsurance);
        $("#interestValue").val(interestFinalAmount);
    }

    loanDuration.oninput = function() {
        //output.innerHTML = this.value.split(";")[0];
        $("#inputLoanDuration").val(this.value);
        $("#inputLoanNumOfRepayments").val(this.value);

        var principalAmount = parseInt(document.getElementById("principalAmount").value.split(";")[0]);
        var inputLoanInterestMethod = document.getElementById("inputLoanInterestMethod").value;
        var inputLoanDuration = document.getElementById("inputLoanDuration").value;
        var interestValue = document.getElementById("interestRate").value / 100;
        var interest = 0;
        var feesTotal = 0;

        console.log(inputLoanInterestMethod);
        //console.log(principalAmount + " : " + interestValue + " : " + inputLoanDuration + " : " + inputLoanInterestMethod);
        if (inputLoanInterestMethod === "COMPOUND_INTEREST") {
            function calculateInterest(principalAmount, interestValue, inputLoanDuration) {
                var calInterest = interestValue * principalAmount;
                if (inputLoanDuration > 0) {
                    principalAmount = (calInterest + principalAmount) * (1 - (1 / inputLoanDuration));
                    inputLoanDuration = inputLoanDuration - 1;
                    calInterest = calInterest + calculateInterest(principalAmount, interestValue, inputLoanDuration);
                }
                return calInterest;
            }

            interest = calculateInterest(principalAmount, interestValue, inputLoanDuration);

        }
        else if(inputLoanInterestMethod === "REDUCING_RATE_EQUAL_INSTALLMENTS"){
            var type = 0;
            var totalInterst =0;
            var principal = 0;

            var rate = interestValue; // rate = 10%
            var nper = inputLoanDuration; // months
            var pv = principalAmount; //Principal Amount
            var fv = 0; //Expected Balance at the end
            var payment = parseFloat((-fv - pv * Math.pow(1 + rate, nper)) / (1 + rate * type) / ((Math.pow(1 + rate, nper) - 1) / rate));//EMI

            for (var i = 0; i < inputLoanDuration; i++) {
                if(i==0) {
                    interest = (pv * rate);
                    totalInterst+=interest;
                    principal = (payment*-1) - interest;

                }else{
                    //Get the New Principal
                    pv = pv-principal;
                    interest = (pv*rate);
                    totalInterst+=interest;
                    principal = (payment*-1) - interest;
                }
            }
            interest=totalInterst;
        }
        else {
            interest = parseFloat(principalAmount * ((document.getElementById("interestRate").value) / 100));
        }

        var otherFees = 0;
        var fixedAmount = 0;
        <?php

        $feesTotal = 0;
        foreach(($productConfig['productPercentageFees'] ?? []) as $key => $value) {
        $feesTotal += $value['percentage'];
        if($value['chargeTerm'] !== "PRINCIPAL_DUE_INTEREST_DUE_FEES_DUE"){
        ?>
        var chargeTerm = "<?php echo $value['chargeTerm']; ?>";
        var percentage = "<?php echo $value['percentage']; ?>";
        console.log(chargeTerm);
        if(chargeTerm=="PRINCIPAL") {
            var <?php echo str_replace(" ", "_", $value['feeDescription']); ?>Rate = parseFloat((principalAmount)
                * ((document.getElementById("<?php echo str_replace(" ", "_", $value['feeDescription']);?>Rate").value) / 100));
        }
        else if(chargeTerm=="FREQUENCY") {
            var <?php echo str_replace(" ", "_", $value['feeDescription']); ?>Rate = parseFloat((principalAmount)
                * (percentage / 100) * inputLoanDuration);
        }
        else{
            var <?php echo str_replace(" ", "_", $value['feeDescription']); ?>Rate = parseFloat((principalAmount)
                * ((document.getElementById("<?php echo str_replace(" ", "_", $value['feeDescription']);?>Rate").value) / 100));

        }

        var rounded<?php echo str_replace(" ", "_", $value['feeDescription']); ?> = (<?php echo str_replace(" ", "_", $value['feeDescription']); ?>Rate).toFixed(2);

        console.log(rounded<?php echo str_replace(" ", "_", $value['feeDescription']); ?>);

        var minFixedAmount = parseInt("<?php echo $value['minFixedAmount']; ?>");
        var maxFixedAmount = parseInt("<?php echo $value['maxFixedAmount']; ?>");
        var minLoanAllowed = parseInt("<?php echo $minLoanAllowed; ?>")
        var controlledCharge = <?php echo str_replace(" ", "_", $value['feeDescription']); ?>Rate;

        var loanChargeFee = loanCharge(minLoanAllowed, 2.8, principalAmount)
        $('#loanCharge').val(loanChargeFee.toFixed(2));


        if (minFixedAmount !== "" && maxFixedAmount !== "") {
            if (controlledCharge < minFixedAmount) {
                $("#<?php echo str_replace(" ", "_", $value['feeDescription']); ?>Fee").val(minFixedAmount);
                controlledCharge = minFixedAmount;
            } else if (controlledCharge > maxFixedAmount) {
                $("#<?php echo str_replace(" ", "_", $value['feeDescription']); ?>Fee").val(maxFixedAmount);
                controlledCharge = maxFixedAmount;
            } else {
                $("#<?php echo str_replace(" ", "_", $value['feeDescription']); ?>Fee").val(rounded<?php echo str_replace(" ", "_", $value['feeDescription']); ?>);
            }
            otherFees += controlledCharge;
        } else {
            $("#<?php echo str_replace(" ", "_", $value['feeDescription']); ?>Fee").val(rounded<?php echo str_replace(" ", "_", $value['feeDescription']); ?>);
            otherFees += controlledCharge;
        }
        <?php }
        
        }?> 
        //For the Charge that PRINCIPAL_DUE_INTEREST_DUE_FEES_DUE
        feesTotal=feesTotal+loanChargeFee+interest;
        console.log(feesTotal);
        <?php 
        foreach(($productConfig['productPercentageFees'] ?? []) as $key => $value) {
            $feesTotal += $value['percentage'];
            if($value['chargeTerm'] == "PRINCIPAL_DUE_INTEREST_DUE_FEES_DUE"){
            ?>
    
    
            var chargeTerm = "<?php echo $value['chargeTerm']; ?>";
            var percentage = "<?php echo $value['percentage']; ?>";
            console.log(chargeTerm);
            if(chargeTerm=="PRINCIPAL") {
                var <?php echo str_replace(" ", "_", $value['feeDescription']); ?>Rate = parseFloat((principalAmount)
                    * ((document.getElementById("<?php echo str_replace(" ", "_", $value['feeDescription']);?>Rate").value) / 100));
            }
        
                var <?php echo str_replace(" ", "_", $value['feeDescription']); ?>Rate = parseFloat((principalAmount+feesTotal)
                    * ((document.getElementById("<?php echo str_replace(" ", "_", $value['feeDescription']);?>Rate").value) / 100));
        
    
            var rounded<?php echo str_replace(" ", "_", $value['feeDescription']); ?> = (<?php echo str_replace(" ", "_", $value['feeDescription']); ?>Rate).toFixed(2);
    
            var minFixedAmount = parseInt("<?php echo $value['minFixedAmount']; ?>");
            var maxFixedAmount = parseInt("<?php echo $value['maxFixedAmount']; ?>");
            var minLoanAllowed = parseInt("<?php echo $minLoanAllowed; ?>")
            var controlledCharge = <?php echo str_replace(" ", "_", $value['feeDescription']); ?>Rate;
    
            var loanChargeFee = loanCharge(minLoanAllowed, 2.8, principalAmount)
            $('#loanCharge').prop('readonly',false);
            $('#loanCharge').val(loanChargeFee.toFixed(2));
            $('#loanCharge').prop('readonly',true);
    
            if (minFixedAmount !== "" && maxFixedAmount !== "") {
                if (controlledCharge < minFixedAmount) {
                    $("#<?php echo str_replace(" ", "_", $value['feeDescription']); ?>Fee").val(minFixedAmount);
                    controlledCharge = minFixedAmount;
                } else if (controlledCharge > maxFixedAmount) {
                    $("#<?php echo str_replace(" ", "_", $value['feeDescription']); ?>Fee").val(maxFixedAmount);
                    controlledCharge = maxFixedAmount;
                } else {
                    $("#<?php echo str_replace(" ", "_", $value['feeDescription']); ?>Fee").val(rounded<?php echo str_replace(" ", "_", $value['feeDescription']); ?>);
                }
                otherFees += controlledCharge;
            } else {
                $("#<?php echo str_replace(" ", "_", $value['feeDescription']); ?>Fee").val(rounded<?php echo str_replace(" ", "_", $value['feeDescription']); ?>);
                otherFees += controlledCharge;
            }
            <?php }
            }

        foreach(($productConfig['fixedFees'] ?? []) as $key => $value) {
        $fixedFee=0;
        if ($value['chargeTerm'] === "FREQUENCY") {
            $fixedFee += $value['feeAmount'];
            $fixedFees = $fixedFee * $defaultDuration;
        }else{
            $fixedFees = $value['feeAmount'];
        }
        ?>
        var minLoan = parseInt("<?php echo $value['minLoan']; ?>");
        var maxLoan = parseInt("<?php echo $value['maxLoan']; ?>");
        var fixedCharge = 0;



        if (principalAmount >= minLoan && principalAmount <= maxLoan) {
            $("#<?php echo str_replace(" ", "_", $value['feeDescription']); ?>Fee").val(<?php echo $fixedFees; ?>);
            otherFees +=<?php echo $fixedFees; ?>;
        }
        <?php } ?>

        var insuranceRate = parseFloat((principalAmount + interest + otherFees) * ((document.getElementById("InsuranceRate").value) / 100));
        //log("Principal: " + principalAmount + " Interest: " + interest + " Other Fees: " + otherFees)
        //futureValue = investment * (Math.pow(1 + monthlyRate, months) - 1) / monthlyRate;
        var currentBalance = (principalAmount + loanChargeFee + interest + otherFees).toFixed(2);// + insuranceAmount;

        var interestAmount = currentBalance / $("#inputLoanNumOfRepayments").val();
        var initialAmount = interestAmount.toFixed(2);
        var roundedInsurance = insuranceRate.toFixed(2);
        var interestFinalAmount = interest.toFixed(2);

        console.log(chargeTerm);

        $("#currentBalance").val(currentBalance);
        $("#initialAmount").val(initialAmount);
        $("#insuranceFee").val(roundedInsurance);
        $("#interestValue").val(interestFinalAmount);
    }
            } // end if (slider && output)
            </script>


            <!--Principal and balance -->
            <script>
                $(document).ready(function () {
                    function updateLoan() {

                        var maximumLoan = parseFloat("<?php echo $maxLoanAllowed; ?>");
                        if ($("#requiredLoan").val() >= maximumLoan) {
                            $("#requiredLoan").val(maximumLoan);
                        }

                        //var loan = parseFloat($("#requiredLoan").val();
                        var interestRate = parseFloat("<?php echo $defaultInterestRate; ?>");
                        var insuranceFee = parseFloat("<?php echo $insuranceFee; ?>");
                        var feesTotal = parseFloat("<?php echo $feesTotal; ?>");
                        var totalFixed = parseFloat("<?php echo $totalFixed; ?>");
                        var totalLoan = parseFloat($("#requiredLoan").val()) + parseFloat($("#requiredLoan").val() * interestRate / 100) + parseFloat($("#requiredLoan").val() * feesTotal / 100) + parseFloat(totalFixed);
                        var insuranceAmount = parseFloat(totalLoan * insuranceFee / 100);
                        var totalLoanAmount = parseFloat(totalLoan + insuranceAmount);
                        var disposableIncome = totalLoanAmount /<?php echo $defaultDuration; ?>;
                        var disposableIncomeValue = disposableIncome.toFixed(2);
                        if ($("#disposableIncome").val() < disposableIncome) {
                            $("#disposableIncome").val(disposableIncomeValue);
                        } else {

                        }
                        //console.log("Loan: " + $("#requiredLoan").val() + "\ninterest: " + parseFloat($("#requiredLoan").val() * interestRate / 100) + "\nFees: " + parseFloat($("#requiredLoan").val() * feesTotal / 100) + "\ntotalFixed: " + totalFixed + "\ntotalLoan: " + totalLoan + "\ninsuranceAmount: " + insuranceAmount + "\ntotalLoanAmount: " + totalLoanAmount);
                    }

                    $(document).on("change, keyup", "#requiredLoan", updateLoan);
                });
            </script>


            <script>
                $(document).ready(function () {
                    function getTerms() {

                        var account = document.getElementById(accountType).value;
                        <?php
                        $getConfig = mysqli_fetch_assoc(mysqli_query($link, "select * from products where accountType = '<script>document.writeln(account);</script>'"));
                        $productConfig = json_decode($row['product_configuration'], true);
                        ?>
                        var response = "<?php echo $productConfig;?>";
                        $("#disposableIncome").val(disposableIncomeValue);

                        //console.log("Loan: " + $("#requiredLoan").val() + "\ninterest: " + parseFloat($("#requiredLoan").val() * interestRate / 100) + "\nFees: " + parseFloat($("#requiredLoan").val() * feesTotal / 100) + "\ntotalFixed: " + totalFixed + "\ntotalLoan: " + totalLoan + "\ninsuranceAmount: " + insuranceAmount + "\ntotalLoanAmount: " + totalLoanAmount);
                    }

                    $(document).on("change, keyup", "#accountType", getTerms);
                });
            </script>

            <!--get Loan Maturity Date-->

            <!-- REQUIRED JS SCRIPTS -->
            <script type="text/javascript">
                // jquery.numeric plugin not available — enforce numeric input via HTML5 + keydown
                $(document).ready(function () {
                    // Allow only numbers (and decimal point) on .numeric fields
                    function enforceNumeric(e, allowDecimal, allowNegative) {
                        var key = e.which || e.keyCode;
                        // Allow: backspace, delete, tab, escape, enter, arrows, home, end
                        if ([8,9,13,27,46,37,38,39,40,35,36].indexOf(key) !== -1) return;
                        // Allow Ctrl+A/C/V/X
                        if ((e.ctrlKey || e.metaKey) && [65,67,86,88].indexOf(key) !== -1) return;
                        // Allow decimal point if permitted
                        if (allowDecimal && key === 190 && $(e.target).val().indexOf('.') === -1) return;
                        // Allow minus if permitted and at start
                        if (allowNegative && key === 189 && $(e.target).val().length === 0) return;
                        // Block anything that isn't a digit
                        if (key < 48 || key > 57) e.preventDefault();
                    }
                    $(".numeric, .decimal-2-places, .decimal-4-places").on('keydown', function(e) { enforceNumeric(e, true, false); });
                    $(".positive").on('keydown', function(e) { enforceNumeric(e, true, false); });
                    $(".positive-integer").on('keydown', function(e) { enforceNumeric(e, false, false); });
                    $(".negative-integer").on('keydown', function(e) { enforceNumeric(e, false, true); });
                    // No removeNumeric needed — just remove the keydown handler
                    $("#remove").click(function(e) {
                        e.preventDefault();
                        $(".numeric,.positive,.positive-integer,.decimal-2-places,.decimal-4-places").off('keydown');
                    });
                });
            </script>
            <script>
                $(function () {
                    //Initialize Select2 Elements
                    $(".select2").select2({
                        placeholder: "Choose Borrower or Search by Name"


                    });
                });
            </script>
            <script>
                $(document).ready(function () {
                    $(".slidingDivAdvanceSettings").show();
                    $('.show_hide_advance_settings').click(function (e) {
                        $(".slidingDivAdvanceSettings").slideToggle("fast");
                        var val = $(this).text() == "Hide" ? "Show" : "Hide";
                        $(this).hide().text(val).fadeIn("fast");
                        e.preventDefault();
                    });
                });
            </script>
            <script>
                $(document).ready(function () {
                    $(".slidingDivAutomatedPayments").show();
                    $('.show_hide_automated_payments').click(function (e) {
                        $(".slidingDivAutomatedPayments").slideToggle("fast");
                        var val = $(this).text() == "Hide" ? "Show" : "Hide";
                        $(this).hide().text(val).fadeIn("fast");
                        e.preventDefault();
                    });
                });
            </script>
            <script>
                function enableDisablePostingPeriod() {
                    var inputPaymentPostingPeriod = document.getElementById("inputPaymentPostingPeriod");
                    if (document.getElementById("inputAutomaticPaymentsYes").checked) {
                        inputPaymentPostingPeriod.disabled = false;
                    } else if (document.getElementById("inputAutomaticPaymentsNo").checked) {
                        inputPaymentPostingPeriod.disabled = true;
                        document.getElementById("inputPaymentPostingPeriod").selectedIndex = 0;
                    }
                }
            </script>
            <script>
                $(document).ready(function () {
                    $(".slidingDivExtendedLoan").show();
                    $('.show_hide_extended_loan').click(function (e) {
                        $(".slidingDivExtendedLoan").slideToggle("fast");
                        var val = $(this).text() == "Hide" ? "Show" : "Hide";
                        $(this).hide().text(val).fadeIn("fast");
                        e.preventDefault();
                    });
                });
            </script>

            <script>
                $(document).ready(function () {
                    $(".slidingDivLoanTerms").hide();
                    $('.show_hide_loan_terms').click(function (e) {
                        $(".slidingDivLoanTerms").slideToggle("fast");
                        var val = $(this).text() == "Hide" ? "Show" : "Hide";
                        $(this).hide().text(val).fadeIn("fast");
                        e.preventDefault();
                    });
                });
            </script>

            <script>
                $(function () {
                    //Initialize Select2 Elements
                    $(".guarantor_select").select2({
                        placeholder: "Choose Borrower or Guarantor or Search by Name"

                        , allowClear: true
                    });
                });
            </script>

            <script>
                // TouchSpin not available — enforce min/max via HTML5 attributes (already set on inputs)
                // Add simple +/- keyboard support as fallback
                $(document).ready(function () {
                    $('#inputLoanDuration').attr('min', 1).attr('max', 730).attr('type', 'number');
                    $('#inputLoanNumOfRepayments, #inputAmRecurringPeriod').attr('min', 1).attr('max', 2000).attr('type', 'number');
                });
            </script>

            <script type="text/javascript">
                $('#form').on('submit', function (e) {

                    $('.submit-button').prop('disabled', true);
                    $('.submit-button').html('<i class="fa fa-spinner fa-spin"></i> Please wait..');
                    return true;
                });
            </script>
            <script>
                $(function () {
                    // datepick not available — use bootstrap-datepicker instead
                    $('.date_select').datepicker({
                        format: 'dd/mm/yyyy',
                        startDate: '01/01/1980',
                        autoclose: true,
                        todayHighlight: true
                    });
                });
            </script>
            <script>
                $(function () {
                    $("#inputBorrowerId").change(function () {
                        var id = $(this).val();
                        $.get("generate_loan_unique_number.php", {"bid": id}, function (data) {
                            data = JSON.parse(data);
                            if (data !== null) {
                                $("#inputLoanApplicationId").val(data.loan_number);
                            } else {
                            }
                        });
                    });
                });
            </script>

            <script>

                function check() {
                    var inputLoanDurationPeriod = document.getElementById("inputLoanDurationPeriod");
                    var loan_interest_period_value = document.getElementById("inputInterestPeriod").value;
                    var loan_duration_period_value = "";

                    if (loan_interest_period_value == "Day")
                        loan_duration_period_value = "Days";

                    else if (loan_interest_period_value == "Week")
                        loan_duration_period_value = "Weeks";

                    else if (loan_interest_period_value == "Month")
                        loan_duration_period_value = "Months";

                    else if (loan_interest_period_value == "Year")
                        loan_duration_period_value = "Years";

                    selectItemByValue(inputLoanDurationPeriod, loan_duration_period_value);
                }


                function selectItemByValue(elmnt, value) {
                    for (var i = 0; i < elmnt.options.length; i++) {
                        if (elmnt.options[i].value == value)
                            elmnt.selectedIndex = i;
                    }
                }

                function setNumofRep() {
                    var inputLoanDuration = document.getElementById("inputLoanDuration").value;
                    var inputLoanDurationPeriod = document.getElementById("inputLoanDurationPeriod").value;
                    var inputLoanPaymentSchemeId = document.getElementById("inputLoanPaymentSchemeId");
                    var inputLoanPaymentSchemeIdText = inputLoanPaymentSchemeId.options[inputLoanPaymentSchemeId.selectedIndex].text;
                    var inputLoanNumOfRepayments = document.getElementById("inputLoanNumOfRepayments");

                    var inputLoanInterest = document.getElementById("inputLoanInterest").value;

                    var currentBalance = parseFloat(document.getElementById("currentBalance").value);
                    var initialAmount = parseFloat(currentBalance / inputLoanDuration).toFixed(2);
                    var principalAmount = parseFloat(document.getElementById("principalAmount").value);

                    var newInterest = parseFloat(principalAmount * inputLoanInterest / 100);


                    var otherFees = 0;
                    var fixedAmount = 0;
                    <?php

                    $feesTotal = 0;
                    foreach($fees['loanCharges'] as $key => $value) {
                    if ($value['isInsurance'] == "1") {
                    //Work Out on where there is no Insurance Fee
                }
                    else{ if ($value['isPenalty'] == "0") {
                    $feesTotal += $value['percentage'];
                    ?>
                    var <?php echo str_replace(" ", "_", $value['description']); ?>Rate = parseFloat((principalAmount) * ((document.getElementById("<?php echo str_replace(" ", "_", $value['description']);?>Rate").value) / 100));
                    fixedAmount = parseFloat(<?php echo $value['fixedAmount']; ?>);
                    var rounded<?php echo str_replace(" ", "_", $value['description']); ?> = (<?php echo str_replace(" ", "_", $value['description']); ?>Rate + fixedAmount).toFixed(2);
                    otherFees += <?php echo str_replace(" ", "_", $value['description']); ?>Rate + fixedAmount;
                    $("#<?php echo str_replace(" ", "_", $value['description']); ?>Fee").val(rounded<?php echo str_replace(" ", "_", $value['description']); ?>);
                    <?php
                    }
                    }
                    }
                    ?>
                    var insuranceRate = parseFloat((principalAmount + newInterest + otherFees) * (parseFloat(document.getElementById("InsuranceRate").value) / 100));

                    var currentBalance = (principalAmount + newInterest + otherFees + fixedAmount).toFixed(2);// + insuranceAmount;

                    //log("Principal: " + principalAmount + "newInterest: " + newInterest + "other Fees: " + otherFees + "Insurance Rate: " + insuranceRate);
                    newInterest = newInterest.toFixed(2);
                    insuranceRate = insuranceRate.toFixed(2);
                    //console.log(inputLoanInterest);

                    if (!isNaN(initialAmount))
                        $("#initialAmount").val(initialAmount);
                    $("#interestValue").val(newInterest);
                    $("#insuranceFee").val(insuranceRate);
                    $("#currentBalance").val(currentBalance);

                    document.getElementById("newInterestRate").innerHTML = " - New Rate: " + inputLoanInterest;

                    if (inputLoanDurationPeriod != "") {
                        var totalRepayments = 0;
                        var yearly = 0;
                        var monthly = 0;
                        var weekly = 0;
                        var daily = 0;

                        if (inputLoanPaymentSchemeIdText == "Daily") {
                            yearly = 360;
                            monthly = 30;
                            biweekly = 14;
                            weekly = 7;
                            daily = 1;
                            <?php
                            //Calculate Maturity Date Add Days
                            ?>
                        } else if (inputLoanPaymentSchemeIdText == "Weekly") {
                            yearly = 52;
                            monthly = 4;
                            biweekly = 2;
                            weekly = 1;
                            daily = 1 / 7;
                            <?php
                            //Calculate Maturity Date, Add Weeks
                            ?>
                        } else if (inputLoanPaymentSchemeIdText == "Biweekly") {
                            yearly = 26;
                            monthly = 2;
                            biweekly = 1;
                            weekly = 1 / 2;
                            daily = 1 / 14;
                        } else if (inputLoanPaymentSchemeIdText == "Monthly") {
                            yearly = 12;
                            monthly = 1;
                            biweekly = 1 / 2;
                            weekly = 1 / 4;
                            daily = 1 / 30;
                            <?php
                            //Calculate Maturity Date Add Months

                            ?>
                        } else if (inputLoanPaymentSchemeIdText == "Bimonthly") {
                            yearly = 6;
                            monthly = 1 / 2;
                            biweekly = 1 / 4;
                            weekly = 1 / 8;
                            daily = 1 / 60;
                        } else if (inputLoanPaymentSchemeIdText == "Quarterly") {
                            yearly = 4;
                            monthly = 1 / 3;
                            biweekly = 1 / 6;
                            weekly = 1 / 12;
                            daily = 1 / 90;
                        } else if (inputLoanPaymentSchemeIdText == "Every 4 Months") {
                            yearly = 3;
                            monthly = 1 / 4;
                            biweekly = 1 / 8;
                            weekly = 1 / 16;
                            daily = 1 / 120;
                        } else if (inputLoanPaymentSchemeIdText == "Semi-Annual") {
                            yearly = 2;
                            monthly = 1 / 6;
                            biweekly = 1 / 12;
                            weekly = 1 / 24;
                            daily = 1 / 180;
                        } else if (inputLoanPaymentSchemeIdText == "Yearly") {
                            yearly = 1;
                            monthly = 1 / 12;
                            biweekly = 1 / 24;
                            weekly = 1 / 38;
                            daily = 1 / 360;
                        } else {
                            if (inputLoanPaymentSchemeIdText != '') {
                                var res = inputLoanPaymentSchemeIdText.split("-");
                                if (res[1] == 'days') {
                                    yearly = 360 / res[0];
                                    monthly = 30 / res[0];
                                    biweekly = 14 / res[0];
                                    weekly = 7 / res[0];
                                    daily = 1 / res[0];
                                } else if (res[1] != '') {
                                    var res_count = res.length;

                                    yearly = 12 * res_count;
                                    monthly = res_count;
                                    biweekly = 8 / res[0];
                                    weekly = 4 / res[0];
                                    daily = 1 / res[0];
                                }
                            } else {
                                yearly = 1;
                                monthly = 1;
                                weekly = 1;
                                daily = 1;
                            }
                        }

                        if (inputLoanDurationPeriod == "Days") {
                            totalRepayments = inputLoanDuration * daily;
                        }
                        if (inputLoanDurationPeriod == "Weeks") {
                            totalRepayments = inputLoanDuration * weekly;
                        }
                        if (inputLoanDurationPeriod == "Months") {
                            totalRepayments = inputLoanDuration * monthly;
                        }
                        if (inputLoanDurationPeriod == "Years") {
                            totalRepayments = inputLoanDuration * yearly;
                        }
                        totalRepayments = Math.floor(totalRepayments);

                        if (inputLoanPaymentSchemeIdText == "Lump-Sum")
                            totalRepayments = 1;

                        if (totalRepayments > 0)
                            inputLoanNumOfRepayments.value = totalRepayments;

                        if (inputLoanPaymentSchemeIdText != "")
                            $("#inputLoanNumOfRepaymentsChanged").html("<span class=\"label label-danger\">&larr; Number of Repayments Updated!</span>");
                    }
                }

                function removeNumRepaymentsMessage() {
                    $("#inputLoanNumOfRepaymentsChanged").html("");
                }

                function disableNumRepayments() {
                    var inputLoanNumOfRepayments = document.getElementById("inputLoanNumOfRepayments");
                    var inputLoanPaymentSchemeId = document.getElementById("inputLoanPaymentSchemeId");
                    var inputLoanPaymentSchemeIdText = inputLoanPaymentSchemeId.options[inputLoanPaymentSchemeId.selectedIndex].text;
                    if (inputLoanPaymentSchemeIdText == "Lump-Sum") {
                        inputLoanNumOfRepayments.value = 1;
                    }
                }

                function first_repayment_pro_rata_click() {
                    var LoanFirstRepaymentAmountProRata = document.getElementById("LoanFirstRepaymentAmountProRata");
                    var inputLoanDoNotAdjustRemainingProRata = document.getElementById("inputLoanDoNotAdjustRemainingProRata");
                    var inputLoanFeesProRata = document.getElementById("inputLoanFeesProRata");
                    var inputLoanInterestMethod = document.getElementById("inputLoanInterestMethod").value;
                    if (LoanFirstRepaymentAmountProRata.checked) {
                        $("#inputFirstRepaymentAmount").prop('disabled', true);
                        $("#inputFirstRepaymentAmount").val('');

                        $("#inputLoanFeesProRata").prop('disabled', false);

                        if ((inputLoanInterestMethod == "flat_rate") || (inputLoanInterestMethod == "interest_only")) {
                            $("#inputLoanDoNotAdjustRemainingProRata").prop('disabled', false);
                        }
                    } else {
                        $("#inputFirstRepaymentAmount").prop('disabled', false);

                        $("#inputLoanDoNotAdjustRemainingProRata").prop('checked', false);
                        $("#inputLoanDoNotAdjustRemainingProRata").prop('disabled', true);

                        $("#inputLoanFeesProRata").prop('checked', false);
                        $("#inputLoanFeesProRata").prop('disabled', true);
                    }
                }

                function enableNumRepayments() {
                    $("#inputLoanNumOfRepayments").removeAttr("disabled");
                }

                function enableDisableMethod() {
                    var inputLoanInterestMethod = document.getElementById("inputLoanInterestMethod").value;
                    var inputLoanPaymentSchemeId = document.getElementById("inputLoanPaymentSchemeId");

                    if (inputLoanInterestMethod == "flat_rate") {
                        $("#inputFirstRepaymentAmount").prop('disabled', false);
                        $("#inputLastRepaymentAmount").prop('disabled', false);

                        var LoanFirstRepaymentAmountProRata = document.getElementById("LoanFirstRepaymentAmountProRata");
                        if (LoanFirstRepaymentAmountProRata.checked) {
                            $("#inputLoanFeesProRata").prop('disabled', false);
                            $("#inputLoanDoNotAdjustRemainingProRata").prop('disabled', false);
                        }
                    } else {
                        $("#inputFirstRepaymentAmount").prop('disabled', true);
                        $("#inputLastRepaymentAmount").prop('disabled', true);
                        if (inputLoanInterestMethod == "interest_only") {
                            var LoanFirstRepaymentAmountProRata = document.getElementById("LoanFirstRepaymentAmountProRata");
                            if (LoanFirstRepaymentAmountProRata.checked) {
                                $("#inputLoanFeesProRata").prop('disabled', false);
                                $("#inputLoanDoNotAdjustRemainingProRata").prop('disabled', false);
                            }
                        } else {
                            $("#inputLoanDoNotAdjustRemainingProRata").prop('checked', false);
                            $("#inputLoanDoNotAdjustRemainingProRata").prop('disabled', true);
                        }
                    }

                    var inputLoanPaymentSchemeId = document.getElementById("inputLoanPaymentSchemeId");

                    for (i = 0; i < inputLoanPaymentSchemeId.length; i++) {
                        var repayment = inputLoanPaymentSchemeId.options[i].text;
                        if (((inputLoanInterestMethod != "flat_rate") && (inputLoanInterestMethod != "interest_only") && (inputLoanInterestMethod != "compound_interest")) && (repayment == "Lump-Sum")) {
                            inputLoanPaymentSchemeId.options[i].disabled = true;
                            inputLoanPaymentSchemeId.options[i].selected = false;
                        } else {
                            inputLoanPaymentSchemeId.options[i].disabled = false;
                        }
                    }
                    var inputLoanInterestMethod = document.getElementById("inputLoanInterestMethod").value;
                    if ((inputLoanInterestMethod == "flat_rate") || (inputLoanInterestMethod == "interest_only")) {
                        document.getElementById("inputInterestTypeFixed").disabled = false;
                    } else {
                        document.getElementById("inputInterestTypeFixed").disabled = true;
                        document.getElementById("inputInterestTypePercentage").checked = true;
                    }
                    checkITPRRadio();
                }

                function checkITPRRadio() {
                    var inputLoanInterestLabel = document.getElementById("inputLoanInterestLabel");
                    var inputLoanInterest = document.getElementById("inputLoanInterest");
                    if (document.getElementById("inputInterestTypePercentage").checked) {
                        inputLoanInterestLabel.innerHTML = "Loan Interest %";
                        inputLoanInterest.placeholder = "%";
                    } else if (document.getElementById("inputInterestTypeFixed").checked) {
                        inputLoanInterestLabel.innerHTML = "Loan Interest Amount";
                        inputLoanInterest.placeholder = "Amount";
                    }
                }

                $('input[type=radio][name=after_maturity_extend_loan]').on('change', function () {
                    enableDisableExtendLoan();
                    checkAMRadio();
                });

                function enableDisableExtendLoan() {
                    if ($("#inputExtendLoanYes").prop("checked")) {
                        $('input[name="after_maturity_percentage_or_fixed"]').prop('disabled', false);
                        $('#inputAmCalculateInterestOn').prop('disabled', false);
                        $('#inputAmInterest').prop('disabled', false);
                        $('#inputAmLoanPaymentSchemeId').prop('disabled', false);
                        $('#inputAmRecurringPeriod').prop('disabled', false);
                        $('input[name="after_maturity_include_fees"]').prop('disabled', false);
                    } else if ($("#inputExtendLoanNo").prop("checked")) {
                        $('input[name="after_maturity_percentage_or_fixed"]').prop('disabled', true);
                        $('#inputAmCalculateInterestOn').prop('disabled', true);
                        $('#inputAmInterest').prop('disabled', true);
                        $('#inputAmLoanPaymentSchemeId').prop('disabled', true);
                        $('#inputAmRecurringPeriod').prop('disabled', true);
                        $('input[name="after_maturity_include_fees"]').prop('disabled', true);
                    }
                }

                function checkAMRadio() {
                    var val = $("input[name=after_maturity_percentage_or_fixed]:checked").val();
                    if (val == "percentage") {
                        $("#inputAMCalculateInterestOnLabel").text("Calculate Interest on");
                        $("#inputAMInterestOrFixedLabel").text("Loan Interest Rate After Maturity %");
                        $("#inputAmInterest").removeClass('decimal-2-places');
                        $("#inputAmInterest").addClass('decimal-4-places');
                        // numeric plugin replaced — keydown enforced via class binding above
                    } else if (val == "fixed") {
                        $("#inputAMCalculateInterestOnLabel").text("Calculate Interest if there is");
                        $("#inputAMInterestOrFixedLabel").text("Loan Interest Amount After Maturity");
                        $("#inputAmInterest").removeClass('decimal-4-places');
                        $("#inputAmInterest").addClass('decimal-2-places');

                        // numeric plugin replaced — keydown enforced via class binding above
                    }
                }

                $('input[type=radio][name=after_maturity_percentage_or_fixed]').on('change', function () {
                    checkAMRadio();
                });
                enableDisableExtendLoan();
                checkAMRadio();
            </script>
            <div style="display:none">add_loan</div>

            <script>
                function bankingDetails(name) {
                    //FIXME, get All Lesotho Banks and their branches and branch Codes, table bank_branches(id, bank, branch, code) show branches when bank is selected, show display code when branch is selected
                    if (name == 'Online Transfer')
                        document.getElementById('div_banking_details').innerHTML = '<div class="col-sm-6"><div class="form-group">\n' +
                            '                            <label for="" class="col-sm-5 control-label">Account Holder</label>\n' +
                            '                            <div class="col-sm-7"><input type="text" placeholder="Account Holder" class="form-control" name="recipient[accountName]" id="accountName" required></div></div></div>' +
                            '                            <div class="col-sm-6"><div class="form-group"><label for="" class="col-sm-5 control-label">Account Type</label>\n' +
                            '                            <div class="col-sm-7"><select name="recipient[accountType]" class="form-control" id="accountType" required><option value="" disabled>Select</option><option>Savings</option><option>Current</option><option>Cheque</option></select></div></div></div>' +
                            '<div class="col-sm-6"><div class="form-group">\n' +
                            '                            <label for="" class="col-sm-5 control-label">Bank Name</label>\n' +
                            '                            <div class="col-sm-7"><select class="form-control" name="recipient[bankName]" onchange="changeBank(this.options[this.selectedIndex].value)" id="bankName" required><option>--Select--</option>' +
                            '<option value="FNB_Lesotho">First National Bank Lesotho</option>' +
                            '<option value="Nedbank_Lesotho">Nedbank Lesotho</option>' +
                            '<option value="Lesotho_Postbank">Lesotho Postbank</option>' +
                            '<option value="Standard_Lesotho_Bank">Standard Lesotho Bank</option>' +
                            '<option value="ABSA">ABSA Bank</option>' +
                            '<option value="Bank_Of_Athens">Bank of Athens</option>' +
                            '<option value="Bidvest_Bank">Bidvest Bank</option>' +
                            '<option value="Capitec_Bank">Capitec Bank</option>' +
                            '<option value="FNB_South_Africa">FNB South Africa</option>' +
                            '<option value="Investec_Private_Bank">Investec Private Bank</option>' +
                            '<option value="Nedbank_South_Africa">Nedbank South Africa</option>' +
                            '<option value="SA_Postbank">SA Postbank</option>' +
                            '<option value="Standard_Bank_South_Africa">Standard Bank South Africa</option>' +
                            '</select></div></div></div>' +
                            '                            <div class="col-sm-6"><div class="form-group"><label for="" class="col-sm-5 control-label">Branch Name</label>\n' +
                            '                            <div class="col-sm-7"><select class="form-control select2" name="recipient[branchName]" onchange="changeBranch(this.options[this.selectedIndex].value)"  id="branchName" required><option value="" disabled selected>select</option></select></div></div></div>' +
                            '<div class="col-sm-6"><div class="form-group">\n' +
                            '                            <label for="" class="col-sm-5 control-label">Account Number</label>\n' +
                            '                            <div class="col-sm-7"><input type="number" placeholder="Account No." min="0" class="form-control" name="recipient[accountNumber]" id="bankAccountNumber" required></div></div></div>' +
                            '                            <div class="col-sm-6"><div class="form-group"><label for="" class="col-sm-5 control-label">Branch Code</label>\n' +
                            '                            <div class="col-sm-7"><select class="form-control" name="recipient[branchCode]" id="branchCode" required><option>Select</option></select></div></div></div>';

                    else if (name == 'Mobile Money')
                        document.getElementById('div_banking_details').innerHTML = '<div class="form-group">\n' +
                            '                            <label for="" class="col-sm-3 control-label">Mobile Money Service</label>\n' +
                            '                            <div class="col-sm-6"><select name ="recipient[bankName]"  class="form-control"  required><option>--Select--</option><option>Ecocash</option><option>Smartel Money</option><option>Vodacom Mpesa</option></select></div></div>' +
                            '<div class="form-group">\n' +
                            '                            <label for="" class="col-sm-3 control-label">Mobile Money Number</label>\n' +
                            '                            <div class="col-sm-6"><input type="text" placeholder="Mobile Money Reference" class="form-control" name="recipient[accountNumber]" id="reference" required></div></div>\n';
                    else document.getElementById('div_banking_details').innerHTML = '';
                }
            </script>
