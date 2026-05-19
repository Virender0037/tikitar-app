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

    <h3 class="title-1 mb-3">My Meeting</h3>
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
  <table class="reporttable">
      <tr>
        <th>Rank</th>
        <th>Employee Name</th>
        <th>Meeting Date</th>
        <th>Comments</th>
      </tr>
      <tr>
        <td>1</td>
        <td>Pratik Patel</td>
        <td>20/02/2025</td>
        <td><a href="#"><span class="material-symbols-outlined">chat</span></a></td>
      </tr>
      <tr>
        <td>2</td>
        <td>Gopal Das</td>
        <td>20/02/2025</td>
        <td><a href="#"><span class="material-symbols-outlined">chat</span></a></td>
      </tr>
      <tr>
        <td>3</td>
        <td>Satish Kaushik</td>
        <td>20/02/2025</td>
        <td><a href="#"><span class="material-symbols-outlined">chat</span></a></td>
      </tr>
      <tr>
        <td>4</td>
        <td>Vishal Shah</td>
        <td>20/02/2025</td>
        <td><a href="#"><span class="material-symbols-outlined">chat</span></a></td>
      </tr>
      <tr>
        <td>5</td>
        <td>Hardeep Desai</td>
        <td>20/02/2025</td>
        <td><a href="#"><span class="material-symbols-outlined">chat</span></a></td>
      </tr>
      <tr>
        <td>6</td>
        <td>Sundar Patel</td>
        <td>20/02/2025</td>
        <td><a href="#"><span class="material-symbols-outlined">chat</span></a></td>
      </tr>
    </table>
  </div>

    

    </div>

    <footer>
      <?php include "./__include/footer.php"; ?>
    </footer>



  </main>

  <?php include "./__include/script.php"; ?>






</body>

</html>