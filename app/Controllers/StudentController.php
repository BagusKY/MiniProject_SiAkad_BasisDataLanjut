<?php
namespace SiAkad\Controllers;
use SiAkad\Core\Controller;
use SiAkad\Models\AcademicModel;
use PDOException;

class StudentController extends Controller
{
    private AcademicModel $model;
    public function __construct(){ $this->model=new AcademicModel(); }
    private function rememberInput(array $data): void { $_SESSION['_old_student']=$data; }

    public function index(): void {
        $this->requireRole(['admin']);$search=trim($_GET['q']??'');$prodi=trim($_GET['prodi']??'');$angkatan=trim($_GET['angkatan']??'');$page=paginate($this->model->countStudents($search,$prodi,$angkatan));
        $rows=$this->model->students($search,$prodi,$angkatan,$page['perPage'],$page['offset']);
        $this->view('students/index',['title'=>'Data Mahasiswa','rows'=>$rows,'pagination'=>$page,'search'=>$search,'prodi'=>$prodi,'angkatan'=>$angkatan,'programs'=>$this->model->studyPrograms(),'cohorts'=>$this->model->cohorts()]);
    }
    public function create(): void { $this->requireRole(['admin']);$old=$_SESSION['_old_student']??[];unset($_SESSION['_old_student']);$this->view('students/form',['title'=>'Tambah Mahasiswa','item'=>null,'old'=>$old,'programs'=>$this->model->studyPrograms()]); }
    public function edit(): void { $this->requireRole(['admin']);$nim=trim($_GET['nim']??'');$item=$this->model->student($nim);if(!$item){flash('danger','Data mahasiswa tidak ditemukan.');redirect('students');}$old=$_SESSION['_old_student']??[];unset($_SESSION['_old_student']);$this->view('students/form',['title'=>'Ubah Mahasiswa','item'=>$item,'old'=>$old,'programs'=>$this->model->studyPrograms()]); }
    public function store(): void {
        $this->requireRole(['admin']);$this->post();$d=['nim'=>strtoupper(trim($_POST['nim']??'')),'nama'=>trim($_POST['nama']??''),'prodi'=>trim($_POST['prodi']??''),'angkatan'=>(int)($_POST['angkatan']??0)];
        if(!preg_match('/^[0-9]{10}$/',$d['nim'])||$d['nama']===''||mb_strlen($d['nama'])>50||$d['prodi']===''||mb_strlen($d['prodi'])>30||$d['angkatan']<2000||$d['angkatan']>2100){$this->rememberInput($d);flash('danger','Data belum valid. NIM harus tepat 10 digit, nama maksimal 50 karakter, program studi maksimal 30 karakter, dan angkatan 2000–2100.');redirect('students',['action'=>'create']);}
        try{$this->model->saveStudent($d,true);log_activity('CREATE','mahasiswa','Menambahkan mahasiswa '.$d['nama'],null,$d);flash('success','Mahasiswa berhasil ditambahkan.');redirect('students');}catch(\Throwable $e){$this->rememberInput($d);flash('danger',$e instanceof PDOException&&$e->getCode()==='23000'?'NIM sudah digunakan. Periksa kembali NIM yang dimasukkan.':'Data gagal disimpan. Periksa koneksi database, format input, dan struktur tabel.');redirect('students',['action'=>'create']);}
    }
    public function update(): void {
        $this->requireRole(['admin']);$this->post();
        $original=trim($_POST['original_nim']??'');
        $d=['nim'=>trim($_POST['nim']??''),'nama'=>trim($_POST['nama']??''),'prodi'=>trim($_POST['prodi']??''),'angkatan'=>(int)($_POST['angkatan']??0)];
        $d['original_nim']=$original;
        if(!preg_match('/^[0-9]{10}$/',$d['nim'])||$original===''||$d['nama']===''||mb_strlen($d['nama'])>50||$d['prodi']===''||mb_strlen($d['prodi'])>30||$d['angkatan']<2000||$d['angkatan']>2100){$this->rememberInput($d);flash('danger','Periksa NIM (10 digit), nama (maksimal 50 karakter), program studi (maksimal 30 karakter), dan tahun angkatan.');redirect('students',['action'=>'edit','nim'=>$original]);}
        $before=$this->model->student($original);
        try{$this->model->saveStudent($d,false,$original);log_activity('UPDATE','mahasiswa','Memperbarui data mahasiswa '.$d['nim'],$before,$d);flash('success',$original!==$d['nim']?'Data mahasiswa dan seluruh relasi KRS berhasil diperbarui.':'Data mahasiswa berhasil diperbarui.');redirect('students');}
        catch(\Throwable $e){$this->rememberInput($d);$message=$e instanceof \PDOException&&$e->getCode()==='23000'?'NIM baru sudah digunakan. Gunakan NIM yang belum terdaftar.':($e instanceof \DomainException?$e->getMessage():'Data gagal diperbarui. Periksa kembali data dan koneksi database.');flash('danger',$message);redirect('students',['action'=>'edit','nim'=>$original]);}
    }
    public function delete(): void { $this->requireRole(['admin']);$this->post();$nim=trim($_POST['nim']??'');$before=$this->model->student($nim);try{$this->model->deleteStudent($nim);log_activity('DELETE','mahasiswa','Menghapus mahasiswa '.$nim,$before,null);flash('success','Data mahasiswa berhasil dihapus.');}catch(PDOException $e){flash('danger','Mahasiswa tidak dapat dihapus karena masih memiliki riwayat KRS.');}redirect('students'); }
}
