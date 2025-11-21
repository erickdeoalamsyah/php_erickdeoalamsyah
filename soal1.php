<?php
declare(strict_types=1);

/**
 * set batas maksimum baris & kolom
 * agar tidak terlalu besar (contoh simple).
 */
const MAX_ROWS = 10;
const MAX_COLS = 10;

/**
 * Escape string sebelum ditampilkan ke HTML.
 *
 * @param string $value
 * @return string
 */
function e(string $value): string
{
    return htmlspecialchars($value, ENT_QUOTES, 'UTF-8');
}

/**
 * Konversi nilai ke integer valid.
 * Mengembalikan null jika bukan integer valid.
 *
 * @param mixed $value
 * @return int|null
 */
function toIntOrNull($value): ?int
{
    if ($value === null || $value === '') {
        return null;
    }

    $int = filter_var($value, FILTER_VALIDATE_INT);
    return $int === false ? null : $int;
}

// Inisialisasi state dasar
$step = '1';
$rows = null;
$cols = null;
$cells = [];
$errors = [
    'general' => null,
    'rows' => null,
    'cols' => null,
    'cells' => [], // error per cell
];

// Logika utama berdasarkan request
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $step = $_POST['step'] ?? '1';
    $action = $_POST['action'] ?? 'next';

    // STEP 1: User menginput jumlah baris & kolom.
    if ($step === '1') {
        $rows = toIntOrNull($_POST['rows'] ?? null);
        $cols = toIntOrNull($_POST['cols'] ?? null);

        // Validasi server side untuk baris
        if ($rows === null || $rows <= 0 || $rows > MAX_ROWS) {
            $errors['rows'] = 'Jumlah baris harus angka antara 1 - ' . MAX_ROWS;
        }

        // Validasi server side untuk kolom
        if ($cols === null || $cols <= 0 || $cols > MAX_COLS) {
            $errors['cols'] = 'Jumlah kolom harus angka antara 1 - ' . MAX_COLS;
        }

        // kalau valid lanjut ke Step 2, jika tidak → tetap di Step 1
        if ($errors['rows'] === null && $errors['cols'] === null) {
            $step = '2';
        } else {
            $step = '1';
        }

    // STEP 2: User menginput nilai untuk setiap cell.
    // Bisa "Kembali" ke Step 1 atau "Lanjut" ke Step 3 jika validasi true.
    } elseif ($step === '2') {
        $rows = toIntOrNull($_POST['rows'] ?? null);
        $cols = toIntOrNull($_POST['cols'] ?? null);

        if ($action === 'back') {
            // Tombol kembali → kembali ke Step 1
            $step = '1';
        } else {
            // Tombol lanjut → validasi semua cell
            $cellsInput = $_POST['cells'] ?? [];
            $cells = [];
            $cellErrors = [];

            // Proteksi jika rows/cols null atau aneh
            if ($rows === null || $cols === null) {
                $errors['general'] = 'Data baris/kolom tidak valid. Silakan kembali ke langkah pertama.';
                $step = '1';
            } else {
                for ($r = 1; $r <= $rows; $r++) {
                    for ($c = 1; $c <= $cols; $c++) {
                        $rawValue = $cellsInput[$r][$c] ?? '';
                        $value = trim((string) $rawValue);

                        if ($value === '') {
                            // Simpan error per cell 
                            $cellErrors["$r-$c"] = "Kolom $r.$c wajib diisi";
                        }

                        $cells[$r][$c] = $value;
                    }
                }

                if (!empty($cellErrors)) {
                    $errors['cells'] = $cellErrors;
                    $errors['general'] = 'Semua kolom wajib diisi.';
                    $step = '2'; // tetap di Step 2
                } else {
                    $step = '3'; // semua valid → tampilkan hasil
                }
            }
        }

    // STEP 3: Menampilkan hasil.
    // Bisa "Kembali" ke Step 2.
    } elseif ($step === '3') {
        $rows = toIntOrNull($_POST['rows'] ?? null);
        $cols = toIntOrNull($_POST['cols'] ?? null);
        $cells = $_POST['cells'] ?? [];

        if ($action === 'back') {
            // Kembali ke Step 2 dengan data yang sama
            $step = '2';
        } else {
            $step = '3';
        }
    }
}

?>
<!DOCTYPE html>
<html lang="id">

<head>
    <meta charset="UTF-8">
    <title>Soal A No 1</title>
    <meta name="viewport" content="width=device-width, initial-scale=1">

    <style>
    :root {
        --primary: #16a34a;
        --error: #dc2626;
        --border: #e5e7eb;
    }

    * {
        box-sizing: border-box;
    }

    body {
        margin: 0;
        padding: 1.5rem;
        font-family: system-ui, -apple-system, BlinkMacSystemFont, "Segoe UI", sans-serif;
        background: #f3f4f6;
        color: #111827;
    }

    .container {
        max-width: 800px;
        margin: 0 auto;
    }

    .card {
        background: #ffffff;
        border-radius: 10px;
        border: 1px solid #e5e7eb;
        padding: 1.25rem 1.5rem;
    }

    .step-indicator {
        display: flex;
        gap: 0.5rem;
        margin-bottom: 1rem;
        font-size: 0.85rem;
    }

    .step-pill {
        flex: 1;
        padding: 0.4rem 0.6rem;
        border-radius: 999px;
        border: 1px solid #e5e7eb;
        text-align: center;
        color: #6b7280;
        background: #f9fafb;
    }

    .step-pill.active {
        background: var(--primary);
        border-color: var(--primary);
        color: #ffffff;
        font-weight: 600;
    }

    h1 {
        font-size: 1.2rem;
        margin: 0 0 0.25rem 0;
    }

    .subtitle,
    .card-subtitle {
        font-size: 0.9rem;
        color: #6b7280;
        margin-bottom: 1rem;
    }

    .field-group {
        margin-bottom: 0.9rem;
    }

    .field-label {
        display: block;
        font-size: 0.9rem;
        font-weight: 500;
        margin-bottom: 0.25rem;
    }

    .field-hint {
        font-size: 0.8rem;
        color: #6b7280;
        margin-top: 0.2rem;
    }

    .input-text {
        width: 100%;
        padding: 0.4rem 0.55rem;
        border-radius: 6px;
        border: 1px solid var(--border);
        font-size: 0.9rem;
    }

    .input-text:focus {
        outline: none;
        border-color: var(--primary);
    }

    .input-text.error {
        border-color: var(--error);
    }

    .error-message {
        color: var(--error);
        font-size: 0.8rem;
        margin-top: 0.2rem;
    }

    .error-banner {
        background: #fee2e2;
        color: #991b1b;
        font-size: 0.85rem;
        padding: 0.5rem 0.7rem;
        border-radius: 6px;
        margin-bottom: 0.75rem;
    }

    .cells-wrapper {
        display: grid;
        grid-template-columns: repeat(var(--cols, 3), minmax(0, 1fr));
        gap: 0.6rem;
    }

    .cell-item {
        font-size: 0.85rem;
    }

    .cell-label {
        display: block;
        margin-bottom: 0.15rem;
        color: #4b5563;
    }

    .button-row {
        display: flex;
        flex-wrap: wrap;
        gap: 0.5rem;
        margin-top: 1rem;
    }

    .btn {
        border: none;
        border-radius: 999px;
        padding: 0.4rem 1rem;
        font-size: 0.9rem;
        cursor: pointer;
    }

    .btn-primary {
        background: var(--primary);
        color: white;
    }

    .btn-secondary {
        background: #e5e7eb;
        color: #374151;
    }

    .result-line {
        font-family: ui-monospace, SFMono-Regular, Menlo, Monaco, Consolas, "Liberation Mono", "Courier New", monospace;
        font-size: 0.9rem;
        margin-bottom: 0.25rem;
    }

    @media (max-width: 480px) {
        body {
            padding: 1rem;
        }
    }
    </style>

</head>

<body>
    <div class="container">

        <!-- Indikator Step -->
        <div class="card">
            <div class="step-indicator">
                <div class="step-pill <?= $step === '1' ? 'active' : '' ?>">Step 1: Matrix</div>
                <div class="step-pill <?= $step === '2' ? 'active' : '' ?>">Step 2: Isi Nilai</div>
                <div class="step-pill <?= $step === '3' ? 'active' : '' ?>">Step 3: Hasil</div>
            </div>

            <?php if ($errors['general']): ?>
                <div class="error-banner">
                    <?= e((string) $errors['general']) ?>
                </div>
            <?php endif; ?>

            <?php if ($step === '1'): ?>
                <!-- =========================
                 STEP 1: FORM BARIS & KOLOM
                 ========================= -->
                <div class="card-header">
                    <h1 class="card-title">Tentukkan Ukuran Matrix</h1>
                    <p class="card-subtitle">
                        Masukkan jumlah baris dan kolom yang ingin dibuat. Nilai 1–10.
                    </p>
                </div>

                <form method="post" novalidate>
                    <div class="field-group">
                        <label class="field-label" for="rows">Inputkan Jumlah Baris</label>
                        <input id="rows" class="input-text <?= $errors['rows'] ? 'error' : '' ?>" type="number" name="rows"
                            min="1" max="<?= MAX_ROWS ?>" required
                            value="<?= e((string) ($_POST['rows'] ?? ($rows ?? ''))) ?>">
                        <div class="field-hint">Contoh: 1 atau 3</div>
                        <?php if ($errors['rows']): ?>
                            <div class="error-message"><?= e((string) $errors['rows']) ?></div>
                        <?php endif; ?>
                    </div>

                    <div class="field-group">
                        <label class="field-label" for="cols">Inputkan Jumlah Kolom</label>
                        <input id="cols" class="input-text <?= $errors['cols'] ? 'error' : '' ?>" type="number" name="cols"
                            min="1" max="<?= MAX_COLS ?>" required
                            value="<?= e((string) ($_POST['cols'] ?? ($cols ?? ''))) ?>">
                        <div class="field-hint">Contoh: 3</div>
                        <?php if ($errors['cols']): ?>
                            <div class="error-message"><?= e((string) $errors['cols']) ?></div>
                        <?php endif; ?>
                    </div>

                    <input type="hidden" name="step" value="1">

                    <div class="button-row">
                        <button type="submit" name="action" value="next" class="btn btn-primary">
                            Lanjut
                        </button>
                    </div>
                </form>

            <?php elseif ($step === '2'): ?>
                <!-- =========================
                 STEP 2: FORM NILAI MATRIX
                 ========================= -->
                <div class="card-header">
                    <h1 class="card-title">Isi Nilai Matrix</h1>
                    <p class="card-subtitle">
                        Isi setiap kotak dengan nilai yang diinginkan. Semua kolom wajib diisi.
                    </p>
                </div>

                <form method="post" novalidate>
                    <div class="cells-wrapper" style="--cols: <?= (int) $cols ?>;">
                        <?php for ($r = 1; $r <= $rows; $r++): ?>
                            <?php for ($c = 1; $c <= $cols; $c++): ?>
                                <?php
                                $key = "{$r}-{$c}";
                                $cellHasError = isset($errors['cells'][$key]);
                                $previousValue = $cells[$r][$c] ?? ($_POST['cells'][$r][$c] ?? '');
                                ?>
                                <div class="cell-item">
                                    <span class="cell-label"><?= e("{$r}:{$c}") ?></span>
                                    <input class="input-text <?= $cellHasError ? 'error' : '' ?>" type="text"
                                        name="cells[<?= $r ?>][<?= $c ?>]" required value="<?= e((string) $previousValue) ?>">
                                    <?php if ($cellHasError): ?>
                                        <div class="error-message"><?= e($errors['cells'][$key]) ?></div>
                                    <?php endif; ?>
                                </div>
                            <?php endfor; ?>
                        <?php endfor; ?>
                    </div>

                    <!-- Bawa informasi rows & cols ke request berikutnya -->
                    <input type="hidden" name="rows" value="<?= e((string) $rows) ?>">
                    <input type="hidden" name="cols" value="<?= e((string) $cols) ?>">
                    <input type="hidden" name="step" value="2">

                    <div class="button-row">
                        <button type="submit" name="action" value="back" class="btn btn-secondary">
                             Kembali ke Step 1
                        </button>
                        <button type="submit" name="action" value="next" class="btn btn-primary">
                            Lihat Hasil 
                        </button>
                    </div>
                </form>

            <?php elseif ($step === '3'): ?>
                <!-- =========================
                 STEP 3: HASIL
                 ========================= -->
                <div class="card-header">
                    <h1 class="card-title">Hasil Matrix</h1>
                    <p class="card-subtitle">
                        Berikut adalah nilai yang Anda input dalam format <strong>baris.kolom : nilai</strong>.
                    </p>
                </div>

                <?php if (!empty($cells)): ?>
                    <?php foreach ($cells as $r => $rowCells): ?>
                        <?php foreach ($rowCells as $c => $value): ?>
                            <div class="result-line">
                                <?= e("{$r}.{$c}") ?> : <?= e((string) $value) ?>
                            </div>
                        <?php endforeach; ?>
                    <?php endforeach; ?>
                <?php else: ?>
                    <div class="error-banner">
                        Tidak ada data yang dapat ditampilkan.
                    </div>
                <?php endif; ?>

                <!-- CTA: mulai dari awal (kembali ke Step 1) -->
                <div class="button-row">
                    <a href="<?= e($_SERVER['PHP_SELF']) ?>" class="btn btn-primary">
                        Mulai dari Awal
                    </a>
                </div>

            <?php endif; ?>
        </div>
    </div>
</body>

</html>
