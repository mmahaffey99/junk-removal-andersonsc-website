<?php
/*
  QUOTE FORM EMAIL — Anderson Junk Removal Pros
  Upload this file to public_html/ on Hostinger.
  Set QUOTE_EMAIL below to the address where you want leads delivered.
*/
const QUOTE_EMAIL = 'YOUR_EMAIL_HERE';   // <-- replace with your email before uploading
const SITE = 'andersonjunkremovalpros.com';

header('Content-Type: application/json');
header('Cache-Control: no-store');

function finish(int $code, bool $ok): void {
    http_response_code($code);
    echo json_encode(['success' => $ok]);
    exit;
}

if (($_SERVER['REQUEST_METHOD'] ?? '') !== 'POST') finish(405, false);

$from = parse_url($_SERVER['HTTP_ORIGIN'] ?? '', PHP_URL_HOST);
if ($from !== SITE && $from !== 'www.' . SITE) finish(403, false);

$in = json_decode(file_get_contents('php://input', false, null, 0, 20000), true);
if (!is_array($in)) finish(400, false);

// Honeypot — bots fill this, humans don't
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

if ($name === '' || $phone === '' || $project === '') finish(422, false);
if ($email !== '' && !filter_var($email, FILTER_VALIDATE_EMAIL)) finish(422, false);

$email_line = $email !== '' ? "Email:   $email\r\n" : '';
$reply_to   = $email !== '' ? $email : QUOTE_EMAIL;

$body = "New lead from andersonjunkremovalpros.com\r\n"
      . "==========================================\r\n\r\n"
      . "Name:    $name\r\n"
      . "Phone:   $phone\r\n"
      . $email_line
      . "Page:    $page\r\n\r\n"
      . "Project:\r\n" . preg_replace('/\r\n|\r|\n/', "\r\n", $project) . "\r\n";

$subject = '=?UTF-8?B?' . base64_encode('New lead: ' . substr($name, 0, 40)) . '?=';
$headers = [
    'From'                      => 'Anderson Junk Removal Website <quotes@' . SITE . '>',
    'Reply-To'                  => $reply_to,
    'MIME-Version'              => '1.0',
    'Content-Type'              => 'text/plain; charset=UTF-8',
    'Content-Transfer-Encoding' => 'base64',
];

$sent = mail(QUOTE_EMAIL, $subject, chunk_split(base64_encode($body)), $headers);
finish($sent ? 200 : 502, $sent);
