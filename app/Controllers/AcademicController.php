<?php
namespace SiAkad\Controllers;
use SiAkad\Core\Controller;
use SiAkad\Models\AcademicModel;
use SiAkad\Core\Database;
class AcademicController extends Controller
{
 private AcademicModel $model;public function __construct(){$this->model=new AcademicModel();}
 public function index():void{$this->requireLogin();$q=trim($_GET['q']??'');$pg=paginate($this->model->countStudents($q));$students=$this->model->students($q,'','',$pg['perPage'],$pg['offset']);$this->view('academic/index',['title'=>'Akademik Mahasiswa','students'=>$students,'search'=>$q,'pagination'=>$pg]);}
 public function profile():void{$this->requireLogin();$nim=trim($_GET['nim']??'');if($nim===''){ $first=$this->model->students('','','',1,0);$nim=$first[0]['nim']??''; }$student=$nim?$this->model->studentProfile($nim):null;if(!$student){flash('warning','Mahasiswa belum tersedia.');redirect('academic');}$semester=trim($_GET['semester']??'');$viewer=\SiAkad\Core\Auth::user();$nidn=($viewer['role']??'')==='dosen'?($viewer['nidn']??''):'';$rows=$this->model->studentKrs($nim,$semester,$nidn);$totalSks=0;$weighted=0;$weightSks=0;foreach($rows as $r){$totalSks+=(int)$r['sks'];if($r['nilai_angka']!==null){$weighted+=(float)$r['nilai_angka']*(int)$r['sks'];$weightSks+=(int)$r['sks'];}}$average=$weightSks?round($weighted/$weightSks,2):null;$settings=$this->model->settings();$this->view('academic/profile',['title'=>'Profil Akademik','student'=>$student,'rows'=>$rows,'semester'=>$semester,'semesters'=>$this->model->semesters(),'totalSks'=>$totalSks,'average'=>$average,'settings'=>$settings]);}
 public function transcript():void{$this->requireLogin();$nim=trim($_GET['nim']??'');$student=$this->model->studentProfile($nim);if(!$student){flash('danger','Mahasiswa tidak ditemukan.');redirect('academic');}$viewer=\SiAkad\Core\Auth::user();$nidn=($viewer['role']??'')==='dosen'?($viewer['nidn']??''):'';$rows=$this->model->studentKrs($nim,'',$nidn);$this->view('academic/transcript',['title'=>'Transkrip Akademik','student'=>$student,'rows'=>$rows]);}
}
