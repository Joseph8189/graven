<div class="box">

    <div class="box-body">
        <div class="panel panel-success">
            <div class="panel-heading">
                <h3 class="panel-title"><i class="fa fa-user-plus"></i> &nbsp; <strong> Employee Information </strong></h3>
            </div>
            <div class="box-body">

                <form class="form-horizontal" method="post" enctype="multipart/form-data" action="process_emp.php">
                    <div class="box-body">
                        <div class="form-group">
                            <label for="" class="col-sm-2 control-label">User Image *</label>
                            <div class="col-sm-10">
                                <input type='file' name="image" onChange="readURL(this);">
                                <img id="blah" class="img-circle" src="../avtar/user.png" alt="Image Here" height="120"
                                     width="120"/>
                            </div>
                        </div>

                        <div class="form-group">
                            <label for="" class="col-sm-2 control-label"> Full Name *</label>
                            <div class="col-sm-10">
                                <input name="name" type="text" class="form-control" placeholder="First Name" required>
                            </div>
                        </div>

                        <div class="form-group">
                            <label for="" class="col-sm-2 control-label"> Role *</label>
                            <div class="col-sm-10">
                                <select name="role" class="form-control" required>
                                    <option value="">Select Role</option>
                                    <option value="admin">System Admin</option>
                                    <option value="Front Office">Front Office</option>
                                    <option value="Back Office">Back Office</option>
                                    <option value="Supervisory Committee">Supervisory Committee</option>
                                </select>
                            </div>
                        </div>

                        <div class="form-group">
                            <label for="" class="col-sm-2 control-label">Branch *</label>
                            <div class="col-sm-10">
                                <select name="branch" class="form-control" required>
                                    <option value="">Select a branch&hellip;</option>
                                    <?php
                                        $getBranches = mysqli_query($link,"select * from branches where status='Active'");
                                        while($branch=mysqli_fetch_assoc($getBranches)){
                                    ?>
                                    <option value="<?php echo $branch['code'] ?>"><?php echo $branch['name'] ?></option>
                                    <?php } ?>
                                </select>
                            </div>
                        </div>

                        <div class="form-group">
                            <label for="" class="col-sm-2 control-label">Date of Birth *</label>
                            <div class="col-sm-10">
                                <input name="dateofbirth" type="date" class="form-control"
                                       placeholder="Date of Birth"
                                       max="<?php echo date("Y-m-d", strtotime('-18 years')); ?>"
                                       required>
                            </div>
                        </div>
                        <div class="form-group">
                            <label for="" class="col-sm-2 control-label">Gender *</label>
                            <div class="col-sm-10">
                                <select name="gender" class="form-control" rows="4" cols="80" required>
                                    <option value="">Select Gender</option>
                                    <option value="Female">Female</option>
                                    <option value="Male">Male</option>
                                </select>
                            </div>
                        </div>

                        <div class="form-group">
                            <label for="" class="col-sm-2 control-label">Email *</label>
                            <div class="col-sm-10">
                                <input type="email" name="email" type="email" class="form-control" placeholder="Email"
                                       required>
                            </div>
                        </div>

                        <div class="form-group">
                            <label for="" class="col-sm-2 control-label">Mobile Number</label>
                            <div class="col-sm-10">
                                <input name="phone" type="number"  oninput="maxLengthCheck(this)" maxlength="10" class="form-control" placeholder="Mobile Number"
                                       required>
                            </div>
                        </div>
                        <div class="form-group">
                            <label for="" class="col-sm-2 control-label" >ID Number</label>
                            <div class="col-sm-10">
                                <input name="idNumber" type="number" oninput="maxLengthCheck(this)" maxlength="14" class="form-control" placeholder="ID Number">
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
                            <label for="" class="col-sm-2 control-label" >Passport</label>
                            <div class="col-sm-10">
                                <input name="passport" type="text" maxlength="8" class="form-control"
                                       placeholder="Passport Number">
                            </div>
                        </div>

                        <div class="form-group">
                            <label for="" class="col-sm-2 control-label">Physical Address *</label>
                            <div class="col-sm-10">
                                <textarea name="addr1" class="form-control" rows="2" cols="80" required></textarea>
                            </div>
                        </div>

                        <div class="form-group">
                            <label for="" class="col-sm-2 control-label">Postal Address*</label>
                            <div class="col-sm-10">
                                <textarea name="addr2" class="form-control" rows="2" cols="80" required></textarea>
                            </div>
                        </div>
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
                        $ipdat = @json_decode(file_get_contents("http://www.geoplugin.net/json.gp?ip=" . $vis_ip));

                        /*
							echo 'Country Name: ' . $ipdat->geoplugin_countryName . "\n";
							echo 'Country Code: ' . $ipdat->geoplugin_countryCode . "\n";
							echo 'City Name: ' . $ipdat->geoplugin_city . "\n";
							echo 'Continent Name: ' . $ipdat->geoplugin_continentName . "\n";
							echo 'Latitude: ' . $ipdat->geoplugin_latitude . "\n";
							echo 'Longitude: ' . $ipdat->geoplugin_longitude . "\n";
							echo 'Currency Symbol: ' . $ipdat->geoplugin_currencySymbol . "\n";
							echo 'Currency Code: ' . $ipdat->geoplugin_currencyCode . "\n";
							echo 'Timezone: ' . $ipdat->geoplugin_timezone;
						*/
                        ?>
                        <div class="form-group">
                            <label for="" class="col-sm-2 control-label">Country*</label>
                            <div class="col-sm-10">
                                <select name="country" class="form-control" required>
                                    <?php if ($ipdat->geoplugin_countryName==""){ ?>
                                        <option value="">Select a country&hellip;</option>
                                    <?php } else{ ?>
                                        <option value="<?php echo $ipdat->geoplugin_countryName; ?>" selected="selected"><?php echo $ipdat->geoplugin_countryName; ?></option>
                                    <?php } ?>
                                    <option value="KE" selected='selected'>Kenya</option>
                                </select>
                            </div>
                        </div>

                        <div class="form-group">
                            <label for="" class="col-sm-2 control-label">District *</label>
                            <div class="col-sm-10">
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
                            <label for="" class="col-sm-2 control-label">Comment</label>
                            <div class="col-sm-10">
                                <textarea name="comment" class="form-control" rows="2" cols="80"></textarea>
                            </div>
                        </div>

                        <hr>
                        <div class="panel-body bg-gray text-bold">&nbsp;EMPLOYEE LOGIN INFORMATION</div>
                        <hr>

                        <div class="form-group">
                            <label for="" class="col-sm-2 control-label">Username*</label>
                            <div class="col-sm-10">
                                <input name="username" type="text" class="form-control" placeholder="Username" required>
                            </div>
                        </div>

                        <div class="form-group">
                            <label for="" class="col-sm-2 control-label">Password</label>
                            <div class="col-sm-10">
                                <input name="password" type="password" id="userPassword" class="form-control" placeholder="Password"
                                       required>
                            </div>
                        </div>

                        <div class="form-group">
                            <label for="" class="col-sm-2 control-label">Confirm Password</label>
                            <div class="col-sm-10">
                                <input name="cpassword" type="password" id="userRepeatPassword" class="form-control"
                                       placeholder="Confirm Password" required>
                            </div>
                        </div>

                    </div>

                    <div align="center">
                        <div class="box-footer">
                            <button type="reset" class="btn btn-primary btn-flat"><i class="fa fa-times">&nbsp;Reset</i>
                            </button>
                            <button name="emp" type="submit" class="btn btn-success btn-flat"><i class="fa fa-save">&nbsp;Save</i>
                            </button>

                        </div>
                    </div>

                </form>

            </div>
        </div>
    </div>
</div>
<script>
    var pass1 = document.getElementById('userPassword');
    var pass2 = document.getElementById('userRepeatPassword');
    function validatePassword(){
        if (pass2.value == pass1.value) {
            pass2.setCustomValidity('');
        } else {
            pass2.setCustomValidity('Both passwords do not match');
        }
    }
    pass1.addEventListener('change', validatePassword);
    pass2.addEventListener('keyup', validatePassword);
</script>