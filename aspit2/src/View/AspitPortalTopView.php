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
class AspitPortalTopView extends AspitPortalView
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
		$program_js = $this->createJsPath('Portal/Top.js', $this->getJsRevision('Top.js'));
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
			'Top.css' => '17.7.18'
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
			'Top.js' => '17.7.18'
		];
		return $array[$path];
	}

	/**
	 * ２次元連想配列に連想配列の指定フィールドが存在するか
	 * @param array $arr
	 * @param array $record
	 * @param String $field
	 * @return boolean
	 */
	protected function arrayLookup($arr, $record, $field) {

		$fields = explode(",", $field);

		foreach ($arr as $rec) {
			$bit = true;
			foreach($fields as $one) {
				if ($rec[$one] != $record[$one]) {
					$bit = false;
				}
			}
			if ($bit) return $rec;
		}

		return "";
	}

	use PortalUtilTrait;
}
