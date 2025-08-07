<?php
//インポート
use App\Common\Enum\Food\FcMode;
use App\Common\Enum\Food\Master\TankaKubun;
use App\Common\Item\PagingItem;
use App\Common\Utility\DateTimeUtility;
use App\Controller\Food\Master\Item\Tmf420StatusDefine;
use App\View\AspitFoodView;

/**
 * 「食材承認一覧」の承認履歴明細画面のCTPファイル。
 *
 * ・Viewクラス
 * @var AspitFoodView $this
 * ・コントローラーで設定したView変数
 * @var int           $resultCode
 * @var PagingItem    $pagingData
 * @var array         $requestData
 * @var array         $kigyoMasterSetting
 * @var bool          $isCheckMode
 * @var bool          $maxTankaNum
 * @var bool          $chubunruiExists
 * @var string        $fcmode
 * @version Rev 18.11.26 No.18_041  食材マスタ関連機能改修 新規作成 by 村井
 * @version Rev 18.11.26 No.18_041  食材マスタ関連機能改修 修正 by 吉村
 * @version Rev 25.8.7 V2A9-1040 SVRの食材マスタ編集権限付与対応（s-1324） by 高柳
 */

/**
 * 日付文字列をフォーマットする。
 *
 * @param string|null $date フォーマットする日付文字列
 * @return string フォーマットした結果
 */
$date_format = function (?string $date): string {
    if (is_null($date) || $date === '9999/99/99') {
        return '';
    } else {
        return date_create_immutable($date)->format(DateTimeUtility::DATE);
    }
};
/**
 * 日時文字列をフォーマットする。
 *
 * @param string|null $date フォーマットする日時文字列
 * @return string フォーマットした結果
 */
$dateTime_format = function (?string $date): string {
    if (is_null($date) || $date === '') {
        return '';
    } else {
        return date_create_immutable($date)->format(DateTimeUtility::DATE_TIME);
    }
};

/**
 * 単価文字列をフォーマットする。
 *
 * @param string|null $number フォーマットする数値文字列
 * @return string フォーマットした結果
 */
$formatTanka = function (?string $number): string {
    if (is_numeric($number)) {
        return number_format((float)$number, 2, '.', ',');
    } else {
        return '';
    }
};
/**
 * 入数文字列をフォーマットする。
 *
 * @param string|null $number フォーマットする数値文字列
 * @return string フォーマットした結果
 */
$formatIrisu = function (?string $number): string {
    if (is_numeric($number)) {
        return number_format((float)$number, 3, '.', ',');
    } else {
        return '';
    }
};


/**
 * 店舗単価適用区分による店舗単価の計算結果を返す
 *
 * ※floatによる計算の為、ASPと値が変わるリスクがあるが、表示のみなのと修正時間が無いためこのままにする。
 * ※このコードを参考にすることを禁ずる。
 *
 * @param string $honbuTanka 本部単価
 * @param string $tenpoTanka 店舗単価
 * @param string $tankaKubun 単価適用区分
 * @return string 計算結果
 */
$calcTankaKubun = function (?string $honbuTanka, ?string $tenpoTanka, ?string $tankaKubun): string {
    if (!is_numeric($honbuTanka)) {
        return '';
    }
    if (!is_numeric($tenpoTanka)) {
        return '';
    }
    if (is_null($tankaKubun)) {
        return '';
    }

    $honbuTanka = (float)$honbuTanka;
    $tenpoTanka = (float)$tenpoTanka;
    switch ($tankaKubun) {
        case TankaKubun::UP_RATE: //UP%
            $result = $honbuTanka + $honbuTanka * $tenpoTanka / 100;
            break;
        case TankaKubun::UP_VALUE: //UP金額
            $result = ($honbuTanka + $tenpoTanka);
            break;
        case TankaKubun::FIX_VALUE: //固定金額
        default:
            $result = $tenpoTanka;
            break;
    }
    return number_format(round($result, 3), 2, '.', ',');
};


$fixedHead = 'rows: ' . ($maxTankaNum >= 2 ? 2 : 1) . '; cols: 1; body-header-id:commandContainer; box-shadow:0 0 0 0;';
?>

<?php if ($pagingData->total > 0): ?>
    <?= $this->AspitFood->formCreate(NULL, ['id' => 'meisaiForm', 'type' => 'post']); ?>
    <div id="paginationArea_loadMeisaiHistory" class="flexbox-space-between">
        <?= $this->AspitPaginator->create($pagingData, 'loadMeisaiHistory_', ''); ?>
    </div>
    <div id="detailArea_loadMeisaiHistory">
        <!--suppress HtmlUnknownAttribute : ヘッダ固定の為 -->
        <table id="detailTable_loadMeisaiHistory" class="detail-table" _fixedhead="<?= $fixedHead; ?>">
            <thead>
            <?php if ($maxTankaNum >= 2): ?>
                <?php
                $colCount = 23;
                if ($kigyoMasterSetting['食材承認ルート設定使用段階'] > '0') {
                    $colCount += 2;
                }
                if ($chubunruiExists) {
                    $colCount += 1;
                }
                if ($kigyoMasterSetting['食材承認ルート設定使用段階'] === '2') {
                    $colCount += 3;
                }
                if ($kigyoMasterSetting['食材承認確認機能_使用有無']) {
                    $colCount += 2;
                }
                ?>
                <tr>
                    <td class="first-value" colspan="<?= h($colCount) ?>"></td>
                    <?php if ($maxTankaNum >= 2): ?>
                        <td class="second-value" colspan="7">2価</td>
                    <?php endif; ?>
                    <?php if ($maxTankaNum >= 3): ?>
                        <td class="third-value" colspan="7">3価</td>
                    <?php endif; ?>
                </tr>
            <?php endif; ?>
            <tr>
                <td>承認日時</td>
                <td>承認ID</td>
                <td>ｽﾃｰﾀｽ</td>
                <?php if ($kigyoMasterSetting['食材承認ルート設定使用段階'] > '0'): ?>
                    <td>承認ｽﾃｰﾀｽ</td>
                    <td>承認ﾙｰﾄ</td>
                <?php endif; ?>
                <?php if ($fcmode === FcMode::SVR): ?>
                    <td>企業ｺｰﾄﾞ</td>
                    <td>企業名称</td>
                <?php endif; ?>
                <td>企業食材ｺｰﾄﾞ</td>
                <td>企業食材名</td>
                <td>仕入先ｺｰﾄﾞ</td>
                <td>仕入先名</td>
                <td>仕入先食材名</td>
                <td>規格</td>
                <td>大分類</td>
                <?php if ($chubunruiExists): ?>
                    <td>中分類</td>
                <?php endif; ?>
                <td>取扱開始日</td>
                <td>取扱終了日</td>
                <td>本部単価</td>
                <td>店舗単価</td>
                <td>新単価開始日</td>
                <td>本部新単価</td>
                <td>店舗新単価</td>
                <td>発注入数</td>
                <td>発注単位</td>
                <td>単価単位</td>
                <td>備考</td>
                <td>却下理由</td>
                <?php if ($kigyoMasterSetting['食材承認ルート設定使用段階'] === '2'): ?>
                    <td>差し戻し理由</td>
                    <td>一次承認ＩＤ</td>
                    <td>一次承認日時</td>
                <?php endif; ?>
                <?php if ($kigyoMasterSetting['食材承認確認機能_使用有無']): ?>
                    <td>ﾁｪｯｸID</td>
                    <td>ﾁｪｯｸ日時</td>
                <?php endif; ?>
                <td>仕入先変更日時</td>
                <?php if ($maxTankaNum >= 2): ?>
                    <td>本部単価</td>
                    <td>店舗単価</td>
                    <td>新単価開始日</td>
                    <td>本部新単価</td>
                    <td>店舗新単価</td>
                    <td>発注単位</td>
                    <td>発注入数</td>
                <?php endif; ?>
                <?php if ($maxTankaNum >= 3): ?>
                    <td>本部単価</td>
                    <td>店舗単価</td>
                    <td>新単価開始日</td>
                    <td>本部新単価</td>
                    <td>店舗新単価</td>
                    <td>発注単位</td>
                    <td>発注入数</td>
                <?php endif; ?>
            </tr>
            </thead>
            <tbody>
            <?php foreach ($pagingData->data as $key => $row): ?>
                <tr>
                    <td class="table-cell-center">
                        <?= $dateTime_format($row['承認日時']); ?>
                    </td>
                    <td class="table-cell-left">
                        <?= h($row['承認ID']); ?>
                    </td>
                    <td class="table-cell-center">
                        <?= Tmf420StatusDefine::statusNameFunc($row['ステータス'], '0', $kigyoMasterSetting['食材承認確認機能_使用有無']); ?>
                    </td>
                    <?php if ($kigyoMasterSetting['食材承認ルート設定使用段階'] > '0'): ?>
                        <td class="table-cell-center">
                            <?= Tmf420StatusDefine::shoninStatusNameFunc($row['ステータス']); ?>
                        </td>
                        <td class="table-cell-left">
                            <?= h($row['食材承認ﾙｰﾄ名']); ?>

                        </td>
                    <?php endif; ?>
                    <?php if ($fcmode === FcMode::SVR): ?>
                        <?php /*TODO WM_食材承認履歴に企業CD*/ ?>
                        <td class="table-cell-left">
                            <?= h($row['企業CD']); ?>
                        </td>
                        <?php /*TODO WM_食材承認履歴に企業略称追加*/ ?>
                        <td class="table-cell-left">
                            <?= h($row['']); ?>
                        </td>
                    <?php endif; ?>
                    <td class="table-cell-left">
                        <?= h($row['企業食材CD']); ?>
                    </td>
                    <td class="table-cell-left">
                        <?= h($row['企業食材名称']); ?>

                    </td>
                    <td class="table-cell-right">
                        <?= h($row['仕入先CD']); ?>
                    </td>
                    <td class="table-cell-left">
                        <?= h($row['仕入先名称']); ?>
                    </td>
                    <td class="table-cell-left">
                        <?= h($row['仕入先食材名称']); ?>

                    </td>
                    <td class="table-cell-left">
                        <?= h($row['規格']); ?>
                    </td>
                    <td class="table-cell-left">
                        <?= h($row['大分類名称']); ?>

                    </td>
                    <?php if ($chubunruiExists): ?>
                        <td class="table-cell-left">
                            <?= h($row['中分類名称']); ?>
                        </td>
                    <?php endif; ?>
                    <td class="table-cell-center">
                        <?= $date_format($row['取扱開始日']); ?>
                    </td>
                    <td class="table-cell-center">
                        <?= $date_format($row['取扱終了日']); ?>
                    </td>
                    <td class="table-cell-right">
                        <?= $formatTanka($row['本部旧単価']); ?>
                    </td>
                    <td class="table-cell-right">
                        <?= $calcTankaKubun($row['本部旧単価'], $row['店舗旧単価'], $row['店舗旧単価適用区分']); ?>
                    </td>
                    <td class="table-cell-center">
                        <?= h($row['新単価開始日'] === '9999/99/99' ? '' : $date_format($row['新単価開始日'])); ?>
                    </td>
                    <td class="table-cell-right">
                        <?= h($row['新単価開始日'] === '9999/99/99' ? '' : $formatTanka($row['本部新単価'])); ?>
                    </td>
                    <td class="table-cell-right">
                        <?= h($row['新単価開始日'] === '9999/99/99' ? '' : $calcTankaKubun($row['本部新単価'], $row['店舗新単価'], $row['店舗新単価適用区分'])); ?>
                    </td>
                    <td class="table-cell-right">
                        <?= $formatIrisu($row['発注入数']); ?>
                    </td>
                    <td class="table-cell-left">
                        <?= h($row['発注単位名称']); ?>
                    </td>
                    <td class="table-cell-left">
                        <?= h($row['単価単位名称']); ?>
                    </td>
                    <td class="table-cell-left">
                        <?= h($row['備考']); ?>
                    </td>
                    <td class="table-cell-left">
                        <?= h($row['却下理由']); ?>
                    </td>
                    <?php if ($kigyoMasterSetting['食材承認ルート設定使用段階'] === '2'): ?>
                        <td class="table-cell-left">
                            <?= h($row['差し戻し理由']); ?>
                        </td>
                        <td class="table-cell-left">
                            <?= h($row['一次承認ID']); ?>
                        </td>
                        <td class="table-cell-center">
                            <?= h($row['一次承認日時']); ?>
                        </td>
                    <?php endif; ?>
                    <?php if ($kigyoMasterSetting['食材承認確認機能_使用有無']): ?>
                        <td class="table-cell-left">
                            <?= h($row['確認ID']); ?>
                        </td>
                        <td class="table-cell-center">
                            <?= h($row['確認日時']); ?>
                        </td>
                    <?php endif; ?>
                    <td class="table-cell-center">
                        <?= $dateTime_format($row['仕入先変更日時']); ?>
                    </td>
                    <?php if ($maxTankaNum >= 2): ?>
                        <td class="table-cell-right">
                            <?= $formatTanka($row['本部旧単価2']); ?>
                        </td>
                        <td class="table-cell-right">
                            <?= $calcTankaKubun($row['本部旧単価2'], $row['店舗旧単価2'], $row['店舗旧単価適用区分2']); ?>
                        </td>
                        <td class="table-cell-center">
                            <?= h($row['新単価開始日2'] === '9999/99/99' ? '' : $date_format($row['新単価開始日2'])); ?>
                        </td>
                        <td class="table-cell-right">
                            <?= h($row['新単価開始日2'] === '9999/99/99' ? '' : $formatTanka($row['本部新単価2'])); ?>
                        </td>
                        <td class="table-cell-right">
                            <?= h($row['新単価開始日2'] === '9999/99/99' ? '' : $calcTankaKubun($row['本部新単価2'], $row['店舗新単価2'], $row['店舗新単価適用区分2'])); ?>
                        </td>
                        <td class="table-cell-left">
                            <?= h($row['発注単位名称2']); ?>
                        </td>
                        <td class="table-cell-right">
                            <?= $formatIrisu($row['発注入数2']); ?>
                        </td>
                    <?php endif; ?>
                    <?php if ($maxTankaNum >= 3): ?>
                        <td class="table-cell-right">
                            <?= $formatTanka($row['本部旧単価3']); ?>
                        </td>
                        <td class="table-cell-right">
                            <?= $calcTankaKubun($row['本部旧単価3'], $row['店舗旧単価3'], $row['店舗旧単価適用区分3']); ?>
                        </td>
                        <td class="table-cell-center">
                            <?= h($row['新単価開始日3'] === '9999/99/99' ? '' : $date_format($row['新単価開始日3'])); ?>
                        </td>
                        <td class="table-cell-right">
                            <?= h($row['新単価開始日3'] === '9999/99/99' ? '' : $formatTanka($row['本部新単価3'])); ?>
                        </td>
                        <td class="table-cell-right">
                            <?= h($row['新単価開始日3'] === '9999/99/99' ? '' : $calcTankaKubun($row['本部新単価3'], $row['店舗新単価3'], $row['店舗新単価適用区分3'])); ?>
                        </td>
                        <td class="table-cell-left">
                            <?= h($row['発注単位名称3']); ?>
                        </td>
                        <td class="table-cell-right">
                            <?= $formatIrisu($row['発注入数3']); ?>
                        </td>
                    <?php endif; ?>
                </tr>
            <?php endforeach; ?>
            </tbody>
        </table>
    </div>

    <?php /*▼▼▼ 検索時のパラメータ ▼▼▼*/ ?>
    <input type="hidden" name="shokuzaiCodeFrom" value="<?= h($requestData['shokuzaiCodeFrom']) ?>"/>
    <input type="hidden" name="shokuzaiCodeTo" value="<?= h($requestData['shokuzaiCodeTo']) ?>"/>
    <input type="hidden" name="shokuzaiCodeList" value="<?= h($requestData['shokuzaiCodeList']) ?>"/>
    <input type="hidden" name="shokuzaiCodeMethod" value="<?= h($requestData['shokuzaiCodeMethod']) ?>"/>
    <?php /*▲▲▲ 検索時のパラメータ ▲▲▲*/ ?>
    <input type="hidden" name="createDateTime" value="<?= h($requestData['createDateTime']) ?>"/>
    <?= $this->AspitFood->hidden('checkMode', ['val' => $isCheckMode ? 1 : 0]); ?>

    <?= $this->AspitFood->hidden('detailCount', ['val' => count($pagingData->data)]); ?>
    <?= $this->AspitFood->formEnd(); ?>

    <div id="paginationArea_loadMeisaiHistory_bottom" class="flexbox-space-between">
        <?= $this->AspitPaginator->create($pagingData, 'loadMeisaiHistory_bottom_', ''); ?>
    </div>
<?php endif; ?>
<input type="hidden" id="resultCode_loadMeisaiHistory" value="<?= h($resultCode) ?>"/>
