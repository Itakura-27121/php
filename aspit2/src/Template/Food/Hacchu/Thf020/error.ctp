<?php
/**
 * Aspit
 *
 * @noinspection SpellCheckingInspection 発注入力ではASP互換の名前を使っているためスペルチェックしない
 */
declare(strict_types=1);

//インポート
use App\View\AspitFoodView;

/**
 * 「発注入力」のエラー画面のCTPファイル。
 *
 * ・Viewクラス
 * @var AspitFoodView $this
 * ・BaseAspitFoodControllerで設定したView変数
 * @var string        $urlOfBackToMenu
 * @var string        $mainTitle
 * @var string        $subTitle
 * @var string        $categoryId
 * @var string        $fcmode
 * @var string        $tenpoKubun
 * @var string        $baseDate
 * @var bool          $isAspit
 * @var bool          $isTenpo
 * ・コントローラーで設定したView変数
 * @var string        $resultMessage
 * @var string        $urlHacchuStatusList
 * @var mixed[]       $formData
 * @version Rev 18.5.15  No.18_027 【ウオクニ】小分け可否設定、発注入力画面のPHP対応(s-845、s-857) 新規作成 by 松尾
 */
?>

<?php $this->start('commandListLeft'); /*▼▼▼ コマンドリスト（左側）の開始 ▼▼▼*/ ?>
<?php $this->end(); /*▲▲▲ コマンドリスト（左側）の終了 ▲▲▲*/ ?>

<?php $this->start('commandListRight'); /*▼▼▼ コマンドリスト（右側）の開始 ▼▼▼*/ ?>
<!--コマンドリスト（右側）-->
<?php if ($urlHacchuStatusList): //発注状況一覧への遷移先URLが指定されていない場合（使用日選択レイヤのエラー表示）コマンド表示なし ?>
    <?php if ($formData['hidSenimoto'] === 'THF100_Input' || $formData['hidSenimoto'] === 'THF100_Circle'): ?>
        <li id="commandHacchuStatusList" class="text-button command-button">発注状況<br>一覧<br>に戻る</li>
    <?php elseif ($formData['hacchuStatusListCommandDisplayFlag']): ?>
        <li id="commandHacchuStatusList" class="text-button command-button">発注状況<br>一覧</li>
    <?php endif; ?>

    <?php if ($formData['hidSenimoto'] === 'THF010'): ?>
        <li id="commandHacchuConditionSetting" class="text-button command-button">発注条件<br>設定<br>に戻る</li>
    <?php elseif ($formData['hacchuCriteriaSettingCommandDisplayFlag']): ?>
        <li id="commandHacchuConditionSetting" class="text-button command-button">発注条件<br>設定</li>
    <?php endif; ?>
<?php endif; ?>

<?php if ($urlOfBackToMenu): ?>
    <li id="commandBackToMenu" class="text-button command-button">メニュー<br>に戻る</li>
<?php else: ?>
    <li id="commandBackToTop" class="text-button command-button">ＴＯＰ<br>に戻る</li>
<?php endif; ?>
<?php $this->end(); /*▲▲▲ コマンドリスト（右側）の終了 ▲▲▲*/ ?>

<?php $this->start('titleContents'); /*▼▼▼ タイトルコンテンツの開始 ▼▼▼*/ ?>
<!--タイトルコンテンツ-->
<div class="flexbox-space-between">
    <div>
        <div class="title-main"><?= h($mainTitle); ?></div>
        <div class="title-sub"><?= lfToBr(h($subTitle)); ?></div>
    </div>
    <div class="flexbox-flex-end">
    </div>
</div>
<?php $this->end(); /*▲▲▲ タイトルコンテンツの終了 ▲▲▲*/ ?>

<?php $this->start('criteriaContents'); /*▼▼▼ 抽出条件コンテンツの開始 ▼▼▼*/ ?>
<?php $this->end(); /*▲▲▲ 抽出条件コンテンツの終了 ▲▲▲*/ ?>

<?php $this->start('requestAdditionContents'); /*▼▼▼ 要求部追加コンテンツの開始 ▼▼▼*/ ?>
<?php $this->end(); /*▲▲▲ 要求部追加コンテンツの終了 ▲▲▲*/ ?>

<?php $this->start('searchLayerJs'); /*▼▼▼ 検索レイヤ用のJSの開始 ▼▼▼*/ ?>
<?php $this->end(); /*▲▲▲ 検索レイヤ用のJSの終了 ▲▲▲*/ ?>

<?php /*▼▼▼ 以降はメインコンテンツ部分 ▼▼▼*/ ?>
<div id="messageContainer">
    <div class="flexbox-center">
        <span id="messageText" class="notice-message"><?= lfToBr(h($resultMessage)) ?></span>
    </div>
</div>

<?php /* 発注状況一覧遷移用 */ ?>
<?php if ($urlHacchuStatusList): ?>
    <form id="frmTransitionTHF10P" method="post" action="<?= h($urlHacchuStatusList) ?>" target="_self"
          accept-charset="Shift_JIS">
        <?= $this->AspitFood->hidden('hidSenimoto', ['value' => 'THF020']);                                                                    //遷移元         ?>
        <?= $this->AspitFood->hidden('hidSenimoto_Start', ['value' => $formData['hidSenimoto_Start']]);                                        //遷移開始画面         ?>
        <?= $this->AspitFood->hidden('hidTenpoCD', ['value' => $formData['hidTenpoCD']]);                                                      //店舗コード         ?>
        <?= $this->AspitFood->hidden('hidTenpoMeisho', ['value' => $formData['hidTenpoMeisho']]);                                              //店舗名称         ?>
        <?= $this->AspitFood->hidden('hidBumonCD', ['value' => $formData['hidBumonCD']]);                                                      //部門コード変更フラグ         ?>
        <?= $this->AspitFood->hidden('hidBumonCDChangedFlg', ['value' => $formData['hidBumonCDChangedFlg']]);                                  //部門コード変更フラグ         ?>
        <?= $this->AspitFood->hidden('hidZenBumonFlag', ['value' => $formData['hidZenBumonFlag']]);                                            //全部門フラグ         ?>
        <?= $this->AspitFood->hidden('hidBumonMeisho', ['value' => $formData['hidBumonMeisho']]);                                              //部門名称         ?>
        <?= $this->AspitFood->hidden('hidHatchuBunruiShubetsu', ['value' => $formData['hidHatchuBunruiShubetsu']]);                            //発注分類種別         ?>
        <?= $this->AspitFood->hidden('hidHatchuBunruiCD', ['value' => $formData['hidHatchuBunruiCD']]);                                        //発注分類コード         ?>
        <?= $this->AspitFood->hidden('hidZenshuJissekiHyojiKubun', ['value' => $formData['hidZenshuJissekiHyojiKubun']]);                      //前週実績表示区分         ?>
        <?= $this->AspitFood->hidden('hidJidoHyojiKubun', ['value' => $formData['hidJidoHyojiKubun']]);                                        //自動表示区分         ?>
        <?= $this->AspitFood->hidden('hidHyojiJun', ['value' => $formData['hidHyojiJun']]);                                                    //表示順         ?>
        <?= $this->AspitFood->hidden('hidHatchuSoteibi', ['value' => $formData['hidHatchuSoteibi']]);                                          //発注想定日         ?>
        <?= $this->AspitFood->hidden('hidShiteiKamokuCD', ['value' => $formData['hidShiteiKamokuCD']]);                                        //指定科目コード         ?>
        <?= $this->AspitFood->hidden('hidShiteiKamokuMeisho', ['value' => $formData['hidShiteiKamokuMeisho']]);                                //指定科目名称         ?>
        <?= $this->AspitFood->hidden('hidKensakuHyojiKubun_HatchuBunrui', ['value' => $formData['hidKensakuHyojiKubun_HatchuBunrui']]);        //検索部発注分類表示区分         ?>
        <?= $this->AspitFood->hidden('hidKensakuHyojiKubun_Shiiresaki', ['value' => $formData['hidKensakuHyojiKubun_Shiiresaki']]);            //検索部仕入先表示区分         ?>
        <?= $this->AspitFood->hidden('hidKensakuHyojiKubun_HaisoPattern', ['value' => $formData['hidKensakuHyojiKubun_HaisoPattern']]);        //検索部配送ﾊﾟﾀｰﾝ表示区分         ?>
        <?= $this->AspitFood->hidden('hidKensakuHyojiKubun_Daibunrui', ['value' => $formData['hidKensakuHyojiKubun_Daibunrui']]);              //検索部食材大分類表示区分         ?>
        <?= $this->AspitFood->hidden('hidKensakuHyojiKubun_Chubunrui', ['value' => $formData['hidKensakuHyojiKubun_Chubunrui']]);              //検索部食材中分類表示区分         ?>
        <?= $this->AspitFood->hidden('hidKensakuHyojiKubun_ShokuzaiCD', ['value' => $formData['hidKensakuHyojiKubun_ShokuzaiCD']]);            //検索部食材コード表示区分         ?>
        <?= $this->AspitFood->hidden('hidKensakuHyojiKubun_ShokuzaiMeisho', ['value' => $formData['hidKensakuHyojiKubun_ShokuzaiMeisho']]);    //検索部食材名称表示区分         ?>
        <?= $this->AspitFood->hidden('hidWorkCreateDateTime_THF100', ['value' => $formData['hidWorkCreateDateTime_THF100']]);                  //ワーク作成日時(THF100)         ?>
        <?= $this->AspitFood->hidden('hidBackInfo', ['value' => $formData['hidBackInfo']]);                                                    //発注状況一覧からの遷移用         ?>
    </form>
<?php endif; ?>
