(function() {
    var button = document.getElementById('ildm-face-capture');
    if (!button) {
        return;
    }

    var faceenabled = button.getAttribute('data-faceenabled') !== '0';
    var steps;
    try {
        steps = JSON.parse(button.getAttribute('data-steps') || '[]');
    } catch (error) {
        steps = [];
    }
    if (!Array.isArray(steps)) {
        steps = [];
    }
    if (faceenabled && !steps.length) {
        return;
    }

    var form = button.closest('form');
    var video = document.getElementById('ildm-face-video');
    var stepBox = document.getElementById('ildm-face-step');
    var status = document.getElementById('ildm-face-status');
    var thumbs = document.getElementById('ildm-face-thumbs');
    var submits = form ? form.querySelectorAll('input[type="submit"], button[type="submit"]') : [];
    var startLabel = button.textContent;
    var capturePrefix = button.getAttribute('data-capture-prefix') || 'Capture';
    var restartLabel = button.getAttribute('data-restart-label') || 'Start again';
    var geolocation = button.getAttribute('data-geolocation') === '1';
    var maxaccuracy = parseInt(button.getAttribute('data-maxaccuracy'), 10) || 100;

    var stream = null;
    var index = -1;
    var busy = false;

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

    function setBusy(value) {
        busy = value;
        button.disabled = value;
        Array.prototype.forEach.call(submits, function(submit) {
            submit.disabled = value;
        });
    }

    function clearValues() {
        steps.forEach(function(step) {
            setValue(step.field, '');
        });
        setValue('latitude', '');
        setValue('longitude', '');
        setValue('accuracy', '');
    }

    function clearThumbs() {
        if (!thumbs) {
            return;
        }
        thumbs.textContent = '';
        var empty = document.createElement('p');
        empty.className = 'ildm-preview-empty';
        empty.textContent = button.getAttribute('data-thumbs-empty') || 'No poses captured yet.';
        thumbs.appendChild(empty);
    }

    function addThumb(step, source) {
        if (!thumbs) {
            return;
        }
        var empty = thumbs.querySelector('.ildm-preview-empty');
        if (empty) {
            empty.parentNode.removeChild(empty);
        }
        var figure = document.createElement('figure');
        figure.className = 'ildm-face-thumb';
        var image = document.createElement('img');
        image.src = source;
        image.alt = step.label;
        var caption = document.createElement('figcaption');
        caption.textContent = '✓ ' + step.label;
        figure.appendChild(image);
        figure.appendChild(caption);
        thumbs.appendChild(figure);
    }

    function setStep() {
        var step = steps[index];
        if (!step) {
            return;
        }
        if (stepBox) {
            stepBox.textContent = (index + 1) + ' / ' + steps.length + ' — ' + step.instruction;
        }
        button.textContent = capturePrefix + ' — ' + step.label;
    }

    function stopCamera() {
        if (stream) {
            stream.getTracks().forEach(function(track) {
                track.stop();
            });
            stream = null;
        }
        if (video) {
            video.srcObject = null;
            video.hidden = true;
        }
    }

    function captureCurrent() {
        var step = steps[index];
        if (!video || !step) {
            setBusy(false);
            setStatus('Camera preview is not available. Allow camera access and try again.', true);
            return;
        }

        var sourceWidth = video.videoWidth || 640;
        var sourceHeight = video.videoHeight || 480;
        var side = Math.min(sourceWidth, sourceHeight);
        var canvas = document.createElement('canvas');
        canvas.width = 480;
        canvas.height = 480;
        canvas.getContext('2d').drawImage(
            video,
            Math.floor((sourceWidth - side) / 2),
            Math.floor((sourceHeight - side) / 2),
            side,
            side,
            0,
            0,
            480,
            480
        );
        var source = canvas.toDataURL('image/jpeg', 0.82);
        setValue(step.field, source);
        addThumb(step, source);

        index += 1;
        if (index >= steps.length) {
            stopCamera();
            button.textContent = restartLabel;
            setBusy(false);
            setStatus('All poses captured. Check the thumbnails, then submit to verify.', false);
            if (stepBox) {
                stepBox.textContent = 'All ' + steps.length + ' poses captured.';
            }
            return;
        }

        setStep();
        setBusy(false);
        setStatus('Captured: ' + step.label + '. Follow the next instruction, then capture again.', false);
    }

    function openCamera(afterLocation) {
        if (!navigator.mediaDevices || !navigator.mediaDevices.getUserMedia) {
            setBusy(false);
            setStatus('Camera access is not available in this browser.', true);
            return;
        }
        setStatus(afterLocation + ' Requesting camera...', false);
        navigator.mediaDevices.getUserMedia({
            video: {facingMode: 'user', width: {ideal: 1280}, height: {ideal: 720}},
            audio: false
        }).then(function(cameraStream) {
            stream = cameraStream;
            if (video) {
                video.srcObject = stream;
                video.hidden = false;
            }
            return video ? video.play() : Promise.resolve();
        }).then(function() {
            window.setTimeout(function() {
                index = 0;
                setStep();
                setBusy(false);
                setStatus('Move to a bright place, keep your face clear, then follow each instruction.', false);
            }, 300);
        }).catch(function() {
            stopCamera();
            setBusy(false);
            setStatus('Camera access was denied or could not start. Allow camera access and try again.', true);
        });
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

    function start() {
        clearValues();
        clearThumbs();
        stopCamera();
        setBusy(true);

        if (window.isSecureContext === false && window.location.hostname !== 'localhost') {
            setBusy(false);
            setStatus('HTTPS is required for browser location and camera access.', true);
            return;
        }
        if (faceenabled && (!navigator.mediaDevices || !navigator.mediaDevices.getUserMedia)) {
            setBusy(false);
            setStatus('Camera access is not available in this browser.', true);
            return;
        }

        if (!geolocation) {
            openCamera('Camera ready.');
            return;
        }
        if (!navigator.geolocation) {
            setBusy(false);
            setStatus('Geolocation is not available in this browser.', true);
            return;
        }

        setStatus('Reading location...', false);
        navigator.geolocation.getCurrentPosition(function(position) {
            var accuracy = Math.round(position.coords.accuracy || 0);
            if (accuracy > maxaccuracy) {
                setBusy(false);
                setStatus('Location accuracy is ' + accuracy + ' m; maximum allowed is ' +
                    maxaccuracy + ' m. Try again near a window or outdoors.', true);
                return;
            }
            setValue('latitude', position.coords.latitude);
            setValue('longitude', position.coords.longitude);
            setValue('accuracy', position.coords.accuracy);
            if (!faceenabled) {
                index = steps.length;
                button.textContent = restartLabel;
                setBusy(false);
                setStatus('Location captured. Submit to start your quiz.', false);
                return;
            }
            openCamera('Location captured within ' + accuracy + ' m.');
        }, function(error) {
            setBusy(false);
            setStatus(locationError(error), true);
        }, {enableHighAccuracy: true, timeout: 15000, maximumAge: 0});
    }

    clearThumbs();

    button.addEventListener('click', function(event) {
        event.preventDefault();
        if (busy) {
            return;
        }
        if (index === -1 || index >= steps.length) {
            start();
            return;
        }
        setBusy(true);
        window.setTimeout(captureCurrent, 250);
    });
})();
