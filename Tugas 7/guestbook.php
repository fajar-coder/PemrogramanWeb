<?php

declare(strict_types=1);

require_once __DIR__ . '/src/GuestBook.php';

header('X-Content-Type-Options: nosniff');
header('X-Frame-Options: SAMEORIGIN');
header('Referrer-Policy: strict-origin-when-cross-origin');

if (session_status() === PHP_SESSION_NONE) {
    session_set_cookie_params([
        'lifetime' => 0,
        'path'     => '/',
        'httponly' => true,
        'samesite' => 'Lax',
    ]);
    session_start();
}

/**
 * Melakukan sanitasi keluaran HTML untuk mencegah serangan Cross-Site Scripting (XSS).
 */
function e(string $value): string
{
    return htmlspecialchars($value, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
}

/**
 * Memformat stempel waktu SQL menjadi tampilan yang mudah dibaca.
 */
function formatTanggalKirim(string $rawDateTime): string
{
    $timestamp = strtotime($rawDateTime);
    if ($timestamp === false) {
        return $rawDateTime;
    }

    return date('d M Y, H:i', $timestamp);
}

if (empty($_SESSION['csrf_token']) || !is_string($_SESSION['csrf_token'])) {
    $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
}

$guestBook = null;
$dbError   = null;
$entries   = [];

try {
    $guestBook = new GuestBook();
} catch (PDOException $exception) {
    error_log('Koneksi PDO GuestBook gagal: ' . $exception->getMessage());
    $dbError = 'Layanan basis data sedang tidak tersedia. Pastikan layanan MySQL aktif dan coba kembali.';
}

if ($_SERVER['REQUEST_METHOD'] === 'POST' && $guestBook instanceof GuestBook) {
    $submittedToken = isset($_POST['csrf_token']) && is_string($_POST['csrf_token'])
        ? $_POST['csrf_token']
        : '';

    if (!hash_equals($_SESSION['csrf_token'], $submittedToken)) {
        $_SESSION['flash_errors'] = [
            'csrf' => 'Token keamanan CSRF tidak valid atau sesi telah kedaluwarsa. Silakan muat ulang halaman dan coba lagi.',
        ];
        header('Location: guestbook.php', true, 303);
        exit;
    }

    $nama  = isset($_POST['nama']) && is_string($_POST['nama']) ? $_POST['nama'] : '';
    $email = isset($_POST['email']) && is_string($_POST['email']) ? $_POST['email'] : '';
    $pesan = isset($_POST['pesan']) && is_string($_POST['pesan']) ? $_POST['pesan'] : '';

    $errors = $guestBook->validateInput($nama, $email, $pesan);

    if (!empty($errors)) {
        $_SESSION['flash_errors'] = $errors;
        $_SESSION['flash_old']    = [
            'nama'  => $nama,
            'email' => $email,
            'pesan' => $pesan,
        ];
        header('Location: guestbook.php', true, 303);
        exit;
    }

    try {
        $guestBook->addEntry($nama, $email, $pesan);
        $_SESSION['csrf_token']    = bin2hex(random_bytes(32));
        $_SESSION['flash_success'] = 'Terima kasih! Pesan buku tamu Anda berhasil disimpan ke basis data.';
    } catch (PDOException $exception) {
        error_log('Gagal menyimpan entri GuestBook: ' . $exception->getMessage());
        $_SESSION['flash_errors'] = [
            'database' => 'Terjadi gangguan saat menyimpan pesan ke basis data.',
        ];
        $_SESSION['flash_old'] = [
            'nama'  => $nama,
            'email' => $email,
            'pesan' => $pesan,
        ];
    }

    header('Location: guestbook.php', true, 303);
    exit;
}

$flashSuccess = isset($_SESSION['flash_success']) && is_string($_SESSION['flash_success'])
    ? $_SESSION['flash_success']
    : null;
$flashErrors = isset($_SESSION['flash_errors']) && is_array($_SESSION['flash_errors'])
    ? $_SESSION['flash_errors']
    : [];
$oldInput = isset($_SESSION['flash_old']) && is_array($_SESSION['flash_old'])
    ? $_SESSION['flash_old']
    : ['nama' => '', 'email' => '', 'pesan' => ''];

unset($_SESSION['flash_success'], $_SESSION['flash_errors'], $_SESSION['flash_old']);

if ($dbError !== null) {
    $flashErrors['database'] = $dbError;
}

if ($guestBook instanceof GuestBook) {
    try {
        $entries = $guestBook->getAllEntries();
    } catch (PDOException $exception) {
        error_log('Gagal mengambil daftar entri GuestBook: ' . $exception->getMessage());
        $flashErrors['database'] = 'Gagal memuat daftar pesan dari basis data.';
    }
}
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Buku Tamu Digital Perpustakaan</title>
    <style>
        :root {
            --bg-page: #f4f6f9;
            --bg-card: #ffffff;
            --text-primary: #1e293b;
            --text-secondary: #475569;
            --border-color: #cbd5e1;
            --accent: #1d4ed8;
            --accent-hover: #1e40af;
            --danger: #dc2626;
            --danger-bg: #fef2f2;
            --danger-border: #fecaca;
            --success: #15803d;
            --success-bg: #f0fdf4;
            --success-border: #bbf7d0;
        }

        * {
            box-sizing: border-box;
        }

        body {
            margin: 0;
            padding: 2rem 1rem;
            font-family: system-ui, -apple-system, "Segoe UI", Roboto, sans-serif;
            background-color: var(--bg-page);
            color: var(--text-primary);
            line-height: 1.5;
        }

        .container {
            max-width: 960px;
            margin: 0 auto;
            display: grid;
            gap: 1.75rem;
        }

        .header {
            background: var(--bg-card);
            padding: 1.5rem 2rem;
            border-radius: 10px;
            border-left: 5px solid var(--accent);
            box-shadow: 0 1px 3px rgba(15, 23, 42, 0.08);
        }

        .header h1 {
            margin: 0 0 0.25rem;
            font-size: 1.5rem;
        }

        .header p {
            margin: 0;
            color: var(--text-secondary);
            font-size: 0.95rem;
        }

        .alert {
            padding: 0.9rem 1.15rem;
            border-radius: 8px;
            margin-bottom: 1.15rem;
            font-size: 0.92rem;
        }

        .alert-success {
            background-color: var(--success-bg);
            color: var(--success);
            border: 1px solid var(--success-border);
        }

        .alert-danger {
            background-color: var(--danger-bg);
            color: var(--danger);
            border: 1px solid var(--danger-border);
        }

        .alert-danger ul {
            margin: 0.35rem 0 0 1.15rem;
            padding: 0;
        }

        .card {
            background: var(--bg-card);
            padding: 1.75rem 2rem;
            border-radius: 10px;
            box-shadow: 0 1px 3px rgba(15, 23, 42, 0.08);
        }

        .card h2 {
            margin: 0 0 1.25rem;
            font-size: 1.2rem;
            border-bottom: 1px solid #e2e8f0;
            padding-bottom: 0.65rem;
        }

        .form-grid {
            display: grid;
            grid-template-columns: 1fr 1fr;
            gap: 1rem;
        }

        .form-group {
            margin-bottom: 1rem;
        }

        .form-group.full-width {
            grid-column: 1 / -1;
        }

        label {
            display: block;
            font-weight: 600;
            margin-bottom: 0.35rem;
            font-size: 0.9rem;
        }

        input[type="text"],
        input[type="email"],
        textarea {
            width: 100%;
            padding: 0.65rem 0.85rem;
            border: 1px solid var(--border-color);
            border-radius: 6px;
            font-size: 0.95rem;
            font-family: inherit;
        }

        input.is-invalid,
        textarea.is-invalid {
            border-color: var(--danger);
        }

        input:focus,
        textarea:focus {
            outline: none;
            border-color: var(--accent);
            box-shadow: 0 0 0 3px rgba(29, 78, 216, 0.15);
        }

        textarea {
            min-height: 110px;
            resize: vertical;
        }

        .field-hint {
            display: block;
            color: var(--text-secondary);
            font-size: 0.8rem;
            margin-top: 0.25rem;
        }

        .field-error {
            display: block;
            color: var(--danger);
            font-size: 0.83rem;
            margin-top: 0.3rem;
        }

        .btn-submit {
            background-color: var(--accent);
            color: #ffffff;
            border: none;
            padding: 0.7rem 1.4rem;
            border-radius: 6px;
            font-size: 0.95rem;
            font-weight: 600;
            cursor: pointer;
        }

        .btn-submit:hover {
            background-color: var(--accent-hover);
        }

        .table-wrapper {
            overflow-x: auto;
        }

        table {
            width: 100%;
            border-collapse: collapse;
            font-size: 0.92rem;
        }

        th,
        td {
            padding: 0.75rem 0.9rem;
            text-align: left;
            border-bottom: 1px solid #e2e8f0;
            vertical-align: top;
        }

        th {
            background-color: #f8fafc;
            font-weight: 600;
            color: var(--text-secondary);
        }

        .col-no {
            width: 52px;
        }

        .col-date {
            white-space: nowrap;
            color: var(--text-secondary);
            font-size: 0.86rem;
        }

        .empty-state {
            text-align: center;
            color: var(--text-secondary);
            padding: 1.5rem;
        }

        @media (max-width: 640px) {
            .form-grid {
                grid-template-columns: 1fr;
            }
        }
    </style>
</head>
<body>
    <main class="container">
        <header class="header">
            <h1>Buku Tamu Digital Perpustakaan</h1>
            <p>Silakan tinggalkan kesan, saran, atau keperluan kunjungan Anda di bawah ini.</p>
        </header>

        <section class="card" aria-labelledby="form-heading">
            <h2 id="form-heading">Formulir Pengisian Buku Tamu</h2>

            <?php if ($flashSuccess !== null): ?>
                <div class="alert alert-success" role="status">
                    <?= e($flashSuccess) ?>
                </div>
            <?php endif; ?>

            <?php if (!empty($flashErrors)): ?>
                <div class="alert alert-danger" role="alert">
                    <strong>Gagal menyimpan pesan:</strong>
                    <ul>
                        <?php foreach ($flashErrors as $errorMessage): ?>
                            <li><?= e((string) $errorMessage) ?></li>
                        <?php endforeach; ?>
                    </ul>
                </div>
            <?php endif; ?>

            <form method="POST" action="guestbook.php">
                <input type="hidden" name="csrf_token" value="<?= e($_SESSION['csrf_token']) ?>">

                <div class="form-grid">
                    <div class="form-group">
                        <label for="nama">Nama Lengkap</label>
                        <input
                            type="text"
                            id="nama"
                            name="nama"
                            value="<?= e((string) ($oldInput['nama'] ?? '')) ?>"
                            class="<?= isset($flashErrors['nama']) ? 'is-invalid' : '' ?>"
                            placeholder="Masukkan nama lengkap"
                            maxlength="100"
                            required
                        >
                        <?php if (isset($flashErrors['nama'])): ?>
                            <span class="field-error"><?= e((string) $flashErrors['nama']) ?></span>
                        <?php endif; ?>
                    </div>

                    <div class="form-group">
                        <label for="email">Alamat Email</label>
                        <input
                            type="email"
                            id="email"
                            name="email"
                            value="<?= e((string) ($oldInput['email'] ?? '')) ?>"
                            class="<?= isset($flashErrors['email']) ? 'is-invalid' : '' ?>"
                            placeholder="nama@contoh.ac.id"
                            maxlength="150"
                            required
                        >
                        <?php if (isset($flashErrors['email'])): ?>
                            <span class="field-error"><?= e((string) $flashErrors['email']) ?></span>
                        <?php endif; ?>
                    </div>

                    <div class="form-group full-width">
                        <label for="pesan">Pesan / Kesan Kunjungan</label>
                        <textarea
                            id="pesan"
                            name="pesan"
                            class="<?= isset($flashErrors['pesan']) ? 'is-invalid' : '' ?>"
                            placeholder="Tulis pesan minimal 5 karakter..."
                            minlength="5"
                            required
                        ><?= e((string) ($oldInput['pesan'] ?? '')) ?></textarea>
                        <span class="field-hint">Minimal 5 karakter (spasi di awal dan akhir tidak dihitung).</span>
                        <?php if (isset($flashErrors['pesan'])): ?>
                            <span class="field-error"><?= e((string) $flashErrors['pesan']) ?></span>
                        <?php endif; ?>
                    </div>
                </div>

                <button type="submit" class="btn-submit">Kirim Pesan</button>
            </form>
        </section>

        <section class="card" aria-labelledby="list-heading">
            <h2 id="list-heading">Daftar Pesan Pengunjung (<?= count($entries) ?>)</h2>
            <div class="table-wrapper">
                <table>
                    <thead>
                        <tr>
                            <th class="col-no">No</th>
                            <th>Nama</th>
                            <th>Email</th>
                            <th>Pesan</th>
                            <th>Tanggal Kirim</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php if (empty($entries)): ?>
                            <tr>
                                <td colspan="5" class="empty-state">Belum ada pesan buku tamu yang tercatat.</td>
                            </tr>
                        <?php else: ?>
                            <?php foreach ($entries as $index => $entry): ?>
                                <tr>
                                    <td><?= $index + 1 ?></td>
                                    <td><?= e((string) $entry['nama']) ?></td>
                                    <td><?= e((string) $entry['email']) ?></td>
                                    <td><?= nl2br(e((string) $entry['pesan'])) ?></td>
                                    <td class="col-date"><?= e(formatTanggalKirim((string) $entry['tanggal_kirim'])) ?></td>
                                </tr>
                            <?php endforeach; ?>
                        <?php endif; ?>
                    </tbody>
                </table>
            </div>
        </section>
    </main>
</body>
</html>