<?php
/**
 * Aspit
 */
declare(strict_types=1);

namespace App\View;


use App\Common\Item\AspitSession;

/**
 * Aspitポータル基盤ビュー。
 *
 * @category AppView
 */
class AspitPortalView extends AspitView
{
	private $cssRevision = [
			'Portal/aspit_Portal.css' => '17.7.18',
			'Portal/Top_Layer.css' => '17.7.18'
	];

	private $jsRevision = [
			'Message.js'             => '17.7.18',
			'Portal/aspit_Portal.js' => '17.7.18',
			'Portal/Top_Layer.js' => '17.7.18',
	];

    /**
     * 初期処理。
     *
     * @return void
     */
    public function initialize()
    {
        parent::initialize();
        $this->loadHelper('Form', ['className' => 'AspitPortalForm']);
        $this->loadHelper('AspitPortal');
        $this->loadHelper('AspitFood', ['className' => 'AspitPortalFood']);

        //CSSパスの作成
        $top_Layer_css = $this->createCssPath('Portal/Top_Layer.css', $this->getCssRevision('Portal/Top_Layer.css'));
        $aspit_portal_css = $this->createCssPath('Portal/aspit_Portal.css', $this->getCssRevision('Portal/aspit_Portal.css'));
        $program_css = $this->get('programcss', '');
        //JSパスの作成
        $message_js = $this->createJsPath('Message.js', $this->getJsRevision('Message.js'));
        $top_Layer_js = $this->createJsPath('Portal/Top_Layer.js', $this->getJsRevision('Portal/Top_Layer.js'));
        $aspit_portal_js = $this->createJsPath('Portal/aspit_Portal.js', $this->getJsRevision('Portal/aspit_Portal.js'));
        $program_js = $this->get('programjs', '');
        //View変数に追加
        $this->set(compact('aspit_portal_css', 'top_Layer_css', 'program_css', 'top_Layer_js', 'aspit_portal_js', 'program_js'));
    }

    public function isUserType(... $types){
    	return in_array($this->getAspitSession()->logonUserType(), $types);
    }
    /**
     * CSSファイルのリビジョン管理用。
     *
     * @param string $path CSSファイルのパス。
     * @return string CSSファイルのリビジョン。
     */
    private function getCssRevision(string $path): string
   {
    	return $this->cssRevision[$path] ?? '';
    }
    /**
     * JSファイルのリビジョン管理用。
     *
     * @param string $path JSファイルのパス。
     * @return string JSファイルのリビジョン。
     */
    private function getJsRevision(string $path): string
    {
        return $this->jsRevision[$path] ?? '';
     }

     protected function createCssPathWithRiv($path){
     	return $this->createCssPath($path, $this->getCssRevision($path));
     }

     protected function createJsPathwithRiv($path){
     	return $this->createJsPath($path, $this->getJsRevision($path));
     }


}
