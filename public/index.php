<?php
declare(strict_types=1);
require __DIR__.'/../app/db.php';
require ROOT.'/app/views.php';
require ROOT.'/app/actions.php';
date_default_timezone_set('Asia/Jakarta');
ini_set('display_errors','0');
header_remove('X-Powered-By');
header("Content-Security-Policy: default-src 'self'; object-src 'none'; frame-ancestors 'none'; base-uri 'none'; form-action 'self'");
header('Referrer-Policy: no-referrer');
header('X-Content-Type-Options: nosniff');
header('X-Frame-Options: DENY');
header('Permissions-Policy: camera=(), microphone=(), geolocation=()');
$secure=!empty($_SERVER['HTTPS']) && $_SERVER['HTTPS']!=='off';
$prod=getenv('APP_ENV')==='production';
if($prod && !$secure){http_response_code(403);exit('HTTPS diperlukan.');}
if($secure && $prod) header('Strict-Transport-Security: max-age=31536000');
$path=explode('?',$_SERVER['REQUEST_URI'],2)[0];
$method=$_SERVER['REQUEST_METHOD'];
$me=$current=$person=null;
$error='';
ob_start();
set_exception_handler(function(Throwable $ex){
    error_log((string)$ex);
    ob_clean();
    http_response_code(500);
    echo 'Terjadi kesalahan. Coba lagi nanti.';
});
if(!in_array($method,['GET','HEAD','POST'],true)){http_response_code(405);exit;}
if(preg_match('~^/assets/([a-z0-9.-]+\.(?:css|js|svg|webp))$~D',$path,$m)){
    $file=__DIR__.$path;
    if(!is_file($file)){http_response_code(404);exit;}
    $ext=pathinfo($file,PATHINFO_EXTENSION);
    header('Content-Type: '.['css'=>'text/css','js'=>'text/javascript','svg'=>'image/svg+xml','webp'=>'image/webp'][$ext]);
    header('Cache-Control: public, max-age=86400');
    readfile($file);exit;
}
if(preg_match('~^/media/([0-9a-f]{40})(/kecil)?$~D',$path,$m)){
    $col=isset($m[2])?'preview':'original';
    $meta=one('SELECT s.status,s.user_id,u.blocked FROM service_media sm JOIN services s ON s.id=sm.service_id JOIN users u ON u.id=s.user_id WHERE sm.media_id=?',[$m[1]]);
    $restricted=$meta && ($meta['status']!=='approved' || $meta['blocked']);
    if($restricted){
        session_name('jk_session');
        session_start(['read_and_close'=>true,'use_strict_mode'=>1,'use_only_cookies'=>1,'cookie_secure'=>$secure,'cookie_httponly'=>1,'cookie_samesite'=>'Lax']);
        $uid=$_SESSION['uid']??0;
        if(!$uid || ($_SESSION['last']??0)<time()-7200 || !one("SELECT id FROM users WHERE id=? AND blocked=0 AND (id=? OR role='admin')",[$uid,$meta['user_id']])){
            http_response_code(404);exit;
        }
    }
    $img=one("SELECT $col AS data FROM media WHERE id=?",[$m[1]]);
    if(!$img){http_response_code(404);exit;}
    header('Content-Type: image/webp');
    header('Cache-Control: '.($restricted?'no-store':'private, max-age=0, must-revalidate'));
    $etag='"'.$m[1].'-'.$col.'"';
    header('ETag: '.$etag);
    if(($_SERVER['HTTP_IF_NONE_MATCH']??'')===$etag){http_response_code(304);exit;}
    echo $img['data'];exit;
}
session_name('jk_session');
session_start(['use_strict_mode'=>1,'use_only_cookies'=>1,'cookie_samesite'=>'Lax','cookie_httponly'=>1,'cookie_secure'=>$secure,'gc_maxlifetime'=>7200]);
header('Cache-Control: no-store');
if(isset($_SESSION['uid']) && ($_SESSION['last']??0)<time()-7200){
    $_SESSION=[];
    session_regenerate_id(true);
}
$_SESSION['csrf']??=bin2hex(random_bytes(32));
if(isset($_SESSION['uid'])){
    $_SESSION['last']=time();
    $me=one('SELECT id,name,major,batch_year,whatsapp,bio,avatar,role FROM users WHERE id=? AND demo=0 AND blocked=0',[$_SESSION['uid']]);
}
if(in_array($path,['/admin','/pengguna'],true) && ($me['role']??'')!=='admin') fail(403);
if(str_starts_with($path,'/dashboard') && !$me) go('/login','Masuk dulu untuk mengelola jasa.');
if(in_array($path,['/register','/login'],true) && $me)go('/dashboard');
if(preg_match('~^/dashboard/([1-9]\d{0,9})/(edit|status|hapus)$~D',$path,$m)){
    $current=service((int)$m[1]);
    if(!$current || $current['user_id']!=$me['id'])fail(404);
    if($m[2]!=='edit' && $method!=='POST')fail(405);
    $view='forms';
}elseif(preg_match('~^/jasa/([1-9]\d{0,9})$~D',$path,$m)){
    $current=service((int)$m[1]);
    if(!$current || (($current['status']!=='approved' || $current['owner_blocked']) && ($me['id']??0)!=$current['user_id'] && ($me['role']??'')!=='admin'))fail(404);
    $view='detail';
}elseif(preg_match('~^/profil/([1-9]\d{0,9})$~D',$path,$m)){
    $person=one('SELECT id,name,major,batch_year,bio,avatar,demo,blocked FROM users WHERE id=?',[$m[1]]);
    if(!$person || ($person['blocked'] && ($me['role']??'')!=='admin'))fail(404);
    $view='detail';
}else {
    $view=match($path){
        '/','/tersimpan'=>'catalog',
        '/dashboard','/admin'=>'dashboard',
        '/pengguna'=>'users',
        '/login','/register','/dashboard/profil','/dashboard/tambah'=>'forms',
        '/logout'=>$method==='POST'?'forms':fail(405),
        default=>fail(404)
    };
}
if($method==='POST'){
    try{handlePost($path,$me,$current);}
    catch(InvalidInput $ex){http_response_code(422);$error=$ex->getMessage();}
    catch(PDOException $ex){
        if((string)$ex->getCode()!=='23000')throw $ex;
        http_response_code(409);$error='Data sudah dipakai atau berubah. Periksa kembali isianmu.';
    }
}
require ROOT.'/app/'.$view.'.php';
