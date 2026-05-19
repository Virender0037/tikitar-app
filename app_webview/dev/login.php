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
                    
                    </div>
                  </nav>
           </header>
            <div class="app-content">
                <div>

                    <img src="assets/img/tikitar-logo.svg" alt="">
                </div>
                <form>
                    <div class="mb-3">
                      <label for="exampleInputEmail1" class="form-label">Login Email</label>
                      <input type="email" class="form-control" id="exampleInputEmail1" aria-describedby="emailHelp">
                      
                    </div>
                    <div class="mb-3">
                      <label for="exampleInputPassword1" class="form-label">Password</label>
                      <input type="password" class="form-control" id="exampleInputPassword1">
                      <div id="emailHelp" class="form-text  forgot-password" >Forgot Password.</div>
                    </div>
                    
                    <div class="d-flex justify-content-center">

                        <button type="submit" class="btn btn-primary mt-5">Login</button>
                    </div>
                  </form>
                
            </div>

           

        </main>

        <?php  include "./__include/script.php"; ?>

   



    
  </body>
</html>