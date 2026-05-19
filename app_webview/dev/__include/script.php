 <!-- Modal -->
 <div class="modal fade" id="location" tabindex="-1" >
                <div class="modal-dialog ">
                  <div class="modal-content">
                   
                    <div class="modal-body">
                     <div class="location-alert">
                      Please Enable Location and allow access 
                      all the time to add meeting.
                     </div>  
                     <div class="location-setting">Settings > Location > App Permission</div>
                    </div>
                    
                  </div>
                  <span class="box"></span>
                </div>
              </div>

 <!-- Option 1: Bootstrap Bundle with Popper -->
 <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.0.2/dist/js/bootstrap.bundle.min.js" integrity="sha384-MrcW6ZMFYlzcLA8Nl+NtUVF0sA7MsXsP1UyJoMp4YLEuNSfAP+JcXn/tWtIaxVXM" crossorigin="anonymous"></script>
    <script src="https://cdnjs.cloudflare.com/ajax/libs/jquery/3.7.1/jquery.min.js" integrity="sha512-v2CJ7UaYy4JwqLDIrZUI/4hqeoQieOmAZNXBeQyjo21dadnwR+8ZaIJVT8EE2iyI61OV8e6M8PP2/4hpQINQ/g==" crossorigin="anonymous" referrerpolicy="no-referrer"></script>
    <script src="https://cdnjs.cloudflare.com/ajax/libs/magnific-popup.js/1.2.0/jquery.magnific-popup.min.js" integrity="sha512-fCRpXk4VumjVNtE0j+OyOqzPxF1eZwacU3kN3SsznRPWHgMTSSo7INc8aY03KQDBWztuMo5KjKzCFXI/a5rVYQ==" crossorigin="anonymous" referrerpolicy="no-referrer"></script>

    <script>
      $('.popup-link').magnificPopup({
        type:'inline',
        midClick: true 
      });

</script>

    <script>
    function updateGauge(value) {
    const needle = document.getElementById("needle");
    const progressArc = document.getElementById("progress-arc");

    if (!needle || !progressArc) return;

    // Convert value (0-100) to angle (-90° to 90°) with 0% at center (0°)
    let angle = (value / 170) * 180 - 90;

    // Animate needle
    needle.style.transition = "transform 1s ease-in-out";
    needle.setAttribute("transform", `rotate(${angle},0,0)`);

    // Animate progress arc
    let circumference = 2 * Math.PI * 90; // 90 is the radius
    let progressLength = (value / 170) * circumference;

    progressArc.style.transition = "stroke-dasharray 1s ease-in-out, stroke-dashoffset 1s ease-in-out";
    progressArc.setAttribute("stroke-dasharray", `${progressLength}, ${circumference}`);
    progressArc.setAttribute("stroke-dashoffset", "0");
}

// Set default position to 0% (middle)
document.addEventListener("DOMContentLoaded", () => updateGauge(0));

// Move needle & progress arc to 90 after 2 seconds
setTimeout(() => updateGauge(90), 2000);
  </script>














    
    