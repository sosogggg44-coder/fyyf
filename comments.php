// comments.php - V3 version for InfinityFree
error_reporting(0);
header("Content-Type: application/json");
header("Access-Control-Allow-Origin: *");

$VIDEO_ID = "6_9ZiuONXt0";
$SUPA_URL = "https://amuopyagznrsyojqxaqp.supabase.co";
$SUPA_KEY = "sb_publishable_VEEiRh3zLWxhzIwgJBcvLw_f0hABb0u";

$AGENTS = [
    "Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/121.0.0.0 Safari/537.36",
    "Mozilla/5.0 (iPhone; CPU iPhone OS 17_3 like Mac OS X) AppleWebKit/605.1.15 (KHTML, like Gecko) Version/17.2 Mobile/15E148 Safari/604.1",
    "Mozilla/5.0 (Macintosh; Intel Mac OS X 10_15_7) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/120.0.0.0 Safari/537.36",
    "Mozilla/5.0 (Linux; Android 10; K) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/120.0.0.0 Mobile Safari/537.36",
    "Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Edge/121.0.0.0 Safari/537.36"
];

function fetch_url($url, $method = 'GET', $headers = [], $body = null) {
    $ch = curl_init();
    curl_setopt($ch, CURLOPT_URL, $url);
    curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);
    curl_setopt($ch, CURLOPT_FOLLOWLOCATION, true);
    curl_setopt($ch, CURLOPT_TIMEOUT, 10);
    curl_setopt($ch, CURLOPT_SSL_VERIFYPEER, false);
    curl_setopt($ch, CURLOPT_CUSTOMREQUEST, $method);
    if ($headers) curl_setopt($ch, CURLOPT_HTTPHEADER, $headers);
    if ($body) curl_setopt($ch, CURLOPT_POSTFIELDS, $body);
    $response = curl_exec($ch);
    $httpCode = curl_getinfo($ch, CURLINFO_HTTP_CODE);
    curl_close($ch);
    return ['body' => $response, 'code' => $httpCode];
}

function getYouTubeChat($agent) {
    global $VIDEO_ID;
    $res = fetch_url("https://www.youtube.com/watch?v=$VIDEO_ID", 'GET', ["User-Agent: $agent", "Accept-Language: en-US,en;q=0.9"]);
    $html = $res['body'];
    preg_match('/"INNERTUBE_API_KEY"\s*:\s*"([^"]+)"/', $html, $mk);
    $ytKey = $mk[1] ?? "";
    preg_match('/"INNERTUBE_CLIENT_VERSION"\s*:\s*"([^"]+)"/', $html, $mv);
    $clientVer = $mv[1] ?? "";
    preg_match('/"visitorData"\s*:\s*"([^"]+)"/', $html, $mvi);
    $visitorId = $mvi[1] ?? "";
    $patterns = [
        '/"invalidationContinuationData"\s*:\s*\{[^}]{0,200}"continuation"\s*:\s*"([^"]+)"/',
        '/"timedContinuationData"\s*:\s*\{[^}]{0,200}"continuation"\s*:\s*"([^"]+)"/',
        '/liveChatRenderer[\s\S]{0,2000}?"continuation"\s*:\s*"([^"]{20,})"/'
    ];
    $cont = null;
    foreach ($patterns as $p) { if (preg_match($p, $html, $m)) { if (isset($m[1])) { $cont = $m[1]; break; } } }
    if (!$cont) return [];
    $chatRes = fetch_url("https://www.youtube.com/youtubei/v1/live_chat/get_live_chat?key=$ytKey", 'POST', [
        "Content-Type: application/json", "Origin: https://www.youtube.com", "User-Agent: $agent"
    ], json_encode([
        "context" => ["client" => ["clientName" => "WEB", "clientVersion" => $clientVer, "visitorData" => $visitorId]],
        "continuation" => $cont
    ]));
    $data = json_decode($chatRes['body'], true);
    $actions = $data['continuationContents']['liveChatContinuation']['actions'] ?? [];
    $iraqTime = date('Y-m-d\TH:i:s.v\Z', time() + 3*3600);
    $msgs = [];
    foreach ($actions as $a) {
        $r = $a['addChatItemAction']['item']['liveChatTextMessageRenderer'] ?? null;
        if (!$r) continue;
        $txtArr = [];
        foreach ($r['message']['runs'] ?? [] as $run) $txtArr[] = $run['text'] ?? "";
        $msgs[] = [
            "youtube_id" => $r['id'] ?? uniqid(),
            "author" => $r['authorName']['simpleText'] ?? "مجهول",
            "message" => implode("", $txtArr),
            "created_at" => $iraqTime
        ];
    }
    return $msgs;
}

try {
    $agent = $AGENTS[array_rand($AGENTS)];
    $messages = getYouTubeChat($agent);
    if (!empty($messages)) {
        fetch_url("$SUPA_URL/rest/v1/comments?on_conflict=youtube_id", 'POST', [
            "apikey: $SUPA_KEY", "Authorization: Bearer $SUPA_KEY", "Content-Type: application/json", "Prefer: resolution=ignore-duplicates,return=minimal"
        ], json_encode($messages));
    }
    echo json_encode(["messages" => $messages, "total" => count($messages), "status" => "Healthy"]);
} catch (Exception $e) {
    echo json_encode(["messages" => [], "total" => 0, "status" => "Error", "error" => $e->getMessage()]);
}
?>
