<?php

use App\Common\Utility\AspitPath;
use App\Controller\Component\AspitAuthComponent;

/**
 * @var string $kuValue
 * @var string $strPath
 */

/* 遷移先PATH */
$logonPath = AspitPath::getLogonUrl($_COOKIE[AspitAuthComponent::COOKIE_LOGON_PAGE_TYPE]);
?>
<html>
<head>
    <title>転送します</title>
</head>
<body>
<form name="frmRedirect" action="<?= h($logonPath) ?>"
      method="POST" target="_self" onsubmit="return false">
    <input type="hidden" name="kuValue" value="<?= h($kuValue) ?>">
    <input type="hidden" name="strPath" value="<?= h($strPath) ?>">
</form>
</body>
<script type="text/javascript">
    history.forward();
    document.frmRedirect.submit();
</script>
</html>