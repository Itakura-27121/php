<?php
/**
 * Aspit
 */
declare(strict_types=1);

namespace App\View;

use App\Common\Utility\Portal\PortalUtilTrait;

/**
 * Aspitからのお知らせ基盤ビュー
 *
 * @category AppView
 */
class AspitPortalImpView extends AspitPortalView
{
	/**
	 * 初期処理。
	 *
	 * @return void
	 */
	public function initialize()
	{
		parent::initialize();
		$this->loadHelper('AspitPaginator');
		$this->loadHelper('AspitPortal');

		/** template部分のチェックボックスに自動でdivタグが生成され内容にする設定 */
		$this->Form->templates([
			'inputContainer' => '{{content}}',
			'inputContainerError' => '{{content}}{{error}}',
		]);

		//JSパスの作成
		$program_js = $this->createJsPath('Portal/Imp.js', $this->getJsRevision('Imp.js'));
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
			'Imp.css' => '17.7.18'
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
			'Imp.js' => '17.7.18'
		];
		return $array[$path];
	}

	use PortalUtilTrait;
}
