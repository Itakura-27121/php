<?php
//インポート
use App\Common\Enum\Food\FcMode;
use App\View\AspitFoodView;

/**
 * ・Viewクラス
 * @var AspitFoodView $this
 * ・BaseAspitFoodControllerで設定したView変数
 * @var string        $urlOfBackToMenu
 * @var string        $mainTitle
 * @var string        $subTitle
 * @var string        $module
 * @var bool          $isPopup
 * @var string        $fcmode
 * @var string        $tenpoKubun
 * @var string        $baseDate
 * @var bool          $isAspit
 * @var bool          $isTenpo
 * ・コントローラーで設定したView変数
 * @var string        $minYear
 * @var string        $maxYear
 * @var string        $fcFlg
 * @var int           $kintaiCheckKubunCnt
 * @var mixed[]       $kigyoInfo
 * @var mixed[]       $searchFormData
 * @var bool          $shimeCancelEnabled
 * @version Rev 22.10.5  V2A9-317 勤怠締めの改修2件 by 大隈、村山
 */
?>

<?php $this->start('commandListLeft'); /*▼▼▼ コマンドリスト（左側）の開始 ▼▼▼*/ ?>
<!--コマンドリスト（左側）-->
<?php $this->end(); /*▲▲▲ コマンドリスト（左側）の終了 ▲▲▲*/ ?>

<?php $this->start('commandListRight'); /*▼▼▼ コマンドリスト（右側）の開始 ▼▼▼*/ ?>
<!--コマンドリスト（右側）-->
<li id="commandShimeCancel" class="text-button command-button display-none command-important">締実行<br>(解除)</li>
<li id="commandShime" class="text-button command-button display-none">締実行</li>
<li id="commandReCalculate" class="text-button command-button display-none">勤怠データ<br>再計算</li>
<?php if ($isPopup): ?>
    <li id="commandWindowClose" class="text-button command-button">閉じる</li>
<?php elseif ($urlOfBackToMenu): ?>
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
    <div class="flexbox-center">
        <?php if (trim($isAspit) === "1" || $shimeCancelEnabled): ?>
            <div class="description-text-shimeCancel notice-message display-none">締解除</div>
        <?php endif; ?>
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
<div>
    <input type="hidden" name="fcmode" id="fcmode" value="<?= h($fcmode) ?>"/>
    <input type="hidden" name="isPopup" id="isPopup" value="<?= h($isPopup) ?>"/>
    <input type="hidden" name="hidKintaiCheckKubunCnt" id="hidKintaiCheckKubunCnt"
           value="<?= h($kintaiCheckKubunCnt) ?>"/>
    <input type="hidden" name="hidKigyoName" id="hidKigyoName" value=""/>
</div>
<div class="criteria-none-tab-area">
    <div id="actionResetCriteria" class="reset-criteria-button text-button">
        <?= $this->AspitFood->resetIcon(); ?>入力リセット
    </div>
</div>
<div class="criteria-none-tab">
    <table id="criteriaTable" class="criteria-table">
        <?php if ($isAspit  or $shimeCancelEnabled ): ?>
            <tr>
                <td class="criteria-cell-label">
                    <label>処理区分</label>
                </td>
                <td>
                    <?php if (array_key_exists('shoriKubun', $searchFormData)): ?>
                        <?= $this->AspitFood->radio('shoriKubun', ['0' => '締処理', '1' => '締解除'], ['val' => $searchFormData['shoriKubun']]) ?>
                    <?php else: ?>
                        <?= $this->AspitFood->radio('shoriKubun', ['0' => '締処理', '1' => '締解除'], ['val' => '0']) ?>
                    <?php endif; ?>
                </td>
            </tr>
        <?php endif; ?>
        <tr>
            <td class="criteria-cell-label">
                <label>締年月</label>
            </td>
            <td>
                <?= $this->AspitFood->nengetsu('targetYm', $minYear, $maxYear, h($searchFormData['targetYm']), ['getsudo' => true]); ?>
            </td>
        </tr>
        <?php if ($fcFlg === "1"): ?>
            <?php if ($fcmode === FcMode::FC_SEE): ?>
                <tr>
                    <td class="criteria-cell-label">
                        <label>企業名(R)</label>
                    </td>
                    <td>
                        <?= $this->AspitFood->select('kigyoCode', [], ['class' => 'width-full', 'val' => '0']); ?>
                    </td>
                </tr>
            <?php else: ?>
                <tr>
                    <td class="criteria-cell-label">
                        <label>締単位</label>
                    </td>
                    <td>
                        <?php if (array_key_exists('shimeTani', $searchFormData)): ?>
                            <?= $this->AspitFood->radio('shimeTani', ['0' => '企業', '1' => '直営/FC'], ['val' => $searchFormData['shimeTani']]) ?>
                        <?php else: ?>
                            <?= $this->AspitFood->radio('shimeTani', ['0' => '企業', '1' => '直営/FC'], ['val' => '0']) ?>
                        <?php endif; ?>
                    </td>
                </tr>
                <tr>
                    <td class="criteria-cell-label">
                        <label>企業名(E)</label>
                    </td>
                    <td>
                        <?php if (array_key_exists('kigyoCode', $searchFormData)): ?>
                            <?= $this->AspitFood->select('kigyoCode', $kigyoInfo, ['class' => 'width-full', 'val' => $searchFormData['kigyoCode']]); ?>
                        <?php else: ?>
                            <?= $this->AspitFood->select('kigyoCode', $kigyoInfo, ['class' => 'width-full', 'val' => '0']); ?>
                        <?php endif; ?>
                    </td>
                </tr>
            <?php endif; ?>
        <?php endif; ?>
        <?php if ($kintaiCheckKubunCnt > 0): ?>
            <tr>
                <td class="criteria-cell-label">
                    <label>店舗情報</label>
                </td>
                <td>
                    <?php if (array_key_exists('tenpoInfo', $searchFormData)): ?>
                        <?= $this->AspitFood->radio('tenpoInfo', ['0' => '表示', '1' => '非表示'], ['val' => $searchFormData['tenpoInfo']]) ?>
                    <?php else: ?>
                        <?= $this->AspitFood->radio('tenpoInfo', ['0' => '表示', '1' => '非表示'], ['val' => '0']) ?>
                    <?php endif; ?>
                </td>
            </tr>
        <?php endif; ?>
        <?php if ($shimeCancelEnabled): ?>
            <tr>
                <td class="criteria-cell-label">
                    <label class="description">
                        従業員マスタ
                        <input type="hidden" class="id" value="description_jugyoinMaster">
                    </label>
                </td>
                <td>
                    <?php if (array_key_exists('jugyoinMaster', $searchFormData)): ?>
                        <?= $this->AspitFood->radio('jugyoinMaster', ['0' => '締解除時に戻す', '1' => '締解除時に戻さない'], ['val' => $searchFormData['jugyoinMaster']]) ?>
                    <?php else: ?>
                        <?= $this->AspitFood->radio('jugyoinMaster', ['0' => '締解除時に戻す', '1' => '締解除時に戻さない'], ['val' => '0']) ?>
                    <?php endif; ?>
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

<?php /*▼▼▼ 以降はメインコンテンツ部分 ▼▼▼*/ ?>
<div id="messageContainer" class="display-none">
    <div class="flexbox-center">
        <span id="messageText" class="notice-message"></span>
    </div>
</div>
<div id="resultContainer">
</div>
<?php $this->start('descriptions'); /*▼▼▼ 項目説明レイヤの開始 ▼▼▼*/ ?>
<div class="layer-description" id="description_jugyoinMaster">
    <div class="flexbox-space-between">
        <div class="title-main">「従業員マスタ」の説明</div>
        <div>
            <div class="layer-closer-description layer-close-button text-button">
                閉じる
            </div>
        </div>
    </div>
    <div class="description-text">
        ■締解除時に戻す
        <br>
        締解除を行った時点での従業員マスタの内容に戻ります。
        <br>
        ただし、バックアップデータが存在しない場合は現在の従業員マスタのままとなります。
        <br>
        ■締解除時に戻さない
        <br>
        締解除した際に戻った従業員マスタのままとなります。

    </div>
</div>
<?php $this->end(); /*▲▲▲ 項目説明レイヤの終了 ▲▲▲*/ ?>
