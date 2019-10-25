<?php
//インポート
use App\Common\Item\PagingItem;
use App\View\AspitFoodView;

/**
 * 「仕入伝票一覧」の明細画面のCTPファイル（スマートフォン用）。
 *
 * ・Viewクラス
 * @var AspitFoodView $this
 * ・コントローラーで設定したView変数
 * @var int           $resultCode
 * @var array         $requestData
 * @var PagingItem    $pagingData
 * @var array         $settingList
 * @var array         $kingakuDisplay
 * @var string        $fcmode
 * @version Rev 19.4.5   No.18_015 軽減税率対応(s-57) 新規作成 by 白水
 * @version Rev 19.4.5   No.18_015 軽減税率対応(s-57) ロジック追加 by 村井
 */

?>

<?php if ($pagingData->total > 0): ?>
    <?= $this->AspitFood->formCreate(NULL, ['id' => 'meisaiForm', 'type' => 'post']); ?>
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
        $nameList = ['page', 'limit', 'aspitDummy', 'key', 'detailCount'];
        if (in_array($name, $nameList)) {
            return true;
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
    <input type="hidden" name="createDateTime" value="<?= $requestData['createDateTime'] ?>"/>
    <input type="hidden" name="fcmode" value="<?= $fcmode ?>"/>
    <input type="hidden" name="limit" value="<?= $pagingData->limit ?>"/>
    <input type="hidden" name="page" value="<?= $pagingData->page ?>"/>
    <input type="hidden" name="memoKubun" value="<?= $settingList['備考区分'] ?>"/>
    <input type="hidden" name="hacchuDocumentAndNouhinDocumentFlag" value="<?= $settingList['発注書兼納品書No表示可否'] ?>"/>
    <input type="hidden" name="display_taxIncluded" value="<?= $kingakuDisplay['税込'] ? '1' : '0'; ?>"/>
    <input type="hidden" name="display_uchizeiIncluded" value="<?= $kingakuDisplay['内税込'] ? '1' : '0'; ?>"/>
    <input type="hidden" name="display_taxExcluded" value="<?= $kingakuDisplay['税抜'] ? '1' : '0'; ?>"/>
    <?= $this->AspitFood->formEnd(); ?>
<?php endif; ?>
<input type="hidden" id="resultCode_loadMeisai" value="<?= h($resultCode) ?>"/>

