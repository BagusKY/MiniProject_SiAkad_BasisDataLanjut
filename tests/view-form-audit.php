<?php
// Lightweight render check for key form fields; run with: php tests/view-form-audit.php
function e(mixed $v): string { return htmlspecialchars((string)($v ?? ''), ENT_QUOTES, 'UTF-8'); }
function route_url(string $p, array $a=[]): string { return '/index.php?page='.$p.'&'.http_build_query($a); }
function csrf_field(): string { return '<input type="hidden" name="_csrf" value="test">'; }
$root=dirname(__DIR__).'/app/Views';
$cases=[
 ['students/form.php',['title'=>'Edit Mahasiswa','item'=>['nim'=>'2401010002','nama'=>'Bella','prodi'=>'Informatika','angkatan'=>2024],'old'=>[],'programs'=>['Informatika']],['nim','nama','prodi','angkatan']],
 ['lecturers/form.php',['title'=>'Edit Dosen','item'=>['nidn'=>'0011018001','nama_dosen'=>'Hendra','email'=>'h@example.com'],'old'=>[]],['nidn','nama_dosen','email']],
 ['courses/form.php',['title'=>'Edit MK','item'=>['kode_mk'=>'IF201','nama_mk'=>'Basis Data','sks'=>3,'nidn'=>'0011018001'],'old'=>[],'lecturers'=>[['nidn'=>'0011018001','nama_dosen'=>'Hendra']]],['kode_mk','nama_mk','sks','nidn']],
 ['krs/form.php',['title'=>'Edit KRS','item'=>['nim'=>'2401010002','kode_mk'=>'IF201','semester'=>'2026/2027 Ganjil','nilai_angka'=>92],'old'=>[],'students'=>[['nim'=>'2401010002','nama'=>'Bella','prodi'=>'Informatika']],'courses'=>[['kode_mk'=>'IF201','nama_mk'=>'Basis Data','sks'=>3]],'semesters'=>['2026/2027 Ganjil'],'settings'=>['max_sks'=>24,'active_semester'=>'2026/2027 Ganjil']],['nim','kode_mk','semester']],
];
foreach($cases as [$file,$vars,$fields]){
 extract($vars,EXTR_SKIP); ob_start(); include $root.'/'.$file; $html=ob_get_clean();
 foreach($fields as $field) if(!preg_match('/name="'.preg_quote($field,'/').'"/',$html)) throw new RuntimeException($file.' missing field '.$field);
 foreach(['nim','nidn','kode_mk'] as $key) if(preg_match('/name="'.$key.'"[^>]*(readonly|disabled)/i',$html)) throw new RuntimeException($file.' has locked '.$key);
 echo $file.': PASS'.PHP_EOL;
 unset($title,$item,$old,$programs,$lecturers,$students,$courses,$semesters,$settings,$subtitle);
}
