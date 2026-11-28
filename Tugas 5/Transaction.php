<?php

declare(strict_types=1);

/**
 * Kelas Transaction merepresentasikan entitas transaksi keuangan
 * dengan penerapan tipe data ketat dan enkapsulasi OOP.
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

        // Validasi jenis transaksi menggunakan ekspresi match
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
}