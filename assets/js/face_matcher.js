// F:\xampp\htdocs\lpk-saas\assets\js\face_matcher.js
const FACE_MODEL_URL = 'https://cdn.jsdelivr.net/npm/@vladmandic/face-api@1.7.14/model/';
let faceModelsLoaded = false;

async function loadFaceModels(statusCallback) {
    if (faceModelsLoaded) return true;
    if (statusCallback) statusCallback('Memuat model AI Face Matching...');
    await Promise.all([
        faceapi.nets.tinyFaceDetector.loadFromUri(FACE_MODEL_URL),
        faceapi.nets.faceLandmark68Net.loadFromUri(FACE_MODEL_URL),
        faceapi.nets.faceRecognitionNet.loadFromUri(FACE_MODEL_URL)
    ]);
    faceModelsLoaded = true;
    if (statusCallback) statusCallback('Model AI siap. Kamera aktif.');
    return true;
}

/**
 * Mengambil deskriptor wajah (128-d vector) dari elemen <img> atau <canvas>
 */
async function getFaceDescriptor(inputEl) {
    const detection = await faceapi
        .detectSingleFace(inputEl, new faceapi.TinyFaceDetectorOptions({ inputSize: 320, scoreThreshold: 0.4 }))
        .withFaceLandmarks()
        .withFaceDescriptor();
    return detection ? detection.descriptor : null;
}

/**
 * Menghitung persentase kemiripan wajah (0 - 100%) dari Euclidean distance.
 * Pada face-api.js:
 *  - distance <= 0.40  -> sangat mirip (> 80%)
 *  - distance ~ 0.50   -> mirip (~ 75%)
 *  - distance >= 0.65  -> orang berbeda (< 55%)
 */
function hitungSkorKemiripan(desc1, desc2) {
    const distance = faceapi.euclideanDistance(desc1, desc2);
    // Konversi distance ke persentase yang intuitif
    const score = Math.max(0, Math.min(100, (1 - (distance * 0.72)) * 100));
    return {
        distance: Number(distance.toFixed(4)),
        score: Number(score.toFixed(2))
    };
}