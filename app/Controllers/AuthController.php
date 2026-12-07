<?php
namespace SiAkad\Controllers;
use SiAkad\Core\Controller;
use SiAkad\Core\Auth;
use SiAkad\Models\AcademicModel;

class AuthController extends Controller
{
    public function login(): void {
        if (Auth::check()) redirect('dashboard');
        $error='';
        if($_SERVER['REQUEST_METHOD']==='POST'){
            $this->post();$username=trim((string)($_POST['username']??''));$password=(string)($_POST['password']??'');
            if($username===''||$password==='')$error='Username dan password wajib diisi.';
            else {try{if(Auth::attempt($username,$password)){log_activity('LOGIN','auth','Pengguna masuk ke aplikasi');redirect('dashboard');}$error='Username atau password tidak sesuai.';}catch(\Throwable $e){$error=$e->getMessage();}}
        }
        $this->view('auth/login',['title'=>'Masuk','error'=>$error,'layout'=>'auth']);
    }
    public function logout(): void { $this->requireLogin();$this->post();log_activity('LOGOUT','auth','Pengguna keluar dari aplikasi');Auth::logout();flash('success','Anda berhasil keluar.');redirect('login'); }
}
