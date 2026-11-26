(function() {
    var button = document.getElementById('ildm-capture');
    if (!button) {
        return;
    }

    var status = document.getElementById('ildm-capture-status');
    var form = button.closest('form');
    var venueField = form ? form.querySelector('select[name="venueid"]') : null;
    var submitButtons = form
        ? form.querySelectorAll('input[type="submit"], button[type="submit"]')
        : [];
    var maxaccuracy = parseInt(button.getAttribute('data-maxaccuracy'), 10) || 100;

    function setStatus(message, isError) {
        if (!status) {
            return;
        }
        status.textContent = message;
        status.classList.toggle('alert-danger', !!isError);
        status.classList.toggle('alert-info', !isError);
    }

    function setValue(name, value) {
        var field = form ? form.querySelector('input[name="' + name + '"]') : null;
        if (field) {
            field.value = value;
        }
    }

    function clearCapture() {
        setValue('latitude', '');
        setValue('longitude', '');
        setValue('accuracy', '');
        setValue('selfiedata', '');
    }

    function setSubmitDisabled(disabled) {
        Array.prototype.forEach.call(submitButtons, function(submit) {
            submit.disabled = disabled;
        });
    }

    function finish(message, isError) {
        button.disabled = false;
        setSubmitDisabled(false);
        setStatus(message, !!isError);
    }

    function stopCamera(stream, video) {
        if (stream) {
            stream.getTracks().forEach(function(track) {
                track.stop();
            });
        }
        if (video && video.parentNode) {
            video.parentNode.removeChild(video);
        }
    }

    function friendlyLocationError(error) {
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

    button.addEventListener('click', function(event) {
        event.preventDefault();
        clearCapture();
        button.disabled = true;
        setSubmitDisabled(true);

        if (venueField && !venueField.value) {
            finish('Choose a venue before capturing attendance.', true);
            return;
        }

        if (window.isSecureContext === false && window.location.hostname !== 'localhost') {
            finish('HTTPS is required for browser location. Open this site over HTTPS before capturing attendance.', true);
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

            setValue('latitude', position.coords.latitude);
            setValue('longitude', position.coords.longitude);
            setValue('accuracy', position.coords.accuracy);
            setStatus('Location captured within ' + accuracy + ' m. Requesting camera...', false);

            if (!navigator.mediaDevices || !navigator.mediaDevices.getUserMedia) {
                finish('Location captured, but camera access is not available in this browser.', true);
                return;
            }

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
                        stopCamera(stream, video);
                        finish('Location and photo captured. Submit the form to record attendance.', false);
                    }, 700);
                }).catch(function() {
                    stopCamera(stream, video);
                    finish('Could not start video playback. Allow camera access and try again.', true);
                });
            }).catch(function() {
                finish('Camera access was denied. Allow camera access and try again.', true);
            });
        }, function(error) {
            finish(friendlyLocationError(error), true);
        }, {enableHighAccuracy: true, timeout: 15000, maximumAge: 0});
    });
})();
