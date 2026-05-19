<!doctype html>
<html lang="en">



  <head>
      <?php  include "./__include/header.php"; ?>
  </head>
  <body>
   
        <main>

        <header>
            <nav class="navbar navbar-expand-lg  ">
                    <div class="container-fluid">
                    <?php  include "./__include/navbar-logo.php"; ?>
                    <?php  include "./__include/navbar-profile.php"; ?>
                    </div>
                  </nav>
           </header>
           
            <div class="app-content">
               
              <h3 class="title-1 mb-3">My Profile</h3>
              <div class="container-app">
              <form action="" class="form-inline">

              <div class="row g-3  align-items-center mbf2">
                  <div class="col-4">
                    <label for="firstName" class="col-form-label">First Name: </label>
                  </div>
                  <div class="col-8">
                    <input type="text" id="firstName" class="form-control"  value="Hardik">
                  </div>
                 
                </div>
              <div class="row g-3 align-items-center mbf2">
                  <div class="col-4">
                    <label for="lastName" class="col-form-label">Last Name:  </label>
                  </div>
                  <div class="col-8">
                    <input type="text" id="lastName" class="form-control"  value="Shah">
                  </div>
                 
                </div>

                <div class="row g-3 align-items-center mbf2">
                  <div class="col-4">
                    <label for="mobile" class="col-form-label">Mobile: </label>
                  </div>
                  <div class="col-8">
                    <input type="text" id="mobile" class="form-control"  value="9878975749">
                  </div>
                 
                </div>

                <div class="row g-3 align-items-center mbf2">
                  <div class="col-4">
                    <label for="whatsappnumber" class="col-form-label">WhatsApp: </label>
                  </div>
                  <div class="col-8">
                    <input type="text" id="whatsappnumber" class="form-control"  value="9878975749">
                  </div>
                 
                </div>

                <div class="row g-3 align-items-center mbf2">
                  <div class="col-4">
                    <label for="email" class="col-form-label">Email: </label>
                  </div>
                  <div class="col-8">
                    <input type="text" id="email" class="form-control"  value="hardik@tikitar.com">
                  </div>
                 
                </div>

                <div class="row g-3 align-items-center mbf2">
                  <div class="col-4">
                    <label for="jobtitle" class="col-form-label">Job title: </label>
                  </div>
                  <div class="col-8">
                    <input type="text" id="jobtitle" class="form-control"  value="CEO">
                  </div>
                 
                </div>

                <div class="row g-3 align-items-center mbf2">
                  <div class="col-4">
                    <label for="address" class="col-form-label">Street address: </label>
                  </div>
                  <div class="col-8">
                    <textarea   id="address" class="form-control"  placeholder="Tiki Tar Estate, Village Road, 
Bhandup West" row="3"></textarea>
                   
                  </div>
                 
                </div>

                <div class="row g-3 align-items-center mbf2">
                  <div class="col-4">
                    <label for="city" class="col-form-label">City: </label>
                  </div>
                  <div class="col-8">
                    <input type="text" id="city" class="form-control"  value="Mumbai">
                  </div>
                 
                </div>

                <div class="row g-3 align-items-center mbf2">
                  <div class="col-4">
                    <label for="zip" class="col-form-label">ZIP: </label>
                  </div>
                  <div class="col-8">
                    <input type="text" id="zip" class="form-control"  value="400078">
                  </div>
                 
                </div>

                <div class="row g-3 align-items-center mbf2">
                  <div class="col-4">
                    <label for="state" class="col-form-label">State: </label>
                  </div>
                  <div class="col-8">
                    <input type="text" id="state" class="form-control"  value="Maharashtra">
                  </div>
                 
                </div>

              </form>

              <div class="d-flex justify-content-center gap-5 viewcard ">
                
                 <a href="#viewqrcode" class="popup-link"> <div class="card">
                  <div class="card-body"> 
                    <div class="card-box">
                    <h6 class="card-subtitle  "> View My vCard</h6>
                    <span class="material-symbols-outlined qrcode">qr_code_2</span>
                    </div>
                  </div>
                  </div>
                  </a>
                  <a href="#resetpassword" class="popup-link">
                  <div class="card">
                  <div class="card-body"> 
                    <div class="card-box">
                    <h6 class="card-subtitle  ">Change Password</h6>
                    <span class="material-symbols-outlined lockreset">lock_reset</span>
                    </div>
                  </div>
                  </div>
                  </a>
                
              </div>
              </div>
            </div>

            <footer>
              <?php   include "./__include/footer.php"; ?>
            </footer>

           

        </main>

        <?php  include "./__include/script.php"; ?>

        <div id="viewqrcode" class="white-popup mfp-hide">
 <img style="width:100%" src="assets/img/qrcode.svg" alt="">
</div>


        <div id="resetpassword" class="white-popup mfp-hide">
        <div class="resetpassword">
            <h4>Reset Password</h4>
            <form action="" class="form-inline">

<div class="row g-3  align-items-center mbf2">
    <div class="col-5">
      <label for="currentpassword: " class="col-form-label">Current Password:  </label>
    </div>
    <div class="col-7 positionrel">
      <input type="password" id="currentpassword" class="form-control"  value="Hardik">
      <div toggle="#currentpassword" class="viewpassicon fa-eye field-icon toggle-password">
      <span class="material-symbols-outlined op1">visibility</span>
      <span class="material-symbols-outlined op2">visibility_off</span>
      </div>
      
    </div>
   
  </div>
  <div class="row g-3  align-items-center mbf2">
    <div class="col-5">
      <label for="newpassword: " class="col-form-label">New Password:  </label>
    </div>
    <div class="col-7 positionrel">
      <input type="password" id="newpassword" class="form-control"  value="Hardikshah">
      <div toggle="#newpassword" class="viewpassicon fa-eye field-icon toggle-password">
      <span class="material-symbols-outlined op1">visibility</span>
      <span class="material-symbols-outlined op2">visibility_off</span>
      </div>
    </div>
   
  </div>

  <div class="row g-3  align-items-center mbf2">
    <div class="col-5">
      <label for="retypepassword: " class="col-form-label">Retype Password:  </label>
    </div>
    <div class="col-7 positionrel">
      <input type="password" id="retypepassword" class="form-control"  value="Hardikshah">
      <div toggle="#retypepassword" class="viewpassicon fa-eye field-icon toggle-password">
      <span class="material-symbols-outlined op1">visibility</span>
      <span class="material-symbols-outlined op2">visibility_off</span>
      </div>
    </div>
   
  </div>

 

  <div class="alert alert-warning passwordnotmatch" role="alert">
  Password did not match
</div>
<div class="d-flex justify-content-center">

<button type="submit" class="btn btn-primary text-uppercase">Confirm</button>
</div>

 



</form>
        </div>
</div>


<script>
  $(".toggle-password").click(function() {

$(this).toggleClass("fa-eye fa-eye-slash");
var input = $($(this).attr("toggle"));
if (input.attr("type") == "password") {
  input.attr("type", "text");
} else {
  input.attr("type", "password");
}
});
</script>
    
  </body>
</html>