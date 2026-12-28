<?php
declare(strict_types=1);
function e(mixed $v): string {return htmlspecialchars((string)$v,ENT_QUOTES|ENT_SUBSTITUTE,'UTF-8');}
function strvalSafe(mixed $v): string {return is_string($v)?$v:'';}
function rp(int $n): string {return 'Rp'.number_format($n,0,',','.');}
function icon(string $key,int $size=20): string {
    static $paths=[
        'heart'=>'M12 21 3.7 13C-2 6.8 6.4 0 12 6 17.6 0 26 6.8 20.3 13Z',
        'search'=>'M18 10.5a7.5 7.5 0 1 1-15 0 7.5 7.5 0 1 1 15 0ZM16 16l5 5',
        'all'=>'M3 3h7v7H3zM14 3h7v7h-7zM3 14h7v7H3zM14 14h7v7h-7z',
        'desain'=>'M5 4l13 4 2 8-4 4-8-2L4 4l7 7m3 1a1.7 1.7 0 1 1-3.4 0 1.7 1.7 0 1 1 3.4 0ZM15 21l6-6',
        'video'=>'M4 5h10q2 0 2 2v10q0 2-2 2H4q-2 0-2-2V7q0-2 2-2ZM16 10l6-4v12l-6-4z',
        'akademik'=>'M2 5q5-2 10 1 5-3 10-1v14q-5-2-10 1-5-3-10-1zM12 6v14',
        'teknologi'=>'M4 17V6q0-1 1-1h14q1 0 1 1v11M2 17h20l-1 2q-.5 1-2 1H5q-1.5 0-2-1z',
        'foto'=>'M2 9q0-2 2-2h3l2-3h6l2 3h3q2 0 2 2v9q0 2-2 2H4q-2 0-2-2z M16 13a4 4 0 1 1-8 0 4 4 0 1 1 8 0Z',
        'lainnya'=>'M5 12h.2m6.7 0h.2m6.7 0h.2M6 12a1 1 0 1 1-2 0 1 1 0 1 1 2 0Zm7 0a1 1 0 1 1-2 0 1 1 0 1 1 2 0Zm7 0a1 1 0 1 1-2 0 1 1 0 1 1 2 0Z',
        'filter'=>'M3 7h3m5 0h10M3 17h10m5 0h3M11 7a2.5 2.5 0 1 1-5 0 2.5 2.5 0 1 1 5 0Zm7 10a2.5 2.5 0 1 1-5 0 2.5 2.5 0 1 1 5 0Z',
        'down'=>'m6 9 6 6 6-6','plus'=>'M12 5v14M5 12h14','close'=>'M5 5l14 14M19 5 5 19',
        'sort'=>'M7 20V4L3 8M7 4l4 4M17 4v16l4-4m-4 4-4-4','back'=>'M21 12H3m8-8-8 8 8 8',
        'share'=>'M14 4h6v6m0-6L10 14m0-9H5q-2 0-2 2v12q0 2 2 2h12q2 0 2-2v-5',
        'clock'=>'M22 12a10 10 0 1 1-20 0 10 10 0 1 1 20 0ZM12 6v6l4 2',
        'chat'=>'M3 21l1.5-5A9 9 0 1 1 8 19.8zM9 8q-1 5 6 7',
        'flag'=>'M5 22V4c6-5 8 4 15-1v11c-7 5-9-4-15 1',
        'user'=>'M16 7a4 4 0 1 1-8 0 4 4 0 1 1 8 0ZM4 21v-2a8 5 0 0 1 16 0v2',
    ];
    $p=$paths[$key]??$paths['all'];
    return '<svg aria-hidden="true" width="'.$size.'" height="'.$size.'" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.85" stroke-linecap="round" stroke-linejoin="round"><path d="'.$p.'"/></svg>';
}
function csrf(): string {return '<input type="hidden" name="csrf" value="'.e($_SESSION['csrf']).'">';}
function go(string $url,string $msg=''): never {
    if ($msg) $_SESSION['msg']=$msg;
    header('Location: '.$url,true,303);exit;
}
function fail(int $status,string $msg=''): never {
    http_response_code($status);
    pageStart('Halaman tidak tersedia');
    echo '<section class="empty"><h1>'.$status.'</h1><p>'.e($msg?:($status===403?'Kamu tidak memiliki akses ke halaman ini.':'Halaman ini tidak tersedia.')).'</p><a class="btn primary" href="/">Jelajahi jasa</a></section>';
    pageEnd();exit;
}
function avatar(array $u,int $size=26): string {
    return $u['avatar']?'<img class="avatar" width="'.$size.'" height="'.$size.'" src="'.e(mediaPath($u['avatar'],$size<=48)).'" alt="">'
        :'<span class="initial">'.e(mb_strtoupper(mb_substr($u['name'],0,1))).'</span>';
}
function pageStart(string $title): void {
    global $path,$me,$error;
    $saved=$path==='/tersimpan';
    ?>
    <!doctype html><html lang="id"><head>
    <meta charset="utf-8"><meta name="viewport" content="width=device-width, initial-scale=1">
    <title><?=e($title)?> · JasaKampus</title>
    <meta name="description" content="Temukan jasa mahasiswa untuk kebutuhan kuliah, acara kampus, dan usaha. Cek portofolio dan hubungi penyedia lewat WhatsApp.">
    <link rel="icon" href="/assets/logo.svg">
    <link rel="stylesheet" href="/assets/app.css?v=<?=filemtime(ROOT.'/public/assets/app.css')?>">
    <script defer src="/assets/app.js?v=<?=filemtime(ROOT.'/public/assets/app.js')?>"></script>
    </head><body>
    <header><div class="wrap nav">
    <a class="brand" href="/"><img width="41" height="39" src="/assets/logo.svg" alt="">Jasa<span>Kampus</span></a>
    <nav><a href="/" class="<?=$path==='/'?'active':''?>">Jelajahi Jasa</a>
    <a href="/tersimpan" class="<?=$saved?'active':''?>" aria-label="Tersimpan"><?=icon('heart',18)?> <span>Tersimpan</span></a></nav>
    <div class="actions">
    <?php if($me): ?>
        <details class="account"><summary><?=avatar($me,32)?><span>Dashboard</span><?=icon('down',16)?></summary>
        <div class="menu"><a href="/dashboard">Jasa saya</a><a href="/dashboard/profil">Edit profil</a>
        <?php if($me['role']==='admin'):?><a href="/admin">Moderasi</a><a href="/pengguna">Pengguna</a><?php endif?>
        <form action="/logout" method="post"><?=csrf()?><button>Keluar</button></form></div></details>
        <a class="btn primary" href="/dashboard/tambah"><?=icon('plus',18)?> Buka Jasa</a>
    <?php else:?>
        <a class="login" href="/login">Masuk</a><a class="btn primary" href="/register"><?=icon('plus',18)?> Buka Jasa</a>
    <?php endif?>
    </div></div></header>
    <main class="wrap">
    <?php if(!empty($_SESSION['msg'])): ?><p class="notice" role="status"><?=e($_SESSION['msg'])?></p><?php unset($_SESSION['msg']);endif?>
    <?php if(!empty($error)): ?><p class="notice error" role="alert"><?=e($error)?></p><?php endif;
}
function pageEnd(): void { ?>
    </main><footer class="wrap"><span>© <?=date('Y')?> JasaKampus</span><a href="/">Jelajahi jasa</a><a href="/tersimpan">Tersimpan</a></footer>
    <div id="toast" hidden role="status"></div>
    </body></html>
<?php }
function favorite(array $s): string {
    return '<button type="button" class="fav" data-id="'.$s['id'].'" aria-label="Simpan '.e($s['title']).'" aria-pressed="false">'.icon('heart',19).'</button>';
}
function cover(array $s): string {
    $p=photos($s)[0]??null;
    return $p?'<img loading="lazy" width="510" height="340" src="'.e(mediaPath($p,true)).'" alt="">'
        :'<span class="placeholder">'.icon($s['slug'],46).e($s['category']).'</span>';
}
function cards(array $list): void { ?>
<div class="grid">
<?php foreach ($list as $s): ?>
    <article class="card">
        <a class="cover" tabindex="-1" aria-hidden="true" href="/jasa/<?=$s['id']?>"><?=cover($s)?></a>
        <?=favorite($s)?>
        <div class="caption">
        <div class="byline"><a href="/profil/<?=$s['user_id']?>"><?=avatar($s)?><?=e($s['name'])?></a>
        <?php if(!$s['is_available']):?><span class="badge muted">Penuh</span><?php endif?></div>
        <h3><a href="/jasa/<?=$s['id']?>"><?=e($s['title'])?></a></h3>
        <div class="cost">Mulai <b><?=rp((int)$s['price_start'])?></b> <span>/ <?=e($s['price_unit'])?></span></div>
        </div>
    </article>
<?php endforeach?>
</div>
<?php }
function shareButton(): string {return '<button type="button" class="btn share">'.icon('share',17).' Bagikan</button>';}
function backLink(): string {return '<a class="back" href="/">'.icon('back',18).' Jelajahi jasa</a>';}
function badge(array $s): string {
    if (!empty($s['owner_blocked'])) return '<span class="badge hidden">Pemilik diblokir</span>';
    $status=$s['status'];
    $label=['pending'=>'Menunggu persetujuan','hidden'=>'Disembunyikan','approved'=>'Tayang'][$status];
    return '<span class="badge '.$status.'">'.$label.'</span>';
}
