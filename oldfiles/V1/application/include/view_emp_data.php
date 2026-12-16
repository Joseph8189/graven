<div class="box">

    <div class="box-body">
        <div class="panel panel-success">
            <div class="panel-heading">
                <h3 class="panel-title"><i class="fa fa-user"></i> View Employee</h3>
            </div>
            <div class="box-body">

                <?php
                if (count($_POST) > 0) {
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
                    } else {
                        $location = "";
                    }
                    $password=base64_encode($_POST['password']);

                    $update = mysqli_query($link, "UPDATE user set name='" . $_POST['name'] . "', email='" . $_POST['email'] . "' , gender='" . $_POST['gender'] . "',
								phone='" . $_POST['phone'] . "', password='$password', addr1='" . $_POST['addr1'] . "',  image='" . $location . "'  , comment='" . $_POST['comment'] . "' , id_number='" . $_POST['id_number'] . "',
								username='" . $_POST['username'] . "' WHERE userid='" . $_POST['userid'] . "'")
                    or die (mysqli_error($link));
                    if (!$update) {
                        echo '<div class="alert alert-info" >
													 <a href = "#" class = "close" data-dismiss= "alert"> &times;</a>
													 Updated Employee Successfully!&nbsp; &nbsp;&nbsp;
													 </div>';
                    } else {
                        echo '<div class="alert alert-success" >
													 <a href = "#" class = "close" data-dismiss= "alert"> &times;</a>
													 Updated Employee Successfully!&nbsp; &nbsp;&nbsp;
													 </div>';
                    }
                }
                ?>

                <?php
                $id = $_GET['id'];
                $select = mysqli_query($link, "SELECT * FROM user WHERE userid = '$id'") or die (mysqli_error($link));
                while ($rows = mysqli_fetch_array($select)) {
                ?>

                    <form class="form-horizontal" method="post" enctype="multipart/form-data" action=" ">

                        <div class="box-body">
                            <div class="form-group">
                                <label for="" class="col-sm-2 control-label">User Image</label>
                                <div class="col-sm-10">
                                    <input type='file' name="image" onChange="readURL(this);"/>
                                    <img id="blah" class="img-circle" src="../<?php echo $rows['image']; ?>"
                                         alt="Image Here" height="120" width="120"/>
                                </div>
                            </div>
                            <input name="userid" type="hidden" class="form-control"
                                   value="<?php echo $rows['userid']; ?>">

                            <div class="form-group">
                                <label for="" class="col-sm-2 control-label">Full Name</label>
                                <div class="col-sm-10">
                                    <input name="name" type="text" class="form-control"
                                           value="<?php echo $rows['name']; ?>" required>
                                </div>
                            </div>


                            <div class="form-group">
                                <label for="" class="col-sm-2 control-label">Email</label>
                                <div class="col-sm-10">
                                    <input type="email" name="email" type="text" class="form-control"
                                           value="<?php echo $rows['email']; ?>" required>
                                </div>
                            </div>

                            <div class="form-group">
                                <label for="" class="col-sm-2 control-label">Mobile Number</label>
                                <div class="col-sm-10">
                                    <input name="phone" type="text" class="form-control"
                                           value="<?php echo $rows['phone']; ?>" required>
                                </div>
                            </div>

                            <div class="form-group">
                                <label for=""
                                       class="col-sm-2 control-label">Gender*</label>
                                <div class="col-sm-10">
                                    <select name="gender" class="form-control" required>
                                        <option value="">Select</option>
                                        <option <?php if ($rows['gender'] == "Male") {
                                            echo "selected";
                                        } ?>>Male
                                        </option>
                                        <option <?php if ($rows['gender'] == "Female") {
                                            echo "selected";
                                        } ?>>Female
                                        </option>
                                    </select>
                                </div>
                            </div>
                            <div class="form-group">
                                <label for="" class="col-sm-2 control-label">ID Mumber</label>
                                <div class="col-sm-10">
                                    <input name="id_number" type="text" class="form-control"
                                           value="<?php echo $rows['id_number']; ?>" required>
                                </div>
                            </div>

                            <div class="form-group">
                                <label for="" class="col-sm-2 control-label">Physical Address </label>
                                <div class="col-sm-10">
                                    <textarea name="addr1" class="form-control" rows="2" cols="80"
                                              required><?php echo $rows['addr1']; ?></textarea>
                                </div>
                            </div>

                            <div class="form-group">
                                <label for="" class="col-sm-2 control-label">Postal Address </label>
                                <div class="col-sm-10">
                                    <textarea name="addr2" class="form-control" rows="2" cols="80"
                                              required><?php echo $rows['addr2']; ?></textarea>
                                </div>
                            </div>

                            <div class="form-group">
                                <label for="" class="col-sm-2 control-label">Country</label>
                                <div class="col-sm-10">
                                    <select name="country" class="form-control" required>
                                        <option value="">Select a country&hellip;</option>
                                        <option value="KE" selected='selected'>Kenya</option>
                                    </select>
                                </div>
                            </div>


                            <div class="form-group">
                                <label for="" class="col-sm-2 control-label">Comment</label>
                                <div class="col-sm-10">
                                    <textarea name="comment" class="form-control" rows="2" cols="80"
                                              readonly><?php echo $rows['comment']; ?></textarea>
                                </div>
                            </div>

                            <hr>
                            <div class="panel-body bg-gray text-bold">&nbsp;EMPLOYEE LOGIN INFORMATION</div>
                            <hr>
                            <div class="form-group">
                                <label for="" class="col-sm-2 control-label">Username</label>
                                <div class="col-sm-10">
                                    <input name="username" type="text" class="form-control"
                                           value="<?php echo $rows['username']; ?>" required>
                                </div>
                            </div>

                            <div class="form-group">
                                <label for="" class="col-sm-2 control-label">Password</label>
                                <div class="col-sm-10">
                                    <input name="password" type="password" class="form-control"
                                           value="<?php echo base64_decode($rows['password']); ?>" required>
                                </div>
                            </div>

                        </div>

                        <div align="right">
                            <div class="box-footer">
                                <button type="reset" class="btn btn-primary btn-flat"><i
                                            class="fa fa-times">&nbsp;Reset</i></button>
                                <button name="emp" type="submit" class="btn btn-success btn-flat"><i class="fa fa-save">&nbsp;Save</i>
                                </button>

                            </div>
                        </div>

                    </form>
                <?php } ?>

            </div>
        </div>
    </div>
</div>
