<?php
declare(strict_types=1);

require_once __DIR__ . '/config/database.php';

/**
 * Escape output HTML untuk mencegah XSS.
 *
 * @param string $value
 * @return string
 */
function e(string $value): string
{
    return htmlspecialchars($value, ENT_QUOTES, 'UTF-8');
}

// Ambil keyword pencarian dari query string
$search = isset($_GET['q']) ? trim((string) $_GET['q']) : '';

// Konfigurasi pagination
$perPage = 5;
$page = isset($_GET['page']) ? max(1, (int) $_GET['page']) : 1;

// ----------------------
// 1) Hitung total data
// ----------------------
$countSql = "
    SELECT COUNT(DISTINCT h.hobi) AS total
    FROM hobi AS h
    JOIN person AS p ON p.id = h.person_id
";

$countParams = [];

if ($search !== '') {
    $countSql .= " WHERE h.hobi LIKE :search ";
    $countParams[':search'] = '%' . $search . '%';
}

$countStmt = $pdo->prepare($countSql);
$countStmt->execute($countParams);
$totalRows = (int) ($countStmt->fetchColumn() ?? 0);

$totalPages = max(1, (int) ceil($totalRows / $perPage));
if ($page > $totalPages) {
    $page = $totalPages;
}

$offset = ($page - 1) * $perPage;

// ----------------------
// 2) Query data untuk halaman saat ini
// ----------------------
$sql = "
    SELECT 
        h.hobi,
        COUNT(DISTINCT h.person_id) AS jumlah_person
    FROM hobi AS h
    JOIN person AS p ON p.id = h.person_id
";

$params = [];

if ($search !== '') {
    $sql .= " WHERE h.hobi LIKE :search ";
    $params[':search'] = '%' . $search . '%';
}

$sql .= "
    GROUP BY h.hobi
    ORDER BY jumlah_person DESC, h.hobi ASC
    LIMIT :limit OFFSET :offset
";

$stmt = $pdo->prepare($sql);

// Bind param search 
foreach ($params as $key => $value) {
    $stmt->bindValue($key, $value);
}

// Bind limit & offset sebagai integer
$stmt->bindValue(':limit', $perPage, PDO::PARAM_INT);
$stmt->bindValue(':offset', $offset, PDO::PARAM_INT);

$stmt->execute();
$rows = $stmt->fetchAll();

?>
<!DOCTYPE html>
<html lang="id">

<head>
    <meta charset="UTF-8">
    <title>Laporan Hobi & Jumlah Person</title>
    <meta name="viewport" content="width=device-width, initial-scale=1">

    <style>
        * {
            box-sizing: border-box;
        }

        :root {
            --primary: #16a34a;
            --primary-soft: #dcfce7;
            --border: #e5e7eb;
            --text-muted: #6b7280;
        }

        body {
            margin: 0;
            padding: 1.5rem;
            font-family: system-ui, -apple-system, BlinkMacSystemFont, "Segoe UI", sans-serif;
            background: #f3f4f6;
            color: #111827;
        }

        .container {
            max-width: 900px;
            margin: 0 auto;
        }

        .card {
            background: #ffffff;
            border-radius: 16px;
            border: 1px solid var(--border);
            padding: 1.5rem 1.75rem;
            box-shadow: 0 14px 35px rgba(15, 23, 42, 0.08);
        }

        h1 {
            font-size: 1.35rem;
            margin: 0 0 0.35rem 0;
        }

        .subtitle {
            font-size: 0.9rem;
            color: var(--text-muted);
            margin-bottom: 1.25rem;
        }

        .search-form {
            display: flex;
            flex-wrap: wrap;
            gap: 0.5rem;
            margin-bottom: 1rem;
            align-items: center;
        }

        .search-input {
            flex: 1 1 220px;
            padding: 0.45rem 0.8rem;
            border-radius: 999px;
            border: 1px solid #d1d5db;
            font-size: 0.9rem;
        }

        .search-input:focus {
            outline: none;
            border-color: var(--primary);
            box-shadow: 0 0 0 1px var(--primary-soft);
        }

        .btn {
            border: none;
            border-radius: 999px;
            padding: 0.45rem 1.1rem;
            font-size: 0.9rem;
            cursor: pointer;
            display: inline-flex;
            align-items: center;
            justify-content: center;
            gap: 0.25rem;
        }

        .btn-primary {
            background: var(--primary);
            color: #fff;
        }

        .btn-secondary {
            background: #e5e7eb;
            color: #374151;
        }

        table {
            width: 100%;
            border-collapse: collapse;
            margin-top: 0.5rem;
        }

        th,
        td {
            padding: 0.55rem 0.65rem;
            border-bottom: 1px solid var(--border);
            text-align: left;
            font-size: 0.9rem;
        }

        th {
            background: #f9fafb;
            font-weight: 600;
        }

        tr:nth-child(even) td {
            background: #fcfcfd;
        }

        .empty-state {
            font-size: 0.9rem;
            color: var(--text-muted);
            margin-top: 0.75rem;
        }

        .pagination {
            display: flex;
            flex-wrap: wrap;
            justify-content: center;
            align-items: center;
            gap: 0.4rem;
            margin-top: 1rem;
            font-size: 0.85rem;
        }

        .page-link {
            padding: 0.3rem 0.7rem;
            border-radius: 999px;
            border: 1px solid #d1d5db;
            text-decoration: none;
            color: #374151;
        }

        .page-link.active {
            background: var(--primary);
            border-color: var(--primary);
            color: #ffffff;
            font-weight: 600;
        }

        .page-link.disabled {
            opacity: 0.4;
            pointer-events: none;
        }

        .meta-info {
            font-size: 0.85rem;
            color: var(--text-muted);
            margin-top: 0.4rem;
            justify-content: end;
            display: flex;
        }

        @media (max-width: 480px) {
            body {
                padding: 1rem;
            }

            .card {
                padding: 1.25rem;
            }

            th,
            td {
                font-size: 0.85rem;
            }
        }
    </style>
</head>

<body>
    <div class="container">
        <div class="card">
            <h1>Laporan Hobi & Jumlah Person</h1>
            <p class="subtitle">
                Menampilkan setiap hobi dan jumlah orang yang memiliki hobi tersebut.
                Diurutkan dari jumlah person terbanyak. Anda dapat melakukan pencarian dan navigasi halaman.
            </p>

            <!-- Form Search by Hobi (GET) -->
            <form method="get" class="search-form">
                <input type="text" name="q" class="search-input" placeholder="Cari hobi, misal: renang"
                    value="<?= e($search) ?>">
                <button type="submit" class="btn btn-primary">Search</button>
                <?php if ($search !== ''): ?>
                    <a href="<?= e($_SERVER['PHP_SELF']) ?>" class="btn btn-secondary">Reset</a>
                <?php endif; ?>
            </form>



            <!-- Tabel hasil laporan -->
            <?php if (!empty($rows)): ?>
                <table>
                    <thead>
                        <tr>
                            <th>Hobi</th>
                            <th>Jumlah Person</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php foreach ($rows as $row): ?>
                            <tr>
                                <td><?= e($row['hobi']) ?></td>
                                <td><?= (int) $row['jumlah_person'] ?></td>
                            </tr>
                        <?php endforeach; ?>
                    </tbody>
                </table>
            <?php else: ?>
                <div class="empty-state">
                    Tidak ada data yang cocok dengan pencarian.
                </div>
            <?php endif; ?>
            <!-- Info total data -->
            <div class="meta-info">
                Total hobi : <strong> <?= $totalRows ?></strong>
                <?php if ($totalRows > 0): ?>
                    &middot; Halaman <?= $page ?> dari <?= $totalPages ?>
                <?php endif; ?>
            </div>

            <!-- Pagination -->
            <?php if ($totalPages > 1): ?>
                <div class="pagination">
                    <?php
                    // helper kecil bikin URL dengan q + page
                    $baseParams = [];
                    if ($search !== '') {
                        $baseParams['q'] = $search;
                    }

                    // Prev
                    $prevPage = $page - 1;
                    $prevDisabled = $page <= 1;
                    $baseParams['page'] = $prevPage;
                    $prevUrl = $_SERVER['PHP_SELF'] . '?' . http_build_query($baseParams);
                    ?>
                    <a class="page-link <?= $prevDisabled ? 'disabled' : '' ?>"
                        href="<?= $prevDisabled ? '#' : e($prevUrl) ?>">
                        &laquo; Prev
                    </a>

                    <?php
                    // Nomor halaman sederhana
                    for ($p = 1; $p <= $totalPages; $p++):
                        $baseParams['page'] = $p;
                        $url = $_SERVER['PHP_SELF'] . '?' . http_build_query($baseParams);
                        $active = $p === $page;
                        ?>
                        <a class="page-link <?= $active ? 'active' : '' ?>" href="<?= e($url) ?>">
                            <?= $p ?>
                        </a>
                    <?php endfor; ?>

                    <?php
                    // Next
                    $nextPage = $page + 1;
                    $nextDisabled = $page >= $totalPages;
                    $baseParams['page'] = $nextPage;
                    $nextUrl = $_SERVER['PHP_SELF'] . '?' . http_build_query($baseParams);
                    ?>
                    <a class="page-link <?= $nextDisabled ? 'disabled' : '' ?>"
                        href="<?= $nextDisabled ? '#' : e($nextUrl) ?>">
                        Next &raquo;
                    </a>
                </div>
            <?php endif; ?>

        </div>
    </div>
</body>

</html>