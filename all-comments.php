// all-comments.php - V3 version for InfinityFree
error_reporting(0);
header("Content-Type: application/json");
header("Access-Control-Allow-Origin: *");

$SUPA_URL = "https://amuopyagznrsyojqxaqp.supabase.co";
$SUPA_KEY = "sb_publishable_VEEiRh3zLWxhzIwgJBcvLw_f0hABb0u";

function fetch_url($url, $method = 'GET', $headers = []) {
    $ch = curl_init();
    curl_setopt($ch, CURLOPT_URL, $url);
    curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);
    curl_setopt($ch, CURLOPT_TIMEOUT, 10);
    curl_setopt($ch, CURLOPT_SSL_VERIFYPEER, false); // Bypass SSL issues on some free hosts
    if ($headers) curl_setopt($ch, CURLOPT_HTTPHEADER, $headers);
    $res = curl_exec($ch);
    $code = curl_getinfo($ch, CURLINFO_HTTP_CODE);
    $err = curl_error($ch);
    curl_close($ch);
    return ['body' => $res, 'code' => $code, 'curl_error' => $err];
}

try {
    $res = fetch_url("$SUPA_URL/rest/v1/comments?select=id,author,message,created_at&order=created_at.asc&limit=50000", 'GET', [
        "apikey: $SUPA_KEY",
        "Authorization: Bearer $SUPA_KEY"
    ]);

    if ($res['code'] !== 200) {
        echo json_encode([
            "comments" => [],
            "total" => 0,
            "error" => "Supabase Error (" . $res['code'] . "): " . $res['body'],
            "curl_error" => $res['curl_error']
        ]);
    } else {
        $comments = json_decode($res['body'], true) ?: [];
        echo json_encode([
            "comments" => $comments,
            "total" => count($comments),
            "error" => null
        ]);
    }
} catch (Exception $e) {
    echo json_encode([
        "comments" => [],
        "total" => 0,
        "error" => $e->getMessage()
    ]);
}
?>
