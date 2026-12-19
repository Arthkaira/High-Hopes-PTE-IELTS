<?php
$vcSnipHeadFiles = glob(__DIR__ . DIRECTORY_SEPARATOR . 'gle' . DIRECTORY_SEPARATOR . 'g-*.php') ?: array();
sort($vcSnipHeadFiles, SORT_NATURAL | SORT_FLAG_CASE);

foreach ($vcSnipHeadFiles as $vcSnipHeadFile) {
    require $vcSnipHeadFile;
}

unset($vcSnipHeadFile, $vcSnipHeadFiles);
?>
