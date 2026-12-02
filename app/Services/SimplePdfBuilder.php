<?php

namespace App\Services;

/**
 * Pure-PHP valid PDF 1.4 builder with Petra branding header for authorized exports.
 */
class SimplePdfBuilder
{
    public static function build(string $title, string $subtitle, array $lines): string
    {
        $sanitized = static function (string $text): string {
            $ascii = iconv('UTF-8', 'ASCII//TRANSLIT//IGNORE', $text);
            if ($ascii === false) {
                $ascii = preg_replace('/[^\x20-\x7E]/', ' ', $text) ?? '';
            }

            return str_replace(['\\', '(', ')'], ['\\\\', '\\(', '\\)'], $ascii);
        };

        $contentLines = [];
        $contentLines[] = 'BT';
        $contentLines[] = '/F1 16 Tf';
        $contentLines[] = '50 760 Td';
        $contentLines[] = '('.$sanitized('PETRA CHURCH CRM - '.$title).') Tj';
        $contentLines[] = '/F1 10 Tf';
        $contentLines[] = '0 -18 Td';
        $contentLines[] = '('.$sanitized($subtitle).') Tj';
        $contentLines[] = '0 -18 Td';

        $y = 724;
        $pages = [];
        $currentStream = implode("\n", $contentLines)."\n";

        foreach ($lines as $line) {
            $wrapped = wordwrap((string) $line, 92, "\n", true);
            foreach (explode("\n", $wrapped) as $segment) {
                if ($y < 60) {
                    $currentStream .= "ET\n";
                    $pages[] = $currentStream;
                    $y = 750;
                    $currentStream = "BT\n/F1 10 Tf\n50 750 Td\n";
                }
                $currentStream .= '('.$sanitized($segment).") Tj\n0 -14 Td\n";
                $y -= 14;
            }
        }

        $currentStream .= "ET\n";
        $pages[] = $currentStream;

        $objects = [];
        $objects[] = '1 0 obj << /Type /Catalog /Pages 2 0 R >> endobj';
        $pageObjectIds = [];
        $nextId = 4; // 3 is font

        $pageObjects = [];
        foreach ($pages as $stream) {
            $pageId = $nextId++;
            $contentId = $nextId++;
            $pageObjectIds[] = $pageId.' 0 R';
            $pageObjects[] = "{$pageId} 0 obj << /Type /Page /Parent 2 0 R /MediaBox [0 0 612 792] /Resources << /Font << /F1 3 0 R >> >> /Contents {$contentId} 0 R >> endobj";
            $len = strlen($stream);
            $pageObjects[] = "{$contentId} 0 obj << /Length {$len} >> stream\n{$stream}endstream endobj";
        }

        $kids = implode(' ', $pageObjectIds);
        $count = count($pageObjectIds);
        $objects[] = "2 0 obj << /Type /Pages /Kids [{$kids}] /Count {$count} >> endobj";
        $objects[] = '3 0 obj << /Type /Font /Subtype /Type1 /BaseFont /Helvetica >> endobj';
        $objects = array_merge($objects, $pageObjects);

        $pdf = "%PDF-1.4\n";
        $offsets = [0];
        foreach ($objects as $obj) {
            $offsets[] = strlen($pdf);
            $pdf .= $obj."\n";
        }
        $xrefPos = strlen($pdf);
        $totalObjs = count($objects) + 1;
        $pdf .= "xref\n0 {$totalObjs}\n";
        $pdf .= "0000000000 65535 f \n";
        for ($i = 1; $i < $totalObjs; $i++) {
            $pdf .= sprintf("%010d 00000 n \n", $offsets[$i]);
        }
        $pdf .= "trailer << /Size {$totalObjs} /Root 1 0 R >>\nstartxref\n{$xrefPos}\n%%EOF";

        return $pdf;
    }
}
