<?php

class Bayar_C extends Controller
{
    public function daftarPembayaran()
    {
        $email = $this->session->userdata('EmailPlg');
        if (!$email) {
            echo "<script>
            alert('Silakan login terlebih dahulu!');
            window.history.back();
        </script>";
            exit;
        }
        $cekdata = $this->load->model('m_shop/Sewa_M');
        $sewa = $this->load->model('m_shop/Bayar_M');
        $dt['dtsewa'] = $sewa->daftarPembayaran($email);
        $dt['dtkeranjang'] = $cekdata->DataKeranjang($this->session->userdata('EmailPlg'));
        $this->load->view('layoutshop/headershop', $dt);
        $this->load->view('layoutshop/menushop');
        $this->load->view('v_master_shop/daftarbayar_view', $dt);
        $this->load->view('layoutshop/footershop');
    }

    public function pembayaran()
{
    // Cek login pelanggan
    $email = $this->session->userdata('EmailPlg');

    if (!$email) {
        echo "<script>
            alert('Silakan login terlebih dahulu!');
            window.history.back();
        </script>";
        exit;
    }

    $cekdata = $this->load->model('m_shop/Sewa_M');
    $sewa = $this->load->model('m_shop/Bayar_M');

    $dt['kdbyr'] = $sewa->buat_kode_bayar();
    $dt['dtbayar'] = $sewa->databyr($email);

    if (empty($dt['dtbayar'])) {
    echo "<script>
        alert('Data sewa tidak ditemukan!');
        window.history.back();
    </script>";
    exit;
}

    $total = 0;

    foreach ($dt['dtbayar'] as $row) {
        $total = $total + ($row['hrg_sewa'] * $row['n_hari']);
    }

    $dt['total_sewa'] = $total;
    $dt['dp'] = $total * (30 / 100);
    $dt['sisa'] = $total - $dt['dp'];

    $dt['dtkeranjang'] = $cekdata->DataKeranjang(
        $this->session->userdata('EmailPlg')
    );

    $this->load->view('layoutshop/headershop', $dt);
    $this->load->view('layoutshop/menushop');
    $this->load->view('v_master_shop/bayar_view', $dt);
    $this->load->view('layoutshop/footershop');
}
public function simpanPembayaran()
{
    if ($_SERVER['REQUEST_METHOD'] != 'POST') {
        echo "Akses tidak valid.";
        exit;
    }

    $kode_bayar = $_POST['kode_bayar'];
    $kode_sewa  = $_POST['kode_sewa'];
    $nominal    = $_POST['nominal'];
    $mtode_byr  = $_POST['mtode_byr'];

    if (!isset($_FILES['ft_byr']) || $_FILES['ft_byr']['error'] != 0) {
        echo "<script>
            alert('Bukti pembayaran gagal diupload!');
            window.history.back();
        </script>";
        exit;
    }

    $file = $_FILES['ft_byr'];
    $ekstensi = strtolower(pathinfo($file['name'], PATHINFO_EXTENSION));

    if (!in_array($ekstensi, ['jpg', 'jpeg', 'png']) || $file['size'] > 2 * 1024 * 1024) {
        echo "<script>
            alert('Format harus JPG, JPEG, PNG dan maksimal 2 MB!');
            window.history.back();
        </script>";
        exit;
    }

    $folder = 'img/';

    if (!is_dir($folder)) {
        mkdir($folder, 0777, true);
    }

    $nama_file = $kode_bayar . '.' . $ekstensi;
    $tujuan = $folder . $nama_file;

    if (!move_uploaded_file($file['tmp_name'], $tujuan)) {
        echo "<script>
            alert('Gagal menyimpan file bukti pembayaran!');
            window.history.back();
        </script>";
        exit;
    }

    $sewa = $this->load->model('m_shop/Bayar_M');

    $hasil = $sewa->simpanPembayaran(
        $kode_bayar,
        $kode_sewa,
        $nama_file,
        $mtode_byr,
        $nominal
    );

    if ($hasil) {
        echo "<script>
            alert('Bukti pembayaran berhasil dikirim!');
            window.location.href = '" . base_url('Bayar_C/daftarPembayaran') . "';
        </script>";
    } else {
        if (file_exists($tujuan)) {
            unlink($tujuan);
        }

        echo "<script>
            alert('Data pembayaran gagal disimpan!');
            window.history.back();
        </script>";
    }
}
}