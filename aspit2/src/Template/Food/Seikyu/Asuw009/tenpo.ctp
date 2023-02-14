<script>
  arrPostParams = <?= json_encode($arrPostParams) ?>;
  strTitleName = "<?= $strTitleName ?>";
</script>
<?php
//画面毎のcss、jsはここで指定
$this->append('localCss', $this->Html->css('food/seikyu/asuw009.css',['timestamp' => 'force']));
$this->append('localScripts', $this->Html->script('food/seikyu/asuw009.js',['timestamp' => 'force']));
?>
<div class="main_inner">
  <div class="tabs">
    <div style="display: flex; justify-content: space-between;">
      <div style="display: flex;">
        <label class="tab_item" onclick="move('omote');">請求書おもて</label>
        <label class="tab_item active">店舗・部門明細</label>
        <label class="tab_item" onclick="move('shohin');">商品明細</label>
        <label class="tab_item" onclick="move('rireki');">改訂履歴</label>
      </div>
      <div style="display: flex; gap: 30px;">
        <?php if(!$arrTenpoData['削除ﾌﾗｸﾞ']): ?>
        <a href="javascript:void(0);" id="btn_preview" name="btn_preview" class="btn btn_green" onClick="previewPdf('<?= $arrPostParams["hid_seikyusyo_no"] ?>','<?= $arrPostParams["hid_kaitei_no"] ?>','<?= $arrPostParams["hid_riyosya_kbn"] ?>','<?= $arrPostParams["hid_kaiso1_cd"] ?>');">プレビュー</a>
        <?php endif ?>
        <a href="javascript:void(0);" id="btn_back" name="btn_back" class="btn btn_lightgray">戻る</a>
      </div>
    </div>
    <div class="contents">
      <div class="contents_inner">
        <?php ///相関エラー表示 ?>
        <?php if(!empty($arrErrorList['area'])): ?>
        <div class='error_area'>
          <ul>
            <li><?= h(implode('</li><li>', $arrErrorList['area'])) ?></li>
          </ul>
        </div>
        <?php elseif(!empty($arrSuccessList)): ?>
          <div class='success_area'>
            <ul>
              <li><?= implode('</li><li>', $arrSuccessList) ?></li>
            </ul>
          </div>
        <?php endif; ?>

        <dl class="table_input" style="width: 50%;">
          <dt>
            発行側　階層１
            <?= $this->AspitSeikyu->setHelpMessage($arrHelpMessageList, "1") ?>
          </dt>
          <dd class="item1 flex">
            <label for="hakko_kaisou1" class="w100">
              <input type="text" name="hakko_kaisou1" class="txt w100 disabled" value="<?= h($arrTenpoData['発行側　階層１CD']) ?>　<?= h($arrTenpoData['発行側　階層１名称']) ?>" readonly>
            </label>
          </dd>
          <dt>
            発行側　階層２
            <?= $this->AspitSeikyu->setHelpMessage($arrHelpMessageList, "2") ?>
          </dt>
          <dd class="item1 flex">
            <label for="hakko_kaisou2" class="w100">
              <input type="text" name="hakko_kaisou2" class="txt w100 disabled" value="<?= ($arrTenpoData['発行側　階層２CD'] !== "0") ? h($arrTenpoData['発行側　階層２CD'] . " " . $arrTenpoData['発行側　階層２名称']): "" ?>" readonly>
            </label>
          </dd>
          <dt>
            階層１
            <?= $this->AspitSeikyu->setHelpMessage($arrHelpMessageList, "3") ?>
          </dt>
          <dd class="item1 flex">
            <label for="kaisou1" class="w100">
              <input type="text" name="kaisou1" class="txt w100 disabled" value="<?= h($arrTenpoData['階層１CD'] . " " . $arrTenpoData['階層１名称']) ?>" readonly>
            </label>
          </dd>
          <dt>
            階層２
            <?= $this->AspitSeikyu->setHelpMessage($arrHelpMessageList, "4") ?>
          </dt>
          <dd class="item1 flex">
            <label for="kaisou2" class="w100">
              <input type="text" name="kaisou2" class="txt w100 disabled" value="<?= ($arrTenpoData['階層２CD'] !== "0") ? h($arrTenpoData['階層２CD'] . " " . $arrTenpoData['階層２名称']): "" ?>" readonly>
            </label>
          </dd>
          <dt>
            階層３
            <?= $this->AspitSeikyu->setHelpMessage($arrHelpMessageList, "5") ?>
          </dt>
          <dd class="item1 flex">
            <label for="kaisou3" class="w100">
              <input type="text" name="kaisou2" class="txt w100 disabled" value="<?= ($arrTenpoData['階層３CD'] !== "0") ? h($arrTenpoData['階層３CD'] . " " . $arrTenpoData['階層３名称']): "" ?>" readonly>
            </label>
          </dd>
        </dl>
        <dl class="table_input table_margin" style="width: 50%;">
          <dt>
            請求書番号
          </dt>
          <dd class="item1 flex">
            <label for="seikyuNo" class="w30">
              <input type="text" name="seikyuNo" class="txt w100 disabled" value="<?= h($arrTenpoData['請求書番号']) ?>" readonly>
            </label>
            <label for="kaiteiNo" class="w10">
              <input type="text" name="kaiteiNo" class="txt w100 disabled txt_center" value="<?= h($arrTenpoData['改訂番号']) ?>" readonly>
            </label>
          </dd>
          <dt>
            公開日時
          </dt>
          <dd class="item1 flex">
            <label for="koukaiDate" class="w40">
              <input type="text" name="koukaiDate" class="txt w100 disabled" value="<?= h($arrTenpoData['公開日時']) ?>" readonly>
            </label>
          </dd>
          <dt>
            書式
            <?= $this->AspitSeikyu->setHelpMessage($arrHelpMessageList, "6") ?>
          </dt>
          <dd class="item1 flex">
            <label for="shoshiki" class="w80">
              <input type="text" name="shoshiki" class="txt w100 disabled" value="<?= h($arrTenpoData['書式']) ?>" readonly>
            </label>
          </dd>
        </dl>

        <?= $this->AspitFood->formCreate('data_form', ['type' => 'post', 'id' => 'data_form', 'class' => 'data_form']); ?>
          <?php foreach($arrPostParams as $strKey => $strValue): ?>
          <input type='hidden' name='<?= h($strKey) ?>' id='<?= h($strKey) ?>' value='<?= h($strValue) ?>'>
          <?php endforeach ?>
          <?php foreach($arrHandoverListSearchParams as $strId => $key): ?>
            <?php if (is_array($key[2]) === true) : ?>
              <?php foreach($key[2] as $strVal): ?>
                <?= $this->AspitFood->hidden($strId . '[]', ['val' => $strVal]); ?>
              <?php endforeach ?>
            <?php else : ?>
              <?= $this->AspitFood->hidden($strId, ['val' => $key[2]]); ?>
            <?php endif ?>
          <?php endforeach ?>
          <input type='hidden' name='hid_tenpu_download_uuid' id='hid_tenpu_download_uuid' value=''>
        <?= $this->AspitFood->formEnd(); ?>
        <?= $this->AspitFood->formCreate(NULL, [
          'id'  => 'gotoAsuw008Form', 'type' => 'post', 'target' => '',
          'url' => $this->Url->build(['controller' => 'asuw008', 'prefix' => 'food/seikyu', '_base' =>false])
        ]); ?>
        <?= $this->AspitFood->hidden('form_type', ['val' => "back"]); ?>
        <?php foreach($arrHandoverListSearchParams as $strId => $key): ?>
          <?php if (is_array($key[2]) === true) : ?>
            <?php foreach($key[2] as $strVal): ?>
              <?= $this->AspitFood->hidden($strId . '[]', ['val' => $strVal]); ?>
            <?php endforeach ?>
          <?php else : ?>
            <?= $this->AspitFood->hidden($strId, ['val' => $key[2]]); ?>
          <?php endif ?>
        <?php endforeach ?>
        <?= $this->AspitFood->formEnd(); ?>

        <?php if($objHelperPagingData->data): ?>
        <?= $this->AspitSeikyu->viewPageIndex('page_index_goto_page_asuw009', '行数') ?>
        <?php
          switch($arrTenpoData['消費税計算単位'])
          {
            case "企業単位":
            case "伝票単位":
        ?>
        <div class='list_area'>
          <table class="w100 table_input" id="tenpo_table">
            <colgroup>
              <col class='w80'><!-- 摘要 -->
              <col class='w10'><!--税率 -->
              <col class='w10'><!-- 金額（税抜） -->
            </colgroup>
            <thead class="table_thead">
              <tr>
                <th>摘要</th>
                <th>税率</th>
                <th>金額（税抜）</th>
              </tr>
            </thead>
            <tbody class='table_body odd'>
            <?php
            $rowCount = 1;
            $strKaiso1 = "";
            $strKaiso1Old = "";
            $strKaiso2 = "";
            $strKaiso2Old = "";
            $strGokei = "";
            $strGokeiOld = "";
            foreach ($objHelperPagingData->data as $row):
              $strKaiso1 = $row['摘要-集計１階層CD'] . " " . $row['摘要-集計１階層名称'];
              if($strKaiso1Old === $strKaiso1) $strKaiso1 = "";
              else $strKaiso1Old = $strKaiso1;
              $strKaiso2 = $row['摘要-集計２階層CD'] . " " . $row['摘要-集計２階層名称'];
              if($strKaiso2Old === $strKaiso2) $strKaiso2 = "";
              else $strKaiso2Old = $strKaiso2;
              $strGokei = $row['合計-タイトル'];
              if($strGokeiOld === $strGokei) $strGokei = "";
              else $strGokeiOld = $strGokei;
              ?>
            <?php if ($row['ﾚｺｰﾄﾞ区分'] === "1" || $row['ﾚｺｰﾄﾞ区分'] === "2"): ?>
            <tr class='table_tr'>
              <td id="kaisou1_<?= $rowCount ?>">
                <?= h($strKaiso1) ?>
              </td>
              <td class="txt_center">
                <?= h($row['税率']) ?>
              </td>
              <?php if ($row['金額（税抜）']): ?>
              <td class="txt_right">
                <?= h(number_format($row['金額（税抜）'])) ?>
              </td>
              <?php else: ?>
              <td></td>
              <?php endif; ?>
            </tr>
            <?php elseif ($row['ﾚｺｰﾄﾞ区分'] === "3"): ?>
            <tr class='table_tr'>
            <td id="kaisou2_<?= $rowCount ?>">
                　　<?= h($strKaiso2) ?>
              </td>
              <td class="txt_center">
                <?= h($row['税率']) ?>
              </td>
              <td class="txt_right">
                <?= h(number_format($row['金額（税抜）'])) ?>
              </td>
            </tr>
            <?php elseif ($row['ﾚｺｰﾄﾞ区分'] === "9"): ?>
            <tr class='table_tr'>
              <td class="txt_right" id="title_<?= $rowCount ?>">
                <?= h($strGokei) ?>
              </td>
              <td class="txt_center">
                <?= h($row['税率']) ?>
              </td>
              <td class="txt_right">
                <?= h(number_format($row['金額（税抜）'])) ?>
              </td>
            </tr>
            <?php elseif ($row['ﾚｺｰﾄﾞ区分'] === "0"): ?>
            <tr>
              <td colspan="5" style="height: 30px">&nbsp;</td>
            </tr>
            <?php endif; ?>
            <?php $rowCount++; ?>
            <?php endforeach; ?>
            </tbody>
          </table>
        </div>
        <?php
            break;
          case "店舗部門単位":
        ?>
        <div class='list_area'>
          <table class="w100 table_input" id="tenpo_table">
            <colgroup>
              <col class='w60'><!-- 摘要 -->
              <col class='w10'><!--税率 -->
              <col class='w10'><!-- 金額（税抜） -->
              <col class='w10'><!--税率 -->
              <col class='w10'><!-- 金額（税抜） -->
            </colgroup>
            <thead class="table_thead">
              <tr>
                <th>摘要</th>
                <th>税率</th>
                <th>金額（税抜）</th>
                <th>消費税額</th>
                <th>金額（税込）</th>
              </tr>
            </thead>
            <tbody class='table_body odd'>
            <?php
            $rowCount = 1;
            $strKaiso1 = "";
            $strKaiso1Old = "";
            $strKaiso2 = "";
            $strKaiso2Old = "";
            $strGokei = "";
            $strGokeiOld = "";
            foreach ($objHelperPagingData->data as $row):
              $strKaiso1 = $row['摘要-集計１階層CD'] . " " . $row['摘要-集計１階層名称'];
              if($strKaiso1Old === $strKaiso1) $strKaiso1 = "";
              else $strKaiso1Old = $strKaiso1;
              $strKaiso2 = $row['摘要-集計２階層CD'] . " " . $row['摘要-集計２階層名称'];
              if($strKaiso2Old === $strKaiso2) $strKaiso2 = "";
              else $strKaiso2Old = $strKaiso2;
              $strGokei = $row['合計-タイトル'];
              if($strGokeiOld === $strGokei) $strGokei = "";
              else $strGokeiOld = $strGokei;
              ?>
            <?php if ($row['ﾚｺｰﾄﾞ区分'] === "1" || $row['ﾚｺｰﾄﾞ区分'] === "2"): ?>
            <tr class='table_tr'>
              <td id="kaisou1_<?= $rowCount ?>">
                <?= h($strKaiso1) ?>
              </td>
              <td class="txt_center">
                <?= h($row['税率']) ?>
              </td>
              <?php if ($row['金額（税抜）']): ?>
              <td class="txt_right">
                <?= h(number_format($row['金額（税抜）'])) ?>
              </td>
              <td class="txt_right">
                <?= h(number_format($row['消費税額'])) ?>
              </td>
              <td class="txt_right">
                <?= h(number_format($row['金額（税込）'])) ?>
              </td>
              <?php else: ?>
              <td></td>
              <td></td>
              <td></td>
              <?php endif; ?>
            </tr>
            <?php elseif ($row['ﾚｺｰﾄﾞ区分'] === "3"): ?>
            <tr class='table_tr'>
            <td id="kaisou2_<?= $rowCount ?>">
                　　<?= h($strKaiso2) ?>
              </td>
              <td class="txt_center">
                <?= h($row['税率']) ?>
              </td>
              <td class="txt_right">
                <?= h(number_format($row['金額（税抜）'])) ?>
              </td>
              <td class="txt_right">
                <?= h(number_format($row['消費税額'])) ?>
              </td>
              <td class="txt_right">
                <?= h(number_format($row['金額（税込）'])) ?>
              </td>
            </tr>
            <?php elseif ($row['ﾚｺｰﾄﾞ区分'] === "9"): ?>
            <tr class='table_tr'>
              <td class="txt_right" id="title_<?= $rowCount ?>">
                <?= h($strGokei) ?>
              </td>
              <td class="txt_center">
                <?= h($row['税率']) ?>
              </td>
              <td class="txt_right">
                <?= h(number_format($row['金額（税抜）'])) ?>
              </td>
              <td class="txt_right">
                <?= h(number_format($row['消費税額'])) ?>
              </td>
              <td class="txt_right">
                <?= h(number_format($row['金額（税込）'])) ?>
              </td>
            </tr>
            <?php elseif ($row['ﾚｺｰﾄﾞ区分'] === "0"): ?>
            <tr>
              <td colspan="5" style="height: 30px"></td>
            </tr>
            <?php endif; ?>
            <?php $rowCount++; ?>
            <?php endforeach; ?>
            </tbody>
          </table>
        </div>
        <?php
            break;
        }
        ?>
        <?php else: ?>
          <div class="nodata">データはありません。</div>
        <?php endif; ?>
        <div class='btn_area' id="btn_area_commit">
          <ul>
            <li>
              <a href="javascript:void(0);" id="btn_Shime" name="sel_Shime" class="btn btn_green" onClick="previewPdf('<?= $arrPostParams["hid_seikyusyo_no"] ?>','<?= $arrPostParams["hid_kaitei_no"] ?>','<?= $arrPostParams["hid_riyosya_kbn"] ?>','<?= $arrPostParams["hid_kaiso1_cd"] ?>');">プレビュー</a>
            </li>
          </ul>
        </div>
        <div id="overlay" class="overlay"></div>
        <div class="modal_window_pdf">
          <div class="pdf_preview_div" id="pdf_preview_div"></div>
          <div style="display: flex; justify-content: center; gap: 100px;">
            <dl id="tenpu_file_hakko">
              <dt class="font_bold" style="margin-top: 10px;">添付ファイル（発行側）</dt>
              <?php if(!empty($arrTenpoData['添付ﾌｧｲﾙUUID1'])): ?>
                <dd><a class="link no_loading" onclick='javascript:getTenpuFile("<?= $arrTenpoData['添付ﾌｧｲﾙUUID1'] ?>");'>・<?= $arrTenpoData['添付資料（発行側）－添付資料１名称'] ?></a></dd>
              <?php endif ?>
              <?php if(!empty($arrTenpoData['添付ﾌｧｲﾙUUID2'])): ?>
                <dd><a class="link no_loading" onclick='javascript:getTenpuFile("<?= $arrTenpoData['添付ﾌｧｲﾙUUID2'] ?>");'>・<?= $arrTenpoData['添付資料（発行側）－添付資料２名称'] ?></a></dd>
              <?php endif ?>
              <?php if(!empty($arrTenpoData['添付ﾌｧｲﾙUUID3'])): ?>
                <dd><a class="link no_loading" onclick='javascript:getTenpuFile("<?= $arrTenpoData['添付ﾌｧｲﾙUUID3'] ?>");'>・<?= $arrTenpoData['添付資料（発行側）－添付資料３名称'] ?></a></dd>
              <?php endif ?>
              <?php if(!empty($arrTenpoData['添付ﾌｧｲﾙUUID4'])): ?>
                <dd><a class="link no_loading" onclick='javascript:getTenpuFile("<?= $arrTenpoData['添付ﾌｧｲﾙUUID4'] ?>");'>・<?= $arrTenpoData['添付資料（発行側）－添付資料４名称'] ?></a></dd>
              <?php endif ?>
              <?php if(!empty($arrTenpoData['添付ﾌｧｲﾙUUID5'])): ?>
                <dd><a class="link no_loading" onclick='javascript:getTenpuFile("<?= $arrTenpoData['添付ﾌｧｲﾙUUID5'] ?>");'>・<?= $arrTenpoData['添付資料（発行側）－添付資料５名称'] ?></a></dd>
              <?php endif ?>
            </dl>
            <dl id="tenpu_file_uketori">
              <dt class="font_bold" style="margin-top: 10px;">添付ファイル（受取側）</dt>
              <?php if(!empty($arrTenpoData['受取先添付ﾌｧｲﾙUUID1'])): ?>
                <dd><a class="link no_loading" onclick='javascript:getTenpuFile("<?= $arrTenpoData['受取先添付ﾌｧｲﾙUUID1'] ?>");'>・<?= $arrTenpoData['添付資料１名称'] ?></a></dd>
              <?php endif ?>
              <?php if(!empty($arrTenpoData['受取先添付ﾌｧｲﾙUUID2'])): ?>
                <dd><a class="link no_loading" onclick='javascript:getTenpuFile("<?= $arrTenpoData['受取先添付ﾌｧｲﾙUUID2'] ?>");'>・<?= $arrTenpoData['添付資料２名称'] ?></a></dd>
              <?php endif ?>
              <?php if(!empty($arrTenpoData['受取先添付ﾌｧｲﾙUUID3'])): ?>
                <dd><a class="link no_loading" onclick='javascript:getTenpuFile("<?= $arrTenpoData['受取先添付ﾌｧｲﾙUUID3'] ?>");'>・<?= $arrTenpoData['添付資料３名称'] ?></a></dd>
              <?php endif ?>
              <?php if(!empty($arrTenpoData['受取先添付ﾌｧｲﾙUUID4'])): ?>
                <dd><a class="link no_loading" onclick='javascript:getTenpuFile("<?= $arrTenpoData['受取先添付ﾌｧｲﾙUUID4'] ?>");'>・<?= $arrTenpoData['添付資料４名称'] ?></a></dd>
              <?php endif ?>
              <?php if(!empty($arrTenpoData['受取先添付ﾌｧｲﾙUUID5'])): ?>
                <dd><a class="link no_loading" onclick='javascript:getTenpuFile("<?= $arrTenpoData['受取先添付ﾌｧｲﾙUUID5'] ?>");'>・<?= $arrTenpoData['添付資料５名称'] ?></a></dd>
              <?php endif ?>
            </dl>
          </div>
          <div class="modal_btn">
            <a href="javascript:previewPdfClose();" class="btn btn_close no_loading">閉じる</a>
          </div>
        </div>
      </div><!-- <div class="contents_inner"></div> -->
    </div><!-- <div class="contents"> -->
  </div><!-- <div class="tabs"></div> -->
</div>

