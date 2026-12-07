<?php
namespace SiAkad\Controllers;
use SiAkad\Core\Controller;
use SiAkad\Models\ReportModel;
use SiAkad\Models\AcademicModel;
class ReportController extends Controller
{
 public function index():void{
  $this->requireRole(['admin','pimpinan']);$academic=new AcademicModel();$settings=$academic->settings();$courses=$academic->allCourses();$cohorts=$academic->cohorts();$semesters=$academic->semesters();
  $semester=trim($_GET['semester']??($settings['active_semester']??'2026/2027 Ganjil'));
  $defaultKode='IF201';if($courses&&!in_array($defaultKode,array_column($courses,'kode_mk'),true))$defaultKode=$courses[0]['kode_mk'];
  $kode=trim($_GET['kode_mk']??$defaultKode);if($kode!==''&&!in_array($kode,array_column($courses,'kode_mk'),true))$kode=$defaultKode;
  $defaultAngkatan=in_array(2024,array_map('intval',$cohorts),true)?2024:(int)($cohorts[0]??2024);
  $angkatan=max(2000,(int)($_GET['angkatan']??$defaultAngkatan));$reports=new ReportModel();$data=$reports->all($semester,$kode,$angkatan);
  $this->view('reports/index',['title'=>'Statistik & Laporan','data'=>$data,'semester'=>$semester,'semesters'=>$semesters,'courses'=>$courses,'kode'=>$kode,'angkatan'=>$angkatan,'cohorts'=>$cohorts]);
 }
}
