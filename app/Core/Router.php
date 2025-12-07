<?php
namespace App\Core;

class Router {
  private array $routes = [];

  public function get(string $path, callable|array $handler) { $this->map('GET', $path, $handler); }
  public function post(string $path, callable|array $handler) { $this->map('POST', $path, $handler); }
  public function any(string $path, callable|array $handler) { $this->map('GET', $path, $handler); $this->map('POST', $path, $handler); }

  private function map(string $method, string $path, $handler) {
    $this->routes[$method][$path] = $handler;
  }

  public function dispatch() {
    $method = $_SERVER['REQUEST_METHOD'] ?? 'GET';
    $uri = parse_url($_SERVER['REQUEST_URI'] ?? '/', PHP_URL_PATH);

    // exact
    if(isset($this->routes[$method][$uri])) return $this->invoke($this->routes[$method][$uri]);

    // simple /path/{param}
    foreach(($this->routes[$method] ?? []) as $pattern => $handler){
      $regex = preg_replace('#\{([a-zA-Z_][a-zA-Z0-9_]*)\}#', '(?P<$1>[^/]+)', $pattern);
      $regex = "#^" . $regex . "$#";
      if(preg_match($regex, $uri, $m)){
        return $this->invoke($handler, $m);
      }
    }

    http_response_code(404);
    echo "404 Not Found";
  }

  private function invoke($handler, array $params = []){
    if(is_callable($handler)) return call_user_func($handler, $params);
    if(is_array($handler)){
      [$class, $method] = $handler;
      $obj = new $class;
      return $obj->$method($params);
    }
    throw new \RuntimeException('Invalid route handler');
  }
}
