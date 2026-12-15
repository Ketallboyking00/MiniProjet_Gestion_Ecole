<?php
// =====================================================================
//  Générateur PDF minimaliste (format A4), sans dépendance externe.
//  Polices standard Helvetica (encodage Windows-1252), unités : mm.
// =====================================================================

class DocumentPdf
{
    private float $largeurPage;
    private float $hauteurPage;
    private array $pages = [];
    private int $page = 0;

    // Police courante
    private string $style = '';
    private float $taille = 10.0;
    private array $couleurTexte = [15, 23, 42];

    // Largeurs des glyphes (millièmes d'em) pour les codes Windows-1252 32 à 255
    private static array $largeurs = [
        ''   => [278,278,355,556,556,889,667,191,333,333,389,584,278,333,278,278,556,556,556,556,556,556,556,556,556,556,278,278,584,584,584,556,1015,667,667,722,722,667,611,778,722,278,500,667,556,833,722,778,667,778,722,667,611,722,667,944,667,667,611,278,278,278,469,556,333,556,556,500,556,556,278,556,556,222,222,500,222,833,556,556,556,556,333,500,278,556,500,722,500,500,500,334,260,334,584,278,278,556,278,278,278,278,278,278,278,278,278,278,278,556,278,556,556,278,278,278,278,278,278,278,278,278,278,278,278,556,278,278,278,333,556,556,556,556,260,556,333,737,370,556,584,333,737,333,400,584,333,333,333,556,537,278,333,333,365,556,834,834,834,611,667,667,667,667,667,667,1000,722,667,667,667,667,278,278,278,278,722,722,778,778,778,778,778,584,778,722,722,722,722,667,667,611,556,556,556,556,556,556,889,500,556,556,556,556,278,278,278,278,556,556,556,556,556,556,556,584,611,556,556,556,556,500,556,500],
        'B'  => [278,333,474,556,556,889,722,238,333,333,389,584,278,333,278,278,556,556,556,556,556,556,556,556,556,556,333,333,584,584,584,611,975,722,722,722,722,667,611,778,722,278,556,722,611,833,722,778,667,778,722,667,611,722,667,944,667,667,611,333,278,333,584,556,333,556,611,556,611,556,333,611,611,278,278,556,278,889,611,611,611,611,389,556,333,611,556,778,556,556,500,389,280,389,584,278,278,611,278,278,278,278,278,278,278,278,278,278,278,611,278,611,611,278,278,278,278,278,278,278,278,278,278,278,278,611,278,278,278,333,556,556,556,556,280,556,333,737,370,556,584,333,737,333,400,584,333,333,333,611,556,278,333,333,365,556,834,834,834,611,722,722,722,722,722,722,1000,722,667,667,667,667,278,278,278,278,722,722,778,778,778,778,778,584,778,722,722,722,722,667,667,611,556,556,556,556,556,556,889,556,556,556,556,556,278,278,278,278,611,611,611,611,611,611,611,584,611,611,611,611,611,556,611,556],
        'I'  => [278,278,355,556,556,889,667,191,333,333,389,584,278,333,278,278,556,556,556,556,556,556,556,556,556,556,278,278,584,584,584,556,1015,667,667,722,722,667,611,778,722,278,500,667,556,833,722,778,667,778,722,667,611,722,667,944,667,667,611,278,278,278,469,556,333,556,556,500,556,556,278,556,556,222,222,500,222,833,556,556,556,556,333,500,278,556,500,722,500,500,500,334,260,334,584,278,278,556,278,278,278,278,278,278,278,278,278,278,278,556,278,556,556,278,278,278,278,278,278,278,278,278,278,278,278,556,278,278,278,333,556,556,556,556,260,556,333,737,370,556,584,333,737,333,400,584,333,333,333,556,537,278,333,333,365,556,834,834,834,611,667,667,667,667,667,667,1000,722,667,667,667,667,278,278,278,278,722,722,778,778,778,778,778,584,778,722,722,722,722,667,667,611,556,556,556,556,556,556,889,500,556,556,556,556,278,278,278,278,556,556,556,556,556,556,556,584,611,556,556,556,556,500,556,500],
        'BI' => [278,333,474,556,556,889,722,238,333,333,389,584,278,333,278,278,556,556,556,556,556,556,556,556,556,556,333,333,584,584,584,611,975,722,722,722,722,667,611,778,722,278,556,722,611,833,722,778,667,778,722,667,611,722,667,944,667,667,611,333,278,333,584,556,333,556,611,556,611,556,333,611,611,278,278,556,278,889,611,611,611,611,389,556,333,611,556,778,556,556,500,389,280,389,584,278,278,611,278,278,278,278,278,278,278,278,278,278,278,611,278,611,611,278,278,278,278,278,278,278,278,278,278,278,278,611,278,278,278,333,556,556,556,556,280,556,333,737,370,556,584,333,737,333,400,584,333,333,333,611,556,278,333,333,365,556,834,834,834,611,722,722,722,722,722,722,1000,722,667,667,667,667,278,278,278,278,722,722,778,778,778,778,778,584,778,722,722,722,722,667,667,611,556,556,556,556,556,556,889,556,556,556,556,556,278,278,278,278,611,611,611,611,611,611,611,584,611,611,611,611,611,556,611,556],
    ];

    private static array $nomsPolices = [
        ''   => 'F1',
        'B'  => 'F2',
        'I'  => 'F3',
        'BI' => 'F4',
    ];

    public function __construct(float $largeur = 210.0, float $hauteur = 297.0)
    {
        $this->largeurPage = $largeur;
        $this->hauteurPage = $hauteur;
        $this->ajouterPage();
    }

    public function largeurPage(): float
    {
        return $this->largeurPage;
    }

    public function hauteurPage(): float
    {
        return $this->hauteurPage;
    }

    public function nombreDePages(): int
    {
        return count($this->pages);
    }

    public function ajouterPage(): void
    {
        $this->pages[] = '';
        $this->page = count($this->pages) - 1;
    }

    // ---------- Conversions mm → points ----------

    private function x(float $mm): string
    {
        return number_format($mm * 72 / 25.4, 2, '.', '');
    }

    private function y(float $mm): string
    {
        return number_format(($this->hauteurPage - $mm) * 72 / 25.4, 2, '.', '');
    }

    private function pt(float $mm): string
    {
        return number_format($mm * 72 / 25.4, 2, '.', '');
    }

    private static function hexVersRgb(string $hex): array
    {
        $hex = ltrim($hex, '#');
        if (strlen($hex) === 3) {
            $hex = $hex[0] . $hex[0] . $hex[1] . $hex[1] . $hex[2] . $hex[2];
        }
        return [hexdec(substr($hex, 0, 2)), hexdec(substr($hex, 2, 2)), hexdec(substr($hex, 4, 2))];
    }

    private static function couleurOp(array $rgb, string $operateur): string
    {
        return number_format($rgb[0] / 255, 3, '.', '') . ' ' . number_format($rgb[1] / 255, 3, '.', '')
            . ' ' . number_format($rgb[2] / 255, 3, '.', '') . ' ' . $operateur . "\n";
    }

    private static function encoder(string $texte): string
    {
        $converti = @iconv('UTF-8', 'Windows-1252//TRANSLIT', $texte);
        if ($converti === false) {
            $converti = preg_replace('/[^\x20-\x7E]/', '?', $texte);
        }
        return str_replace(['\\', '(', ')'], ['\\\\', '\\(', '\\)'], $converti);
    }

    private function ecrire(string $morceau): void
    {
        $this->pages[$this->page] .= $morceau;
    }

    // ---------- Texte ----------

    public function police(float $taille = 10.0, string $style = '', array $couleur = [15, 23, 42]): void
    {
        $this->taille = $taille;
        $this->style = isset(self::$largeurs[$style]) ? $style : '';
        $this->couleurTexte = $couleur;
    }

    public function largeurTexte(string $texte): float
    {
        $octets = @iconv('UTF-8', 'Windows-1252//TRANSLIT', $texte);
        if ($octets === false) {
            $octets = $texte;
        }
        $table = self::$largeurs[$this->style];
        $total = 0;
        for ($i = 0, $n = strlen($octets); $i < $n; $i++) {
            $c = ord($octets[$i]);
            if ($c >= 32 && $c <= 255) {
                $total += $table[$c - 32];
            }
        }
        return $total * $this->taille / 1000 * 25.4 / 72;
    }

    // Écrit un texte sur une ligne ; $y est la ligne de base (mm depuis le haut).
    // $align : 'L' (à partir de $x), 'C' ou 'R' (dans la zone $x .. $x + $largeur).
    public function texte(float $x, float $y, string $texte, string $align = 'L', float $largeur = 0.0): float
    {
        $l = $this->largeurTexte($texte);
        if ($align === 'C') {
            $x += $largeur / 2 - $l / 2;
        } elseif ($align === 'R') {
            $x += $largeur - $l;
        }
        $this->ecrire(sprintf(
            "BT /%s %s Tf %s1 0 0 1 %s %s Tm (%s) Tj ET\n",
            self::$nomsPolices[$this->style],
            number_format($this->taille, 2, '.', ''),
            self::couleurOp($this->couleurTexte, 'rg'),
            $this->x($x),
            $this->y($y),
            self::encoder($texte)
        ));
        return $l;
    }

    // Découpe un texte en lignes qui tiennent dans $largeurMax (police courante)
    public function decouperTexte(string $texte, float $largeurMax): array
    {
        $lignes = [];
        foreach (preg_split('/\R/', $texte) as $paragraphe) {
            $mots = preg_split('/\s+/u', trim($paragraphe), -1, PREG_SPLIT_NO_EMPTY) ?: [];
            $ligne = '';
            foreach ($mots as $mot) {
                $essai = $ligne === '' ? $mot : $ligne . ' ' . $mot;
                if ($ligne !== '' && $this->largeurTexte($essai) > $largeurMax) {
                    $lignes[] = $ligne;
                    $ligne = $mot;
                } else {
                    $ligne = $essai;
                }
            }
            $lignes[] = $ligne;
        }
        return $lignes;
    }

    // ---------- Formes ----------

    private function cheminArrondi(float $x, float $y, float $l, float $h, float $r): string
    {
        $c = $r * 0.4477;
        $pt = function (float $px, float $py): string {
            return $this->x($px) . ' ' . $this->y($py);
        };
        $s = $pt($x + $r, $y) . " m\n";
        $s .= $pt($x + $l - $r, $y) . " l\n";
        $s .= $pt($x + $l - $r + $c, $y) . ' ' . $pt($x + $l, $y + $r - $c) . ' ' . $pt($x + $l, $y + $r) . " c\n";
        $s .= $pt($x + $l, $y + $h - $r) . " l\n";
        $s .= $pt($x + $l, $y + $h - $r + $c) . ' ' . $pt($x + $l - $r + $c, $y + $h) . ' ' . $pt($x + $l - $r, $y + $h) . " c\n";
        $s .= $pt($x + $r, $y + $h) . " l\n";
        $s .= $pt($x + $r - $c, $y + $h) . ' ' . $pt($x, $y + $h - $r + $c) . ' ' . $pt($x, $y + $h - $r) . " c\n";
        $s .= $pt($x, $y + $r) . " l\n";
        $s .= $pt($x, $y + $r - $c) . ' ' . $pt($x + $r - $c, $y) . ' ' . $pt($x + $r, $y) . " c\n";
        $s .= "h\n";
        return $s;
    }

    public function rectangle(
        float $x,
        float $y,
        float $l,
        float $h,
        ?string $remplissage = '#ffffff',
        ?string $bordure = null,
        float $epaisseur = 0.2,
        float $rayon = 0.0
    ): void {
        if ($l <= 0 || $h <= 0) {
            return;
        }
        $ops = '';
        $peinture = '';
        if ($remplissage !== null) {
            $ops .= self::couleurOp(self::hexVersRgb($remplissage), 'rg');
            $peinture = 'f';
        }
        if ($bordure !== null) {
            $ops .= self::couleurOp(self::hexVersRgb($bordure), 'RG');
            $ops .= number_format($epaisseur, 2, '.', '') . " w\n";
            $peinture = $peinture === 'f' ? 'B' : 'S';
        }
        if ($peinture === '') {
            return;
        }
        $rayon = min($rayon, $l / 2, $h / 2);
        if ($rayon > 0.01) {
            $chemin = $this->cheminArrondi($x, $y, $l, $h, $rayon);
        } else {
            $chemin = $this->x($x) . ' ' . $this->y($y + $h) . ' ' . $this->pt($l) . ' ' . $this->pt($h) . " re\n";
        }
        $this->ecrire($ops . $chemin . $peinture . "\n");
    }

    public function ligne(float $x1, float $y1, float $x2, float $y2, string $couleur = '#e2e8f0', float $epaisseur = 0.2): void
    {
        $this->ecrire(
            self::couleurOp(self::hexVersRgb($couleur), 'RG')
            . number_format($epaisseur, 2, '.', '') . " w\n"
            . $this->x($x1) . ' ' . $this->y($y1) . ' m ' . $this->x($x2) . ' ' . $this->y($y2) . " l S\n"
        );
    }

    // ---------- Assemblage du fichier PDF ----------

    public function sortir(): string
    {
        $objets = [];
        $objets[1] = '<< /Type /Catalog /Pages 2 0 R >>';
        $objets[3] = '<< /Type /Font /Subtype /Type1 /BaseFont /Helvetica /Encoding /WinAnsiEncoding >>';
        $objets[4] = '<< /Type /Font /Subtype /Type1 /BaseFont /Helvetica-Bold /Encoding /WinAnsiEncoding >>';
        $objets[5] = '<< /Type /Font /Subtype /Type1 /BaseFont /Helvetica-Oblique /Encoding /WinAnsiEncoding >>';
        $objets[6] = '<< /Type /Font /Subtype /Type1 /BaseFont /Helvetica-BoldOblique /Encoding /WinAnsiEncoding >>';

        $ressources = '<< /Font << /F1 3 0 R /F2 4 0 R /F3 5 0 R /F4 6 0 R >> >>';
        $kids = [];
        $flux = [];
        $numero = 7;
        foreach ($this->pages as $contenu) {
            $idPage = $numero++;
            $idContenu = $numero++;
            $kids[] = $idPage . ' 0 R';
            $objets[$idPage] = '<< /Type /Page /Parent 2 0 R /MediaBox [0 0 ' . $this->pt($this->largeurPage) . ' ' . $this->pt($this->hauteurPage)
                . '] /Resources ' . $ressources . ' /Contents ' . $idContenu . ' 0 R >>';
            $flux[$idContenu] = $contenu . "\n";
        }
        $objets[2] = '<< /Type /Pages /Kids [' . implode(' ', $kids) . '] /Count ' . count($this->pages) . ' >>';

        $pdf = "%PDF-1.4\n%\xE2\xE3\xCF\xD3\n";
        $offsets = [];
        $max = $numero - 1;
        for ($i = 1; $i <= $max; $i++) {
            $offsets[$i] = strlen($pdf);
            if (isset($flux[$i])) {
                $pdf .= $i . " 0 obj\n<< /Length " . strlen($flux[$i]) . " >>\nstream\n" . $flux[$i] . "endstream\nendobj\n";
            } elseif (isset($objets[$i])) {
                $pdf .= $i . " 0 obj\n" . $objets[$i] . "\nendobj\n";
            }
        }

        $xref = strlen($pdf);
        $pdf .= 'xref' . "\n0 " . ($max + 1) . "\n0000000000 65535 f \n";
        for ($i = 1; $i <= $max; $i++) {
            $pdf .= sprintf("%010d 00000 n \n", $offsets[$i]);
        }
        $pdf .= 'trailer' . "\n<< /Size " . ($max + 1) . " /Root 1 0 R >>\nstartxref\n" . $xref . "\n%%EOF\n";
        return $pdf;
    }
}
