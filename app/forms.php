<?php
declare(strict_types=1);
function old(string $name,mixed $fallback=''): string {
    return e(isset($_POST[$name])?strvalSafe($_POST[$name]):$fallback);
}
function inputField(string $key,string $label,string $ph,int $length,mixed $value='',string $type='text',string $extra='required'): void {
    echo '<label>'.e($label).'<input type="'.$type.'" name="'.$key.'" placeholder="'.e($ph).'" maxlength="'.$length.'" value="'.old($key,$value).'" '.$extra.'></label>';
}
function photoField(string $key,string $label,?string $path,string $remove): void { ?>
<div class="upload">
<?php if($path):?><img width="86" height="68" src="<?=e(mediaPath($path,true))?>" alt="<?=e($label)?> saat ini"><?php endif?>
<label><?=e($label)?><input type="file" name="<?=e($key)?>" accept="image/jpeg,image/png,image/webp"></label>
<?php if($path):?><label class="check"><input type="checkbox" name="<?=e($remove)?>"> Hapus</label><?php endif?>
</div>
<?php }
function identityFields(?array $u): void {
    inputField('name','Nama lengkap','Nama kamu',70,$u['name']??'','text','required minlength="2" autocomplete="name"');
    echo '<div class="pair">';
    inputField('major','Jurusan','Informatika',90,$u['major']??'');
    inputField('batch_year','Angkatan','2024',4,$u['batch_year']??'','number','required min="1980" max="'.date('Y').'"');
    echo '</div>';
    inputField('whatsapp','Nomor WhatsApp','081234567890',25,$u['whatsapp']??'','tel','required autocomplete="tel"');
    echo '<small>Nomor ini akan terlihat oleh pengunjung melalui tautan WhatsApp jasa kamu.</small>';
}
$login=$path==='/login';
$register=$path==='/register';
$profile=$path==='/dashboard/profil';
$auth=$login||$register;
$title=$login?'Masuk':($register?'Buka jasa di JasaKampus':($profile?'Edit profil':($current?'Edit jasa':'Tambah jasa')));
pageStart($title);
?>
<div class="formwrap <?=$auth?'auth':''?>">
<?php if(!$auth):?><a class="back" href="/dashboard"><?=icon('back',18)?> Dashboard</a><?php endif?>
<section class="panel"><h1><?=e($title)?></h1>
<?php if($auth):?><p class="muted"><?=$login?'Kelola jasa dan profil penyedia kamu.':'Buat akun penyedia untuk menawarkan keahlianmu.'?></p><?php endif?>
<form class="stack" method="post" <?=$auth?'':'enctype="multipart/form-data"'?>>
<?=csrf()?>
<?php if($auth):
    if($register) identityFields(null);
    inputField('email','Email','nama@email.com',190,'','email','required autocomplete="email"');?>
    <label>Kata sandi<input type="password" required name="password" maxlength="72" autocomplete="<?=$login?'current-password':'new-password'?>" <?=$login?'':'minlength="10"'?> placeholder="<?=$login?'Masukkan kata sandi':'Minimal 10 karakter'?>"></label>
    <button class="btn primary full"><?=$login?'Masuk':'Daftar sebagai penyedia'?></button>
    <div class="center"><?=$login?'Belum punya akun? <a href="/register">Daftar</a>':'Sudah punya akun? <a href="/login">Masuk</a>'?></div>
<?php elseif($profile):
    photoField('avatar','Foto profil',$me['avatar'],'remove_avatar');?>
    <small>JPG, PNG, atau WebP. Maksimal 2 MB.</small>
    <?php identityFields($me); ?>
    <label>Bio singkat<textarea name="bio" maxlength="500" placeholder="Ceritakan keahlian dan pengalamanmu"><?=old('bio',$me['bio'])?></textarea></label>
    <button class="btn primary">Simpan profil</button>
<?php else:
    $s=$current??[];
    if($s) echo '<input type="hidden" name="version" value="'.old('version',$s['version']).'">';
    inputField('title','Judul jasa','Contoh, Desain poster acara kampus',100,$s['title']??'','text','required minlength="5"');?>
    <label>Kategori<select name="category_id" required><option value="">Pilih kategori</option>
    <?php foreach(rows('SELECT * FROM categories ORDER BY id') as $c):?>
    <option value="<?=$c['id']?>" <?=old('category_id',$s['category_id']??'')==(string)$c['id']?'selected':''?>><?=e($c['name'])?></option>
    <?php endforeach?></select></label>
    <label>Deskripsi<textarea name="description" required minlength="20" maxlength="3000" placeholder="Jelaskan apa yang klien dapat dan apa yang perlu disiapkan."><?=old('description',$s['description']??'')?></textarea></label>
    <div class="pair">
    <?php inputField('price_start','Harga mulai (Rp)','35000',10,$s['price_start']??'','number','required min="1" max="1000000000"');
    inputField('price_max','Maksimum (opsional)','75000',10,$s['price_max']??'','number','min="1" max="1000000000"');?>
    </div><div class="pair">
    <?php inputField('price_unit','Harga per','proyek, jam, atau sesi',30,$s['price_unit']??'');
    inputField('turnaround_time','Waktu pengerjaan','2 hari',45,$s['turnaround_time']??'');?>
    </div>
    <h3>Portofolio</h3><small>Isi minimal satu gambar atau tautan. Gambar pertama jadi sampul. Gunakan JPG, PNG, atau WebP hingga 2 MB per gambar dan 13 MP.</small>
    <?php for($i=0;$i<3;$i++) photoField("photo$i",'Gambar '.($i+1),photos($s)[$i]??null,"remove$i");
    inputField('portfolio_url','Tautan karya','https://...',500,$s['portfolio_url']??'','url','pattern="https://.+"');?>
    <p class="notice">Setelah disimpan, jasa akan tampil di katalog setelah disetujui admin. Jasa yang diedit akan ditinjau ulang.</p>
    <button class="btn primary">Kirim untuk ditinjau</button>
<?php endif?>
</form></section></div>
<?php pageEnd();
