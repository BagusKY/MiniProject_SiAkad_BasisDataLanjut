<?php
namespace SiAkad\Controllers;
use SiAkad\Core\Controller;
class NotFoundController extends Controller { public function index():void{http_response_code(404);$this->view('errors/404',['title'=>'Halaman tidak ditemukan']);} }
