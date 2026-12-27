<?php

declare(strict_types=1);

require_once __DIR__.'/lib/fpdf/fpdf.php';

final class CommercialPdfDocument extends FPDF
{
    private string $docTitle;

    public function __construct(string $docTitle)
    {
        parent::__construct('P', 'mm', 'Letter');
        $this->docTitle = $docTitle;
        $this->SetAutoPageBreak(true, 22);
        $this->SetMargins(16, 18, 16);
    }

    public function Header(): void
    {
        $this->SetFont('Helvetica', 'B', 14);
        $this->SetTextColor(28, 25, 21);
        $this->SetXY(16, 12);
        $this->Cell(50, 8, $this->latin('WCodex'), 0, 0, 'L');

        $this->SetFont('Helvetica', 'B', 11);
        $this->SetTextColor(138, 98, 50);
        $this->SetXY(110, 11);
        $this->Cell(84, 5, $this->latin('WCodex Innovation Software Solution'), 0, 2, 'R');
        $this->SetFont('Helvetica', '', 8);
        $this->SetTextColor(109, 100, 91);
        $this->Cell(84, 4, $this->latin('Centra · Arzen · Forjatech'), 0, 1, 'R');

        $this->SetDrawColor(138, 98, 50);
        $this->SetLineWidth(0.6);
        $this->Line(16, 26, 200, 26);
        $this->SetY(30);
    }

    public function Footer(): void
    {
        $this->SetY(-18);
        $this->SetDrawColor(228, 221, 210);
        $this->SetLineWidth(0.3);
        $this->Line(16, $this->GetY(), 200, $this->GetY());
        $this->Ln(2);
        $this->SetFont('Helvetica', '', 7);
        $this->SetTextColor(109, 100, 91);
        $this->Cell(120, 4, $this->latin('WCodex · '.$this->docTitle), 0, 0, 'L');
        $this->Cell(64, 4, $this->latin('p. '.$this->PageNo()), 0, 0, 'R');
    }

    public function titleBlock(string $title, string $city, string $date, string $directedTo, string $subject): void
    {
        $this->SetFont('Helvetica', 'B', 16);
        $this->SetTextColor(28, 25, 21);
        $this->MultiCell(178, 8, $this->latin($title), 0, 'L');
        $this->Ln(2);
        $this->SetFont('Helvetica', '', 9);
        $this->SetTextColor(109, 100, 91);
        $this->Cell(178, 5, $this->latin($city.', '.$date), 0, 1, 'L');
        $this->Ln(1);
        $this->SetFont('Helvetica', 'B', 9);
        $this->SetTextColor(28, 25, 21);
        $this->Cell(28, 5, $this->latin('Dirigido a:'), 0, 0, 'L');
        $this->SetFont('Helvetica', '', 9);
        $this->MultiCell(150, 5, $this->latin($directedTo), 0, 'L');
        $this->SetFont('Helvetica', 'B', 9);
        $this->Cell(28, 5, $this->latin('Asunto:'), 0, 0, 'L');
        $this->SetFont('Helvetica', '', 9);
        $this->MultiCell(150, 5, $this->latin($subject), 0, 'L');
        $this->Ln(3);
    }

    public function section(string $heading, string $body, bool $highlight = false): void
    {
        if ($highlight) {
            $this->highlightSection($heading, $body);

            return;
        }
        if ($this->GetY() > 240) {
            $this->AddPage();
        }
        $this->SetFont('Helvetica', 'B', 11);
        $this->SetTextColor(28, 25, 21);
        $this->Cell(178, 6, $this->latin($heading), 0, 1, 'L');
        $this->SetFont('Helvetica', '', 9.5);
        $this->SetTextColor(51, 45, 40);
        $this->MultiCell(178, 5, $this->latin($body), 0, 'J');
        $this->Ln(3);
    }

    public function highlightSection(string $heading, string $body): void
    {
        if ($this->GetY() > 220) {
            $this->AddPage();
        }
        $x = 16.0;
        $w = 178.0;
        $inner = 168.0;
        $padX = 7.0;
        $titleH = 9.0;
        $y0 = $this->GetY();
        $latinBody = $this->latin($body);
        $this->SetFont('Helvetica', '', 9.5);
        $bodyH = $this->measureMultiCellHeight($inner, 5, $latinBody) + 6;
        $totalH = $titleH + $bodyH;
        if ($y0 + $totalH > 255) {
            $this->AddPage();
            $y0 = $this->GetY();
        }
        $this->SetFillColor(246, 243, 238);
        $this->SetDrawColor(228, 221, 210);
        $this->Rect($x, $y0, $w, $totalH, 'DF');
        $this->SetFillColor(138, 98, 50);
        $this->Rect($x, $y0, $w, $titleH, 'F');
        $this->SetFillColor(92, 62, 29);
        $this->Rect($x, $y0, 2.2, $totalH, 'F');
        $this->SetXY($x + $padX, $y0 + 2.2);
        $this->SetFont('Helvetica', 'B', 10);
        $this->SetTextColor(255, 255, 255);
        $this->Cell($inner, 5, $this->latin(mb_strtoupper($heading, 'UTF-8')), 0, 1, 'L');
        $this->SetXY($x + $padX, $y0 + $titleH + 3);
        $this->SetFont('Helvetica', '', 9.5);
        $this->SetTextColor(51, 45, 40);
        $this->MultiCell($inner, 5, $latinBody, 0, 'J');
        $this->SetY($y0 + $totalH);
        $this->Ln(3);
    }

    public function productImage(string $path, string $caption): void
    {
        if (!is_file($path)) {
            return;
        }
        $this->ensureSpace(62);
        $this->Image($path, 16, $this->GetY(), 178, 52);
        $this->Ln(54);
        $this->SetFont('Helvetica', '', 8);
        $this->SetTextColor(109, 100, 91);
        $this->Cell(178, 4, $this->latin($caption), 0, 1, 'L');
        $this->Ln(2);
    }

    public function catalogTable(string $title, string $hint, array $rows): void
    {
        $this->ensureSpace(28);
        $this->SetFont('Helvetica', 'B', 11);
        $this->SetTextColor(28, 25, 21);
        $this->Cell(178, 7, $this->latin($title), 0, 1, 'L');
        $this->SetFont('Helvetica', '', 8.5);
        $this->SetTextColor(109, 100, 91);
        $this->MultiCell(178, 4.5, $this->latin($hint), 0, 'L');
        $this->Ln(1);
        $widths = [28, 52, 22, 46, 30];
        $this->tableHeader(['Plan', 'Rango', 'Dto.', 'Por unidad', 'Desde'], $widths);
        foreach ($rows as $row) {
            $this->ensureSpace(8);
            $this->SetDrawColor(228, 221, 210);
            $this->SetTextColor(28, 25, 21);
            $this->SetFont('Helvetica', '', 7.5);
            $cells = [$row['plan'], $row['range'], $row['discount'], $row['unit'], $row['from']];
            $aligns = ['L', 'L', 'C', 'R', 'R'];
            foreach ($cells as $i => $cell) {
                $this->Cell($widths[$i], 6, $this->latin((string) $cell), 1, $i === count($cells) - 1 ? 1 : 0, $aligns[$i]);
            }
        }
        $this->Ln(3);
    }

    public function quoteTable(array $lines): void
    {
        $widths = [62, 42, 32, 42];
        $this->tableHeader(['Concepto', 'Cantidad', 'Plan', 'Valor'], $widths);
        foreach ($lines as $line) {
            $this->ensureSpace(8);
            $this->SetDrawColor(228, 221, 210);
            $this->SetFont('Helvetica', '', 8);
            $this->SetTextColor(28, 25, 21);
            $this->Cell($widths[0], 6, $this->latin((string) $line['label']), 1, 0, 'L');
            $this->Cell($widths[1], 6, $this->latin((string) $line['qty']), 1, 0, 'C');
            $this->Cell($widths[2], 6, $this->latin((string) $line['metal']), 1, 0, 'C');
            $this->Cell($widths[3], 6, $this->latin(plan_money_amount((float) $line['amount'])), 1, 1, 'R');
        }
    }

    public function totalsBlock(float $catalog, float $commercial, string $note): void
    {
        $this->Ln(2);
        $this->SetFont('Helvetica', '', 9);
        $this->SetTextColor(109, 100, 91);
        $this->Cell(120, 6, $this->latin('Total catálogo'), 0, 0, 'R');
        $this->SetFont('Helvetica', 'B', 9);
        $this->SetTextColor(28, 25, 21);
        $this->Cell(58, 6, $this->latin(plan_money_amount($catalog)), 0, 1, 'R');
        $this->Ln(1);
        $this->SetFillColor(138, 98, 50);
        $this->SetTextColor(255, 255, 255);
        $this->SetFont('Helvetica', 'B', 11);
        $this->Cell(120, 9, $this->latin('Total comercial de esta cotización'), 1, 0, 'L', true);
        $this->Cell(58, 9, $this->latin(plan_money_amount($commercial)), 1, 1, 'R', true);
        if (trim($note) !== '') {
            $this->Ln(2);
            $this->SetTextColor(109, 100, 91);
            $this->SetFont('Helvetica', '', 8.5);
            $this->MultiCell(178, 4.5, $this->latin('Nota comercial: '.$note), 0, 'L');
        }
        $this->Ln(3);
    }

    public function presenterBlock(string $name, string $role, string $phone, string $email): void
    {
        if ($this->GetY() > 230) {
            $this->AddPage();
        }
        $this->Ln(2);
        $this->SetFont('Helvetica', '', 9);
        $this->SetTextColor(109, 100, 91);
        $this->Cell(178, 5, $this->latin('Atentamente,'), 0, 1, 'L');
        $this->Ln(2);
        $this->SetFont('Helvetica', 'B', 11);
        $this->SetTextColor(28, 25, 21);
        $this->Cell(178, 5, $this->latin($name), 0, 1, 'L');
        $this->SetFont('Helvetica', '', 9);
        $this->SetTextColor(109, 100, 91);
        if ($role !== '') {
            $this->Cell(178, 4.5, $this->latin($role), 0, 1, 'L');
        }
        if (trim($phone) !== '') {
            $this->Cell(178, 4.5, $this->latin($phone), 0, 1, 'L');
        }
        if (trim($email) !== '') {
            $this->Cell(178, 4.5, $this->latin($email), 0, 1, 'L');
        }
        $this->Cell(178, 4.5, $this->latin('WCodex · Centra, Arzen y Forjatech'), 0, 1, 'L');
    }

    public function tableHeader(array $cols, array $widths): void
    {
        $this->SetFillColor(138, 98, 50);
        $this->SetDrawColor(113, 73, 25);
        $this->SetTextColor(255, 255, 255);
        $this->SetFont('Helvetica', 'B', 8);
        foreach ($cols as $i => $col) {
            $this->Cell($widths[$i], 7, $this->latin($col), 1, 0, 'C', true);
        }
        $this->Ln();
        $this->SetTextColor(28, 25, 21);
        $this->SetFont('Helvetica', '', 8);
    }

    public function ensureSpace(float $mm): void
    {
        if ($this->GetY() + $mm > 255) {
            $this->AddPage();
        }
    }

    public function latin(string $text): string
    {
        $converted = @iconv('UTF-8', 'ISO-8859-1//TRANSLIT', $text);

        return $converted !== false ? $converted : $text;
    }

    private function measureMultiCellHeight(float $width, float $lineHeight, string $latinText): float
    {
        $lines = 0;
        foreach (preg_split('/\r\n|\r|\n/', $latinText) ?: [''] as $paragraph) {
            $paragraph = trim($paragraph);
            if ($paragraph === '') {
                $lines++;
                continue;
            }
            $words = preg_split('/\s+/', $paragraph) ?: [];
            $line = '';
            foreach ($words as $word) {
                $trial = $line === '' ? $word : $line.' '.$word;
                if ($this->GetStringWidth($trial) <= $width) {
                    $line = $trial;
                } else {
                    $lines++;
                    $line = $word;
                }
            }
            if ($line !== '') {
                $lines++;
            }
        }

        return max(1, $lines) * $lineHeight;
    }
}

function commercial_pdf_download(string $binary, string $filename): void
{
    header('Content-Type: application/pdf');
    header('Content-Disposition: attachment; filename="'.$filename.'"');
    header('Content-Length: '.strlen($binary));
    echo $binary;
    exit;
}

/** @param list<string> $codes */
function commercial_pdf_proposal(array $data, array $codes, string $cycle): string
{
    $pdf = new CommercialPdfDocument('Propuesta comercial');
    $pdf->AddPage();
    $pdf->titleBlock(
        'Propuesta comercial',
        $data['city'],
        commercial_date_label($data['date']),
        $data['directed_to'],
        $data['subject'],
    );
    $pdf->section('Introducción', $data['introduction']);
    $pdf->section('Lo que destaca', $data['highlight'], true);
    foreach ($codes as $code) {
        $info = commercial_products()[$code];
        $pdf->ensureSpace(20);
        $pdf->SetFont('Helvetica', 'B', 12);
        $pdf->SetTextColor(28, 25, 21);
        $pdf->Cell(178, 7, $pdf->latin($info['name']), 0, 1, 'L');
        $pdf->SetFont('Helvetica', '', 9);
        $pdf->SetTextColor(51, 45, 40);
        $pdf->MultiCell(178, 5, $pdf->latin($info['summary']), 0, 'L');
        $pdf->Ln(1);
        $image = commercial_product_image_path($code);
        if ($image !== '') {
            $pdf->productImage($image, $info['name'].' · '.$info['summary']);
        }
        foreach (commercial_catalog_tables($code, $cycle) as $table) {
            $pdf->catalogTable($table['title'].' · '.ucfirst(commercial_period_word($cycle)), $table['hint'], $table['rows']);
        }
    }
    $pdf->section('Conclusiones', $data['conclusions']);
    $pdf->presenterBlock($data['presenter_name'], $data['presenter_role'], $data['presenter_phone'], $data['presenter_email']);

    return $pdf->Output('S');
}

function commercial_pdf_quote(array $data, array $calc, float $total, string $cycle): string
{
    $pdf = new CommercialPdfDocument('Cotización comercial');
    $pdf->AddPage();
    $pdf->titleBlock(
        'Cotización comercial',
        $data['city'],
        commercial_date_label($data['date']),
        $data['directed_to'],
        $data['subject'],
    );
    $pdf->section('Introducción', $data['introduction']);
    $pdf->section('Lo que destaca', $data['highlight'], true);
    $pdf->SetFont('Helvetica', 'B', 11);
    $pdf->SetTextColor(28, 25, 21);
    $pdf->Cell(178, 7, $pdf->latin('Detalle del plan cotizado'), 0, 1, 'L');
    $pdf->SetFont('Helvetica', '', 8.5);
    $pdf->SetTextColor(109, 100, 91);
    $pdf->MultiCell(178, 4.5, $pdf->latin('Productos: '.commercial_product_names($calc['codes']).'. Periodicidad '.commercial_period_word($cycle).'.'), 0, 'L');
    $pdf->Ln(2);
    $pdf->quoteTable($calc['lines']);
    $pdf->totalsBlock($calc['catalog'], $total, (string) ($data['commercial_note'] ?? ''));
    $pdf->section('Conclusiones', $data['conclusions']);
    $pdf->presenterBlock($data['presenter_name'], $data['presenter_role'], $data['presenter_phone'], $data['presenter_email']);

    return $pdf->Output('S');
}
