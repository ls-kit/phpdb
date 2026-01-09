<?php
// --- CORS (optional): allow JS apps from other origins ---
$ALLOWED_ORIGINS = ['http://localhost', 'http://127.0.0.1'];
if(isset($_SERVER['HTTP_ORIGIN'])){
  $origin=$_SERVER['HTTP_ORIGIN'];
  foreach($ALLOWED_ORIGINS as $o){
    if(strpos($origin,$o)===0){
      header('Access-Control-Allow-Origin: '.$origin);
      header('Vary: Origin');
      header('Access-Control-Allow-Headers: Content-Type, X-AUTH-TOKEN');
      header('Access-Control-Allow-Methods: GET, POST, OPTIONS');
      break;
    }
  }
}
if(($_SERVER['REQUEST_METHOD'] ?? '')==='OPTIONS'){ http_response_code(204); exit; }

/**
 * SIMPLE PHP + MySQL BACKEND (API ONLY)
 * ====================================
 * - Login (email+password)
 * - Create users (admin only)
 * - Records CRUD (records table)
 * Roles:
 *   admin  : full CRUD + create users
 *   editor : create/update only (no delete, no user create)
 *   viewer : read-only
 */

// --- Database Configuration ---
$CFG = [
  "DB_HOST" => "127.0.0.1", // Database host
  "DB_NAME" => "psearch", // Database name
  "DB_USER" => "root", // Database user
  "DB_PASS" => "", // Database password
  "APP_SECRET" => "CHANGE_ME_please_random_long", // Secret key for hashing
  "SESSION_TTL" => 60*60*24*7, // Session TTL (7 days)
];

// --- Utility Functions ---
// send_json: Sends a JSON response
// get_body: Parses the request body
// pdo_conn: Creates a PDO connection
// now_iso: Returns the current time in ISO format
// token_rand: Generates a random token
// token_hash: Hashes a token using HMAC and SHA256
// pass_hash: Hashes a password using bcrypt
// require_user: Checks if a user is authenticated
// require_role: Checks if a user has a specific role
// ensure_tables: Creates the necessary database tables
// seed_admin: Creates the default admin user if it doesn't exist
// auth_user: Authenticates a user based on the provided token

function send_json($data, $code=200){
  http_response_code($code);
  header("Content-Type: application/json; charset=utf-8");
  echo json_encode($data, JSON_UNESCAPED_UNICODE|JSON_UNESCAPED_SLASHES);
  exit;
}
function get_body(){
  $raw=file_get_contents("php://input");
  $d=json_decode($raw,true);
  return is_array($d)?$d:[];
}
function pdo_conn($CFG){
  $dsn="mysql:host={$CFG['DB_HOST']};dbname={$CFG['DB_NAME']};charset=utf8mb4";
  try{
    return new PDO($dsn, $CFG["DB_USER"], $CFG["DB_PASS"], [
      PDO::ATTR_ERRMODE=>PDO::ERRMODE_EXCEPTION,
      PDO::ATTR_DEFAULT_FETCH_MODE=>PDO::FETCH_ASSOC,
    ]);
  }catch(Exception $e){
    send_json(["ok"=>false,"error"=>"DB connection failed","details"=>$e->getMessage()], 500);
  }
}
function now_iso(){ return date("Y-m-d H:i:s"); }
function token_rand(){ return bin2hex(random_bytes(20)); } // 40 chars
function token_hash($token,$CFG){ return hash_hmac("sha256",$token,$CFG["APP_SECRET"]); }
function pass_hash($plain){ return password_hash($plain, PASSWORD_BCRYPT, ["cost"=>12]); }
function require_user($user){
  if(!$user) send_json(["ok"=>false,"error"=>"Unauthorized"],401);
}
function require_role($user,$roles){
  require_user($user);
  if(!in_array($user["role"], $roles, true)) send_json(["ok"=>false,"error"=>"Forbidden"],403);
}
function ensure_tables($pdo){
  // Create the `users` table
  $pdo->exec("CREATE TABLE IF NOT EXISTS users(
    id INT AUTO_INCREMENT PRIMARY KEY,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    email VARCHAR(190) UNIQUE,
    name VARCHAR(190),
    role ENUM('admin','editor','viewer') DEFAULT 'viewer',
    password_hash VARCHAR(255),
    is_active TINYINT DEFAULT 1
  ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;");

  // Create the `sessions` table
  $pdo->exec("CREATE TABLE IF NOT EXISTS sessions(
    id INT AUTO_INCREMENT PRIMARY KEY,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    user_id INT,
    token_hash VARCHAR(80),
    expires_at DATETIME,
    last_seen_at DATETIME,
    FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE CASCADE
  ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;");

  // Create the `records` table
  $pdo->exec("CREATE TABLE IF NOT EXISTS records(
    id INT AUTO_INCREMENT PRIMARY KEY,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    title VARCHAR(255),
    details TEXT,
    tag VARCHAR(80)
  ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;");
}
function seed_admin($pdo){
  $u=$pdo->query("SELECT id FROM users WHERE email='admin@local' LIMIT 1")->fetch();
  if(!$u){
    $pdo->prepare("INSERT INTO users(email,name,role,password_hash,is_active) VALUES(?,?,?,?,1)")
        ->execute(["admin@local","Local Admin","admin",pass_hash("admin123")]);
  }
}
function auth_user($pdo,$CFG){
  $token = $_SERVER["HTTP_X_AUTH_TOKEN"] ?? "";
  if(!$token) return null;
  $th = token_hash($token,$CFG);
  $st=$pdo->prepare("SELECT s.*, u.email,u.name,u.role,u.is_active
                     FROM sessions s JOIN users u ON u.id=s.user_id
                     WHERE s.token_hash=? LIMIT 1");
  $st->execute([$th]);
  $row=$st->fetch();
  if(!$row) return null;
  if((int)$row["is_active"]!==1) return null;
  if(strtotime($row["expires_at"]) < time()) return null;
  $pdo->prepare("UPDATE sessions SET last_seen_at=? WHERE id=?")->execute([now_iso(),(int)$row["id"]]);
  return ["id"=>(int)$row["user_id"],"email"=>$row["email"],"name"=>$row["name"],"role"=>$row["role"]];
}

$pdo = pdo_conn($CFG);
$action = $_GET["action"] ?? "";
$body = get_body();

if($action==="init"){
  ensure_tables($pdo);
  seed_admin($pdo);
  send_json(["ok"=>true,"message"=>"Tables ready. Default admin: admin@local / admin123"]);
}

ensure_tables($pdo);
seed_admin($pdo);

$user = auth_user($pdo,$CFG);

if($action==="ping"){
  send_json(["ok"=>true,"time"=>now_iso()]);
}

if($action==="login"){
  $email=trim((string)($body["email"]??""));
  $pass=(string)($body["password"]??"");
  if($email===""||$pass==="") send_json(["ok"=>false,"error"=>"email/password required"],400);

  $st=$pdo->prepare("SELECT * FROM users WHERE email=? LIMIT 1");
  $st->execute([$email]);
  $u=$st->fetch();
  if(!$u || (int)$u["is_active"]!==1) send_json(["ok"=>false,"error"=>"Invalid login"],401);
  if(!password_verify($pass,$u["password_hash"])) send_json(["ok"=>false,"error"=>"Invalid login"],401);

  $token=token_rand();
  $th=token_hash($token,$CFG);
  $exp=date("Y-m-d H:i:s", time()+$CFG["SESSION_TTL"]);
  $pdo->prepare("INSERT INTO sessions(user_id,token_hash,expires_at,last_seen_at) VALUES(?,?,?,?)")
      ->execute([(int)$u["id"],$th,$exp,now_iso()]);

  send_json([
    "ok"=>true,
    "token"=>$token,
    "user"=>["id"=>(int)$u["id"],"email"=>$u["email"],"name"=>$u["name"],"role"=>$u["role"]],
    "expires_at"=>$exp
  ]);
}

if($action==="me"){
  require_user($user);
  send_json(["ok"=>true,"user"=>$user]);
}

if($action==="user_create"){
  require_role($user, ["admin"]);
  $email=trim((string)($body["email"]??""));
  $name=trim((string)($body["name"]??""));
  $role=trim((string)($body["role"]??"viewer"));
  $password=(string)($body["password"]??"changeme123");
  if($email===""||$name==="") send_json(["ok"=>false,"error"=>"email/name required"],400);
  if(!in_array($role,["admin","editor","viewer"],true)) send_json(["ok"=>false,"error"=>"invalid role"],400);

  try{
    $pdo->prepare("INSERT INTO users(email,name,role,password_hash,is_active) VALUES(?,?,?,?,1)")
        ->execute([$email,$name,$role,pass_hash($password)]);
  }catch(Exception $e){
    send_json(["ok"=>false,"error"=>"Cannot create user (maybe email exists)","details"=>$e->getMessage()],400);
  }
  send_json(["ok"=>true,"id"=>(int)$pdo->lastInsertId(),"temp_password"=>$password]);
}

if($action==="records_list"){
  require_user($user);
  $q=trim((string)($body["q"]??""));
  $limit=max(1,min(200,(int)($body["limit"]??50)));
  $sql="SELECT * FROM records";
  $params=[];
  if($q!==""){
    $sql.=" WHERE title LIKE ? OR details LIKE ? OR tag LIKE ?";
    $like="%$q%";
    $params=[$like,$like,$like];
  }
  $sql.=" ORDER BY id DESC LIMIT $limit";
  $st=$pdo->prepare($sql);
  $st->execute($params);
  send_json(["ok"=>true,"items"=>$st->fetchAll()]);
}

if($action==="records_create"){
  require_role($user, ["admin","editor"]);
  $title=trim((string)($body["title"]??""));
  $details=trim((string)($body["details"]??""));
  $tag=trim((string)($body["tag"]??""));
  if($title==="") send_json(["ok"=>false,"error"=>"title required"],400);

  $pdo->prepare("INSERT INTO records(title,details,tag) VALUES(?,?,?)")->execute([$title,$details,$tag]);
  send_json(["ok"=>true,"id"=>(int)$pdo->lastInsertId()]);
}

if($action==="records_update"){
  require_role($user, ["admin","editor"]);
  $id=(int)($body["id"]??0);
  if($id<=0) send_json(["ok"=>false,"error"=>"id required"],400);

  $fields=[];
  $vals=[];
  foreach(["title","details","tag"] as $k){
    if(array_key_exists($k,$body)){
      $fields[]="$k=?";
      $vals[]=(string)$body[$k];
    }
  }
  if(!$fields) send_json(["ok"=>false,"error"=>"no fields"],400);
  $vals[]=$id;
  $pdo->prepare("UPDATE records SET ".implode(",",$fields)." WHERE id=?")->execute($vals);
  send_json(["ok"=>true]);
}

if($action==="records_delete"){
  require_role($user, ["admin"]);
  $id=(int)($body["id"]??0);
  if($id<=0) send_json(["ok"=>false,"error"=>"id required"],400);
  $pdo->prepare("DELETE FROM records WHERE id=?")->execute([$id]);
  send_json(["ok"=>true]);
}

send_json(["ok"=>false,"error"=>"Unknown action"],404);
