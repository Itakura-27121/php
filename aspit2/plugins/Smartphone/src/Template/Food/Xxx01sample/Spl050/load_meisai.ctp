<?php
//インポート
use App\Common\Enum\Food\ExistsFilter;
use App\Common\Item\PagingItem;
use App\View\AspitFoodView;

/**
 * 「サンプル画面(明細再表示)」のサンプル明細画面のCTPファイル（スマートフォン用）。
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
 * @version  Rev YY.M.D   No.nnn ＸＸＸＸＸ 新規作成 by ＸＸ
 */
//TODO: 各プログラムでは画面設計に合わせて実装してください。不要な場合はファイルごと削除してください。
?>

<?php if ($pagingData->total > 0): ?>
    <?= $this->AspitFood->formCreate(NULL, ['id' => 'meisaiForm', 'type' => 'post']); ?>
    <div id="buttonAreaContainer_loadMeisai">
        <div id="buttonArea_loadMeisai">
            <div id="loadMeisai_toggleOn" class="toggle-checkbox-button text-button base-color-button">全選択</div>
            <div id="loadMeisai_toggleOff" class="toggle-checkbox-button text-button base-color-button">全選択解除</div>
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

<?php endif; ?>
<input type="hidden" id="resultCode_loadMeisai" value="<?= h($resultCode) ?>"/>
