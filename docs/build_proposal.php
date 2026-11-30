<?php
/**
 * Build the semifinal proposal PDF from docs/proposal.md.
 *
 * Formatting follows the STACK 2026 handbook suggestion for proposals:
 *   A4 · 11–12 pt readable font · 1.15 line spacing · 2.5 cm margins
 *   maximum 10 content pages (excluding cover, references, declaration)
 *
 * Approach: a deliberately small Markdown subset -> styled HTML -> Chrome
 * headless print-to-PDF. No Composer dependency, no network fetch, so it runs
 * anywhere the project already runs.
 *
 * Usage:  php docs/build_proposal.php
 */

declare(strict_types=1);

$root = dirname(__DIR__);
$mdFile = $root . '/docs/proposal.md';
$htmlFile = $root . '/docs/proposal.html';
$pdfFile = $root . '/docs/PantauApi-Proposal.pdf';

if (!is_file($mdFile)) {
    fwrite(STDERR, "proposal.md not found\n");
    exit(1);
}

$md = (string)file_get_contents($mdFile);

/* ─── Markdown -> HTML (only the subset this document uses) ─────────────── */

$esc = static fn(string $s): string => htmlspecialchars($s, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');

/** Inline: code, bold, italic, links. */
$inline = static function (string $s) use ($esc): string {
    // Escape first, then apply inline formatting to the escaped text.
    $s = $esc($s);
    $s = preg_replace('/`([^`]+)`/', '<code>$1</code>', $s);
    $s = preg_replace('/\*\*([^*]+)\*\*/', '<strong>$1</strong>', $s);
    $s = preg_replace('/(?<![\*\w])\*([^*\n]+)\*(?![\*\w])/', '<em>$1</em>', $s);
    $s = preg_replace('/\[([^\]]+)\]\(([^)]+)\)/', '<a href="$2">$1</a>', $s);
    return $s;
};

$lines = preg_split("/\r?\n/", $md);
$out = [];
$i = 0;
$n = count($lines);
$inCode = false;
$codeBuf = [];
$listType = null;   // 'ul' | 'ol' | null
$para = [];

$flushPara = static function () use (&$para, &$out, $inline): void {
    if ($para !== []) {
        $out[] = '<p>' . $inline(implode(' ', $para)) . '</p>';
        $para = [];
    }
};

$closeList = static function () use (&$listType, &$out): void {
    if ($listType !== null) {
        $out[] = "</{$listType}>";
        $listType = null;
    }
};

for (; $i < $n; $i++) {
    $line = $lines[$i];
    $trim = trim($line);

    /* Fenced code */
    if (str_starts_with($trim, '```')) {
        if (!$inCode) {
            $flushPara();
            $closeList();
            $inCode = true;
            $codeBuf = [];
        } else {
            $out[] = '<pre>' . $esc(implode("\n", $codeBuf)) . '</pre>';
            $inCode = false;
        }
        continue;
    }
    if ($inCode) {
        $codeBuf[] = $line;
        continue;
    }

    /* Blank line */
    if ($trim === '') {
        $flushPara();
        $closeList();
        continue;
    }

    /* Horizontal rule */
    if (preg_match('/^---+$/', $trim)) {
        $flushPara();
        $closeList();
        $out[] = '<hr>';
        continue;
    }

    /* Headings */
    if (preg_match('/^(#{1,4})\s+(.*)$/', $trim, $m)) {
        $flushPara();
        $closeList();
        $level = strlen($m[1]);
        $text = $inline($m[2]);

        // A lone H1 becomes the cover title; the rest are normal headings.
        if ($level === 1) {
            $out[] = '<h1 class="doc-title">' . $text . '</h1>';
        } elseif ($level === 2) {
            $out[] = '<h2>' . $text . '</h2>';
        } elseif ($level === 3) {
            $out[] = '<h3>' . $text . '</h3>';
        } else {
            $out[] = '<h4>' . $text . '</h4>';
        }
        continue;
    }

    /* Tables */
    if (str_starts_with($trim, '|')) {
        $flushPara();
        $closeList();

        $rows = [];
        while ($i < $n && str_starts_with(trim($lines[$i]), '|')) {
            $rows[] = trim($lines[$i]);
            $i++;
        }
        $i--;

        $cells = static function (string $row): array {
            $row = trim($row);
            $row = trim($row, '|');
            return array_map('trim', explode('|', $row));
        };

        $out[] = '<table>';
        $isHeader = true;
        foreach ($rows as $idx => $row) {
            if (preg_match('/^\|[\s:\-\|]+\|$/', $row)) {
                continue; // separator
            }
            $cols = $cells($row);
            if ($isHeader) {
                $out[] = '<thead><tr>';
                foreach ($cols as $c) {
                    $out[] = '<th>' . $inline($c) . '</th>';
                }
                $out[] = '</tr></thead><tbody>';
                $isHeader = false;
            } else {
                $out[] = '<tr>';
                foreach ($cols as $c) {
                    $out[] = '<td>' . $inline($c) . '</td>';
                }
                $out[] = '</tr>';
            }
        }
        $out[] = '</tbody></table>';
        continue;
    }

    /* Blockquote */
    if (str_starts_with($trim, '>')) {
        $flushPara();
        $closeList();
        $buf = [];
        while ($i < $n && str_starts_with(trim($lines[$i]), '>')) {
            $buf[] = preg_replace('/^\s*>\s?/', '', $lines[$i]);
            $i++;
        }
        $i--;
        $out[] = '<blockquote>' . $inline(implode(' ', $buf)) . '</blockquote>';
        continue;
    }

    /* Ordered list */
    if (preg_match('/^(\d+)\.\s+(.*)$/', $trim, $m)) {
        $flushPara();
        if ($listType !== 'ol') {
            $closeList();
            $out[] = '<ol>';
            $listType = 'ol';
        }
        $out[] = '<li>' . $inline($m[2]) . '</li>';
        continue;
    }

    /* Unordered list */
    if (preg_match('/^[-*]\s+(.*)$/', $trim, $m)) {
        $flushPara();
        if ($listType !== 'ul') {
            $closeList();
            $out[] = '<ul>';
            $listType = 'ul';
        }
        $out[] = '<li>' . $inline($m[1]) . '</li>';
        continue;
    }

    /* Paragraph text (including continuation of a table-less block) */
    $closeList();
    $para[] = $trim;
}

$flushPara();
$closeList();
if ($inCode && $codeBuf !== []) {
    $out[] = '<pre>' . $esc(implode("\n", $codeBuf)) . '</pre>';
}

$body = implode("\n", $out);

/* ─── Document shell ────────────────────────────────────────────────────── */

$css = <<<'CSS'
@page {
  size: A4;
  margin: 25mm;               /* 2.5 cm, per the handbook */
}
@page :first {
  margin: 0;                  /* cover page is full-bleed */
}

* { box-sizing: border-box; }

html { -webkit-print-color-adjust: exact; print-color-adjust: exact; }

body {
  font-family: "Segoe UI", "Helvetica Neue", Arial, sans-serif;
  font-size: 11pt;
  line-height: 1.15;          /* 1.15 spacing, per the handbook */
  color: #1f1b18;
  margin: 0;
  /* Slightly condensed tracking buys density without dropping below the
     readable 11pt floor the handbook asks for. */
  letter-spacing: -.006em;
}

/* ── Cover ────────────────────────────────────────────────────────── */
.cover {
  page-break-after: always;
  height: 297mm;
  padding: 40mm 25mm 25mm;
  background: #14100d;
  color: #fff;
  position: relative;
}
.cover .kicker {
  font-size: 10pt;
  letter-spacing: .18em;
  text-transform: uppercase;
  color: #fb923c;
  margin-bottom: 10mm;
}
.cover h1 {
  font-size: 34pt;
  line-height: 1.05;
  letter-spacing: -.02em;
  margin: 0 0 6mm;
  font-weight: 800;
}
.cover h1 .accent { color: #f97316; }
.cover .sub {
  font-size: 12pt;
  color: rgba(255,255,255,.72);
  max-width: 120mm;
  line-height: 1.4;
  margin-bottom: 18mm;
}
.cover .meta {
  border-top: 1px solid rgba(255,255,255,.18);
  padding-top: 8mm;
  font-size: 10pt;
  line-height: 1.9;
  color: rgba(255,255,255,.78);
}
.cover .meta b { color: #fff; font-weight: 600; }
.cover .mark {
  position: absolute;
  right: 25mm; top: 34mm;
  width: 34mm;
}
.cover .foot {
  position: absolute;
  left: 25mm; right: 25mm; bottom: 22mm;
  font-size: 9pt;
  color: rgba(255,255,255,.45);
  border-top: 1px solid rgba(255,255,255,.14);
  padding-top: 5mm;
}

/* ── Body ─────────────────────────────────────────────────────────── */
h2 {
  font-size: 14pt;
  margin: 6mm 0 2.5mm;
  padding-bottom: 1.5mm;
  border-bottom: 1.5px solid #e7e0d9;
  color: #14100d;
  page-break-after: avoid;
  line-height: 1.2;
}
h2:first-of-type { margin-top: 0; }
h3 {
  font-size: 11.5pt;
  margin: 4.5mm 0 1.5mm;
  color: #14100d;
  page-break-after: avoid;
}
h4 {
  font-size: 10.5pt;
  margin: 3mm 0 1mm;
  color: #3a2f27;
  page-break-after: avoid;
}
p { margin: 0 0 2mm; text-align: justify; }
.doc-title { display: none; }   /* the cover carries the real title */

ul, ol { margin: 0 0 3mm; padding-left: 6mm; }
li { margin-bottom: 1.2mm; }

code {
  font-family: "Consolas", "Menlo", monospace;
  font-size: 9.5pt;
  background: #f7f3ee;
  padding: 0.4mm 1.2mm;
  border-radius: 1mm;
}

pre {
  font-family: "Consolas", "Menlo", monospace;
  font-size: 8pt;
  line-height: 1.25;
  background: #f7f3ee;
  border: 1px solid #e7e0d9;
  border-radius: 1.5mm;
  padding: 3mm 3.5mm;
  overflow: hidden;
  white-space: pre-wrap;
  page-break-inside: avoid;
  margin: 0 0 3mm;
}

table {
  width: 100%;
  border-collapse: collapse;
  font-size: 8.5pt;
  margin: 0 0 3mm;
  /* Long tables may split across pages; forcing them whole leaves large gaps
     that would cost a page for no benefit. The header repeats instead. */
}
thead { display: table-header-group; }
tr { page-break-inside: avoid; }
th {
  background: #f7f3ee;
  text-align: left;
  padding: 1.5mm 2mm;
  border-bottom: 1px solid #d3c8bd;
  font-size: 7.5pt;
  letter-spacing: .04em;
  text-transform: uppercase;
  color: #6b5b4e;
}
td {
  padding: 1.3mm 2mm;
  border-bottom: 1px solid #efe9e2;
  vertical-align: top;
  line-height: 1.18;
}

blockquote {
  margin: 0 0 4mm;
  padding: 3mm 4mm;
  border-left: 3px solid #ea580c;
  background: #fdfbf8;
  font-size: 10pt;
  color: #3a2f27;
  page-break-inside: avoid;
}

hr {
  border: 0;
  border-top: 1px solid #e7e0d9;
  margin: 6mm 0;
}

a { color: #c2410c; text-decoration: none; }

strong { color: #14100d; }
CSS;

/* ─── Split the document: cover from body ───────────────────────────────── */

// The Markdown starts with an H1 + metadata table, then a rule. We render a
// designed cover using those values and let the body start after the first ---.
$coverTitle = 'Pantau Api';
$coverSubtitle = 'Community-Based Forest Fire Reporting and Mitigation';

$metaRows = [
    'Project title'      => 'Pantau Api — Community-Based Forest Fire Reporting and Mitigation',
    'Team name'          => 'Ctrl Alt Delete',
    'Selected case'      => 'Case 2: Stronger Communities and Everyday Services',
    'Team leader'        => 'Farel Yamotaro Hia',
    'Members'            => 'Raymond Ganda Pasaoran Simarmata · Gideon Finsus Siburian',
    'Demonstration area' => 'Bengkalis Regency, Riau Province, Indonesia',
    'Phase'              => 'Semifinal Phase',
];

$metaHtml = '';
foreach ($metaRows as $k => $v) {
    $metaHtml .= '<div><b>' . $esc($k) . ':</b> ' . $esc($v) . '</div>';
}

// Drop the leading metadata block so the body begins at "## 1. Project…"
$bodyStart = strpos($md, '## 1. Project and Team Identity');
if ($bodyStart === false) {
    // Fall back to the first H2 anywhere
    $bodyStart = strpos($md, "\n## ");
}
$bodyMd = $bodyStart !== false ? substr($md, $bodyStart) : $md;

// Re-render only the body portion.
$lines = preg_split("/\r?\n/", $bodyMd);
$out = [];
$i = 0;
$n = count($lines);
$inCode = false;
$codeBuf = [];
$listType = null;
$para = [];

for (; $i < $n; $i++) {
    $line = $lines[$i];
    $trim = trim($line);

    if (str_starts_with($trim, '```')) {
        if (!$inCode) { $flushPara(); $closeList(); $inCode = true; $codeBuf = []; }
        else { $out[] = '<pre>' . $esc(implode("\n", $codeBuf)) . '</pre>'; $inCode = false; }
        continue;
    }
    if ($inCode) { $codeBuf[] = $line; continue; }
    if ($trim === '') { $flushPara(); $closeList(); continue; }
    if (preg_match('/^---+$/', $trim)) { $flushPara(); $closeList(); $out[] = '<hr>'; continue; }

    if (preg_match('/^(#{1,4})\s+(.*)$/', $trim, $m)) {
        $flushPara(); $closeList();
        $level = strlen($m[1]);
        $text = $inline($m[2]);
        $tag = $level <= 2 ? 'h2' : ($level === 3 ? 'h3' : 'h4');
        $out[] = "<{$tag}>{$text}</{$tag}>";
        continue;
    }

    if (str_starts_with($trim, '|')) {
        $flushPara(); $closeList();
        $rows = [];
        while ($i < $n && str_starts_with(trim($lines[$i]), '|')) { $rows[] = trim($lines[$i]); $i++; }
        $i--;
        $cells = static fn(string $r): array => array_map('trim', explode('|', trim(trim($r), '|')));
        $out[] = '<table>';
        $isHeader = true;
        foreach ($rows as $row) {
            if (preg_match('/^\|[\s:\-\|]+\|$/', $row)) continue;
            $cols = $cells($row);
            if ($isHeader) {
                $out[] = '<thead><tr>';
                foreach ($cols as $c) $out[] = '<th>' . $inline($c) . '</th>';
                $out[] = '</tr></thead><tbody>';
                $isHeader = false;
            } else {
                $out[] = '<tr>';
                foreach ($cols as $c) $out[] = '<td>' . $inline($c) . '</td>';
                $out[] = '</tr>';
            }
        }
        $out[] = '</tbody></table>';
        continue;
    }

    if (str_starts_with($trim, '>')) {
        $flushPara(); $closeList();
        $buf = [];
        while ($i < $n && str_starts_with(trim($lines[$i]), '>')) {
            $buf[] = preg_replace('/^\s*>\s?/', '', $lines[$i]); $i++;
        }
        $i--;
        $out[] = '<blockquote>' . $inline(implode(' ', $buf)) . '</blockquote>';
        continue;
    }

    if (preg_match('/^(\d+)\.\s+(.*)$/', $trim, $m)) {
        $flushPara();
        if ($listType !== 'ol') { $closeList(); $out[] = '<ol>'; $listType = 'ol'; }
        $out[] = '<li>' . $inline($m[2]) . '</li>';
        continue;
    }
    if (preg_match('/^[-*]\s+(.*)$/', $trim, $m)) {
        $flushPara();
        if ($listType !== 'ul') { $closeList(); $out[] = '<ul>'; $listType = 'ul'; }
        $out[] = '<li>' . $inline($m[1]) . '</li>';
        continue;
    }

    $closeList();
    $para[] = $trim;
}
$flushPara();
$closeList();
if ($inCode && $codeBuf !== []) { $out[] = '<pre>' . $esc(implode("\n", $codeBuf)) . '</pre>'; }
$body = implode("\n", $out);

/* Logo for the cover, embedded so the PDF is self-contained */
$logoPath = $root . '/public/img/logo-mark.png';
$logoData = is_file($logoPath)
    ? 'data:image/png;base64,' . base64_encode((string)file_get_contents($logoPath))
    : '';
$logoImg = $logoData !== '' ? '<img class="mark" src="' . $logoData . '" alt="">' : '';

$html = <<<HTML
<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8">
<title>Pantau Api — Proposal</title>
<style>{$css}</style>
</head>
<body>

<section class="cover">
  {$logoImg}
  <p class="kicker">STACK 2026 · GDGoC ITB</p>
  <h1>Pantau<br><span class="accent">Api</span></h1>
  <p class="sub">{$esc($coverSubtitle)}</p>
  <div class="meta">{$metaHtml}</div>
  <div class="foot">Case 2 — Stronger Communities and Everyday Services · Proposal, Semifinal Phase</div>
</section>

{$body}

</body>
</html>
HTML;

file_put_contents($htmlFile, $html);
echo "wrote docs/proposal.html\n";

/* ─── Render to PDF with Chrome headless ───────────────────────────────── */

$chromeCandidates = [
    'C:\\Program Files\\Google\\Chrome\\Application\\chrome.exe',
    'C:\\Program Files (x86)\\Google\\Chrome\\Application\\chrome.exe',
    'C:\\Program Files (x86)\\Microsoft\\Edge\\Application\\msedge.exe',
    'C:\\Program Files\\Microsoft\\Edge\\Application\\msedge.exe',
    '/usr/bin/google-chrome',
    '/usr/bin/chromium',
    '/usr/bin/chromium-browser',
];
$chrome = null;
foreach ($chromeCandidates as $c) {
    if (is_file($c)) { $chrome = $c; break; }
}
if ($chrome === null) {
    fwrite(STDERR, "Chrome/Edge not found — open docs/proposal.html and print to PDF manually.\n");
    exit(2);
}

$cmd = sprintf(
    '"%s" --headless=new --disable-gpu --no-pdf-header-footer --print-to-pdf="%s" --virtual-time-budget=8000 "file:///%s" 2>&1',
    $chrome,
    str_replace('/', '\\', $pdfFile),
    str_replace('\\', '/', $htmlFile)
);

exec($cmd, $cmdOut, $code);

if (!is_file($pdfFile)) {
    fwrite(STDERR, "PDF generation failed.\n" . implode("\n", $cmdOut) . "\n");
    exit(3);
}

printf("wrote %s (%d bytes)\n", basename($pdfFile), filesize($pdfFile));
