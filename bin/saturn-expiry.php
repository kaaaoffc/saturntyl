#!/usr/bin/env php
<?php
declare(strict_types=1);
$base = dirname(__DIR__);
$cfg = require $base . '/config/config.php';
function failx(string $m): never { fwrite(STDERR, "[SATURNTYL] $m\n"); exit(1); }
function dbx(array $c): PDO {
    $p = $c['database']; if (!is_dir(dirname($p))) mkdir(dirname($p),0700,true);
    $db = new PDO('sqlite:'.$p); $db->setAttribute(PDO::ATTR_ERRMODE,PDO::ERRMODE_EXCEPTION);
    $db->exec('CREATE TABLE IF NOT EXISTS expiry (server_id INTEGER PRIMARY KEY, identifier TEXT, name TEXT, created_at TEXT, expires_at TEXT, suspended_at TEXT)');
    return $db;
}
function api(array $c,string $path): array {
    if (!function_exists('curl_init')) failx('PHP cURL extension is required.');
    $url = rtrim($c['panel_url'],'/').$path;
    $ch=curl_init($url);
    curl_setopt_array($ch,[CURLOPT_RETURNTRANSFER=>true,CURLOPT_TIMEOUT=>30,CURLOPT_HTTPHEADER=>[
        'Authorization: Bearer '.$c['application_api_key'],'Accept: Application/vnd.pterodactyl.v1+json'
    ]]);
    $body=curl_exec($ch); $code=(int)curl_getinfo($ch,CURLINFO_HTTP_CODE); $err=curl_error($ch); curl_close($ch);
    if ($body===false) failx("API connection failed: $err");
    $j=json_decode($body,true);
    if ($code<200||$code>=300||!is_array($j)) failx("API HTTP $code: ".substr((string)$body,0,500));
    return $j;
}
if (!filter_var($cfg['panel_url'],FILTER_VALIDATE_URL) || str_contains($cfg['application_api_key'],'REPLACE_ME')) failx('Edit config/config.php first.');
$db=dbx($cfg); $cmd=$argv[1]??'run';
if ($cmd==='list') {
    foreach($db->query('SELECT server_id,name,created_at,expires_at,suspended_at FROM expiry ORDER BY expires_at') as $r)
        printf("#%d | %s | expires %s | %s\n",$r['server_id'],$r['name'],$r['expires_at'],$r['suspended_at']?'SUSPENDED':'ACTIVE');
    exit;
}
if ($cmd==='extend') {
    $id=(int)($argv[2]??0); $days=(int)($argv[3]??0);
    if($id<1||$days<1||$days>3650) failx('Usage: extend SERVER_ID DAYS (1..3650)');
    $q=$db->prepare("UPDATE expiry SET expires_at=datetime(CASE WHEN expires_at > datetime('now') THEN expires_at ELSE datetime('now') END, :days) WHERE server_id=:id");
    $q->execute([':days'=>"+$days days",':id'=>$id]); if(!$q->rowCount()) failx('Server not registered yet; run worker first.');
    echo "Expiry extended for server #$id. Reactivation, if suspended, must be done manually in Panel.\n"; exit;
}
if ($cmd!=='run') failx('Commands: run | list | extend SERVER_ID DAYS');
$now=new DateTimeImmutable('now',new DateTimeZone('UTC'));
$page=1; $count=0;
do {
    $res=api($cfg,'/api/application/servers?page='.$page.'&per_page='.(int)$cfg['api_page_size']);
    foreach(($res['data']??[]) as $item) {
        $a=$item['attributes']??[]; if(empty($a['id'])||empty($a['created_at'])) continue;
        $created=new DateTimeImmutable($a['created_at'],new DateTimeZone('UTC'));
        $expires=$created->modify('+'.(int)$cfg['expiry_days'].' days')->format('Y-m-d H:i:s');
        $q=$db->prepare('INSERT OR IGNORE INTO expiry(server_id,identifier,name,created_at,expires_at) VALUES(:id,:ident,:name,:created,:expires)');
        $q->execute([':id'=>$a['id'],':ident'=>$a['identifier']??'',':name'=>$a['name']??('Server '.$a['id']),':created'=>$created->format('Y-m-d H:i:s'),':expires'=>$expires]);
        $count++;
    }
    $next=$res['meta']['pagination']['links']['next']??null; $page++;
} while($next);
$due=$db->query("SELECT server_id FROM expiry WHERE expires_at <= datetime('now') AND suspended_at IS NULL")->fetchAll(PDO::FETCH_COLUMN);
foreach($due as $id) {
    api($cfg,"/api/application/servers/".(int)$id."/suspend");
    $q=$db->prepare("UPDATE expiry SET suspended_at=:t WHERE server_id=:id AND suspended_at IS NULL");
    $q->execute([':t'=>$now->format('Y-m-d H:i:s'),':id'=>$id]);
    echo "Suspended expired server #$id\n";
}
echo "Scanned $count server records; ".count($due)." suspended.\n";
