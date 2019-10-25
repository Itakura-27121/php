<?php
/**
 * Aspit
 */
declare(strict_types = 1)
	;

namespace App\View\Helper;

// CakePHP
use Cake\View\Helper;

/**
 * ASPITポータル掲示板部品としてのヘルパー
 *
 * @category Helper
 */
class AspitPortalBbsHelper extends Helper {
	/**
	 * 参照ヘルパー
	 */
	public $helpers = [
			'Form',
			'Html',
			'Url'
	];

	/**
	 * 検索結果引継ぎ用のパラメーターを返す
	 * @return string
	 */
	public function asAddHiddenSearchItem()
	{
		return
			'<input type="hidden" name="hidSrcKeyWord"          value="'. h($this->_View->get("hidSrcKeyWord")).'">'.
			'<input type="hidden" name="hidSrcKeyWordRdoAnd"    value="'. h($this->_View->get("hidSrcKeyWordRdoAnd")).'">'.
			'<input type="hidden" name="hidSrcKeyWordChkTitle"  value="'. h($this->_View->get("hidSrcKeyWordChkTitle")).'">'.
			'<input type="hidden" name="hidSrcKeyWordChkNaiyou" value="'. h($this->_View->get("hidSrcKeyWordChkNaiyou")).'">'.
			'<input type="hidden" name="hidSrcKeyWordChkToukou" value="'. h($this->_View->get("hidSrcKeyWordChkToukou")).'">'.
			'<input type="hidden" name="hidSrcFromYear"         value="'. h($this->_View->get("hidSrcFromYear")).'">'.
			'<input type="hidden" name="hidSrcFromMonth"        value="'. h($this->_View->get("hidSrcFromMonth")).'">'.
			'<input type="hidden" name="hidSrcFromDay"          value="'. h($this->_View->get("hidSrcFromDay")).'">'.
			'<input type="hidden" name="hidSrcToYear"           value="'. h($this->_View->get("hidSrcToYear")).'">'.
			'<input type="hidden" name="hidSrcToMonth"          value="'. h($this->_View->get("hidSrcToMonth")).'">'.
			'<input type="hidden" name="hidSrcToDay"            value="'. h($this->_View->get("hidSrcToDay")).'">'.
			'<input type="hidden" name="hidSrcChkImportant"     value="'. h($this->_View->get("hidSrcChkImportant")).'">'.
			'<input type="hidden" name="hidSrcChkFile"          value="'. h($this->_View->get("hidSrcChkFile")).'">'.
			'<input type="hidden" name="hidSrcChkUnread"        value="'. h($this->_View->get("hidSrcChkUnread")).'">'.
			'<input type="hidden" name="hidSrcChkUnanswer"      value="'. h($this->_View->get("hidSrcChkUnanswer")).'">'.
			'<input type="hidden" name="hidSrcChkWait"          value="'. h($this->_View->get("hidSrcChkWait")).'">'.
			'<input type="hidden" name="hidSrcPrevSqlWhere"     value="'. h($this->_View->get("hidSrcPrevSqlWhere")).'">';
	}

	/**
	 * エラー画面用
	 * 仕入れ先用のエラーメッセージを返す
	 * @return string
	 */
	public function asErromessageSiireEigyo(){
		$siireCsv = $this->_View->get('resultShiireEigyoCsv');
		if($siireCsv == null){
			return '';
		}

		$csvArray = str_getcsv($siireCsv);
		$siireEigyoStr = implode("\n", $csvArray);

		$apstrMsg ="<br><br>";
		$apstrMsg .= "仕入先への投稿内容がメール送信されませんでした。<br>";
		$apstrMsg .= "投稿内容が正しくメール送信されなかった仕入先があります。<br>";
		$apstrMsg .= "<table><tr><td align='left'><font color='red'><strong>";
		$apstrMsg .= nl2br(h($siireEigyoStr));
		$apstrMsg .= "</strong></font></td></tr></table>";

		return $apstrMsg;
	}
}
