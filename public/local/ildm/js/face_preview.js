(function() {
    var wrap = document.getElementById('ildm-face-form-wrap');
    var preview = document.getElementById('ildm-face-preview-image');
    var empty = document.getElementById('ildm-face-preview-empty');

    if (!wrap || !preview || !window.URL || !URL.createObjectURL) {
        return;
    }

    var objectUrl = null;

    function show(file) {
        if (!file || file.type.indexOf('image/') !== 0) {
            preview.hidden = true;
            preview.removeAttribute('src');
            if (empty) {
                empty.hidden = false;
            }
            return;
        }
        if (objectUrl) {
            URL.revokeObjectURL(objectUrl);
        }
        objectUrl = URL.createObjectURL(file);
        preview.src = objectUrl;
        preview.hidden = false;
        if (empty) {
            empty.hidden = true;
        }
    }

    wrap.addEventListener('change', function(event) {
        if (event.target && event.target.type === 'file') {
            show(event.target.files && event.target.files[0]);
        }
    });

    window.addEventListener('beforeunload', function() {
        if (objectUrl) {
            URL.revokeObjectURL(objectUrl);
        }
    });
})();
