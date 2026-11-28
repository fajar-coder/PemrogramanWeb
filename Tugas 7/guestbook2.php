<?php

declare(strict_types=1);

require_once __DIR__ . '/GuestBook.php';

$guestBook = new GuestBook();
$entries   = $guestBook->getAllEntries();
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
            --success: #15803d;
            --success-bg: #f0fdf4;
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
            <form method="POST" action="guestbook.php">
                <div class="form-grid">
                    <div class="form-group">
                        <label for="nama">Nama Lengkap</label>
                        <input type="text" id="nama" name="nama" placeholder="Masukkan nama lengkap" required>
                    </div>

                    <div class="form-group">
                        <label for="email">Alamat Email</label>
                        <input type="email" id="email" name="email" placeholder="nama@contoh.ac.id" required>
                    </div>

                    <div class="form-group full-width">
                        <label for="pesan">Pesan / Kesan Kunjungan</label>
                        <textarea id="pesan" name="pesan" placeholder="Tulis pesan minimal 5 karakter..." minlength="5" required></textarea>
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
                            <th>No</th>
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
                                    <td><?= htmlspecialchars((string) $entry['nama'], ENT_QUOTES, 'UTF-8') ?></td>
                                    <td><?= htmlspecialchars((string) $entry['email'], ENT_QUOTES, 'UTF-8') ?></td>
                                    <td><?= nl2br(htmlspecialchars((string) $entry['pesan'], ENT_QUOTES, 'UTF-8')) ?></td>
                                    <td><?= htmlspecialchars((string) $entry['tanggal_kirim'], ENT_QUOTES, 'UTF-8') ?></td>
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