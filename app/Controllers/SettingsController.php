<?php
namespace SiAkad\Controllers;
use SiAkad\Core\Controller;
use SiAkad\Models\AcademicModel;
class SettingsController extends Controller
{
 private AcademicModel $model;public function __construct(){$this->model=new AcademicModel();}
 public function index():void{$this->requireRole(['admin']);$this->view('settings/index',['title'=>'Pengaturan Sistem','settings'=>$this->model->settings(),'users'=>$this->model->users(),'lecturers'=>$this->model->allLecturers(),'logs'=>$this->model->recentActivity(30)]);}
 public function save():void{$this->requireRole(['admin']);$this->post();$semester=trim($_POST['active_semester']??'');$max=(int)($_POST['max_sks']??24);$pass=55; $institution=trim($_POST['institution_name']??'Program Studi');$prodi=trim($_POST['study_program']??'Informatika');if($semester===''||mb_strlen($semester)>20||$max<1||$max>40||$institution===''||mb_strlen($institution)>100||$prodi===''||mb_strlen($prodi)>100){flash('danger','Periksa kembali konfigurasi sistem.');redirect('settings');}$this->model->saveSettings(['active_semester'=>$semester,'max_sks'=>(string)$max,'passing_grade'=>(string)$pass,'institution_name'=>$institution,'study_program'=>$prodi]);log_activity('UPDATE','settings','Memperbarui pengaturan sistem');flash('success','Pengaturan berhasil disimpan.');redirect('settings');}

 public function changePassword():void{$this->requireRole(['admin']);$this->post();$current=(string)($_POST['current_password']??'');$new=(string)($_POST['new_password']??'');$confirm=(string)($_POST['confirm_password']??'');$user=\SiAkad\Core\Auth::user();$db=\SiAkad\Core\Database::connection();$s=$db->prepare('SELECT password_hash FROM users WHERE id_user=?');$s->execute([$user['id_user']]);$hash=$s->fetchColumn();if(!$hash||!password_verify($current,$hash)){flash('danger','Password saat ini tidak sesuai.');redirect('settings');}if(strlen($new)<8||$new!==$confirm){flash('danger','Password baru minimal 8 karakter dan konfirmasi harus sama.');redirect('settings');}$u=$db->prepare('UPDATE users SET password_hash=? WHERE id_user=?');$u->execute([password_hash($new,PASSWORD_DEFAULT),$user['id_user']]);log_activity('UPDATE','users','Pengguna mengganti password akun sendiri');flash('success','Password akun berhasil diperbarui.');redirect('settings');}
 public function createUser():void{$this->requireRole(['admin']);$this->post();$role=trim($_POST['role']??'admin');$d=['username'=>strtolower(trim($_POST['username']??'')),'password'=>(string)($_POST['password']??''),'nama_tampil'=>trim($_POST['nama_tampil']??''),'role'=>$role,'nidn'=>$role==='dosen'?trim($_POST['nidn']??''):'','is_active'=>isset($_POST['is_active'])?1:0];if(!preg_match('/^[a-z0-9._-]{3,40}$/',$d['username'])||strlen($d['password'])<8||$d['nama_tampil']===''||!in_array($d['role'],['admin','dosen','pimpinan'],true)||($d['role']==='dosen'&&preg_match('/^[0-9]{10}$/',$d['nidn'])!==1)||mb_strlen($d['nama_tampil'])>80){flash('danger','Periksa username, password minimal 8 karakter, nama, role, dan NIDN dosen.');redirect('settings');}try{$this->model->saveUser($d,true);log_activity('CREATE','users','Membuat akun '.$d['username']);flash('success','Akun pengguna berhasil dibuat.');}catch(\Throwable $e){flash('danger','Akun gagal dibuat. Pastikan username unik dan NIDN dosen valid.');}redirect('settings');}

 public function updateUser():void{
  $this->requireRole(['admin']);$this->post();$id=(int)($_POST['id_user']??0);$before=$this->model->user($id);if(!$before){flash('danger','Akun tidak ditemukan.');redirect('settings');}
  $self=(int)\SiAkad\Core\Auth::user()['id_user']===$id;
  $role=$self?$before['role']:trim($_POST['role']??'admin');
  $active=$self?(int)$before['is_active']:(isset($_POST['is_active'])?1:0);
  $nidn=$role==='dosen'?trim($_POST['nidn']??($before['nidn']??'')):'';
  $d=['id_user'=>$id,'username'=>strtolower(trim($_POST['username']??'')),'nama_tampil'=>trim($_POST['nama_tampil']??''),'password'=>(string)($_POST['password']??''),'role'=>$role,'nidn'=>$nidn,'is_active'=>$active];
  $valid=preg_match('/^[a-z0-9._-]{3,40}$/',$d['username'])===1&&$d['nama_tampil']!==''&&mb_strlen($d['nama_tampil'])<=80&&in_array($role,['admin','dosen','pimpinan'],true)&&($d['password']===''||strlen($d['password'])>=8)&&($role!=='dosen'||preg_match('/^[0-9]{10}$/',$nidn)===1);
  if(!$valid){flash('danger','Periksa username, nama, password (jika diisi), role, dan NIDN dosen.');redirect('settings');}
  try{$this->model->saveUser($d,false);log_activity('UPDATE','users','Memperbarui akun '.$d['username'],$before,['id_user'=>$id,'username'=>$d['username'],'nama_tampil'=>$d['nama_tampil'],'role'=>$role,'nidn'=>$nidn,'is_active'=>$active]);
   if($self){$_SESSION['user']['username']=$d['username'];$_SESSION['user']['nama_tampil']=$d['nama_tampil'];}
   flash('success','Informasi akun berhasil diperbarui.');
  }catch(\Throwable $e){flash('danger',$e instanceof \PDOException&&$e->getCode()==='23000'?'Username sudah digunakan atau relasi dosen tidak valid.':'Informasi akun gagal diperbarui.');}
  redirect('settings');
 }
 public function toggleUser():void{$this->requireRole(['admin']);$this->post();$id=(int)($_POST['id_user']??0);$active=(int)($_POST['is_active']??0);$db=\SiAkad\Core\Database::connection();$s=$db->prepare('UPDATE users SET is_active=? WHERE id_user=? AND id_user<>?');$s->execute([$active,$id,\SiAkad\Core\Auth::user()['id_user']]);log_activity('UPDATE','users','Mengubah status akun ID '.$id);flash('success','Status akun diperbarui.');redirect('settings');}
}
