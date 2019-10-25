<?php
//インポート
use App\Common\Utility\AspitPath;
use App\View\AspitFoodView;

/**
 * 「仕入先食材」検索レイヤ のカスタムエラー画面
 *
 * ・Viewクラス
 * @var AspitFoodView $this
 * ・コントローラーで設定したView変数
 * @var int           $resultCode
 * @var string        $resultMessage
 *
 * @version Rev 19.4.4   No.18_015 軽減税率対応(s-57) 新規作成 by 吉村
 */
$toAsp = true;
if ($toAsp) {
    //当面はこちら
    $url = AspitPath::getBaseUrlOfAsp() . '/food/tm_order/tmfk20/default.asp?hidStartMode=2';
} else {
    //PHP版が実装されたらこちらになる見込み
    $url = $this->Url->build(['controller' => 'Tmfk20', 'action' => 'index', 'popup' => '1']);
}
?>
<?php if ($resultCode === CODE_NO_RECORD): ?>
    <div class="layer-message-container">
        <div class="flexbox-center">
            <span class="notice-message">検索された食材がありません。</span>
        </div>
    </div>
    <div class="layer-error-description">
        <div class="font-bold">
            右上の
            <div class="toggle-criteria-button text-button">
                <span>検索条件を開く</span>
                <span class="toggle-symbol">▼</span>
            </div>
            を押して検索条件をご確認ください。
        </div>
        <ul>
            <li>配送パターンがある場合はパターンを指定してから検索してください。</li>
            <li>［オーダーブック登録状況］を「全て」にして検索してください。</li>
        </ul>
        <div class="font-bold">
            食材マスタの ［取扱開始日］ 以前の日付で伝票登録できません。
        </div>
    </div>
    <?php if ($this->isPc()): ?>
        <div class="layer-error-button-navigation">
            食材の設定状況は下のボタンよりご確認ください。
        </div>
        <div class="flexbox-center">
            <div class="text-button command-button command-confirm-setting">
                設定状況<br>確認
            </div>
        </div>
    <?php endif; ?>
    <?= $this->AspitFood->hidden('searchShiiresakiShokuzai_urlOfTmfk20', ['val' => $url]) ?>
<?php else: ?>
    <div class="layer-message-container">
        <div class="flexbox-center">
            <span class="notice-message"><?= lfToBr(h($resultMessage)) ?></span>
        </div>
    </div>
<?php endif; ?>
