<?php
//インポート
use App\Common\Enum\UserType;
use App\Common\Item\PagingItem;
use App\View\AspitFoodView;

/**
 * 「商品データ照会」のサンプル明細画面のCTPファイル。
 *
 * ・Viewクラス
 * @var AspitFoodView $this
 * @var $bsColor
 * ・コントローラーで設定したView変数
 * @var int           $resultCode
 * @var array         $requestData
 * @var PagingItem    $pagingData
 * @var string        $workUserType
 * @version  Rev 23.8.10  V2A9-98 食の安心情報サービス リニューアル 新規作成 by 村山
 */
//TODO: 各プログラムでは画面設計に合わせて実装してください。不要な場合はファイルごと削除してください。
?>

<?php if ($pagingData->total > 0): ?>
    <?= $this->AspitFood->formCreate(NULL, ['id' => 'meisaiForm', 'type' => 'post']); ?>

    <div id="divSearchFrame">
        <?php if ($workUserType === UserType::HONBU || $workUserType === UserType::TENPO
        || $workUserType === UserType::SHIIRE):?>
            <label class="cell_field cell-jishaRegistered"></label>
            <span class="cell_span">：&nbsp;&nbsp; 自社登録商品</span>
        <?php endif; ?>
        <?php if ($workUserType === UserType::HONBU || $workUserType === UserType::TENPO):?>
            <label class="cell_field cell-shiiresakiRegistered"></label>
            <span class="cell_span">：&nbsp;&nbsp; 仕入先登録商品</span>
        <?php endif; ?>
        <label class="cell_field cell-makerRegistered"></label>
        <span class="cell_span">：&nbsp;&nbsp; メーカー登録商品</span>
        <?php if ($workUserType !== UserType::MAKER):?>
            <label class="cell_field cell-nonRelation"></label>
            <span class="cell_span">：&nbsp;&nbsp; 商品情報データ無し</span>
        <?php endif; ?>
    </div>

    <div id="paginationArea_loadMeisai" class="flexbox-space-between paginationArea">
        <?= $this->AspitPaginator->create($pagingData, 'loadMeisai_', 'ページ内'); ?>
    </div>
    <div id="detailArea_loadMeisai">
        <table id="detailTable_loadMeisai" class="detail-table">
            <thead>
                <tr>
                    <td class="confirm">確認</td>
                    <td class="image">画像</td>
                    <td class="shiiresakiShokuzaiCode">仕入先食材コード</td>
                    <td class="shiiresakiShokuzaiName">仕入先食材名称</td>
                    <td class="makerName">メーカー名称</td>
                    <td class="shohinName">商品名</td>
                    <td class="makerPrivateCode">メーカープライベートコード</td>
                    <td class="commonShohinCode">共通商品コード</td>
                </tr>
            </thead>
            <tbody>

                <?php // 商品の種類ごとに背景色を変更するためのクラス ?>
                <?php $bgColor = ''; ?>
                <?php foreach ($pagingData->data as $key => $row): ?>
                    <?php switch ($workUserType):
                        case UserType::HONBU:
                        case UserType::TENPO:
                            if ($row['企業登録ﾌﾗｸﾞ'] === '1'):
                                $bgColor = 'jishaRegistered';
                            elseif ($row['企業登録ﾌﾗｸﾞ'] === '3'):
                                $bgColor = 'nonRelationShokuzai';
                            elseif ($row['企業登録ﾌﾗｸﾞ'] === '0' && $row['FDBFLG'] === '0'):
                                $bgColor = 'shiiresakiRegistered';
                            else:
                                $bgColor = 'makerRegistered';
                            endif;
                            break;
                        case UserType::SHIIRE:
                            if ($row['企業登録ﾌﾗｸﾞ'] === '0'):
                                $bgColor = 'jishaRegistered';
                            else:
                                $bgColor = 'makerRegistered';
                            endif;
                            break;
                        case UserType::MAKER:
                            $bgColor = 'makerRegistered';
                        endswitch; ?>
                <?php if ($row['確認日付更新ﾌﾗｸﾞ'] === '1'):
                    $isChecked = true;
                else:
                    $isChecked = false;
                endif; ?>
                    <tr>
                        <td class="confirm <?= $bgColor; ?>">
                            <?php switch ($workUserType):
                                case UserType::HONBU:
                                case UserType::TENPO: ?>
                                    <?php if ($row['FDBFLG'] === '0' && $row['企業登録ﾌﾗｸﾞ'] === '1'):?>
                                        <?= $this->AspitFood->checkbox('checkConfirm_' . $key, ['class' => 'confirmCheckBox', 'checked' => $isChecked]); ?>
                                    <?php endif; ?>
                                    <?php break; ?>
                                <?php case UserType::SHIIRE: ?>
                                    <?php if ($row['FDBFLG'] === '0' && $row['企業登録ﾌﾗｸﾞ'] === '0'):?>
                                        <?= $this->AspitFood->checkbox('checkConfirm_' . $key, ['class' => 'confirmCheckBox', 'checked' => $isChecked]); ?>
                                    <?php endif; ?>
                                    <?php break; ?>
                                <?php case UserType::MAKER: ?>
                                    <?= $this->AspitFood->checkbox('checkConfirm_' . $key, ['class' => 'confirmCheckBox', 'checked' => $isChecked]); ?>
                            <?php endswitch; ?>
                            <input type="hidden" id="hidMakerCode_<?=h($key) ?>" class="makerCode" data-key="<?=$key?>" value="<?= h(($row['メーカーコード'])) ?>"/>
                        </td>
                        <td class="image <?= $bgColor; ?>">
                            <?php if ($row['画像ﾌｧｲﾙﾌﾗｸﾞ'] === '1'): ?>
                                <p><img src=".jpg"></p>
                            <?php endif; ?>
                        </td>
                        <td class="shiiresakiShokuzaiCode <?= $bgColor; ?>">
                            <span data-key="<?=$key?>"><?= h($row['業者食材CD'])?></span>
                            <input type="hidden" id="hidShiiresakiShokuzaiCode_<?=h($key) ?>" value="<?= h(($row['業者食材CD'])) ?>"/>
                        </td>
                        <td class="shiiresakiShokuzaiName <?= $bgColor; ?>">
                            <span data-key="<?=$key?>"><?= h($row['業者食材名称'])?></span>
                        </td>
                        <td class="makerName <?= $bgColor; ?>">
                            <span data-key="<?=$key?>"><?= h($row['メーカー名'])?></span>
                        </td>
                        <td class="shohinName <?= $bgColor; ?>">
                            <span class="<?= $row['企業登録ﾌﾗｸﾞ'] !== '3' ? 'link-text': ''; ?>" data-key="<?=$key?>"><?= h($row['商品名'])?></span>
                        </td>
                        <td class="makerPrivateCode <?= $bgColor; ?>">
                            <span class="<?= $row['企業登録ﾌﾗｸﾞ'] !== '3' ? 'link-text': ''; ?>" data-key="<?=$key?>"><?= h($row['メーカープライベートコード'])?></span>
                            <input type="hidden" id="hidMakerPrivateCode_<?=h($key) ?>" class="makerPrivateCode" data-key="<?=$key?>" value="<?= h(($row['メーカープライベートコード'])) ?>"/>
                        </td>
                        <td class="commonShohinCode <?= $bgColor; ?>">
                            <span class="<?= $row['企業登録ﾌﾗｸﾞ'] !== '3' ? 'link-text': ''; ?>" data-key="<?=$key?>"><?= h($row['共通商品コード'])?></span>
                            <input type="hidden" id="hidCommonShohinCode_<?=h($key) ?>" class="commonShohinCode" data-key="<?=$key?>" value="<?= h(($row['共通商品コード'])) ?>"/>
                        </td>
                    </tr>
                <?php endforeach; ?>
            </tbody>
        </table>
    </div>
    <div id="paginationArea_loadMeisai_bottom" class="flexbox-space-between paginationArea">
        <?= $this->AspitPaginator->create($pagingData, 'loadMeisai_bottom_', 'ページ内'); ?>
    </div>

    <div id="divSearchFrame2"></div>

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
<?php endif; ?>
<input type="hidden" id="resultCode_loadMeisai" value="<?= h($resultCode) ?>"/>

