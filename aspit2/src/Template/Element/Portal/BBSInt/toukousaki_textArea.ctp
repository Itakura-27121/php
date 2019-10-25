<?php
use App\Common\Enum\UserType;

if($comType == UserType::HONBU || $comType == UserType::TENPO):
    $toukousakiArray = array_column($selToukouLstKigyou, '名称');
endif;
if($comType == UserType::SHIIRE):
    $toukousakiArray = array_column($selToukouLstShiire, '名称');
endif; ?>
<textarea class="dispToukousaki" id="dispToukousaki" rows="8" readonly><?= implode("\n",$toukousakiArray)?></textarea>
