<?php
/**
 * Aspit
 */
declare(strict_types=1);

namespace App\View\Helper;

//CakePHP
use Cake\View\Helper;
use Cake\View\Helper\IdGeneratorTrait;

/**
 * ASPITポータル共通部品としてのヘルパー
 *
 * @category Helper
 */
class AspitPortalHelper extends Helper
{
	use IdGeneratorTrait;
	
	/** 参照ヘルパー */
	public $helpers = ['Form', 'Html', 'Url'];
	
	/**
	 * セレクトボックスのoption句の値を返す
	 *
	 */
 	public function selectOptArray(string $type, $zeroCount=null ): array
	{
		$optionArr = array();
		$cnt = 0;
		$typeList = ['year', 'month', 'day'];
		if(!in_array($type, $typeList)){
			return false;
		}


		return $test;
	}

	/**
	 * hiddenInputの作成
	 * hidden値持ち回り用
	 * 
	 * @param array $paramArray name => valueになる連装配列
	 * @return string
	 */
	public function hiddensByArray($paramArray){
		$out = '';
		foreach ($paramArray as $name => $value){
			$out .= $this->Form->hidden($name, ['value' => $value]);
		}
		return $out;
	}
	
	/**
	 * サイドメニューを作成するメソッド
	 * TODO 仕様確定後に改めてリファクタリング
	 * 		cssの指定を修正すれば単純な再帰でコーディング可能
	 * 
	 * @param array $items メニューの配列
	 * 						添え字がメニュー名、要素がリンクになります
	 * 						入れ子にした場合は入れ子のリストになります。
	 * @param boolean $escape falseを指定した場合要素のescapeを行いません
	 * 						   
	 * @return string
	 */
	public function generateAsideMenu($items){
		return $this->getView()->element('Portal/Top/side_menu');
	}
	
	
	public function generateImpImage($viewFlg): string {
		return $viewFlg ? $this->Html->image ( 'Portal/common/parts_7-1.png',  [ 
				'class' => 'glyphicon glyphicon-exclamation-sign icon-md text-red',
				'aria-hidden' => true ,
				'style' => 'width: 24px;',
				'title' => '重要'
		] ) : '';
	}
	public function generateArrowImage($viewFlg, $isRed = true): string {
		return $viewFlg ? $this->Html->image ($isRed ? 'Portal/common/parts_7-3.png': 'Portal/common/parts_7-4.png', [
				'class' => 'glyphicon glyphicon-share-alt icon-md icon-reverse text' . ($isRed ? '-red' : '-gold'),
				'aria-hidden' => true,
				'style' => 'width: 24px;',
				'title' => $isRed ? '未回答': '回答待ち'
		] ) : '';
	}
	public function generateFileImage($viewFlg): string {
		return $viewFlg ? $this->Html->image ( 'Portal/common/parts_7-2.png', [
				'class' => 'glyphicon glyphicon-file icon-md text-burlywood',
				'aria-hidden' => true,
				'style' => 'width: 24px;',
				'title' => '添付資料有'
		] ) : '';
	}
	public function generateNewImage($viewFlg): string {
		return $viewFlg ? $this->Html->image('Portal/New64x16.png', ['class' => 'new-icon',
				'title' => 'new']) : '';
	}
	
	/**
	 * This wraps blocks of text (delimited by \n) in p tags (similar to nl2br)
	 * @author Scott Dover <sdover102@gmail.com>
	 * @param str
	 * @return str
	 */
	public function nl2p($string) {
	  /* Explode based on new-line */
		$string_parts = explode("\n", $string);
		/* Wrap each block in a p tag */
		$string = '<p>' . implode('</p><p>', $string_parts) . '</p>';	
		/* Return the string with empty paragraphs removed */
		return $string;	
	}
}
