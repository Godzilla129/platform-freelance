<?php
declare(strict_types=1);
$admin=$path==='/admin';
$page=max(1,min(100000,(int)strvalSafe($_GET['page']??'')));
$where=$admin?"ORDER BY CASE s.status WHEN 'pending' THEN 0 WHEN 'approved' THEN 1 ELSE 2 END,s.id DESC":'WHERE s.user_id=? ORDER BY s.id DESC';
$services=rows(SERVICE_SELECT.$where.' LIMIT 21 OFFSET '.(($page-1)*20),$admin?[]:[$me['id']]);
pageStart($admin?'Moderasi':'Dashboard');
?>
<div class="row space flexwrap"><h1><?=$admin?'Moderasi':'Dashboard'?></h1>
<div class="tools flexwrap">
<?php if($admin):?><a href="/pengguna" class="btn"><?=icon('user',18)?> Pengguna</a><a href="/dashboard">Dashboard</a>
<?php else:?>
<?php if($me['role']==='admin'):?><a href="/admin" class="btn">Moderasi</a><?php endif?>
<a href="/profil/<?=$me['id']?>" class="btn">Profil publik</a>
<a href="/dashboard/profil" class="btn">Edit profil</a>
<form method="post" action="/logout"><?=csrf()?><button class="btn">Keluar</button></form>
<?php endif?></div></div>
<?php if ($admin):
    $reports=rows('SELECT r.*,s.title FROM reports r JOIN services s ON r.service_id=s.id WHERE r.resolved=0 ORDER BY r.id LIMIT 50');
?>
<details class="panel compact" <?=$reports?'open':''?>><summary>Laporan aktif (<?=count($reports)?>)</summary>
<?php foreach($reports as $r):?>
<div class="row line flexwrap"><div><a href="/jasa/<?=$r['service_id']?>"><?=e($r['title'])?></a><p><?=e($r['reason'])?></p></div>
<form method="post"><?=csrf()?><input type="hidden" name="id" value="<?=$r['id']?>"><button name="action" value="resolve" class="btn">Tandai selesai</button></form></div>
<?php endforeach?></details>
<details class="panel compact"><summary>Kelola kategori</summary>
<?php foreach(rows('SELECT * FROM categories ORDER BY id') as $cat):?>
<form class="tools line" method="post"><?=csrf()?><input type="hidden" name="id" value="<?=$cat['id']?>">
<input name="name" aria-label="Nama kategori" value="<?=e($cat['name'])?>" required minlength="2" maxlength="40">
<button class="btn" name="action" value="category">Simpan</button>
<button class="btn danger" name="action" value="delete-category" data-confirm="Hapus kategori ini?">Hapus</button>
</form>
<?php endforeach?>
<form class="tools line" method="post"><?=csrf()?><input name="name" aria-label="Kategori baru" placeholder="Kategori baru" required minlength="2" maxlength="40"><button class="btn primary" name="action" value="category">Tambah</button></form>
</details>
<?php endif?>
<div class="row space"><h2><?=$admin?'Daftar jasa':'Jasa saya'?></h2><?php if(!$admin):?><a class="btn primary" href="/dashboard/tambah"><?=icon('plus',18)?> Tambah jasa</a><?php endif?></div>
<?php if(!$services):?><div class="empty"><?=icon('all',32)?><h2>Belum ada jasa</h2><?php if(!$admin):?><p>Pasang jasa pertama kamu dengan contoh karya, harga, dan waktu pengerjaan.</p><?php endif?></div><?php endif?>
<?php foreach(array_slice($services,0,20) as $s):?>
<article class="service line"><a class="cover" href="/jasa/<?=$s['id']?>" aria-label="Pratinjau"><?=cover($s)?></a>
<div class="summary"><a href="/jasa/<?=$s['id']?>"><?=e($s['title'])?></a>
<p><?=$admin?e($s['name']).' · ':''?><?=rp((int)$s['price_start'])?> · <?=$s['is_available']?'Tersedia':'Penuh'?></p><?=badge($s)?></div>
<?php if($admin):?>
<form class="tools" method="post"><?=csrf()?><input type="hidden" name="action" value="moderate"><input type="hidden" name="id" value="<?=$s['id']?>"><input type="hidden" name="version" value="<?=$s['version']?>">
<?php if($s['status']!=='approved'):?><button class="btn primary" name="status" value="approved">Setujui</button><?php endif?>
<?php if($s['status']!=='hidden'):?><button class="btn" name="status" value="hidden">Sembunyikan</button><?php endif?>
</form>
<?php else:?>
<div class="tools flexwrap"><form method="post" action="/dashboard/<?=$s['id']?>/status"><?=csrf()?><button class="btn"><?=$s['is_available']?'Tandai penuh':'Buka kembali'?></button></form>
<a class="btn" href="/dashboard/<?=$s['id']?>/edit">Edit</a>
<form method="post" action="/dashboard/<?=$s['id']?>/hapus"><?=csrf()?><button class="btn danger" data-confirm="Hapus jasa ini beserta galeri dan laporannya?">Hapus</button></form></div>
<?php endif?></article>
<?php endforeach?>
<div class="pagination">
<?php if($page>1):?><a class="btn" href="?page=<?=$page-1?>">Sebelumnya</a><?php endif?>
<?php if(count($services)>20):?><a class="btn" href="?page=<?=$page+1?>">Selanjutnya</a><?php endif?>
</div><?php pageEnd();
