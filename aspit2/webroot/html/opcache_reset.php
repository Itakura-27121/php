<?php

//開発環境には一応認証付きで置いておくが、opcache_reset.phpはリリース非対象

define('USERNAME', 'aspitpj');
define('PASSWORD', 'aspit2006');

$path = '\\\\ASPITFSDEV2008\\AspFileBackup_Kaihatsu\\temprdf\\Dummy.pdf';


/* $user_allowed = array('DOMAIN\user1', 'DOMAIN\user2', 'DOMAIN\user3'); */
$user_allowed = array('all');

if (($_SERVER['AUTH_TYPE']) && ($_SERVER['REMOTE_USER']) && strcasecmp($_SERVER['REMOTE_USER'], 'anonymous')) {
    if (!in_array(strtolower($_SERVER['REMOTE_USER']), array_map('strtolower', $user_allowed))
        && !in_array('all', array_map('strtolower', $user_allowed))) {
        echo 'You are not authorised to view this page. Please contact server admin to get permission. Exiting.';
        exit;
    }
} else if (!isset($_SERVER['PHP_AUTH_USER']) || !isset($_SERVER['PHP_AUTH_PW']) ||
    $_SERVER['PHP_AUTH_USER'] != USERNAME || $_SERVER['PHP_AUTH_PW'] != PASSWORD) {
    header('WWW-Authenticate: Basic realm="opcache_reset Log In!"');
    header('HTTP/1.0 401 Unauthorized');
    exit;
} else if ($_SERVER['PHP_AUTH_PW'] == '') {
    echo "Please change the default password to get this page working. Exiting.";
    exit;
}

opcache_reset();
?>