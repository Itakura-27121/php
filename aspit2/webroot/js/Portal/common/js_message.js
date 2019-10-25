/* このファイルの修正時はvbs_html.aspのcsIncludeCommonJavascriptHtmlHeaderを更新すること！！ */

// メッセージ文字列置換用関数
function cfReplaceMessage(xTarget, xReplace1, xReplace2) {
	var xReturn
	xReturn = xTarget.split("{0}").join(xReplace1);
	if (xReplace2 != undefined) {
		xReturn = xReturn.split("{1}").join(xReplace2);
	}
	return xReturn;
}

/*
 情報メッセージ
*/



/*
 確認メッセージ
 ※ 文末には"。"を付けること
*/
var MSG_COMF001	= "{0}を終了してよろしいですか？";
var MSG_COMF002	= "登録してよろしいですか？";
var MSG_COMF003	= "更新してよろしいですか？";
var MSG_COMF004	= "削除してよろしいですか？";
var MSG_COMF005	= "前年情報を複写してよろしいですか？";
var MSG_COMF006	= "当年度にすでに入力数値がありますが、前年情報を複写してよろしいですか？";
var MSG_COMF007	= "当年度分の予算に有効な数値がありません。登録してもよろしいですか？";
var MSG_COMF008	= "当年度には既に入力数値がありますが、年予算振分処理をしてよろしいですか？";
var MSG_COMF009	= "更新対象がありますが、更新後改ページしますか？キャンセル押下時は変更内容は無視されます。";
var MSG_COMF010 = "入力内容が破棄されますが、よろしいですか？";
var MSG_COMF011	= "選択を解除してよろしいですか？";
var MSG_COMF012	= "明細をクリアして検索条件を元に出力します。よろしいですか？";
var MSG_COMF013	= "受注済みで未選択の行がありますが、よろしいですか？";
var MSG_COMF014	= "勤怠確認の解除処理を行います。よろしいですか？";
var MSG_COMF015 = "確定してよろしいですか？"
var MSG_COMF016 = "検索条件をリセットしてよろしいですか？"


/*
 エラーメッセージ
*/
var MSG_ERR001	 = "{0}を選択してください。";
var MSG_ERR001_1 = "{0}を入力してください。";
var MSG_ERR002	 = "範囲指定が誤っています。";
var MSG_ERR002_1 = "{0}の範囲指定が誤っています。";
var MSG_ERR003_1 = "0未満の数値は入力できません。";
var MSG_ERR004	 = "正しい値を入力して下さい。";
var MSG_ERR005	 = "{0}桁以上の入力はできません。";
var MSG_ERR006	 = "{0}以上を入力して下さい。";
var MSG_ERR007	 = "{0}可能なデータがありません。";
var MSG_ERR008	 = "削除する場合、チェックボックスに１つ以上チェックしてください。";
var MSG_ERR008_1 = "チェックボックスに１つ以上チェックしてください。";
var MSG_ERR008_2 = "１つ以上選択してください。";
var MSG_ERR009   = "今日の日付以降は入力できません。";
var MSG_ERR009_1 = "{0}に未来日は入力できません。";
var MSG_ERR010   = "非同期通信に失敗しました。";
var MSG_ERR011   = "{0}は最大{1}件まで選択できます。";
var MSG_ERR012   = "1900～2999を入力してください。";
var MSG_ERR013   = "対象期間は以下の範囲で入力してください。\n年度指定：10年以内\n月度指定：2年以内\n日指定  ：1ヶ月以内";
var MSG_ERR014   = "日付の設定が誤っています。";
var MSG_ERR015   = "日付の範囲指定が誤っています。";
var MSG_ERR016   = "{0}が重複しています。";
var MSG_ERR017   = "文字型の場合、集計できません。";
var MSG_ERR018   = "文字型の場合、小数桁数は入力できません。";
var MSG_ERR019   = "対象期間は1ヶ月以内で入力してください。";
