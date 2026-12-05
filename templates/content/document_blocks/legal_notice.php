<?php $notice = \OCA\Gestion\Service\StoredText::multiline((string)(json_decode($_['configuration'])[0]->mentions_default ?? '')); ?>
<div class="alert-info-custom"><p><span id="mentions_default"><?php
    foreach (preg_split('/\r\n|\r|\n/', $notice) as $index => $line) {
        if ($index > 0) echo '<br>';
        p($line);
    }
?></span></p></div>
