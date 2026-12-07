<?php
namespace SiAkad\Controllers;
use SiAkad\Core\Controller;
use SiAkad\Core\Database;
use SiAkad\Models\ReportModel;
use SiAkad\Models\AcademicModel;

class DashboardController extends Controller
{
    public function index(): void {
        $this->requireLogin();$db=Database::connection();$model=new AcademicModel();$settings=$model->settings();$semester=$settings['active_semester']??'2026/2027 Ganjil';
        $counts=['mahasiswa'=>(int)$db->query('SELECT COUNT(*) FROM mahasiswa')->fetchColumn(),'dosen'=>(int)$db->query('SELECT COUNT(*) FROM dosen')->fetchColumn(),'matakuliah'=>(int)$db->query('SELECT COUNT(*) FROM matakuliah')->fetchColumn(),'krs'=>(int)$db->query('SELECT COUNT(*) FROM krs')->fetchColumn()];
        $prodi=(new ReportModel())->report2a();$average=(new ReportModel())->report2c();
        $semesterStmt=$db->prepare('SELECT COUNT(*) FROM krs WHERE semester=?');$semesterStmt->execute([$semester]);$counts['krs_semester']=(int)$semesterStmt->fetchColumn();
        $passStmt=$db->prepare('SELECT COUNT(*) FROM krs WHERE semester=? AND nilai_angka>=55');$passStmt->execute([$semester]);$pass=(int)$passStmt->fetchColumn();
        $failStmt=$db->prepare('SELECT COUNT(*) FROM krs WHERE semester=? AND nilai_angka<55');$failStmt->execute([$semester]);$fail=(int)$failStmt->fetchColumn();
        $activities=$model->recentActivity(7);
        $this->view('dashboard/index',['title'=>'Dashboard','counts'=>$counts,'prodi'=>$prodi,'average'=>$average,'semester'=>$semester,'pass'=>$pass,'fail'=>$fail,'activities'=>$activities]);
    }
}
