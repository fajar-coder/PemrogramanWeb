<?php

declare(strict_types=1);

require_once __DIR__ . '/Transaction.php';

if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

/**
 * Fungsi helper untuk melakukan encoding HTML yang aman guna mencegah serangan XSS.
 */
function escapeHtml(string $value): string
{
    return htmlspecialchars($value, ENT_QUOTES, 'UTF-8');
}

/**
 * Memformat angka float menjadi format mata uang Rupiah.
 */
function formatRupiah(float $amount): string
{
    return 'Rp ' . number_format($amount, 2, ',', '.');
}

if (!isset($_SESSION['balance']) || !is_numeric($_SESSION['balance'])) {
    $_SESSION['balance'] = 0.0;
}

if (!isset($_SESSION['transactions']) || !is_array($_SESSION['transactions'])) {
    $_SESSION['transactions'] = [];
}

if (empty($_SESSION['csrf_token']) || !is_string($_SESSION['csrf_token'])) {
    $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
}

$feedbackMessage = '';
$feedbackType = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $submittedToken = (string) ($_POST['csrf_token'] ?? '');

    if (!hash_equals($_SESSION['csrf_token'], $submittedToken)) {
        http_response_code(403);
        $feedbackMessage = 'Permintaan ditolak: token CSRF tidak valid.';
        $feedbackType = 'error';
    } else {
        $rawType = strtolower(trim((string) ($_POST['type'] ?? '')));
        $rawAmount = str_replace(',', '.', trim((string) ($_POST['amount'] ?? '')));

        // Validasi jenis transaksi menggunakan ekspresi match
        $validatedType = match ($rawType) {
            'deposit' => 'deposit',
            'withdraw' => 'withdraw',
            default => null,
        };

        // Validasi jumlah transaksi sebagai angka desimal positif
        $validatedAmount = filter_var($rawAmount, FILTER_VALIDATE_FLOAT);

        if ($validatedType === null) {
            $feedbackMessage = 'Jenis transaksi tidak valid. Pilih Deposit atau Penarikan.';
            $feedbackType = 'error';
        } elseif ($validatedAmount === false || !is_finite($validatedAmount) || $validatedAmount <= 0.0) {
            $feedbackMessage = 'Jumlah transaksi harus berupa angka desimal positif yang valid.';
            $feedbackType = 'error';
        } else {
            try {
                $transactionId = 'TRX-' . strtoupper(bin2hex(random_bytes(4)));
                $transaction = new Transaction($transactionId, $validatedType, round($validatedAmount, 2));
                $transaction->process();

                $record = $transaction->toArray();
                $record['created_at'] = date('Y-m-d H:i:s');
                array_unshift($_SESSION['transactions'], $record);

                $typeLabel = match ($validatedType) {
                    'deposit' => 'Deposit',
                    'withdraw' => 'Penarikan',
                };

                $feedbackMessage = sprintf(
                    'Transaksi %s (%s) sebesar %s berhasil diproses.',
                    $typeLabel,
                    $transaction->getId(),
                    formatRupiah($transaction->getAmount())
                );
                $feedbackType = 'success';
            } catch (RuntimeException | InvalidArgumentException $e) {
                $feedbackMessage = $e->getMessage();
                $feedbackType = 'error';
            }
        }
    }
}

$currentBalance = (float) $_SESSION['balance'];
$transactions = $_SESSION['transactions'];
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Sistem Manajemen Keuangan Sederhana</title>
    <style>
        body {
            font-family: system-ui, -apple-system, sans-serif;
            background-color: #f4f6f9;
            color: #1f2937;
            margin: 0;
            padding: 2rem 1rem;
        }
        .container {
            max-width: 780px;
            margin: 0 auto;
            background: #ffffff;
            padding: 2rem;
            border-radius: 10px;
            box-shadow: 0 2px 10px rgba(0, 0, 0, 0.06);
        }
        h1 {
            margin-top: 0;
            font-size: 1.5rem;
            color: #111827;
        }
        h2 {
            font-size: 1.15rem;
            margin-top: 2rem;
            margin-bottom: 0.75rem;
            color: #111827;
        }
        .balance-card {
            background-color: #eff6ff;
            border: 1px solid #bfdbfe;
            border-radius: 8px;
            padding: 1.25rem;
            margin-bottom: 1.5rem;
        }
        .balance-label {
            font-size: 0.9rem;
            color: #1e40af;
            font-weight: 600;
            margin-bottom: 0.25rem;
        }
        .balance-value {
            font-size: 1.75rem;
            font-weight: 700;
            color: #1e3a8a;
        }
        .form-group {
            margin-bottom: 1rem;
        }
        label {
            display: block;
            font-weight: 600;
            margin-bottom: 0.4rem;
        }
        select, input[type="text"] {
            width: 100%;
            padding: 0.65rem;
            border: 1px solid #d1d5db;
            border-radius: 6px;
            font-size: 1rem;
            box-sizing: border-box;
        }
        button {
            background-color: #2563eb;
            color: #ffffff;
            border: none;
            padding: 0.7rem 1.4rem;
            border-radius: 6px;
            font-size: 1rem;
            font-weight: 600;
            cursor: pointer;
        }
        button:hover {
            background-color: #1d4ed8;
        }
        .alert {
            padding: 0.85rem 1rem;
            border-radius: 6px;
            margin-bottom: 1.25rem;
            font-weight: 500;
        }
        .alert-success {
            background-color: #dcfce7;
            color: #166534;
            border: 1px solid #86efac;
        }
        .alert-error {
            background-color: #fee2e2;
            color: #991b1b;
            border: 1px solid #fca5a5;
        }
        table {
            width: 100%;
            border-collapse: collapse;
            margin-top: 0.5rem;
        }
        th, td {
            text-align: left;
            padding: 0.75rem;
            border-bottom: 1px solid #e5e7eb;
            font-size: 0.95rem;
        }
        th {
            background-color: #f9fafb;
            font-weight: 600;
            color: #374151;
        }
        .badge {
            display: inline-block;
            padding: 0.25rem 0.6rem;
            border-radius: 999px;
            font-size: 0.8rem;
            font-weight: 600;
        }
        .badge-deposit {
            background-color: #dcfce7;
            color: #166534;
        }
        .badge-withdraw {
            background-color: #fef3c7;
            color: #92400e;
        }
        .empty-state {
            color: #6b7280;
            font-style: italic;
            padding: 1rem 0;
        }
    </style>
</head>
<body>
<div class="container">
    <h1>Sistem Manajemen Keuangan Sederhana</h1>

    <div class="balance-card">
        <div class="balance-label">Sisa Saldo Saat Ini</div>
        <div class="balance-value"><?= escapeHtml(formatRupiah($currentBalance)) ?></div>
    </div>

    <?php if ($feedbackMessage !== ''): ?>
        <div class="alert alert-<?= escapeHtml($feedbackType) ?>">
            <?= escapeHtml($feedbackMessage) ?>
        </div>
    <?php endif; ?>

    <form method="POST" action="">
        <input type="hidden" name="csrf_token" value="<?= escapeHtml($_SESSION['csrf_token']) ?>">

        <div class="form-group">
            <label for="type">Jenis Transaksi</label>
            <select id="type" name="type" required>
                <option value="deposit">Deposit (Setor Dana)</option>
                <option value="withdraw">Penarikan (Withdraw)</option>
            </select>
        </div>

        <div class="form-group">
            <label for="amount">Jumlah Transaksi (Rp)</label>
            <input type="text" id="amount" name="amount" inputmode="decimal" placeholder="Contoh: 50000 atau 12500.50" required>
        </div>

        <button type="submit">Proses Transaksi</button>
    </form>

    <h2>Riwayat Transaksi</h2>

    <?php if (count($transactions) === 0): ?>
        <p class="empty-state">Belum ada transaksi yang tercatat pada sesi ini.</p>
    <?php else: ?>
        <table>
            <thead>
                <tr>
                    <th>ID Transaksi</th>
                    <th>Waktu</th>
                    <th>Jenis</th>
                    <th>Jumlah</th>
                </tr>
            </thead>
            <tbody>
                <?php foreach ($transactions as $item): ?>
                    <?php
                    $itemId = (string) ($item['id'] ?? '-');
                    $itemTime = (string) ($item['created_at'] ?? '-');
                    $itemType = (string) ($item['type'] ?? '');
                    $itemAmount = (float) ($item['amount'] ?? 0.0);

                    $badgeClass = match ($itemType) {
                        'deposit' => 'badge-deposit',
                        'withdraw' => 'badge-withdraw',
                        default => '',
                    };

                    $typeDisplay = match ($itemType) {
                        'deposit' => 'Deposit',
                        'withdraw' => 'Penarikan',
                        default => 'Tidak Diketahui',
                    };
                    ?>
                    <tr>
                        <td><?= escapeHtml($itemId) ?></td>
                        <td><?= escapeHtml($itemTime) ?></td>
                        <td>
                            <span class="badge <?= escapeHtml($badgeClass) ?>">
                                <?= escapeHtml($typeDisplay) ?>
                            </span>
                        </td>
                        <td><?= escapeHtml(formatRupiah($itemAmount)) ?></td>
                    </tr>
                <?php endforeach; ?>
            </tbody>
        </table>
    <?php endif; ?>
</div>
</body>
</html>