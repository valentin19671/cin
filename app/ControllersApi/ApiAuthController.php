<?php
namespace App\ControllersApi;
use App\Core\Controller;
use App\Models\User;
use App\Core\Auth;

class ApiAuthController extends Controller {
  public function login(){
    $in = json_decode(file_get_contents('php://input'), true) ?? [];
    $u = User::findByEmail($in['email'] ?? '');
    if(!$u || !password_verify($in['password'] ?? '', $u['password_hash'])) return $this->json(['ok'=>false,'error'=>'invalid'], 401);
    Auth::login(['id'=>$u['id'],'email'=>$u['email'],'nickname'=>$u['nickname'],'role'=>$u['role']]);
    $this->json(['ok'=>true]);
  }
  public function register(){
    $in = json_decode(file_get_contents('php://input'), true) ?? [];
    if(!($in['email']??'') || !($in['password']??'') || !($in['nickname']??'')) return $this->json(['ok'=>false,'error'=>'data'], 400);
    if(User::findByEmail($in['email'])) return $this->json(['ok'=>false,'error'=>'exists'], 409);
    $id = User::create($in['email'], $in['password'], $in['nickname']);
    $u = User::findById($id);
    Auth::login(['id'=>$u['id'],'email'=>$u['email'],'nickname'=>$u['nickname'],'role'=>$u['role']]);
    $this->json(['ok'=>true]);
  }
}
