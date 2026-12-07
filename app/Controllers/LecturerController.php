<?php
namespace SiAkad\Controllers;
use SiAkad\Core\Controller;
use SiAkad\Models\AcademicModel;

class LecturerController extends Controller
{
    private AcademicModel $model;
    public function __construct(){ $this->model=new AcademicModel(); }
    public function index():void {
        $this->requireRole(['admin']);$q=trim($_GET['q']??'');$pg=paginate($this->model->countLecturers($q));
        $this->view('lecturers/index',['title'=>'Data Dosen','rows'=>$this->model->lecturers($q,$pg['perPage'],$pg['offset']),'pagination'=>$pg,'search'=>$q]);
    }
    public function create():void{$this->requireRole(['admin']);$this->view('lecturers/form',['title'=>'Tambah Dosen','item'=>null,'old'=>$_SESSION['_old_lecturer']??[]]);unset($_SESSION['_old_lecturer']);}
    public function edit():void{$this->requireRole(['admin']);$key=trim($_GET['nidn']??'');$item=$this->model->lecturer($key);if(!$item){flash('danger','Dosen tidak ditemukan.');redirect('lecturers');}$old=$_SESSION['_old_lecturer']??[];unset($_SESSION['_old_lecturer']);$this->view('lecturers/form',['title'=>'Ubah Dosen','item'=>$item,'old'=>$old]);}
    private function input():array{return ['nidn'=>trim($_POST['nidn']??''),'nama_dosen'=>trim($_POST['nama_dosen']??''),'email'=>trim($_POST['email']??'')];}
    private function valid(array $d):bool{return preg_match('/^[0-9]{10}$/',$d['nidn'])===1&&$d['nama_dosen']!==''&&mb_strlen($d['nama_dosen'])<=50&&mb_strlen($d['email'])<=50&&($d['email']===''||filter_var($d['email'],FILTER_VALIDATE_EMAIL)!==false);}
    public function store():void{
        $this->requireRole(['admin']);$this->post();$d=$this->input();
        if(!$this->valid($d)){$_SESSION['_old_lecturer']=$d;flash('danger','NIDN harus 10 digit. Nama wajib diisi (maksimal 50 karakter) dan email harus valid.');redirect('lecturers',['action'=>'create']);}
        try{$this->model->saveLecturer($d,true);log_activity('CREATE','dosen','Menambahkan dosen '.$d['nama_dosen'],null,$d);flash('success','Data dosen berhasil ditambahkan.');redirect('lecturers');}
        catch(\Throwable $e){$_SESSION['_old_lecturer']=$d;flash('danger',$e instanceof \PDOException&&$e->getCode()==='23000'?'NIDN sudah terdaftar. Gunakan NIDN lain.':'Data dosen gagal disimpan. Periksa koneksi dan data yang dimasukkan.');redirect('lecturers',['action'=>'create']);}
    }
    public function update():void{
        $this->requireRole(['admin']);$this->post();$original=trim($_POST['original_nidn']??'');$d=$this->input();
        if(!preg_match('/^[0-9]{10}$/',$d['nidn'])||$original===''||$d['nama_dosen']===''||mb_strlen($d['nama_dosen'])>50||mb_strlen($d['email'])>50||($d['email']!==''&&filter_var($d['email'],FILTER_VALIDATE_EMAIL)===false)){
            $_SESSION['_old_lecturer']=$d+['original_nidn'=>$original];flash('danger','Periksa NIDN (10 digit), nama, dan format email.');redirect('lecturers',['action'=>'edit','nidn'=>$original]);
        }
        $before=$this->model->lecturer($original);
        try{$this->model->saveLecturer($d,false,$original);log_activity('UPDATE','dosen','Memperbarui dosen '.$d['nidn'],$before,$d);flash('success',$original!==$d['nidn']?'NIDN dan seluruh relasi mata kuliah serta akun dosen berhasil diperbarui.':'Data dosen berhasil diperbarui.');redirect('lecturers');}
        catch(\Throwable $e){$_SESSION['_old_lecturer']=$d+['original_nidn'=>$original];$msg=$e instanceof \PDOException&&$e->getCode()==='23000'?'NIDN baru sudah digunakan.':($e instanceof \DomainException?$e->getMessage():'Data dosen gagal diperbarui.');flash('danger',$msg);redirect('lecturers',['action'=>'edit','nidn'=>$original]);}
    }
    public function delete():void{$this->requireRole(['admin']);$this->post();$nidn=trim($_POST['nidn']??'');$before=$this->model->lecturer($nidn);try{$this->model->deleteLecturer($nidn);log_activity('DELETE','dosen','Menghapus dosen '.$nidn,$before,null);flash('success','Dosen berhasil dihapus.');}catch(\Throwable $e){flash('danger','Dosen tidak dapat dihapus karena masih mengampu mata kuliah atau terhubung dengan akun.');}redirect('lecturers');}
}
