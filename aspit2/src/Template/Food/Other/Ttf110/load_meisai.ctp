<?php
//インポート
use App\Common\Item\PagingItem;
use App\View\AspitFoodView;

/**
 * 「得意先特別条件承認・確認画面」の明細画面のCTPファイル。
 *
 * ・Viewクラス
 * @var AspitFoodView $this
 * ・コントローラーで設定したView変数
 * @var int           $resultCode
 * @var array         $requestData
 * @var PagingItem    $pagingData
 * @version  Rev 25.5.19  V2A9-415 得意先特別条件設定を利用したリベート管理機能開発（s-1179） 新規作成 by 山下
 */
//TODO: 各プログラムでは画面設計に合わせて実装してください。不要な場合はファイルごと削除してください。
?>

<?php if ($pagingData->total > 0): ?>
    <?= $this->AspitFood->formCreate(NULL, ['id' => 'meisaiForm', 'type' => 'post']); ?>
    <div class="cell-background-color">
        <div>
            <span class="background-color-blue"></span>：&nbsp;&nbsp; 上段に企業が設定した内容、下段に仕入先が設定した内容が表示されます
        </div>
        <div>
            <span class="background-color-red"></span>：&nbsp;&nbsp; 企業と仕入先で内容が異なる場合、背景色が変わります
        </div>
        <div>
            ※状態 = 「未確認」は、当画面の一覧に表示されたタイミングで、状態が「確認中」へ遷移します。
        </div>
    </div>
    <div id="checkButtonArea_loadMeisai" class="flexbox-flex-start">
        <?= $this->AspitPaginator->toggle_checkbox_on('ページ内', 'loadMeisai_'); ?>
        <?= $this->AspitPaginator->toggle_checkbox_off('ページ内', 'loadMeisai_'); ?>

        <div id="bulkSetAnswer" style="display: flex; align-items: center;">
            回答区分一括設定
            <?php //TODO:controllerに記載。後で消す
            $answerType = [
                0 => '',
                1 => '否認',
                2 => '承認',
                3 => '変更',
            ]
            ?>
            <?= $this->AspitFood->select('bulkSetAnswerType', $answerType) ?>
            <div id="loadMeisai_bulkSetAnswerTypeBtn" class="pagination-button text-button">ページ内一括設定</div>
        </div>
    </div>
    <div id="paginationArea_loadMeisai" class="flexbox-space-between width-full">
        <?= $this->AspitPaginator->create($pagingData, 'loadMeisai_'); ?>
    </div>
    <div id="detailArea_loadMeisai">
        <table id="detailTable_loadMeisai" class="detail-table">
            <thead>
            <tr>
                <?php
                //TODO: 画面内容が確定したら作成
                ?>
                <td class="answer-type-select" rowspan="1">回答区分<br>一括設定</td>
                <td class="application-no" colspan="2">申請No</td>
                <td class="regular-client-name" colspan="4">得意先名</td>
                <td class="product-name" colspan="4">商品名</td>
                <td class="kigyo-name">企業名</td>
            </tr>
            </thead>
            <tbody>
            <?php foreach ($pagingData->data as $key => $row): ?>
                <tr>
                    <td class="answer-type-select">
                        <?= $this->AspitFood->checkbox('answerTypeSelect_' . $key, ['checked' => $row['回答区分'], 'class' => 'answer-type-select']); ?>
                    </td>
                    <td class="application-no" colspan="2">
                        <span class="show-layer-detail link-text" data-application-no="<?= h($row['申請No']); ?>"
                              data-sub-no="<?= h($row['枝番']); ?>">
                            <?= $row['申請No'] ?>
                        </span>
                    </td>
                    <td class="regular-client-name" colspan="4">
                        <?= $row['得意先名'] ?>
                    </td>
                    <td class="product-name" colspan="4">
                        <?= $row['商品名'] ?>
                    </td>
                    <td class="kigyo-name">
                        <?= $row['企業名'] ?>
                    </td>
                </tr>
            <?php endforeach; ?>
            </tbody>
        </table>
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
        $prefixList = ['answerType_'];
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
    <div id="paginationArea_loadMeisai_bottom" class="flexbox-space-between width-full">
        <?= $this->AspitPaginator->create($pagingData, 'loadMeisai_bottom_'); ?>
    </div>
<?php endif; ?>
<input type="hidden" id="resultCode_loadMeisai" value="<?= h($resultCode) ?>"/>

