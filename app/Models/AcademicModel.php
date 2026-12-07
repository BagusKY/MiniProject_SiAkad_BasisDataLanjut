<?php
namespace SiAkad\Models;
use PDO;
use SiAkad\Core\Database;

class AcademicModel
{
    private PDO $db;
    public function __construct() { $this->db = Database::connection(); }
    public function pdo(): PDO { return $this->db; }

    // Mahasiswa
    public function students(string $search = '', string $prodi = '', string $angkatan = '', int $limit = 10, int $offset = 0): array {
        $sql = 'SELECT nim,nama,prodi,angkatan FROM mahasiswa WHERE 1=1'; $params=[];
        if ($search !== '') { $sql .= ' AND (nim LIKE ? OR nama LIKE ?)'; $params[]="%$search%"; $params[]="%$search%"; }
        if ($prodi !== '') { $sql .= ' AND prodi = ?'; $params[]=$prodi; }
        if ($angkatan !== '') { $sql .= ' AND angkatan = ?'; $params[]=(int)$angkatan; }
        $sql .= ' ORDER BY nama ASC LIMIT ' . max(1,$limit) . ' OFFSET ' . max(0,$offset);
        $s=$this->db->prepare($sql); $s->execute($params); return $s->fetchAll();
    }
    public function countStudents(string $search='',string $prodi='',string $angkatan=''): int {
        $sql='SELECT COUNT(*) FROM mahasiswa WHERE 1=1'; $p=[];
        if($search!==''){$sql.=' AND (nim LIKE ? OR nama LIKE ?)';$p[]="%$search%";$p[]="%$search%";}
        if($prodi!==''){$sql.=' AND prodi=?';$p[]=$prodi;} if($angkatan!==''){$sql.=' AND angkatan=?';$p[]=(int)$angkatan;}
        $s=$this->db->prepare($sql);$s->execute($p);return (int)$s->fetchColumn();
    }
    public function student(string $nim): ?array { $s=$this->db->prepare('SELECT * FROM mahasiswa WHERE nim=?');$s->execute([$nim]);return $s->fetch() ?: null; }
    public function studyPrograms(): array { return $this->db->query('SELECT DISTINCT prodi FROM mahasiswa WHERE prodi<>\'\' ORDER BY prodi')->fetchAll(PDO::FETCH_COLUMN); }
    public function cohorts(): array { return $this->db->query('SELECT DISTINCT angkatan FROM mahasiswa ORDER BY angkatan DESC')->fetchAll(PDO::FETCH_COLUMN); }
    public function saveStudent(array $d, bool $create, ?string $originalNim=null): void {
        if($create){$s=$this->db->prepare('INSERT INTO mahasiswa(nim,nama,prodi,angkatan) VALUES(?,?,?,?)');$s->execute([$d['nim'],$d['nama'],$d['prodi'],$d['angkatan']]);return;}
        $old=$originalNim ?: $d['nim'];
        $this->db->beginTransaction();
        try {
            $check=$this->db->prepare('SELECT nim FROM mahasiswa WHERE nim=? FOR UPDATE');$check->execute([$old]);
            if(!$check->fetch()) throw new \DomainException('Data mahasiswa asal tidak ditemukan. Muat ulang daftar lalu coba kembali.');
            if($old===$d['nim']) {
                $u=$this->db->prepare('UPDATE mahasiswa SET nama=?,prodi=?,angkatan=? WHERE nim=?');
                $u->execute([$d['nama'],$d['prodi'],$d['angkatan'],$old]);
            } else {
                $i=$this->db->prepare('INSERT INTO mahasiswa(nim,nama,prodi,angkatan) VALUES(?,?,?,?)');
                $i->execute([$d['nim'],$d['nama'],$d['prodi'],$d['angkatan']]);
                $u=$this->db->prepare('UPDATE krs SET nim=? WHERE nim=?');$u->execute([$d['nim'],$old]);
                $del=$this->db->prepare('DELETE FROM mahasiswa WHERE nim=?');$del->execute([$old]);
            }
            $this->db->commit();
        } catch(\Throwable $e) { if($this->db->inTransaction())$this->db->rollBack(); throw $e; }
    }
    public function deleteStudent(string $nim): void { $s=$this->db->prepare('DELETE FROM mahasiswa WHERE nim=?');$s->execute([$nim]); }

    // Dosen
    public function lecturers(string $search='',int $limit=10,int $offset=0): array {
        $sql='SELECT d.nidn,d.nama_dosen,d.email,COUNT(mk.kode_mk) AS jumlah_mk FROM dosen d LEFT JOIN matakuliah mk ON mk.nidn=d.nidn WHERE (d.nidn LIKE ? OR d.nama_dosen LIKE ? OR COALESCE(d.email,\'\') LIKE ?) GROUP BY d.nidn,d.nama_dosen,d.email ORDER BY d.nama_dosen LIMIT '.max(1,$limit).' OFFSET '.max(0,$offset);
        $s=$this->db->prepare($sql);$like="%$search%";$s->execute([$like,$like,$like]);return $s->fetchAll();
    }
    public function countLecturers(string $search=''): int { $s=$this->db->prepare('SELECT COUNT(*) FROM dosen WHERE nidn LIKE ? OR nama_dosen LIKE ? OR COALESCE(email,\'\') LIKE ?');$l="%$search%";$s->execute([$l,$l,$l]);return (int)$s->fetchColumn(); }
    public function lecturer(string $nidn): ?array { $s=$this->db->prepare('SELECT * FROM dosen WHERE nidn=?');$s->execute([$nidn]);return $s->fetch()?:null; }
    public function saveLecturer(array $d,bool $create, ?string $originalNidn=null): void {
        if($create){$s=$this->db->prepare('INSERT INTO dosen(nidn,nama_dosen,email) VALUES(?,?,?)');$s->execute([$d['nidn'],$d['nama_dosen'],$d['email']?:null]);return;}
        $old=$originalNidn ?: $d['nidn'];
        $this->db->beginTransaction();
        try {
            $check=$this->db->prepare('SELECT nidn FROM dosen WHERE nidn=? FOR UPDATE');$check->execute([$old]);
            if(!$check->fetch()) throw new \DomainException('Data dosen asal tidak ditemukan. Muat ulang daftar lalu coba kembali.');
            if($old===$d['nidn']) {
                $u=$this->db->prepare('UPDATE dosen SET nama_dosen=?,email=? WHERE nidn=?');
                $u->execute([$d['nama_dosen'],$d['email']?:null,$old]);
            } else {
                $i=$this->db->prepare('INSERT INTO dosen(nidn,nama_dosen,email) VALUES(?,?,?)');
                $i->execute([$d['nidn'],$d['nama_dosen'],$d['email']?:null]);
                $u=$this->db->prepare('UPDATE matakuliah SET nidn=? WHERE nidn=?');$u->execute([$d['nidn'],$old]);
                $u=$this->db->prepare('UPDATE users SET nidn=? WHERE nidn=?');$u->execute([$d['nidn'],$old]);
                $del=$this->db->prepare('DELETE FROM dosen WHERE nidn=?');$del->execute([$old]);
            }
            $this->db->commit();
        } catch(\Throwable $e) { if($this->db->inTransaction())$this->db->rollBack(); throw $e; }
    }
    public function deleteLecturer(string $nidn): void { $s=$this->db->prepare('DELETE FROM dosen WHERE nidn=?');$s->execute([$nidn]); }

    // Mata kuliah
    public function courses(string $search='',string $nidn='',int $limit=10,int $offset=0): array {
        $sql='SELECT mk.kode_mk,mk.nama_mk,mk.sks,mk.nidn,d.nama_dosen,COUNT(k.nim) AS jumlah_peserta FROM matakuliah mk LEFT JOIN dosen d ON d.nidn=mk.nidn LEFT JOIN krs k ON k.kode_mk=mk.kode_mk WHERE (mk.kode_mk LIKE ? OR mk.nama_mk LIKE ? OR COALESCE(d.nama_dosen,\'\') LIKE ?)';$p=["%$search%","%$search%","%$search%"];
        if($nidn!==''){$sql.=' AND mk.nidn=?';$p[]=$nidn;} $sql.=' GROUP BY mk.kode_mk,mk.nama_mk,mk.sks,mk.nidn,d.nama_dosen ORDER BY mk.kode_mk LIMIT '.max(1,$limit).' OFFSET '.max(0,$offset);
        $s=$this->db->prepare($sql);$s->execute($p);return $s->fetchAll();
    }
    public function countCourses(string $search='',string $nidn=''): int {
        $sql='SELECT COUNT(*) FROM matakuliah mk LEFT JOIN dosen d ON d.nidn=mk.nidn WHERE (mk.kode_mk LIKE ? OR mk.nama_mk LIKE ? OR COALESCE(d.nama_dosen,\'\') LIKE ?)';$p=["%$search%","%$search%","%$search%"];
        if($nidn!==''){$sql.=' AND mk.nidn=?';$p[]=$nidn;} $s=$this->db->prepare($sql);$s->execute($p);return (int)$s->fetchColumn();
    }
    public function course(string $kode): ?array { $s=$this->db->prepare('SELECT * FROM matakuliah WHERE kode_mk=?');$s->execute([$kode]);return $s->fetch()?:null; }
    public function saveCourse(array $d,bool $create, ?string $originalKode=null): void {
        if($create){$s=$this->db->prepare('INSERT INTO matakuliah(kode_mk,nama_mk,sks,nidn) VALUES(?,?,?,?)');$s->execute([$d['kode_mk'],$d['nama_mk'],$d['sks'],$d['nidn']?:null]);return;}
        $old=$originalKode ?: $d['kode_mk'];
        $this->db->beginTransaction();
        try {
            $check=$this->db->prepare('SELECT kode_mk FROM matakuliah WHERE kode_mk=? FOR UPDATE');$check->execute([$old]);
            if(!$check->fetch()) throw new \DomainException('Mata kuliah asal tidak ditemukan. Muat ulang daftar lalu coba kembali.');
            if($old===$d['kode_mk']) {
                $u=$this->db->prepare('UPDATE matakuliah SET nama_mk=?,sks=?,nidn=? WHERE kode_mk=?');
                $u->execute([$d['nama_mk'],$d['sks'],$d['nidn']?:null,$old]);
            } else {
                $i=$this->db->prepare('INSERT INTO matakuliah(kode_mk,nama_mk,sks,nidn) VALUES(?,?,?,?)');
                $i->execute([$d['kode_mk'],$d['nama_mk'],$d['sks'],$d['nidn']?:null]);
                $u=$this->db->prepare('UPDATE krs SET kode_mk=? WHERE kode_mk=?');$u->execute([$d['kode_mk'],$old]);
                $del=$this->db->prepare('DELETE FROM matakuliah WHERE kode_mk=?');$del->execute([$old]);
            }
            $this->db->commit();
        } catch(\Throwable $e) { if($this->db->inTransaction())$this->db->rollBack(); throw $e; }
    }
    public function deleteCourse(string $kode): void { $s=$this->db->prepare('DELETE FROM matakuliah WHERE kode_mk=?');$s->execute([$kode]); }
    public function allLecturers(): array { return $this->db->query('SELECT nidn,nama_dosen FROM dosen ORDER BY nama_dosen')->fetchAll(); }
    public function allStudents(): array { return $this->db->query('SELECT nim,nama,prodi,angkatan FROM mahasiswa ORDER BY nama')->fetchAll(); }
    public function allCourses(): array { return $this->db->query('SELECT kode_mk,nama_mk,sks,nidn FROM matakuliah ORDER BY nama_mk')->fetchAll(); }

    // KRS
    public function krsRows(string $search='',string $semester='',string $kodeMk='',int $limit=10,int $offset=0,string $nidn=''): array {
        $sql='SELECT k.nim,m.nama,m.prodi,k.kode_mk,mk.nama_mk,mk.sks,k.semester,k.nilai_angka FROM krs k INNER JOIN mahasiswa m ON m.nim=k.nim INNER JOIN matakuliah mk ON mk.kode_mk=k.kode_mk WHERE (m.nim LIKE ? OR m.nama LIKE ? OR mk.nama_mk LIKE ?)';$p=["%$search%","%$search%","%$search%"];
        if($semester!==''){$sql.=' AND k.semester=?';$p[]=$semester;}if($kodeMk!==''){$sql.=' AND k.kode_mk=?';$p[]=$kodeMk;}if($nidn!==''){$sql.=' AND mk.nidn=?';$p[]=$nidn;}
        $sql.=' ORDER BY k.semester DESC,m.nama,mk.nama_mk LIMIT '.max(1,$limit).' OFFSET '.max(0,$offset);$s=$this->db->prepare($sql);$s->execute($p);return $s->fetchAll();
    }
    public function countKrs(string $search='',string $semester='',string $kodeMk='',string $nidn=''): int {
        $sql='SELECT COUNT(*) FROM krs k INNER JOIN mahasiswa m ON m.nim=k.nim INNER JOIN matakuliah mk ON mk.kode_mk=k.kode_mk WHERE (m.nim LIKE ? OR m.nama LIKE ? OR mk.nama_mk LIKE ?)';$p=["%$search%","%$search%","%$search%"];
        if($semester!==''){$sql.=' AND k.semester=?';$p[]=$semester;}if($kodeMk!==''){$sql.=' AND k.kode_mk=?';$p[]=$kodeMk;}if($nidn!==''){$sql.=' AND mk.nidn=?';$p[]=$nidn;}$s=$this->db->prepare($sql);$s->execute($p);return (int)$s->fetchColumn();
    }
    public function addKrs(string $nim,string $kodeMk,string $semester,int $maxSks): void {
        $this->db->beginTransaction();
        try {
            $lock=$this->db->prepare('SELECT nim FROM mahasiswa WHERE nim=? FOR UPDATE');$lock->execute([$nim]);if(!$lock->fetch())throw new \DomainException('Mahasiswa tidak ditemukan.');
            $dup=$this->db->prepare('SELECT COUNT(*) FROM krs WHERE nim=? AND kode_mk=? AND semester=?');$dup->execute([$nim,$kodeMk,$semester]);if((int)$dup->fetchColumn()>0)throw new \DomainException('Mata kuliah sudah tercatat pada semester tersebut.');
            $sks=$this->db->prepare('SELECT sks FROM matakuliah WHERE kode_mk=?');$sks->execute([$kodeMk]);$newSks=$sks->fetchColumn();if($newSks===false)throw new \DomainException('Mata kuliah tidak ditemukan.');
            $sum=$this->db->prepare('SELECT COALESCE(SUM(mk.sks),0) FROM krs k INNER JOIN matakuliah mk ON mk.kode_mk=k.kode_mk WHERE k.nim=? AND k.semester=?');$sum->execute([$nim,$semester]);$current=(int)$sum->fetchColumn();
            if($current+(int)$newSks>$maxSks)throw new \DomainException('Total SKS akan melebihi batas ' . $maxSks . ' SKS.');
            $insert=$this->db->prepare('INSERT INTO krs(nim,kode_mk,semester,nilai_angka) VALUES(?,?,?,NULL)');$insert->execute([$nim,$kodeMk,$semester]);$this->db->commit();
        } catch(\Throwable $e) { if($this->db->inTransaction())$this->db->rollBack(); throw $e; }
    }
    public function krsRecord(string $nim,string $kode,string $semester): ?array {
        $s=$this->db->prepare('SELECT nim,kode_mk,semester,nilai_angka FROM krs WHERE nim=? AND kode_mk=? AND semester=?');
        $s->execute([$nim,$kode,$semester]);return $s->fetch()?:null;
    }
    public function updateKrs(array $original,array $target,int $maxSks): void {
        $this->db->beginTransaction();
        try {
            $origin=$this->db->prepare('SELECT nim FROM krs WHERE nim=? AND kode_mk=? AND semester=? FOR UPDATE');$origin->execute([$original['nim'],$original['kode_mk'],$original['semester']]);
            if(!$origin->fetch())throw new \DomainException('Data KRS asal tidak ditemukan. Muat ulang daftar lalu coba kembali.');
            $student=$this->db->prepare('SELECT nim FROM mahasiswa WHERE nim=? FOR UPDATE');$student->execute([$target['nim']]);
            if(!$student->fetch())throw new \DomainException('Mahasiswa tujuan tidak ditemukan.');
            $course=$this->db->prepare('SELECT sks FROM matakuliah WHERE kode_mk=?');$course->execute([$target['kode_mk']]);$newSks=$course->fetchColumn();
            if($newSks===false)throw new \DomainException('Mata kuliah tujuan tidak ditemukan.');
            $exists=$this->db->prepare('SELECT COUNT(*) FROM krs WHERE nim=? AND kode_mk=? AND semester=? AND NOT (nim=? AND kode_mk=? AND semester=?)');
            $exists->execute([$target['nim'],$target['kode_mk'],$target['semester'],$original['nim'],$original['kode_mk'],$original['semester']]);
            if((int)$exists->fetchColumn()>0)throw new \DomainException('Kombinasi mahasiswa, mata kuliah, dan semester tersebut sudah ada.');
            $sum=$this->db->prepare('SELECT COALESCE(SUM(mk.sks),0) FROM krs k INNER JOIN matakuliah mk ON mk.kode_mk=k.kode_mk WHERE k.nim=? AND k.semester=? AND NOT (k.nim=? AND k.kode_mk=? AND k.semester=?)');
            $sum->execute([$target['nim'],$target['semester'],$original['nim'],$original['kode_mk'],$original['semester']]);
            $current=(int)$sum->fetchColumn();
            if($current+(int)$newSks>$maxSks)throw new \DomainException('Total SKS akan melebihi batas '.$maxSks.' SKS.');
            $update=$this->db->prepare('UPDATE krs SET nim=?,kode_mk=?,semester=? WHERE nim=? AND kode_mk=? AND semester=?');
            $update->execute([$target['nim'],$target['kode_mk'],$target['semester'],$original['nim'],$original['kode_mk'],$original['semester']]);
            if($update->rowCount()===0 && !$this->krsRecord($target['nim'],$target['kode_mk'],$target['semester']))throw new \DomainException('Data KRS asal tidak ditemukan.');
            $this->db->commit();
        } catch(\Throwable $e) { if($this->db->inTransaction())$this->db->rollBack(); throw $e; }
    }
    public function deleteKrs(string $nim,string $kode,string $semester): void { $s=$this->db->prepare('DELETE FROM krs WHERE nim=? AND kode_mk=? AND semester=?');$s->execute([$nim,$kode,$semester]); }
    public function gradeRows(string $kodeMk='',string $semester='',string $nidn='',string $search='',int $limit=10,int $offset=0): array {
        $sql='SELECT k.nim,m.nama,m.prodi,m.angkatan,k.kode_mk,mk.nama_mk,mk.nidn,k.semester,k.nilai_angka FROM krs k INNER JOIN mahasiswa m ON m.nim=k.nim INNER JOIN matakuliah mk ON mk.kode_mk=k.kode_mk WHERE 1=1';$p=[];
        if($kodeMk!==''){$sql.=' AND k.kode_mk=?';$p[]=$kodeMk;}if($semester!==''){$sql.=' AND k.semester=?';$p[]=$semester;}if($nidn!==''){$sql.=' AND mk.nidn=?';$p[]=$nidn;}if($search!==''){$sql.=' AND (m.nim LIKE ? OR m.nama LIKE ? OR mk.nama_mk LIKE ?)';$l='%'.$search.'%';array_push($p,$l,$l,$l);}
        $sql.=' ORDER BY mk.nama_mk,m.nama LIMIT '.max(1,$limit).' OFFSET '.max(0,$offset);$s=$this->db->prepare($sql);$s->execute($p);return $s->fetchAll();
    }
    public function countGradeRows(string $kodeMk='',string $semester='',string $nidn='',string $search=''): int {
        $sql='SELECT COUNT(*) FROM krs k INNER JOIN mahasiswa m ON m.nim=k.nim INNER JOIN matakuliah mk ON mk.kode_mk=k.kode_mk WHERE 1=1';$p=[];
        if($kodeMk!==''){$sql.=' AND k.kode_mk=?';$p[]=$kodeMk;}if($semester!==''){$sql.=' AND k.semester=?';$p[]=$semester;}if($nidn!==''){$sql.=' AND mk.nidn=?';$p[]=$nidn;}if($search!==''){$sql.=' AND (m.nim LIKE ? OR m.nama LIKE ? OR mk.nama_mk LIKE ?)';$l='%'.$search.'%';array_push($p,$l,$l,$l);}
        $s=$this->db->prepare($sql);$s->execute($p);return (int)$s->fetchColumn();
    }
    public function updateGrade(string $nim,string $kode,string $semester,?float $nilai,?string $allowedNidn=null): void {
        if($allowedNidn!==null){$check=$this->db->prepare('SELECT COUNT(*) FROM matakuliah WHERE kode_mk=? AND nidn=?');$check->execute([$kode,$allowedNidn]);if(!(int)$check->fetchColumn())throw new \DomainException('Anda tidak memiliki akses untuk mengubah nilai mata kuliah ini.');}
        $s=$this->db->prepare('UPDATE krs SET nilai_angka=? WHERE nim=? AND kode_mk=? AND semester=?');$s->execute([$nilai,$nim,$kode,$semester]);if($s->rowCount()===0){$check=$this->db->prepare('SELECT COUNT(*) FROM krs WHERE nim=? AND kode_mk=? AND semester=?');$check->execute([$nim,$kode,$semester]);if(!(int)$check->fetchColumn())throw new \DomainException('Data KRS tidak ditemukan.');}
    }
    public function semesters(): array { return $this->db->query('SELECT DISTINCT semester FROM krs ORDER BY semester DESC')->fetchAll(PDO::FETCH_COLUMN); }
    public function studentProfile(string $nim): ?array { return $this->student($nim); }
    public function studentKrs(string $nim,string $semester='',string $nidn=''): array {
        $sql='SELECT k.nim,k.kode_mk,mk.nama_mk,mk.sks,k.semester,k.nilai_angka FROM krs k INNER JOIN matakuliah mk ON mk.kode_mk=k.kode_mk WHERE k.nim=?';$p=[$nim];if($semester!==''){$sql.=' AND k.semester=?';$p[]=$semester;}if($nidn!==''){$sql.=' AND mk.nidn=?';$p[]=$nidn;}$sql.=' ORDER BY k.semester DESC,mk.nama_mk';$s=$this->db->prepare($sql);$s->execute($p);return $s->fetchAll();
    }
    public function settings(): array { $r=$this->db->query('SELECT setting_key,setting_value FROM app_settings')->fetchAll();$out=[];foreach($r as $row)$out[$row['setting_key']]=$row['setting_value'];return $out; }
    public function saveSettings(array $settings): void { $this->db->beginTransaction();try{$s=$this->db->prepare('INSERT INTO app_settings(setting_key,setting_value) VALUES(?,?) ON DUPLICATE KEY UPDATE setting_value=VALUES(setting_value)');foreach($settings as $k=>$v)$s->execute([$k,$v]);$this->db->commit();}catch(\Throwable $e){$this->db->rollBack();throw $e;} }
    public function recentActivity(int $limit=8): array { return $this->db->query('SELECT l.*,u.nama_tampil FROM activity_logs l LEFT JOIN users u ON u.id_user=l.id_user ORDER BY l.created_at DESC LIMIT '.max(1,$limit))->fetchAll(); }
    public function users(): array { return $this->db->query('SELECT u.id_user,u.username,u.nama_tampil,u.role,u.nidn,u.is_active,d.nama_dosen FROM users u LEFT JOIN dosen d ON d.nidn=u.nidn ORDER BY u.role,u.nama_tampil')->fetchAll(); }
    public function user(int $id): ?array { $s=$this->db->prepare('SELECT id_user,username,nama_tampil,role,nidn,is_active FROM users WHERE id_user=?');$s->execute([$id]);return $s->fetch()?:null; }
    public function saveUser(array $d,bool $create): void {
        if($create){$s=$this->db->prepare('INSERT INTO users(username,password_hash,nama_tampil,role,nidn,is_active) VALUES(?,?,?,?,?,?)');$s->execute([$d['username'],password_hash($d['password'],PASSWORD_DEFAULT),$d['nama_tampil'],$d['role'],$d['nidn']?:null,$d['is_active']]);return;}
        if(($d['password']??'')!==''){$s=$this->db->prepare('UPDATE users SET username=?,nama_tampil=?,role=?,nidn=?,is_active=?,password_hash=? WHERE id_user=?');$s->execute([$d['username'],$d['nama_tampil'],$d['role'],$d['nidn']?:null,$d['is_active'],password_hash($d['password'],PASSWORD_DEFAULT),$d['id_user']]);}
        else{$s=$this->db->prepare('UPDATE users SET username=?,nama_tampil=?,role=?,nidn=?,is_active=? WHERE id_user=?');$s->execute([$d['username'],$d['nama_tampil'],$d['role'],$d['nidn']?:null,$d['is_active'],$d['id_user']]);}
    }
    public function deleteUser(int $id): void { $s=$this->db->prepare('DELETE FROM users WHERE id_user=?');$s->execute([$id]); }
}
