<?php
defined('APP') or exit;

function buatFormKategori($submit = 'Simpan')
{
    $form = new Form('', $submit);
    $form->addField('csrf', '', 'hidden', [], ['default' => csrf_token()]);
    $form->addField('nama', 'Nama Kategori', 'text', [], ['required' => true]);
    return $form;
}

function validasiKategori(array $in)
{
    $v = ['nama' => trim($in['nama'] ?? '')];
    $err = [];
    if ($v['nama'] === '') {
        $err['nama'] = 'Nama kategori wajib diisi.';
    } elseif (mb_strlen($v['nama']) > 100) {
        $err['nama'] = 'Nama kategori maksimal 100 karakter.';
    }
    return [$v, $err];
}
