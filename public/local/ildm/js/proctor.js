(function() {
    var button = document.getElementById('ildm-proctor-capture');
    if (!button) {
        return;
    }

    var status = document.getElementById('ildm-proctor-status');
    var form = button.closest('form');
    var submits = form ? form.querySelectorAll('input[type="submit"], button[type="submit"]') : [];
    var maxaccuracy = parseInt(button.getAttribute('data-maxaccuracy'), 10) || 100;
    var faceenabled = button.getAttribute('data-faceenabled') === '1';

    function setValue(name, value) {
        var field = form ? form.querySelector('input[name="' + name + '"]') : null;
        if (field) {
            field.value = value;
        }
    }

    function setStatus(message, isError) {
        if (!status) {
            return;
        }
        status.textContent = message;
        status.classList.toggle('alert-danger', !!isError);
        status.classList.toggle('alert-info', !isError);
    }

    function setBusy(busy) {
        button.disabled = busy;
        Array.prototype.forEach.call(submits, function(submit) {
            submit.disabled = busy;
        });
    }

    function finish(message, isError) {
        setBusy(false);
        setStatus(message, !!isError);
    }

    function clearCapture() {
        setValue('latitude', '');
        setValue('longitude', '');
        setValue('accuracy', '');
        setValue('selfiedata', '');
    }

    function locationError(error) {
        if (error.code === 1) {
            return 'Location permission was denied. Allow location access and try again.';
        }
        if (error.code === 2) {
            return 'Location is unavailable. Check your device GPS or network location.';
        }
        if (error.code === 3) {
            return 'Location timed out. Try again near a window or outdoors.';
        }
        return 'Location error: ' + (error.message || 'unknown error');
    }

    function captureCamera(latitude, longitude, accuracy) {
        setValue('latitude', latitude);
        setValue('longitude', longitude);
        setValue('accuracy', accuracy);

        if (!faceenabled) {
            finish('Location captured. Submit to start your quiz.', false);
            return;
        }
        if (!navigator.mediaDevices || !navigator.mediaDevices.getUserMedia) {
            finish('Location captured, but camera access is not available in this browser.', true);
            return;
        }

        setStatus('Location captured within ' + Math.round(accuracy) + ' m. Requesting camera...', false);
        navigator.mediaDevices.getUserMedia({
            video: {facingMode: 'user', width: {ideal: 1280}, height: {ideal: 720}},
            audio: false
        }).then(function(stream) {
            var video = document.createElement('video');
            video.autoplay = true;
            video.muted = true;
            video.playsInline = true;
            video.style.width = '1px';
            video.style.height = '1px';
            video.style.position = 'absolute';
            video.style.opacity = '0';
            video.srcObject = stream;
            document.body.appendChild(video);

            function stop() {
                stream.getTracks().forEach(function(track) {
                    track.stop();
                });
                if (video.parentNode) {
                    video.parentNode.removeChild(video);
                }
            }

            video.play().then(function() {
                window.setTimeout(function() {
                    var width = video.videoWidth || 640;
                    var height = video.videoHeight || 480;
                    var side = Math.min(width, height);
                    var canvas = document.createElement('canvas');
                    canvas.width = 640;
                    canvas.height = 640;
                    canvas.getContext('2d').drawImage(
                        video,
                        Math.floor((width - side) / 2),
                        Math.floor((height - side) / 2),
                        side,
                        side,
                        0,
                        0,
                        640,
                        640
                    );
                    setValue('selfiedata', canvas.toDataURL('image/jpeg', 0.85));
                    stop();
                    finish('Location and photo captured. Submit to start your quiz.', false);
                }, 700);
            }).catch(function() {
                stop();
                finish('Could not start video playback. Allow camera access and try again.', true);
            });
        }).catch(function() {
            finish('Camera access was denied. Allow camera access and try again.', true);
        });
    }

    button.addEventListener('click', function(event) {
        event.preventDefault();
        clearCapture();
        setBusy(true);

        if (window.isSecureContext === false && window.location.hostname !== 'localhost') {
            finish('HTTPS is required for browser location. Open this site over HTTPS.', true);
            return;
        }
        if (!navigator.geolocation) {
            finish('Geolocation is not available in this browser.', true);
            return;
        }

        setStatus('Reading location...', false);
        navigator.geolocation.getCurrentPosition(function(position) {
            var accuracy = Math.round(position.coords.accuracy || 0);
            if (accuracy > maxaccuracy) {
                finish('Location accuracy is ' + accuracy + ' m; maximum allowed is ' +
                    maxaccuracy + ' m. Try again near a window or outdoors.', true);
                return;
            }
            captureCamera(position.coords.latitude, position.coords.longitude, position.coords.accuracy);
        }, function(error) {
            finish(locationError(error), true);
        }, {enableHighAccuracy: true, timeout: 15000, maximumAge: 0});
    });
})();
