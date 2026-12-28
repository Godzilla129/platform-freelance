<?php
declare(strict_types=1);
class InvalidInput extends RuntimeException {}
function check(bool $ok, string $message): void {
    if (!$ok) throw new InvalidInput($message);
}
function field(string $key, string $label, int $max, int $min=1): string {
    $value = trim(strvalSafe($_POST[$key]??null));
    check(mb_check_encoding($value,'UTF-8') && mb_strlen($value)>=$min && mb_strlen($value)<=$max && !str_contains($value,"\0"),
        "$label harus berisi {$min}–{$max} karakter.");
    return $value;
}
function number(string $key,string $label,int $min=1,int $max=1000000000): int {
    $n=filter_var($_POST[$key]??'',FILTER_VALIDATE_INT,['options'=>['min_range'=>$min,'max_range'=>$max]]);
    check($n!==false, "$label harus berupa angka antara $min dan $max.");
    return $n;
}
function rate(string $kind,int $max,int $seconds=900): void {
    $now=time();
    $key=hash('sha256',$kind.'|'.$_SERVER['REMOTE_ADDR'].'|'.intdiv($now,$seconds));
    $sql='INSERT INTO limits_log (bucket,hits,expires) VALUES (?,1,?) ';
    run($sql.(mysqlDriver()?'ON DUPLICATE KEY UPDATE hits=hits+1':'ON CONFLICT(bucket) DO UPDATE SET hits=hits+1'),[$key,$now+$seconds]);
    if (random_int(1,50)===1) run('DELETE FROM limits_log WHERE expires<?',[$now]);
    check(one('SELECT hits FROM limits_log WHERE bucket=?',[$key])['hits']<=$max,'Terlalu banyak percobaan. Coba lagi beberapa menit lagi.');
}
function identity(): array {
    $wa=preg_replace('/[ ().+-]/','',field('whatsapp','Nomor WhatsApp',25));
    $wa=preg_replace('/^(?:0|62)?8/','628',$wa);
    check((bool)preg_match('/^628[1-9][0-9]{7,10}$/D',$wa),'Masukkan nomor WhatsApp Indonesia yang aktif, misalnya 081234567890.');
    return [field('name','Nama',70,2),field('major','Jurusan',90,2),number('batch_year','Angkatan',1980,(int)date('Y')),$wa];
}
function authAction(bool $register): never {
    rate($register?'join':'login',$register?6:15);
    $email=strtolower(field('email','Email',190));
    check((bool)filter_var($email,FILTER_VALIDATE_EMAIL),'Periksa kembali alamat email.');
    $pass=strvalSafe($_POST['password']??null);
    check(!str_contains($pass,"\0") && strlen($pass)<=72,'Kata sandi maksimal 72 byte.');
    if ($register) {
        check(mb_strlen($pass)>=10,'Gunakan minimal 10 karakter untuk kata sandi.');
        $identity=identity();
        check(!one('SELECT id FROM users WHERE email=?',[$email]),'Email ini sudah digunakan. Coba masuk.');
        run('INSERT INTO users(name,major,batch_year,whatsapp,email,password_hash,created_at) VALUES (?,?,?,?,?,?,?)',
            [...$identity,$email,password_hash($pass,PASSWORD_DEFAULT),time()]);
        $id=(int)db()->lastInsertId();
    } else {
        $user=one('SELECT * FROM users WHERE email=? AND demo=0',[$email]);
        $ok=password_verify($pass,$user['password_hash']??'$2y$12$4Yz0xraNm2QqEdM4mV2d5u.8vgjFt1R2hxsztHryW46o1h/iH2Yxm');
        check($user && $ok,'Email atau kata sandi kurang tepat.');
        check(!$user['blocked'],'Akun ini diblokir. Hubungi admin JasaKampus.');
        $id=(int)$user['id'];
    }
    session_regenerate_id(true);
    $_SESSION=['uid'=>$id,'csrf'=>bin2hex(random_bytes(32)),'last'=>time()];
    go('/dashboard',$register?'Akun siap. Sekarang kamu bisa menambahkan jasa pertamamu.':'');
}

function encodeWebp(GdImage $image,int $limit): string {
    $ratio=min(1,$limit/max(imagesx($image),imagesy($image)));
    if ($ratio<1) $image=imagescale($image,max(1,(int)(imagesx($image)*$ratio)),max(1,(int)(imagesy($image)*$ratio)),IMG_BICUBIC);
    ob_start();
    $ok=imagewebp($image,null,84);
    $bytes=ob_get_clean();
    check($ok && strlen($bytes)>10,'Gambar gagal diproses.');
    return $bytes;
}
function upload(string $key): ?string {
    $f=$_FILES[$key]??null;
    if (!$f || $f['error']===UPLOAD_ERR_NO_FILE) return null;
    check(!in_array($f['error'],[UPLOAD_ERR_NO_TMP_DIR,UPLOAD_ERR_CANT_WRITE,UPLOAD_ERR_EXTENSION],true),'Server belum bisa menyimpan gambar. Hubungi pengelola.');
    check($f['error']===UPLOAD_ERR_OK && is_uploaded_file($f['tmp_name']) && $f['size']<=2097152,'Ukuran setiap gambar maksimal 2 MB.');
    $info=@getimagesize($f['tmp_name']);
    check($info && in_array($info[2],[IMAGETYPE_JPEG,IMAGETYPE_PNG,IMAGETYPE_WEBP],true)
        && $info[0]*$info[1]<=13000000 && max($info[0],$info[1])<=6000,'Gunakan JPG, PNG, atau WebP hingga 13 megapiksel dan panjang sisi maksimal 6.000 piksel.');
    $img=@imagecreatefromstring(file_get_contents($f['tmp_name']));
    check((bool)$img,'Gambar rusak atau tidak didukung.');
    $id=bin2hex(random_bytes(20));
    $stmt=db()->prepare('INSERT INTO media(id,original,preview) VALUES (?,?,?)');
    $stmt->bindValue(1,$id);
    $stmt->bindValue(2,encodeWebp($img,$key==='avatar'?480:1600),PDO::PARAM_LOB);
    $stmt->bindValue(3,encodeWebp($img,$key==='avatar'?100:640),PDO::PARAM_LOB);
    $stmt->execute();
    return $id;
}
function saveProfile(array $me): never {
    $data=identity();
    $bio=field('bio','Bio',500,0);
    atomic(function() use ($me,$data,$bio){
        $photo=upload('avatar')??(isset($_POST['remove_avatar'])?null:$me['avatar']);
        run('UPDATE users SET name=?,major=?,batch_year=?,whatsapp=?,bio=?,avatar=? WHERE id=?',
            [...$data,$bio,$photo,$me['id']]);
        if ($photo!==$me['avatar']) eraseMedia([$me['avatar']]);
    });
    go('/dashboard/profil','Profil kamu sudah diperbarui.');
}
function saveService(array $me,?array $current): never {
    $cat=number('category_id','Kategori');
    check((bool)one('SELECT id FROM categories WHERE id=?',[$cat]),'Pilih kategori yang tersedia.');
    $price=number('price_start','Harga minimum');
    $max=($_POST['price_max']??'')===''?null:number('price_max','Harga maksimum',$price);
    $url=field('portfolio_url','Tautan karya',500,0);
    check(!$url || (filter_var($url,FILTER_VALIDATE_URL) && str_starts_with($url,'https://')
        && !isset(parse_url($url)['user'])),'Gunakan tautan portofolio dengan awalan https://');
    $data=[$cat,field('title','Judul',100,5),field('description','Deskripsi',3000,20),$price,$max,
        field('price_unit','Satuan',30),field('turnaround_time','Waktu pengerjaan',45),$url];
    atomic(function() use ($current,$me,$data,$url){
        $old=photos($current??[]);
        $pics=[];
        for($i=0;$i<3;$i++) {
            $pic=upload("photo$i")??(isset($_POST["remove$i"])?null:($old[$i]??null));
            if ($pic) $pics[]=$pic;
        }
        check((bool)$pics || $url!=='','Tambahkan minimal satu gambar atau tautan portofolio.');
        $data[]=json_encode($pics);
        if ($current) {
            $serviceId=$current['id'];
            $q=run("UPDATE services SET category_id=?,title=?,description=?,price_start=?,price_max=?,price_unit=?,
                turnaround_time=?,portfolio_url=?,images=?,status='pending',version=version+1 WHERE id=? AND user_id=? AND version=?",
                [...$data,$current['id'],$me['id'],number('version','Versi')]);
            check($q->rowCount()===1,'Jasa berubah di tab lain. Muat ulang halaman.');
            eraseMedia(array_diff($old,$pics));
        } else {
            run('INSERT INTO services(category_id,title,description,price_start,price_max,price_unit,
                turnaround_time,portfolio_url,images,user_id,created_at) VALUES (?,?,?,?,?,?,?,?,?,?,?)',[...$data,$me['id'],time()]);
            $serviceId=db()->lastInsertId();
        }
        foreach(array_diff($pics,$old) as $pic) {
            run('INSERT INTO service_media(media_id,service_id) VALUES (?,?)',[$pic,$serviceId]);
        }
    });
    go('/dashboard','Jasa tersimpan dan menunggu persetujuan admin.');
}
function adminAction(): never {
    $action=field('action','Aksi',30);
    if ($action==='moderate') {
        $state=field('status','Status',12);
        check(in_array($state,['approved','hidden'],true),'Status tidak dikenal.');
        $result=run('UPDATE services SET status=?,version=version+1 WHERE id=? AND version=?',
            [$state,number('id','Jasa'),number('version','Versi')]);
        check($result->rowCount()===1,'Data jasa sudah berubah. Periksa kembali.');
    } elseif ($action==='resolve') {
        run('UPDATE reports SET resolved=1 WHERE id=?',[number('id','Laporan')]);
    } elseif ($action==='delete-category') {
        $id=number('id','Kategori');
        check(!one('SELECT id FROM services WHERE category_id=? LIMIT 1',[$id]),'Kategori masih digunakan oleh jasa.');
        check(count(rows('SELECT id FROM categories LIMIT 2'))>1,'Sisakan minimal satu kategori.');
        run('DELETE FROM categories WHERE id=?',[$id]);
    } elseif ($action==='category') {
        $name=field('name','Kategori',40,2);
        $id=isset($_POST['id'])?number('id','Kategori'):0;
        check(!one('SELECT id FROM categories WHERE lower(name)=lower(?) AND id<>?',[$name,$id]),'Nama kategori sudah dipakai.');
        if ($id) run('UPDATE categories SET name=? WHERE id=?',[$name,$id]);
        else run('INSERT INTO categories(name,slug) VALUES (?,?)',[$name,'kat-'.bin2hex(random_bytes(6))]);
    } else fail(400);
    go('/admin','Perubahan disimpan.');
}
function userAction(): never {
    $action=field('action','Aksi',10);
    if (!in_array($action,['block','unblock'],true)) fail(400);
    $id=number('id','Pengguna');
    $user=one('SELECT name,role,demo FROM users WHERE id=?',[$id]);
    check((bool)$user,'Pengguna tidak ditemukan.');
    if ($action==='block') {
        check($user['role']!=='admin','Akun admin tidak bisa diblokir.');
        check(!$user['demo'],'Akun contoh tidak bisa diblokir.');
        run("UPDATE users SET blocked=1 WHERE id=? AND role<>'admin'",[$id]);
    } else run('UPDATE users SET blocked=0 WHERE id=?',[$id]);
    $back=array_filter(['q'=>mb_substr(strvalSafe($_GET['q']??''),0,100),'page'=>max(1,min(100000,(int)strvalSafe($_GET['page']??'')))],fn($v)=>$v!=='' && $v!==1);
    go('/pengguna'.($back?'?'.http_build_query($back):''),$user['name'].($action==='block'?' sudah diblokir.':' sudah dibuka blokirnya.'));
}
function handlePost(string $path, ?array $me, ?array $current): never {
    if (!hash_equals($_SESSION['csrf'],strvalSafe($_POST['csrf']??''))) fail(403,'Formulir kedaluwarsa atau unggahan terlalu besar. Muat ulang halaman.');
    if ($path==='/logout') {
        $_SESSION=[];
        session_regenerate_id(true);
        go('/');
    }
    if ($path==='/login'||$path==='/register') authAction($path==='/register');
    if ($current && str_starts_with($path,'/jasa/') && $current['status']==='approved' && !$current['owner_blocked']) {
        rate('report',5);
        run('INSERT INTO reports(service_id,reason,created_at) VALUES (?,?,?)',[$current['id'],field('reason','Alasan laporan',500,10),time()]);
        go($path,'Laporan dikirim untuk diperiksa admin.');
    }
    if (!$me) fail(403);
    if ($path==='/admin' && $me['role']==='admin') adminAction();
    if ($path==='/pengguna' && $me['role']==='admin') userAction();
    rate('write',60);
    if ($path==='/dashboard/profil') saveProfile($me);
    if ($path==='/dashboard/tambah') saveService($me,null);
    if ($current && (int)$current['user_id']===(int)$me['id'] && str_starts_with($path,'/dashboard/')) {
        if (str_ends_with($path,'/edit')) saveService($me,$current);
        if (str_ends_with($path,'/status')) {
            run('UPDATE services SET is_available=1-is_available WHERE id=? AND user_id=?',[$current['id'],$me['id']]);
            go('/dashboard','Ketersediaan diperbarui.');
        }
        if (str_ends_with($path,'/hapus')) {
            atomic(function() use ($current,$me){
                $q=run('DELETE FROM services WHERE id=? AND user_id=? AND version=?',[$current['id'],$me['id'],$current['version']]);
                check($q->rowCount()===1,'Jasa sudah berubah.');
                eraseMedia(photos($current));
            });
            go('/dashboard','Jasa dihapus.');
        }
    }
    fail(405);
}
