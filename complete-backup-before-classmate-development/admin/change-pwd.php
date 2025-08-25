<?php  
 include 'header.php'; 
 include 'sidebar.php'; 
 ?>


    <div id="wrapper" class="wrapper">
        <div class="row container-min-full-height align-items-center">
            <div class="col-10 ml-sm-auto col-sm-6 col-md-4 ml-md-auto login-center login-center-mini mx-auto">
                
                <!-- /.navbar-header -->
                <form class="form-material">
                    <p class="text-center text-muted">Enter your email address and we'll send you an email with instructions to reset your password.</p>
                    <div class="form-group no-gutters">
                        <input type="Password" placeholder="johndoe@site.com" class="form-control form-control-line" name="example-email" id="example-email">
                        <label for="username" class="col-md-12 mb-1">Current Password</label>
                    </div>
					<div class="form-group no-gutters">
                        <input type="Password" placeholder="johndoe@site.com" class="form-control form-control-line" name="example-email" id="example-email">
                        <label for="username" class="col-md-12 mb-1">New Password</label>
                    </div>
					<div class="form-group no-gutters">
                        <input type="Password" placeholder="johndoe@site.com" class="form-control form-control-line" name="example-email" id="example-email">
                        <label for="username" class="col-md-12 mb-1">Confirm New Password</label>
                    </div>
                    <div class="form-group mb-5">
                        <button class="btn btn-block btn-lg btn-primary text-uppercase fs-12 fw-600" type="button">Submit</button>
                    </div>
                </form>
                <!-- /.form-material -->
      <!--      <footer class="col-sm-12 text-center">
                    <hr>
                    <p>Back to <a href="index.php" class="text-primary m-l-5"><b>Dashboard</b></a>
                    </p>
                </footer> -->
            </div>
            <!-- /.login-right -->
        </div>
        <!-- /.row -->
    </div>
	<?php  include 'footer.php'; ?>
    <!-- /.body-container -->
    <!-- Scripts -->
 