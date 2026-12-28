<?php
declare(strict_types=1);
function query(string $name): string {return trim(strvalSafe($_GET[$name]??''));}
function pageUrl(array $change): string {
    global $path,$params;
    return e($path.'?'.http_build_query(array_replace($params,$change)));
}
function paginate(int $page, bool $next): void {
    if($page<=1 && !$next)return;
    echo '<div class="pagination">';
    if($page>1) echo '<a class="btn" href="'.pageUrl(['page'=>$page-1]).'">Sebelumnya</a>';
    echo 'Halaman '.$page;
    if($next) echo '<a class="btn" href="'.pageUrl(['page'=>$page+1]).'">Selanjutnya</a>';
    echo '</div>';
}
$saved=$path==='/tersimpan';
$cats=rows('SELECT * FROM categories ORDER BY id');
$q=mb_substr(query('q'),0,100);
$cat=query('kategori');
$available=query('tersedia')==='1';
$min=max(0,min(1000000000,(int)query('min')));
$max=max(0,min(1000000000,(int)query('max')));
$sorts=['baru'=>'Terbaru','murah'=>'Termurah','mahal'=>'Termahal'];
$sort=isset($sorts[query('urut')])?query('urut'):'baru';
$page=max(1,min(100000,(int)query('page')));
$params=array_filter(['q'=>$q,'kategori'=>$cat,'min'=>$min,'max'=>$max,'tersedia'=>$available,'urut'=>$sort!=='baru'?$sort:''],fn($v)=>$v!=='' && $v!==false && $v!==0);
$where=["s.status='approved'",'u.blocked=0'];
$args=[];
if($saved) {
    $ids=array_slice(array_filter(array_map('intval',explode(',',strvalSafe($_COOKIE['saved']??''))),fn($v)=>$v>0),0,100);
    $where[]='s.id IN ('.implode(',',$ids?:[0]).')';
}
if($q!==''){
    foreach(array_slice(preg_split('/\s+/u',$q)?:[],0,6) as $word) {
        $pattern='%'.strtr($word,['!'=>'!!','%'=>'!%','_'=>'!_']).'%';
        $where[]="(s.title LIKE ? ESCAPE '!' OR c.name LIKE ? ESCAPE '!' OR u.major LIKE ? ESCAPE '!' OR s.description LIKE ? ESCAPE '!' OR u.name LIKE ? ESCAPE '!')";
        array_push($args,...array_fill(0,5,$pattern));
    }
}
if($cat!=='') {$where[]='c.slug=?';$args[]=$cat;}
if($min){$where[]='s.price_start>=?';$args[]=$min;}
if($max){$where[]='s.price_start<=?';$args[]=$max;}
if($available)$where[]='s.is_available=1';
$order=['baru'=>'s.id DESC','murah'=>'s.price_start,s.id DESC','mahal'=>'s.price_start DESC,s.id DESC'][$sort];
$list=rows(SERVICE_SELECT.'WHERE '.implode(' AND ',$where)." ORDER BY $order LIMIT 13 OFFSET ".(($page-1)*12),$args);
$filterCount=(int)!!$min+(int)!!$max+(int)$available;
pageStart($saved?'Tersimpan':'Jelajahi jasa mahasiswa');
?>
<form action="<?=e($path)?>" method="get" id="search">
<?php if(!$saved):?>
<section class="hero">
    <div class="intro">
        <h1>Temukan jasa <span>anak kampus</span></h1>
        <p>Dari desain sampai les privat, langsung ngobrol dengan penyedia jasa.</p>
        <div class="searchbox"><?=icon('search',23)?><input name="q" aria-label="Cari jasa" type="search" maxlength="100" placeholder="Cari desain poster, foto wisuda, edit video..." value="<?=e($q)?>"><button class="btn primary">Cari</button></div>
    </div>
    <img class="students" fetchpriority="high" src="/assets/hero.webp" alt="" width="1080" height="540">
</section>
<?php else:?>
<h1 class="space">Jasa tersimpan</h1><p class="muted">Disimpan di browser ini. Tekan ikon hati lagi untuk menghapus.</p>
<?php endif?>
<input type="hidden" name="kategori" value="<?=e($cat)?>">
<div class="chips" aria-label="Kategori">
<?php foreach(array_merge([['slug'=>'','name'=>'Semua']],$cats) as $c):?>
<a <?=$c['slug']===$cat?'aria-current="true"':''?> href="<?=pageUrl(['kategori'=>$c['slug']?:null])?>"><?=icon($c['slug']?:'all',19)?><?=e($c['name'])?></a>
<?php endforeach?>
</div>
<div class="toolbar">
    <h2><?=$q!==''?'Hasil untuk “'.e($q).'”':($cat!==''?'Jasa '.e(array_column($cats,'name','slug')[$cat]??'lainnya'):($saved?'Favorit kamu':'Jelajahi jasa'))?></h2>
    <div class="tools">
    <button class="btn" type="button" data-open="filters"><?=icon('filter',18)?> Filter<?=$filterCount?" ($filterCount)":''?></button>
    <label class="sort btn"><?=icon('sort',17)?><select name="urut" aria-label="Urutkan jasa"><?php foreach($sorts as $key=>$label):?><option value="<?=$key?>" <?=$key===$sort?'selected':''?>><?=$label?></option><?php endforeach?></select><?=icon('down',16)?></label>
    </div>
</div>
<dialog id="filters" aria-labelledby="filterTitle">
    <div class="row"><h2 id="filterTitle">Filter jasa</h2><button type="button" aria-label="Tutup" data-close><?=icon('close')?></button></div>
    <p class="muted">Rentang harga awal dalam rupiah</p>
    <div class="pair">
    <label>Minimum<input type="number" min="0" max="1000000000" name="min" placeholder="0" value="<?=$min?:''?>"></label>
    <label>Maksimum<input type="number" min="1" max="1000000000" name="max" placeholder="Tanpa batas" value="<?=$max?:''?>"></label>
    </div>
    <label class="check"><input type="checkbox" name="tersedia" value="1" <?=$available?'checked':''?>> Hanya jasa yang tersedia</label>
    <div class="row"><a href="<?=pageUrl(['min'=>null,'max'=>null,'tersedia'=>null])?>">Reset filter</a><button class="btn primary">Terapkan</button></div>
</dialog>
<noscript><button class="btn">Terapkan urutan</button></noscript>
</form>
<?php if($filterCount||$q!==''||$cat!==''):?>
<div class="applied"><?=e(implode(' · ',array_filter([$min?'Min. '.rp($min):'',$max?'Maks. '.rp($max):'',$available?'Tersedia':''])))?> <a href="<?=$path?>">Reset semua</a></div>
<?php endif;
if($list){
    cards(array_slice($list,0,12));
    paginate($page,count($list)>12);
}else{ ?>
    <div class="empty"><?=icon($saved?'heart':'search',36)?>
    <h2><?=$saved&&!$params?'Belum ada jasa tersimpan':'Jasa tidak ditemukan'?></h2>
    <p><?=($min && $max && $min>$max)?'Harga minimum melebihi harga maksimum.':($saved&&!$params?'Tekan ikon hati di kartu jasa untuk menyimpannya.':'Coba kata kunci lain atau ubah filter pencarian.')?></p>
    <a class="btn" href="<?=$params?$path:'/'?>"><?=$params?'Reset pencarian':'Jelajahi jasa'?></a></div>
<?php }
pageEnd();
