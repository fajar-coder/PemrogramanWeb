<?php

declare(strict_types=1);

require_once __DIR__ . '/Transaction.php';

if (session_status() === PHP_SESSION_NONE) {
    session_start();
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

                $label = match ($validatedType) {
                    'deposit' => 'Deposit',
                    'withdraw' => 'Penarikan',
                };

                $feedbackMessage = sprintf(
                    'Transaksi %s sebesar Rp %s berhasil diproses.',
                    $label,
                    number_format($transaction->getAmount(), 2, ',', '.')
                );
                $feedbackType = 'success';
            } catch (RuntimeException | InvalidArgumentException $e) {
                $feedbackMessage = $e->getMessage();
                $feedbackType = 'error';
            }
        }
    }
}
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
            max-width: 720px;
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
    </style>
</head>
<body>
<div class="container">
    <h1>Sistem Manajemen Keuangan Sederhana</h1>

    <?php if ($feedbackMessage !== ''): ?>
        <div class="alert alert-<?= htmlspecialchars($feedbackType, ENT_QUOTES, 'UTF-8') ?>">
            <?= htmlspecialchars($feedbackMessage, ENT_QUOTES, 'UTF-8') ?>
        </div>
    <?php endif; ?>

    <form method="POST" action="">
        <input type="hidden" name="csrf_token" value="<?= htmlspecialchars($_SESSION['csrf_token'], ENT_QUOTES, 'UTF-8') ?>">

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
</div>
</body>
</html>