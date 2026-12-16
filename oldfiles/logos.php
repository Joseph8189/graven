    <?php
                //include("emailfunc.php");
                if (isset($_POST['submit'])) {
                    $username = mysqli_real_escape_string($link, $_POST['username']);
                    $pass = mysqli_real_escape_string($link, $_POST['pass']);
                    $encrypt = base64_encode($pass);
                    //$encryptedpass = md5($pass);

                    //$query = mysqli_query($link, "SELECT * FROM user WHERE '$username' IN(email, username) AND password = '$encrypt'") or die(mysqli_error($link));
                    // $row = mysqli_fetch_array($query);SELECT Total FROM twallet WHERE tid = '$tid'
				    //$query = mysqli_query($link, "SELECT * FROM user WHERE username='$username'") or die(mysqli_error($link));
					//$row1 = mysqli_fetch_array($query);
				    //$passphrase = $row1['password'];
				    $query = mysqli_query($link, "SELECT * FROM user WHERE '$username' IN(email, username) AND password = '$encrypt'") or die(mysqli_error($link));
                    $numberOfRows = mysqli_num_rows($query);
					echo $numberOfRows.'<br/>';
                    if ($numberOfRows == 0) {
                        echo '<hr>';
                        echo '<div class="alert alert-danger">Invalid Username or Password</div>';
                        echo '<hr>';
                    } else {
                    //$sql = mysqli_query($link,"UPDATE user SET Signal='On' WHERE Email = '$email'") or die(mysqli_error($link));
                        echo '<hr>';
                        echo '<div class="alert alert-success">You have Successfully Login</div>';
                        $_SESSION['tid'] = $row['id'];
                        $_SESSION['branch'] = $row['branch'];
                        echo "<script>window.location='loader.php?tid=" . $_SESSION['tid'] . "';</script>";
                    }
                }

    ?>