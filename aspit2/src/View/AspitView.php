<?php
/**
 * Aspit
 */
declare(strict_types=1);

namespace App\View;

//インポート
use App\Common\Item\AspitSession;
use App\Common\Utility\BrowserTrait;
use App\Common\Utility\DeviceTrait;
use Cake\Core\Configure;


/**
 * Aspit基盤ビュー。
 *
 * @category AppView
 */
class AspitView extends AppView
{
    /**
     * 初期処理。
     *
     * @return void
     */
    public function initialize()
    {
        parent::initialize();
    }

    /**
     * CSSパスの作成処理。
     *
     * @param string $path     CSSファイルのパス。
     * @param string $revision CSSファイルのリビジョン。
     * @return string CSSパス
     */
    protected function createCssPath(string $path, string $revision): string
    {
        if (Configure::read('debug')) {
            //デバッグ時はファイル更新日付
            $filename = WWW_ROOT . 'css' . DS . $path;
            if (file_exists($filename)) {
                $revision = filemtime($filename);
            }
        }
        return $path . '?Rev=' . $revision;
    }

    /**
     * JSパスの作成処理。
     *
     * @param string $path     JSファイルのパス。
     * @param string $revision JSファイルのリビジョン。
     * @return string JSパス
     */
    protected function createJsPath(string $path, string $revision): string
    {
        if (Configure::read('debug')) {
            //デバッグ時はファイル更新日付
            $filename = WWW_ROOT . 'js' . DS . $path;
            if (file_exists($filename)) {
                $revision = filemtime($filename);
            }
        }
        return $path . '?Rev=' . $revision;
    }

    /**
     * セッションオブジェクトの返却。
     *
     * @return AspitSession セッションオブジェクト。
     * @see \App\Common\Item\AspitItem
     */
    public function getAspitSession(): AspitSession
    {
        return new AspitSession($this->request->session());
    }

    //isPc()とisSmartphone()とisTablet()とeqDeviceType()を追加
    use DeviceTrait;

    //isEdge()を追加
    use BrowserTrait;
}
