<?php
if (isset($_POST['save'])) {
    $fname = mysqli_real_escape_string($link, $_POST['fname']);
    $mname = mysqli_real_escape_string($link, $_POST['mname']);
    $lname = mysqli_real_escape_string($link, $_POST['lname']);
    $dateofbirth = mysqli_real_escape_string($link, $_POST['date_of_birth']);
    $idNumber = mysqli_real_escape_string($link, $_POST['idNumber']);
    $passport = mysqli_real_escape_string($link, $_POST['passport']);
    $gender = mysqli_real_escape_string($link, $_POST['gender']);
    $email = mysqli_real_escape_string($link, $_POST['email']);
    $phone = mysqli_real_escape_string($link, $_POST['phone']);
    $telephone = mysqli_real_escape_string($link, $_POST['telephone']);
    $postal = mysqli_real_escape_string($link, $_POST['postalCode']);
    $physical1 = mysqli_real_escape_string($link, $_POST['physical1']);
    $physical2 = mysqli_real_escape_string($link, $_POST['physical2']);
    $addrs1 = $physical1."\r\n".$physical2;
    $postal1 = mysqli_real_escape_string($link, $_POST['postal1']);
    $postal2 = mysqli_real_escape_string($link, $_POST['postal2']);
    $addrs2 = $postal1."\r\n".$postal2;
    $ownershipType = mysqli_real_escape_string($link, $_POST['ownershipType']);
    $district = mysqli_real_escape_string($link, $_POST['district']);
    $country = mysqli_real_escape_string($link, $_POST['country']);
    $comment = mysqli_real_escape_string($link, $_POST['comment']);
    $account = mysqli_real_escape_string($link, $_POST['account']);
    $membership = mysqli_real_escape_string($link, $_POST['membership']);
    $marital= mysqli_real_escape_string($link, $_POST['marital']);
    $marriageType = mysqli_real_escape_string($link, $_POST['marriageType']);
    $borrower_title = mysqli_real_escape_string($link, $_POST['borrower_title']);
    $borrower_working_status = mysqli_real_escape_string($link, $_POST['borrower_working_status']);
    $employer = mysqli_real_escape_string($link, $_POST['employer']);
    $borrower_credit_score = "";
    //$status = "Pending";
    $status = "Active";

    if ($_FILES["image"]["name"] != "") {
        $target_dir = "../img/";
        $target_file = $target_dir . basename($_FILES["image"]["name"]);
        $imageFileType = pathinfo($target_file, PATHINFO_EXTENSION);
        $check = getimagesize($_FILES["image"]["tmp_name"]);

        $id = "Loan" . "=" . rand(10000000, 340000000);

        $sourcepath = $_FILES["image"]["tmp_name"];
        $targetpath = "../img/" . $_FILES["image"]["name"];
        move_uploaded_file($sourcepath, $targetpath);

        $location = "img/" . $_FILES['image']['name'];
    }else{
        $location="";
    }
        $username = $_SESSION['username'];
		//echo $username; echo '<br/>';
        $insert = mysqli_query($link, "INSERT INTO borrowers (`fname`,`middlename`,`lname`,`email`,`phone`, `telephone`, `addrs1`, `addrs2`, `district`, `country`, `comment`, `account`, `image`, `date_time`, `status`, `date_of_birth`, `gender`, `id_number`, `passport`, `credit_score`, `employment_status`, `employer`, `title`, `created_by`, `modified_by`, `balance`, `emp_code`, `salary`, `disposable_income`, `occupation`, `modified_on`, `postal`, `ownershipType`, `member`, `marital`, `marriageType`)
		             VALUES('$fname','$mname','$lname','$email','$phone','$telephone','$addrs1','$addrs2','$district','$country','$comment','$account','$location',NOW(),'$status','$dateofbirth','$gender','$idNumber','$passport','$borrower_credit_score','$borrower_working_status','$employer','$borrower_title','$username','',0,'','0','0','',NOW(), '$postal','$ownershipType','$membership','$marital','$marriageType')")
        or die (mysqli_error($link));
        if (!$insert) {
            echo "<div class='alert alert-warning'>Unable to Insert Borrower Records.....Please try again later</div>";
        } else {
            echo '<meta http-equiv="refresh" content="2;url=listborrowers.php?tid='.$_SESSION['tid'].'">';
            echo '<br>';
            echo'<div class=\'alert alert-success\'>Customer Account Succesfully!</div>';
        }

}
?>
<div class="box">

    <div class="box-body">
        <div class="panel panel-success">
            <div class="panel-heading">
                <h3 class="panel-title"><i class="fa fa-user"></i> New Entry </h3>
            </div>

            <div class="box-body">

                <form class="form-horizontal" method="post" enctype="multipart/form-data">
                    <div class="box-body">
                        <div class="col-lg-6">

                            <?php
                            $account = '508' . rand(1000000, 10000000);
                            ?>
                            <input name="account" type="hidden" class="form-control" value="<?php echo $account; ?>"
                                   placeholder="Account Number" readonly>
                            <div class="form-group">
                                <label for="" class="col-sm-3 control-label">Passport Size
                                    Photo</label>
                                <div class="col-sm-9">
                                    <input type='file' name="image" onChange="readURL(this);"/>
                                    <img id="blah" src="../avtar/user2.png" alt="Image Here" height="100" width="100"/>
                                </div>
                            </div>
                            <div class="form-group">
                                <label for="membership" class="col-sm-3 control-label">Regular</label>
                                <div class="col-sm-9">
                                    <input type="checkbox" id="membership" name="membership" value="1" checked required>
                                </div>
                            </div>
                            <div class="form-group"><label form="" class="col-sm-3 control-label">Title *</label>
                                <div class="col-sm-9"><select class="form-control" name="borrower_title" id="inputBorrowerTitle">
                                        <option value="" selected></option>
                                        <option value="MR">Mr</option>
                                        <option value="MRS">Mrs</option>
                                        <option value="MISS">Miss</option>
                                    </select></div>
                            </div>
                            <div class="form-group">
                                <label for="" class="col-sm-3 control-label" >First Names *</label>
                                <div class="col-sm-9">
                                    <input name="fname" type="text" class="form-control" placeholder="First Names"
                                           required>
                                </div>
                            </div>
							
                            <div class="form-group">
                                <label for="" class="col-sm-3 control-label" >Middle Name *</label>
                                <div class="col-sm-9">
                                    <input name="mname" type="text" class="form-control" placeholder="Middle Name"
                                           required>
                                </div>
                            </div>

                            <div class="form-group">
                                <label for="" class="col-sm-3 control-label" >Last Name *</label>
                                <div class="col-sm-9">
                                    <input name="lname" type="text" class="form-control" placeholder="Last Name"
                                           required>
                                </div>
                            </div>
							
                            <div class="form-group"><label class="col-sm-3 control-label" >Marital Status</label>
                                <div class="col-sm-9"><select class="form-control" name="borrower_marital_status"
                                                              id="inputBorrowerEORS"
                                                              onchange="showMaritalField(this.options[this.selectedIndex].value)"
                                                              required>
                                        <option value="" selected disabled></option>
                                        <option value="Single">Single</option>
                                        <option value="Married" SELECTED>Married</option>
                                        <option value="Widowed">Widowed</option>
                                        <option value="Divorced">Divorced</option>
                                        <option value="Separated">Separated</option>
                                        <option value="Registered Partnership">Registered Partnership</option>
                                    </select></div>
                            </div>
                            
                            <div id="div_marital_status"></div>

                            <div class="form-group"><label class="col-sm-3 control-label" >Source Of Income *</label>
                                <div class="col-sm-9"><select class="form-control" name="borrower_working_status"
                                                              id="inputBorrowerEORS"
                                                              onchange="showfield(this.options[this.selectedIndex].value)"
                                                              required>
                                        <option value="" selected></option>
                                        <option value="Employee">Employeed (Private sector or Government)</option>
                                        <option value="Owner">Business Owner / Proprietor</option>
                                        <option value="Student">Student</option>
                                        <option value="Unemployed">Unemployed</option>
                                    </select></div>
                            </div>

                            <div id="div_employment_status"></div>

                            <div class="form-group">
                                <label for="" class="col-sm-3 control-label">Date of Birth *</label>
                                <div class="col-sm-9">
                                    <input name="date_of_birth" type="date" class="form-control"
                                           placeholder="Date of Birth"
                                           max="<?php echo date("Y-m-d", strtotime('-18 years')); ?>"
                                           required>
                                </div>
                            </div>

                            <div class="form-group">
                                <label for="" class="col-sm-3 control-label">ID Number *</label>
                                <div class="col-sm-9">
                                    <input name="idNumber"
                                           oninput="maxLengthCheck(this)"
                                           placeholder="ID Number"
                                           type="number"
                                           class="form-control"
                                           maxlength="12"
                                           minlength="4"
                                           min="0"
                                    />

                                    <script>
                                        // This is an old version, for a more recent version look at
                                        // https://jsfiddle.net/DRSDavidSoft/zb4ft1qq/2/
                                        function maxLengthCheck(object) {
                                            if (object.value.length > object.maxLength)
                                                object.value = object.value.slice(0, object.maxLength)
                                        }
                                    </script>
                                </div>
                            </div>

                            <div class="form-group">
                                <label for="" class="col-sm-3 control-label" >Passport *</label>
                                <div class="col-sm-9">
                                    <input name="passport" type="text" minlength="4" maxlength="8" class="form-control"
                                           placeholder="Passport Number" value="000000">
										   <small><strong><i> Skip Passport No if ID No was provided </i></strong></small>
                                </div>
                            </div>
                            <div class="form-group">
                                <label for="" class="col-sm-3 control-label" >Gender *</label>
                                <div class="col-sm-9">
                                    <select name="gender" class="form-control" required>
                                        <option value="">Select Gender</option>
                                        <option value="Female">Female</option>
                                        <option value="Male">Male</option>
                                    </select>
                                </div>
                            </div>
                        </div>
                        <div class="col-lg-6">
                            <div class="form-group">
                                <label for="" class="col-sm-3 control-label">Email</label>
                                <div class="col-sm-9">
                                    <input type="email" name="email" type="text" class="form-control"
                                           placeholder="Email">
                                </div>
                            </div>
                            <div class="form-group">
                                <label for="" class="col-sm-3 control-label" >Phone Number No </label>
                                <div class="col-sm-9">
                                    <input name="phone" type="number" class="form-control" placeholder="Phone Number"
                                           required>
										   <span style="color:RED;"><small><strong><i> NB : This will be used to disburse funds </i></strong></small></span>
                                </div>
                            </div>
                            <div class="form-group">
                                <label for="" class="col-sm-3 control-label" >Alternative Phone No *</label>
                                <div class="col-sm-9">
                                    <input name="telephone" type="number" class="form-control" placeholder="Telephone/Home Number"
                                           required>
                                </div>
                            </div>
                            <div class="form-group">
                                <label for="" class="col-sm-3 control-label">Physical Address *</label>
                                <div class="col-sm-9">
                                    <input name="physical1" type="text" maxlength="25" class="form-control" placeholder="Physical Address, Line 1" required>
                                    <span style="color:RED;"><small><strong><i> Business location or borrower's residence </i></strong></small></span>
                                </div>
                            </div>
							<!--
                            <div class="form-group">
                                <label for="" class="col-sm-3 control-label">Physical Addr 2</label>
                                <div class="col-sm-9">
                                    <input name="physical2" type="text" maxlength="25" class="form-control" placeholder="Physical Address, Line 2" required>
                                </div>
                            </div>
							-->
                                <div class="form-group">
                                   <label for="" class="col-sm-3 control-label" >Home OwnerShip Type </label>
                                      <div class="col-sm-9">
                                                                <select name="ownershipType" class="form-control" >
                                                                    <option value="">Select</option>
                                                                    <option value="O">Owner</option>
                                                                    <option value="T">Tenant</option>
                                                                </select>
                                                            </div>
                                                        </div>
                            <div class="form-group">
                                <label for="" class="col-sm-3 control-label">Postal Code *</label>
                                <div class="col-sm-9">
                                    <input name="postalCode" type="text" maxlength="4" class="form-control" placeholder="Postal Code of the Postal address" required>
                                </div>
                            </div>

                            <div class="form-group">
                                <label for="" class="col-sm-3 control-label">Postal Address *</label>
                                <div class="col-sm-9">
                                    <input name="postal1" type="text" maxlength="25" class="form-control" placeholder="Postal Address, Line 1" required>
                                </div>
                            </div>
							<!--
                            <div class="form-group">
                                <label for="" class="col-sm-3 control-label">Postal Line 2</label>
                                <div class="col-sm-9">
                                    <input name="postal2" type="text" maxlength="25" class="form-control" placeholder="Postal Address, Line 2" required>
                                </div>
                            </div>
							-->
                            <?php
                            // PHP code to extract IP

                            function getVisIpAddr() {

                                if (!empty($_SERVER['HTTP_CLIENT_IP'])) {
                                    return $_SERVER['HTTP_CLIENT_IP'];
                                }
                                else if (!empty($_SERVER['HTTP_X_FORWARDED_FOR'])) {
                                    return $_SERVER['HTTP_X_FORWARDED_FOR'];
                                }
                                else {
                                    return $_SERVER['REMOTE_ADDR'];
                                }
                            }

                            // Store the IP address
                            $vis_ip = getVisIPAddr();
                            // Use JSON encoded string and converts
                            // it into a PHP variable
                            $ipdat = @json_decode(file_get_contents(
                                "http://www.geoplugin.net/json.gp?ip=" . $vis_ip));

                            /*echo 'Country Name: ' . $ipdat->geoplugin_countryName . "\n";
                            echo 'Country Code: ' . $ipdat->geoplugin_countryCode . "\n";
                            echo 'City Name: ' . $ipdat->geoplugin_city . "\n";
                            echo 'Continent Name: ' . $ipdat->geoplugin_continentName . "\n";
                            echo 'Latitude: ' . $ipdat->geoplugin_latitude . "\n";
                            echo 'Longitude: ' . $ipdat->geoplugin_longitude . "\n";
                            echo 'Currency Symbol: ' . $ipdat->geoplugin_currencySymbol . "\n";
                            echo 'Currency Code: ' . $ipdat->geoplugin_currencyCode . "\n";
                            echo 'Timezone: ' . $ipdat->geoplugin_timezone;*/
                            ?>
                            <div class="form-group">
                                <label for="" class="col-sm-3 control-label" >Country *</label>
                                <div class="col-sm-9">
                                    <select name="country" class="form-control" required>
                                        <?php if ($ipdat->geoplugin_countryName==""){ ?>
                                            <option value="KE" selected="selected">Kenya</option>
                                        <?php } else{ ?>
                                            <option value="KE" selected="selected">Kenya</option>
                                        <?php } ?>
                                        <option value="KE" selected='selected'>Kenya</option>
                                    </select>
                                </div>
                            </div>

                            <div class="form-group">
                                <label for="" class="col-sm-3 control-label">District *</label>
                                <div class="col-sm-9">
                                    <select name="district" class="form-control" required>
                                        <option value="">Select a district&hellip;</option>
										<option value="Awendo">Awendo</option>
										<option value="Banissa">Banissa</option>
										<option value="Bondo">Bondo</option>
										<option value="Busia">Busia</option>
										<option value="Bungoma">Bungoma</option>
										<option value="Chuka">Chuka</option>
										<option value="Elwak">Elwak</option>
										<option value="Elburgon">Elburgon</option>
										<option value="Eldama Ravine">Eldama Ravine</option>
										<option value="Eldoret">Eldoret</option>
										<option value="Emali">Emali</option>
										<option value="Embu">Embu</option>
										<option value="Garbatula">Garbatula</option>
										<option value="Gilgil">Gilgil</option>
										<option value="Habaswein">Habaswein</option>
										<option value="Hola">Hola</option>
										<option value="Homa Bay">Homa Bay</option>
										<option value="Isebania">Isebania</option>
										<option value="Isinya">Isinya</option>
										<option value="Isiolo">Isiolo</option>
										<option value="juja">Juja</option>
										<option value="Kabarnet">Kabarnet</option>
										<option value="Kajiado">Kajiado</option>
										<option value="Kakamega">Kakamega</option>
										<option value="Kakuma">Kakuma</option>
										<option value="Kabsabet">Kabsabet</option>
										<option value="Karatina">Karatina</option>
										<option value="Karuri">Karuiri</option>
										<option value="Kehancha">Kehancha</option>
										<option value="Kenol">Kenol</option>
										<option value="Kerugoya Kutus">Kerugoya Kutus</option>
										<option value="Kiambu">Kiambu</option>
										<option value="Kikuyu">Kikuyu</option>
										<option value="Kimilili">Kimilili</option>
										<option value="Kiminini">Kiminini</option>
										<option value="Kiserian">Kisearian</option>
										<option value="Kisii">Kisii</option>
										<option value="Kisumu">Kisumu</option>
										<option value="Kitale">Kitale</option>
										<option value="Kitengela">Kitengela</option>
										<option value="Kitui">Kitui</option>
										<option value="Lafey">Lafey</option>
										<option value="Lamu">Lamu</option>
										<option value="Limuru">Limuru</option>
										<option value="Lodwar">Lodwar</option>
										<option value="Machakos">Machakoa</option>
										<option value="Mai Mahiu">Mai Mahiu</option>
										<option value="Mairo Inya"> Mairo Inya</option>
										<option value="Makindu">Makindu</option>
										<option value="Makutano">Makutano</option>
										<option value="Malaba">Malaba</option>
										<option value="Malindi">Malindi</option>
										<option value="Mandera">Mandera</option>
										<option value="Maralal">Maralal</option>
										<option value="Mafeteng">Mafeteng</option>
										<option value="Mariakani">Mariakani</option>
										<option value="Marsabit">Marsabit</option>
										<option value="Masalani">Masalani</option>
										<option value="Maua">Maua</option>
										<option value="Mavoko">Mavoko</option>
										<option value="Mazeras">Mazaras</option>
										<option value="Mbale">Mbale</option>
										<option value="Mbita">Mbita</option>
										<option value="Meru">Meru</option>
										<option value="Migori">Migori</option>
										<option value="Mois Bridge">Mois Bridge</option>
										<option value="Mombasa">Mombasa</option>
										<option value="Moyale">Moyale</option>
										<option value="Msambweni">Msambweni</option>
										<option value="Mtwapa">Mtwapa</option>
										<option value="Mumias">Mumias</option>
										<option value="Muranga">Muranga</option>
										<option value="Mwingi">Mwingi</option>
										<option value="Nairobi">Nairobi</option>
										<option value="Naivasha">Naivasha</option>
										<option value="Nakuru">Nakuru</option>
										<option value="Namanga">Namanga</option>
										<option value="Nanyuki">Nanyuki</option>
										<option value="Narok">Narok</option>
										<option value="Ngong">Ngong</option>
										<option value="Njoro">Njoro</option>
										<option value="Nyahururu">Nyahururu</option>
										<option value="Nyamira">Nyamira</option>
										<option value="Nyeri">Nyeri</option>
										<option value="Rachuonyo">Rachuonyo</option>
										<option value="Samburu">Samburu</option>
										<option value="Siaya">Siaya</option>
										<option value="Suba">Suba</option>
										<option value="Taita Taveta">Taita Taveta</option>
										<option value="Tana River">Tana River</option>
										<option value="Teso">Teso</option>
										<option value="Tharaka">Tharaka</option>
										<option value="Thika">Thika</option>
										<option value="Trans Mara (Kilgoris)">Trans Mara (Kilgoris)</option>
										<option value="Trans Nzoia (Kitale)">Trans Nzoia (Kitale)</option>
										<option value="Turkana (Lodwar)">Turkana (Lodwar)</option>
										<option value="Uasin Gishu (Eldoret)">Uasin Gishu (Eldoret)</option>
										<option value="Vihiga (Vihiga)">Vihiga (Vihiga)</option>
										<option value="Wajir (Wajir)">Wajir (Wajir)</option>
										<option value="West Pokot(Kapenguria)">West Pokot(Kapenguria)</option>
										<option value="Arabia (Mandera )">Arabia (Mandera )</option>
                                    </select>
                                </div>
                            </div>


                            <div class="form-group">
                                <label for="" class="col-sm-3 control-label" >Comment</label>
                                <div class="col-sm-9"><textarea name="comment" class="form-control" rows="2"
                                                                cols="80"></textarea></div>
                            </div>

                        </div>



            </div>
                    <div align="center">
                        <div class="box-footer">
                            <button type="reset" class="btn btn-primary btn-flat"><i
                                        class="fa fa-times">&nbsp;Reset</i>
                            </button>
                            <button name="save" type="submit" class="btn btn-success btn-flat"><i
                                        class="fa fa-save">&nbsp;Save</i>
                            </button>

                        </div>
                    </div>

                </form>
            </div>

    </div>
</div>
</div>
<script type="text/javascript">
    function showfield(name) {
        if (name !== 'Pensioner' && name !== 'Unemployed')
            document.getElementById('div_employment_status').innerHTML = '<div class="form-group">\n' +
                '                            <label for="" class="col-sm-3 control-label"></label>\n' +
                '                            <div class="col-sm-9"><input type="text" placeholder="Employer Name / Institution / Business Name" class="form-control" name="employer" id="employer" required></div></div>';
        else document.getElementById('div_employment_status').innerHTML = '';
    }
</script>
<script>
    function showMaritalField(name) {
        if (name == 'Married')
            document.getElementById('div_marital_status').innerHTML = '<div class="form-group">\n' +
                '                            <label for="" class="col-sm-3 control-label"></label>\n' +
                '      <div class="col-sm-9"><select  class="form-control" name="marriageType" required><option value="" disabled>Select</option><option>Community of property</option><option SELECTED>Antenuptial Contract (ANC) </option></select></div></div>';
        else document.getElementById('div_marital_status').innerHTML = '';
    }
</script>