<?php
session_start();
require_once __DIR__ . '/config.php';
header("Cache-Control: no-cache, no-store, must-revalidate"); // HTTP 1.1.
header("Pragma: no-cache"); // HTTP 1.0.
header("Expires: 0"); // Proxies.
if (!isset($_SESSION['user_id'])) {
    header("Location: index.php");
    exit;
}
?>


<!DOCTYPE html>
<html>
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>RFID Transactions</title>
    <script src="https://code.jquery.com/jquery-3.6.0.min.js"></script>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <link href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.css" rel="stylesheet">
    <link href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0/css/all.min.css" rel="stylesheet">
    <style>
        body {
            min-height: 100vh;
            background: radial-gradient(1200px 600px at 10% 10%, rgba(13,110,253,0.10) 0%, rgba(13,110,253,0) 60%),
                        radial-gradient(1200px 600px at 90% 20%, rgba(16,185,129,0.08) 0%, rgba(16,185,129,0) 60%),
                        linear-gradient(180deg, #f7fafc 0%, #eef2f7 100%);
        }
        .scan-card {
            max-width: 680px;
            margin: 0 auto;
            border: 1px solid #e5e7eb;
            border-radius: 16px;
            background: #fff;
            box-shadow: 0 10px 30px rgba(2,6,23,0.08);
        }
        #rfid_input { opacity: 0; position: absolute; left: -9999px; }
        #student-photo {
            display: none;
            width: 220px; height: 220px;
            object-fit: cover; border-radius: 50%;
            border: 6px solid #fff; box-shadow: 0 8px 30px rgba(0,0,0,0.12);
        }
        .photo-ring { position: relative; }
        .photo-ring::after {
            content: ""; position: absolute; inset: -8px; border-radius: 50%;
            background: conic-gradient(from 180deg, #22c55e, #0ea5e9, #22c55e);
            filter: blur(14px); opacity: 0; transition: opacity .4s ease;
            z-index: 0;
        }
        .photo-ring.pulse::after { opacity: .45; }
        #student-name { display:none; font-size: 28px; font-weight: 800; color: #111827; }
        #birthday-msg {
            display: none;
            font-weight: 700;
            color: #b45309;
            background: linear-gradient(180deg, #fffbeb, #fff7ed);
            border: 1px solid #fde68a;
            border-radius: 10px;
            padding: .5rem .75rem;
        }
        .brand-badge {
            width: 48px; height: 48px;
            display: inline-flex; align-items: center; justify-content: center;
            border-radius: 12px; color: #fff; font-size: 1.25rem;
            background: linear-gradient(135deg, #0d6efd, #10b981);
            box-shadow: 0 8px 20px rgba(13,110,253,0.25);
        }
        .live-badge { letter-spacing: .08em; font-weight: 700; color: #64748b; }
        .muted-list { text-align: left; margin: 0 auto; max-width: 520px; color: #6b7280; }
        .muted-list li { margin-bottom: .25rem; }
        
        /* Professional styling for limit reached message */
        .limit-reached-message {
            background: linear-gradient(135deg, #fee2e2 0%, #fecaca 100%);
            border: 2px solid #f87171;
            border-radius: 12px;
            padding: 1rem 1.5rem;
            margin: 1rem 0;
            box-shadow: 0 4px 12px rgba(248, 113, 113, 0.15);
        }
        
        .limit-reached-message .icon {
            color: #dc2626;
            font-size: 1.5rem;
            margin-right: 0.75rem;
        }
        
        .limit-reached-message .title {
            color: #dc2626;
            font-weight: 700;
            font-size: 1.1rem;
            margin-bottom: 0.25rem;
        }
        
        .limit-reached-message .subtitle {
            color: #991b1b;
            font-size: 0.95rem;
            margin: 0;
        }
    </style>
</head>

<script>
  // This forces reload if user uses back button after logout
  if (window.performance && window.performance.navigation.type === window.performance.navigation.TYPE_BACK_FORWARD) {
    window.location.reload();
  }
</script>

<body>

    <?php include __DIR__ . '/navbar.php'; ?>

    <div class="container py-5">
        <div class="scan-card p-4 p-md-5 text-center">
            <div class="mb-2">
                <div class="text-uppercase live-badge small">Live Scanner</div>
                <h2 class="fw-bold mb-0">Tap your ID card</h2>
            </div>
            <p class="text-muted mb-3">Hold your card near the scanner. Your attendance will be recorded instantly.</p>
           

            <input type="text" id="rfid_input" autofocus>

            <div class="d-flex justify-content-center mb-3 photo-ring" id="photoRing">
                <img id="student-photo" src="" alt="Student Photo" aria-live="polite">
            </div>
            <div id="student-name" class="mb-1"></div>
            <div id="scan-info" class="mb-3" style="display:none;">
                <span id="scan-mode" class="badge rounded-pill bg-primary me-2">Time In</span>
                <span id="scan-time" class="fw-bold"></span>
                <span class="text-muted">•</span>
                <span id="scan-date" class="text-muted"></span>
            </div>
            <div class="d-flex justify-content-center">
                <div id="birthday-msg" class="d-none align-items-center gap-2">
                    <i class="bi bi-cake2"></i>
                    <span>Happy Birthday!</span>
                </div>
            </div>
            
            <!-- Professional limit reached message -->
            <div id="limit-reached-msg" class="limit-reached-message" style="display: none;">
                <div class="d-flex align-items-center">
                    <i class="bi bi-exclamation-triangle-fill icon"></i>
                    <div>
                        <div class="title">Daily Attendance Limit Reached</div>
                        <div class="subtitle">Please scan your card tomorrow for the next day's attendance</div>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <!-- Toast container -->
    <div class="position-fixed top-0 end-0 p-3" style="z-index: 1080">
        <div id="errorToast" class="toast align-items-center text-bg-danger border-0" role="alert" aria-live="assertive" aria-atomic="true">
            <div class="d-flex">
                <div class="toast-body"><i class="bi bi-exclamation-triangle-fill me-2"></i><span id="toastMessage">An error occurred</span></div>
                <button type="button" class="btn-close btn-close-white me-2 m-auto" data-bs-dismiss="toast" aria-label="Close"></button>
            </div>
        </div>
    </div>

    <!-- Hidden sounds -->
    <audio id="beep-sound" src="resources/beep.mp3" preload="auto"></audio>
    <audio id="birthday-sound" src="resources/birthday.mp3" preload="auto"></audio>
    
    <script>
    $(document).ready(function(){
        // Ensure birthday banner and limit message are hidden on initial load
        $("#birthday-msg").hide();
        $("#limit-reached-msg").hide();
        // Always focus the hidden RFID input
        $("#rfid_input").focus();

        // Keep focus if the user clicks anywhere
        $(document).on("click", function(){
            $("#rfid_input").focus();
        });

        var isProcessing = false; // Prevent duplicate submissions
        
        function submitRFID(rfid){
            if(!rfid || isProcessing) {
                console.log("RFID submission blocked - RFID:", rfid, "isProcessing:", isProcessing);
                return;
            }
            isProcessing = true;
            var requestTime = new Date().toISOString();
            console.log("Submitting RFID:", rfid, "at", requestTime);
            $.post("processrfid.php", {rfid: rfid}, function(data){
                console.log("Server Response:", data);
                if(data.status === "success"){
                    var beep = document.getElementById('beep-sound');
                    var birthday = document.getElementById('birthday-sound');
                    beep.currentTime = 0;
                    beep.play();
                    $("#student-photo").attr("src", data.picture).fadeIn();
                    $("#student-name").text(data.name).fadeIn();
                    // Determine mode/time from server, fallback to client time
                    var now = new Date();
                    var iso = data.timestamp || data.time || null; // server-side preferred
                    var mode = (data.mode || data.action || data.type || '').toString().toLowerCase();
                    var dateObj = iso ? new Date(iso) : now;
                    var timeStr = dateObj.toLocaleTimeString([], { hour: '2-digit', minute: '2-digit', second: '2-digit' });
                    var dateStr = dateObj.toLocaleDateString([], { year: 'numeric', month: 'long', day: 'numeric' });
                    var isOut = mode.includes('out');
                    var isIn = mode.includes('in');
                    var isLimitReached = mode.includes('limit_reached');
                    
                    if (isLimitReached) {
                        $("#scan-mode").text('Daily Limit Reached')
                            .removeClass('bg-primary bg-warning bg-success')
                            .addClass('bg-danger');
                        $("#scan-time").text('Please scan tomorrow');
                        $("#scan-date").text('Attendance complete for today');
                        $("#limit-reached-msg").fadeIn();
                    } else {
                        $("#scan-mode").text(isOut ? 'Time Out' : 'Time In')
                            .removeClass('bg-primary bg-warning bg-success bg-danger')
                            .addClass(isOut ? 'bg-warning' : 'bg-success');
                        $("#scan-time").text(timeStr);
                        $("#scan-date").text(dateStr);
                        $("#limit-reached-msg").hide();
                    }
                    $("#scan-info").fadeIn();
                    if (data.birthday) {
                        $("#birthday-msg").css('display','inline-flex').hide().fadeIn();
                        birthday.currentTime = 0;
                        birthday.play();
                    } else {
                        $("#birthday-msg").hide();
                        birthday.pause();
                        birthday.currentTime = 0;
                    }
                    setTimeout(function(){
                        $("#student-photo").fadeOut();
                        $("#birthday-msg").fadeOut();
                        $("#student-name").fadeOut();
                        $("#scan-info").fadeOut();
                        $("#limit-reached-msg").fadeOut();
                        birthday.pause();
                        birthday.currentTime = 0;
                        beep.pause();
                        beep.currentTime = 0;
                        isProcessing = false; // Reset processing flag
                    }, 8000);
                } else {
                    const msg = data.message || 'Unknown error';
                    $("#toastMessage").text(msg);
                    const toastEl = document.getElementById('errorToast');
                    const toast = new bootstrap.Toast(toastEl, { delay: 4000 });
                    toast.show();
                    isProcessing = false; // Reset processing flag on error
                }
            }, "json").fail(function(xhr, status, error){
                console.error("AJAX Error:", status, error);
                console.error("Response:", xhr.responseText);
                isProcessing = false; // Reset processing flag on request failure
                const msg = 'Failed to save attendance: ' + (xhr.responseText || status);
                $("#toastMessage").text(msg);
                const toastEl = document.getElementById('errorToast');
                const toast = new bootstrap.Toast(toastEl, { delay: 5000 });
                toast.show();
            });
        }

        // Handle RFID input with both Enter key and debounce, but prevent duplicates
        var scanBufferTimer = null;
        var lastValue = '';
        var enterKeyPressed = false;
        
        // Detect RFID scan when Enter key is pressed (some scanners send Enter)
        $("#rfid_input").on("keydown", function(e){
            if(e.key === 'Enter' || e.keyCode === 13 || e.keyCode === 10){
                e.preventDefault();
                enterKeyPressed = true;
                clearTimeout(scanBufferTimer); // Cancel any pending debounce
                var rfid = $(this).val().trim();
                if(rfid.length >= 5){
                    submitRFID(rfid);
                    $(this).val("");
                }
            }
        });

        // Handle scanners that DO NOT send Enter by using a debounce
        $("#rfid_input").on('input', function(){
            if(enterKeyPressed) {
                // If Enter was pressed, ignore this input event
                enterKeyPressed = false;
                return;
            }
            
            var current = $(this).val();
            lastValue = current;
            if(scanBufferTimer){
                clearTimeout(scanBufferTimer);
            }
            // If the scanner finished typing (no input for 500ms), submit
            scanBufferTimer = setTimeout(() => {
                var rfid = lastValue.trim();
                if(rfid.length >= 5){ // basic sanity length
                    submitRFID(rfid);
                    $("#rfid_input").val("");
                }
            }, 500);
        });
    });
    </script>

    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>

</body>
</html>