<?php
/**
 * SIMPLE PHP + MySQL STARTER (NO COMPLEXITY)
 * ==========================================
 * Goal:
 *  - Admin can create users
 *  - Login with email+password
 *  - Save "records" (CRUD) to MySQL
 *  - Role permissions:
 *      admin  : read/write/delete + manage users
 *      editor : read/write (NO delete, NO user mgmt)
 *      viewer : read only
 *
 * Works on Laragon/XAMPP with same-origin fetch (no CORS issues).
 *
 * ✅ Customize DB below (DB_NAME, DB_USER, DB_PASS)
 */

$CFG = [
  "DB_HOST" => "127.0.0.1",
  "DB_NAME" => "psearch",
  "DB_USER" => "root",
  "DB_PASS" => "",
  "APP_SECRET" => "CHANGE_ME_please_random_long",
  "SESSION_TTL" => 60*60*24*7, // 7 days
];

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
  $pdo->exec("CREATE TABLE IF NOT EXISTS users(
    id INT AUTO_INCREMENT PRIMARY KEY,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    email VARCHAR(190) UNIQUE,
    name VARCHAR(190),
    role ENUM('admin','editor','viewer') DEFAULT 'viewer',
    password_hash VARCHAR(255),
    is_active TINYINT DEFAULT 1
  ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;");

  $pdo->exec("CREATE TABLE IF NOT EXISTS sessions(
    id INT AUTO_INCREMENT PRIMARY KEY,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    user_id INT,
    token_hash VARCHAR(80),
    expires_at DATETIME,
    last_seen_at DATETIME,
    FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE CASCADE
  ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;");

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

// Initialize tables and seed admin user
if($action==="init"){
  ensure_tables($pdo); // Create tables if they don't exist
  seed_admin($pdo);    // Create default admin user
  send_json(["ok"=>true,"message"=>"Tables ready. Default admin: admin@local / admin123"]);
}

// Authenticate user based on token
$user = auth_user($pdo,$CFG);

// Ping endpoint to check API status
if($action==="ping"){
  send_json(["ok"=>true,"time"=>now_iso()]);
}

// Login endpoint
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

// Get current user details
if($action==="me"){
  require_user($user); // Ensure user is logged in
  send_json(["ok"=>true,"user"=>$user]);
}

// Create a new user (Admin only)
if($action==="user_create"){
  require_role($user, ["admin"]); // Only admin can create users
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

// List all users (Admin only)
if($action==="user_list"){
  require_role($user, ["admin"]); // Only admin can list users
  $items=$pdo->query("SELECT id,created_at,email,name,role,is_active FROM users ORDER BY id DESC")->fetchAll();
  send_json(["ok"=>true,"items"=>$items]);
}

// List records (All roles)
if($action==="records_list"){
  require_user($user); // Ensure user is logged in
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

// Create a new record (Admin/Editor)
if($action==="records_create"){
  require_role($user, ["admin","editor"]); // Only admin/editor can create records
  $title=trim((string)($body["title"]??""));
  $details=trim((string)($body["details"]??""));
  $tag=trim((string)($body["tag"]??""));
  if($title==="") send_json(["ok"=>false,"error"=>"title required"],400);

  $pdo->prepare("INSERT INTO records(title,details,tag) VALUES(?,?,?)")->execute([$title,$details,$tag]);
  send_json(["ok"=>true,"id"=>(int)$pdo->lastInsertId()]);
}

// Update a record (Admin/Editor)
if($action==="records_update"){
  require_role($user, ["admin","editor"]); // Only admin/editor can update records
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

// Delete a record (Admin only)
if($action==="records_delete"){
  require_role($user, ["admin"]); // Only admin can delete records
  $id=(int)($body["id"]??0);
  if($id<=0) send_json(["ok"=>false,"error"=>"id required"],400);
  $pdo->prepare("DELETE FROM records WHERE id=?")->execute([$id]);
  send_json(["ok"=>true]);
}

// Default response for unknown actions
send_json(["ok"=>false,"error"=>"Unknown action"],404);
