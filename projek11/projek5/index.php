<?php
session_start();

// ==================================================
// 1. DAFTAR TARGET GAME
// ==================================================

$daftar_target = [
    'cat' => [
        'label' => 'Kucing',
        'aliases' => ['cat', 'tabby', 'tiger cat', 'persian cat', 'siamese cat']
    ],
    'dog' => [
        'label' => 'Anjing',
        'aliases' => ['dog', 'puppy', 'golden retriever', 'german shepherd', 'labrador retriever']
    ],
    'banana' => [
        'label' => 'Pisang',
        'aliases' => ['banana']
    ],
    'sports car' => [
        'label' => 'Mobil Balap / Mobil',
        'aliases' => ['sports car', 'racer', 'convertible']
    ],
    'coffee mug' => [
        'label' => 'Cangkir Kopi',
        'aliases' => ['coffee mug', 'cup', 'espresso']
    ],
    'laptop' => [
        'label' => 'Laptop / Komputer',
        'aliases' => ['laptop', 'notebook', 'notebook computer']
    ],
    'acoustic guitar' => [
        'label' => 'Gitar',
        'aliases' => ['acoustic guitar', 'electric guitar', 'guitar']
    ],
    'cellular telephone' => [
        'label' => 'Handphone / HP',
        'aliases' => [
            'cellular telephone',
            'cellular phone',
            'mobile phone',
            'mobile telephone',
            'smartphone',
            'smart phone',
            'iphone'
        ]
    ],
    'water bottle' => [
        'label' => 'Botol Minum',
        'aliases' => ['water bottle', 'bottle', 'pop bottle']
    ]
];

// ==================================================
// 2. FUNGSI NORMALISASI LABEL
// ==================================================

function normalizeLabel($label)
{
    $label = strtolower(trim($label));
    $label = preg_replace('/[^a-z0-9]+/', ' ', $label);

    return trim(preg_replace('/\s+/', ' ', $label));
}

// ==================================================
// 3. TARGET ACAK
// ==================================================

if (
    isset($_GET['reset']) ||
    !isset($_SESSION['target_key']) ||
    !isset($daftar_target[$_SESSION['target_key']])
) {
    $_SESSION['target_key'] = array_rand($daftar_target);

    if (isset($_GET['reset'])) {
        header('Location: index.php');
        exit;
    }
}

$target_key = $_SESSION['target_key'];
$target_label = $daftar_target[$target_key]['label'];

$message = '';
$status = '';
$detected_label = '';
$confidence = 0;

// ==================================================
// 4. MEMERIKSA HASIL PREDIKSI
// ==================================================

if ($_SERVER['REQUEST_METHOD'] === 'POST') {

    $raw_predictions = $_POST['ai_predictions'] ?? '';
    $predictions = is_string($raw_predictions)
        ? json_decode($raw_predictions, true)
        : null;

    if (!is_array($predictions) || empty($predictions) || count($predictions) > 5) {

        $status = 'warning';
        $message = 'Hasil prediksi tidak valid. Silakan unggah gambar kembali.';

    } else {

        $valid_predictions = [];

        foreach ($predictions as $prediction) {

            if (
                !is_array($prediction) ||
                !isset($prediction['className'], $prediction['probability']) ||
                !is_string($prediction['className']) ||
                !is_numeric($prediction['probability'])
            ) {
                continue;
            }

            $label = normalizeLabel($prediction['className']);
            $probability = (float) $prediction['probability'];

            if (
                $label === '' ||
                !is_finite($probability) ||
                $probability < 0 ||
                $probability > 1
            ) {
                continue;
            }

            $valid_predictions[] = [
                'label' => $label,
                'confidence' => $probability * 100
            ];
        }

        if (empty($valid_predictions)) {

            $status = 'warning';
            $message = 'AI tidak menghasilkan prediksi yang valid.';

        } else {

            // Urutkan prediksi berdasarkan confidence tertinggi.
            usort($valid_predictions, function ($a, $b) {
                return $b['confidence'] <=> $a['confidence'];
            });

            $best = $valid_predictions[0];

            $detected_label = $best['label'];
            $confidence = $best['confidence'];

            // Cocokkan dengan alias target.
            $aliases = array_map(
                'normalizeLabel',
                $daftar_target[$target_key]['aliases']
            );

            $matched = null;

            foreach ($valid_predictions as $prediction) {

                if ($prediction['confidence'] < 20) {
                    continue;
                }

                if (in_array($prediction['label'], $aliases, true)) {
                    $matched = $prediction;
                    break;
                }
            }

            if ($matched !== null) {

                $status = 'success';
                $message = "BERHASIL! AI menemukan objek yang cocok dengan target.";

                $detected_label = $matched['label'];
                $confidence = $matched['confidence'];

                // Simpan target baru untuk permintaan berikutnya.
                $keys = array_keys($daftar_target);
                $keys = array_values(array_diff($keys, [$target_key]));

                $_SESSION['target_key'] = $keys[array_rand($keys)];

            } elseif ($confidence < 20) {

                $status = 'warning';
                $message = 'Keyakinan AI terlalu rendah. Coba foto objek dengan lebih jelas.';

            } else {

                $status = 'danger';
                $message = 'Objek belum cocok dengan target. Silakan coba lagi.';
            }
        }
    }
}

// ==================================================
// 5. FUNGSI OUTPUT AMAN
// ==================================================

function e($value)
{
    return htmlspecialchars(
        (string) $value,
        ENT_QUOTES | ENT_SUBSTITUTE,
        'UTF-8'
    );
}
?>

<!DOCTYPE html>
<html lang="id">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">

    <title>Game AI Vision Multi-Target - PHP & TF.js</title>

    <link
        rel="stylesheet"
        href="https://cdn.jsdelivr.net/npm/@picocss/pico@1/css/pico.min.css"
    >

    <script src="https://cdn.jsdelivr.net/npm/@tensorflow/tfjs"></script>
    <script src="https://cdn.jsdelivr.net/npm/@tensorflow-models/mobilenet"></script>

    <style>
        body {
            padding: 20px;
            max-width: 650px;
            margin: auto;
        }

        .target-box {
            background: #1a2332;
            padding: 20px;
            border-radius: 8px;
            text-align: center;
            margin-bottom: 20px;
            border-top: 4px solid #3b82f6;
            color: white;
        }

        #preview {
            max-width: 100%;
            max-height: 300px;
            display: none;
            margin: 15px auto;
            border-radius: 8px;
        }

        .result-card {
            padding: 15px;
            border-radius: 8px;
            margin-top: 15px;
            overflow-wrap: anywhere;
        }

        .success {
            background: #14532d;
            color: #f0fdf4;
        }

        .danger {
            background: #7f1d1d;
            color: #fef2f2;
        }

        .warning {
            background: #713f12;
            color: #fefce8;
        }

        #loading_status {
            display: none;
            font-weight: bold;
        }

        .btn-reset {
            width: auto;
            display: inline-block;
            margin-top: 10px;
        }

        .small-note {
            font-size: 0.85em;
        }
    </style>
</head>

<body>

<main class="container">

    <h2>🎮 Game Vision AI Multi-Target</h2>

    <p>
        <small>Praktikum Minggu ke-5: Client-Side AI + PHP State Management</small>
    </p>

    <!-- TARGET GAME -->

    <div class="target-box">

        <h3>🎯 Misi Saat Ini</h3>

        <p style="font-size: 1.5em; font-weight: bold; color: #60a5fa;">
            <?php echo e(strtoupper($target_label)); ?>
        </p>

        <p>
            <small>Keyword AI: <code><?php echo e($target_key); ?></code></small>
        </p>

        <a href="index.php?reset=1" class="btn-reset" role="button">
            🔀 Ganti Misi Acak
        </a>

    </div>

    <p id="model_status">⏳ Memuat model AI...</p>

    <!-- FORM UPLOAD -->

    <form id="game_form" method="POST">

        <label for="image_input">Unggah Foto Objek Target:</label>

        <input
            type="file"
            id="image_input"
            accept="image/*"
            required
        >

        <img id="preview" alt="Pratinjau gambar">

        <p id="loading_status">⏳ AI sedang membaca gambar...</p>

        <p id="client_error" class="small-note" role="alert"></p>

        <h4>Hasil Prediksi AI</h4>

        <p id="top_result">Belum ada gambar yang dianalisis.</p>

        <ul id="prediction_list"></ul>

        <input type="hidden" name="ai_predictions" id="ai_predictions">

        <button type="submit" id="submit_btn" disabled>
            Periksa dengan AI 🤖
        </button>

    </form>

    <!-- HASIL EVALUASI -->

    <?php if ($message !== ''): ?>

        <div class="result-card <?php echo e($status); ?>" role="status">

            <h4>Hasil Evaluasi</h4>

            <p><?php echo e($message); ?></p>

            <?php if ($detected_label !== ''): ?>

                <p>
                    Prediksi: <strong><?php echo e($detected_label); ?></strong>
                </p>

                <p>
                    Keyakinan:
                    <strong><?php echo e(number_format($confidence, 2)); ?>%</strong>
                </p>

            <?php endif; ?>

        </div>

    <?php endif; ?>

    <p class="small-note">
        MobileNet merupakan model klasifikasi umum. Hasil prediksi tidak selalu benar.
    </p>

</main>

<script>
    let model = null;
    let analyzing = false;
    let imageURL = null;

    const input = document.getElementById('image_input');
    const preview = document.getElementById('preview');
    const submitBtn = document.getElementById('submit_btn');
    const loading = document.getElementById('loading_status');
    const modelStatus = document.getElementById('model_status');
    const predictionInput = document.getElementById('ai_predictions');
    const topResult = document.getElementById('top_result');
    const predictionList = document.getElementById('prediction_list');
    const clientError = document.getElementById('client_error');

    // MEMUAT MODEL AI

    async function loadModel() {
        submitBtn.disabled = true;

        try {
            modelStatus.textContent = '⏳ Memuat MobileNet...';

            model = await mobilenet.load();

            modelStatus.textContent = '✅ Model AI siap digunakan.';

            if (preview.complete && preview.naturalWidth) {
                await analyzeImage();
            }
        } catch (error) {
            console.error(error);

            modelStatus.textContent = '❌ Model gagal dimuat.';
            clientError.textContent =
                'Periksa koneksi internet, lalu muat ulang halaman.';
        }
    }

    // MEMILIH DAN MEMUAT GAMBAR

    input.addEventListener('change', function () {
        const file = this.files[0];

        predictionInput.value = '';
        submitBtn.disabled = true;
        topResult.textContent = 'Belum ada hasil prediksi.';
        predictionList.replaceChildren();
        clientError.textContent = '';

        if (!file) return;

        if (!file.type.startsWith('image/')) {
            clientError.textContent = 'File yang dipilih bukan gambar.';
            input.value = '';
            return;
        }

        if (file.size > 10 * 1024 * 1024) {
            clientError.textContent = 'Ukuran gambar maksimal 10 MB.';
            input.value = '';
            return;
        }

        if (imageURL) URL.revokeObjectURL(imageURL);

        imageURL = URL.createObjectURL(file);

        preview.onload = async function () {
            if (model) await analyzeImage();
        };

        preview.onerror = function () {
            clientError.textContent = 'Gambar gagal dibuka.';
            loading.style.display = 'none';
        };

        preview.src = imageURL;
        preview.style.display = 'block';

        if (!model) {
            modelStatus.textContent =
                '⏳ Gambar dipilih. Menunggu model AI...';
        }
    });

    // ANALISIS GAMBAR DENGAN LIMA PREDIKSI

    async function analyzeImage() {
        if (!model || !preview.complete || !preview.naturalWidth || analyzing) {
            return;
        }

        analyzing = true;
        submitBtn.disabled = true;
        loading.style.display = 'block';
        predictionInput.value = '';

        try {
            const results = await model.classify(preview, 5);

            const predictions = results.filter(function (item) {
                return item &&
                    typeof item.className === 'string' &&
                    Number.isFinite(item.probability) &&
                    item.probability >= 0 &&
                    item.probability <= 1;
            }).map(function (item) {
                return {
                    className: item.className,
                    probability: item.probability
                };
            });

            if (!predictions.length) {
                throw new Error('Prediksi kosong.');
            }

            predictionInput.value = JSON.stringify(predictions);

            const best = predictions[0];

            topResult.textContent =
                best.className + ' — ' +
                (best.probability * 100).toFixed(2) + '%';

            predictionList.replaceChildren();

            predictions.forEach(function (item) {
                const li = document.createElement('li');

                li.textContent =
                    item.className + ' — ' +
                    (item.probability * 100).toFixed(2) + '%';

                predictionList.appendChild(li);
            });

            submitBtn.disabled = false;

        } catch (error) {
            console.error(error);

            clientError.textContent =
                'Analisis gagal. Silakan coba gambar lain.';

            topResult.textContent = 'Tidak ada hasil prediksi.';
            predictionInput.value = '';

        } finally {
            loading.style.display = 'none';
            analyzing = false;
        }
    }

    // MEMASTIKAN HASIL ANALISIS TERSEDIA

    document.getElementById('game_form').addEventListener('submit', function (event) {
        if (analyzing || !model || !predictionInput.value) {
            event.preventDefault();

            clientError.textContent =
                'Tunggu hingga analisis gambar selesai.';
        }
    });

    // MULAI MEMUAT MODEL

    loadModel();
</script>

</body>
</html>