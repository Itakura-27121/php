<?php
//インポート
use App\Common\Enum\UserType;
use App\Common\Item\PagingItem;
use App\Controller\Food\Safety\Fmf050Controller;
use App\Controller\Food\Safety\Item\Fmf020Define;
use App\View\AspitFoodView;

/**
 * 「商品データ照会」のサンプル明細画面のCTPファイル。
 *
 * ・Viewクラス
 * @var AspitFoodView $this
 * ・コントローラーで設定したView変数
 * @var int           $resultCode
 * @var PagingItem    $pagingData
 * @var Array         $requestData
 * @var Array         $relationMakerList
 * @var string        $checkedRecordFlg
 * @var string        $isUseShonin
 * @version  Rev 23.8.10  V2A9-98 食の安心情報サービス リニューアル 新規作成 by 村山
 * @version  Rev 25.3.14  V2A9-1156 食の安心情報サービス機能拡張の件（s-1371） by 鈴木隆士
 */
?>
<?php $workUserType = $this->getAspitSession()->workUserType(); ?>

<?php if ($pagingData->total > 0): ?>
    <?= $this->AspitFood->formCreate(NULL, ['id' => 'meisaiForm', 'type' => 'post']); ?>

    <div id="divSearchFrame">
        <?php if ($workUserType === UserType::HONBU || $workUserType === UserType::TENPO):?>
            <label class="cell_field cell-jishaRegistered"></label>
            <span class="cell_span">：&nbsp;&nbsp; 自社登録商品</span>
        <?php endif; ?>
        <?php if ($workUserType === UserType::SHIIRE):?>
            <label class="cell_field cell-shiiresakiRegistered"></label>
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
        <?php endif; ?>
        <?php if ($workUserType === UserType::HONBU || $workUserType === UserType::TENPO):?>
            <label class="cell_field cell-nonRelation"></label>
            <span class="cell_span">：&nbsp;&nbsp; 商品情報データ無し</span>
        <?php endif; ?>
        <?php if ($workUserType === UserType::SHIIRE && $requestData['referenceTarget'] === '2'):?>
            <label class="cell_field cell-jishaRegistered"></label>
            <span class="cell_span">：&nbsp;&nbsp; 自社管理食材</span>
        <?php endif; ?>
    </div>

    <div id="paginationArea_loadMeisai" class="flexbox-space-between paginationArea">
        <?= $this->AspitPaginator->create($pagingData, 'loadMeisai_', 'ページ内'); ?>
    </div>
    <div id="detailArea_loadMeisai">
        <table id="detailTable_loadMeisai" class="detail-table">

            <?php //承認ステータス列の表示判断
            $isApprovalStatusDisplay = false;
            if ($isUseShonin && ($requestData['referenceTarget'] === '0' || $requestData['relationShohinKbn'] !== '1')):
                foreach ($pagingData->data as $row):
                    if ($row['FDBFLG'] === '1' || $row['企業登録ﾌﾗｸﾞ'] !== '3'):
                        $isApprovalStatusDisplay = true;
                        break;
                    endif;
                endforeach;
            endif;
            ?>

            <thead>
                <tr>
                    <td class="confirm">確認</td>
                    <td class="image">画像</td>
                    <?php if ($workUserType !== UserType::MAKER):?>
                        <td class="shiiresakiShokuzaiCode">
                            <?= h($requestData['referenceTarget'] !== '2' ? '仕入先食材コード' : '自社管理食材コード') ?>
                        </td>
                        <td class="shiiresakiShokuzaiName">
                            <?= h($requestData['referenceTarget'] !== '2' ? '仕入先食材名称' : '自社管理食材名称') ?>
                        </td>
                    <?php endif;?>
                    <td class="makerName">メーカー名称</td>
                    <td class="shohinName">商品名</td>
                    <td class="makerPrivateCode">メーカープライベートコード</td>
                    <td class="commonShohinCode">共通商品コード</td>
                    <?php if ($isApprovalStatusDisplay): ?>
                        <td class="approvalStatus">承認ステータス</td>
                    <?php endif; ?>
                    <td class="unpublishDate">
                        <?php /*
                        <span class="description">
                            <?php if ($workUserType === UserType::MAKER) echo "企業仕入先<br>"; ?>非公開予定日
                            <input type="hidden" class="id" value="description_unpublishDate">
                        </span>
                        */ ?>
                        <label id="id_description_unpublishDate" class="description">
                            <?php if ($workUserType === UserType::MAKER) echo "企業仕入先<br>"; ?>非公開予定日
                            <?= $this->AspitFood->hidden('', ['class' => 'id', 'val' => 'description_unpublishDate']); ?>
                            <?php /* ↑は押下時に表示する項目説明レイヤのIDを指定します */ ?>
                        </label>
                    </td>
                </tr>
            </thead>
            <tbody>
                <?php // 商品の種類ごとに背景色を変更するためのクラス ?>
                <?php $bgColor = ''; ?>
                <?php foreach ($pagingData->data as $key => $row): ?>
                    <?php
                    if ($row['FDBFLG'] === '1'):
                        if ($row['企業登録ﾌﾗｸﾞ'] === '2'):
                            $bgColor = 'standardIngredients';
                        else:
                            $bgColor = 'makerRegistered';
                        endif;
                    elseif ($row['企業登録ﾌﾗｸﾞ'] === '1'):
                        $bgColor = 'jishaRegistered';
                    elseif ($row['企業登録ﾌﾗｸﾞ'] === '2'):
                        $bgColor = 'standardIngredients';
                    elseif ($row['企業登録ﾌﾗｸﾞ'] === '3'):
                        if ($workUserType === UserType::SHIIRE):
                            $bgColor = 'jishaRegistered';
                        else:
                            $bgColor = 'nonRelationShokuzai';
                        endif;
                    else:
                        $bgColor = 'shiiresakiRegistered';
                    endif; ?>
                <?php $isChecked = $row['最新確認日付更新ﾌﾗｸﾞ'] === '1';?>
                    <tr>
                        <td class="confirm <?=h($bgColor)?>">
                            <?php switch ($workUserType):
                                case UserType::HONBU:
                                case UserType::TENPO: ?>
                                    <?php if ($bgColor === 'jishaRegistered'):?>
                                        <?= $this->AspitFood->checkbox('checkConfirm[]', ['class' => 'confirmCheckBox', 'checked' => $isChecked, 'value' => h($row['行番号'])]); ?>
                                    <?php endif; ?>
                                    <?php break; ?>
                                <?php case UserType::SHIIRE: ?>
                                    <?php if ($bgColor === 'shiiresakiRegistered' || $row['関連ﾒｰｶｰ商品ﾌﾗｸﾞ'] === '1'):?>
                                        <?= $this->AspitFood->checkbox('checkConfirm[]', ['class' => 'confirmCheckBox', 'checked' => $isChecked, 'value' => h($row['行番号'])]); ?>
                                    <?php endif; ?>
                                    <?php break; ?>
                                <?php case UserType::MAKER: ?>
                                    <?= $this->AspitFood->checkbox('checkConfirm[]', ['class' => 'confirmCheckBox', 'checked' => $isChecked, 'value' => h($row['行番号'])]); ?>
                            <?php endswitch; ?>
                            <input type="hidden" id="hidMakerCode_<?=h($key)?>" class="makerCode" data-key="<?=h($key)?>" value="<?= h(($row['メーカーコード'])) ?>"/>
                        </td>
                        <td class="image <?=h($bgColor)?>">
                            <?php if ($row['画像ﾌｧｲﾙﾌﾗｸﾞ'] === '1'): ?>
                            <?php switch ($workUserType):
                                    case UserType::HONBU:
                                    case UserType::TENPO:?>
                                        <?php /* ▼▼▼ 企業ログオン時の画像読込ココから ▼▼▼ */?>
                                        <?php switch ($bgColor):
                                            case 'jishaRegistered': //自社登録商品かつ商品関連情報有り
                                            case 'nonRelationShokuzai': //自社登録商品かつ商品関連情報無し ?>
                                                <?= $this->AspitFood->fdbImageKigyo($row['商品情報業者CD'], $row['メーカーコード'], $row['メーカープライベートコード'], $row['共通商品コード'], 'G01','', ['class' => 'imageContent'])?>
                                                <?php break;?>
                                            <?php case 'shiiresakiRegistered'://仕入先登録商品 ?>
                                                <?= $this->AspitFood->fdbImage($row['商品情報業者CD'], $row['メーカーコード'], $row['メーカープライベートコード'], $row['共通商品コード'], 'G01','', ['class' => 'imageContent'])?>
                                                <?php break;?>
                                            <?php case 'standardIngredients'://食品標準成分表登録商品 ?>
                                            <?php case 'makerRegistered'://メーカー登録商品?>
                                                <?= $this->AspitFood->fdbImage('0', $row['メーカーコード'], $row['メーカープライベートコード'], $row['共通商品コード'], 'G01','', ['class' => 'imageContent'])?>
                                                <?php break;?>
                                        <?php endswitch;?>
                                        <?php break;?>
                                        <?php /* ▲▲▲ 企業ログオン時の画像読込ココまで ▲▲▲ */?>
                                    <?php case UserType::SHIIRE:?>
                                        <?php /* ▼▼▼ 仕入先ログオン時の画像読込ココから ▼▼▼ */?>
                                        <?php if ($bgColor !== 'jishaRegistered'): ?>
                                            <?= $this->AspitFood->fdbImage(($bgColor === 'shiiresakiRegistered') ? $row['商品情報業者CD'] : '0'
                                            , $row['メーカーコード'], $row['メーカープライベートコード'], $row['共通商品コード'], 'G01', '', ['class' => 'imageContent'])?>
                                        <?php endif; ?>
                                        <?php break;?>
                                        <?php /* ▲▲▲ 仕入先ログオン時の画像読込ココまで ▲▲▲ */?>
                                    <?php case UserType::MAKER:?>
                                        <?php /* ▼▼▼ メーカーログオン時の画像読込ココから ▼▼▼ */?>
                                        <?= $this->AspitFood->fdbImage('0', $row['メーカーコード'], $row['メーカープライベートコード'], $row['共通商品コード'], 'G01','', ['class' => 'imageContent'])?>
                                        <?php break;?>
                                        <?php /* ▲▲▲ メーカーログオン時の画像読込ココまで ▲▲▲ */?>
                                <?php endswitch;?>
                            <?php endif;?>
                        </td>
                        <?php if ($workUserType !== UserType::MAKER):?>
                            <td class="shiiresakiShokuzaiCode <?=h($bgColor)?>">
                                <span><?= h($row['業者食材CD'])?></span>
                                <input type="hidden" id="hidShiiresakiShokuzaiCode_<?=h($key)?>" value="<?= h(($row['業者食材CD'])) ?>"/>
                            </td>
                            <td class="shiiresakiShokuzaiName <?=h($bgColor)?>">
                                <span><?= h($row['業者食材名称'])?></span>
                            </td>
                        <?php endif;?>
                        <td class="makerName <?=h($bgColor)?>">
                            <span><?= h($row['メーカー名'])?></span>
                        </td>
                        <td class="shohinName <?=h($bgColor)?>">
                            <span class="<?=h($row['企業登録ﾌﾗｸﾞ'] !== '3' ? 'link-text': '')?>" data-key="<?=h($key)?>"><?= h($row['商品名'])?></span>
                        </td>
                        <td class="makerPrivateCode <?=h($bgColor)?>">
                            <span class="<?=h($row['企業登録ﾌﾗｸﾞ'] !== '3' ? 'link-text': '')?>" data-key="<?=h($key)?>"><?= h($row['メーカープライベートコード'])?></span>
                            <input type="hidden" id="hidMakerPrivateCode_<?=h($key)?>" class="makerPrivateCode" data-key="<?=h($key)?>" value="<?= h(($row['メーカープライベートコード'])) ?>"/>
                        </td>
                        <td class="commonShohinCode <?=h($bgColor)?>">
                            <span class="<?=h($row['企業登録ﾌﾗｸﾞ'] !== '3' ? 'link-text': '')?>" data-key="<?=h($key)?>"><?= h($row['共通商品コード'])?></span>
                            <input type="hidden" id="hidCommonShohinCode_<?=h($key)?>" class="commonShohinCode" data-key="<?=h($key)?>" value="<?= h(($row['共通商品コード'])) ?>"/>
                        </td>
                        <?php if ($isApprovalStatusDisplay): ?>
                            <td class="approvalStatus <?=h($bgColor)?>">
                                <?= h(Fmf050Controller::getApprovalStatus($row['承認ステータス'])) ?>
                            </td>
                        <?php endif; ?>
                        <td class="unpublishDate <?= h($bgColor) ?>">
                            <span class="" data-key="<?= h($key) ?>"><?= h($row['非公開予定日']) ?></span>
                            <input type="hidden" id="hidUnpublishDate_<?= h($key) ?>" class="unpublishDate" data-key="<?= h($key) ?>"
                                   value="<?= h($row['非公開予定日']) ?>"/>
                        </td>
                    </tr>
                <?php endforeach; ?>
            </tbody>
        </table>
        <div class="display-none">
            <?php /*▼▼▼ 商品情報登録画面起動用の隠しパラメータ ▼▼▼*/ ?>
            <?php foreach ($pagingData->data as $key => $row): ?>
                <div id="link-parameter-<?=h($key)?>">
                    <?= $this->AspitFood->hidden('', ['class' => 'kigyoCode', 'value' => h($this->getAspitSession()->workComCode())]); ?>
                    <?= $this->AspitFood->hidden('', ['class' => 'gyoshaCode', 'value' => h($row['商品情報業者CD'])]); ?>
                    <?= $this->AspitFood->hidden('', ['class' => 'shiiresakiCode', 'value' => h($row['業者CD'])]); ?>
                    <?= $this->AspitFood->hidden('', ['class' => 'makerCode', 'value' => h($row['メーカーコード'])]); ?>
                    <?= $this->AspitFood->hidden('', ['class' => 'makerPrivateCode', 'value' => h($row['メーカープライベートコード'])]); ?>
                    <?= $this->AspitFood->hidden('', ['class' => 'commonShohinCode', 'value' => h($row['共通商品コード'])]); ?>
                    <?= $this->AspitFood->hidden('', ['class' => 'hideQualityFlg', 'value' => h($row['品質非公開ﾌﾗｸﾞ'])]); ?>
                    <?= $this->AspitFood->hidden('', ['class' => 'hidePriceFlg', 'value' => h($row['価格非公開ﾌﾗｸﾞ'])]); ?>
                    <?php
                    // 遷移モード
                    $shohinTransitionMode = Fmf020Define::MODE_REFER;
                    // 「_企業」のテーブル判定用フラグ
                    $kigyoTableFlg = "0";
                    switch ($workUserType):
                        case UserType::HONBU:
                            if ($row['FDBFLG'] === '0' && $row['企業登録ﾌﾗｸﾞ'] === '1'):
                                $shohinTransitionMode = Fmf020Define::MODE_NORMAL;
                                $kigyoTableFlg = "1";
                            endif;
                            break;
                        case UserType::TENPO:
                            // 店舗ログオンの場合は更新モードにならない
                            if ($row['FDBFLG'] === '0' && $row['企業登録ﾌﾗｸﾞ'] === '1'):
                                $kigyoTableFlg = "1";
                            endif;
                            break;
                        case UserType::SHIIRE:
                            // 自社登録商品 or 関連付いたメーカーの商品は更新モードとなる
                            if (($row['FDBFLG'] === '0' && $row['企業登録ﾌﾗｸﾞ'] === '0') || $row['関連ﾒｰｶｰ商品ﾌﾗｸﾞ'] === '1'):
                                $shohinTransitionMode = Fmf020Define::MODE_NORMAL;
                            endif;
                            break;
                        case UserType::MAKER:
                            $shohinTransitionMode = Fmf020Define::MODE_NORMAL;
                            break;
                    endswitch;
                    ?>
                    <?= $this->AspitFood->hidden('', ['class' => 'mode', 'value' => h($shohinTransitionMode)]); ?>
                    <?= $this->AspitFood->hidden('', ['class' => 'kigyoFlg', 'value' => h($kigyoTableFlg)]); ?>
                </div>
            <?php endforeach; ?>
        </div>
    </div>

    <?php /*▼▼▼ 検索時のパラメータ ▼▼▼*/ ?>

    <?php foreach ($requestData as $name => $value): ?>
        <input type="hidden" name="<?= h($name) ?>" value="<?= h($value) ?>"/>
    <?php endforeach; ?>

    <?php /*▲▲▲ 検索時のパラメータ ▲▲▲*/ ?>

    <input type="hidden" id="hidCheckedRecordFlg" value="<?= h($checkedRecordFlg) ?>">
    <?= $this->AspitFood->hidden('rowNumberFrom', ['val' => h($pagingData->rowNumberFrom())]); ?>
    <?= $this->AspitFood->hidden('rowNumberTo', ['val' => h($pagingData->rowNumberTo())]); ?>
    <?= $this->AspitFood->hidden('detailCount', ['val' => h(count($pagingData->data))]); ?>
    <?= $this->AspitFood->formEnd(); ?>

    <div id="paginationArea_loadMeisai_footer" class="flexbox-space-between">
        <?= $this->AspitPaginator->create($pagingData, 'loadMeisaiUnder_', 'ページ内'); ?>
    </div>

    <div id="divSearchFrame2"></div>

<?php endif; ?>
<input type="hidden" id="resultCode_loadMeisai" value="<?= h($resultCode) ?>"/>

