<?php
/*
  QUOTE FORM EMAIL
  This is a template. The live copy on the server is named quote.php and
  holds the real address, which is kept out of this public repository.
  To set up a new site: copy this file to quote.php and put the inbox that
  should receive quote requests below.
*/
const QUOTE_EMAIL = 'you@example.com';

const SITE = 'andersonjunkremovalpros.com';

header('Content-Type: application/json');
header('Cache-Control: no-store');

function finish(int $code, bool $ok): void {
    http_response_code($code);
    echo json_encode(['success' => $ok]);
    exit;
}

if (($_SERVER['REQUEST_METHOD'] ?? '') !== 'POST') finish(405, false);

// Only accept requests sent from this website's own pages.
$from = parse_url($_SERVER['HTTP_ORIGIN'] ?? '', PHP_URL_HOST);
if ($from !== SITE && $from !== 'www.' . SITE) finish(403, false);

$in = json_decode(file_get_contents('php://input', false, null, 0, 20000), true);
if (!is_array($in)) finish(400, false);

// Trap field that only spam bots fill in: pretend it worked, send nothing.
if (!empty($in['_honey'])) finish(200, true);

function field(array $in, string $key, int $max): string {
    $v = $in[$key] ?? '';
    return is_string($v) ? substr(trim($v), 0, $max) : '';
}
function one_line(string $v): string {
    return trim(preg_replace('/[\x00-\x1F\x7F]+/', ' ', $v));
}

$name    = one_line(field($in, 'name', 100));
$phone   = one_line(field($in, 'phone', 40));
$email   = one_line(field($in, 'email', 150));
$project = field($in, 'project', 5000);
$page    = one_line(field($in, 'page', 200));

if ($name === '' || $phone === '' || $project === '') {
    finish(422, false);
}
// Email is optional — only validate format if one was provided.
if ($email !== '' && !filter_var($email, FILTER_VALIDATE_EMAIL)) {
    finish(422, false);
}

$body = "New quote request from the website\r\n\r\n"
      . "Name: $name\r\nPhone: $phone\r\nEmail: $email\r\nPage: $page\r\n\r\n"
      . "Project:\r\n" . preg_replace('/\r\n|\r|\n/', "\r\n", $project) . "\r\n";

$subject = '=?UTF-8?B?' . base64_encode('Quote request: ' . substr($name, 0, 30)) . '?=';
$headers = [
    'From' => 'Anderson Junk Removal Website <quotes@' . SITE . '>',
    'Reply-To' => $email,
    'MIME-Version' => '1.0',
    'Content-Type' => 'text/plain; charset=UTF-8',
    'Content-Transfer-Encoding' => 'base64',
];

$sent = mail(QUOTE_EMAIL, $subject, chunk_split(base64_encode($body)), $headers);
finish($sent ? 200 : 502, $sent);
