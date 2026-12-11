<?php
// Plain jump page: accepts /?https://example.com/, /https://example.com/,
// and bare hosts like ninny.win (https:// assumed). No blocklists.
$rawQuery = $_SERVER['QUERY_STRING'] ?? '';
$rawQuery = preg_replace('/^([a-zA-Z][a-zA-Z0-9+.-]*):\/(?!\/)/', '$1://', $rawQuery);
$decodedQuery = urldecode($rawQuery);
$bareHost = '/^([a-zA-Z0-9-]+\.)+[a-zA-Z0-9-]+\.?(:\d+)?([\/\?#].*)?$/s';
$URL = '';
if (preg_match('/^[a-zA-Z][a-zA-Z0-9+.-]*:\/\//', $rawQuery)) {
	$URL = $rawQuery;
} elseif (preg_match('/^[a-zA-Z][a-zA-Z0-9+.-]*:\/\//', $decodedQuery)) {
	$URL = $decodedQuery;
} elseif (preg_match($bareHost, ltrim($rawQuery, '/'))) {
	$URL = 'https://' . ltrim($rawQuery, '/');
} elseif (preg_match($bareHost, ltrim($decodedQuery, '/'))) {
	$URL = 'https://' . ltrim($decodedQuery, '/');
}
if ($URL === '') {
	$requestUri = $_SERVER['REQUEST_URI'] ?? '';
	// Split path/query manually: parse_url() misreads "//host/..." as an
	// authority and bails on "host:8080/...".
	$qpos = strpos($requestUri, '?');
	$pathPart = $qpos === false ? $requestUri : substr($requestUri, 0, $qpos);
	$targetQuery = $qpos === false ? '' : substr($requestUri, $qpos + 1);
	$path = urldecode($pathPart);
	if (stripos($path, '/index.php') === 0) {
		$path = substr($path, strlen('/index.php'));
	}
	$path = ltrim($path, '/');
	$path = preg_replace('/^([a-zA-Z][a-zA-Z0-9+.-]*):\/(?!\/)/', '$1://', $path);
	$candidate = '';
	if (preg_match('/^[a-zA-Z][a-zA-Z0-9+.-]*:\/\//', $path)) {
		$candidate = $path;
	} elseif (preg_match($bareHost, $path)) {
		$candidate = 'https://' . $path;
	}
	if ($candidate !== '') {
		$URL = $candidate;
		if ($targetQuery !== '') {
			$URL .= '?' . $targetQuery;
		}
	}
}
$URL = strip_tags($URL);
if (!preg_match('/^[a-zA-Z][a-zA-Z0-9+.-]*:\/\//', $URL)) {
	die("Invalid URL");
}

$REDIRECT_DELAY = 5;
$URL_HTML = htmlspecialchars($URL, ENT_QUOTES, 'UTF-8');
$URL_JS   = json_encode($URL, JSON_HEX_TAG | JSON_HEX_APOS | JSON_HEX_QUOT | JSON_HEX_AMP);
?>
<!DOCTYPE html>
<html lang="en">
<head>
	<meta http-equiv="Content-Type" content="text/html; charset=utf-8">
	<meta http-equiv="refresh" content="<?= $REDIRECT_DELAY ?>;url=<?= $URL_HTML ?>">
	<title>Jump</title>
	<meta name="robots" content="nofollow,noarchive">
	<script>
		var redirectURL = <?= $URL_JS ?>;
		if (window.location.hash) {
			redirectURL += window.location.hash;
		}
		var seconds = <?= $REDIRECT_DELAY ?>;
		function countdown() {
			var el = document.getElementById("countdown");
			if (el) {
				el.textContent = seconds;
			}
			if (seconds <= 0) {
				window.location.href = redirectURL;
				return;
			}
			seconds--;
			setTimeout(countdown, 1000);
		}
		function l() {
			var link = document.getElementById("linkto");
			if (link) {
				link.href = redirectURL;
				link.textContent = redirectURL;
				link.focus();
			}
			countdown();
		}
	</script>
	<style>
	body {
		font-family: MS PGothic, Mona, sans-serif;
	}
	</style>
</head>
<body onload="l();" link="#0000ee" vlink="#0000EE" text="#000" bgcolor="#EEEEEE" alink="#FF0000">
	<h1>Jumping to URL...</h1>
	<b><a id="linkto" href="<?= $URL_HTML ?>"><?= $URL_HTML ?></a></b><br>
	<i>Jumping to URL in <span id="countdown"><?= $REDIRECT_DELAY ?></span>s... Click the link to continue.</i>
</body>
</html>
