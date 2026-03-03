// sync.php - InfinityFree High-Frequency Back-end Sync (mimics sync-background.js)
error_reporting(0);
set_time_limit(55);
ignore_user_abort(true); // الاستمرار في العمل حتى لو أغلق المستخدم الصفحة

$VIDEO_ID = "6_9ZiuONXt0";
$SUPA_URL = "https://amuopyagznrsyojqxaqp.supabase.co";
$SUPA_KEY = "sb_publishable_VEEiRh3zLWxhzIwgJBcvLw_f0hABb0u";

function fetch_url($url, $method = 'GET', $headers = [], $body = null) {
    $ch = curl_init();
    curl_setopt($ch, CURLOPT_URL, $url);
    curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);
    curl_setopt($ch, CURLOPT_TIMEOUT, 8);
    curl_setopt($ch, CURLOPT_SSL_VERIFYPEER, false);
    curl_setopt($ch, CURLOPT_CUSTOMREQUEST, $method);
    if ($headers) curl_setopt($ch, CURLOPT_HTTPHEADER, $headers);
    if ($body) curl_setopt($ch, CURLOPT_POSTFIELDS, $body);
    $response = curl_exec($ch);
    curl_close($ch);
    return $response;
}

// دالة جلب مبسطة
function sync_once() {
    global $VIDEO_ID, $SUPA_URL, $SUPA_KEY;
    $agent = "Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/121.0.0.0 Safari/537.36";
    
    $html = fetch_url("https://www.youtube.com/watch?v=$VIDEO_ID", 'GET', ["User-Agent: $agent"]);
    preg_match('/"INNERTUBE_API_KEY"\s*:\s*"([^"]+)"/', $html, $mk);
    preg_match('/"INNERTUBE_CLIENT_VERSION"\s*:\s*"([^"]+)"/', $html, $mv);
    preg_match('/"visitorData"\s*:\s*"([^"]+)"/', $html, $mvi);
    
    $cont = null;
    if (preg_match('/liveChatRenderer[\s\S]{0,2000}?"continuation"\s*:\s*"([^"]{20,})"/', $html, $m)) $cont = $m[1];
    if (!$cont) return "No Cont Token";

    $chatRes = fetch_url("https://www.youtube.com/youtubei/v1/live_chat/get_live_chat?key=".$mk[1], 'POST', ["Content-Type: application/json"], json_encode([
        "context" => ["client" => ["clientName" => "WEB", "clientVersion" => $mv[1], "visitorData" => $mvi[1]]],
        "continuation" => $cont
    ]));

    $data = json_decode($chatRes, true);
    $actions = $data['continuationContents']['liveChatContinuation']['actions'] ?? [];
    $msgs = [];
    foreach ($actions as $a) {
        $r = $a['addChatItemAction']['item']['liveChatTextMessageRenderer'] ?? null;
        if (!$r) continue;
        $txt = ""; foreach ($r['message']['runs'] ?? [] as $run) $txt .= $run['text'] ?? "";
        $msgs[] = [
            "youtube_id" => $r['id'],
            "author" => $r['authorName']['simpleText'] ?? "مجهول",
            "message" => $txt,
            "created_at" => date('Y-m-d\TH:i:s.v\Z', time() + 3*3600)
        ];
    }
    
    if (!empty($msgs)) {
        fetch_url("$SUPA_URL/rest/v1/comments?on_conflict=youtube_id", 'POST', [
            "apikey: $SUPA_KEY", "Authorization: Bearer $SUPA_KEY", "Content-Type: application/json", "Prefer: resolution=ignore-duplicates,return=minimal"
        ], json_encode($msgs));
        return "Synced ".count($msgs);
    }
    return "No Data";
}

$startTime = time();
echo "Background Sync Started...\n";
flush();

// حلقة تكرار لمدة 25 ثانية (غالباً هذا أقصى شيء يسمح به InfinityFree)
while (time() - $startTime < 25) {
    $status = sync_once();
    echo date('[H:i:s] ') . $status . "\n";
    flush(); 
    sleep(2); // انتظر ثانيتين كما طلبت
}
echo "Cycle Finished.";
?>
