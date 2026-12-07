<?php
namespace SiAkad\Controllers;
use SiAkad\Core\Controller;
use SiAkad\Core\Auth;
use SiAkad\Core\Database;
class ExportController extends Controller
{
 public function csv():void{$this->requireRole(['admin']);$type=trim($_GET['type']??'');$db=Database::connection();$queries=['students'=>['SELECT nim,nama,prodi,angkatan FROM mahasiswa ORDER BY nama','mahasiswa.csv'],'lecturers'=>['SELECT nidn,nama_dosen,email FROM dosen ORDER BY nama_dosen','dosen.csv'],'courses'=>['SELECT kode_mk,nama_mk,sks,nidn FROM matakuliah ORDER BY kode_mk','mata-kuliah.csv'],'krs'=>['SELECT nim,kode_mk,semester,nilai_angka FROM krs ORDER BY semester,nim','krs.csv']];if(!isset($queries[$type])){http_response_code(404);exit('Export tidak tersedia');}$rows=$db->query($queries[$type][0])->fetchAll();header('Content-Type: text/csv; charset=utf-8');header('Content-Disposition: attachment; filename="'.$queries[$type][1].'"');$out=fopen('php://output','w');fwrite($out,"\xEF\xBB\xBF");if($rows){fputcsv($out,array_keys($rows[0]),';');foreach($rows as $row)fputcsv($out,$row,';');}fclose($out);exit;}
}
