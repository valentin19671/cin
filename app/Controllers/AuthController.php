<?php
namespace App\Controllers;
use App\Core\Controller;
use App\Core\Auth;
use App\Models\User;

class AuthController extends Controller {
  public function loginForm(){ $title="Вход"; $view='auth/login.php'; $this->render($view, compact('title')); }
  public function registerForm(){ $title="Регистрация"; $view='auth/register.php'; $this->render($view, compact('title')); }

  public function login(){
    $email = $_POST['email'] ?? '';
    $password = $_POST['password'] ?? '';
    $u = User::findByEmail($email);
    if(!$u || !password_verify($password, $u['password_hash'])){
      $_SESSION['flash'] = 'Неверные данные';
      header('Location: /login'); return;
    }
    Auth::login(['id'=>$u['id'],'email'=>$u['email'],'nickname'=>$u['nickname'],'role'=>$u['role']]);
    header('Location: /'); 
  }

  public function register(){
    $email = trim($_POST['email'] ?? '');
    $password = $_POST['password'] ?? '';
    $nickname = trim($_POST['nickname'] ?? '');
    if(!$email || !$password || !$nickname){ $_SESSION['flash']='Заполните поля'; header('Location:/register'); return; }
    if(User::findByEmail($email)){ $_SESSION['flash']='Почта занята'; header('Location:/register'); return; }
    $id = User::create($email, $password, $nickname);
    $u = User::findById($id);
    \App\Core\Auth::login(['id'=>$u['id'],'email'=>$u['email'],'nickname'=>$u['nickname'],'role'=>$u['role']]);
    header('Location: /');
  }

  public function logout(){ Auth::logout(); header('Location: /'); }
}
