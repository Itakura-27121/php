<script>
  editData = <?= json_encode($arrPagingData->data) ?>;
</script>
<?php
//画面毎のcss、jsはここで指定
$this->append('localCss', $this->Html->css('food/seikyu/ashw025.css',['timestamp' => 'force']));
$this->append('localScripts', $this->Html->script('food/seikyu/ashw025.js',['timestamp' => 'force']));
?>
<div class="main_inner">
  <div class="tabs">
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
      <?php ///相関エラー表示 ?>
        <?= $this->AspitFood->formCreate('search_form', ['type' => 'post', 'id' => 'search_form', 'class' => 'search_form']); ?>
          <input type="hidden" name="now_page" id="now_page" value="<?= h($arrPagingData->page) ?>">
        <?php //検索結果があるか、登録フォームデータがあれば検索フォームをたたむ ?>
        <?php if($arrSearchParams['searched'] ): ?>
          <div class='search_conditions_area' style="display: none;">
        <?php else: ?>
          <div class='search_conditions_area'>
        <?php endif; ?>
            <dl class="table_input">
              <dt>
                表示件数
              </dt>
              <dd class="item1 flex">
                <div class="cp_ipselect cp_sl02 w10">
                  <?php if($arrPagingData->limitList): ?>

                    <?= $this->AspitSeikyu->viewListLine("sel_DispNum", "sel_DispNum", "sel_DispNum", $arrSearchParams['sel_DispNum']) ?>
                  <?php endif; ?>
                </div>
                <?= $this->AspitSeikyu->fieldsError('search/sel_DispNum') ?>
              </dd>
              <dt>
                発行年月
                <span class="must"></span>
              </dt>
              <dd class="item1">
                <div class="flex">
                  <?= $this->Form->control('txt_ShoriTsuki', [
                    'type' => 'text',
                    'id' => 'txt_ShoriTsuki',
                    'class' => 'txt txt_calendar_ym',
                    'pattern' => '\d\d\d\d/\d\d',
                    'label' => false,
                    'value' => (empty($arrSearchParams['txt_ShoriTsuki'])? '': $arrSearchParams['txt_ShoriTsuki']),
                    'maxlength' => 7,
                  ]) ?>
                  <p>　※発行年月より過去3ヵ月分を表示</p>
                </div>
                <?= $this->AspitSeikyu->fieldsError('search/txt_ShoriTsuki') ?>
              </dd>
              <dt>
                受取側
              </dt>
              <dd class="item1 selbox_relative">
                <div class="cp_sl02">
                <?= $this->Form->control('sel_UketoriSaki', [
                  'type' => 'select',
                  'id' => 'sel_UketoriSaki',
                  'class' => 'js-select js-Uketori w30',
                  'label' => false,
                  'options' => $arrUketoriSakiName,
                ]) ?>
                </div>
                <?= $this->AspitSeikyu->fieldsError('search/sel_UketoriSaki') ?>
              </dd>
              <dt>
                課金対象
                <?= $this->AspitSeikyu->setHelpMessage($arrHelpMessageList, "1") ?>
              </dt>
              <dd class="item1">
                <ul>
                  <li>
                    <label id="lbl_HakkoKakin" name="lbl_HakkoKakin" class="checkbox_label">
                    <?php if($arrSearchParams['chk_HakkoKakin']): ?>
                      <input id="chk_HakkoKakin" name="chk_HakkoKakin" class="checkbox_input" type="checkbox" value="1" checked="checked">
                    <?php else: ?>
                      <input id="chk_HakkoKakin" name="chk_HakkoKakin" class="checkbox_input" type="checkbox" value="1">
                    <?php endif; ?>
                      <span class="checkbox_dummy_input"></span>
                      <span class="checkbox_text">課金対象のみ表示する。</span>
                    </label>
                  </li>
                </ul>
              </dd>
            </dl>
          </div>
          <div class="search_btn_area">
            <a href="javascript:search_form_submit();" class="btn btn_green btn_search">検索</a>
          <?php //リクエスト結果を表示時は検索フォームをたたむ ?>
          <?php if($arrSearchParams['searched']): ?>
            <a href="javascript:void(0);" class="lnk lnk_search_conditions close no_loading">▼詳細条件を表示する</a>
          <?php else: ?>
            <a href="javascript:void(0);" class="lnk lnk_search_conditions open no_loading">▲詳細条件を非表示にする</a>
          <?php endif ?>
          </div>
        <?= $this->AspitFood->formEnd(); ?>
        <div class="nop">&nbsp;</div>

    <?php //リクエストがあったら表示 ?>
    <?php if($arrSearchParams['searched']): ?>
      <?php //検索結果が無い場合は、表示部中央赤文字「検索データはありませんでした。」を表示 ?>
      <?php if(!count($arrPagingData->data)): ?>
        <div class="nodata">検索データはありませんでした。</div>
      <?php else: ?>
        <div class="seikyu_used_sum">
          <table>
            <colgroup>
              <col class="w40">
              <col class="w15"><!-- 合計件数 -->
              <col class="w15"><!-- 請求書件数(YYYY/MM)(合計) -->
              <col class="w15"><!-- 請求書件数(YYYY/MM)(合計) -->
              <col class="w15"><!-- 請求書件数(YYYY/MM)(合計) -->
            </colgroup>
            <thead>
              <tr>
                <td></td>
                <th></th>
                <th>請求書件数(<?= h($arrSearchParams['txt_ShoriTsuki']) ?>)</th>
                <th>請求書件数(<?= h(date("Y/m",strtotime($arrSearchParams['txt_ShoriTsukiHi'] . "-1 month"))) ?>)</th>
                <th>請求書件数(<?= h(date("Y/m",strtotime($arrSearchParams['txt_ShoriTsukiHi'] . "-2 month"))) ?>)</th>
              </tr>
            </thead>
            <tbody>
              <tr class="odd">
                <td class="space"></td>
                <th>合計件数</th>
                <td class="num"><?= h($arrSeikyuUsedSum[0]['【請求書件数（発行年月）】']) ?></td>
                <td class="num"><?= h($arrSeikyuUsedSum[0]['【請求書件数（1か月前）】']) ?></td>
                <td class="num"><?= h($arrSeikyuUsedSum[0]['【請求書件数（2か月前）】']) ?></td>
              </tr>
            </tbody>
          </table>
        </div>
        <?= $this->AspitSeikyu->viewPageIndex("page_index_goto_page") ?>
        <div class='list_area'>
          <table>
            <colgroup>
              <col class="w55"><!-- 発行先名 -->
              <col class="w15"><!-- 請求書件数(YYYY/MM) -->
              <col class="w15"><!-- 請求書件数(YYYY/MM) -->
              <col class="w15"><!-- 請求書件数(YYYY/MM) -->
            </colgroup>
            <thead>
              <tr>
                <th>受取先名</th>
                <th>請求書件数(<?= h($arrSearchParams['txt_ShoriTsuki']) ?>)</th>
                <th>請求書件数(<?= date("Y/m",strtotime($arrSearchParams['txt_ShoriTsukiHi'] . "-1 month")) ?>)</th>
                <th>請求書件数(<?= date("Y/m",strtotime($arrSearchParams['txt_ShoriTsukiHi'] . "-2 month")) ?>)</th>
              </tr>
            </thead>
            <tbody>
            <?php foreach ($arrPagingData->data as $row): ?>
              <tr class='odd'>
                <td><?= h($row['【受取先名】']) ?></td>
                <td class="num"><?= h($row['【請求書件数（発行年月）】']) ?></td>
                <td class="num"><?= h($row['【請求書件数（1か月前）】']) ?></td>
                <td class="num"><?= h($row['【請求書件数（2か月前）】']) ?></td>
              </tr>
            <?php endforeach; ?>
            </tbody>
          </table>
        </div>
      <?php endif; ?>
    <?php endif; ?>
      </div>
    </div>
  </div>
</div>
