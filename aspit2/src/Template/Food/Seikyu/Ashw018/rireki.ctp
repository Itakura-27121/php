<script>
  arrPostParams = <?= json_encode($arrPostParams) ?>;
  arrRirekiData = <?= json_encode($arrRirekiData) ?>;
  objHelperPagingData_data = <?= json_encode($objHelperPagingData->data) ?>;
  strTitleName = "<?= $strTitleName ?>";
</script>
<?php
//画面毎のcss、jsはここで指定
$this->append('localCss', $this->Html->css('food/seikyu/width_rate.css',['timestamp' => 'force']));
$this->append('localCss', $this->Html->css('food/seikyu/ashw018.css',['timestamp' => 'force']));
$this->append('localScripts', $this->Html->script('food/seikyu/ashw018.js',['timestamp' => 'force']));
?>
      <div class="main_inner">

        <div class="tabs">
          <div style="display: flex; justify-content: space-between;">
            <div style="display: flex;">
              <label class="tab_item" onclick="move('omote');">請求書おもて</label>
              <label class="tab_item" onclick="move('tenpo');">店舗・部門明細</label>
              <label class="tab_item" onclick="move('shohin');">商品明細</label>
              <label class="tab_item active">改訂履歴</label>
            </div>
            <div style="display: flex; gap: 30px;">
              <?php if(!$arrRirekiData['削除ﾌﾗｸﾞ']): ?>
              <a href="javascript:void(0);" id="btn_preview" name="btn_preview" class="btn btn_green" onClick="previewPdf('<?= $arrPostParams["hid_seikyusyo_no"] ?>','<?= $arrPostParams["hid_kaitei_no"] ?>');">プレビュー</a>
              <?php endif ?>
              <a href="javascript:void(0);" id="btn_back" name="btn_back" class="btn btn_lightgray">戻る</a>
            </div>
          </div>

          <div class="contents">
            <div class="contents_inner">
              <?php //相関エラー表示 ?>
              <?php if(!empty($arrErrorList['area'])): ?>
                <div class='error_area'>
                  <ul>
                    <li><?= h(implode('</li><li>', $arrErrorList['area'])) ?></li>
                  </ul>
                </div>
              <?php endif; ?>

              <div style="display: flex;">
                <div class='search_conditions_area nomargin' style="flex-basis: 50%;">
                  <dl class="table_input">
                    <dt>
                      営業所
                    </dt>
                    <dd class="item1 flex">
                      <input type="text" class="txt w100 disabled" value="<?= ($arrRirekiData['営業所CD'] !== "0") ? h($arrRirekiData['営業所CD'] . " " . $arrRirekiData['営業所名']): "" ?>" readonly>
                    </dd>
                    <dt>
                      受取側 企業
                    </dt>
                    <dd class="item1 flex">
                      <input type="text" class="txt w100 disabled" value="<?= h($arrRirekiData['受取側企業CD'] . " " . $arrRirekiData['受取側企業名']) ?>" readonly>
                    </dd>
                    <dt>
                      受取側 店舗
                    </dt>
                    <dd class="item1 flex">
                      <input type="text" class="txt w100 disabled" value="<?= ($arrRirekiData['受取側店舗CD'] !== "0") ? h($arrRirekiData['受取側店舗CD'] . " " . $arrRirekiData['受取側店舗名']): "" ?>" readonly>
                    </dd>
                    <dt>
                      受取側 部門
                    </dt>
                    <dd class="item1 flex">
                      <input type="text" class="txt w100 disabled" value="<?= ($arrRirekiData['受取側部門CD'] !== "0")? h($arrRirekiData['受取側部門CD'] . " " . $arrRirekiData['受取側部門名']): "" ?>" readonly>
                    </dd>
                  </dl>
                  <dl class="table_input table_margin">
                    <dt>
                      請求書番号
                    </dt>
                    <dd class="item1 flex">
                      <input type="text" class="txt w30 disabled" value="<?= h($arrRirekiData['請求書番号']) ?>" readonly>
                      <input type="text" class="txt w10 disabled" value="<?= h($arrRirekiData['改訂番号']) ?>" readonly>
                    </dd>
                    <dt>
                      公開日時
                    </dt>
                    <dd class="item1 flex">
                      <input type="text" class="txt w40 disabled" value="<?= h($arrRirekiData['公開日時']) ?>" readonly>
                    </dd>
                    <dt>
                      書式
                    </dt>
                    <dd class="item1 flex">
                      <input type="text" class="txt w80 disabled" value="<?= h($arrRirekiData['書式']) ?>" readonly>
                    </dd>
                  </dl>
                </div>
              </div>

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
                'id'  => 'gotoAshw017Form', 'type' => 'post', 'target' => '',
                'url' => $this->Url->build(['controller' => 'ashw017', 'prefix' => 'food/seikyu', '_base' =>false])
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

              <?= $this->AspitSeikyu->viewPageIndex('page_index_goto_page_ashw018', '行数') ?>
              <div class='list_area'>
                <table>
                  <colgroup>
                    <col class='w5'><!-- 改訂 -->
                    <col class='w10'><!-- 更新区分 -->
                    <col class='w15'><!-- 公開日時 -->
                    <col style="width: 70%;"><!-- 公開時コメント -->
                  </colgroup>
                  <thead>
                    <tr>
                      <th>改訂</th>
                      <th>更新区分</th>
                      <th>公開日時</th>
                      <th>公開時コメント</th>
                    </tr>
                  </thead>
                  <tbody class="odd">
                    <?php foreach ($objHelperPagingData->data as $row): ?>
                    <tr>
                      <td class="txt_center txt_kaitei_no"><?= h($row['改訂番号']) ?></td>
                      <td><?= h($row['更新区分']) ?></td>
                      <td><?= h($row['公開日時']) ?></td>
                      <td>
                        <div style="display: flex" class="w100">
                          <div class="w80"><?= h($row['公開ｺﾒﾝﾄ']) ?></div>
                          <div style="display: flex" class="w20">
                            <div class='btn_area_commit' style="margin-top: 0; justify-content: end">
                              <?php if($row['ボタン'] == "非表示"): ?>
                                <div></div>
                              <?php elseif($row['ボタン'] == "表示中"): ?>
                                <a href="javascript:void(0);" name="btn_Hyoujityu" class="btn btn_white btn_Hyoujityu no_loading" style="margin-right:10px">表示中</a>
                                <a href="javascript:void(0);" id="btn_Shime" name="sel_Shime" class="btn btn_gray" style="pointer-events:none;">プレビュー</a>
                              <?php elseif($row['ボタン'] == "詳細表示"): ?>
                                <a href="javascript:void(0);" name="btn_Shousai" class="btn btn_gray btn_Shousai no_loading" style="margin-right:10px">詳細表示</a>
                                <a href="javascript:void(0);" id="btn_Shime" name="sel_Shime" class="btn btn_gray" onClick="previewPdf('<?= $arrPostParams["hid_seikyusyo_no"] ?>','<?= $row["改訂番号"] ?>');">プレビュー</a>
                              <?php endif; ?>
                            </div>
                          </div>
                        </div>
                      </td>
                    </tr>
                    <?php endforeach; ?>
                  </tbody>
                </table>
              </div>
              <?php if(!$arrRirekiData['削除ﾌﾗｸﾞ']): ?>
              <div class='btn_area_commit'>
                <ul>
                  <li>
                    <a href="javascript:void(0);" id="btn_Shime" name="sel_Shime" class="btn btn_green" onClick="previewPdf('<?= $arrPostParams["hid_seikyusyo_no"] ?>','<?= $arrPostParams["hid_kaitei_no"] ?>');">プレビュー</a>
                  </li>
                </ul>
              </div>
              <?php endif ?>
              <!-- オーバーレイ -->
              <div id="overlay" class="overlay"></div>
              <div class="modal_window_pdf">
                <div class="pdf_preview_div" id="pdf_preview_div"></div>
                <br /><br />
                <div class="modal_btn">
                  <a href="javascript:void(0);" class="btn btn_close no_loading">閉じる</a>
                </div>
              </div>
            </div><!-- <div class="contents_inner"></div> -->
          </div><!-- <div class="contents"> -->
        </div><!-- <div class="tabs"></div> -->
      </div>