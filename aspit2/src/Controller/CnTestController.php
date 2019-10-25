<?php
/**
 * Aspit
 */
declare(strict_types=1);

namespace App\Controller;

//インポート
use \Cake\Log\Log;


/**
 * 証明証のチェック方法調査用画面のコントローラー。
 *
 * URL:/ASPIT_BASE/cnTest/ と対応
 *
 * @category Controller
 * @version  Rev 18.2.9   No.17_034 PHP共通処理 新規作成 by 吉村
 */
class CnTestController extends AppController
{
    public function index()
    {
        $messages = [];
		$subjectList = [];

        //・最有力候補：サーバー変数「$_SERVER["SSL_CLIENT_S_DN_CN"]」
        $subjectCn = null;
        try {
            $subjectCn = $_SERVER["SSL_CLIENT_S_DN_CN"];
        } catch (\Throwable $e) {
            Log::error($e);
        }
        if (is_null($subjectCn)) {
            $messages[] = "サーバー変数「SSL_CLIENT_S_DN_CN」IS NULL　⇒⇒⇒　ＮＧ";
        } else {
            $subjectList[] = "SSL_CLIENT_S_DN_CN：" . $subjectCn;
			if (strContains((string)$subjectCn, 'ASPIT')) {
                $messages[] = "サーバー変数「SSL_CLIENT_S_DN_CN」IS NOT NULL　⇒⇒⇒　ＯＫ";
            } else {
                $messages[] = "サーバー変数「SSL_CLIENT_S_DN_CN」IS NOT NULL　⇒⇒⇒　ＮＧ";
            }
        }

        //・openssl_csr_get_subject('')：（extension=php_openssl.dll が前提）
        $subjectCn = null;
        try {
            $array = openssl_csr_get_subject('',true);
            $subjectCn = $array['CN'];
        } catch (\Throwable $e) {
            Log::error($e);
        }
        if (is_null($subjectCn)) {
            $messages[] = "openssl_csr_get_subject('')「CN」IS NULL　⇒⇒⇒　ＮＧ";
        } else {
			$subjectList[] = "openssl_csr_get_subject('')「CN」：" . $subjectCn;
            if (strContains((string)$subjectCn, 'ASPIT')) {
                $messages[] = "openssl_csr_get_subject('')「CN」IS NOT NULL　⇒⇒⇒　ＯＫ";
            } else {
                $messages[] = "openssl_csr_get_subject('')「CN」IS NOT NULL　⇒⇒⇒　ＮＧ";
            }
        }

        //・openssl_csr_get_subject('mitsubishi.f-aspit.com')：（extension=php_openssl.dll が前提）
        $subjectCn = null;
        try {
            $array = openssl_csr_get_subject('mitsubishi.f-aspit.com',true);
            $subjectCn = $array['CN'];
        } catch (\Throwable $e) {
            Log::error($e);
        }
        if (is_null($subjectCn)) {
            $messages[] = "openssl_csr_get_subject('mitsubishi.f-aspit.com')「CN」IS NULL　⇒⇒⇒　ＮＧ";
        } else {
			$subjectList[] = "openssl_csr_get_subject('mitsubishi.f-aspit.com')「CN」：" . $subjectCn;
            if (strContains((string)$subjectCn, 'ASPIT')) {
                $messages[] = "openssl_csr_get_subject('mitsubishi.f-aspit.com')「CN」IS NOT NULL　⇒⇒⇒　ＯＫ";
            } else {
                $messages[] = "openssl_csr_get_subject('mitsubishi.f-aspit.com')「CN」IS NOT NULL　⇒⇒⇒　ＮＧ";
            }
        }

        $config = [
            'className' => 'File',
            'path'      => LOGS,
            'file'      => 'CnTest.log',
            'levels'    => ['error', 'info'],
            'scopes'    => ['CnTest'],
        ];
        Log::setConfig('CnTest', $config);
		Log::info("▼▼▼ 閲覧者情報 ▼▼▼", ['scope' => ['CnTest']]);
		Log::info("ClientIP：" . $_SERVER['REMOTE_ADDR'], ['scope' => ['CnTest']]);
		Log::info("UserAgent：" . $_SERVER['HTTP_USER_AGENT'], ['scope' => ['CnTest']]);
		Log::info("▽▽▽ 取得情報 ▽▽▽", ['scope' => ['CnTest']]);
		foreach ($subjectList as $subject) {
            Log::info($subject, ['scope' => ['CnTest']]);
        }
		Log::info("▽▽▽ 画面表示 ▽▽▽", ['scope' => ['CnTest']]);
        foreach ($messages as $message) {
            Log::info($message, ['scope' => ['CnTest']]);
        }

        $this->set(compact('messages'));
    }
}
