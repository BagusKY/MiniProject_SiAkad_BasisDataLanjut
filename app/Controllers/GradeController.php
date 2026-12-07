<?php
namespace SiAkad\Controllers;
use SiAkad\Core\Controller;
use SiAkad\Core\Auth;
use SiAkad\Models\AcademicModel;
class GradeController extends Controller
{
 private AcademicModel $model;public function __construct(){$this->model=new AcademicModel();}
 public function index():void{$this->requireRole(['admin','dosen']);$user=Auth::user();$nidn=$user['role']==='dosen'?$user['nidn']:'';$kode=trim($_GET['kode_mk']??'');$semester=trim($_GET['semester']??'');$q=trim($_GET['q']??'');$pg=paginate($this->model->countGradeRows($kode,$semester,$nidn,$q));$rows=$this->model->gradeRows($kode,$semester,$nidn,$q,$pg['perPage'],$pg['offset']);$this->view('grades/index',['title'=>'Pengelolaan Nilai','rows'=>$rows,'pagination'=>$pg,'search'=>$q,'kode'=>$kode,'semester'=>$semester,'semesters'=>$this->model->semesters(),'courses'=>$nidn?$this->model->courses('', $nidn,100,0):$this->model->allCourses()]);}
 public function update():void{$this->requireRole(['admin','dosen']);$this->post();$nim=trim($_POST['nim']??'');$kode=trim($_POST['kode_mk']??'');$semester=trim($_POST['semester']??'');$rawNilai=trim((string)($_POST['nilai_angka']??''));$nilai=$rawNilai===''?null:filter_var($rawNilai,FILTER_VALIDATE_FLOAT);if($nilai===false||($nilai!==null&&($nilai<0||$nilai>100))){flash('danger','Nilai harus berupa angka 0 sampai 100, atau kosongkan untuk mengatur status belum dinilai.');redirect('grades',['kode_mk'=>$kode,'semester'=>$semester]);}$user=Auth::user();try{$this->model->updateGrade($nim,$kode,$semester,$nilai===null?null:(float)$nilai,$user['role']==='dosen'?$user['nidn']:null);log_activity('UPDATE','nilai','Mengubah nilai '.$nim.' pada '.$kode,null,['nim'=>$nim,'kode_mk'=>$kode,'semester'=>$semester,'nilai'=>$nilai]);flash('success','Nilai berhasil diperbarui.');}catch(\Throwable $e){flash('danger',$e instanceof \DomainException?$e->getMessage():'Nilai gagal diperbarui.');}redirect('grades',['kode_mk'=>$kode,'semester'=>$semester]);}
}
