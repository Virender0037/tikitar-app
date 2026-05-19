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
               
              <h3 class="title-1 mb-3">Add Meeting</h3>
              <form action="">

                <div class="mb-3 d-flex align-items-center gap-2" >
                 
                  <select class="form-select"  placeholder="Company Name">
                    <option selected>Company Name</option>
                    <option value="1">Tikitar</option>
                    <option value="2">Tikitarshell</option>
                    <option value="3">Tikidan</option>
                  </select> 
                 
                    <a class="addmore" href="#">
                      <span class="material-symbols-outlined">
                        add_circle
                        </span>
                    </a>
                
                 

                </div>
                <div class="mb-3 d-flex align-items-center gap-2" >
                 
                  <select class="form-select"   placeholder="Contact Person">
                    <option selected>Contact Person</option>
                    <option value="1">Tikitar</option>
                    <option value="2">Tikitarshell</option>
                    <option value="3">Tikidan</option>
                  </select>
                  <a class="addmore" href="#">
                    <span class="material-symbols-outlined">
                      add_circle
                      </span>
                  </a>

                </div>


                <div class="mb-3">
                 
                  <input type="text" class="form-control"  placeholder="Contact Person Mobile">
                </div>
                <div class="mb-3">
                 
                  <input type="email" class="form-control"   placeholder="Contact Person Email">
                </div>
                <div class="mb-3">
                
                  <textarea class="form-control" id="exampleFormControlTextarea1" rows="3" placeholder="Comments"></textarea>
                </div>
                <div class="mb-3 d-flex justify-content-around">
                  <span>Visited</span>
                 <div class="form-check form-check-inline">
                  <input class="form-check-input" type="radio" name="inlineRadioOptions" id="site" value="site" checked>
                  <label class="form-check-label" for="site">Site</label>
                </div>

                <div class="form-check form-check-inline">
                  <input class="form-check-input" type="radio" name="inlineRadioOptions" id="office" value="office">
                  <label class="form-check-label" for="office">Office</label>
                </div>
                 
                </div>
                <div class="mb-3 uploadfilewrapper">
                  <a href="#" class="d-flex gap-2 align-items-center justify-content-center">
                    <img src="assets/img/upload.svg" alt=""><span class="scanfile">Scan/Upload Visiting Card</span>
                  </a>
                </div>

                <div class="d-flex justify-content-center">

                  <button type="submit" class="btn btn-primary">Submit</button>
              </div>

              </form>
                
            </div>

            <footer>
              <?php   include "./__include/footer.php"; ?>
            </footer>

           

        </main>

        <?php  include "./__include/script.php"; ?>

   



    
  </body>
</html>