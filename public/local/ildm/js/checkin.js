(function() {
    var button = document.getElementById('ildm-capture');
    if (!button) {
        return;
    }
    var status = document.getElementById('ildm-capture-status');
    var setStatus = function(message) {
        if (status) {
            status.textContent = message;
        }
    };
    var setValue = function(name, value) {
        var field = document.querySelector('input[name="' + name + '"]');
        if (field) {
            field.value = value;
        }
    };
    var enableButton = function(message) {
        button.disabled = false;
        if (message) {
            setStatus(message);
        }
    };

    button.addEventListener('click', function(event) {
        event.preventDefault();
        button.disabled = true;

        if (window.isSecureContext === false && window.location.hostname !== 'localhost') {
            enableButton('HTTPS is required for browser location. Open this site over HTTPS before capturing attendance.');
            return;
        }

        if (!navigator.geolocation) {
            enableButton('Geolocation is not available in this browser.');
            return;
        }

        setStatus('Reading location...');
        navigator.geolocation.getCurrentPosition(function(position) {
            setValue('latitude', position.coords.latitude);
            setValue('longitude', position.coords.longitude);
            setValue('accuracy', position.coords.accuracy);
            setStatus('Location captured within ' + Math.round(position.coords.accuracy) + ' m. Requesting camera...');

            if (!navigator.mediaDevices || !navigator.mediaDevices.getUserMedia) {
                enableButton('Location captured. Camera API is not available in this browser.');
                return;
            }

            navigator.mediaDevices.getUserMedia({video: {facingMode: 'user'}, audio: false})
                .then(function(stream) {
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
                            var canvas = document.createElement('canvas');
                            var width = video.videoWidth || 640;
                            var height = video.videoHeight || 480;
                            canvas.width = width;
                            canvas.height = height;
                            canvas.getContext('2d').drawImage(video, 0, 0, width, height);
                            setValue('selfiedata', canvas.toDataURL('image/jpeg', 0.8));
                            stream.getTracks().forEach(function(track) {
                                track.stop();
                            });
                            document.body.removeChild(video);
                            enableButton('Location and photo captured. Submit the form to record attendance.');
                        }, 600);
                    }).catch(function() {
                        stream.getTracks().forEach(function(track) {
                            track.stop();
                        });
                        document.body.removeChild(video);
                        enableButton('Could not start video playback.');
                    });
                })
                .catch(function() {
                    enableButton('Camera access was denied. Allow camera access and try again.');
                });
        }, function(error) {
            enableButton('Location error: ' + error.message);
        }, {enableHighAccuracy: true, timeout: 15000, maximumAge: 0});
    });
})();
