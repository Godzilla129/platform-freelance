<?php
declare(strict_types=1);
if (PHP_SAPI !== 'cli') exit;
require __DIR__.'/../app/db.php';
if (!is_dir(ROOT.'/var')) mkdir(ROOT.'/var',0700,true);
$action=$argv[1]??'help';
switch ($action) {
case 'init':
    migrate();
    echo "Database siap.\n";
    break;
case 'admin':
    if (!isset($argv[2])) echo 'Email akun yang sudah kamu daftarkan sendiri: ';
    $email=strtolower(trim($argv[2]??(string)fgets(STDIN)));
    if (!$email || !one('SELECT id FROM users WHERE email=? AND demo=0',[$email])) {
        fwrite(STDERR,"Daftarkan akun asli dulu, lalu berikan alamat emailnya.\n"); exit(1);
    }
    run("UPDATE users SET role='admin' WHERE email=?",[$email]);
    echo "Hak admin aktif.\n";
    break;
case 'demo':
    if(getenv('APP_ENV')==='production') throw new RuntimeException('Demo khusus lokal.');
    migrate();
    if(one('SELECT id FROM users LIMIT 1')) {echo "Data yang ada dipertahankan.\n";break;}
    $items=[
        ['Raka Pratama','Desain Komunikasi Visual','desain','Desain poster event & konser',35000,'desain','2 hari','Kirim tema acara, logo, dan informasi yang perlu masuk poster. Kamu dapat satu desain utama siap cetak, versi Instagram Story, dan dua kali revisi warna atau teks.'],
        ['Nadia Putri','Ilmu Komunikasi','foto','Foto wisuda outdoor & studio',150000,'sesi','3 hari','Satu sesi foto wisuda selama 60 menit di area kampus. Termasuk arahan gaya, 15 foto yang sudah diedit, dan seluruh berkas digital. Biaya sewa studio terpisah.'],
        ['Dimas Arya','Film dan Televisi','video','Edit video Reels & TikTok',50000,'video','2 hari','Ubah rekaman mentah jadi video vertikal berdurasi maksimal 60 detik. Sudah termasuk potong adegan, penyesuaian warna, subtitle, dan satu kali revisi.'],
        ['Alya Safitri','Arsitektur','akademik','Desain slide presentasi PPT',25000,'10 slide','1 hari','Aku bantu menata materi yang sudah kamu tulis ke dalam slide presentasi yang mudah dibaca. Dapat file PowerPoint yang bisa diedit dan salinan PDF.'],
        ['Fajar Ramadhan','Teknik Informatika','teknologi','Servis & bersih-bersih laptop',75000,'unit','1 hari','Pemeriksaan kondisi laptop, pembersihan kipas, dan penggantian pasta termal. Harga suku cadang dikonfirmasi sebelum pengerjaan.'],
        ['Citra Lestari','Fotografi','foto','Foto produk makanan & minuman',85000,'produk','3 hari','Paket lima foto untuk satu produk dengan konsep warna sesuai identitas brand. Termasuk properti sederhana dan penyuntingan warna untuk katalog online.'],
        ['Bayu Aditya','Matematika','akademik','Les privat kalkulus dasar',40000,'jam','Sesuai jadwal','Belajar limit, turunan, dan integral dengan contoh bertahap lewat panggilan video atau di perpustakaan kampus. Materi dan latihan disesuaikan dengan kebutuhanmu.'],
        ['Salma Zahra','Sistem Informasi','desain','Desain UI/UX aplikasi mobile',100000,'layar','3 hari','Mulai dari sketsa alur sampai prototipe interaktif di Figma. Cocok untuk validasi ide bisnis atau proyek organisasi. Termasuk komponen dasar dan satu revisi.'],
        ['Rizky Ananda','Manajemen','lainnya','MC acara kampus & festival',200000,'acara','Sesuai jadwal','Pembawa acara untuk seminar, pentas seni, atau festival kampus. Durasi hingga tiga jam, termasuk satu sesi briefing dan penyusunan naskah pembuka.']
    ];
    atomic(function() use($items) {
        foreach(array_reverse($items,true) as $i=>[$name,$major,$slug,$title,$price,$unit,$time,$desc]){
            run('INSERT INTO users(name,email,password_hash,major,batch_year,whatsapp,bio,avatar,demo,created_at) VALUES (?,?,?,?,?,?,?,?,1,?)',
                [$name,"demo$i@example.invalid",'!', $major,2022+$i%3,'',"Mahasiswa $major. Senang membantu teman kampus dan pelaku usaha lokal.","demo-avatar$i",time()]);
            $uid=db()->lastInsertId();
            $cat=one('SELECT id FROM categories WHERE slug=?',[$slug]);
            run("INSERT INTO services(user_id,category_id,title,description,price_start,price_max,price_unit,turnaround_time,images,status,created_at) VALUES (?,?,?,?,?,?,?,?,?,'approved',?)",
                [$uid,$cat['id'],$title,$desc,$price,$price*2,$unit,$time,json_encode(["demo-$i"]),time()-$i*3600]);
        }
    });
    echo "Sembilan contoh jasa siap.\n";
    break;
case 'clear-demo':
    run('DELETE FROM users WHERE demo=1');
    echo "Data contoh dihapus.\n";
    break;
default:
    echo "php bin/manage.php init | demo | clear-demo | admin email\n";
}
