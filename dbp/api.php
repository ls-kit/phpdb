<?php
/**
 * PSearch Generic CRUD Framework (single-file backend)
 * ===================================================
 * ✅ Change only $CFG["ENTITIES"] to add/rename tables & columns.
 *
 * Security:
 * - CRUD requires login token (roles: admin/editor/viewer)
 * - admin: full CRUD + create users + delete
 * - editor: create/update only
 * - viewer: read-only
 *
 * Quick start:
 * 1) http://localhost/yourfolder/api.php?action=init
 * 2) Login: admin@local / admin123
 */

$CFG = [
  "DB_HOST" => "127.0.0.1",
  "DB_NAME" => "psearch",   // ✅ change if needed
  "DB_USER" => "root",
  "DB_PASS" => "",
  "APP_SECRET" => "CHANGE_ME_please_random_long",
  "SESSION_TTL" => 60*60*24*7, // 7 days

  // ✅ ENTITIES = your reusable schema config
  // type: string | text | int | date | datetime | url
  "ENTITIES" => [
    "voters" => [
      "table" => "voters",
      "label" => "Voter List",
      "fields" => [
        "ward" => ["type"=>"string","label"=>"Ward","required"=>true],
        "dob" => ["type"=>"date","label"=>"Date of Birth","required"=>false],
        "mobile" => ["type"=>"string","label"=>"Mobile","required"=>false],
        "center" => ["type"=>"string","label"=>"Center","required"=>false],
        "elaka" => ["type"=>"string","label"=>"Elaka","required"=>false],
        "voter_no" => ["type"=>"string","label"=>"Voter No","required"=>false],
        "voter_link" => ["type"=>"url","label"=>"Voter Link","required"=>false],
        "notes" => ["type"=>"text","label"=>"Notes","required"=>false],
      ]
    ],
    "records" => [
      "table" => "records",
      "label" => "Records",
      "fields" => [
        "title" => ["type"=>"string","label"=>"Title","required"=>true],
        "details" => ["type"=>"text","label"=>"Details","required"=>false],
        "tag" => ["type"=>"string","label"=>"Tag","required"=>false],
      ]
    ],
  ],
];

function send_json($data, $code=200){
  http_response_code($code);
  header("Content-Type: application/json; charset=utf-8");
  header("Cache-Control: no-store");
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
function token_rand(){ return bin2hex(random_bytes(20)); }
function token_hash($token,$CFG){ return hash_hmac("sha256",$token,$CFG["APP_SECRET"]); }
function pass_hash($plain){ return password_hash($plain, PASSWORD_BCRYPT, ["cost"=>12]); }
function require_user($user){ if(!$user) send_json(["ok"=>false,"error"=>"Unauthorized"],401); }
function require_role($user,$roles){
  require_user($user);
  if(!in_array($user["role"], $roles, true)) send_json(["ok"=>false,"error"=>"Forbidden"],403);
}
function safe_ident($name){
  if(!preg_match('/^[a-zA-Z0-9_]+$/', $name)) return null;
  return $name;
}
function sql_type($t){
  switch($t){
    case "string": return "VARCHAR(255)";
    case "text": return "TEXT";
    case "int": return "INT";
    case "date": return "DATE";
    case "datetime": return "DATETIME";
    case "url": return "VARCHAR(500)";
    default: return "VARCHAR(255)";
  }
}
function ensure_core_tables($pdo){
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
function ensure_entity_table($pdo, $entity){
  $table = safe_ident($entity["table"] ?? "");
  if(!$table) send_json(["ok"=>false,"error"=>"Invalid table name for entity"],400);

  $cols = [];
  $cols[] = "id INT AUTO_INCREMENT PRIMARY KEY";
  $cols[] = "created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP";

  foreach(($entity["fields"] ?? []) as $col=>$meta){
    $colName = safe_ident($col);
    if(!$colName) send_json(["ok"=>false,"error"=>"Invalid column name: $col"],400);
    $type = sql_type($meta["type"] ?? "string");
    $cols[] = "`$colName` $type NULL";
  }
  $sql = "CREATE TABLE IF NOT EXISTS `$table`(".implode(",", $cols).") ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;";
  $pdo->exec($sql);
}
function get_entity($CFG, $key){
  return $CFG["ENTITIES"][$key] ?? null;
}

$pdo = pdo_conn($CFG);
$action = $_GET["action"] ?? "";
$body = get_body();

ensure_core_tables($pdo);
seed_admin($pdo);

$user = auth_user($pdo,$CFG);

if($action==="init"){
  foreach($CFG["ENTITIES"] as $k=>$e){
    ensure_entity_table($pdo, $e);
  }
  send_json(["ok"=>true,"message"=>"Core + entity tables ready. Default admin: admin@local / admin123"]);
}
if($action==="ping"){ send_json(["ok"=>true,"time"=>now_iso()]); }

if($action==="schema"){
  require_user($user);
  $entities = [];
  foreach($CFG["ENTITIES"] as $k=>$e){
    $entities[] = [
      "key"=>$k,
      "label"=>$e["label"] ?? $k,
      "table"=>$e["table"],
      "fields"=>$e["fields"],
    ];
  }
  send_json(["ok"=>true,"entities"=>$entities]);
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
    send_json(["ok"=>false,"error"=>"Cannot create user (maybe email exists)"],400);
  }
  send_json(["ok"=>true,"id"=>(int)$pdo->lastInsertId(),"temp_password"=>$password]);
}

// -------- Generic CRUD --------
if($action==="crud_list"){
  require_user($user);
  $entityKey = (string)($body["entity"] ?? "");
  $entity = get_entity($CFG, $entityKey);
  if (!$entity) send_json(["ok" => false, "error" => "Unknown entity"], 400);
  ensure_entity_table($pdo, $entity);

  $table = safe_ident($entity["table"]);
  $q = trim((string)($body["q"] ?? ""));
  $filters = $body["filters"] ?? []; // Advanced filters
  $limit = max(1, min(500, (int)($body["limit"] ?? 50)));

  $fields = array_keys($entity["fields"] ?? []);
  $sql = "SELECT * FROM `$table`";
  $params = [];
  $where = [];

  // Add search query (q)
  if ($q !== "") {
    $parts = [];
    foreach ($fields as $f) {
      $f = safe_ident($f);
      if ($f) $parts[] = "`$f` LIKE ?";
    }
    if ($parts) {
      $where[] = "(" . implode(" OR ", $parts) . ")";
      $like = "%$q%";
      $params = array_merge($params, array_fill(0, count($parts), $like));
    }
  }

  // Add advanced filters
  foreach ($filters as $key => $value) {
    $field = safe_ident($key);
    if (!$field || !in_array($key, $fields, true)) continue;

    if (is_array($value)) {
      // Range filter (e.g., dob: {from: "2023-01-01", to: "2023-12-31"})
      if (isset($value["from"])) {
        $where[] = "`$field` >= ?";
        $params[] = $value["from"];
      }
      if (isset($value["to"])) {
        $where[] = "`$field` <= ?";
        $params[] = $value["to"];
      }
    } else {
      // Exact match filter
      $where[] = "`$field` = ?";
      $params[] = $value;
    }
  }

  if ($where) {
    $sql .= " WHERE " . implode(" AND ", $where);
  }

  $sql .= " ORDER BY id DESC LIMIT $limit";
  $st = $pdo->prepare($sql);
  $st->execute($params);
  send_json(["ok" => true, "items" => $st->fetchAll()]);
}

if($action==="crud_create"){
  require_role($user, ["admin","editor"]);
  $entityKey = (string)($body["entity"] ?? "");
  $data = $body["data"] ?? [];
  if(!is_array($data)) $data = [];
  $entity = get_entity($CFG, $entityKey);
  if(!$entity) send_json(["ok"=>false,"error"=>"Unknown entity"],400);
  ensure_entity_table($pdo, $entity);

  $table = safe_ident($entity["table"]);
  $fieldsMeta = $entity["fields"] ?? [];
  $cols=[]; $vals=[]; $params=[];

  foreach($fieldsMeta as $col=>$meta){
    $colName = safe_ident($col);
    if(!$colName) continue;
    $required = (bool)($meta["required"] ?? false);
    $v = array_key_exists($col, $data) ? $data[$col] : null;
    if($required && ($v===null || trim((string)$v)==="")){
      send_json(["ok"=>false,"error"=>"Required field missing: $col"],400);
    }
    if($v!==null && trim((string)$v)!==""){
      $cols[]="`$colName`";
      $vals[]="?";
      $params[]=$v;
    }
  }
  if(!$cols) send_json(["ok"=>false,"error"=>"No data to insert"],400);

  $sql="INSERT INTO `$table`(".implode(",",$cols).") VALUES(".implode(",",$vals).")";
  $pdo->prepare($sql)->execute($params);
  send_json(["ok"=>true,"id"=>(int)$pdo->lastInsertId()]);
}

if($action==="crud_update"){
  require_role($user, ["admin","editor"]);
  $entityKey = (string)($body["entity"] ?? "");
  $id = (int)($body["id"] ?? 0);
  $data = $body["data"] ?? [];
  if($id<=0) send_json(["ok"=>false,"error"=>"id required"],400);
  if(!is_array($data)) $data = [];
  $entity = get_entity($CFG, $entityKey);
  if(!$entity) send_json(["ok"=>false,"error"=>"Unknown entity"],400);
  ensure_entity_table($pdo, $entity);

  $table = safe_ident($entity["table"]);
  $fieldsMeta = $entity["fields"] ?? [];

  $sets=[]; $params=[];
  foreach($fieldsMeta as $col=>$meta){
    if(!array_key_exists($col, $data)) continue;
    $colName = safe_ident($col);
    if(!$colName) continue;
    $sets[]="`$colName`=?";
    $params[]=$data[$col];
  }
  if(!$sets) send_json(["ok"=>false,"error"=>"No fields to update"],400);

  $params[]=$id;
  $sql="UPDATE `$table` SET ".implode(",",$sets)." WHERE id=?";
  $pdo->prepare($sql)->execute($params);
  send_json(["ok"=>true]);
}

if($action==="crud_delete"){
  require_role($user, ["admin"]);
  $entityKey = (string)($body["entity"] ?? "");
  $id = (int)($body["id"] ?? 0);
  if($id<=0) send_json(["ok"=>false,"error"=>"id required"],400);
  $entity = get_entity($CFG, $entityKey);
  if(!$entity) send_json(["ok"=>false,"error"=>"Unknown entity"],400);
  ensure_entity_table($pdo, $entity);

  $table = safe_ident($entity["table"]);
  $pdo->prepare("DELETE FROM `$table` WHERE id=?")->execute([$id]);
  send_json(["ok"=>true]);
}

send_json(["ok"=>false,"error"=>"Unknown action"],404);
