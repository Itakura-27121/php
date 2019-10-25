<?php
/**
 * Aspit
 */
declare(strict_types=1);

namespace App\View;

/**
 * ログオン画面用ビュー。
 *
 * @category AppView
 */
class AspitLogonView extends AspitView
{
    /**
     * 初期処理。
     *
     * @return void
     */
    public function initialize()
    {
        parent::initialize();
        //CSSパスの作成
        if ($this->isSmartphone()) {
            $program_css = $this->createCssPath('Logon/Logon_phone.css', $this->getCssRevision('Logon.css'));
        } else if ($this->isTablet()) {
            $program_css = $this->createCssPath('Logon/Logon_tablet.css', $this->getCssRevision('Logon.css'));
        } else {
            $program_css = $this->createCssPath('Logon/Logon.css', $this->getCssRevision('Logon.css'));
        }
        //JSパスの作成
        $program_js = $this->createJsPath('Logon/Logon.js', $this->getJsRevision('Logon.js'));
        //View変数に追加
        $this->set(compact('program_css', 'program_js'));
    }
    /**
     * CSSファイルのリビジョン管理用。
     *
     * @param string $path CSSファイルのパス。
     * @return string CSSファイルのリビジョン。
     */
    protected function getCssRevision(string $path): string
    {
        $array = [
            'Logon.css' => '17.7.18',
        	'kensyo.css' => '17.7.18',
        ];
        return $array[$path];
    }
    /**
     * JSファイルのリビジョン管理用。
     *
     * @param string $path JSファイルのパス。
     * @return string JSファイルのリビジョン。
     */
    protected function getJsRevision(string $path): string
    {
        $array = [
            'Logon.js' => '17.7.18',
        	'Kensyo.js' => '17.7.18',
        ];
        return $array[$path];
    }
}
