<?php
declare(strict_types=1);
require dirname(__DIR__) . '/app/Core/Database.php';
require dirname(__DIR__) . '/app/Core/Auth.php';
require dirname(__DIR__) . '/app/Core/helpers.php';
require dirname(__DIR__) . '/app/Core/Controller.php';

spl_autoload_register(function(string $class): void {
    $prefix='SiAkad\\';
    if(strncmp($class,$prefix,strlen($prefix))!==0)return;
    $relative=substr($class,strlen($prefix));
    $file=dirname(__DIR__).'/app/'.str_replace('\\','/',$relative).'.php';
    if(is_file($file))require $file;
});

$config=require dirname(__DIR__).'/app/config/app.php';
date_default_timezone_set($config['timezone']??'Asia/Jakarta');
if(session_status()!==PHP_SESSION_ACTIVE){session_set_cookie_params(['httponly'=>true,'samesite'=>'Lax','secure'=>isset($_SERVER['HTTPS'])&&$_SERVER['HTTPS']!=='off']);session_start();}

$routes=[
 'login'=>[SiAkad\Controllers\AuthController::class,'login'],
 'logout'=>[SiAkad\Controllers\AuthController::class,'logout'],
 'dashboard'=>[SiAkad\Controllers\DashboardController::class,'index'],
 'students'=>[SiAkad\Controllers\StudentController::class,'index'],
 'lecturers'=>[SiAkad\Controllers\LecturerController::class,'index'],
 'courses'=>[SiAkad\Controllers\CourseController::class,'index'],
 'krs'=>[SiAkad\Controllers\KrsController::class,'index'],
 'grades'=>[SiAkad\Controllers\GradeController::class,'index'],
 'reports'=>[SiAkad\Controllers\ReportController::class,'index'],
 'academic'=>[SiAkad\Controllers\AcademicController::class,'index'],
 'settings'=>[SiAkad\Controllers\SettingsController::class,'index'],
 'export'=>[SiAkad\Controllers\ExportController::class,'csv'],
];
$page=trim((string)($_GET['page']??(\SiAkad\Core\Auth::check()?'dashboard':'login')));
$action=trim((string)($_GET['action']??'index'));
$methods=[
 'students'=>['index','create','edit','store','update','delete'],
 'lecturers'=>['index','create','edit','store','update','delete'],
 'courses'=>['index','create','edit','store','update','delete'],
 'krs'=>['index','create','edit','store','update','delete','print'],
 'grades'=>['index','update'],
 'academic'=>['index','profile','transcript'],
 'settings'=>['index','save','createUser','updateUser','toggleUser','changePassword'],
];
if(!isset($routes[$page])){(new SiAkad\Controllers\NotFoundController())->index();exit;}
[$class,$defaultMethod]=$routes[$page];$method=in_array($action,$methods[$page]??[$defaultMethod],true)?$action:$defaultMethod;
// Gerbang autentikasi dan role sebelum controller/model dibuat.
if ($page !== 'login' && !\SiAkad\Core\Auth::check()) redirect('login');
$allowedRoles = [
    'students'=>['admin'], 'lecturers'=>['admin'], 'courses'=>['admin'],
    'krs'=>['admin','dosen'], 'grades'=>['admin','dosen'],
    'reports'=>['admin','pimpinan'], 'settings'=>['admin'], 'export'=>['admin'],
    'dashboard'=>['admin','dosen','pimpinan'], 'academic'=>['admin','dosen','pimpinan'], 'logout'=>['admin','dosen','pimpinan']
];
if ($page !== 'login' && isset($allowedRoles[$page]) && !in_array(\SiAkad\Core\Auth::user()['role'] ?? '', $allowedRoles[$page], true)) {
    http_response_code(403); render('errors/403',['title'=>'Akses ditolak']); exit;
}
try{
    $controller=new $class();
    if(!method_exists($controller,$method)){(new SiAkad\Controllers\NotFoundController())->index();exit;}
    $controller->{$method}();
}catch(Throwable $e){
    error_log('[SiAkad] '.$e->getMessage().' in '.$e->getFile().':'.$e->getLine());
    http_response_code(500);
    $message=$e instanceof RuntimeException?$e->getMessage():'Terjadi kesalahan pada aplikasi. Periksa konfigurasi dan log server.';
    if(($_GET['page']??'')==='login') echo '<!doctype html><meta charset="utf-8"><p>'.e($message).'</p>';
    else render('errors/500',['title'=>'Terjadi Kesalahan','message'=>$message]);
}
