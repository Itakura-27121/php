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
 * @var PagingItem    $pagingData
 * @var Array         $requestData
 * @var string        $workUserType
 * @var string       $checkedRecordFlg
 * @version  Rev 23.8.10  V2A9-98 食の安心情報サービス リニューアル 新規作成 by 村山
 */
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
        <?php if ($workUserType !== UserType::MAKER):?>
            <label class="cell_field cell-makerRegistered"></label>
            <span class="cell_span">：&nbsp;&nbsp; メーカー登録商品</span>
            <label class="cell_field cell-standard-ingredients"></label>
            <span class="cell_span">：&nbsp;&nbsp; 食品標準成分表登録商品</span>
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
                    <?php if ($workUserType !== UserType::MAKER):?>
                        <td class="shiiresakiShokuzaiCode">仕入先食材コード</td>
                        <td class="shiiresakiShokuzaiName">仕入先食材名称</td>
                    <?php endif;?>
                    <td class="makerName">メーカー名称</td>
                    <td class="shohinName">商品名</td>
                    <td class="makerPrivateCode">メーカープライベートコード</td>
                    <td class="commonShohinCode">共通商品コード</td>
                </tr>
            </thead>
            <tbody>

                <?php // 商品の種類ごとに背景色を変更するためのクラス ?>
                <?php $bgColor = ''; ?>
                <?php $firstRowNumber = ''; ?>
                <?php $lastRowNumber = ''; ?>
                <?php $count = 0; ?>
                <?php foreach ($pagingData->data as $key => $row): ?>
                    <?php switch ($workUserType):
                        case UserType::HONBU:
                        case UserType::TENPO:
                            if ($row['企業登録ﾌﾗｸﾞ'] === '1'):
                                // 自社登録商品かつ商品関連情報有り
                                $bgColor = 'jishaRegistered';
                            elseif ($row['企業登録ﾌﾗｸﾞ'] === '3'):
                                // 自社登録商品かつ商品関連情報無し
                                $bgColor = 'nonRelationShokuzai';
                            elseif ($row['企業登録ﾌﾗｸﾞ'] === '0' && $row['FDBFLG'] === '0'):
                                // 仕入先登録商品
                                $bgColor = 'shiiresakiRegistered';
                            elseif ($row['企業登録ﾌﾗｸﾞ'] === '2' && $row['FDBFLG'] === '1'):
                                // 食品標準成分表登録商品
                                $bgColor = 'standardIngredients';
                            else:
                                // メーカー登録商品
                                $bgColor = 'makerRegistered';
                            endif;
                            break;
                        case UserType::SHIIRE:
                            switch ($row['企業登録ﾌﾗｸﾞ']):
                            case '0': // 自社登録商品
                                $bgColor = 'jishaRegistered';
                                break;
                            case '2': // 食品標準成分表登録商品
                                $bgColor = 'standardIngredients';
                                break;
                            default: // メーカー登録商品
                                $bgColor = 'makerRegistered';
                                break;
                            endswitch;
                            break;
                        case UserType::MAKER:
                            // メーカー登録商品
                            $bgColor = 'makerRegistered';
                        endswitch; ?>
                <?php $isChecked = $row['最新確認日付更新ﾌﾗｸﾞ'] === '1';?>
                    <tr>
                        <td class="confirm <?= $bgColor; ?>">
                            <?php switch ($workUserType):
                                case UserType::HONBU:
                                case UserType::TENPO: ?>
                                    <?php if ($row['FDBFLG'] === '0' && $row['企業登録ﾌﾗｸﾞ'] === '1'):?>
                                        <?= $this->AspitFood->checkbox('checkConfirm[]', ['class' => 'confirmCheckBox', 'checked' => $isChecked, 'value' => $row['行番号']]); ?>
                                    <?php endif; ?>
                                    <?php break; ?>
                                <?php case UserType::SHIIRE: ?>
                                    <?php if ($row['FDBFLG'] === '0' && $row['企業登録ﾌﾗｸﾞ'] === '0'):?>
                                        <?= $this->AspitFood->checkbox('checkConfirm[]', ['class' => 'confirmCheckBox', 'checked' => $isChecked, 'value' => $row['行番号']]); ?>
                                    <?php endif; ?>
                                    <?php break; ?>
                                <?php case UserType::MAKER: ?>
                                    <?= $this->AspitFood->checkbox('checkConfirm[]', ['class' => 'confirmCheckBox', 'checked' => $isChecked, 'value' => $row['行番号']]); ?>
                            <?php endswitch; ?>
                            <input type="hidden" id="hidMakerCode_<?=h($key) ?>" class="makerCode" data-key="<?=$key?>" value="<?= h(($row['メーカーコード'])) ?>"/>
                        </td>
                        <td class="image <?= $bgColor; ?>">
                            <?php if ($row['画像ﾌｧｲﾙﾌﾗｸﾞ'] === '1'): ?>
                            <?php switch ($workUserType):
                                    case UserType::HONBU:
                                    case UserType::TENPO:?>
                                        <?php /* ▼▼▼ 企業ログオン時の画像読込ココから ▼▼▼ */?>
                                        <?php switch ($bgColor):
                                            case 'jishaRegistered': //自社登録商品かつ商品関連情報有り
                                            case 'nonRelationShokuzai': //自社登録商品かつ商品関連情報無し ?>
                                                <?= $this->AspitFood->fdbImageKigyo($row['商品情報業者CD'], $row['メーカーコード'], $row['メーカープライベートコード'], $row['共通商品コード'], 'G01', ['class' => 'imageContent'])?>
                                                <?php break;?>
                                            <?php case 'shiiresakiRegistered'://仕入先登録商品 ?>
                                                <?= $this->AspitFood->fdbImage($row['商品情報業者CD'], $row['メーカーコード'], $row['メーカープライベートコード'], $row['共通商品コード'], 'G01', ['class' => 'imageContent'])?>
                                                <?php break;?>
                                            <?php case 'standardIngredients'://食品標準成分表登録商品 ?>
                                            <?php case 'makerRegistered'://メーカー登録商品?>
                                                <?= $this->AspitFood->fdbImage('0', $row['メーカーコード'], $row['メーカープライベートコード'], $row['共通商品コード'], 'G01', ['class' => 'imageContent'])?>
                                                <?php break;?>
                                        <?php endswitch;?>
                                        <?php break;?>
                                        <?php /* ▲▲▲ 企業ログオン時の画像読込ココまで ▲▲▲ */?>
                                    <?php case UserType::SHIIRE:?>
                                        <?php /* ▼▼▼ 仕入先ログオン時の画像読込ココから ▼▼▼ */?>
                                        <?= $this->AspitFood->fdbImage(($bgColor === 'jishaRegistered') ? $row['商品情報業者CD'] : '0'
                                        , $row['メーカーコード'], $row['メーカープライベートコード'], $row['共通商品コード'], 'G01', ['class' => 'imageContent'])?>
                                        <?php break;?>
                                        <?php /* ▲▲▲ 仕入先ログオン時の画像読込ココまで ▲▲▲ */?>
                                    <?php case UserType::MAKER:?>
                                        <?php /* ▼▼▼ メーカーログオン時の画像読込ココから ▼▼▼ */?>
                                        <?= $this->AspitFood->fdbImage('0', $row['メーカーコード'], $row['メーカープライベートコード'], $row['共通商品コード'], 'G01', ['class' => 'imageContent'])?>
                                        <?php break;?>
                                        <?php /* ▲▲▲ メーカーログオン時の画像読込ココまで ▲▲▲ */?>
                                <?php endswitch;?>
                            <?php endif;?>
                        </td>
                        <?php if ($workUserType !== UserType::MAKER):?>
                            <td class="shiiresakiShokuzaiCode <?= $bgColor; ?>">
                                <span></span><?= h($row['業者食材CD'])?></span>
                                <input type="hidden" id="hidShiiresakiShokuzaiCode_<?=h($key) ?>" value="<?= h(($row['業者食材CD'])) ?>"/>
                            </td>
                            <td class="shiiresakiShokuzaiName <?= $bgColor; ?>">
                                <span><?= h($row['業者食材名称'])?></span>
                            </td>
                        <?php endif;?>
                        <td class="makerName <?= $bgColor; ?>">
                            <span><?= h($row['メーカー名'])?></span>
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
                        <?php if ($count === 0):?>
                            <?php $firstRowNumber = $row['行番号'];?>
                        <?php endif;?>
                        <?php $lastRowNumber = $row['行番号'];?>
                        <?php $count++; ?>
                    </tr>
                <?php endforeach; ?>
                <?= $this->AspitFood->hidden('firstRowNumber', ['val' => $firstRowNumber]); ?>
                <?= $this->AspitFood->hidden('lastRowNumber', ['val' => $lastRowNumber]); ?>
            </tbody>
        </table>
        <div class="display-none">
            <?php /*▼▼▼ 商品情報登録画面起動用の隠しパラメータ ▼▼▼*/ ?>
            <?php foreach ($pagingData->data as $key => $row): ?>
                <div id="link-parameter-<?= $key; ?>">
                    <?= $this->AspitFood->hidden('', ['class' => 'kigyoCode', 'value' =>
                        $workUserType === UserType::HONBU || UserType::TENPO ? $this->getAspitSession()->workComCode() : '']); ?>
                    <?php
                    switch ($workUserType) {
                        case UserType::SHIIRE:
                            $gyoshaCode = $this->getAspitSession()->workComCode();
                            break;
                        case UserType::MAKER:
                            $gyoshaCode = '0';
                            break;
                        default:
                            $gyoshaCode = '';
                    }
                    ?>
                    <?= $this->AspitFood->hidden('', ['class' => 'gyoshaCode', 'value' => $gyoshaCode]); ?>
                    <?= $this->AspitFood->hidden('', ['class' => 'makerCode', 'value' => $row['メーカーコード']]); ?>
                    <?= $this->AspitFood->hidden('', ['class' => 'makerPrivateCode', 'value' => $row['メーカープライベートコード']]); ?>
                    <?= $this->AspitFood->hidden('', ['class' => 'commonShohinCode', 'value' => $row['共通商品コード']]); ?>
                    <?= $this->AspitFood->hidden('', ['class' => 'hideQualityFlg', 'value' => $row['品質非公開ﾌﾗｸﾞ']]); ?>
                    <?= $this->AspitFood->hidden('', ['class' => 'hidePriceFlg', 'value' => $row['価格非公開ﾌﾗｸﾞ']]); ?>
                </div>
            <?php endforeach; ?>
        </div>
    </div>

    <?php /*▼▼▼ 検索時のパラメータ ▼▼▼*/ ?>

    <?php foreach ($requestData as $name => $value): ?>
        <input type="hidden" name="<?= h($name) ?>" value="<?= h($value) ?>"/>
    <?php endforeach; ?>

    <?php /*▲▲▲ 検索時のパラメータ ▲▲▲*/ ?>

    <input type="hidden" id="hidCheckedRecordFlg" value="<?= $checkedRecordFlg?>">

    <?= $this->AspitFood->hidden('detailCount', ['val' => count($pagingData->data)]); ?>
    <?= $this->AspitFood->formEnd(); ?>

    <div id="paginationArea_loadMeisai_footer" class="flexbox-space-between">
        <?= $this->AspitPaginator->create($pagingData, 'loadMeisaiUnder_', 'ページ内'); ?>
    </div>

    <div id="divSearchFrame2"></div>

<?php endif; ?>
<input type="hidden" id="resultCode_loadMeisai" value="<?= h($resultCode) ?>"/>

