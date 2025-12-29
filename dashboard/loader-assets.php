<?php
header("Cache-Control: no-store, no-cache, must-revalidate, max-age=0");
?>
<style>
    .loader-container { display: none; align-items: center; justify-content: center; position: fixed; width: 100%; height: 100%; top: 0; left: 0; background-color: rgba(0, 0, 0, 0.7); z-index: 9999; }

    .f1078404 { border-top: 25px solid rgba(211, 211, 211, 0.2); border-right: 25px solid rgba(211, 211, 211, 0.2); border-bottom: 25px solid rgba(211, 211, 211, 0.2); border-left: 25px solid rgb(218, 199, 28); border-radius: 200px; width: 200px; height: 200px; animation: anim_wifeo 1.4s infinite linear; position: absolute; }

    .f1078404_sup { border-radius: 250px; width: 250px; height: 250px; border-top: 12.5px solid rgba(211, 211, 211, 0.2); border-right: 12.5px solid rgb(255, 255, 255); border-bottom: 12.5px solid rgba(211, 211, 211, 0.2); border-left: 12.5px solid rgb(255, 255, 255); animation: anim 1.4s infinite linear; position: absolute; }

    @keyframes anim_wifeo { 0% { transform: rotate(0deg) scale(0.8); } 50% { transform: rotate(360deg) scale(1); } 100% { transform: rotate(720deg) scale(0.8); } }
    @keyframes anim { 0% { transform: rotate(0deg) scale(0.8); } 50% { transform: rotate(180deg) scale(1); } 100% { transform: rotate(360deg) scale(0.8); } }

    .text-center { position: absolute; font-weight: bold; font-size: 20px; color: rgb(255, 255, 255); text-align: center; width: 250px; height: 250px; display: flex; align-items: center; justify-content: center; flex-direction: column; }

    .line { display: flex; justify-content: center; }

    .jump span { display: inline-block; animation: jump 1.2s infinite ease-in-out; }

    @keyframes jump { 0%, 100% { transform: translateY(0); } 50% { transform: translateY(-5px); } }

    .jump span:nth-child(1) { animation-delay: 0s; }
    .jump span:nth-child(2) { animation-delay: 0.1s; }
    .jump span:nth-child(3) { animation-delay: 0.2s; }
    .jump span:nth-child(4) { animation-delay: 0.3s; }
    .jump span:nth-child(5) { animation-delay: 0.4s; }
    .jump span:nth-child(6) { animation-delay: 0.5s; }
    .jump span:nth-child(7) { animation-delay: 0.6s; }
    .jump span:nth-child(8) { animation-delay: 0.7s; }
    .jump span:nth-child(9) { animation-delay: 0.8s; }
    .jump span:nth-child(10) { animation-delay: 0.9s; }
</style>

<!-- Contenedor del Loader -->
<div class="loader-container" id="loaderContainer">
    <div class="f1078404_fond"></div>
    <div class="f1078404"></div>
    <div class="f1078404_sup"></div>
    <div class="text-center">
        <div class="line jump">
            <span>"</span><span>D</span><span>e</span><span>s</span><span>d</span><span>e</span>
        </div>
        <div class="line jump">
            <span>S</span><span>i</span><span>e</span><span>m</span><span>p</span><span>r</span><span>e</span>
        </div>
        <div class="line jump">
            <span>t</span><span>u</span>
        </div>
        <div class="line jump">
            <span>F</span><span>a</span><span>v</span><span>o</span><span>r</span><span>i</span><span>t</span><span>o</span><span>"</span><span>.</span><span>.</span><span>.</span>
        </div>
    </div>
</div>

<script>
document.addEventListener('DOMContentLoaded', function() {
    const loaderContainer = document.getElementById('loaderContainer');

    function showLoader() {
        loaderContainer.style.display = 'flex';
    }

    function hideLoader() {
        loaderContainer.style.display = 'none';
    }

    document.querySelectorAll('nav[aria-label="Main Navigation"] a').forEach(link => {
        link.addEventListener('click', function(e) {
            showLoader();
        });
    });
    
    document.querySelectorAll('.logo-link').forEach(link => {
        link.addEventListener('click', function(e) {
            showLoader();
        });
    });

    window.addEventListener('load', function() {
        hideLoader();
    });

    setTimeout(hideLoader, 5000);

    window.addEventListener('beforeunload', function() {
        showLoader();
    });

    window.addEventListener('pageshow', function(event) {
        if (event.persisted) {
            
            hideLoader();
        }
    });

    setInterval(function() {
        if (document.readyState === 'complete' && loaderContainer.style.display === 'flex') {
            hideLoader();
        }
    }, 1000);
});
</script> 