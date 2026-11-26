(function() {
    var button = document.getElementById('ildm-login-capture');
    if (!button) {
        return;
    }

    var status = document.getElementById('ildm-login-status');
    var form = button.closest('form');
    var submits = form ? form.querySelectorAll('input[type="submit"], button[type="submit"]') : [];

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

    button.addEventListener('click', function(event) {
        event.preventDefault();
        var field = form ? form.querySelector('input[name="selfiedata"]') : null;
        if (field) {
            field.value = '';
        }
        if (!navigator.mediaDevices || !navigator.mediaDevices.getUserMedia) {
            setStatus('Camera access is not available in this browser.', true);
            return;
        }

        setBusy(true);
        setStatus('Requesting camera...', false);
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
                    if (field) {
                        field.value = canvas.toDataURL('image/jpeg', 0.85);
                    }
                    stop();
                    setBusy(false);
                    setStatus('Photo captured. Confirm to continue.', false);
                }, 700);
            }).catch(function() {
                stop();
                setBusy(false);
                setStatus('Could not start video playback. Allow camera access and try again.', true);
            });
        }).catch(function() {
            setBusy(false);
            setStatus('Camera access was denied. Allow camera access and try again.', true);
        });
    });
})();
