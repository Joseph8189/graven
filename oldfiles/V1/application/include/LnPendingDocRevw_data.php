<style>
    th {
        padding-top: 12px;
        padding-bottom: 12px;
        text-align: left;
        background-color: #D1F9FF;
    }

</style>
<head>

    <link rel="stylesheet" href="https://cdn.datatables.net/1.10.12/css/dataTables.bootstrap.min.css">
    <link rel="stylesheet" href="https://cdn.datatables.net/buttons/1.2.2/css/buttons.bootstrap.min.css">
</head>
<!-- Custom fonts for this template -->



<?php
if (isset($_POST['search'])) {
    $date1 = date("Y-m-d", strtotime(explode(" - ", $_POST['date'])[0]))." 00:00:00";
    $date2 = date("Y-m-d", strtotime(explode(" - ", $_POST['date'])[1]))." 23:59:59";
} else {
    $minDate=mysqli_fetch_assoc(mysqli_query($link,"select min(date_release) from loan_info"));
    $date1 = $minDate['min(date_release)']." 00:00:00";
    $date2 = date('Y-m-t')." 23:59:59";
}
?>
<div class="row">
    <section class="content">
        <div class="box box-success">
            <div class="box-body">

                <div class="row">
                    <div class="col-md-12">


                                    <div class="table-responsive">
                                        <div class="box-body">
                                            <div class="row">
                                                <div class="col-xs-9">
                                                </div>
                                                <label for="searchInput" class="col-xs-1 control-label">Search</label>
                                                <div class="col-xs-2">
                                                <input id="searchInput" class="form-control" type="text">
                                                </div>
                                            </div><br/>
                                            <table id="example" class="table table-striped table-bordered" cellspacing="0" width="100%">


                                                <thead>
                                                <?php
                                                if (isset($_POST['delete'])) {
                                                    $idm = $_GET['id'];
                                                    $id = $_POST['selector'];
                                                    $N = count($id);
                                                    if ($id == '') {
                                                        echo '<div class="alert alert-danger" >
                                                                     <a href = "#" class = "close" data-dismiss= "alert"> &times;</a>
                                                                       Please Select rows to Delete Employee!!!&nbsp; &nbsp;&nbsp;
                                                                       </div>';
                                                    } else {
                                                        for ($i = 0; $i < $N; $i++) {
                                                            $result = mysqli_query($link, "DELETE FROM loan_info WHERE id ='$id[$i]'");
                                                            echo '<div class="alert alert-success" >
                                                                           <a href = "#" class = "close" data-dismiss= "alert"> &times;</a>
                                                                           Load was Successfully Deleted!!!&nbsp; &nbsp;&nbsp;
                                                                           </div>';
                                                        }
                                                    }
                                                }
                                                ?>

                                                <tr>
                                                    <th> Loan <span>&#8470;</span> </th>
                                                    <th> Customer Account </th>
                                                    <th> Loan Type</th>
                                                    <th> Application Date</th>
                                                    <th> Principal</th>
                                                    <th> Amt To Disburse</th>
                                                    <th> Payable Instalments</th>
                                                    <th> Repayment Cycle</th>
                                                    <th> Loan Duration</th>
                                                    <th> Status </th>
                                                    <th> Actions </th>
                                                </tr>
                                                </thead>
                                                <tbody>
                                                <?php
                                                $select = mysqli_query($link, "SELECT * FROM loan_info where disbursement_status='PENDING_DOC_REVIEW'") or die (mysqli_error($link).' Code Line: 95');
                                               // $selectTotals = mysqli_query($link, "SELECT sum(amount) FROM loan_info where status not in ('Pending') and date_release between '$date1' and '$date2'") or die (mysqli_error($link));

                                                    $arrears=$totalPayments=$principal=$expected=$totalRemaining=$arrearsAmount=$count=$totalFees=$instalments=$totalInterest=$overdueDays=0;
                                                    $provider = mysqli_fetch_assoc(mysqli_query($link, "select * from systemset"));
                                                    $companyName=$provider['trading_name'];

                                                    while ($row = mysqli_fetch_array($select)) {
                                                        $id = $row['id'];
                                                        $borrower = $row['borrower'];

                                                        //Check if the current loan is overdue or missed payment
                                                        $selectOverDueLoans = mysqli_query($link, "select * from loan_info where id in (SELECT get_id FROM pay_schedule where schedule<'$today' and payment<>balance  and get_id='$id') and status=''") or die (mysqli_error($link));

                                                        $strJsonFileContents = file_get_contents('include/packages.json');
                                                        $arrayOfTypes = json_decode($strJsonFileContents, true);
                                                        $status = $row['status'];
                                                        foreach ($arrayOfTypes['accountStatusCodes'] as $key => $value) {
                                                            if ($status == $key) {
                                                                $status = $value;
                                                            }
                                                            else if($status=="" && mysqli_num_rows($selectOverDueLoans)>0){
                                                                $status = "Missed Payment";
                                                                //Get how many are overdue with
                                                                $numDays=mysqli_fetch_assoc(mysqli_query($link,"SELECT datediff(NOW(),schedule) FROM pay_schedule where schedule<'$today' and payment<>balance  and get_id='$id'"));
                                                                $overdueDays=$numDays['datediff(NOW(),schedule)'];
                                                                $arrears+=1;
                                                                $overdueAmount=mysqli_fetch_assoc(mysqli_query($link,"select sum(balance)-sum(payment) from pay_schedule where schedule<'$today' and get_id='$id'"));
                                                                $arrearsAmount=$overdueAmount['sum(balance)-sum(payment)'];
                                                                $totalArrears+=$arrearsAmount;

                                                                //Apply Penalty Based on Settings//


                                                            }
                                                            else if($status==""){
                                                                $status = "Open and Active";
                                                            }
                                                        }

                                                        $upstatus = $row['disbursement_status'];
                                                        $selectin = mysqli_query($link, "SELECT fname, lname, status, account FROM borrowers WHERE id = '$borrower'") or die (mysqli_error($link));
                                                        $geth = mysqli_fetch_array($selectin);
                                                        $name = $geth['fname'];
                                                        $lname = $geth['lname'];
                                                        $userStatus = $geth['status'];
                                                        $account = $geth['account'];

                                                        $collateral = mysqli_query($link, "SELECT * FROM collateral WHERE idm = '$borrower' and loan='$id'") or die (mysqli_error($link));
                                                        $getCollateral = mysqli_fetch_array($collateral);

                                                        $interest = mysqli_fetch_assoc(mysqli_query($link,"select sum(interest) from pay_schedule where get_id='$id'"));
                                                        $penalty = mysqli_fetch_assoc(mysqli_query($link,"select sum(penalty)-sum(penalty_payment) as penalty from pay_schedule where get_id='$id'"));
                                                        $allPenalty = mysqli_fetch_assoc(mysqli_query($link,"select sum(penalty)-sum(penalty_payment) as penalty from pay_schedule"));

                                                        ///Add More Checks to Verify Completion of the Loan
                                                        /// collateral
                                                        ///attachement
                                                        //fin_info
                                                        ?>
                                                            <tr>

                                                                <td><?php echo $row['baccount'] ?></td>
																<td><?php echo '[ '.$account.' ] '.$name . "&nbsp;" . $lname; ?></td>
                                                                <td>
                                                                    <?php
                                                                    $loan_product = $row['loan_product'];
                                                                    $totalLoanAmount = $row['balance'];
                                                                    $contract = $row['contract'];
                                                                    if($contract=="0"){
                                                                        $contract=rand(10000000,99999999);
                                                                        mysqli_query($link,"update loan_info set contract='$contract' where id='$id'");
                                                                    }
                                                                    $account=$row['baccount'];
                                                                    //Total Loan payment///
                                                                    $getPayments=mysqli_fetch_assoc(mysqli_query($link,"select sum(amount_to_pay) from payments where account='$account'"));

                                                                    $payments = $getPayments['sum(amount_to_pay)'];
                                                                    $balance = $totalLoanAmount-$payments;


                                                                    $product = mysqli_fetch_assoc(mysqli_query($link,"select * from products where product_id='$loan_product'"));
                                                                    $loan_product = $product['product_name'];
                                                                    echo $loan_product;
                                                                    ?>
                                                                </td>
                                                                <td><?php echo $row['application_date']; ?></td>
                                                                <td align="right"><?php echo number_format($row['amount'], 2, ".", ","); ?></td>
                                                                <td align="right"><?php echo number_format($row['amount_todisburse'], 2, ".", ","); ?></td>
                                                                <td align="right"><?php echo number_format($row['amount_topay'], 2, ".", ","); ?></td>
                                                                <td align="right"><?php echo $row['loan_payment_scheme']; ?></td>
                                                                <td align="right"><?php echo $row['loan_duration'].'&nbsp;'.$row['loan_duration_period']; ?></td>
                                                                <td><span class="label label-warning"><?php echo 'PENDING_DOC_REVIEW'; ?></span></td>
                                                                <td>&nbsp;&nbsp;
                                                                    <?php echo '<a href="viewborrowersloanpendingRVW.php?id=' . $borrower . '&&mid=' . base64_encode("405") . '&&loanId=' . $id . '&&contract=' . $contract . '"><i class=" fa fa-life-bouy"></i></a>'; ?>&nbsp;&nbsp;
                                                                    &nbsp;
                                                                </td>
                                                            </tr>
														<?php } ?>
                                                </tbody>
                                            </table>

                                        </div>
                                    </div>
                    </div>

                </div>
            </div>
        </div>
</div>

<style>
    body {
        margin: 2em;
    }
    ul.dt-button-collection {
        background-color: #e5e5e5;
        border: 1px solid #c0c0c0;
    }
    li.dt-button a:hover {
        background-color: transparent;
        color: #115094;
        font-weight: bold;
    }
    li.dt-button.active a,
    li.dt-button.active a:hover,
    li.dt-button.active a:focus {
        color: #337ab6;
        background-color: transparent;
        font-weight: bold;
    }
    li.dt-button.active a::before {
        content: "✔ ";
    }
    .dataTables_info {
        font-size: 0.8em;
        margin-top: -12px;
        text-align: right;
    }
    .previous a,
    .next a {
        font-weight: bold;
    }

</style>

<script src="https://cdnjs.cloudflare.com/ajax/libs/jquery/3.1.0/jquery.min.js"></script>
<script src="https://cdn.datatables.net/1.10.12/js/jquery.dataTables.min.js"></script>
<script src="https://cdn.datatables.net/buttons/1.2.2/js/dataTables.buttons.min.js"></script>
<script src="https://cdn.datatables.net/buttons/1.2.2/js/buttons.colVis.min.js"></script>
<script src="https://cdn.datatables.net/buttons/1.2.2/js/buttons.html5.min.js"></script>
<script src="https://cdn.datatables.net/buttons/1.2.2/js/buttons.print.min.js"></script>
<script src="https://cdn.datatables.net/1.10.12/js/dataTables.bootstrap.min.js"></script>
<script src="https://cdn.datatables.net/buttons/1.2.2/js/buttons.bootstrap.min.js"></script>
<script src="https://cdnjs.cloudflare.com/ajax/libs/jszip/2.5.0/jszip.min.js"></script>
<script src="https://cdn.rawgit.com/bpampuch/pdfmake/0.1.18/build/vfs_fonts.js"></script>
<script src="https://cdn.rawgit.com/bpampuch/pdfmake/0.1.18/build/pdfmake.min.js"></script>
<script src="https://cdn.datatables.net/plug-ins/1.10.22/api/sum().js"></script>
<script>
    $(document).ready(function () {
        //Only needed for the filename of export files.
        //Normally set in the title tag of your page.document.title = 'Simple DataTable';
        //Define hidden columns
        var hCols = [];
        // DataTable initialisation
        //$('#example').append('<caption style="caption-side: bottom"><?php echo $companyName." all Loans table as ".date('d/m/Y'); ?></caption>');
        $("#example").DataTable({
            dom:
                "<'row'<'col-sm-4'B><'col-sm-2'l><'col-sm-6'p<br/>i>>" +
                "<'row'<'col-sm-12'tr>>" +
                "<'row'<'col-sm-12'p<br/>i>>",
            paging: true,
            autoWidth: true,
            searching: true,
            columnDefs: [
                {
                    visible: false,
                    targets: hCols
                }
            ],
            buttons: [
                {
                    extend: "colvis",
                    collectionLayout: "three-column",
                    text: function () {
                        var totCols = $("#example thead th").length;
                        var hiddenCols = hCols.length;
                        var shownCols = totCols - hiddenCols;
                        return "Columns (" + shownCols + " of " + totCols + ")";
                    },
                    prefixButtons: [
                        {
                            extend: "colvisGroup",
                            text: "Show all",
                            show: ":hidden"
                        },
                        {
                            extend: "colvisRestore",
                            text: "Restore"
                        }
                    ]
                },
                {
                    extend: "collection",
                    text: "Export",
                    buttons: [
                        {
                            text: "Excel",
                            extend: "excelHtml5",
                            footer: true,
                            exportOptions: {
                                columns: ":visible"
                            }
                        },
                        {
                            text: "CSV",
                            extend: "csvHtml5",
                            fieldSeparator: ";",
                            exportOptions: {
                                columns: ":visible"
                            }
                        }
                    ]
                }
            ],
            oLanguage: {
                oPaginate: {
                    sNext: '<span class="pagination-default">&#x276f;</span>',
                    sPrevious: '<span class="pagination-default">&#x276e;</span>'
                }
            },
            initComplete: function (settings, json) {
                // Adjust hidden columns counter text in button -->
                $("#example").on("column-visibility.dt", function (
                    e,
                    settings,
                    column,
                    state
                ) {
                    var visCols = $("#example thead tr:first th").length;
                    //Below: The minus 2 because of the 2 extra buttons Show all and Restore
                    var tblCols =
                        $(".dt-button-collection li[aria-controls=example] a").length - 2;
                    $(".buttons-colvis[aria-controls=example] span").html(
                        "Columns (" + visCols + " of " + tblCols + ")"
                    );
                    e.stopPropagation();
                });
            }
        });
    });


    $("#listingData_filter").addClass("hidden"); // hidden search input

    $("#searchInput").on("input", function (e) {
        e.preventDefault();
        $('#example').DataTable().search($(this).val()).draw();
    });

    jQuery.fn.dataTable.Api.register( 'sum()', function ( ) {
        return this.flatten().reduce( function ( a, b ) {
            if ( typeof a === 'string' ) {
                a = a.replace(/[^\d.-]/g, '') * 1;
            }
            if ( typeof b === 'string' ) {
                b = b.replace(/[^\d.-]/g, '') * 1;
            }

            return a + b;
        }, 0 );
    } );

</script>
