import base64
import binascii
import io
import os

import face_recognition
import numpy as np
from flask import Flask, jsonify, request
from PIL import Image

app = Flask(__name__)
TOLERANCE = float(os.environ.get("FACE_TOLERANCE", "0.6"))


def decode_image(value):
    if not isinstance(value, str) or not value:
        return None
    if value.startswith("data:"):
        if "," not in value:
            return None
        value = value.split(",", 1)[1]
    try:
        raw = base64.b64decode(value, validate=True)
    except (binascii.Error, ValueError):
        return None
    if len(raw) < 1024 or len(raw) > 10 * 1024 * 1024:
        return None
    try:
        probe = Image.open(io.BytesIO(raw))
        probe.verify()
        image = Image.open(io.BytesIO(raw)).convert("RGB")
    except Exception:
        return None
    if image.width < 120 or image.height < 120:
        return None
    return np.array(image)


def encode_face(image):
    if image is None:
        return None
    encodings = face_recognition.face_encodings(image, num_jitters=1)
    if len(encodings) != 1:
        return None
    return encodings[0]


@app.route("/health", methods=["GET"])
def health():
    return jsonify({"status": "ok", "tolerance": TOLERANCE})


@app.route("/verify", methods=["POST"])
def verify():
    payload = request.get_json(silent=True) or {}
    selfie = decode_image(payload.get("image"))
    reference = decode_image(payload.get("reference"))

    if selfie is None:
        return jsonify({"verified": False, "error": "invalid_selfie"}), 400
    if reference is None:
        return jsonify({"verified": False, "error": "invalid_reference"}), 400

    selfie_encoding = encode_face(selfie)
    reference_encoding = encode_face(reference)

    if selfie_encoding is None:
        return jsonify({"verified": False, "error": "no_face_selfie"}), 422
    if reference_encoding is None:
        return jsonify({"verified": False, "error": "no_face_reference"}), 422

    try:
        tolerance = float(payload.get("tolerance", TOLERANCE))
    except (TypeError, ValueError):
        tolerance = TOLERANCE
    tolerance = max(0.2, min(1.0, tolerance))

    distance = float(face_recognition.face_distance([reference_encoding], selfie_encoding)[0])
    verified = bool(distance <= tolerance)
    return jsonify({"verified": verified, "distance": distance, "tolerance": tolerance})


if __name__ == "__main__":
    app.run(host="0.0.0.0", port=8000)
