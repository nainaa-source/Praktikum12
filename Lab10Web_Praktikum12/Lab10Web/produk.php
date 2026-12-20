<?php
// Latihan Pengayaan A - class Produk
class Produk
{
    private $kode;
    private $nama;
    private $harga;
    private $stok;

    public function __construct($kode, $nama, $harga, $stok)
    {
        $this->kode = $kode;
        $this->nama = $nama;
        $this->harga = max(0, (int)$harga);
        $this->stok = max(0, (int)$stok);
    }

    public function ubahHarga($hargaBaru)
    {
        if ($hargaBaru >= 0) {
            $this->harga = (int)$hargaBaru;
        }
    }

    public function tambahStok($jumlah)
    {
        if ($jumlah > 0) {
            $this->stok += (int)$jumlah;
        }
    }

    public function tampilkanInfo()
    {
        echo "Kode: " . htmlspecialchars($this->kode) . "<br>";
        echo "Nama: " . htmlspecialchars($this->nama) . "<br>";
        echo "Harga: Rp " . number_format($this->harga, 0, ',', '.') . "<br>";
        echo "Stok: " . $this->stok . "<br><br>";
    }
}

$p = new Produk("P001", "Keyboard Mekanik", 450000, 10);
echo "<h3>Awal</h3>";
$p->tampilkanInfo();
$p->ubahHarga(425000);
$p->tambahStok(5);
echo "<h3>Setelah ubahHarga() dan tambahStok()</h3>";
$p->tampilkanInfo();
