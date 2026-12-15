<?php
declare(strict_types=1);

namespace designmyink\tattoostencil\services;

class StencilService
{
    public function reference(): array
    {
        $raw = (string) file_get_contents(dirname(__DIR__) . '/data/stencil-reference.json');
        $decoded = json_decode($raw, true);
        return is_array($decoded) ? $decoded : [];
    }

    public function calculateStencil(float $widthIn, float $heightIn, int $dpi = 300): array
    {
        return [
            'widthIn' => round($widthIn, 2),
            'heightIn' => round($heightIn, 2),
            'widthCm' => round($widthIn * 2.54, 2),
            'heightCm' => round($heightIn * 2.54, 2),
            'areaSqIn' => round($widthIn * $heightIn, 2),
            'dpi' => $dpi,
            'widthPx' => (int) round($widthIn * $dpi),
            'heightPx' => (int) round($heightIn * $dpi),
        ];
    }

    public function calculateLimbWrap(float $widthIn, float $circumferenceIn): array
    {
        $ratio = $widthIn / $circumferenceIn;
        $deg = round($ratio * 360.0, 2);
        $rad = $circumferenceIn / (2.0 * M_PI);
        $half = deg2rad(min(360.0, $deg)) / 2.0;
        return [
            'wrapPercent' => round(min(100.0, $ratio * 100.0), 1),
            'wrapAngleDeg' => $deg,
            'visibleChordWidthIn' => $deg >= 360.0 ? 0.0 : round(2.0 * $rad * sin($half), 2),
            'edgeForeshortening' => round(cos(min(M_PI / 2.0, $half)), 3),
            'reliefCutWarning' => $deg > 120.0,
        ];
    }

    public function render(string $theme = 'paper'): string
    {
        $cls = 'dmitsc-widget' . ($theme === 'ink' ? ' dmitsc-theme-ink' : '');
        $json = htmlspecialchars((string) json_encode($this->reference()), ENT_QUOTES, 'UTF-8');
        $css = ".dmitsc-widget {\n  box-sizing: border-box;\n  font-family: -apple-system, BlinkMacSystemFont, \"Segoe UI\", Roboto, Helvetica, Arial, sans-serif;\n  background: #fffdf7;\n  color: #1a1612;\n  border: 1px solid #dcd2be;\n  border-radius: 8px;\n  padding: 16px;\n  max-width: 560px;\n}\n.dmitsc-widget.dmitsc-theme-ink {\n  background: #161412;\n  color: #f2ede4;\n  border-color: #2a2620;\n}\n.dmitsc-widget *, .dmitsc-widget *::before, .dmitsc-widget *::after { box-sizing: border-box; }\n.dmitsc-head { display: flex; justify-content: space-between; align-items: baseline; margin-bottom: 12px; gap: 8px; }\n.dmitsc-title { font-family: Georgia, serif; font-size: 18px; font-weight: 800; margin: 0; }\n.dmitsc-badge { font-family: ui-monospace, Menlo, monospace; font-size: 10px; text-transform: uppercase; letter-spacing: 0.08em; background: #1a1612; color: #fffdf7; padding: 3px 7px; border-radius: 4px; }\n.dmitsc-theme-ink .dmitsc-badge { background: #c92f25; }\n.dmitsc-grid { display: grid; grid-template-columns: repeat(2, 1fr); gap: 10px; margin-bottom: 12px; }\n.dmitsc-field label { display: block; font-family: ui-monospace, Menlo, monospace; font-size: 10px; font-weight: 700; text-transform: uppercase; letter-spacing: 0.08em; color: #5e584f; margin-bottom: 4px; }\n.dmitsc-theme-ink .dmitsc-field label { color: #9a938a; }\n.dmitsc-field input, .dmitsc-field select { width: 100%; padding: 7px 9px; border-radius: 6px; border: 1px solid #dcd2be; background: #f4eddf; color: #1a1612; font-size: 13px; font-weight: 600; }\n.dmitsc-theme-ink .dmitsc-field input, .dmitsc-theme-ink .dmitsc-field select { background: #1e1b17; border-color: #2a2620; color: #f2ede4; }\n.dmitsc-results { display: grid; grid-template-columns: repeat(2, 1fr); gap: 8px; margin-top: 8px; }\n.dmitsc-card { background: #f4eddf; border: 1px solid #dcd2be; border-radius: 6px; padding: 9px 10px; }\n.dmitsc-theme-ink .dmitsc-card { background: #1e1b17; border-color: #2a2620; }\n.dmitsc-card-accent { border: 1.5px solid #c92f25; background: #fffdf7; }\n.dmitsc-theme-ink .dmitsc-card-accent { background: #161412; border-color: #e0392e; }\n.dmitsc-k { font-family: ui-monospace, Menlo, monospace; font-size: 9.5px; text-transform: uppercase; letter-spacing: 0.08em; color: #5e584f; }\n.dmitsc-theme-ink .dmitsc-k { color: #9a938a; }\n.dmitsc-v { font-size: 15px; font-weight: 800; margin-top: 2px; font-variant-numeric: tabular-nums; }\n.dmitsc-sub { font-size: 11px; color: #5e584f; margin-top: 2px; }\n.dmitsc-theme-ink .dmitsc-sub { color: #9a938a; }\n.dmitsc-note { margin-top: 10px; font-size: 11px; color: #5e584f; line-height: 1.4; }\n.dmitsc-theme-ink .dmitsc-note { color: #9a938a; }\n";
        $js = "(function () {\n  'use strict';\n\n  function rnd(val, digits) {\n    var factor = Math.pow(10, digits);\n    return Math.round((val + 1e-12) * factor) / factor;\n  }\n\n  function tileAxis(dimIn, usableIn) {\n    if (dimIn <= usableIn + 1e-9) return 1;\n    return 1 + Math.ceil((dimIn - usableIn - 1e-9) / Math.max(0.5, usableIn - 0.25));\n  }\n\n  function initWidget(root) {\n    if (!root || root.dataset.dmitscBound === '1') return;\n    root.dataset.dmitscBound = '1';\n\n    var rawData = root.getAttribute('data-reference') || '{}';\n    var data = {};\n    try { data = JSON.parse(rawData); } catch (e) { data = {}; }\n\n    var sheets = {};\n    (data.sheets || []).forEach(function (s) { sheets[s.id] = s; });\n    var limbs = {};\n    (data.limbs || []).forEach(function (l) { limbs[l.id] = l; });\n    var needles = {};\n    (data.needles || []).forEach(function (n) { needles[n.id] = n; });\n\n    function q(sel) { return root.querySelector(sel); }\n\n    function update() {\n      var wIn = Math.max(0.25, Math.min(100, parseFloat(q('[data-field=\"width\"]').value) || 4.0));\n      var hIn = Math.max(0.25, Math.min(100, parseFloat(q('[data-field=\"height\"]').value) || 6.0));\n      var dpi = parseInt(q('[data-field=\"dpi\"]').value, 10) || 300;\n      var sheetKey = q('[data-field=\"sheet\"]').value || 'spirit-legal';\n      var limbKey = q('[data-field=\"limb\"]').value || 'forearm';\n      var needleKey = q('[data-field=\"needle\"]').value || '5RL';\n\n      var sh = sheets[sheetKey] || { widthIn: 8.5, heightIn: 14.0 };\n      var uW = sh.widthIn - 1.0, uH = sh.heightIn - 1.0;\n      var pC = tileAxis(wIn, uW), pR = tileAxis(hIn, uH);\n      var lC = tileAxis(wIn, uH), lR = tileAxis(hIn, uW);\n      var useL = (lC * lR) < (pC * pR);\n      var cols = useL ? lC : pC, rows = useL ? lR : pR, total = cols * rows;\n\n      var wPx = Math.round(wIn * dpi), hPx = Math.round(hIn * dpi);\n      var wCm = rnd(wIn * 2.54, 2), hCm = rnd(hIn * 2.54, 2);\n      var area = rnd(wIn * hIn, 2);\n\n      var limb = limbs[limbKey] || { circumferenceIn: 10.5, agingFactor: 1.15 };\n      var wrapDeg = rnd((wIn / limb.circumferenceIn) * 360, 2);\n      var rad = limb.circumferenceIn / (2 * Math.PI);\n      var half = (Math.min(360, wrapDeg) * Math.PI / 180) / 2;\n      var chord = wrapDeg >= 360 ? 0 : rnd(2 * rad * Math.sin(half), 2);\n      var foreshort = rnd(Math.cos(Math.min(Math.PI / 2, half)), 3);\n\n      var nd = needles[needleKey] || { nominalMm: 0.45, baseMinGapMm: 1.50 };\n      var minGap = rnd(nd.baseMinGapMm * limb.agingFactor, 2);\n      var spread10 = rnd(nd.nominalMm + 0.35 * limb.agingFactor, 2);\n\n      var baseH = Math.max(1.0, area / 4.5);\n      var hLow = rnd(baseH * 0.85, 1), hHigh = rnd(baseH * 1.25, 1);\n\n      q('[data-out=\"pixels\"]').textContent = wPx + ' x ' + hPx + ' px';\n      q('[data-out=\"metric\"]').textContent = wCm + ' x ' + hCm + ' cm (' + area + ' sq in)';\n      q('[data-out=\"tiles\"]').textContent = total + (total === 1 ? ' sheet' : ' sheets') + ' (' + cols + 'x' + rows + ' ' + (useL ? 'landscape' : 'portrait') + ')';\n      q('[data-out=\"wrap\"]').textContent = wrapDeg + ' deg';\n      q('[data-out=\"chord\"]').textContent = 'Chord: ' + chord + ' in \u00b7 Edge: ' + foreshort + 'x';\n      q('[data-out=\"gap\"]').textContent = minGap + ' mm';\n      q('[data-out=\"spread\"]').textContent = '10-yr width: ' + spread10 + ' mm \u00b7 Est: ' + hLow + '-' + hHigh + ' hrs';\n    }\n\n    root.querySelectorAll('input, select').forEach(function (inp) {\n      inp.addEventListener('input', update);\n      inp.addEventListener('change', update);\n    });\n    update();\n  }\n\n  function boot() {\n    document.querySelectorAll('.dmitsc-widget').forEach(initWidget);\n  }\n  if (document.readyState === 'loading') {\n    document.addEventListener('DOMContentLoaded', boot);\n  } else {\n    boot();\n  }\n})();\n";
        return '<style>' . $css . '</style>'
            . '<div class="' . $cls . '" data-reference="' . $json . '">'
            . '<header class="dmitsc-head"><h3 class="dmitsc-title">Tattoo Stencil Size &amp; DPI Calculator</h3><span class="dmitsc-badge">100% Offline</span></header>'
            . '<div class="dmitsc-grid">'
            . '<div class="dmitsc-field"><label>Width (in)</label><input type="number" step="0.1" min="0.25" max="100" value="4.0" data-field="width"></div>'
            . '<div class="dmitsc-field"><label>Height (in)</label><input type="number" step="0.1" min="0.25" max="100" value="6.0" data-field="height"></div>'
            . '<div class="dmitsc-field"><label>Print DPI</label><select data-field="dpi"><option value="150">150 DPI</option><option value="300" selected>300 DPI (Thermal)</option><option value="600">600 DPI (Vector)</option></select></div>'
            . '<div class="dmitsc-field"><label>Thermal Sheet</label><select data-field="sheet"><option value="spirit-legal" selected>Spirit Legal (8.5 x 14 in)</option><option value="us-letter">US Letter (8.5 x 11 in)</option><option value="a4">ISO A4 (8.27 x 11.69 in)</option></select></div>'
            . '<div class="dmitsc-field"><label>Placement / Limb</label><select data-field="limb"><option value="wrist">Wrist (6.5 in)</option><option value="forearm" selected>Forearm (10.5 in)</option><option value="bicep">Bicep (13.0 in)</option><option value="calf">Calf (14.5 in)</option><option value="thigh">Outer Thigh (21.0 in)</option><option value="rib">Rib Cage (34.0 in)</option></select></div>'
            . '<div class="dmitsc-field"><label>Needle Grouping</label><select data-field="needle"><option value="3RL">3RL (0.30 mm)</option><option value="5RL" selected>5RL (0.45 mm)</option><option value="7RL">7RL (0.60 mm)</option><option value="9RL">9RL (0.80 mm)</option><option value="11RL">11RL (1.00 mm)</option><option value="14RS">14RS (1.35 mm)</option></select></div>'
            . '</div>'
            . '<div class="dmitsc-results">'
            . '<div class="dmitsc-card dmitsc-card-accent"><div class="dmitsc-k">Canvas Pixels</div><div class="dmitsc-v" data-out="pixels">1200 x 1800 px</div><div class="dmitsc-sub" data-out="metric">10.16 x 15.24 cm (24 sq in)</div></div>'
            . '<div class="dmitsc-card"><div class="dmitsc-k">Thermal Sheet Tiling</div><div class="dmitsc-v" data-out="tiles">1 sheet (1x1 portrait)</div><div class="dmitsc-sub">0.5 in printable margin</div></div>'
            . '<div class="dmitsc-card"><div class="dmitsc-k">Cylindrical Limb Wrap</div><div class="dmitsc-v" data-out="wrap">137.14 deg</div><div class="dmitsc-sub" data-out="chord">Chord: 3.11 in · Edge: 0.365x</div></div>'
            . '<div class="dmitsc-card"><div class="dmitsc-k">Min Negative-Space Gap</div><div class="dmitsc-v" data-out="gap">1.73 mm</div><div class="dmitsc-sub" data-out="spread">10-yr width: 0.85 mm · Est: 4.5-6.7 hrs</div></div>'
            . '</div>'
            . '<p class="dmitsc-note">General artistic sizing reference only — not medical or dermatological advice and not a studio quote.</p>'
            . '</div><script>' . $js . '</script>';
    }
}
