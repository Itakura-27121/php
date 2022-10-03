<?php
//インポート
use App\Common\Enum\Food\ExistsFilter;
use App\Common\Item\PagingItem;
use App\View\AspitFoodView;

/**
 * 「販売チャネル別利益管理」の明細画面のCTPファイル（スマートフォン用）。
 *
 * TODO: 無限スクロール対応が必要な場合は、load_meisai_for_append.ctp と load_meisai_included.ctp が必要です。
 * TODO: その場合は当面の所、サンプルの『Spl020』を参照してください。
 *
 * ・Viewクラス
 * @var AspitFoodView $this
 * ・コントローラーで設定したView変数
 * @var int           $resultCode
 * @var array         $requestData
 * @var PagingItem    $pagingData
 * @var array         $pageList
 * @var string        $pageCode
 * @var string        $kigyoName
 * @var array         $colList
 * @var array         $detailList
 * @version  Rev 22.8.26  No.293 販売チャネル別利益管理機能の作成について（s-1135） 新規作成 by 白水
 */
//TODO: 各プログラムでは画面設計に合わせて実装してください。不要な場合はファイルごと削除してください。
?>

    <?= $this->AspitFood->formCreate(NULL, ['id' => 'meisaiForm', 'type' => 'post']); ?>
    <div id="detailArea_loadMeisai">
        <?php foreach ($pageList as $key => $row): ?>
            <?php
            //TODO: 無限スクロール対応の場合、load_meisai_for_append.ctpと共通でinclude
            //TODO: 無限スクロール対応の場合以下の内容は、『include 'load_meisai_included.ctp';』
            ?>
            <table id="detailTable_loadMeisai_<?= h($key); ?>" class="denpyo-meisai-table border-table">
                <thead>
                <tr>
                    <td class="criteria-cell-label" colspan="2">
                        <div class="flexbox-space-between">
                        </div>
                    </td>
                </tr>
                </thead>
                <tbody>
                <tr>
                    <td class="criteria-cell-label">名称</td>
                    <td class="cell-plain">
                    </td>
                </tr>
                </tbody>
            </table>
        <?php endforeach; ?>
        <div id="loadingWait_loadMeisai" class="width-full flexbox-center display-none">
            <?= $this->AspitFood->loadingWaitIcon(); ?>
        </div>
        <div id="endBlock_loadMeisai" class="display-none">該当する明細情報を全て表示しました。</div>
    </div>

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
        $prefixList = ['code_', 'name_', 'kubun_', 'amount_', 'rate_', 'fileName_', 'deleteFlag_'];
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
    <input type="hidden" name="createDateTime" value="<?= $requestData['createDateTime'] ?>"/>
    <input type="hidden" name="limit" value="<?= $pagingData->limit ?>"/>
    <input type="hidden" name="page" value="<?= $pagingData->page ?>"/>
    <?= $this->AspitFood->formEnd(); ?>

<input type="hidden" id="resultCode_loadMeisai" value="<?= h($resultCode) ?>"/>
