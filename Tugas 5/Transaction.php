<?php

declare(strict_types=1);

/**
 * Kelas Transaction merepresentasikan entitas transaksi keuangan
 * dengan penerapan tipe data ketat, enkapsulasi OOP, dan pemrosesan saldo sesi.
 */
class Transaction
{
    /**
     * Konstruktor dengan Constructor Property Promotion (PHP 8.0+).
     *
     * @param string $id     ID unik transaksi
     * @param string $type   Jenis transaksi ('deposit' atau 'withdraw')
     * @param float  $amount Nominal transaksi (desimal positif)
     *
     * @throws InvalidArgumentException Jika jenis transaksi atau nominal tidak valid
     */
    public function __construct(
        private string $id,
        private string $type,
        private float $amount
    ) {
        $this->id = trim($this->id);
        $this->type = strtolower(trim($this->type));
        $this->amount = round($this->amount, 2);

        if ($this->id === '') {
            throw new InvalidArgumentException('ID transaksi tidak boleh kosong.');
        }

        $isValidType = match ($this->type) {
            'deposit', 'withdraw' => true,
            default => false,
        };

        if (!$isValidType) {
            throw new InvalidArgumentException('Jenis transaksi harus berupa deposit atau withdraw.');
        }

        if (!is_finite($this->amount) || $this->amount <= 0.0) {
            throw new InvalidArgumentException('Jumlah transaksi harus berupa angka desimal positif.');
        }
    }

    /**
     * Memproses transaksi terhadap saldo yang tersimpan di dalam sesi.
     * Menambah saldo jika deposit, dan menolak penarikan jika saldo tidak mencukupi.
     *
     * @return float Saldo terbaru setelah transaksi diproses
     *
     * @throws RuntimeException         Jika saldo sesi tidak mencukupi untuk penarikan
     * @throws InvalidArgumentException Jika jenis transaksi tidak dikenali
     */
    public function process(): float
    {
        if (session_status() === PHP_SESSION_NONE) {
            session_start();
        }

        $currentBalance = round((float) ($_SESSION['balance'] ?? 0.0), 2);

        $updatedBalance = match ($this->type) {
            'deposit' => round($currentBalance + $this->amount, 2),
            'withdraw' => $this->amount <= $currentBalance
                ? round($currentBalance - $this->amount, 2)
                : throw new RuntimeException('Penarikan ditolak: saldo dalam sesi tidak mencukupi.'),
            default => throw new InvalidArgumentException('Jenis transaksi tidak valid.'),
        };

        $_SESSION['balance'] = $updatedBalance;

        return $updatedBalance;
    }

    /**
     * Mengambil ID transaksi.
     */
    public function getId(): string
    {
        return $this->id;
    }

    /**
     * Mengambil jenis transaksi.
     */
    public function getType(): string
    {
        return $this->type;
    }

    /**
     * Mengambil nominal transaksi.
     */
    public function getAmount(): float
    {
        return $this->amount;
    }

    /**
     * Mengonversi data transaksi menjadi array asosiatif untuk penyimpanan sesi.
     *
     * @return array{id: string, type: string, amount: float}
     */
    public function toArray(): array
    {
        return [
            'id' => $this->id,
            'type' => $this->type,
            'amount' => $this->amount,
        ];
    }
}