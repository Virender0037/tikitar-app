<!doctype html>
<html lang="en">



<head>
  <?php include "./__include/header.php"; ?>

  <style>
   

  </style>
</head>

<body>

  <main>

    <header>
      <nav class="navbar navbar-expand-lg  ">
        <div class="container-fluid">
          <?php include "./__include/navbar-logo.php"; ?>
          <?php include "./__include/navbar-profile.php"; ?>
        </div>
      </nav>
    </header>

    <div class="app-content">

    <h3 class="title-1 mb-3">My Companies</h3>
      <div class="row" style="margin-top: 30px; width:100%">
        <div class="col-6">
          <img style="width: 100%; " class="w-full" src="assets/img/speedometer1.jpg" alt="">
          <div class="cmtm">
            <span>
              50/100
            </span>
            Current Month Target
          </div>
        </div>
        <div class="col-6">
          <img style="width: 100%; " class="w-full" src="assets/img/speedometer2.jpg" alt="">
          <div class="cmtm">
            <span>
              25/100
            </span>
            Current Month Meetings
          </div>
        </div>

      </div>

  


  <div class='section2 d-none'>
    <p class='section2__text'>Bonus Metric <span class='section2__text--bold'>1 Day</span> </p>
    <div class='section2__progressBarContainer'>
      <div class='section2__progressBar'>
        <div class='section2__progressBarRect'>
          <span class='section2__progressBarCircle'></span>
        </div>
      </div>
      <span class='section2__progressBarPoint section2__progressBarPoint--start'>0 Day</span>
      <span class='section2__progressBarPoint section2__progressBarPoint--end'>7 Day</span>
    </div>
   
  </div>

  <img style="width:90%; margin-top: 20px;" src="assets/img/bonus.png" alt="">

  <div class="container-app">
  <table class="reporttable companies" >
      <tr>
        <th>Rank</th>
        <th>Employee Name</th>
        <th>Contact Person</th>
        <th>View</th>
        
      </tr>
      <tr>
        <td>1</td>
        <td>Pratik Patel</td>
        <td>Ramesh</td>
        <td><a class="popup-link" href="#viewcompanydetails"><span class="material-symbols-outlined">visibility</span></a></td>
      </tr>
      <tr>
        <td>2</td>
        <td>Gopal Das</td>
        <td>Sameer</td>
        <td><a class="popup-link" href="#viewcompanydetails"><span class="material-symbols-outlined">visibility</span></a></td>
      </tr>
      <tr>
        <td>3</td>
        <td>Satish Kaushik</td>
        <td>Gopal Das</td>
        <td><a class="popup-link" href="#viewcompanydetails"><span class="material-symbols-outlined">visibility</span></a></td>
      </tr>
      <tr>
        <td>4</td>
        <td>Vishal Shah</td>
        <td>Umang Singh</td>
        <td><a class="popup-link" href="#viewcompanydetails"><span class="material-symbols-outlined">visibility</span></a></td>
      </tr>
      <tr>
        <td>5</td>
        <td>Hardeep Desai</td>
        <td>Name</td>
        <td><a class="popup-link" href="#viewcompanydetails"><span class="material-symbols-outlined">visibility</span></a></td>
      </tr>
      <tr>
        <td>6</td>
        <td>Sundar Patel</td>
        <td>Name</td>
        <td><a class="popup-link" href="#viewcompanydetails"><span class="material-symbols-outlined">visibility</span></a></td>
      </tr>
      <tr>
        <td>7</td>
        <td>Rakesh Patel</td>
        <td>Name</td>
        <td><a class="popup-link" href="#viewcompanydetails"><span class="material-symbols-outlined">visibility</span></a></td>
      </tr>
    </table>

    


    <div class="add-company" >
    <a class="addcomp popup-link" href="#addcomponydetails" data-bs-toggle="tooltip" title="Add New Company"><span class="material-symbols-outlined">
                        add_circle
                        </span></a>
                     
                    

    </div>
  </div>

    

    </div>

    <footer>
      <?php include "./__include/footer.php"; ?>
    </footer>



  </main>

  <?php include "./__include/script.php"; ?>

  <div id="viewcompanydetails" class="white-popup mfp-hide">
   
    <div class="componynamewrapper">
      <h5>Company Name</h5>

      <h6>Contact Person</h6>
      <div class="componytablewrapper">
      <table class="componytable ">
        <tr>
          <td>Name</td>
          <td>Phone</td>
          <td>Email</td>
          <td>Job title</td>
          <td>City</td>
        </tr>
        <tr>
          <td>Ramesh Shah</td>
          <td>+91 9898989898</td>
          <td>ramesh.shah@compa</td>
          <td>Lorem </td>
          <td>Lorem</td>
        </tr>
        <tr>
          <td>Ramesh Shah</td>
          <td>+91 9898989898</td>
          <td>ramesh.shah@compa</td>
          <td>Lorem </td>
          <td>Lorem</td>
        </tr>
        <tr>
          <td>Ramesh Shah</td>
          <td>+91 9898989898</td>
          <td>ramesh.shah@compa</td>
          <td>Lorem </td>
          <td>Lorem</td>
        </tr>
        <tr>
          <td>Ramesh Shah</td>
          <td>+91 9898989898</td>
          <td>ramesh.shah@compa</td>
          <td>Lorem </td>
          <td>Lorem</td>
        </tr>
      </table>
      </div>
     
    </div>


</div>


        <div id="addcomponydetails" class="white-popup mfp-hide">
        <div class="addcomponydetails">
          <h4>Add Company</h4>
            
            <form action="" class="form-inline">

<div class="row g-3  align-items-center mbf2">
    <div class="col-5">
      <label for="company" class="col-form-label">Company:  </label>
    </div>
    <div class="col-7">
      <input type="text" id="company" class="form-control"  value="XYZ Pvt Ltd.">
    </div>
  </div>
  <div class="row g-3  align-items-center mbf2">
    <div class="col-5">
      <label for="city" class="col-form-label">City:  </label>
    </div>
    <div class="col-7">
      <input type="text" id="city" class="form-control"  value="Mumbai">
    </div>
  </div>
  <div class="row g-3  align-items-center mbf2">
    <div class="col-5">
      <label for="zip" class="col-form-label">ZIP:  </label>
    </div>
    <div class="col-7">
      <input type="text" id="zip" class="form-control"  value="400078">
    </div>
  </div>
  <div class="row g-3  align-items-center mbf2">
    <div class="col-5">
      <label for="state" class="col-form-label">State:  </label>
    </div>
    <div class="col-7">
      <input type="text" id="state" class="form-control"  value="Maharashtra">
    </div>
  </div>

<p class="contact-person">Contact Person</p>

<div class="row g-3  align-items-center mbf2">
    <div class="col-5">
      <label for="fullname" class="col-form-label">Full Name:  </label>
    </div>
    <div class="col-7">
      <input type="text" id="fullname" class="form-control"  value="Hardik">
    </div>
  </div>
<div class="row g-3  align-items-center mbf2">
    <div class="col-5">
      <label for="mobile" class="col-form-label">Mobile:  </label>
    </div>
    <div class="col-7">
      <input type="text" id="mobile" class="form-control"  value="9878975749">
    </div>
  </div>
<div class="row g-3  align-items-center mbf2">
    <div class="col-5">
      <label for="whatsappnumber" class="col-form-label">WhatsApp:  </label>
    </div>
    <div class="col-7">
      <input type="text" id="whatsappnumber" class="form-control"  value="9878975749">
    </div>
  </div>
<div class="row g-3  align-items-center mbf2">
    <div class="col-5">
      <label for="email" class="col-form-label">Email:  </label>
    </div>
    <div class="col-7">
      <input type="email" id="email" class="form-control"  value="hardik@tikitar.com">
    </div>
  </div>
<div class="row g-3  align-items-center mbf2">
    <div class="col-5">
      <label for="jobtitle" class="col-form-label">Job title:  </label>
    </div>
    <div class="col-7">
      <input type="text" id="jobtitle" class="form-control"  value="CEO">
    </div>
  </div>

<div class="d-flex justify-content-center">

<button type="submit" class="btn btn-primary savecomdetails">Save</button>
</div>

 



</form>
        </div>
</div>




<script>

var tooltipTriggerList = [].slice.call(document.querySelectorAll('[data-bs-toggle="tooltip"]'))
var tooltipList = tooltipTriggerList.map(function (tooltipTriggerEl) {
  return new bootstrap.Tooltip(tooltipTriggerEl)
})
</script>


</body>

</html>