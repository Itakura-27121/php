<?php
//インポート
use App\Common\Enum\Food\CodeMethod;
use App\Common\Enum\PageLimit;
use App\Common\Enum\UserType;
use App\Common\Utility\DateTimeUtility;
use App\View\AspitFoodView;

/**
 * 「商品情報登録依頼」のポップアップ画面のCTPファイル。
 *
 * ・Viewクラス
 * @var AspitFoodView $this
 * ・BaseAspitFoodControllerで設定したView変数
 * @var string        $urlOfBackToMenu
 * @var string        $mainTitle
 * @var string        $subTitle
 * @var string        $module
 * @var string        $fcmode
 * @var string        $tenpoKubun
 * @var string        $baseDate
 * @var bool          $isPopup
 * @var bool          $isAspit
 * ・コントローラーで設定したView変数
 * @var int           $pageLimit
 * @var string        $workUserType
 * @var array         $searchFormData
 * @version  Rev 23.8.10  V2A9-98 食の安心情報サービス リニューアル 新規作成 by 村山
 */
?>

<?php $this->start('commandListLeft'); /*▼▼▼ コマンドリスト（左側）の開始 ▼▼▼*/ ?>
<!--コマンドリスト（左側）-->

<?php $this->end(); /*▲▲▲ コマンドリスト（左側）の終了 ▲▲▲*/ ?>

<?php $this->start('commandListRight'); /*▼▼▼ コマンドリスト（右側）の開始 ▼▼▼*/ ?>
<!--コマンドリスト（右側）-->

<li id="commandSendMail" class="text-button command-button command-important display-none">メール<br>送信</li>

<?php if ($isPopup): ?>
    <li id="commandWindowClose" class="text-button command-button">閉じる</li>
<?php else: ?>
    <?php if ($urlOfBackToMenu): ?>
        <li id="commandBackToMenu" class="text-button command-button">メニュー<br>に戻る</li>
    <?php else: ?>
        <li id="commandBackToTop" class="text-button command-button">ＴＯＰ<br>に戻る</li>
    <?php endif; ?>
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
        <div>
            <div id="actionToggleCriteria" class="toggle-criteria-button text-button">
                <span id="actionToggleCriteriaText">検索条件を閉じる</span>
                <span id="actionToggleCriteriaSymbol" class="toggle-symbol">▲</span>
            </div>
        </div>
    </div>
</div>
<?php $this->end(); /*▲▲▲ タイトルコンテンツの終了 ▲▲▲*/ ?>

<?php $this->start('criteriaContents'); /*▼▼▼ 抽出条件コンテンツの開始 ▼▼▼*/ ?>
<!--抽出条件コンテンツ-->
<?= $this->AspitFood->formCreate(NULL, ['id' => 'searchForm', 'type' => 'post']); ?>

<div class="criteria-none-tab-area">
    <div id="actionResetCriteria" class="reset-criteria-button text-button">
        <?= $this->AspitFood->resetIcon(); ?>入力リセット
    </div>
</div>
<div class="criteria-none-tab">
    <table id="criteriaTable" class="criteria-table">
        <tr>
            <td class="criteria-cell-label">
                表示件数
            </td>
            <td class="cell-criteria-field" colspan="3">
                <?= $this->AspitFood->numberselect('pageLimit', PageLimit::getValueList(), ['val' => h($pageLimit)]); ?>
                件
            </td>
        </tr>
        <?php if ($workUserType === UserType::SHIIRE): ?>
            <tr>
                <td id="makerLabel" class="criteria-cell-label">
                    <span>メーカー名称</span>
                    <?php $this->addSearchLayerList('maker'); ?>
                </td>
                <td colspan="3">
                    <?= $this->AspitFood->select('maker', $searchFormData['makerList'],
                        ['class' => 'width-full', 'multiple' => false]) ?>
                    <?= $this->AspitFood->hidden('hidMakerName'); ?>
                </td>
            </tr>
        <?php endif; ?>
        <tr>
            <td colspan="4" class="criteria-cell-label text-center">
                <?= h($workUserType === UserType::SHIIRE ? '仕入先食材情報' : '企業食材情報'); ?>
            </td>
        </tr>
        <?php if ($workUserType === UserType::SHIIRE): ?>
            <tr>
                <td class="criteria-cell-label">
                    食材区分
                </td>
                <td colspan="3">
                    <?= $this->AspitFood->radio('shokuzaiKubun', [1 => '企業食材マスタ登録分', 2 => '自社登録食材マスタ登録分'],
                        ['val' => $searchFormData['shokuzaiKubun']]); ?>
                </td>
            </tr>
        <?php endif; ?>
        <?php if ($workUserType === UserType::HONBU): ?>
            <tr>
                <td id="shiiresakiLabel" class="criteria-cell-label-search">
                    <span>仕入先名称<?= $this->AspitFood->loupeIcon(); ?></span>
                    <?php $this->addSearchLayerList('shiiresaki'); ?>
                </td>
                <td>
                    <?= $this->AspitFood->select('shiiresaki', [],
                        ['class' => 'width-full', 'multiple' => false]) ?>
                </td>
                <td id="daibunruiLabel" class="criteria-cell-label-search">
                    <span>大分類名称<?= $this->AspitFood->loupeIcon(); ?></span>
                    <?php $this->addSearchLayerList('daibunrui'); ?>
                </td>
                <td id="daibunruiContent">
                    <?= $this->AspitFood->select('daibunrui', [],
                        ['class' => 'width-full', 'multiple' => false]) ?>
                </td>
            </tr>
        <?php else: ?>
            <tr id="kigyoNameArea">
                <td id="kigyoLabel" class="criteria-cell-label-search">
                    <span>企業名称<?= $this->AspitFood->loupeIcon(); ?></span>
                    <?php $this->addSearchLayerList('kigyo'); ?>
                </td>
                <td colspan="3">
                    <?= $this->AspitFood->select('kigyo', [],
                        ['class' => 'width-full', 'multiple' => false]) ?>
                </td>
            </tr>
        <?php endif;?>
        <tr>
            <td class="criteria-cell-label">
                <label id="shokuzaiCodeLabel">
                    <?= h($workUserType === UserType::SHIIRE ? '仕入先食材コード' : '企業食材コード'); ?>
                </label>
            </td>
            <td colspan="3">
                <div class="flexbox-flex-start">
                    <div id="shokuzaiCodeRangeArea">
                        <?= $this->AspitFood->text('shokuzaiCodeFrom', 13, []); ?>
                        ～
                        <?= $this->AspitFood->text('shokuzaiCodeTo', 13, []); ?>
                    </div>
                    <div id="shokuzaiCodeListArea" class="display-none">
                        <?= $this->AspitFood->textarea('shokuzaiCodeList', 5, []); ?>
                    </div>
                    <div id="shokuzaiCodeMethodArea">
                        <?= $this->AspitFood->radio('shokuzaiCodeMethod', CodeMethod::getList(),
                            ['val' => $searchFormData['shokuzaiCodeMethod']]); ?>
                    </div>
                </div>
            </td>
        </tr>
        <tr>
            <td class="criteria-cell-label">
                JANコード
            </td>
            <td colspan="3">
                <div class="flexbox-flex-start">
                    <div id="JANCodeRangeArea">
                        <?= $this->AspitFood->text('JANCodeFrom', 13, []); ?>
                        ～
                        <?= $this->AspitFood->text('JANCodeTo', 13, []); ?>
                    </div>
                    <div id="JANCodeListArea" class="display-none">
                        <?= $this->AspitFood->textarea('JANCodeList', 5, []); ?>
                    </div>
                    <div id="JANCodeMethodArea">
                        <?= $this->AspitFood->radio('JANCodeMethod', CodeMethod::getList(),
                            ['val' => $searchFormData['JANCodeMethod']]); ?>
                    </div>
                </div>
            </td>
        </tr>
        <tr>
            <td class="criteria-cell-label">
                <label id="shokuzaiNameLabel">
                    <?= h($workUserType === UserType::SHIIRE ? '仕入先食材名称' : '企業食材名称'); ?>
                </label>
            </td>
            <td colspan="3">
                <div id="shokuzaiNameArea">
                    <?= $this->AspitFood->text('shokuzaiName', 50); ?>
                    <?= $this->AspitFood->radio('shokuzaiNameCondition',
                        [0 => '全て含む', 1 => 'いずれかを含む'], ['val' => $searchFormData['shokuzaiNameCondition']]); ?>
                </div>
            </td>
        </tr>
        <tr>
            <td class="criteria-cell-label">
                    <span class="description">
                        商品関連有無
                        <input type="hidden" class="id" value="description_relationShohinKbn">
                    </span>
            </td>
            <td>
                <?= $this->AspitFood->radio('relationShohinKbn',
                    [0 => '有', 1 => '無', 2 => '全て'],
                    ['val' => $searchFormData['relationShohinKbn']]); ?>
            </td>
            <td id="handlingBaseDate" class="criteria-cell-label">
                    <span class="description">
                        取扱食材基準日
                        <input type="hidden" class="id" value="description_handlingDate">
                    </span>
            </td>
            <td>
                <?= $this->AspitFood->nengappi('dateHandlingBaseDate', $searchFormData['handlingDateMinYear'], $searchFormData['handlingDateMaxYear'],
                    $searchFormData['baseDate'], ['prependBlank' => true, 'unlimitedYear' => $isAspit]); ?>
                <div id="noSelectHandlingBaseDate" class="text-button input-button normal-color-button reset-baseDate">指定無し</div>
            </td>
        </tr>
        <tr>
            <td class="criteria-cell-label">
                メール送信
            </td>
            <td colspan="3">
                <div id="mailStatusArea">
                    <?= $this->AspitFood->radio('mailStatusCondition',
                        [1 => '未送信', 2 => '送信済み', 0 => '全て'], ['val' => $searchFormData['send-E-mail']]); ?>
                </div>
            </td>
        </tr>
        <?php if ($workUserType === UserType::HONBU): ?>
            <tr>
                <td colspan="4" class="criteria-cell-label text-center">仕入実績</td>
            </tr>
            <tr>
            <td class="criteria-cell-label">
                仕入実績期間
            </td>
            <td colspan="3">
                <?= $this->AspitFood->nengappi('dateShiireBaseDateFrom', $searchFormData['minYear'], $searchFormData['maxYear'],
                    '', ['prependBlank' => true, 'unlimitedYear' => $isAspit]); ?>
                <div id="noSelectShiireDate_from" class="text-button input-button normal-color-button reset-baseDate">開始日指定無し</div>
                ～
                <?= $this->AspitFood->nengappi('dateShiireBaseDateTo', $searchFormData['minYear'], $searchFormData['maxYear'],
                    '', ['prependBlank' => true, 'unlimitedYear' => $isAspit]); ?>
                <div id="noSelectShiireDate_to" class="text-button input-button normal-color-button reset-baseDate">終了日指定無し</div>
                <div id="shiireAchievementsKbn">
                    <?= $this->AspitFood->radio('shiireAchievementsKbn',
                        [ 0 => '値指定', 1 => '範囲指定'], ['val' => $searchFormData['shiireAchievementsKbn']]); ?>
                </div>
            </td>
            <tr>
                <td class="criteria-cell-label-search" id="gyotaiLabel">
                    <label>業態名<?= $this->AspitFood->loupeIcon(); ?></label>
                    <?php $this->addSearchLayerList('gyotai'); ?>
                </td>
                <td>
                    <?= $this->AspitFood->select('gyotai', [], ['class' => 'width-full', 'multiple' => true, 'value' => 0]) ?>
                </td>
                <td class="criteria-cell-label-search" id="chikuLabel">
                    <label>地区名<?= $this->AspitFood->loupeIcon(); ?></label>
                    <?php $this->addSearchLayerList('chiku'); ?>
                </td>
                <td>
                    <?= $this->AspitFood->select('chiku', [], ['class' => 'width-full', 'multiple' => true, 'value' => 0]) ?>
                </td>
            </tr>
            <tr>
                <td class="criteria-cell-label-search" id="tenpoLabel">
                    <label>店舗名<?= $this->AspitFood->loupeIcon(); ?></label>
                    <?php $this->addSearchLayerList('tenpo'); ?>
                </td>
                <td>
                    <?= $this->AspitFood->select('tenpo', [], ['class' => 'width-full', 'multiple' => true, 'value' => 0]) ?>
                </td>
                <td class="criteria-cell-label" id="bumonLabel">
                    <label>部門名</label>
                    <?php $this->addSearchLayerList('bumon'); ?>
                </td>
                <td>
                    <?= $this->AspitFood->select('bumon', [], ['class' => 'width-full', 'multiple' => true, 'value' => 0]) ?>
                </td>
            </tr>
        <?php endif; ?>
    </table>
</div>
<?= $this->AspitFood->formEnd(); ?>
<?php $this->end(); /*▲▲▲ 抽出条件コンテンツの終了 ▲▲▲*/ ?>

<?php $this->start('requestAdditionContents'); /*▼▼▼ 要求部追加コンテンツの開始 ▼▼▼*/ ?>
<div id="requestAdditionFlexContainer" class="flexbox-space-between">
    <div id="requestAdditionFlexLeft"></div>
    <div id="actionSearch" class="request-action-button text-button">
        検索
    </div>
    <div id="requestAdditionFlexRight"></div>
</div>
<?php $this->end(); /*▲▲▲ 要求部追加コンテンツの終了 ▲▲▲*/ ?>

<?php $this->start('descriptions'); /*▼▼▼ 項目説明レイヤの開始 ▼▼▼*/ ?>
<?php
?>
<?= $this->element('description_protoCode') ?>
<div class="layer-description" id="description_relationShohinKbn">
    <div class="flexbox-space-between">
        <div class="title-main">「商品関連有無」の説明</div>
        <div>
            <div class="layer-closer-description layer-close-button text-button">
                閉じる
            </div>
        </div>
    </div>
    <div class="description-text">
        食の安心の商品情報とアスピット上の食材マスタとの紐付けの有無です。<br><br>
        ■有り<br>
        食材マスタと関連付けされている商品情報を検索対象とします。<br><br>
        ■無し<br>
        食材マスタと関連付けされていない商品情報を検索対象とします。
    </div>
</div>
<div class="layer-description" id="description_handlingDate">
    <div class="flexbox-space-between">
        <div class="title-main">「取扱食材基準日」の説明</div>
        <div>
            <div class="layer-closer-description layer-close-button text-button">
                閉じる
            </div>
        </div>
    </div>
    <div class="description-text">
        取扱食材基準日とは、設定した基準日時点に企業食材マスタで取扱可能となっている食材を対象とし、検索します。<br>
        「指定無し」ボタンで日付を空欄にすることで、取扱終了日を設定した食材も表示対象となります。
    </div>
</div>
<?php $this->end(); /*▲▲▲ 項目説明レイヤの終了 ▲▲▲*/ ?>

<?php /*▼▼▼ 以降はメインコンテンツ部分 ▼▼▼*/ ?>

<div id="detailArea_messageContent" class="display-none">
    <table id="detailTable_message" class="detail-table">
        <tr>
            <td rowspan="2" class="criteria-cell-label">
                メッセージ
            </td>
            <td>
                <?= $this->AspitFood->select('fixedFormatSelect',$searchFormData['phraseNumberList'],
                    ['class' => 'width-full', 'multiple' => false]) ?>
            </td>
        </tr>
        <tr>
            <td>
                <?= $this->AspitFood->textarea('massageTextArea', 4, ['class' => 'width-full',
                'value' => ''
                ]); ?>
                <?php foreach ($searchFormData['phraseTextList'] as $key => $value):?>
                    <?= $this->AspitFood->hidden('phraseText_'.$key, ['class' => 'phraseText', 'value' => $value]); ?>
                <?php endforeach;?>
                <?= $this->AspitFood->hidden('hidPhraseSelect', []); ?>
            </td>
        </tr>
    </table>
</div>

<div id="messageContainer" class="display-none">
    <div class="flexbox-center">
        <span id="messageText" class="notice-message"></span>
    </div>
</div>
<?php /* 取引先連絡先テーブル領域 */?>
<div id="resultContainer"></div>

<div id="detailArea_tableContent" class="flexbox-flex-start display-none">
    <?php /* 食材一覧テーブル領域 */?>
    <div id="divLoadMeisai_shokuzai"></div>
    <?php /* メール送信待ちリスト領域 */?>
    <div id="divLoadMeisai_mail"></div>
</div>

<input type="hidden" id="updateFlg" value="0">


