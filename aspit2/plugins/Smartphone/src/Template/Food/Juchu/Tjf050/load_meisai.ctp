<?php
//インポート
use App\Common\Item\PagingItem;
use App\View\AspitFoodView;

/**
 * 「出荷確定一覧」の明細画面のCTPファイル（スマートフォン用）。
 *
 * ・Viewクラス
 * @var AspitFoodView $this
 * ・コントローラーで設定したView変数
 * @var int           $resultCode
 * @var array         $requestData
 * @var PagingItem    $pagingData
 * @version Rev 19.3.19  No.18_015 軽減税率対応(s-57) 新規作成 by 川村
 */
?>

<?php if ($pagingData->total > 0): ?>
    <div class="flexbox-flex-end">
        <div id="commandGotoTjf060UriageDenpyo" class="text-button menu-button">
            売上伝票<br/>登録
        </div>
        <div id="commandGotoTjf060HenpinDenpyo" class="text-button menu-button">
            返品伝票<br/>登録
        </div>

    </div>
    <div id="descriptionArea_loadMeisai">
        <div>
            <div class="denpyo-sample henpin"></div>
            <span class="denpyo-description">企業にて起票された伝票です</span>
        </div>
        <?php if ($requestData['existHacchuKubun']): ?>
            <div>
                <div class="denpyo-sample">★</div>
                <span class="denpyo-description">通常締後の追加発注の伝票です</span>
            </div>
        <?php endif; ?>
    </div>
    <?= $this->AspitFood->formCreate(NULL, ['id' => 'meisaiForm', 'type' => 'post']); ?>
    <div id="buttonAreaContainer_loadMeisai">
        <div id="buttonArea_loadMeisai">
            <div id="loadMeisai_toggleOn" class="toggle-checkbox-button text-button">全選択</div>
            <div id="loadMeisai_toggleOff" class="toggle-checkbox-button text-button">全選択解除</div>
        </div>
    </div>
    <div id="detailArea_loadMeisai">
        <?php foreach ($pagingData->data as $key => $row): ?>
            <?php
            //load_meisai_for_append.ctpと共通でinclude
            include 'load_meisai_included.ctp';
            ?>
        <?php endforeach; ?>
        <div id="loadingWait_loadMeisai" class="width-full flexbox-center display-none">
            <?= $this->AspitFood->loadingWaitIcon(); ?>
        </div>
        <div id="endBlock_loadMeisai" class="display-none">該当する明細情報を全て表示しました。</div>
    </div>
    <div id="dummyBottom_loadMeisai"></div>
    <?php /*▼▼▼ 検索時のパラメータ ▼▼▼*/ ?>
    <?php
    /**
     * meisaiFormに含まれる名称かどうか判定
     *
     * @param string $name 名称
     * @return bool meisaiFormに含まれる名称の場合true
     */
    $includeFormName = function (string $name) {
        $nameList = ['page', 'limit', 'aspitDummy', 'detailCount'];
        if (in_array($name, $nameList)) {
            return true;
        }
        $prefixList = ['kigyoCode_', 'kigyoDenpyoNo_', 'masterTankaReflect_'];
        foreach ($prefixList as $prefix) {
            if (strpos($name, $prefix) === 0) {
                return true;
            }
        }
        return false;
    };
    ?>
    <?php foreach ($requestData as $name => $value): ?>
        <?php if (!$includeFormName($name)): ?>
            <input type="hidden" name="<?= h($name) ?>" value="<?= h($value) ?>"/>
        <?php endif; ?>
    <?php endforeach; ?>
    <?php /*▲▲▲ 検索時のパラメータ ▲▲▲*/ ?>

    <?= $this->AspitFood->hidden('detailCount', ['val' => count($pagingData->data)]); ?>
    <?= $this->AspitFood->formEnd(); ?>
    <?= $this->AspitFood->formCreate(NULL, ['id' => 'scrollForm', 'type' => 'post']); ?>
    <input type="hidden" name="createDateTime" value="<?= $requestData['createDateTime']; ?>"/>
    <input type="hidden" name="limit" value="<?= $pagingData->limit ?>"/>
    <input type="hidden" name="page" value="<?= $pagingData->page ?>"/>
    <input type="hidden" name="existHacchuKubun" value="<?= $requestData['existHacchuKubun']; ?>"/>
    <input type="hidden" name="replaceNouhinDate" value="<?= $requestData['replaceNouhinDate']; ?>"/>
    <input type="hidden" name="display_taxExcluded" value="<?= $requestData['display_taxExcluded']; ?>"/>
    <input type="hidden" name="display_uchizeiIncluded" value="<?= $requestData['display_uchizeiIncluded']; ?>"/>
    <input type="hidden" name="display_taxIncluded" value="<?= $requestData['display_taxIncluded']; ?>"/>
    <input type="hidden" name="existExpectEigyosho" value="<?= $requestData['existExpectEigyosho']; ?>"/>
    <input type="hidden" name="existSummaryKubun" value="<?= $requestData['existSummaryKubun']; ?>"/>
    <input type="hidden" name="existUseSoftMerit" value="<?= $requestData['existUseSoftMerit']; ?>"/>
    <input type="hidden" name="existPickingDate" value="<?= $requestData['existPickingDate']; ?>"/>
    <input type="hidden" name="existRemarksKubun" value="<?= $requestData['existRemarksKubun']; ?>"/>
    <?= $this->AspitFood->formEnd(); ?>
<?php endif; ?>
<input type="hidden" id="resultCode_loadMeisai" value="<?= h($resultCode) ?>"/>

