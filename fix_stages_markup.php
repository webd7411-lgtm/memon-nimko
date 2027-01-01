<?php
// One-time repair: remove leftover patch-script text and move the Stages modal out of the Move form.
$path = 'resources/views/admin_panel/production/batch_routing.blade.php';
$f = file_get_contents($path);
$crlf = strpos($f, "\r\n") !== false;
$f = str_replace("\r\n", "\n", $f);

$stagesStartMarker = "{{-- \u{2550}\u{2550}\u{2550}\u{2550}\u{2550}\u{2550}\u{2550}\u{2550}\u{2550}\u{2550} MODAL 4: PRODUCTION STAGES MANAGER \u{2550}\u{2550}\u{2550}\u{2550}\u{2550}\u{2550}\u{2550}\u{2550}\u{2550}\u{2550} --}}\n";
$boundary = "{{-- \u{2550}\u{2550}\u{2550}\u{2550}\u{2550}\u{2550}\u{2550}\u{2550}\u{2550}\u{2550} MODAL 3: CUSTOM CONTAINERS MANAGER \u{2550}\u{2550}\u{2550}\u{2550}\u{2550}\u{2550}\u{2550}\u{2550}\u{2550}\u{2550} --}}\n            </div>\n";

$posStart = strpos($f, $stagesStartMarker);
if ($posStart === false) {
    exit("stages marker not found\n");
}
$posBoundary = strpos($f, $boundary, $posStart);
if ($posBoundary === false) {
    exit("boundary not found\n");
}

$stagesBlock = substr($f, $posStart, $posBoundary - $posStart);
$before = substr($f, 0, $posStart);
$after = substr($f, $posBoundary + strlen($boundary));

// Remove the leftover patch-script text that sits before the stages modal.
$junkPos = strpos($before, "\nOLD];\n");
if ($junkPos === false) {
    exit("junk anchor not found\n");
}
$before = substr($before, 0, $junkPos) . "\n            </div>\n\n";

// Keep exactly the modal markup in the block (cut anything after it that is not the modal).
$doc = $before . "            <div class=\"col-md-6\">\n" . $after;

// Put the stages modal before the containers modal.
$anchor = "{{-- \u{2550}\u{2550}\u{2550}\u{2550}\u{2550}\u{2550}\u{2550}\u{2550}\u{2550}\u{2550} MODAL 3: CUSTOM CONTAINERS MANAGER \u{2550}\u{2550}\u{2550}\u{2550}\u{2550}\u{2550}\u{2550}\u{2550}\u{2550}\u{2550} --}}\n<div class=\"modal fade\" id=\"containersModal\"";
if (strpos($doc, $anchor) === false) {
    exit("containers modal anchor not found\n");
}
$doc = str_replace($anchor, $stagesBlock . $anchor, $doc);

if (strpos($doc, "OLD];") !== false || strpos($doc, '$replacements[]') !== false || strpos($doc, "<<<'OLD'") !== false) {
    exit("junk still present\n");
}

$doc = str_replace("\n", "\r\n", $doc);
file_put_contents($path, $doc);
echo "repaired\n";
