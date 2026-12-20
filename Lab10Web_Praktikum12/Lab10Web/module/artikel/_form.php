<?php
defined('APP') or exit;

/** Membuat form artikel memakai class Form. */
function buatFormArtikel(array $opsiKategori, $submit = 'Simpan')
{
    $form = new Form('', $submit);
    $form->addField('csrf', '', 'hidden', [], ['default' => csrf_token()]);
    $form->addField('judul', 'Judul', 'text', [], ['required' => true]);
    $form->addField('kategori_id', 'Kategori', 'select', $opsiKategori, ['required' => true]);
    $form->addField('status', 'Status', 'radio',
        ['draft' => 'Draft', 'publish' => 'Publish'], ['default' => 'draft']);
    $form->addField('tag', 'Tag', 'text', [], ['placeholder' => 'pisahkan dengan koma']);
    $form->addField('isi', 'Isi', 'textarea', [], ['required' => true]);
    return $form;
}

/** Validasi server-side. Mengembalikan [nilai, error]. */
function validasiArtikel(array $in, array $opsiKategori)
{
    $v = [
        'judul'       => trim($in['judul'] ?? ''),
        'kategori_id' => trim($in['kategori_id'] ?? ''),
        'status'      => $in['status'] ?? 'draft',
        'tag'         => trim($in['tag'] ?? ''),
        'isi'         => trim($in['isi'] ?? ''),
    ];
    $err = [];

    if ($v['judul'] === '') {
        $err['judul'] = 'Judul wajib diisi.';
    } elseif (mb_strlen($v['judul']) > 200) {
        $err['judul'] = 'Judul maksimal 200 karakter.';
    }
    if ($v['kategori_id'] === '' || !isset($opsiKategori[$v['kategori_id']])) {
        $err['kategori_id'] = 'Pilih kategori yang valid.';
    }
    if (!in_array($v['status'], ['draft', 'publish'], true)) {
        $err['status'] = 'Status tidak valid.';
    }
    if (mb_strlen($v['tag']) > 200) {
        $err['tag'] = 'Tag maksimal 200 karakter.';
    }
    if ($v['isi'] === '') {
        $err['isi'] = 'Isi wajib diisi.';
    }
    return [$v, $err];
}

/** Opsi select kategori: id => nama. */
function opsiKategori(Database $db)
{
    $opsi = ['' => '-- Pilih kategori --'];
    foreach ($db->getKategori() as $k) {
        $opsi[$k['id']] = $k['nama'];
    }
    return $opsi;
}
