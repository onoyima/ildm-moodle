import base64
import binascii
import hashlib
import io
import os

import face_recognition
import numpy as np
from flask import Flask, jsonify, request
from PIL import Image

app = Flask(__name__)
TOLERANCE = float(os.environ.get("FACE_TOLERANCE", "0.6"))
EXPECTED_POSES = {"front", "left", "right", "up", "down", "blink"}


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


def point_distance(a, b):
    return ((a[0] - b[0]) ** 2 + (a[1] - b[1]) ** 2) ** 0.5


def eye_aspect_ratio(landmarks):
    left = landmarks[36:42]
    right = landmarks[42:48]
    if len(left) != 6 or len(right) != 6:
        return None

    def ratio(points):
        vertical = point_distance(points[1], points[5]) + point_distance(points[2], points[4])
        horizontal = point_distance(points[0], points[3])
        if horizontal < 1e-6:
            return None
        return vertical / (2 * horizontal)

    left_ratio = ratio(left)
    right_ratio = ratio(right)
    if left_ratio is None or right_ratio is None:
        return None
    return (left_ratio + right_ratio) / 2


def face_details(image):
    if image is None:
        return None, None
    encodings = face_recognition.face_encodings(image, num_jitters=1)
    if len(encodings) != 1:
        return None, None
    landmarks = face_recognition.face_landmarks(image)
    return encodings[0], (landmarks[0] if landmarks else None)


def fail(error, code=422):
    return jsonify({"verified": False, "error": error, "distance": 0.0}), code


@app.route("/health", methods=["GET"])
def health():
    return jsonify({"status": "ok", "tolerance": TOLERANCE})


@app.route("/verify", methods=["POST"])
def verify():
    payload = request.get_json(silent=True) or {}

    reference = decode_image(payload.get("reference"))
    if reference is None:
        return fail("invalid_reference", 400)
    reference_encoding, _ = face_details(reference)
    if reference_encoding is None:
        return fail("no_face_reference", 422)

    supplied = payload.get("images")
    multipose = isinstance(supplied, list) and len(supplied) > 0
    if not multipose:
        supplied = [{"pose": "front", "image": payload.get("image")}]

    try:
        tolerance = float(payload.get("tolerance", TOLERANCE))
    except (TypeError, ValueError):
        tolerance = TOLERANCE
    tolerance = max(0.2, min(1.0, tolerance))

    results = []
    ears = {}
    seen = set()

    for index, item in enumerate(supplied):
        if not isinstance(item, dict):
            item = {}
        pose = str(item.get("pose") or ("front" if index == 0 else "pose" + str(index + 1)))
        image = decode_image(item.get("image"))
        if image is None:
            return fail("invalid_image_" + pose, 400)

        digest = hashlib.sha1(np.ascontiguousarray(image).tobytes()).hexdigest()
        if digest in seen:
            return fail("duplicate_capture", 422)
        seen.add(digest)

        encoding, landmarks = face_details(image)
        if encoding is None:
            return fail("no_face_" + pose, 422)

        ear = eye_aspect_ratio(landmarks) if landmarks else None
        if ear is not None:
            ears[pose] = ear

        pose_tolerance = tolerance
        if pose in ("left", "right", "up", "down"):
            pose_tolerance = min(1.0, tolerance + 0.1)

        distance = float(face_recognition.face_distance([reference_encoding], encoding)[0])
        results.append({
            "pose": pose,
            "verified": bool(distance <= pose_tolerance),
            "distance": distance,
            "tolerance": pose_tolerance,
            "eyeaspectratio": ear,
        })

    if multipose and len(supplied) > 1:
        provided = {entry["pose"] for entry in results}
        if not EXPECTED_POSES.issubset(provided):
            return fail("incomplete_poses", 422)

        blink = next((entry for entry in results if entry["pose"] == "blink"), None)
        if blink and blink["verified"]:
            ear = ears.get("blink")
            normal = ears.get("front")
            closed = False
            if ear is not None:
                if normal is not None:
                    closed = ear <= normal * 0.65
                else:
                    closed = ear <= 0.21
            if not closed:
                blink["verified"] = False
                blink["error"] = "blink_not_detected"

    error = next((entry.get("error") for entry in results if entry.get("error")), "")
    all_verified = all(entry["verified"] for entry in results)
    worst = max((entry["distance"] for entry in results), default=0.0)

    return jsonify({
        "verified": all_verified,
        "distance": worst,
        "tolerance": tolerance,
        "poses": results,
        "error": error,
    })


if __name__ == "__main__":
    app.run(host="0.0.0.0", port=8000)
