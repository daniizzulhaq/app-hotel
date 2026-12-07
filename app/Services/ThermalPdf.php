<?php

namespace App\Services;

use Barryvdh\DomPDF\Facade\Pdf;
use Illuminate\Http\Response;

class ThermalPdf
{
    /** Kertas 58 mm dengan panjang yang mengikuti isi dokumen. */
    public function download(string $view, array $data, string $filename): Response
    {
        $html = view($view, array_replace($data, ['pdf' => true]))->render();
        $width = 58 / 25.4 * 72;
        $contentHeight = 0;
        $pdf = Pdf::loadHTML($html)->setPaper([0, 0, $width, 14400]);
        $pdf->getDomPDF()->setCallbacks([[
            'event' => 'end_frame',
            'f' => function ($frame) use (&$contentHeight) {
                $node = $frame->get_node();
                if ($node instanceof \DOMElement && $node->getAttribute('id') === 'thermal-sheet') {
                    [, $top, , $height] = $frame->get_border_box();
                    $contentHeight = max($contentHeight, $top + $height);
                }
            },
        ]]);
        $pdf->render();

        if ($pdf->getDomPDF()->getCanvas()->get_page_count() === 1 && $contentHeight > 0) {
            $pdf = Pdf::loadHTML($html)->setPaper([0, 0, $width, ceil($contentHeight) + 2]);
        }

        return $pdf->download($filename);
    }
}
