<?php
declare(strict_types=1);
function person(array $u): void { ?>
<div class="person"><?=avatar($u,58)?><div><h3><a href="/profil/<?=($u['user_id']??$u['id'])?>"><?=e($u['name'])?></a></h3><span class="muted"><?=e($u['major'])?> · <?=e($u['batch_year'])?></span></div></div>
<?php if($u['bio']):?><p class="text"><?=nl2br(e($u['bio']))?></p><?php endif;
}
if($person){
    pageStart($person['name']); ?>
    <div class="row space"><?=backLink()?><?=shareButton()?></div>
    <section class="profile panel"><?php person($person); if($person['demo']):?><span class="badge">Profil contoh</span><?php endif?></section>
    <h2 class="space">Jasa yang ditawarkan</h2>
    <?php
    $page=max(1,min(100000,(int)strvalSafe($_GET['page']??'')));
    $list=rows(SERVICE_SELECT."WHERE s.status='approved' AND s.user_id=? ORDER BY s.id DESC LIMIT 13 OFFSET ".(($page-1)*12),[$person['id']]);
    if($list) cards(array_slice($list,0,12));else echo '<p>Belum ada jasa yang tayang.</p>';
    if($page>1)echo '<a class="btn" href="?page='.($page-1).'">Sebelumnya</a>';
    if(count($list)>12)echo '<a class="btn" href="?page='.($page+1).'">Selanjutnya</a>';
    pageEnd();return;
}
$s=$current;
$pics=photos($s);
$public=$s['status']==='approved' && !$s['owner_blocked'];
pageStart($s['title']);
?>
<div class="row space"><?=backLink()?><div class="tools"><?=favorite($s)?><?=shareButton()?></div></div>
<div class="detail">
<section>
<div class="gallery"><?php if($pics):?><img src="<?=e(mediaPath($pics[0]))?>" alt="Portofolio <?=e($s['title'])?>" id="main-photo"><?php else:?><?=cover($s)?><?php endif?></div>
<?php if(count($pics)>1):?><div class="thumbs"><?php foreach($pics as $i=>$pic):?><button data-photo="<?=e(mediaPath($pic))?>" aria-label="Lihat karya <?=$i+1?>" aria-pressed="<?=$i===0?'true':'false'?>"><img width="90" height="60" src="<?=e(mediaPath($pic,true))?>" alt=""></button><?php endforeach?></div><?php endif?>
<h2 class="space">Tentang jasa</h2><p class="text"><?=nl2br(e($s['description']))?></p>
<?php if($s['portfolio_url']):?><a class="btn" href="<?=e($s['portfolio_url'])?>" rel="nofollow noopener noreferrer ugc" target="_blank">Lihat portofolio eksternal <?=icon('share',16)?></a><?php endif?>
</section>
<aside class="panel">
<div class="row"><a href="/?kategori=<?=e($s['slug'])?>"><?=e($s['category'])?></a>
<?=$public?($s['is_available']?'<span class="badge approved">Tersedia</span>':'<span class="badge">Penuh</span>'):badge($s)?></div>
<h1><?=e($s['title'])?></h1>
<p class="bigprice"><?=!$s['price_max']?'Mulai ':''?><?=rp((int)$s['price_start'])?><?=$s['price_max']?' – '.rp((int)$s['price_max']):''?> <small>/ <?=e($s['price_unit'])?></small></p>
<p class="byline"><?=icon('clock',17)?> Estimasi <?=e($s['turnaround_time'])?></p>
<?php if($s['demo']):?>
<p class="notice">Ini contoh jasa. Kontak WhatsApp hanya aktif untuk penyedia asli.</p>
<?php elseif($s['is_available'] && $public):
    $message="Halo ".$s['name'].", aku tertarik dengan jasa “".$s['title']."” di JasaKampus (mulai ".rp((int)$s['price_start'])."). Bisa diskusi detail dan jadwalnya?";
?>
<a class="btn wa full" rel="noreferrer noopener" target="_blank" href="https://wa.me/<?=e($s['whatsapp'])?>?text=<?=rawurlencode($message)?>"><?=icon('chat')?> Hubungi via WhatsApp</a>
<small>Sepakati harga, hasil, dan tenggat langsung dengan penyedia. JasaKampus tidak memproses pembayaran.</small>
<?php else:?><p class="notice">Jasa ini belum menerima pesanan.</p><?php endif?>
<hr>
<?php person($s);?>
<a href="/profil/<?=$s['user_id']?>">Lihat profil penyedia →</a>
<?php if($public):?><hr><details <?=!empty($error)?'open':''?>><summary><?=icon('flag',16)?> Laporkan jasa</summary><form method="post" class="stack"><?=csrf()?><label>Alasan laporan<textarea name="reason" required minlength="10" maxlength="500" placeholder="Ceritakan masalah yang kamu temukan"></textarea></label><button class="btn">Kirim laporan</button></form></details><?php endif?>
</aside></div>
<?php pageEnd();
