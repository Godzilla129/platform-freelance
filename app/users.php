<?php
declare(strict_types=1);
$q=mb_substr(trim(strvalSafe($_GET['q']??'')),0,100);
$page=max(1,min(100000,(int)strvalSafe($_GET['page']??'')));
$where='';
$args=[];
if($q!==''){
    $pattern='%'.strtr($q,['!'=>'!!','%'=>'!%','_'=>'!_']).'%';
    $where="WHERE u.name LIKE ? ESCAPE '!' OR u.email LIKE ? ESCAPE '!'";
    $args=[$pattern,$pattern];
}
$users=rows("SELECT u.id,u.name,u.email,u.whatsapp,u.major,u.batch_year,u.avatar,u.role,u.demo,u.blocked,u.created_at,
    (SELECT COUNT(*) FROM services s WHERE s.user_id=u.id) AS total
    FROM users u $where ORDER BY u.demo,u.id DESC LIMIT 21 OFFSET ".(($page-1)*20),$args);
$count=one('SELECT COUNT(*) AS akun,COALESCE(SUM(blocked),0) AS diblokir FROM users WHERE demo=0');
$link=fn(int $n)=>e('/pengguna?'.http_build_query(array_filter(['q'=>$q,'page'=>$n],fn($v)=>$v!=='')));
pageStart('Pengguna');
?>
<div class="row space flexwrap"><h1>Pengguna</h1>
<div class="tools flexwrap"><a href="/admin" class="btn">Moderasi</a><a href="/dashboard">Dashboard</a></div></div>
<p class="muted"><?=(int)$count['akun']?> akun terdaftar, <?=(int)$count['diblokir']?> diblokir. Akun contoh tidak dihitung.</p>
<form class="searchbox usersearch" method="get" action="/pengguna"><?=icon('search',21)?><input type="search" name="q" maxlength="100" aria-label="Cari pengguna" placeholder="Cari nama atau email" value="<?=e($q)?>"><button class="btn primary">Cari</button></form>
<?php if($q!==''):?><p class="applied">Hasil untuk “<?=e($q)?>” <a href="/pengguna">Reset</a></p><?php endif?>
<?php if(!$users):?><div class="empty"><?=icon('user',32)?><h2>Pengguna tidak ditemukan</h2><p>Coba nama atau email lain.</p></div><?php endif?>
<?php foreach(array_slice($users,0,20) as $u):?>
<article class="service line user"><?=avatar($u,48)?>
<div class="summary"><a href="/profil/<?=$u['id']?>"><?=e($u['name'])?></a>
<?php if($u['role']==='admin'):?><span class="badge approved">Admin</span><?php endif?>
<?php if($u['demo']):?><span class="badge muted">Contoh</span><?php endif?>
<?php if($u['blocked']):?><span class="badge hidden">Diblokir</span><?php endif?>
<p><?=e($u['email'])?><?=$u['whatsapp']!==''?' · +'.e($u['whatsapp']):''?></p>
<p><?=e($u['major'])?> <?=(int)$u['batch_year']?> · <?=(int)$u['total']?> jasa · Daftar <?=date('d/m/Y H:i',(int)$u['created_at'])?></p></div>
<?php if($u['blocked'] || ($u['role']!=='admin' && !$u['demo'])):?>
<form class="tools" method="post"><?=csrf()?><input type="hidden" name="id" value="<?=$u['id']?>">
<?php if($u['blocked']):?><button class="btn" name="action" value="unblock">Buka blokir</button>
<?php else:?><button class="btn danger" name="action" value="block" data-confirm="Blokir <?=e($u['name'])?>? Akun ini akan keluar dan jasanya disembunyikan.">Blokir</button><?php endif?>
</form>
<?php endif?></article>
<?php endforeach?>
<?php if($page>1 || count($users)>20):?><div class="pagination">
<?php if($page>1):?><a class="btn" href="<?=$link($page-1)?>">Sebelumnya</a><?php endif?>
Halaman <?=$page?>
<?php if(count($users)>20):?><a class="btn" href="<?=$link($page+1)?>">Selanjutnya</a><?php endif?>
</div><?php endif?>
<?php pageEnd();
