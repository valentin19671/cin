<?php
namespace App\ControllersApi;
use App\Core\Controller;
use App\Core\Auth;
use App\Models\Points;

class ApiProgressController extends Controller {
  public function heartbeat(){
    if(!Auth::check()) return $this->json(['ok'=>false,'error'=>'unauth'], 401);
    $in = json_decode(file_get_contents('php://input'), true) ?? [];
    $video = (int)($in['video_id'] ?? 0);
    $session = (string)($in['session_id'] ?? '');
    $played = $in['played'] ?? [];
    $added = 0;
    foreach($played as $rng){
      $from = (int)($rng[0] ?? 0);
      $to   = (int)($rng[1] ?? 0);
      if($to > $from){
        $added += Points::addUniqueSeconds(Auth::id(), $video, $from, $to, $session);
      }
    }
    $this->json(['ok'=>true,'added'=>$added]);
  }
}
