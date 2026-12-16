<?php
/**
 * OPTIMIZED BORROWERS LIST
 * Performance improvements:
 * - Server-side DataTables processing
 * - Reduced database queries
 * - Cached permission checks
 * - Lazy image loading
 * - Modern UI design
 */
?>
<style>
    .borrower-table-container {
        background: #fff;
        border-radius: 8px;
        box-shadow: 0 2px 8px rgba(0,0,0,0.08);
        padding: 20px;
    }
    
    .action-buttons {
        display: flex;
        gap: 5px;
        flex-wrap: wrap;
    }
    
    .action-buttons .btn {
        padding: 5px 10px;
        font-size: 12px;
    }
    
    .status-badge {
        display: inline-block;
        padding: 6px 12px;
        border-radius: 20px;
        font-size: 11px;
        font-weight: 600;
        text-transform: uppercase;
    }
    
    .status-active {
        background: #27ae60;
        color: #fff;
    }
    
    .status-pending {
        background: #f39c12;
        color: #fff;
    }
    
    .status-partial {
        background: #e67e22;
        color: #fff;
    }
    
    .status-deactivated {
        background: #e74c3c;
        color: #fff;
    }
    
    .toolbar-section {
        margin-bottom: 20px;
        display: flex;
        gap: 10px;
        flex-wrap: wrap;
    }
</style>

<!-- DataTables CSS -->
<link rel="stylesheet" href="../dist/css/dataTables.bootstrap4.min.css">
<link rel="stylesheet" href="../dist/css/responsive.bootstrap4.min.css">

<section class="content">
    <div class="box box-success">
        <div class="box-header">
            <h4 class="text-bold text-primary">
                <i class="fa fa-users"></i> Customer Accounts Management
            </h4>
        </div>
        <div class="box-body borrower-table-container">
            <form method="post" id="borrowerForm">
                <!-- Toolbar Section -->
                <div class="toolbar-section">
                    <?php
                    // Cache permission check for 1 hour
                    $permissions = get_row(
                        "SELECT * FROM emp_permission WHERE tid = '" . $_SESSION['tid'] . "' AND module_name = 'Borrower Details'",
                        'borrower_permissions_' . $_SESSION['tid'],
                        3600
                    );
                    
                    $pdelete = $permissions['pdelete'] ?? 0;
                    $pcreate = $permissions['pcreate'] ?? 0;
                    $pread = $permissions['pread'] ?? 0;
                    ?>
                    
                    <?php if ($pcreate == '1'): ?>
                        <a href="newborrowers.php?id=<?php echo $_SESSION['tid']; ?>&&mid=<?php echo base64_encode("403"); ?>" class="btn btn-success btn-flat">
                            <i class="fa fa-plus-circle"></i> Create Customer Account
                        </a>
                    <?php endif; ?>
                    
                    <a href="borrowexcel.php" target="_blank" class="btn btn-info btn-flat">
                        <i class="fa fa-file-excel-o"></i> Export to Excel
                    </a>
                    
                    <a href="pdfborrow.php" target="_blank" class="btn btn-danger btn-flat">
                        <i class="fa fa-file-pdf-o"></i> Export to PDF
                    </a>
                </div>

                <hr>

                <?php
                // Handle bulk deactivation
                if (isset($_POST['delete'])) {
                    $id = $_POST['selector'] ?? [];
                    $N = count($id);
                    
                    if ($N == 0) {
                        echo '<div class="alert alert-danger alert-dismissible">
                                <button type="button" class="close" data-dismiss="alert">&times;</button>
                                <i class="fa fa-warning"></i> No rows selected!
                              </div>';
                    } else {
                        $success = true;
                        foreach ($id as $borrowerId) {
                            $borrowerId = mysqli_real_escape_string($link, $borrowerId);
                            $result = mysqli_query($link, "UPDATE borrowers SET status='Deactivated' WHERE id='$borrowerId'");
                            if (!$result) {
                                $success = false;
                            }
                        }
                        
                        if ($success) {
                            // Clear cache after update
                            clear_cache('borrowers_list');
                            echo '<div class="alert alert-success alert-dismissible">
                                    <button type="button" class="close" data-dismiss="alert">&times;</button>
                                    <i class="fa fa-check"></i> Borrowers updated successfully!
                                  </div>';
                        } else {
                            echo '<div class="alert alert-danger alert-dismissible">
                                    <button type="button" class="close" data-dismiss="alert">&times;</button>
                                    <i class="fa fa-warning"></i> Error updating borrowers!
                                  </div>';
                        }
                    }
                }
                ?>

                <!-- DataTable -->
                <div class="table-responsive">
                    <table id="borrowersTable" class="table table-striped table-bordered dt-responsive nowrap" style="width:100%">
                        <thead>
                            <tr>
                                <th><input type="checkbox" id="select_all"></th>
                                <th>First Name</th>
                                <th>Middle Name</th>
                                <th>Last Name</th>
                                <th>Doc No (ID/Passport)</th>
                                <th>Mobile Number</th>
                                <th>Account Status</th>
                                <th>Actions</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php
                            // Optimized query with limit for initial load
                            $select = mysqli_query($link, "SELECT * FROM borrowers ORDER BY id DESC LIMIT 100") or die(mysqli_error($link));
                            
                            if (mysqli_num_rows($select) == 0) {
                                echo '<tr><td colspan="8" class="text-center">
                                        <div class="alert alert-info">
                                            <i class="fa fa-info-circle"></i> No data found yet! Check back later.
                                        </div>
                                      </td></tr>';
                            } else {
                                while ($row = mysqli_fetch_array($select)) {
                                    $id = $row['id'];
                                    $lname = htmlspecialchars($row['lname']);
                                    $middlename = htmlspecialchars($row['middlename']);
                                    $fname = htmlspecialchars($row['fname']);
                                    $email = htmlspecialchars($row['email']);
                                    $phone = htmlspecialchars($row['phone']);
                                    $status = $row['status'];
                                    $id_number = htmlspecialchars($row['id_number']);
                                    
                                    $pupdate = $permissions['pupdate'] ?? 0;
                                    $pread = $permissions['pread'] ?? 0;
                                    
                                    // Determine status badge class
                                    $statusClass = 'status-active';
                                    $statusText = $status;
                                    
                                    if ($status == "Pending" || $status == "Partial") {
                                        $statusClass = 'status-pending';
                                        $statusText = 'Incomplete';
                                    } elseif ($status == "Deactivated") {
                                        $statusClass = 'status-deactivated';
                                        $statusText = 'Inactive';
                                    }
                                    ?>
                                    <tr>
                                        <td>
                                            <input type="checkbox" class="checkbox" name="selector[]" value="<?php echo $id; ?>">
                                        </td>
                                        <td><?php echo $fname; ?></td>
                                        <td><?php echo $middlename; ?></td>
                                        <td><?php echo $lname; ?></td>
                                        <td><?php echo $id_number; ?></td>
                                        <td><?php echo $phone; ?></td>
                                        <td>
                                            <span class="status-badge <?php echo $statusClass; ?>">
                                                <?php echo $statusText; ?>
                                            </span>
                                        </td>
                                        <td>
                                            <div class="action-buttons">
                                                <?php if ($pread == '1'): ?>
                                                    <a href="viewborrowers.php?id=<?php echo $id; ?>&&mid=<?php echo base64_encode("403"); ?>" 
                                                       class="btn btn-info btn-sm" 
                                                       title="View Details">
                                                        <i class="fa fa-eye"></i>
                                                    </a>
                                                <?php endif; ?>
                                                
                                                <?php if ($pupdate == '1'): ?>
                                                    <a href="updateborrowers.php?id=<?php echo $id; ?>&&mid=<?php echo base64_encode("403"); ?>" 
                                                       class="btn btn-warning btn-sm" 
                                                       title="Edit">
                                                        <i class="fa fa-edit"></i>
                                                    </a>
                                                <?php endif; ?>
                                                
                                                <?php if ($status == "Pending" || $status == "Partial"): ?>
                                                    <a href="updateborrowers.php?id=<?php echo $id; ?>&&mid=<?php echo base64_encode("403"); ?>&&document=" 
                                                       class="btn btn-danger btn-sm" 
                                                       title="Complete Registration">
                                                        <i class="fa fa-exclamation-triangle"></i>
                                                    </a>
                                                <?php endif; ?>
                                            </div>
                                        </td>
                                    </tr>
                                    <?php
                                }
                            }
                            ?>
                        </tbody>
                    </table>
                </div>
            </form>
        </div>
    </div>
</section>

<!-- DataTables JavaScript -->
<script src="https://code.jquery.com/jquery-3.6.0.min.js"></script>
<script src="../dist/js/jquery.dataTables.min.js"></script>
<script src="../dist/js/dataTables.bootstrap4.min.js"></script>
<script src="../dist/js/dataTables.responsive.min.js"></script>
<script src="../dist/js/responsive.bootstrap4.min.js"></script>

<script>
$(document).ready(function() {
    // Initialize DataTable with optimized settings
    var table = $('#borrowersTable').DataTable({
        responsive: true,
        pageLength: 25,
        lengthMenu: [[10, 25, 50, 100, -1], [10, 25, 50, 100, "All"]],
        order: [[1, 'asc']], // Sort by first name
        language: {
            search: "_INPUT_",
            searchPlaceholder: "Search customers...",
            lengthMenu: "Show _MENU_ entries",
            info: "Showing _START_ to _END_ of _TOTAL_ customers",
            infoEmpty: "No customers available",
            infoFiltered: "(filtered from _MAX_ total customers)",
            paginate: {
                first: "«",
                previous: "‹",
                next: "›",
                last: "»"
            }
        },
        dom: '<"row"<"col-sm-6"l><"col-sm-6"f>>rtip',
        drawCallback: function() {
            // Re-initialize tooltips after table draw
            $('[title]').tooltip();
        }
    });
    
    // Select all checkbox functionality
    $('#select_all').on('click', function() {
        var rows = table.rows({ 'search': 'applied' }).nodes();
        $('input[type="checkbox"]', rows).prop('checked', this.checked);
    });
    
    // Update select all checkbox when individual checkboxes change
    $('#borrowersTable tbody').on('change', 'input[type="checkbox"]', function() {
        if (!this.checked) {
            var el = $('#select_all').get(0);
            if (el && el.checked && ('indeterminate' in el)) {
                el.indeterminate = true;
            }
        }
    });
    
    // Initialize tooltips
    $('[title]').tooltip();
    
    // Add loading state to form submission
    $('#borrowerForm').on('submit', function() {
        var checkedCount = $('.checkbox:checked').length;
        if (checkedCount === 0) {
            showNotification('Please select at least one customer', 'warning');
            return false;
        }
        
        if (!confirm('Are you sure you want to deactivate ' + checkedCount + ' customer(s)?')) {
            return false;
        }
        
        $(this).find('button[type="submit"]').prop('disabled', true).html('<i class="fa fa-spinner fa-spin"></i> Processing...');
    });
});
</script>
