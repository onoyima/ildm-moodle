(function() {
    var button = document.getElementById('ildm-face-capture');
    if (!button) {
        return;
    }

    var faceenabled = button.getAttribute('data-faceenabled') !== '0';
    var steps = [];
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
    var placeholder = document.getElementById('ildm-video-placeholder');
    var stepBox = document.getElementById('ildm-face-step');
    var status = document.getElementById('ildm-face-status');
    var thumbs = document.getElementById('ildm-face-thumbs');
    var thumbCount = document.getElementById('ildm-thumb-count');
    var poseItems = Array.prototype.slice.call(document.querySelectorAll('.ildm-pose-item[data-pose]'));
    var submits = form ? form.querySelectorAll('input[type="submit"], button[type="submit"]') : [];
    var capturePrefix = button.getAttribute('data-capture-prefix') || 'Capture';
    var restartLabel = button.getAttribute('data-restart-label') || 'Start again';
    var emptyLabel = button.getAttribute('data-thumbs-empty') || 'No poses captured yet.';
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

    function setStatus(message, state) {
        if (!status) {
            return;
        }
        status.textContent = message;
        status.hidden = message === '';
        status.classList.remove('is-info', 'is-error', 'is-success');
        status.classList.add(state === 'error' ? 'is-error' : (state === 'success' ? 'is-success' : 'is-info'));
    }

    function setPrompt(message) {
        if (!stepBox) {
            return;
        }
        var text = stepBox.querySelector('span:last-child');
        if (text) {
            text.textContent = message;
        } else {
            stepBox.textContent = message;
        }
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
        if (geolocation) {
            setValue('latitude', '');
            setValue('longitude', '');
            setValue('accuracy', '');
        }
    }

    function updatePoseStates() {
        var completed = Math.max(0, Math.min(index, steps.length));
        poseItems.forEach(function(item) {
            var key = item.getAttribute('data-pose');
            var position = -1;
            for (var i = 0; i < steps.length; i++) {
                if (steps[i].key === key) {
                    position = i;
                    break;
                }
            }
            var done = position >= 0 && position < completed;
            item.classList.toggle('is-active', position === index);
            item.classList.toggle('is-captured', done);
            var badge = item.querySelector('.ildm-pose-status');
            if (badge) {
                badge.textContent = done ? '\u2713' : '';
            }
        });
        if (thumbCount) {
            thumbCount.textContent = completed + ' / ' + steps.length;
        }
    }

    function clearThumbs() {
        if (thumbs) {
            thumbs.textContent = '';
            var empty = document.createElement('p');
            empty.className = 'ildm-preview-empty';
            empty.textContent = emptyLabel;
            thumbs.appendChild(empty);
        }
        updatePoseStates();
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
        caption.textContent = '\u2713 ' + step.label;
        figure.appendChild(image);
        figure.appendChild(caption);
        thumbs.appendChild(figure);
        updatePoseStates();
    }

    function setStep() {
        var step = steps[index];
        if (!step) {
            return;
        }
        setPrompt((index + 1) + ' / ' + steps.length + ' — ' + step.instruction);
        button.textContent = capturePrefix + ' — ' + step.label;
        updatePoseStates();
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
        if (placeholder) {
            placeholder.hidden = false;
        }
    }

    function captureCurrent() {
        var step = steps[index];
        if (!video || !step) {
            setBusy(false);
            setStatus('Camera preview is not available. Allow camera access and try again.', 'error');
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
            setPrompt('All ' + steps.length + ' poses captured. Review the thumbnails, then submit.');
            setBusy(false);
            setStatus('All poses captured. Check the thumbnails, then submit to verify.', 'success');
            updatePoseStates();
            return;
        }

        setStep();
        setBusy(false);
        setStatus('Captured: ' + step.label + '. Next: ' + steps[index].label + '.', 'info');
    }

    function openCamera(afterLocation) {
        if (!navigator.mediaDevices || !navigator.mediaDevices.getUserMedia) {
            setBusy(false);
            setStatus('Camera access is not available in this browser.', 'error');
            return;
        }
        setStatus(afterLocation + ' Requesting camera access...', 'info');
        navigator.mediaDevices.getUserMedia({
            video: {facingMode: 'user', width: {ideal: 1280}, height: {ideal: 720}},
            audio: false
        }).then(function(cameraStream) {
            stream = cameraStream;
            if (video) {
                video.srcObject = stream;
                video.hidden = false;
            }
            if (placeholder) {
                placeholder.hidden = true;
            }
            return video ? video.play() : Promise.resolve();
        }).then(function() {
            window.setTimeout(function() {
                index = 0;
                setStep();
                setBusy(false);
                setStatus('Move to a bright place, keep your face clear, then follow each instruction.', 'info');
            }, 300);
        }).catch(function() {
            stopCamera();
            setBusy(false);
            setStatus('Camera access was denied or could not start. Allow camera access and try again.', 'error');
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
        index = -1;
        updatePoseStates();

        var secureHost = window.location.hostname === 'localhost' || window.location.hostname === '127.0.0.1';
        if (window.isSecureContext === false && !secureHost) {
            setBusy(false);
            setStatus('HTTPS is required for browser location and camera access.', 'error');
            return;
        }
        if (faceenabled && (!navigator.mediaDevices || !navigator.mediaDevices.getUserMedia)) {
            setBusy(false);
            setStatus('Camera access is not available in this browser.', 'error');
            return;
        }

        if (!geolocation) {
            openCamera('Camera ready.');
            return;
        }
        if (!navigator.geolocation) {
            setBusy(false);
            setStatus('Geolocation is not available in this browser.', 'error');
            return;
        }

        setStatus('Reading your location...', 'info');
        navigator.geolocation.getCurrentPosition(function(position) {
            var accuracy = Math.round(position.coords.accuracy || 0);
            if (accuracy > maxaccuracy) {
                setBusy(false);
                setStatus('Location accuracy is ' + accuracy + ' m; maximum allowed is ' +
                    maxaccuracy + ' m. Try again near a window or outdoors.', 'error');
                return;
            }
            setValue('latitude', position.coords.latitude);
            setValue('longitude', position.coords.longitude);
            setValue('accuracy', position.coords.accuracy);
            if (!faceenabled) {
                index = steps.length;
                button.textContent = restartLabel;
                setPrompt('Location captured within ' + accuracy + ' m.');
                setBusy(false);
                setStatus('Location captured. Submit to start your quiz.', 'success');
                return;
            }
            openCamera('Location captured within ' + accuracy + ' m.');
        }, function(error) {
            setBusy(false);
            setStatus(locationError(error), 'error');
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
